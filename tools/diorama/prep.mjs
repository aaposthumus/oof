// Turns a circuit outline (+ optional FastF1 telemetry) into track-model data:
// shape, real heights, sector boundaries, start line, road width, kerbs.
// Usage as a script:  node prep.mjs <jolpica circuitId> [...]   ->  build/<circuitId>.json
// Usage as a module:  import { prep } from './prep.mjs'; prep('suzuka')  ->  data object (also written to build/)
//
// Shape:   outlines/<outline>.geojson (bacinger/f1-circuits, MIT) - always the current layout.
// Heights: telemetry/<circuitId>.json (from telemetry.py / FastF1). The telemetry lap is aligned onto
//          the outline automatically (rotation, mirror, direction, start point), then heights and sector
//          boundaries are copied across. Circuits without telemetry stay flat and get no sector lines.
import { readFileSync, writeFileSync, mkdirSync, existsSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const HERE = dirname(fileURLToPath(import.meta.url));

const EXAGGERATE = 4;      // height exaggeration, the same for every circuit
const SAMPLE_M = 12;       // fine sampling along the lap, in metres
const MODEL_STEP = 2;      // the model uses every 2nd fine point: one fold about every 24 m
const ROAD = 0.17;         // half road width in model units (the model is 10 units across)

// --- small helpers -------------------------------------------------------
const dist = (a, b) => Math.hypot(a[0] - b[0], a[1] - b[1]);
const polyLength = (pts, closed = true) => { let s = 0; for (let i = 1; i < pts.length; i++) s += dist(pts[i - 1], pts[i]); return closed ? s + dist(pts.at(-1), pts[0]) : s; };
function resample(pts, n) { // n evenly spaced points round a closed polyline
  const P = [...pts, pts[0]], L = polyLength(pts), out = []; let seg = 0, acc = 0;
  for (let k = 0; k < n; k++) {
    const target = k * L / n;
    while (seg < P.length - 2 && acc + dist(P[seg], P[seg + 1]) < target) { acc += dist(P[seg], P[seg + 1]); seg++; }
    const l = dist(P[seg], P[seg + 1]) || 1, t = Math.min(1, (target - acc) / l);
    out.push(P[seg].map((v, d) => v + (P[seg + 1][d] - v) * t));
  }
  return out;
}
const mean = pts => { const m = new Array(pts[0].length).fill(0); for (const p of pts) p.forEach((v, d) => m[d] += v / pts.length); return m; };
const roll = (arr, k) => arr.slice(k).concat(arr.slice(0, k));
function segIntersect(p, q, r, s) {
  const d = (q[0] - p[0]) * (s[1] - r[1]) - (q[1] - p[1]) * (s[0] - r[0]); if (Math.abs(d) < 1e-12) return false;
  const t = ((r[0] - p[0]) * (s[1] - r[1]) - (r[1] - p[1]) * (s[0] - r[0])) / d, u = ((r[0] - p[0]) * (q[1] - p[1]) - (r[1] - p[1]) * (q[0] - p[0])) / d;
  return t >= 0 && t <= 1 && u >= 0 && u <= 1;
}
const r4 = v => Math.round(v * 1e4) / 1e4;

// Best rigid fit (rotation + translation, optional mirror) of telemetry onto the outline.
function align(outline, tele) {
  const n = 240, b = resample(outline, n), mb = mean(b);
  let best = null;
  for (const mirror of [1, -1]) {
    const t0 = resample(tele.map(p => [p[0], p[1] * mirror]), n);
    for (const dir of [1, -1]) {
      const seq = dir === 1 ? t0 : [...t0].reverse();
      for (let sh = 0; sh < n; sh++) {
        const s = roll(seq, sh), ms = mean(s);
        let sxx = 0, sxy = 0;
        for (let i = 0; i < n; i++) { const x = [s[i][0] - ms[0], s[i][1] - ms[1]], y = [b[i][0] - mb[0], b[i][1] - mb[1]]; sxx += x[0] * y[0] + x[1] * y[1]; sxy += x[0] * y[1] - x[1] * y[0]; }
        const a = Math.atan2(sxy, sxx), c = Math.cos(a), si = Math.sin(a);
        let err = 0; for (let i = 0; i < n; i++) { const x = s[i][0] - ms[0], y = s[i][1] - ms[1]; err += (c * x - si * y + mb[0] - b[i][0]) ** 2 + (si * x + c * y + mb[1] - b[i][1]) ** 2; }
        if (!best || err < best.err) best = { err, mirror, a, ms };
      }
    }
  }
  const { mirror, a, ms } = best, c = Math.cos(a), si = Math.sin(a);
  return { rms: Math.sqrt(best.err / n), pts: tele.map(p => { const x = p[0] - ms[0], y = p[1] * mirror - ms[1]; return [c * x - si * y + mb[0], si * x + c * y + mb[1], p[2]]; }) };
}
// nearest point on a closed 3D polyline (projected in 2D): returns [index of segment, fraction, z, distance]
function nearest(line, q) {
  let best = [0, 0, line[0][2], Infinity];
  for (let i = 0; i < line.length; i++) {
    const a = line[i], b = line[(i + 1) % line.length], dx = b[0] - a[0], dy = b[1] - a[1], l2 = dx * dx + dy * dy || 1;
    const t = Math.max(0, Math.min(1, ((q[0] - a[0]) * dx + (q[1] - a[1]) * dy) / l2)), px = a[0] + dx * t, py = a[1] + dy * t, d = Math.hypot(q[0] - px, q[1] - py);
    if (d < best[3]) best = [i, t, a[2] + (b[2] - a[2]) * t, d];
  }
  return best;
}

export function prep(key) {
  const cfg = JSON.parse(readFileSync(join(HERE, 'circuits.json'), 'utf8'))[key];
  if (!cfg) throw new Error(`Unknown circuitId "${key}" (not in circuits.json)`);
  const f = JSON.parse(readFileSync(join(HERE, 'outlines', `${cfg.outline}.geojson`), 'utf8')).features[0];
  const g = f.geometry.coordinates;

  // outline in metres (north up)
  const lat0 = g.reduce((s, p) => s + p[1], 0) / g.length, k = Math.cos(lat0 * Math.PI / 180);
  let O = g.map(([x, y]) => [x * k * 111320, -y * 111320]);
  if (dist(O[0], O.at(-1)) < 1) O.pop();
  const L = polyLength(O), n = Math.floor(L / SAMPLE_M);
  let pts = resample(O, n);
  let z = new Array(n).fill(0), sectorIdx = [], note = 'flat (no telemetry)';

  // telemetry: align, then copy start line, direction, heights and sectors
  const tf = join(HERE, 'telemetry', `${key}.json`);
  if (existsSync(tf)) {
    const T = JSON.parse(readFileSync(tf, 'utf8'));
    const A = align(O, T.points);
    const TL = A.pts;
    // start line = first telemetry point; direction = telemetry order
    const s0 = nearest(pts.map(p => [...p, 0]), TL[0])[0];
    pts = roll(pts, s0);
    const ahead = TL[Math.min(TL.length - 1, Math.round(TL.length * 0.02))];
    if (nearest(pts.map(p => [...p, 0]), ahead)[0] > n / 2) pts = [pts[0], ...pts.slice(1).reverse()];
    // heights, smoothed
    z = pts.map(p => nearest(TL, p)[2]);
    for (let pass = 0; pass < 2; pass++) z = z.map((_, i) => { let s = 0; for (let t = -4; t <= 4; t++) s += z[(i + t + n) % n]; return s / 9; });
    // sectors: fraction of the telemetry lap -> point on the outline
    const cum = [0]; for (let i = 1; i < TL.length; i++) cum.push(cum[i - 1] + dist(TL[i - 1], TL[i]));
    sectorIdx = T.sectors.map(fr => { const target = fr * cum.at(-1); let i = cum.findIndex(c => c >= target); if (i < 0) i = TL.length - 1; return nearest(pts.map(p => [...p, 0]), TL[i])[0]; });
    note = `heights from ${T.source.year} ${T.source.event}, fit ${A.rms.toFixed(1)} m`;
  }
  const zRange = Math.max(...z) - Math.min(...z);

  // centre and scale to 10 units across
  const c = mean(pts); pts = pts.map(([x, y]) => [x - c[0], y - c[1]]);
  const xs = pts.map(p => p[0]), ys = pts.map(p => p[1]);
  const s = 10 / Math.max(Math.max(...xs) - Math.min(...xs), Math.max(...ys) - Math.min(...ys));
  pts = pts.map(([x, y]) => [x * s, y * s]);
  const zmin = Math.min(...z); let h = z.map(v => (v - zmin) * s * EXAGGERATE + 0.6);

  // crossings: make sure the upper road clears the lower one
  const cross = [];
  for (let i = 0; i < n; i++) for (let j = i + 3; j < n; j++) {
    if ((j + 1) % n === i || (i + 1) % n === j) continue;
    if (segIntersect(pts[i], pts[(i + 1) % n], pts[j], pts[(j + 1) % n])) cross.push([i, j]);
  }
  const CLEAR = 0.42;
  for (const [i, j] of cross) {
    const [hi, lo] = h[i] >= h[j] ? [i, j] : [j, i], need = h[lo] + CLEAR - h[hi];
    if (need > 0) for (let t = -18; t <= 18; t++) { const q = (hi + t + n) % n; h[q] += need * (1 - Math.abs(t) / 19) ** 0.7; }
  }

  // where two parts of the track run closer than MINGAP, push them apart a little (map-maker's displacement)
  const nearX = new Set(); for (const [i, j] of cross) for (let t = -20; t <= 20; t++) { nearX.add((i + t + n) % n); nearX.add((j + t + n) % n); }
  const stepLen = () => pts.reduce((a, q, i) => a + dist(q, pts[(i + 1) % n]), 0) / n;
  const SL = stepLen(), MINGAP = 0.15;
  for (let it = 0; it < 40; it++) {
    const push = pts.map(() => [0, 0]); let moved = false;
    for (let i = 0; i < n; i++) { if (nearX.has(i)) continue;
      for (let j = i + 1; j < n; j++) { const dl = Math.min(j - i, n - (j - i)); if (dl < 4 || nearX.has(j)) continue;
        const dx = pts[i][0] - pts[j][0], dy = pts[i][1] - pts[j][1], d = Math.hypot(dx, dy); if (dl * SL < 3 * d) continue;
        if (d < MINGAP && d > 1e-6) { const fct = (MINGAP - d) / 2 / d; push[i][0] += dx * fct; push[i][1] += dy * fct; push[j][0] -= dx * fct; push[j][1] -= dy * fct; moved = true; } } }
    if (!moved) break;
    const sm = push.map((_, i) => { let x = 0, y = 0; for (let t = -6; t <= 6; t++) { const q = push[(i + t + n) % n]; x += q[0]; y += q[1]; } return [x / 13, y / 13]; });
    pts = pts.map((q, i) => [q[0] + sm[i][0] * 1.6, q[1] + sm[i][1] * 1.6]);
  }

  // road width per point: full width where there is room, narrower in hairpins and where parts run close
  const gap = pts.map((pi, i) => { if (nearX.has(i)) return Infinity; let m = Infinity;
    for (let j = 0; j < n; j++) { const dl = Math.min(Math.abs(i - j), n - Math.abs(i - j)); if (dl < 4 || nearX.has(j)) continue;
      const d = dist(pi, pts[j]); if (dl * SL < 3 * d) continue; if (d < m) m = d; }
    return m; });
  const seg = pts.map((q, i) => dist(q, pts[(i + 1) % n]));
  const radius = pts.map((_, i) => { const a = pts[(i - 3 + n) % n], b = pts[i], cc = pts[(i + 3) % n];
    let t = Math.atan2(cc[1] - b[1], cc[0] - b[0]) - Math.atan2(b[1] - a[1], b[0] - a[0]); t = Math.abs(Math.atan2(Math.sin(t), Math.cos(t)));
    let len = 0; for (let k2 = -3; k2 < 3; k2++) len += seg[(i + k2 + n) % n]; return t > 1e-6 ? len / t : Infinity; });
  const raw = gap.map((gg, i) => Math.max(0.035, Math.min(ROAD, gg * 0.4, radius[i] * 0.6)));
  const W8 = 8, minned = raw.map((_, i) => { let m = Infinity; for (let t = -W8; t <= W8; t++) m = Math.min(m, raw[(i + t + n) % n]); return m; });
  const hws = minned.map((_, i) => { let s2 = 0; for (let t = -W8; t <= W8; t++) s2 += minned[(i + t + n) % n]; return s2 / (2 * W8 + 1); });

  // kerbs on the outside of tight corners
  const ang = pts.map((_, i) => { const a = pts[(i - 2 + n) % n], b = pts[(i + 2) % n]; return Math.atan2(b[1] - a[1], b[0] - a[0]); });
  const kerb = ang.map((_, i) => { let t = ang[(i + 1) % n] - ang[(i - 1 + n) % n]; t = Math.atan2(Math.sin(t), Math.cos(t)); return Math.abs(t) > 0.2 ? Math.sign(t) : 0; });

  // the model's points: every MODEL_STEP-th fine point, index 0 = start line
  const idx = []; for (let i = 0; i < n; i += MODEL_STEP) idx.push(i);
  const sector = idx.map(i => sectorIdx.filter(b => i >= b).length);

  const data = {
    key, short: f.properties.Location, name: f.properties.Name, length_m: f.properties.length,
    seg_m: r4(L / n * MODEL_STEP), height_m: Math.round(zRange * 10) / 10, note,
    pts: idx.map(i => pts[i].map(r4)), h: idx.map(i => r4(h[i])), hw: idx.map(i => r4(hws[i])),
    kerb: idx.map(i => kerb[i]), sector: sectorIdx.length ? sector : null,
    ...('yaw' in cfg ? { yaw: cfg.yaw } : {}),
  };
  mkdirSync(join(HERE, 'build'), { recursive: true });
  writeFileSync(join(HERE, 'build', `${key}.json`), JSON.stringify(data));
  console.log(`${key}: ${idx.length} folds, ${cross.length} crossing(s), height ${data.height_m} m, ${note}`);
  return data;
}

if (import.meta.url === pathToFileURL(process.argv[1]).href) {
  const keys = process.argv.slice(2); if (!keys.length) { console.error('Usage: node prep.mjs <circuitId> [...]'); process.exit(1); }
  for (const k of keys) prep(k);
}
