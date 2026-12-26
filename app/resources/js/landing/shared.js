// What the hero, the map and the pop-up share: the page's config, the API, and the data they all show.
export const config = JSON.parse(document.getElementById('diemv-config').textContent);
export const $ = (s) => document.querySelector(s);
export const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
export const fmt = (n) => String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
export const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
export const fold = (s) => s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
export const pad2 = (n) => String(n).padStart(2, '0');

const csrf = document.querySelector('meta[name="csrf-token"]').content;

export async function getJSON(url) {
  const res = await fetch(url, { headers: { Accept: 'application/json' } });
  if (!res.ok) throw new Error(`HTTP ${res.status}`);
  return res.json();
}

/** POST JSON or FormData. Throws an Error whose message can be shown to the visitor, in Spanish. */
export async function send(url, body) {
  const isForm = body instanceof FormData;
  let res;
  try {
    res = await fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      keepalive: !isForm,                // a click out leaves the page; the stat still arrives
      headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, ...(isForm ? {} : { 'Content-Type': 'application/json' }) },
      body: isForm ? body : JSON.stringify(body),
    });
  } catch {
    throw new Error('No hay conexión. Revisa tu internet y prueba otra vez.');
  }
  const data = res.status === 204 ? null : await res.json().catch(() => null);
  if (res.ok) return data;
  const error = new Error(
    res.status === 422 && data?.errors ? Object.values(data.errors)[0][0]
      : res.status === 429 ? 'Vas muy rápido. Espera un momento y prueba otra vez.'
      : res.status === 419 ? 'La página estuvo abierta mucho tiempo. Recárgala y prueba otra vez.'
      : res.status === 403 && data?.message ? data.message
      : 'Algo salió mal. Prueba otra vez en un momento.',
  );
  error.status = res.status;
  throw error;
}

// ── the loader (JPJ 2026-12-21): the intro brick is the page loading. «Construyendo» and its meter fill with what
// the world really needs before it shows; brick-page.js goes in once everything is in. map.js marks the last two.
const LOAD_STEPS = ['fonts', 'world', 'summary', 'borders', 'globe'];
const loadedSteps = new Set();
export function markLoaded(step) { loadedSteps.add(step); }
export const loadProgress = () => loadedSteps.size / LOAD_STEPS.length;
const mark = (step) => () => markLoaded(step);
document.fonts.ready.then(mark('fonts'), mark('fonts'));

// Countries with their dots, for the globe (static file) and the live numbers (from Laravel)
export const worldData = getJSON(config.worldUrl);
export const summary = getJSON(config.routes.world);
worldData.then(mark('world'), mark('world'));
summary.then(mark('summary'), mark('summary'));

// Where the visitor is: the server resolves it; if it can't (local network, timeout), the browser's time zone.
const TZ = {
  'America/Guayaquil': 'EC', 'America/Bogota': 'CO', 'America/Lima': 'PE', 'America/Mexico_City': 'MX',
  'America/Santiago': 'CL', 'America/Argentina/Buenos_Aires': 'AR', 'America/Caracas': 'VE',
  'America/La_Paz': 'BO', 'America/Montevideo': 'UY', 'America/Asuncion': 'PY', 'America/Panama': 'PA',
  'America/Costa_Rica': 'CR', 'America/Guatemala': 'GT', 'America/El_Salvador': 'SV', 'America/Tegucigalpa': 'HN',
  'America/Managua': 'NI', 'America/Santo_Domingo': 'DO', 'America/Havana': 'CU', 'America/Sao_Paulo': 'BR',
  'Europe/Madrid': 'ES', 'America/New_York': 'US', 'America/Chicago': 'US', 'America/Los_Angeles': 'US',
  'America/Denver': 'US', 'Europe/London': 'GB', 'Europe/Paris': 'FR', 'Europe/Berlin': 'DE', 'Europe/Rome': 'IT',
};
export function guessFromTimezone() {
  const tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
  return { iso2: TZ[tz] || 'EC', city: null, lat: null, lng: null, source: 'timezone' };
}
export const located = getJSON(config.routes.location)
  .then((loc) => (loc?.iso2 ? { ...loc, source: 'ip' } : guessFromTimezone()))
  .catch(() => guessFromTimezone());

/** Fire-and-forget stats: plays, shares, clicks out (`subject`: spotify, tickets…), the sponsor seen or clicked. */
export function track(type, voiceMessageId = null, extra = {}) {
  send(config.routes.events, { type, voice_message_id: voiceMessageId, ...extra }).catch(() => {});
}
