"""One-off export of fastest qualifying lap geometry for every circuit in circuits.json.

Run from the project root in a throwaway container (Python is not part of the app):

    docker run --rm -v "$PWD/tools/diorama":/work -w /work python:3.12-slim \
        bash -c "pip install fastf1 && python telemetry.py"

Pass circuitIds to export only those.

The official live timing server needs an F1TV subscription (set F1_USERNAME and
F1_PASSWORD). Without one, only the seasons on FastF1's public mirror can be
exported, so a circuit may get an older season than its latest.

Jolpica supplies which races each circuitId hosted; they are matched to FastF1
events by date, because FastF1 does not know Jolpica's circuitIds.
"""

import datetime
import json
import logging
import os
import sys
import time
from pathlib import Path

import fastf1
import numpy as np
import pandas as pd
import requests

ROOT = Path(__file__).resolve().parent
CACHE = ROOT / ".f1cache"
OUTPUT = ROOT / "telemetry"
FIRST_SEASON = 2018
JOLPICA = "https://api.jolpi.ca/ergast/f1"


def fetch_races():
    """Return {circuitId: [(year, race date), ...]}, newest first."""
    races = {}
    today = datetime.date.today()

    for year in range(today.year, FIRST_SEASON - 1, -1):
        for attempt in range(5):
            response = requests.get(f"{JOLPICA}/{year}/races.json", params={"limit": 100}, timeout=30)
            if response.status_code != 429:
                break
            time.sleep(5 * (attempt + 1))
        response.raise_for_status()

        for race in reversed(response.json()["MRData"]["RaceTable"]["Races"]):
            date = datetime.date.fromisoformat(race["date"])
            races.setdefault(race["Circuit"]["circuitId"], []).append((year, date))

        time.sleep(0.5)

    return races


def find_round(year, race_date):
    schedule = fastf1.get_event_schedule(year, include_testing=False)
    gaps = (schedule["EventDate"].dt.date - race_date).map(lambda gap: abs(gap.days))

    if gaps.min() > 1:
        raise ValueError(f"no FastF1 event on {race_date}")

    return int(schedule.loc[gaps.idxmin(), "RoundNumber"])


def require_published(session):
    """Fail fast, sparing FastF1's rate limit, when no source serves this session anonymously."""
    if os.environ.get("F1_USERNAME"):
        return

    statuses = []
    for base in (fastf1._api.base_url, fastf1._api.base_url_mirror):
        url = base + session.api_path + "Position.z.jsonStream"
        with requests.get(url, stream=True, timeout=60) as response:
            if response.status_code == 200:
                return
            statuses.append(response.status_code)

    raise ValueError(f"position data not public (official HTTP {statuses[0]}, mirror HTTP {statuses[1]})")


def export_session(year, race_date):
    session = fastf1.get_session(year, find_round(year, race_date), "Q")
    require_published(session)
    session.load(laps=True, telemetry=True, weather=False, messages=True)

    lap = session.laps.pick_fastest()
    if lap is None or pd.isna(lap["LapTime"]):
        raise ValueError("no fastest lap")
    if pd.isna(lap["Sector1SessionTime"]) or pd.isna(lap["Sector2SessionTime"]):
        raise ValueError("fastest lap has no sector times")

    position = session.pos_data[lap["DriverNumber"]].slice_by_lap(lap, interpolate_edges=True)
    position = position.dropna(subset=["X", "Y", "Z", "SessionTime"])
    position = position.sort_values("SessionTime").drop_duplicates(subset="SessionTime")
    if len(position) < 100:
        raise ValueError(f"only {len(position)} position samples")

    points = position[["X", "Y", "Z"]].to_numpy(dtype=float) / 10
    if np.ptp(points[:, 0]) == 0 or np.ptp(points[:, 1]) == 0:
        raise ValueError("position data is flat")

    distance = np.concatenate([[0], np.cumsum(np.linalg.norm(np.diff(points, axis=0), axis=1))])
    seconds = position["SessionTime"].dt.total_seconds().to_numpy()
    sectors = [
        round(float(np.interp(lap[column].total_seconds(), seconds, distance) / distance[-1]), 4)
        for column in ("Sector1SessionTime", "Sector2SessionTime")
    ]
    if not 0 < sectors[0] < sectors[1] < 1:
        raise ValueError(f"implausible sector fractions {sectors}")

    circuit_info = session.get_circuit_info()
    if circuit_info is None or circuit_info.corners.empty:
        raise ValueError("no circuit info")

    corners = [
        {
            "number": int(corner["Number"]),
            "letter": str(corner["Letter"]),
            "x": round(float(corner["X"]) / 10, 2),
            "y": round(float(corner["Y"]) / 10, 2),
            "distance": None if pd.isna(corner["Distance"]) else round(float(corner["Distance"]), 2),
        }
        for _, corner in circuit_info.corners.iterrows()
    ]

    data = {
        "source": {
            "year": year,
            "event": str(session.event["EventName"]),
            "session": session.name,
            "driver": str(lap["Driver"]),
        },
        "points": [[round(float(value), 2) for value in point] for point in points],
        "sectors": sectors,
        "corners": corners,
    }

    gaps = np.linalg.norm(np.diff(points, axis=0), axis=1)
    stats = {
        "length": float(distance[-1]),
        "closure": float(np.linalg.norm(points[-1] - points[0])),
        "max_gap": float(gaps.max()),
    }

    return data, stats


def main():
    CACHE.mkdir(exist_ok=True)
    OUTPUT.mkdir(exist_ok=True)
    fastf1.Cache.enable_cache(str(CACHE))
    fastf1.set_log_level(logging.WARNING)

    configured = [key for key in json.loads((ROOT / "circuits.json").read_text()) if not key.startswith("_")]
    circuit_ids = sys.argv[1:] or configured
    races = fetch_races()
    today = datetime.date.today()
    rows, skipped, fallbacks = [], [], []

    for circuit_id in circuit_ids:
        failures = []

        # Qualifying is held before race day, so allow races up to two days ahead.
        candidates = [race for race in races.get(circuit_id, []) if race[1] <= today + datetime.timedelta(days=2)]

        for year, race_date in candidates:
            try:
                data, stats = export_session(year, race_date)
            except fastf1.req.RateLimitExceededError:
                raise
            except Exception as error:
                failures.append(f"{year} ({race_date}): {type(error).__name__}: {error}")
                continue

            (OUTPUT / f"{circuit_id}.json").write_text(json.dumps(data, separators=(",", ":")) + "\n")
            z = [point[2] for point in data["points"]]
            rows.append(
                f"{circuit_id:<14} {year} {data['source']['event']:<28} {data['source']['driver']} "
                f"points={len(z):<4} z={min(z):.1f}..{max(z):.1f} "
                f"sectors={data['sectors'][0]:.4f}/{data['sectors'][1]:.4f} "
                f"corners={len(data['corners'])} length={stats['length']:.0f} "
                f"closure={stats['closure']:.1f} max_gap={stats['max_gap']:.1f}"
            )
            print(rows[-1], flush=True)
            fallbacks += [f"{circuit_id}: {failure}" for failure in failures]
            break
        else:
            skipped.append(f"{circuit_id}: " + ("; ".join(failures) or f"no race since {FIRST_SEASON}"))

    for title, lines in (("RESULTS", rows), ("NEWER SESSIONS PASSED OVER", fallbacks), ("SKIPPED", skipped)):
        print(f"\n=== {title} ({len(lines)}) ===")
        print("\n".join(lines) or "none")


if __name__ == "__main__":
    main()
