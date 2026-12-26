// ① The world: «¿A dónde llevamos esto?» (team, WhatsApp 2026-12-10; one column since the meeting of 2026-12-16).
// The globe in the centre, the countdown line above it, the question and the city below. Type your city (or
// «Llévalo a mi ciudad») → the globe flies there and zooms in, your brick drops on it, the title becomes «Quito está
// en el mapa.» → the email («Quiero estar ahí») → the audio pop-up (audio.js). Clicking a country opens its panel.
import { Globe } from './globe.js';
import { $, config, esc, fmt, fold, getJSON, located, markLoaded, pad2, reduced, send, summary, worldData } from './shared.js';

const section = $('#mapa .map');
// the stroke look (meeting 2026-12-16; approved by JPJ 2026-12-21): the countries as lines, hatched as people join.
// If the outlines don't load, the globe falls back to the dots.
const [world, stats, early, borders] = await Promise.all([
  worldData,
  summary,
  Promise.race([located, new Promise((res) => setTimeout(() => res(null), 1200))]),
  getJSON(config.worldUrl.replace('world.json', 'borders.json')).catch(() => null).then((b) => { markLoaded('borders'); return b; }),
]);
const C = world.countries;
const byIso = new Map(C.map((c, i) => [c.iso2, i]).filter(([k]) => k));
const visits = C.map((c) => stats.visits[c.iso2] || 0);

function placeOf(loc) {
  const c = C[byIso.get(loc.iso2) ?? byIso.get('EC')];
  return { lat: loc.lat ?? c.lat, lng: loc.lng ?? c.lng };
}

// ── globe ────────────────────────────────────────────────────────────────
let globe = null;
try {
  globe = new Globe($('#globe'), world, visits, {
    reducedMotion: reduced,
    start: placeOf(early || { iso2: 'EC' }),
    wheelNeedsKey: true,                                     // the wheel scrolls the page; Ctrl/⌘ + wheel zooms
    home: { x: 0 },                                          // centred; fitGlobe() sizes it
    borders,
  });
  // two WebGL canvases on one page: draw the globe only while the map is in front, or while the brick turns
  // (it can be on a face that shows). brick-page.js says where we are.
  const running = () => globe.setRunning(document.body.dataset.stop === 'mapa');
  document.addEventListener('diemv:moving', () => globe.setRunning(true));
  document.addEventListener('diemv:stop', running);
  running();
} catch (err) {
  console.warn('WebGL unavailable', err);
  $('#globe').remove();
  $('#fallback').hidden = false;
} finally {
  markLoaded('globe');                                       // the loader can let the brick go in
}

// the globe sits in the room between the line on top and the question below.
// Layout sizes, not screen boxes: the face is inside a 3D transform.
function fitGlobe() {
  if (!globe) return;
  const w = section.clientWidth, h = section.clientHeight;
  if (!w || !h) return;
  const phone = w < 820;
  const below = (el) => el.offsetTop + el.offsetHeight;
  const top = Math.max(below($('#worldTop')), phone ? below($('#worldVoice')) : 0);
  const bottom = $('#ask').offsetTop;
  // about 70% of what it was on 2026-12-21 (meeting of that day): the words around it have room
  const size = Math.max(160, Math.min(bottom - top, w - 16)) * (phone ? 0.92 : 1.12);
  const centre = (top + bottom) / 2;
  const frac = size / (w >= h ? h : w);                              // share of the side that limits the camera
  globe.setHome({ desktop: frac, mobile: frac, y: (h / 2 - centre) / h });
}
fitGlobe();
document.fonts?.ready.then(fitGlobe);
let fitTimer;
addEventListener('resize', () => { clearTimeout(fitTimer); fitTimer = setTimeout(fitGlobe, 120); });

if (early === null) {
  located.then((loc) => { if (selected < 0 && !placed && loc.lat != null) globe?.flyTo(loc.lat, loc.lng, { duration: 2400 }); });
}

// ── the cities that have joined, the newest first; pick one and it's like searching it ────────────────────────
if (stats.cities.length) {
  $('#cityNames').innerHTML = stats.cities.map((p, k) => `<li><button type="button" data-k="${k}" title="${esc(p.sub)}">${esc(p.name)}</button></li>`).join('');
  $('#cityNames').addEventListener('click', (e) => {
    const button = e.target.closest('button');
    if (button) place(stats.cities[button.dataset.k]);
  });
  $('#worldCities').hidden = false;
}

// ── country panel ────────────────────────────────────────────────────────
const panel = $('#panel');
let selected = -1;
let hasSpun = false;
let user = null;            // the place the visitor chose, once they chose one
let placed = null;

async function select(ci) {
  if (ci < 0) return closePanel();
  selected = ci;
  const c = C[ci];
  const focus = user && user.ci === ci ? user : c;
  globe?.setLayout(1);
  // the first country of a visit: centre on it, spin the world once, then it rises. After that: straight there.
  globe?.focus(ci, focus.lat, focus.lng, { spin: !hasSpun });
  hasSpun = true;
  hideTip();
  section.classList.add('is-selected');
  panel.inert = false;
  panel.classList.remove('is-in');
  panel.innerHTML = '';
  let detail;
  try {
    detail = await getJSON(config.routes.country.replace('XX', c.iso2));
  } catch {
    detail = { visits: visits[ci], audios: 0, cities: [], cityCount: 0, rank: null, days: Array(14).fill(0), lastMinutes: null };
  }
  if (selected !== ci) return;      // another country was picked meanwhile
  renderPanel(ci, detail);
  panel.scrollTop = 0;
  requestAnimationFrame(() => requestAnimationFrame(() => panel.classList.add('is-in')));
}

function closePanel() {
  if (selected < 0) return;
  selected = -1;
  globe?.select(-1);
  globe?.setLayout(0);
  section.classList.remove('is-selected');
  panel.classList.remove('is-in');
  panel.inert = true;
}

function countUp(el, to, ms = 1400) {
  if (reduced) { el.textContent = fmt(to); return; }
  const t0 = performance.now();
  const step = (now) => {
    const k = Math.min((now - t0) / ms, 1);
    el.textContent = fmt(to * (1 - Math.pow(1 - k, 3)));
    if (k < 1) requestAnimationFrame(step);
  };
  requestAnimationFrame(step);
}

function brickChart(days) {
  const max = Math.max(1, ...days), rows = 9;
  let d = 0;
  return days.map((v) => {
    const n = v ? Math.max(1, Math.round((v / max) * rows)) : 0;
    return `<div title="${fmt(v)}">${Array.from({ length: n }, () => `<i style="--d:${d++}"></i>`).join('')}</div>`;
  }).join('');
}

function renderPanel(ci, d) {
  const c = C[ci];
  const isYou = user && user.ci === ci;
  let i = 0;
  const r = () => `style="--i:${i++}"`;
  const maxCity = Math.max(1, ...d.cities.map((x) => x.visits));
  const people = d.visits === 1 ? 'persona construyendo desde aquí' : 'personas construyendo desde aquí';

  panel.innerHTML = `
    <button class="p-back mono reveal" ${r()} type="button" data-close>← Volver al mundo</button>
    <p class="p-kicker mono reveal" ${r()}>${d.rank ? `País ${pad2(d.rank)} de ${stats.countries}` : 'Todavía sin ladrillos'}</p>
    <h2 class="p-name reveal" ${r()}>${esc(c.name)}</h2>
    ${isYou ? `<p class="p-you reveal" ${r()}><i></i>Tu país${user.city ? ` · estás en ${esc(user.city)}` : ''}</p>` : ''}
    ${d.visits > 1 ? `
      <div class="p-big reveal" ${r()}><b data-count="${d.visits}">0</b><span>${people}</span></div>
      <dl class="p-stats reveal" ${r()}>
        <div><dt>Audios</dt><dd data-count="${d.audios}">0</dd></div>
        <div><dt>Ciudades</dt><dd data-count="${d.cityCount}">0</dd></div>
        <div><dt>Ranking</dt><dd>#${d.rank ?? '—'}</dd></div>
      </dl>
      ${d.cities.length ? `
        <h3 class="p-h mono reveal" ${r()}>Ciudades que más suenan</h3>
        <ol class="p-cities reveal" ${r()}>
          ${d.cities.map((x, k) => `
            <li class="${isYou && user.city && fold(user.city) === fold(x.name) ? 'is-you' : ''}">
              <b>${esc(x.name)}</b>
              <span class="p-bar"><i style="--w:${(x.visits / maxCity) * 100}%;--i:${k}"></i></span>
              <em>${fmt(x.visits)}</em>
            </li>`).join('')}
        </ol>` : ''}
      <h3 class="p-h mono reveal" ${r()}>Últimos 14 días</h3>
      <div class="reveal" ${r()}>
        <div class="p-chart">${brickChart(d.days)}</div>
        <div class="p-chart-axis mono"><span>hace 14 días</span><span>hoy</span></div>
      </div>
    ` : `
      <div class="p-empty reveal" ${r()}>
        <p>${isYou ? `Eres de las primeras personas de ${esc(c.name)}.` : `Casi nadie de ${esc(c.name)} se ha sumado todavía.`}</p>
        <p>${isYou ? 'Tu ladrillo ya está en el mapa. Ahora súmale tu voz.' : 'Sé el primer ladrillo.'}</p>
      </div>
    `}
    <div class="p-cta reveal" ${r()}>
      <p>¿Llevamos el show a ${esc(c.name)}?</p>
      <button class="btn" type="button" data-join>${placed ? 'Envía tu audio' : 'Elige tu ciudad'} <span>→</span></button>
      ${d.lastMinutes ? `<p class="mono p-last">Última persona · hace ${d.lastMinutes < 60 ? `${d.lastMinutes} min` : d.lastMinutes < 1440 ? `${Math.round(d.lastMinutes / 60)} h` : `${Math.round(d.lastMinutes / 1440)} d`}</p>` : ''}
    </div>`;

  setTimeout(() => panel.querySelectorAll('[data-count]').forEach((el) => countUp(el, +el.dataset.count, 1300)), reduced ? 0 : 450);
}

panel.addEventListener('click', (e) => {
  if (e.target.closest('[data-close]')) closePanel();
  if (e.target.closest('[data-join]')) {
    closePanel();
    if (placed) openAudio(); else cityInput.focus({ preventScroll: true });
  }
});

addEventListener('keydown', (e) => {
  if (e.key === 'Escape' && selected >= 0) closePanel();
});

// with a country open, going up (wheel, ↑, PageUp) goes back to the whole world, not to another side of the brick.
// Listened to in the capture phase so it runs before the brick's own handlers; the rest of that wheel gesture
// (a touchpad keeps sending events) is swallowed too, so it doesn't turn the brick afterwards.
let backUntil = 0;
const canScrollUp = (el) => {
  for (let n = el; n && n !== section; n = n.parentElement) if (n.scrollTop > 0 && n.scrollHeight > n.clientHeight) return true;
  return false;
};
addEventListener('wheel', (e) => {
  if (e.timeStamp < backUntil) { e.preventDefault(); e.stopImmediatePropagation(); backUntil = e.timeStamp + 250; return; }
  if (selected < 0 || e.ctrlKey || e.metaKey || (e.deltaY || 0) >= 0 || canScrollUp(e.target)) return;
  e.preventDefault();
  e.stopImmediatePropagation();
  backUntil = e.timeStamp + 250;
  closePanel();
}, { capture: true, passive: false });
addEventListener('keydown', (e) => {
  if (selected < 0 || !['ArrowUp', 'PageUp'].includes(e.key) || e.target.closest?.('input, textarea, select')) return;
  e.preventDefault();
  e.stopImmediatePropagation();
  closePanel();
}, { capture: true });

// ── globe events ─────────────────────────────────────────────────────────
const tip = $('#tip');
function hideTip() { tip.classList.remove('on'); $('#globe')?.classList.remove('is-country'); }

globe?.on('hover', (ci, x, y) => {
  if (ci < 0 || x === undefined) { hideTip(); return; }
  const v = visits[ci];
  tip.innerHTML = `<b>${esc(C[ci].name)}</b><span>${v ? `${fmt(v)} ${v === 1 ? 'persona' : 'personas'}` : 'Sin ladrillos aún'}</span>`;
  tip.style.setProperty('--x', `${x}px`);
  tip.style.setProperty('--y', `${y}px`);
  tip.classList.add('on');
  $('#globe').classList.add('is-country');
});

globe?.on('pick', (ci) => {
  if (ci >= 0) select(ci);
  else if (selected >= 0) closePanel();
});

const youTag = $('#youTag');
globe?.on('frame', ({ user: u }) => {
  if (!u) return;
  youTag.style.transform = `translate(${u.x}px, ${u.y}px) translate(-50%, calc(-100% - 34px))`;
  youTag.classList.toggle('on', u.visible && !!placed && selected < 0);
});

// ── the join column ──────────────────────────────────────────────────────
const ask = $('#ask');
const askTitle = $('#askTitle');
const cityInput = $('#city'), cityList = $('#cityResults');
const showStep = (name) => {
  ask.querySelectorAll('.ask-step').forEach((el) => { el.hidden = el.dataset.step !== name; });
  fitGlobe();                                                // the email step is taller: the world stays above it
};
let cityMatches = [], cityActive = -1, searchSeq = 0, searchTimer;

async function searchCities() {
  const q = cityInput.value.trim();
  const seq = ++searchSeq;
  if (q.length < 2) { cityMatches = []; return renderCities(q); }
  try {
    const { results } = await getJSON(`${config.routes.cities}?q=${encodeURIComponent(q)}`);
    if (seq !== searchSeq) return;           // a newer search is on its way
    cityMatches = results;
  } catch {
    cityMatches = [];
  }
  renderCities(q);
}

function renderCities(q) {
  cityActive = cityMatches.length ? 0 : -1;
  cityList.innerHTML = cityMatches.map((p, k) =>
    `<li role="option" id="city-${k}" data-k="${k}" aria-selected="${k === cityActive}">${esc(p.name)}<span>${esc(p.sub)}</span></li>`).join('')
    || (q.length >= 2 ? '<li aria-disabled="true">No la encontramos. Prueba con tu país.</li>' : '');
  cityList.hidden = q.length < 2;
  cityInput.setAttribute('aria-expanded', String(q.length >= 2));
  cityInput.setAttribute('aria-activedescendant', cityActive >= 0 ? `city-${cityActive}` : '');
}

function place(p) {
  const ci = byIso.get(p.iso2);
  placed = p;
  document.querySelectorAll('#cityNames button').forEach((b) => b.toggleAttribute('aria-current', stats.cities[b.dataset.k].id === p.id));
  user = { ci, city: p.type === 'city' ? p.name : null, lat: p.lat, lng: p.lng };
  cityInput.value = ''; cityMatches = []; renderCities(''); cityInput.blur();
  closePanel();
  if (ci != null && !visits[ci]) { visits[ci] = 1; globe?.setVisits(ci, 1); }
  globe?.flyTo(p.lat, p.lng, { duration: 1800 });
  if (globe) globe.zoomTarget = 1.45;                                     // close in on the city
  setTimeout(() => globe?.setUser(p.lat, p.lng), reduced ? 0 : 1000);     // the brick drops once we're there
  youTag.textContent = `Tú · ${p.name}`;
  ask.querySelectorAll('[data-city]').forEach((el) => { el.textContent = p.name; });
  document.querySelectorAll('.audio [data-city]').forEach((el) => { el.textContent = p.name; });
  setTitle(`${p.name} está en el mapa.`);
  showStep('email');
  $('#emailError').textContent = '';
  if (!matchMedia('(pointer: coarse)').matches) setTimeout(() => $('#email').focus({ preventScroll: true }), 300);
}

function resetCity() {
  placed = null;
  document.querySelectorAll('#cityNames [aria-current]').forEach((b) => b.removeAttribute('aria-current'));
  setTitle(askTitle.dataset.default);
  showStep('city');
  if (globe) globe.zoomTarget = 1;
  cityInput.focus({ preventScroll: true });
}

function setTitle(text) {
  askTitle.classList.remove('is-new');
  askTitle.textContent = text;
  void askTitle.offsetWidth;                                       // restart the animation
  askTitle.classList.add('is-new');
}

// «¿Estás en Quito? Ponme ahí»: one tap, using the place the server found for this visitor
located.then(async (loc) => {
  if (loc.source !== 'ip' || !loc.city || placed) return;
  const btn = $('#guess');
  btn.innerHTML = `¿Estás en <b>${esc(loc.city)}</b>? Ponme ahí <span aria-hidden="true">→</span>`;
  btn.hidden = false;
  btn.onclick = async () => {
    let match = null;
    try {
      const { results } = await getJSON(`${config.routes.cities}?q=${encodeURIComponent(loc.city)}`);
      match = results.find((r) => r.type === 'city' && r.iso2 === loc.iso2 && fold(r.name) === fold(loc.city))
        || results.find((r) => r.type === 'city' && r.iso2 === loc.iso2);
    } catch { /* fall back to the country */ }
    const c = C[byIso.get(loc.iso2)];
    place(match || { type: 'country', id: null, name: c?.name ?? loc.country, sub: 'País', iso2: loc.iso2, lat: c?.lat ?? loc.lat, lng: c?.lng ?? loc.lng });
  };
});

cityInput.addEventListener('input', () => { clearTimeout(searchTimer); searchTimer = setTimeout(searchCities, 140); });
cityInput.addEventListener('keydown', (e) => {
  if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
    e.preventDefault();
    if (!cityMatches.length) return;
    cityActive = (cityActive + (e.key === 'ArrowDown' ? 1 : -1) + cityMatches.length) % cityMatches.length;
    cityList.querySelectorAll('li').forEach((li, k) => li.setAttribute('aria-selected', String(k === cityActive)));
    cityInput.setAttribute('aria-activedescendant', `city-${cityActive}`);
  } else if (e.key === 'Enter') {
    e.preventDefault();
    if (cityActive >= 0) place(cityMatches[cityActive]);
  } else if (e.key === 'Escape') {
    cityInput.value = ''; cityMatches = []; renderCities('');
  }
});
cityList.addEventListener('pointerdown', (e) => {
  const li = e.target.closest('li[data-k]');
  if (li) { e.preventDefault(); place(cityMatches[+li.dataset.k]); }
});
cityInput.addEventListener('blur', () => setTimeout(() => { cityList.hidden = true; }, 120));

// «Llévalo a mi ciudad»: the highlighted city, or the first match for what was typed
$('#cityGo').addEventListener('click', async () => {
  const q = cityInput.value.trim();
  if (q.length < 2) { cityInput.focus({ preventScroll: true }); return; }
  if (!cityMatches.length) await searchCities();
  if (cityMatches.length) place(cityMatches[Math.max(0, cityActive)]);
  else { cityList.hidden = false; cityInput.focus({ preventScroll: true }); }
});

// «Quiero estar ahí»: Laravel saves the fan (and remembers them for the audio), then the pop-up opens
const emailForm = $('#emailForm');
emailForm.addEventListener('submit', async (e) => {
  e.preventDefault();
  const email = $('#email').value.trim();
  const local = !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email) ? 'Revisa tu email.'
    : !$('#consent').checked ? 'Marca la casilla para que podamos escribirte.' : '';
  $('#emailError').textContent = local;
  if (local || !placed) return;

  const button = emailForm.querySelector('button[type="submit"]');
  button.disabled = true;
  try {
    await send(config.routes.fans, {
      email,
      city_id: placed.type === 'city' ? placed.id : null,
      country_code: placed.iso2,
      consent: true,
      website: emailForm.elements.website.value,
    });
    showStep('done');
    document.body.dataset.joined = placed.name;   // the messages section's «Envía tu audio» now opens the pop-up
    openAudio();
  } catch (err) {
    $('#emailError').textContent = err.message;
  } finally {
    button.disabled = false;
  }
});
$('#openAudio').addEventListener('click', openAudio);
ask.addEventListener('click', (e) => { if (e.target.closest('[data-change]')) resetCity(); });

// after the email (and «Envía tu audio» later): «Antes de irte… ¿Tienes la cura para el desamor?» opens on top, the
// same action as joining (meeting 2026-12-16); its mic opens the recording pop-up (messages.js, audio.js)
function openAudio() {
  if (!placed) return;
  document.querySelectorAll('.audio [data-city]').forEach((el) => { el.textContent = placed.name; });
  document.dispatchEvent(new CustomEvent('diemv:cura'));
}

// «¿A dónde llevamos esto?» and «Graba tu respuesta» (before the email) land here, once the brick has turned
document.addEventListener('diemv:focus-city', () => { if (!placed) cityInput.focus({ preventScroll: true }); });

// ── toast ────────────────────────────────────────────────────────────────
let toastTimer;
export function toast(msg) {
  const t = $('#toast');
  t.textContent = msg;
  t.classList.add('on');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => t.classList.remove('on'), 2600);
}
