// Demo data for the prototype. In production this comes from Laravel (/api/world/stats).

export function seeded(seed) {
  let a = seed >>> 0;
  return () => {
    a |= 0; a = (a + 0x6d2b79f5) | 0;
    let t = Math.imul(a ^ (a >>> 15), 1 | a);
    t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
  };
}

// Where DIEM V's audience plausibly is: Ecuador first, the rest of Latin America, then Spain/US.
const BASE = {
  EC: 4820, MX: 2310, CO: 1650, PE: 1210, AR: 980, CL: 870, ES: 760, US: 690, VE: 420,
  BR: 160, GT: 260, BO: 240, CR: 210, PA: 180, DO: 170, UY: 150, PY: 140, SV: 120, HN: 110,
  NI: 80, CU: 60, PR: 70, CA: 90, GB: 85, DE: 70, FR: 65, IT: 55, PT: 45, NL: 40, CH: 30,
  BE: 25, SE: 20, AU: 35, JP: 30, KR: 18, IN: 22, PH: 15, MA: 8, ZA: 12, NZ: 10, IE: 14,
  PL: 9, AT: 11, NO: 9, DK: 8, FI: 6, TR: 7, IL: 6, AE: 10, RU: 5, CN: 6, TH: 7, ID: 5,
  EG: 4, NG: 3, KE: 3, GR: 6, CZ: 5, RO: 4, HU: 3,
};

export function buildDemoStats(world) {
  const rnd = seeded(20261209);
  const { countries, cities } = world;
  const visits = countries.map((c) => {
    const b = BASE[c.iso2];
    return b ? Math.round(b * (0.85 + rnd() * 0.3)) : 0;
  });

  const citiesBy = new Map();
  for (const [name, ci, lat, lng, pop] of cities) {
    if (!citiesBy.has(ci)) citiesBy.set(ci, []);
    citiesBy.get(ci).push({ name, lat, lng, pop });
  }

  const ranked = visits.map((v, i) => [v, i]).filter(([v]) => v > 0).sort((a, b) => b[0] - a[0]);
  const rank = new Map(ranked.map(([, i], k) => [i, k + 1]));

  const detail = (ci) => {
    const r = seeded(9000 + ci);
    const v = visits[ci];
    const list = (citiesBy.get(ci) || []).slice(0, 6);
    let left = v;
    const top = list.map((city, k) => {
      const share = k === list.length - 1 ? left : Math.round(left * (0.38 + r() * 0.22));
      left -= share;
      return { ...city, visits: Math.max(0, share) };
    }).filter((c) => c.visits > 0).sort((a, b) => b.visits - a.visits);
    const days = Array.from({ length: 14 }, (_, k) => Math.round((v / 30) * (0.45 + r() * 0.7) * (0.6 + k / 20)));
    return {
      visits: v,
      audios: Math.round(v * (0.14 + r() * 0.08)),
      cities: top,
      cityCount: v ? Math.max(top.length, Math.round(Math.log2(v + 1) * 1.6)) : 0,
      rank: rank.get(ci) || null,
      days,
      lastMinutes: v ? 1 + Math.floor(r() * (v > 500 ? 6 : 50)) : null,
    };
  };

  const recent = Array.from({ length: 14 }, (_, k) => {
    let pick = ranked[0][1];
    let x = rnd() * ranked.reduce((s, [v]) => s + Math.sqrt(v), 0);
    for (const [v, i] of ranked) { x -= Math.sqrt(v); if (x <= 0) { pick = i; break; } }
    const cs = citiesBy.get(pick) || [];
    const city = cs.length ? cs[Math.floor(rnd() * Math.min(cs.length, 4))].name : null;
    return { country: pick, city, minutes: 1 + k * 3 + Math.floor(rnd() * 3) };
  });

  return {
    visits,
    detail,
    recent,
    total: visits.reduce((a, b) => a + b, 0),
    countryCount: ranked.length,
  };
}

// Visitor location. Prototype: the browser asks a free IP-geolocation service.
// Production: Laravel resolves the IP server-side, so the visitor's IP never goes to a third party.
const TZ = {
  'America/Guayaquil': 'EC', 'America/Bogota': 'CO', 'America/Lima': 'PE', 'America/Mexico_City': 'MX',
  'America/Santiago': 'CL', 'America/Argentina/Buenos_Aires': 'AR', 'America/Caracas': 'VE',
  'America/La_Paz': 'BO', 'America/Montevideo': 'UY', 'America/Asuncion': 'PY', 'America/Panama': 'PA',
  'America/Costa_Rica': 'CR', 'America/Guatemala': 'GT', 'America/El_Salvador': 'SV', 'America/Tegucigalpa': 'HN',
  'America/Managua': 'NI', 'America/Santo_Domingo': 'DO', 'America/Havana': 'CU', 'America/Sao_Paulo': 'BR',
  'Europe/Madrid': 'ES', 'America/New_York': 'US', 'America/Chicago': 'US', 'America/Los_Angeles': 'US',
  'America/Denver': 'US', 'Europe/London': 'GB', 'Europe/Paris': 'FR', 'Europe/Berlin': 'DE', 'Europe/Rome': 'IT',
};

export async function locateVisitor() {
  try {
    const ctrl = new AbortController();
    const timer = setTimeout(() => ctrl.abort(), 3500);
    const res = await fetch('https://get.geojs.io/v1/ip/geo.json', { signal: ctrl.signal });
    clearTimeout(timer);
    if (res.ok) {
      const j = await res.json();
      if (j.country_code && j.latitude) {
        return { iso2: j.country_code, city: j.city || null, lat: +j.latitude, lng: +j.longitude, source: 'ip' };
      }
    }
  } catch { /* offline, blocked or slow: fall back */ }
  return guessFromTimezone();
}

// Instant, rough guess from the browser's time zone (no network). Used while the IP lookup is on its way.
export function guessFromTimezone() {
  const tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
  return { iso2: TZ[tz] || 'EC', city: null, lat: null, lng: null, source: TZ[tz] ? 'timezone' : 'default' };
}
