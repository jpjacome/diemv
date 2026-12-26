// DIEM V · Construcción — hero
// Three layers: the background shader (#bg), the headline (HTML), the brand brick in 3D on a clear canvas (#scene),
// so the title sits between the background and the brick. Intro:
//   flat red → the brick comes down from the top to the centre → it shrinks and settles on top of the headline
//   («150 días. Una ciudad. Un show.», under a small «Construcción») while the gradient fades in → the page fades in.
//   Then idle: the brick floats on the letters and leans toward the pointer. No spinning (rejected).
// Team, WhatsApp 2026-12-10: «Construcción» small, the 150 days bigger and counting down in real time.
import * as THREE from '../../world/vendor/three.module.js';
import { buildDemoStats, locateVisitor } from '../../world/js/data.js?v=20261215-1';

const $ = (s) => document.querySelector(s);
const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
const lerp = (a, b, t) => a + (b - a) * t;
const seg = (t, a, b) => clamp((t - a) / (b - a), 0, 1);            // progress of t through [a, b]
const easeInOut = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
const easeOut = (t) => 1 - Math.pow(1 - t, 3);
const easeOutBack = (t, c = 1.9) => 1 + (c + 1) * Math.pow(t - 1, 3) + c * Math.pow(t - 1, 2);
// shaders here skip three.js colour management, so colours go in as written (same as the globe)
const exact = (hex) => new THREE.Color().setStyle(hex, THREE.LinearSRGBColorSpace);
const glsl = (hex) => {
  const c = parseInt(hex.slice(1), 16);
  return `vec3(${((c >> 16 & 255) / 255).toFixed(4)}, ${((c >> 8 & 255) / 255).toFixed(4)}, ${((c & 255) / 255).toFixed(4)})`;
};

const BRAND = { gris: '#ececec', grisOscuro: '#474747', ladrillo: '#bb3e18', naranja: '#db573c' };

const params = new URLSearchParams(location.search);
const pad2 = (n) => String(n).padStart(2, '0');

// ── countdown: 150 days to the show. The end date is a setting (the admin, in Laravel); ?fin=AAAA-MM-DD overrides it ──
const END = new Date(`${params.get('fin') || '2027-05-15'}T00:00:00-05:00`);   // placeholder: 150 days from 2026-12-15
let daysLeft = 0;
function tick() {
  const ms = Math.max(0, END - Date.now());
  const d = Math.floor(ms / 864e5), h = Math.floor(ms / 36e5) % 24, m = Math.floor(ms / 6e4) % 60, sec = Math.floor(ms / 1e3) % 60;
  $('#countdown').textContent = `${d} d · ${pad2(h)}:${pad2(m)}:${pad2(sec)}`;
  if (d !== daysLeft) {
    daysLeft = d;
    $('#days').textContent = d;
    document.querySelectorAll('[data-days]').forEach((el) => { el.textContent = d; });
  }
}
tick();
setInterval(tick, 1000);

// ── the headline: three lines, as wide as fits, capped on short screens ─────────
const title = $('#heroTitle');
function fitTitle() {
  title.style.fontSize = '100px';
  const widest = Math.max(...[...title.children].map((l) => l.getBoundingClientRect().width));
  const box = title.parentElement.clientWidth;
  const phone = innerWidth < 820;
  title.style.fontSize = `${Math.min(100 * box * (phone ? 0.96 : 0.9) / widest, innerHeight * (phone ? 0.1 : 0.105))}px`;
}

// ── renderers: background behind the title, brick in front of it ─────────────
const DPR = Math.min(window.devicePixelRatio || 1, 2);
const bgRenderer = new THREE.WebGLRenderer({ canvas: $('#bg') });
bgRenderer.setPixelRatio(DPR);
const bgScene = new THREE.Scene();
const bgCamera = new THREE.Camera();                   // unused by the shader, required by render()
const renderer = new THREE.WebGLRenderer({ canvas: $('#scene'), antialias: true, alpha: true });
renderer.setPixelRatio(DPR);
renderer.setClearColor(0x000000, 0);
const scene = new THREE.Scene();
const camera = new THREE.PerspectiveCamera(30, 1, 0.1, 200);
const LIGHT = new THREE.Vector3(-0.45, 1, 0.55).normalize();

const GRAIN = /* glsl */`
  float hash(vec2 p) { return fract(sin(dot(p, vec2(12.9898, 78.233))) * 43758.5453); }
  // film grain, still (it used to change 24 times a second and read as TV static)
  float grain(vec2 frag, float t) { return hash(frag) - 0.5; }
`;

// ── background: flat red during the intro, then the client's light gradient (their backgrounds 2, 6):
// grey at the top, sand, then orange. Its red part slowly grows and shrinks. No circles.
const RED = '#ce441f';                                  // the gradient's own bottom colour, so the fade is seamless
const bgMat = new THREE.ShaderMaterial({
  depthTest: false, depthWrite: false,
  uniforms: {
    uRes: { value: new THREE.Vector2(1, 1) },
    uTime: { value: 0 },
    uFlat: { value: 1 },       // 1 = flat red (intro) → 0 = gradient
  },
  vertexShader: /* glsl */`void main() { gl_Position = vec4(position.xy, 0.0, 1.0); }`,
  fragmentShader: /* glsl */`
    uniform vec2 uRes;
    uniform float uTime, uFlat;
    ${GRAIN}
    vec3 grad5(float y, vec3 a, vec3 b, vec3 c, vec3 d, vec3 e) {
      y = clamp(y, 0.0, 1.0) * 4.0;
      float f = smoothstep(0.0, 1.0, fract(y));
      if (y < 1.0) return mix(a, b, f);
      if (y < 2.0) return mix(b, c, f);
      if (y < 3.0) return mix(c, d, f);
      return mix(d, e, y >= 4.0 ? 1.0 : f);
    }
    void main() {
      float y = gl_FragCoord.y / uRes.y;
      // the red part grows and shrinks, slowly and evenly (one breath ≈ 10 s); the top colour stays put
      float breath = sin(uTime * 0.63) * 0.8 + sin(uTime * 0.27 + 1.7) * 0.2;   // two slow waves so it never feels mechanical
      y = pow(clamp(y, 0.0, 1.0), exp(0.38 * breath));

      vec3 day = grad5(y, ${glsl(RED)}, ${glsl('#c56e4a')}, ${glsl('#bb9a7b')}, ${glsl('#c3bdad')}, ${glsl('#dcdeda')});
      vec3 col = mix(day, ${glsl(RED)}, uFlat);

      col += grain(gl_FragCoord.xy, uTime) * 0.13 * (1.0 - uFlat);   // the intro red is truly flat: no grain until the gradient comes
      gl_FragColor = vec4(col, 1.0);
    }`,
});
const bg = new THREE.Mesh(new THREE.PlaneGeometry(2, 2), bgMat);
bg.frustumCulled = false;
bgScene.add(bg);

// ── the brick: the brand's ladrillo, as drawn (brand/ladrillo-diem.svg) ────────
// A clay brick, not a toy: a sharp block, three dark holes in the top, flat colour (Naranja top, Ladrillo sides),
// a thick Gris oscuro line on every edge and a light Gris edge around the whole thing.
const flatMat = (hex, shade = 0.06) => new THREE.ShaderMaterial({
  uniforms: { uColor: { value: exact(hex) }, uLight: { value: LIGHT }, uTime: { value: 0 }, uShade: { value: shade } },
  vertexShader: /* glsl */`
    varying vec3 vN;
    void main() {
      vN = normalize(mat3(modelMatrix) * normal);
      gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
    }`,
  fragmentShader: /* glsl */`
    uniform vec3 uColor, uLight; uniform float uTime, uShade;
    varying vec3 vN;
    ${GRAIN}
    void main() {
      // flat like the drawing; just a hint of light so the faces separate while it turns
      float l = max(dot(normalize(vN), uLight), 0.0);
      vec3 c = uColor * (1.0 - uShade + uShade * 1.6 * l);
      c += grain(gl_FragCoord.xy, uTime) * 0.08;
      gl_FragColor = vec4(c, 1.0);
    }`,
});
const hullMat = (hex) => new THREE.ShaderMaterial({
  side: THREE.BackSide,
  uniforms: { uColor: { value: exact(hex) } },
  vertexShader: /* glsl */`void main() { gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0); }`,
  fragmentShader: /* glsl */`uniform vec3 uColor; void main() { gl_FragColor = vec4(uColor, 1.0); }`,
});

// proportions from the drawing: top long edge ≈ 2.35 × the short one, height ≈ 0.68 × the short one
const L = 3.4, W = 1.45, H = 0.99;
const brick = new THREE.Group();
const pose = new THREE.Group();                         // the animated part
scene.add(brick);
brick.add(pose);

const POSE_Y = -0.62;                                  // resting angle: long side toward the viewer, a three-quarter view
const LINE = 0.055;                                    // half-thickness of the drawn edges
const HALO = 0.08;                                     // the thin light-grey edge outside the lines
const HALO_COLOR = '#c8c8c6';                          // light grey (not the near-white Gris), so it reads as an edge
const mats = [];
{
  // the block: Naranja top, Ladrillo on every side (BoxGeometry face order: +x −x +y −y +z −z)
  const top = flatMat(BRAND.naranja, 0.05), side = flatMat(BRAND.ladrillo, 0.08);
  mats.push(top, side);
  const geo = new THREE.BoxGeometry(L, H, W);
  pose.add(new THREE.Mesh(geo, [side, side, top, side, side, side]));

  // the light edge around the whole brick
  const halo = new THREE.Mesh(geo, hullMat(HALO_COLOR));
  halo.scale.set((L + 2 * HALO) / L, (H + 2 * HALO) / H, (W + 2 * HALO) / W);
  pose.add(halo);

  // the drawn lines: a rod on each of the 12 edges, a ball on each corner so the joints are round
  const ink = flatMat(BRAND.grisOscuro, 0);
  const a = L / 2, b = H / 2, c = W / 2;
  const rod = (len) => new THREE.CylinderGeometry(LINE, LINE, len, 10, 1, true);
  for (const y of [-b, b]) for (const z of [-c, c]) {                  // along the length
    const m = new THREE.Mesh(rod(L), ink); m.rotation.z = Math.PI / 2; m.position.set(0, y, z); pose.add(m);
  }
  for (const x of [-a, a]) for (const z of [-c, c]) {                  // upright
    const m = new THREE.Mesh(rod(H), ink); m.position.set(x, 0, z); pose.add(m);
  }
  for (const x of [-a, a]) for (const y of [-b, b]) {                  // across
    const m = new THREE.Mesh(rod(W), ink); m.rotation.x = Math.PI / 2; m.position.set(x, y, 0); pose.add(m);
  }
  const ball = new THREE.SphereGeometry(LINE, 12, 8);
  for (const x of [-a, a]) for (const y of [-b, b]) for (const z of [-c, c]) {
    const m = new THREE.Mesh(ball, ink); m.position.set(x, y, z); pose.add(m);
  }

  // the three holes: dark discs on the top face, evenly spaced along the length
  const holeGeo = new THREE.CircleGeometry(0.36, 48).rotateX(-Math.PI / 2);
  for (let i = -1; i <= 1; i++) {
    const m = new THREE.Mesh(holeGeo, ink);
    m.position.set(i * L * 0.29, b + 0.003, 0);
    pose.add(m);
  }
}

// ── layout ───────────────────────────────────────────────────────────────────
// The intro brings the brick to the middle of the screen; then it settles on top of the headline block.
const screenEl = $('.screen');
const view = { w: 1, h: 1, big: 1.28, rest: 1, restLift: 0 };
function resize() {
  const w = screenEl.clientWidth, h = screenEl.clientHeight;
  view.w = w; view.h = h;
  renderer.setSize(w, h, false);
  bgRenderer.setSize(w, h, false);
  const aspect = w / h;
  camera.aspect = aspect;
  // size: the brick takes ~24% of the width on desktop, ~46% on phones (less if the headline leaves less room);
  // during the intro it is bigger: ×1.28 on desktop, ×1.3 on phones
  const phone = aspect < 0.8;
  const share = phone ? 0.46 : 0.24;
  view.big = phone ? 1.3 : 1.28;
  const tanHalf = Math.tan((camera.fov / 2) * Math.PI / 180);
  const dW = (3.7 / share) / (2 * tanHalf * aspect);
  const dH = (2.3 / 0.36) / (2 * tanHalf);
  const dist = Math.max(dW, dH);
  camera.position.set(0, dist * 0.62, dist);   // high enough to look onto the top face, like the drawing
  camera.lookAt(0, 0, 0);
  view.lift = -1;                                       // force the view offset to be set again (see frame)
  bgMat.uniforms.uRes.value.copy(bgRenderer.getDrawingBufferSize(new THREE.Vector2()));
  fitTitle();
  placeBrick();
}

// Where the brick rests: its bottom just above «Construcción», no higher than the header, never bigger than at rest.
const _v = new THREE.Vector3(), _probe = new THREE.Object3D();
function placeBrick() {
  _probe.rotation.set(0, POSE_Y, 0);
  _probe.updateMatrixWorld(true);
  camera.clearViewOffset();
  camera.updateMatrixWorld();
  let top = Infinity, bottom = -Infinity;
  const a = L / 2 + HALO, b = H / 2 + HALO, c = W / 2 + HALO;
  for (const x of [-a, a]) for (const y of [-b, b]) for (const z of [-c, c]) {
    _v.set(x, y, z).applyMatrix4(_probe.matrixWorld).project(camera);
    const py = (1 - _v.y) / 2 * view.h - view.h / 2;           // px from the screen's centre
    top = Math.min(top, py); bottom = Math.max(bottom, py);
  }
  const sTop = screenEl.getBoundingClientRect().top;
  const blockTop = $('.hero-block').getBoundingClientRect().top - sTop;   // the block isn't animated, the kicker is
  const headerBottom = $('.top').getBoundingClientRect().bottom - sTop;
  const gap = Math.max(4, view.h * 0.008);
  const room = blockTop - gap - (headerBottom + 16);
  view.rest = clamp(room / (bottom - top), 0.35, 1);
  view.restLift = view.h / 2 + bottom * view.rest - (blockTop - gap);  // shifts the picture up so its bottom sits there
  view.lift = -1;
}
resize();
addEventListener('resize', resize);
document.fonts.ready.then(resize);
document.fonts.load('700 100px "General Sans"').then(resize);   // ready can resolve before this font has even started loading

// ── visitors: the same numbers the map shows (demo data now, /api/world/stats in Laravel) ─────
const fmt = (n) => String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
const visitors = Promise.all([fetch('../world/data/world.json').then((r) => r.json()), locateVisitor()])
  .then(([world, loc]) => {
    const stats = buildDemoStats(world);
    const c = world.countries.find((x) => x.iso2 === loc.iso2) || world.countries.find((x) => x.iso2 === 'EC');
    $('#heroWhere').textContent = loc.city ? `${loc.city}, ${c.name}` : c.name;
    if (params.has('ranking')) buildRanking(world, stats);
    return stats;
  })
  .catch(() => { $('#heroLive').hidden = true; return null; });
function countUp(el, to, ms) {
  if (reduced) { el.textContent = fmt(to); return; }
  const t0 = performance.now();
  const step = (now) => {
    const k = Math.min((now - t0) / ms, 1);
    el.textContent = fmt(to * (1 - Math.pow(1 - k, 3)));
    if (k < 1) requestAnimationFrame(step);
  };
  requestAnimationFrame(step);
}
// the numbers count up once the page is in
function showVisitors() {
  visitors.then((stats) => {
    if (!stats) return;
    countUp($('#heroTotal'), stats.total, 1800);
    countUp($('#heroCountries'), stats.countryCount, 1200);
  });
}

// ── pointer: the brick leans toward the mouse ─────────────────────────────────
const mouse = { x: 0, y: 0, sx: 0, sy: 0 };
addEventListener('pointermove', (e) => {
  mouse.x = (e.clientX / view.w) * 2 - 1;
  mouse.y = (e.clientY / view.h) * 2 - 1;
});

// ── timeline ─────────────────────────────────────────────────────────────────
const T_READY = 1.75, T_END = 2.7;
let start = performance.now() / 1000 - (reduced ? T_END : 0);
let ready = false, introDone = false;
const pct = $('#pct');

function skip() { if (!introDone) start = performance.now() / 1000 - T_END; }
$('#skip').addEventListener('click', skip);
addEventListener('keydown', (e) => { if (e.key === 'Escape' || e.key === ' ') skip(); });

function frame() {
  const now = performance.now() / 1000;
  const T = now - start;

  // loading counter
  pct.textContent = String(Math.round(seg(T, 0.1, 1.4) * 100)).padStart(3, '0');

  // on flat red, the brick comes down from the top and settles in the centre (a soft overshoot, no spin)
  const k = seg(T, 0.2, 1.25);
  let y = 7 * (1 - easeOutBack(k, 0.9));
  let ry = POSE_Y, rx = lerp(0.18, 0, easeOut(k)), rz = lerp(-0.1, 0, easeOut(k));
  pose.visible = T > 0.2;

  // then it shrinks and settles on top of the headline while the gradient fades in and the lines rise
  const settle = easeInOut(seg(T, 1.45, 2.3));
  const sc = lerp(view.big, view.rest, settle);

  // scrolling to the map: the brick (pinned to the viewport) shrinks and rises faster than the page, so it
  // pulls away upward from the title and leaves through the top in the first ~40% of the scroll. Scrolling back reverses it.
  const sp = clamp(window.scrollY / view.h, 0, 1);
  const out = seg(sp, 0, 0.42);
  pose.scale.setScalar(sc * lerp(1, 0.4, easeOut(out)));
  const lift = Math.round(view.restLift * settle + view.h * 1.5 * sp);   // 1.5× the scroll: the page moves up, the brick even more
  if (lift !== view.lift) {
    view.lift = lift;
    camera.setViewOffset(view.w, view.h, 0, lift, view.w, view.h);    // shifts the picture up without changing the angle
    camera.updateProjectionMatrix();
  }
  bgMat.uniforms.uFlat.value = 1 - easeInOut(seg(T, 1.5, 2.5));

  // idle (fades in after the intro): float over the letters, sway a little, lean toward the pointer
  const idle = seg(T, T_END - 0.6, T_END + 0.6);
  mouse.sx += (mouse.x - mouse.sx) * 0.06;
  mouse.sy += (mouse.y - mouse.sy) * 0.06;
  y += idle * (Math.sin(now * 0.9) * 0.08);
  ry += idle * (Math.sin(now * 0.33) * 0.12 + mouse.sx * 0.35);
  rx += idle * (mouse.sy * 0.14);
  rz += idle * (Math.sin(now * 0.5) * 0.025);
  pose.position.y = y;
  pose.rotation.set(rx, ry, rz);

  bgMat.uniforms.uTime.value = now;
  for (const m of mats) m.uniforms.uTime.value = now;

  // hand over to the page
  if (T > T_READY - 0.3 && document.body.classList.contains('is-intro')) document.body.classList.remove('is-intro');
  if (T > T_READY && !ready) { ready = true; document.body.classList.add('is-ready'); setTimeout(showVisitors, 700); }
  if (T > T_END) introDone = true;

  bgRenderer.render(bgScene, bgCamera);
  renderer.render(scene, camera);
}
renderer.setAnimationLoop(frame);
// rest while the hero is scrolled out of view (the map below has its own WebGL)
new IntersectionObserver(([e]) => {
  renderer.setAnimationLoop(e.isIntersecting ? frame : null);
  renderer.domElement.style.visibility = e.isIntersecting ? '' : 'hidden';   // never leave a frozen brick over the map
}).observe(screenEl);

// ── ③ «¿A dónde nos vamos?»: the city ranking. Hidden at launch (team: «al comienzo no»); ?ranking shows it ──
function buildRanking(world, stats) {
  const cities = [];
  let cityCount = 0;
  stats.visits.forEach((v, ci) => {
    if (!v) return;
    const d = stats.detail(ci);
    cityCount += d.cityCount;
    d.cities.forEach((x) => cities.push({ name: x.name, country: world.countries[ci].name, visits: x.visits }));
  });
  const top = cities.sort((a, b) => b.visits - a.visits).slice(0, 5);
  const esc = (t) => String(t).replace(/[&<>"']/g, (ch) => `&#${ch.charCodeAt(0)};`);
  $('#rankList').innerHTML = top.map((x, k) => `
    <li>
      <span class="n mono">${pad2(k + 1)}</span>
      <b>${esc(x.name)}</b><em>${fmt(x.visits)}</em>
      <span class="bar"><i style="--w:${(x.visits / top[0].visits) * 100}%;--k:${k}"></i></span>
      <small>${esc(x.country)}</small>
    </li>`).join('');
  $('#rankCities').textContent = fmt(cityCount);
  $('#ranking').hidden = false;
  new IntersectionObserver(([e], io) => {
    if (e.isIntersecting) { $('#rankList').classList.add('is-in'); io.disconnect(); }
  }, { threshold: 0.3 }).observe($('#rankList'));
}

// ── the map below: «¿A dónde llevamos esto?» buttons scroll there and put the cursor in the city search ──
const mapFrame = $('#mapFrame');
document.querySelectorAll('[data-ask]').forEach((a) => a.addEventListener('click', () => {
  setTimeout(() => mapFrame.contentWindow?.postMessage({ type: 'diemv:focus-city' }, location.origin), 700);
}));

// ── the pop-up «Antes de irte…»: opened by the map once the email is in ───────
// listen to a few voices (skippable) → record or upload (max 30 s) → voice release → «Ahora eres parte de esto.»
const dialog = $('#audio');
const MAX_SEC = 30;
let city = null, sent = false;

addEventListener('message', (e) => {
  if (e.origin !== location.origin || e.source !== mapFrame.contentWindow || e.data?.type !== 'diemv:audio') return;
  city = e.data.city;
  document.querySelectorAll('[data-city]').forEach((el) => { el.textContent = city; });
  openAudio();
});

function openAudio() {
  showView(sent ? 'done' : 'record');
  if (!dialog.open) dialog.showModal();
}
function closeAudio() {
  stopVoice();
  if (recorder?.state === 'recording') recorder.stop();
  dialog.close();
}
function showView(name) {
  dialog.querySelectorAll('.audio-view').forEach((v) => { v.hidden = v.dataset.view !== name; });
}
dialog.addEventListener('click', (e) => {
  if (e.target === dialog || e.target.closest('[data-close]')) closeAudio();   // a click on the backdrop closes it too
});
dialog.addEventListener('cancel', () => { stopVoice(); if (recorder?.state === 'recording') recorder.stop(); });

// 1 · listen to others. Prototype: three made-up voices, silent; production plays approved audios.
const VOICES = [
  { city: 'Quito, Ecuador', sec: 18 },
  { city: 'Ciudad de México, México', sec: 24 },
  { city: 'Madrid, España', sec: 12 },
];
const PLAY = '<svg viewBox="0 0 16 16"><path d="M4 2.5v11l9-5.5z"/></svg>';
const PAUSE = '<svg viewBox="0 0 16 16"><path d="M3.5 2.5h3.2v11H3.5zM9.3 2.5h3.2v11H9.3z"/></svg>';
const BARS = 34;
$('#voices').innerHTML = VOICES.map((v, k) => {
  let seed = k * 9301 + 49297;
  const rnd = () => ((seed = (seed * 9301 + 49297) % 233280) / 233280);
  const bars = Array.from({ length: BARS }, (_, i) => `<i style="--h:${Math.round(18 + 82 * Math.abs(Math.sin(i * 0.55 + k)) * (0.45 + rnd() * 0.55))}%"></i>`).join('');
  return `<li class="voice" data-k="${k}">
    <button type="button" aria-label="Escuchar la voz de ${v.city}">${PLAY}</button>
    <div class="voice-body"><span class="voice-city">${v.city}</span><span class="wave">${bars}</span></div>
    <span class="voice-time mono">0:${pad2(v.sec)}</span>
  </li>`;
}).join('');
let playing = null;
function stopVoice() {
  if (!playing) return;
  cancelAnimationFrame(playing.raf);
  const li = playing.li;
  li.classList.remove('is-playing');
  li.querySelector('button').innerHTML = PLAY;
  li.querySelectorAll('.wave i').forEach((b) => b.classList.remove('on'));
  li.querySelector('.voice-time').textContent = `0:${pad2(VOICES[+li.dataset.k].sec)}`;
  playing = null;
}
$('#voices').addEventListener('click', (e) => {
  const li = e.target.closest('button') && e.target.closest('.voice');
  if (!li) return;
  const same = playing?.li === li;
  stopVoice();
  if (same) return;
  const v = VOICES[+li.dataset.k], bars = li.querySelectorAll('.wave i'), t0 = performance.now();
  li.classList.add('is-playing');
  li.querySelector('button').innerHTML = PAUSE;
  playing = { li };
  const step = (now) => {
    const k = Math.min((now - t0) / 1000 / v.sec, 1);
    bars.forEach((b, i) => b.classList.toggle('on', i / BARS < k));
    li.querySelector('.voice-time').textContent = `0:${pad2(Math.ceil(v.sec * (1 - k)))}`;
    if (k < 1) playing.raf = requestAnimationFrame(step); else stopVoice();
  };
  playing.raf = requestAnimationFrame(step);
});
$('#skipListen').addEventListener('click', () => {
  stopVoice();
  $('#listen').classList.add('is-done');
  $('#yours').scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'start' });
  $('#recBtn').focus({ preventScroll: true });
});

// 2 · your audio: record in the browser (MediaRecorder) or upload a file
const recBtn = $('#recBtn'), recBar = $('#recBar'), recTime = $('#recTime'), playback = $('#recPlayback'), recMsg = $('#recMsg');
let recorder = null, stream = null, audio = null, recStart = 0, recRaf = 0;
const fmtSec = (x) => `${Math.floor(x / 60)}:${pad2(Math.floor(x % 60))}`;

function setAudio(blob) {
  audio = blob;
  if (playback.src) URL.revokeObjectURL(playback.src);
  playback.src = URL.createObjectURL(blob);
  playback.hidden = false;
  recBtn.querySelector('span').textContent = 'Grabar de nuevo';
  updateSend();
}
function updateSend() { $('#sendAudio').disabled = !(audio && $('#voiceOk').checked); }
$('#voiceOk').addEventListener('change', updateSend);

recBtn.addEventListener('click', async () => {
  if (recorder?.state === 'recording') { recorder.stop(); return; }
  recMsg.textContent = '';
  stopVoice();
  try {
    stream = await navigator.mediaDevices.getUserMedia({ audio: true });
  } catch {
    recMsg.textContent = 'No pudimos usar tu micrófono. Puedes subir un archivo de audio.';
    return;
  }
  const chunks = [];
  recorder = new MediaRecorder(stream);
  recorder.ondataavailable = (e) => e.data.size && chunks.push(e.data);
  recorder.onstop = () => {
    cancelAnimationFrame(recRaf);
    stream.getTracks().forEach((t) => t.stop());
    recBtn.classList.remove('is-rec');
    recBtn.querySelector('span').textContent = 'Grabar';
    if (chunks.length) setAudio(new Blob(chunks, { type: recorder.mimeType }));
  };
  recorder.start();
  recStart = performance.now();
  recBtn.classList.add('is-rec');
  recBtn.querySelector('span').textContent = 'Detener';
  const step = (now) => {
    const sec = (now - recStart) / 1000;
    recBar.style.width = `${Math.min(sec / MAX_SEC, 1) * 100}%`;
    recTime.textContent = `${fmtSec(Math.min(sec, MAX_SEC))} / ${fmtSec(MAX_SEC)}`;
    if (sec >= MAX_SEC) recorder.stop(); else recRaf = requestAnimationFrame(step);
  };
  recRaf = requestAnimationFrame(step);
});

$('#recFile').addEventListener('change', (e) => {
  const file = e.target.files[0];
  e.target.value = '';
  if (!file) return;
  recMsg.textContent = '';
  if (!file.type.startsWith('audio/')) { recMsg.textContent = 'Ese archivo no es un audio.'; return; }
  if (file.size > 10 * 1024 * 1024) { recMsg.textContent = 'El archivo pesa más de 10 MB.'; return; }
  const probe = new Audio(URL.createObjectURL(file));
  probe.addEventListener('loadedmetadata', () => {
    URL.revokeObjectURL(probe.src);
    if (probe.duration > MAX_SEC + 0.5) { recMsg.textContent = `Tu audio dura más de ${MAX_SEC} segundos. Recórtalo o graba uno nuevo.`; return; }
    recBar.style.width = `${Math.min(probe.duration / MAX_SEC, 1) * 100}%`;
    recTime.textContent = `${fmtSec(probe.duration)} / ${fmtSec(MAX_SEC)}`;
    setAudio(file);
  });
  probe.addEventListener('error', () => { recMsg.textContent = 'No pudimos leer ese audio. Prueba con otro.'; });
});

// 3 · send. Prototype: nothing leaves the browser; production uploads it to Laravel for approval.
$('#sendAudio').addEventListener('click', () => {
  const btn = $('#sendAudio');
  btn.disabled = true;
  btn.firstChild.textContent = 'Enviando… ';
  setTimeout(() => {
    sent = true;
    btn.firstChild.textContent = 'Enviar mi audio ';
    playback.pause();
    showView('done');
  }, reduced ? 0 : 900);
});

// «Comparte con alguien de tu ciudad»: the phone's share sheet, or copy the link
$('#share').addEventListener('click', async () => {
  const url = location.href.split('#')[0].split('?')[0];
  const text = `Estoy en el mapa de DIEM V. Hagamos que el show llegue a ${city || 'nuestra ciudad'}.`;
  try {
    if (navigator.share) { await navigator.share({ title: 'DIEM V · Construcción', text, url }); return; }
    await navigator.clipboard.writeText(`${text} ${url}`);
    const label = $('#share span');
    label.textContent = 'Enlace copiado ✓';
    setTimeout(() => { label.textContent = 'Comparte con alguien de tu ciudad'; }, 2200);
  } catch { /* share sheet closed */ }
});
