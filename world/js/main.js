import { Globe } from './globe.js?v=20261215-1';
import { buildDemoStats, locateVisitor, guessFromTimezone } from './data.js?v=20261215-1';

const $ = (s) => document.querySelector(s);
// ?embed: the globe lives inside the hero page (an iframe in its second section). The page header is the hero's,
// and the mouse wheel must scroll the page, not zoom the globe.
const embedded = new URLSearchParams(location.search).has('embed');
if (embedded) document.documentElement.classList.add('is-embed');

const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
const fmt = (n) => String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const fold = (s) => s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
const pad = (n) => String(n).padStart(2, '0');

// The globe opens centred on the visitor. Their IP lookup runs alongside the map download; if it isn't back
// within ~1.2 s, the globe opens on the time-zone guess and glides over once the IP answer lands.
const locating = locateVisitor();
const [world, early] = await Promise.all([
  fetch('data/world.json').then((r) => r.json()),
  Promise.race([locating, new Promise((res) => setTimeout(() => res(null), 1200))]),
]);
const C = world.countries;
const stats = buildDemoStats(world);
const byIso = new Map(C.map((c, i) => [c.iso2, i]).filter(([k]) => k));

function placeOf(loc) {
  const c = C[byIso.get(loc.iso2) ?? byIso.get('EC')];
  return { lat: loc.lat ?? c.lat, lng: loc.lng ?? c.lng };
}

// ── globe ────────────────────────────────────────────────────────────────
let globe = null;
try {
  globe = new Globe($('#globe'), world, stats.visits, {
    reducedMotion: reduced, start: placeOf(early || guessFromTimezone()), wheelNeedsKey: embedded,
    // embedded: the globe sits to the right (desktop) or a little higher (phones), leaving room for the join column
    home: embedded ? { desktop: 0.8, mobile: 0.84, x: 0.2, y: 0.1 } : {},
  });
} catch (err) {
  console.warn('WebGL unavailable', err);
  $('#globe').remove();
  $('#fallback').hidden = false;
}

// ── header counters ──────────────────────────────────────────────────────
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
countUp($('#total'), stats.total, 2200);
$('#countries').textContent = stats.countryCount;
$('#legendMax').textContent = `${fmt(Math.max(...stats.visits))}`;

// ── ticker ───────────────────────────────────────────────────────────────
const tickerItems = stats.recent.map((r) =>
  `<span>${r.city ? `${esc(r.city)}, ` : ''}${esc(C[r.country].name)} se sumó · hace ${r.minutes} min</span>`).join('');
$('#ticker').innerHTML = tickerItems + tickerItems;

// ── visitor location ─────────────────────────────────────────────────────
let user = null;
let placed = null;          // embedded: the city the visitor chose (their brick goes there, not to their IP)
locating.then((loc) => {
  const ci = byIso.get(loc.iso2) ?? byIso.get('EC');
  const c = C[ci];
  if (embedded) {
    offerGuess(loc, ci);
    if (selected < 0 && !placed && loc.lat != null) globe?.flyTo(loc.lat, loc.lng, { duration: 2400 });
    return;
  }
  user = { ci, city: loc.city, lat: loc.lat ?? c.lat, lng: loc.lng ?? c.lng, source: loc.source };
  if (!stats.visits[ci]) { stats.visits[ci] = 1; globe?.setVisits(ci, 1); }
  const where = $('#where');
  $('#whereText').textContent = loc.city ? `${loc.city}, ${c.name}` : c.name;
  $('#youTag').textContent = `Tú · ${loc.city || c.name}`;
  where.disabled = false;
  where.title = 'Ver tu país';
  setTimeout(() => {
    globe?.setUser(user.lat, user.lng);
    if (selected < 0) globe?.flyTo(user.lat, user.lng, { duration: 2400 });   // already there unless the IP answer came late
  }, reduced ? 0 : 1500);
});
$('#where').addEventListener('click', () => user && select(user.ci));

// ── selection ────────────────────────────────────────────────────────────
const panel = $('#panel');
let selected = -1;
let hasSpun = false;

function select(ci) {
  if (ci < 0) return closePanel();
  selected = ci;
  const c = C[ci];
  const focus = user && user.ci === ci ? user : c;
  globe?.setLayout(1);
  // the first country of a visit: centre on it, spin the world once, then it rises. After that: straight there.
  globe?.focus(ci, focus.lat, focus.lng, { spin: !hasSpun });
  hasSpun = true;
  hideTip();
  renderPanel(ci);
  document.body.classList.add('is-selected');
  panel.inert = false;
  panel.scrollTop = 0;
  panel.classList.remove('is-in');
  requestAnimationFrame(() => requestAnimationFrame(() => panel.classList.add('is-in')));
}

function closePanel() {
  if (selected < 0) return;
  selected = -1;
  globe?.select(-1);
  globe?.setLayout(0);
  document.body.classList.remove('is-selected');
  panel.classList.remove('is-in');
  panel.inert = true;
}

function brickChart(days) {
  const max = Math.max(1, ...days), rows = 9;
  let d = 0;
  return days.map((v) => {
    const n = Math.max(1, Math.round((v / max) * rows));
    return `<div title="${fmt(v)}">${Array.from({ length: n }, () => `<i style="--d:${d++}"></i>`).join('')}</div>`;
  }).join('');
}

function renderPanel(ci) {
  const c = C[ci];
  const d = stats.detail(ci);
  const isYou = user && user.ci === ci;
  let i = 0;
  const r = () => `style="--i:${i++}"`;
  const maxCity = Math.max(1, ...d.cities.map((x) => x.visits));
  const people = d.visits === 1 ? 'persona construyendo desde aquí' : 'personas construyendo desde aquí';

  panel.innerHTML = `
    <button class="p-back mono reveal" ${r()} type="button" data-close>← Volver al mundo</button>
    <p class="p-kicker mono reveal" ${r()}>${d.rank ? `País ${pad(d.rank)} de ${stats.countryCount}` : 'Todavía sin ladrillos'} · ${esc(c.continent)}</p>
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
        <p>${isYou ? `Eres la primera persona de ${esc(c.name)}.` : `Nadie de ${esc(c.name)} se ha sumado todavía.`}</p>
        <p>${isYou ? 'Tu ladrillo ya está en el mapa. Ahora súmale tu voz.' : 'Sé el primer ladrillo.'}</p>
      </div>
    `}
    <div class="p-cta reveal" ${r()}>
      <p>¿Llevamos el show a ${esc(c.name)}?</p>
      <button class="btn" type="button" data-join>Únete a la construcción <span>→</span></button>
      ${d.lastMinutes ? `<p class="mono p-last">Última actividad · hace ${d.lastMinutes} min</p>` : ''}
    </div>`;

  setTimeout(() => panel.querySelectorAll('[data-count]').forEach((el) => countUp(el, +el.dataset.count, 1300)), reduced ? 0 : 450);
}

panel.addEventListener('click', (e) => {
  if (e.target.closest('[data-close]')) closePanel();
  if (e.target.closest('[data-join]')) {
    if (!embedded) return toast('Siguiente paso: grabar tu audio y dejar tu email.');
    closePanel();
    if (placed) openAudio(); else $('#city').focus();
  }
});

addEventListener('keydown', (e) => {
  if (e.key === 'Escape' && selected >= 0) closePanel();
  // "/" jumps to the search, unless you're already typing somewhere
  if (e.key === '/' && selected < 0 && !/INPUT|TEXTAREA/.test(document.activeElement?.tagName)) {
    e.preventDefault();
    $(embedded ? '#city' : '#search').focus();
  }
});

// ── globe events ─────────────────────────────────────────────────────────
const tip = $('#tip');
function hideTip() { tip.classList.remove('on'); $('#globe')?.classList.remove('is-country'); }

globe?.on('hover', (ci, x, y) => {
  const canvas = $('#globe');
  if (ci < 0 || x === undefined) { hideTip(); return; }
  const v = stats.visits[ci];
  tip.innerHTML = `<b>${esc(C[ci].name)}</b><span>${v ? `${fmt(v)} ${v === 1 ? 'persona' : 'personas'}` : 'Sin ladrillos aún'}</span>`;
  tip.style.setProperty('--x', `${x}px`);
  tip.style.setProperty('--y', `${y}px`);
  tip.classList.add('on');
  canvas.classList.add('is-country');
});

globe?.on('pick', (ci) => {
  if (ci >= 0) select(ci);
  else if (selected >= 0) closePanel();
});

const youTag = $('#youTag');
let lastCoords = 0;
globe?.on('frame', ({ lat, lng, user: u }) => {
  if (u) {
    youTag.style.transform = `translate(${u.x}px, ${u.y}px) translate(-50%, calc(-100% - 34px))`;
    // the «Tú · …» tag only greets the visitor: gone for good once they open their first country
    youTag.classList.toggle('on', u.visible && (embedded ? !!placed && selected < 0 : !hasSpun));
  }
  const now = performance.now();
  if (now - lastCoords < 90) return;
  lastCoords = now;
  $('#coords').textContent =
    `${Math.abs(lat).toFixed(2)}° ${lat >= 0 ? 'N' : 'S'} · ${Math.abs(lng).toFixed(2)}° ${lng >= 0 ? 'E' : 'O'}`;
});

// ── search ───────────────────────────────────────────────────────────────
const input = $('#search'), list = $('#results');
const index = C.map((c, i) => ({ i, key: fold(c.name) })).sort((a, b) => C[a.i].name.localeCompare(C[b.i].name, 'es'));
let active = -1, matches = [];

function renderResults() {
  const q = fold(input.value.trim());
  matches = q ? index.filter((x) => x.key.includes(q)).sort((a, b) => a.key.indexOf(q) - b.key.indexOf(q)).slice(0, 7) : [];
  active = matches.length ? 0 : -1;
  list.innerHTML = matches.map((m, k) => {
    const v = stats.visits[m.i];
    return `<li role="option" id="opt-${k}" data-i="${m.i}" aria-selected="${k === active}">${esc(C[m.i].name)}<span>${v ? fmt(v) : '—'}</span></li>`;
  }).join('') || (q ? '<li aria-disabled="true">Sin resultados</li>' : '');
  list.hidden = !q;
  input.setAttribute('aria-expanded', String(!!q));
  input.setAttribute('aria-activedescendant', active >= 0 ? `opt-${active}` : '');
}
function choose(i) {
  input.value = ''; renderResults(); input.blur();
  select(i);
}
input.addEventListener('input', renderResults);
input.addEventListener('keydown', (e) => {
  if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
    e.preventDefault();
    if (!matches.length) return;
    active = (active + (e.key === 'ArrowDown' ? 1 : -1) + matches.length) % matches.length;
    list.querySelectorAll('li').forEach((li, k) => li.setAttribute('aria-selected', String(k === active)));
    input.setAttribute('aria-activedescendant', `opt-${active}`);
  } else if (e.key === 'Enter' && active >= 0) {
    choose(matches[active].i);
  } else if (e.key === 'Escape') {
    input.value = ''; renderResults();
  }
});
list.addEventListener('pointerdown', (e) => {
  const li = e.target.closest('li[data-i]');
  if (li) { e.preventDefault(); choose(+li.dataset.i); }
});
input.addEventListener('blur', () => setTimeout(() => { list.hidden = true; }, 120));

// ── toast ────────────────────────────────────────────────────────────────
let toastTimer;
function toast(msg) {
  const t = $('#toast');
  t.textContent = msg;
  t.classList.add('on');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => t.classList.remove('on'), 2600);
}

// ── embedded: «¿A dónde llevamos esto?» (team, WhatsApp 2026-12-10) ─────────
// Type your city → the globe flies there and zooms in, your brick drops on it, the title becomes «Quito está en
// el mapa.» → the email («Quiero estar ahí») → the hero page opens the «Antes de irte…» audio pop-up.
// Prototype: the cities are the ~650 in data/world.json plus every country; production searches GeoNames (any city).
const ask = $('#ask');
const askTitle = $('#askTitle');
const cityInput = $('#city'), cityList = $('#cityResults');
const showStep = (name) => ask.querySelectorAll('.ask-step').forEach((el) => { el.hidden = el.dataset.step !== name; });
const places = [
  ...world.cities.map(([name, ci, lat, lng, pop]) => ({ name, ci, lat, lng, pop, key: fold(name), sub: C[ci].name })),
  ...C.map((c, ci) => ({ name: c.name, ci, lat: c.lat, lng: c.lng, pop: -1, key: fold(c.name), sub: 'País' })),
];
let cityMatches = [], cityActive = -1;

function renderCities() {
  const q = fold(cityInput.value.trim());
  cityMatches = q ? places.filter((p) => p.key.includes(q))
    .sort((a, b) => (b.key.startsWith(q) - a.key.startsWith(q)) || (b.pop - a.pop))
    .slice(0, 6) : [];
  cityActive = cityMatches.length ? 0 : -1;
  cityList.innerHTML = cityMatches.map((p, k) =>
    `<li role="option" id="city-${k}" data-k="${k}" aria-selected="${k === cityActive}">${esc(p.name)}<span>${esc(p.sub)}</span></li>`).join('')
    || (q ? '<li aria-disabled="true">No la encontramos. Prueba con tu país.</li>' : '');
  cityList.hidden = !q;
  cityInput.setAttribute('aria-expanded', String(!!q));
  cityInput.setAttribute('aria-activedescendant', cityActive >= 0 ? `city-${cityActive}` : '');
}

function place(p) {
  placed = p;
  user = { ci: p.ci, city: p.sub === 'País' ? null : p.name, lat: p.lat, lng: p.lng };
  cityInput.value = ''; renderCities(); cityInput.blur();
  closePanel();
  if (!stats.visits[p.ci]) { stats.visits[p.ci] = 1; globe?.setVisits(p.ci, 1); }
  globe?.flyTo(p.lat, p.lng, { duration: 1800 });
  if (globe) globe.zoomTarget = 1.45;                             // close in on the city
  setTimeout(() => globe?.setUser(p.lat, p.lng), reduced ? 0 : 1000);   // the brick drops once we're there
  $('#youTag').textContent = `Tú · ${p.name}`;
  ask.querySelectorAll('[data-city]').forEach((el) => { el.textContent = p.name; });
  setTitle(`${p.name} está en el mapa.`);
  showStep('email');
  $('#emailError').textContent = '';
  if (!matchMedia('(pointer: coarse)').matches) setTimeout(() => $('#email').focus({ preventScroll: true }), 300);
}

function resetCity() {
  placed = null;
  setTitle('¿A dónde llevamos esto?');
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

// «¿Estás en Quito?»: one tap puts the brick where the IP says they are
function offerGuess(loc, ci) {
  if (!loc.city || placed) return;
  const k = fold(loc.city);
  const p = places.find((x) => x.ci === ci && x.key === k)
    || { name: loc.city, ci, lat: loc.lat ?? C[ci].lat, lng: loc.lng ?? C[ci].lng, pop: 0, key: k, sub: C[ci].name };
  const btn = $('#guess');
  btn.innerHTML = `¿Estás en <b>${esc(p.name)}</b>? Ponme ahí <span aria-hidden="true">→</span>`;
  btn.hidden = false;
  btn.onclick = () => place(p);
}

// the hero page owns the audio pop-up (in Laravel it's all one page)
function openAudio() {
  if (!placed) return;
  parent.postMessage({ type: 'diemv:audio', city: placed.name, country: C[placed.ci].name }, location.origin);
}

if (embedded) {
  ask.hidden = false;
  cityInput.addEventListener('input', renderCities);
  cityInput.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      e.preventDefault();
      if (!cityMatches.length) return;
      cityActive = (cityActive + (e.key === 'ArrowDown' ? 1 : -1) + cityMatches.length) % cityMatches.length;
      cityList.querySelectorAll('li').forEach((li, k) => li.setAttribute('aria-selected', String(k === cityActive)));
      cityInput.setAttribute('aria-activedescendant', `city-${cityActive}`);
    } else if (e.key === 'Enter' && cityActive >= 0) {
      e.preventDefault();
      place(cityMatches[cityActive]);
    } else if (e.key === 'Escape') {
      cityInput.value = ''; renderCities();
    }
  });
  cityList.addEventListener('pointerdown', (e) => {
    const li = e.target.closest('li[data-k]');
    if (li) { e.preventDefault(); place(cityMatches[+li.dataset.k]); }
  });
  cityInput.addEventListener('blur', () => setTimeout(() => { cityList.hidden = true; }, 120));

  $('#emailForm').addEventListener('submit', (e) => {
    e.preventDefault();
    const email = $('#email').value.trim();
    const error = !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email) ? 'Revisa tu email.'
      : !$('#consent').checked ? 'Marca la casilla para que podamos escribirte.' : '';
    $('#emailError').textContent = error;
    if (error) return;
    showStep('done');                 // production: POST to Laravel (email, city, consent), then this
    openAudio();
  });
  $('#openAudio').addEventListener('click', openAudio);
  ask.addEventListener('click', (e) => { if (e.target.closest('[data-change]')) resetCity(); });

  // the hero's «¿A dónde llevamos esto?» / «Únete» buttons land here
  addEventListener('message', (e) => {
    if (e.origin !== location.origin || e.data?.type !== 'diemv:focus-city') return;
    if (!placed) cityInput.focus({ preventScroll: true });
  });
}
