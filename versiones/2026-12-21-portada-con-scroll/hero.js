// DIEM V · Construcción — hero
// Three layers: the background shader (#bg), the headline (HTML), the brand brick in 3D on a clear canvas (#scene),
// so the title sits between the background and the brick. Intro:
//   flat red → the brick comes down from the top to the centre → it shrinks and settles on top of the headline
//   («150 días. Una ciudad. Un show.», under a small «Construcción») while the gradient fades in → the page fades in.
//   Then idle: the brick floats on the letters and leans toward the pointer. No spinning (rejected).
// Team, WhatsApp 2026-12-10: «Construcción» small, the 150 days bigger and counting down in real time.
import * as THREE from 'three';
import { BRICK, GRAIN, buildBrick } from './brick.js';
import { $, config, fmt, located, pad2, reduced, summary, worldData } from './shared.js';

const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
const lerp = (a, b, t) => a + (b - a) * t;
const seg = (t, a, b) => clamp((t - a) / (b - a), 0, 1);            // progress of t through [a, b]
const easeInOut = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
const easeOut = (t) => 1 - Math.pow(1 - t, 3);
const easeOutBack = (t, c = 1.9) => 1 + (c + 1) * Math.pow(t - 1, 3) + c * Math.pow(t - 1, 2);
const glsl = (hex) => {
  const c = parseInt(hex.slice(1), 16);
  return `vec3(${((c >> 16 & 255) / 255).toFixed(4)}, ${((c >> 8 & 255) / 255).toFixed(4)}, ${((c & 255) / 255).toFixed(4)})`;
};

// ── countdown to the show. The end date is set in the admin («Ajustes»); the page renders the first value ──
const END = new Date(config.countdownEndsAt);
let daysLeft = -1;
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

// ── the brick: the brand's ladrillo, as drawn (brand/ladrillo-diem.svg); built in brick.js, shared with /ladrillo ──
const { L, W, H, HALO, POSE_Y } = BRICK;
const brick = new THREE.Group();
const { pose, mats } = buildBrick();                    // pose: the animated part
scene.add(brick);
brick.add(pose);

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

// ── visitors: the same numbers the map shows ─────────────────────────────────
const visitors = Promise.all([summary, located, worldData])
  .then(([stats, loc, world]) => {
    const country = world.countries.find((x) => x.iso2 === loc.iso2);
    const name = country?.name ?? loc.country ?? '';
    $('#heroWhere').textContent = loc.city ? `${loc.city}, ${name}` : name;
    return { total: stats.total, countryCount: stats.countries };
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
// unlock the page (the intro holds the scroll) and show the hero's text; safe to call more than once
function handOver() {
  document.body.classList.remove('is-intro');
  if (!ready) { ready = true; document.body.classList.add('is-ready'); setTimeout(showVisitors, 700); }
}
// a backstop: the loop below normally does this at T_READY, but it pauses whenever the hero is off-screen (and
// never runs if WebGL fails), so the page must not depend on it to become scrollable
setTimeout(handOver, (T_END + 1) * 1000);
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
  if (T > T_READY) handOver();
  if (T > T_END) introDone = true;

  bgRenderer.render(bgScene, bgCamera);
  renderer.render(scene, camera);
}
renderer.setAnimationLoop(frame);
// rest while the hero is scrolled out of view (the map below has its own WebGL)
// A reload deeper in the page (the browser restores the scroll) starts with the hero out of view: the loop never
// runs, so skip the intro and hand over at once, or the page stays locked (is-intro = overflow hidden)
new IntersectionObserver(([e]) => {
  if (!e.isIntersecting && !introDone) { skip(); handOver(); }
  renderer.setAnimationLoop(e.isIntersecting ? frame : null);
  renderer.domElement.style.visibility = e.isIntersecting ? '' : 'hidden';   // never leave a frozen brick over the map
}).observe(screenEl);

// ── ③ the ranking (rendered by Laravel when it's switched on): bars grow when it comes into view ──
const rankList = $('#rankList');
if (rankList) {
  new IntersectionObserver(([e], io) => {
    if (e.isIntersecting) { rankList.classList.add('is-in'); io.disconnect(); }
  }, { threshold: 0.3 }).observe(rankList);
}

// ── «¿A dónde llevamos esto?» buttons scroll to the map and put the cursor in the city search ──
document.querySelectorAll('[data-ask]').forEach((a) => a.addEventListener('click', () => {
  setTimeout(() => document.dispatchEvent(new CustomEvent('diemv:focus-city')), 700);
}));
