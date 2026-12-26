import { Globe } from './globe.js?v=20261209-2';
import { buildDemoStats, locateVisitor, guessFromTimezone } from './data.js?v=20261209-2';

const $ = (s) => document.querySelector(s);
// ?embed: the globe lives inside the hero page (an iframe in its second section). The page header is the hero's,
// and the mouse wheel must scroll the page, not zoom the globe.
const embedded = new URLSearchParams(location.search).has('embed');
if (embedded) document.documentElement.classList.add('is-embed');

// Embedded, the «CONSTRUCCIÓN» behind the globe is exactly the size of the hero's headline: same letters-in-spans
// (no kerning across letters, like the hero), the full width inside the hero's margins, capped at 34% of the height.
if (embedded) {
  const word = $('.bg-word');
  word.replaceChildren(...[...word.textContent.trim()].map((ch) => Object.assign(document.createElement('span'), { textContent: ch })));
  const fitWord = () => {
    word.style.fontSize = '100px';
    const measured = [...word.children].reduce((w, s) => w + s.getBoundingClientRect().width, 0);   // exact, not rounded
    const vw = word.parentElement.clientWidth;                     // the page width without any scrollbar
    const pad = Math.min(36, Math.max(16, vw * 0.026)) + 8;          // the hero's calc(var(--pad) + 8px)
    word.style.fontSize = `${0.78 * Math.min(100 * (vw - pad * 2) / measured, innerHeight * 0.34)}px`;   // same 78% as the hero
  };
  fitWord();
  document.fonts.ready.then(fitWord);
  document.fonts.load('700 100px "General Sans"').then(fitWord);   // ready can resolve before this font has even started loading
  addEventListener('resize', fitWord);
}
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
  globe = new Globe($('#globe'), world, stats.visits, { reducedMotion: reduced, start: placeOf(early || guessFromTimezone()), wheelNeedsKey: embedded });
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
locating.then((loc) => {
  const ci = byIso.get(loc.iso2) ?? byIso.get('EC');
  const c = C[ci];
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
  if (e.target.closest('[data-join]')) toast('Siguiente paso: grabar tu audio y dejar tu email.');
});

addEventListener('keydown', (e) => {
  if (e.key === 'Escape' && selected >= 0) closePanel();
  // "/" jumps to the search, unless you're already typing somewhere
  if (e.key === '/' && selected < 0 && !/INPUT|TEXTAREA/.test(document.activeElement?.tagName)) {
    e.preventDefault();
    $('#search').focus();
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
    youTag.classList.toggle('on', u.visible && !hasSpun);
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
