// DIEM V · Construcción — hero
// Three layers: the background shader (#bg), the headline (HTML), the brand brick in 3D on a clear canvas (#scene),
// so the title sits between the background and the brick. Intro:
//   flat red → the brick comes down from the top to the centre → it shrinks a little while the gradient fades in
//   and «CONSTRUCCIÓN» rises behind it → the page fades in. Then idle: the brick floats over the letters
//   and leans toward the pointer. No spinning (rejected).
import * as THREE from '../../world/vendor/three.module.js';
import { buildDemoStats, locateVisitor } from '../../world/js/data.js?v=20261209-2';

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

// ── headline letters (each one rises on its own) ─────────────────────────────
const title = $('.hero-title');
[...'CONSTRUCCIÓN'].forEach((ch, i) => {
  const s = document.createElement('span');
  s.textContent = ch; s.style.setProperty('--i', i); s.setAttribute('aria-hidden', 'true');
  title.append(s);
});

// the headline always spans the full width (inside the margins), whatever the screen; capped on short screens
function fitTitle() {
  title.style.fontSize = '100px';
  const spans = [...title.children];
  const measured = spans.reduce((w, s) => w + s.getBoundingClientRect().width, 0);   // exact, not rounded
  const pad = parseFloat(getComputedStyle(document.querySelector('.hero-foot')).left) || 24;
  const target = title.clientWidth - pad * 2;   // the title's own box: the page width without the scrollbar
  // 78% of the full-width fit (Juan Pablo: smaller); the map's title uses the same factor (world/js/main.js)
  title.style.fontSize = `${0.78 * Math.min(100 * target / measured, window.innerHeight * 0.34)}px`;
}
fitTitle();
document.fonts.ready.then(fitTitle);
document.fonts.load('700 100px "General Sans"').then(fitTitle);   // ready can resolve before this font has even started loading
addEventListener('resize', fitTitle);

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
// The brick sits in the middle of the screen, over the middle of the headline (which CSS centres too).
const screenEl = $('.screen');
const view = { w: 1, h: 1, big: 1.28 };
function resize() {
  const w = screenEl.clientWidth, h = screenEl.clientHeight;
  view.w = w; view.h = h;
  renderer.setSize(w, h, false);
  bgRenderer.setSize(w, h, false);
  const aspect = w / h;
  camera.aspect = aspect;
  // final size: the brick takes ~26% of the width on desktop, ~36% on phones (the word is narrower there, so it
  // must not hide it); during the intro it is bigger: ×1.28 on desktop, ×1.6 on phones
  const phone = aspect < 0.8;
  const share = phone ? 0.36 : 0.26;
  view.big = phone ? 1.6 : 1.28;
  const tanHalf = Math.tan((camera.fov / 2) * Math.PI / 180);
  const dW = (3.7 / share) / (2 * tanHalf * aspect);
  const dH = (2.3 / 0.36) / (2 * tanHalf);
  const dist = Math.max(dW, dH);
  camera.position.set(0, dist * 0.62, dist);   // high enough to look onto the top face, like the drawing
  camera.lookAt(0, 0, 0);
  view.lift = -1;                                       // force the view offset to be set again (see frame)
  bgMat.uniforms.uRes.value.copy(bgRenderer.getDrawingBufferSize(new THREE.Vector2()));
}
resize();
addEventListener('resize', resize);

// ── visitors: the same numbers the map shows (demo data now, /api/world/stats in Laravel) ─────
const fmt = (n) => String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
const visitors = Promise.all([fetch('../world/data/world.json').then((r) => r.json()), locateVisitor()])
  .then(([world, loc]) => {
    const stats = buildDemoStats(world);
    const c = world.countries.find((x) => x.iso2 === loc.iso2) || world.countries.find((x) => x.iso2 === 'EC');
    $('#heroWhere').textContent = loc.city ? `${loc.city}, ${c.name}` : c.name;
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
const POSE_Y = -0.62;                                  // resting angle: long side toward the viewer, a three-quarter view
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

  // then it shrinks a little while the gradient fades in and the headline rises behind it
  const sc = lerp(view.big, 1, easeInOut(seg(T, 1.45, 2.3)));

  // scrolling to the map: the brick (pinned to the viewport) shrinks and rises faster than the page, so it
  // pulls away upward from the title and leaves through the top in the first ~40% of the scroll. Scrolling back reverses it.
  const sp = clamp(window.scrollY / view.h, 0, 1);
  const out = seg(sp, 0, 0.42);
  pose.scale.setScalar(sc * lerp(1, 0.4, easeOut(out)));
  const lift = Math.round(view.h * 1.5 * sp);            // 1.5× the scroll: the page moves up, the brick even more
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
