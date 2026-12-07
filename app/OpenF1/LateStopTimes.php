<?php

namespace App\OpenF1;

use App\Enums\SessionType;
use App\Models\PitLaneVisit;
use App\Models\RaceSession;
use App\Models\RawResponse;
use App\Models\Round;
use App\Models\Season;
use App\Normalizers\NormalizationRunner;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * OpenF1 fills in stationary pit stop times (stop_duration) weeks after a
 * session, after its stored responses went final (openf1.refetch_after_minutes;
 * seen for most of 2026). This re-fetches the pit endpoint, and only that, of
 * race and sprint sessions that are not fully timed, in seasons that are not
 * closed, and normalizes it. The pit visits it updates make the hourly
 * oof:achievements --changed run re-decide their session, weekend and season.
 *
 * A session is fully timed when it has pit visits of matched cars and every
 * one has a stop time. A response that comes back unchanged is marked
 * normalized, so it touches no row and re-decides nothing.
 */
class LateStopTimes
{
    private const SESSION_TYPES = [SessionType::Race, SessionType::Sprint];

    public function __construct(private Importer $importer, private NormalizationRunner $runner) {}

    /**
     * Race and sprint sessions with OpenF1 data that ended in the last weeks.
     *
     * @return Collection<int, RaceSession>
     */
    public function recentSessions(int $weeks, ?CarbonImmutable $now = null): Collection
    {
        $now ??= CarbonImmutable::now();
        $since = $now->subWeeks($weeks);

        return $this->sessions(fn (Builder $round) => $round->where('date', '>=', $since->subDays(7)->toDateString()))
            ->filter(fn (RaceSession $session) => $session->endsAt()->betweenIncluded($since, $now))
            ->values();
    }

    /**
     * Every race and sprint session with OpenF1 data of a season that has ended.
     *
     * @return Collection<int, RaceSession>
     */
    public function seasonSessions(Season $season): Collection
    {
        return $this->sessions(fn (Builder $round) => $round->where('season_id', $season->id))
            ->filter(fn (RaceSession $session) => $session->endsAt()->lessThanOrEqualTo(CarbonImmutable::now()))
            ->values();
    }

    /**
     * Re-fetch and normalize the pit data of the sessions that are not fully
     * timed, outside closed seasons.
     *
     * @param  Collection<int, RaceSession>  $sessions
     * @return array{checked: int, fully_timed: int, closed: int, refetched: list<array{session: RaceSession, visits: int, timed_before: int, timed_after: int}>}
     */
    public function refresh(Collection $sessions): array
    {
        $report = ['checked' => $sessions->count(), 'fully_timed' => 0, 'closed' => 0, 'refetched' => []];
        $timing = $this->timing($sessions->pluck('id'));
        $refetched = collect();

        foreach ($sessions as $session) {
            if ($session->round->season->oofscore_closed_at !== null) {
                $report['closed']++;

                continue;
            }

            $visits = $timing->get($session->id)['visits'] ?? 0;

            if ($visits > 0 && $timing->get($session->id)['timed'] === $visits) {
                $report['fully_timed']++;

                continue;
            }

            $this->refetch($session);
            $refetched->push($session);
        }

        if ($refetched->isEmpty()) {
            return $report;
        }

        $this->runner->run(years: $refetched->map(fn (RaceSession $session) => $session->round->season->year)->unique()->values()->all(), source: OpenF1Request::SOURCE, endpoint: 'pit');
        $after = $this->timing($refetched->pluck('id'));

        $report['refetched'] = $refetched->map(fn (RaceSession $session) => [
            'session' => $session,
            'visits' => $after->get($session->id)['visits'] ?? 0,
            'timed_before' => $timing->get($session->id)['timed'] ?? 0,
            'timed_after' => $after->get($session->id)['timed'] ?? 0,
        ])->all();

        return $report;
    }

    /**
     * Per Grand Prix of the season, in round order: its pit visits of
     * matched cars and how many have a stop time.
     *
     * @return Collection<int, array{round: Round, visits: int, timed: int}>
     */
    public function grandPrixCoverage(Season $season): Collection
    {
        $races = RaceSession::query()
            ->with('round')
            ->where('type', SessionType::Race)
            ->whereRelation('round', 'season_id', $season->id)
            ->get()
            ->sortBy('round.round_number')
            ->values();
        $timing = $this->timing($races->pluck('id'));

        return $races->map(fn (RaceSession $race) => [
            'round' => $race->round,
            'visits' => $timing->get($race->id)['visits'] ?? 0,
            'timed' => $timing->get($race->id)['timed'] ?? 0,
        ]);
    }

    private function refetch(RaceSession $session): void
    {
        $request = new OpenF1Request('pit', $session->round->season->year, $session->openf1_session_key, $session->openF1Session?->meeting_key ?? $session->round->openf1_meeting_key);
        $previous = RawResponse::firstWhere('request_key', $request->requestKey());
        $response = $this->importer->refetch($request);

        $wasNormalized = $previous?->normalized_at !== null && $previous->normalized_at->greaterThanOrEqualTo($previous->fetched_at);

        if ($wasNormalized && $previous->payload == $response->payload) {
            $response->update(['normalized_at' => $response->fetched_at]);
        }
    }

    /**
     * @param  Closure(Builder<Round>): mixed  $rounds
     * @return Collection<int, RaceSession>
     */
    private function sessions(Closure $rounds): Collection
    {
        return RaceSession::query()
            ->with(['round.season', 'openF1Session'])
            ->whereIn('type', self::SESSION_TYPES)
            ->whereNotNull('openf1_session_key')
            ->whereHas('round', $rounds)
            ->get()
            ->sortBy(fn (RaceSession $session) => sprintf('%04d-%03d-%d', $session->round->season->year, $session->round->round_number, $session->type->weekendOrder()))
            ->values();
    }

    /**
     * @param  Collection<int, int>  $sessionIds
     * @return Collection<int, array{visits: int, timed: int}> Keyed by session ID
     */
    private function timing(Collection $sessionIds): Collection
    {
        return PitLaneVisit::query()
            ->whereIn('race_session_id', $sessionIds)
            ->whereNotNull('driver_entry_id')
            ->toBase()
            ->selectRaw('race_session_id, count(*) as visits, count(stop_duration_millis) as timed')
            ->groupBy('race_session_id')
            ->get()
            ->mapWithKeys(fn (object $row) => [(int) $row->race_session_id => ['visits' => (int) $row->visits, 'timed' => (int) $row->timed]]);
    }
}
