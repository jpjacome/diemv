// Experiment (JPJ, 2026-12-15): the brick is the page, and you walk around it. The brick is the hero's own
// (brick.js, same proportions). Inicio is on one end; each long side holds two related sections side by side and you
// slide from one to the other (no backing off); at a corner the brick backs off, turns on the spot (around its
// vertical axis, like a brick on a table) and comes back in on the next face. You enter a long side on the half next
// to the face you came from and leave it by the other half, so the walk goes on in the same direction.
// The top, with the three holes, and the other end are free (kept for something else); the top shows in every turn.
//
// Two layers, one pose:
//  · a CSS 3D box whose faces are the live sections (links, text, the WebGL globe), a normal page at rest;
//  · the exact hero brick in three.js (lines, light edge, grain, holes) on a clear canvas on top.
// The CSS perspective is set to the three.js camera's (30°, the hero's), so both draw the brick in the same place.
// The canvas's opacity is how much "bare brick" covers the sections: 1 in the intro, part of it while turning, 0 at rest.
import * as THREE from 'three';
import { BRICK, buildBrick } from '../landing/brick.js';
import { Globe } from '../landing/globe.js';
import { $, config, esc, fmt, getJSON, located, pad2, reduced, summary, worldData } from '../landing/shared.js';

const stage = $('#stage');
const brickEl = $('#brick');
const faces = [...document.querySelectorAll('.face')];
// the stops, in walking order: which face (data-k) and where on it (pan: −1 left half, 1 right half, 0 the whole face)
const STOPS = [...document.querySelectorAll('.stop')].map((el) => ({
  el,
  id: el.id,
  k: Number(el.closest('.face').dataset.k),
  pan: el.classList.contains('stop-a') ? -1 : el.classList.contains('stop-b') ? 1 : 0,
}));
const capTop = $('.cap-top'), capBottom = $('.cap-bottom');
const holes = [...capTop.querySelectorAll('i')];
const navLinks = [...document.querySelectorAll('.lab-nav a')];
const N = STOPS.length;

const { L, W: BW, H: BH, POSE_Y, HOLE_R, HOLE_STEP } = BRICK;   // brick units: L long, BH tall, BW deep
const FOV = 30;                                    // the hero's camera
const TAN = Math.tan((FOV / 2) * Math.PI / 180);
const PITCH = Math.atan(0.62);                     // the hero looks down on it from (0, 0.62 d, d)
const STEP = -Math.PI / 2;                         // one face to the next
const TURN_MS = 1700;
const SLIDE_MS = 1100;                             // from one half of a long side to the other
const SKIN_TURN = 0.72;                            // how much bare brick covers the sections at the far point of a turn

let vw = 0, vh = 0;
let s = 1;                                         // px per brick unit when you're in front of a face
let persp = 0;                                     // CSS perspective, px (= the three.js camera)
let far = 0;                                       // camera distance in the zoomed-out view (the hero's intro framing)
let turn = 0;                                      // faces turned so far (keeps growing; turn mod 4 = the face in front)
let at = 0;                                        // the stop you're at
let animating = false;

const clamp01 = (t) => Math.min(1, Math.max(0, t));
const lerp = (a, b, t) => a + (b - a) * t;
const seg = (t, a, b) => clamp01((t - a) / (b - a));
const easeInOut = (t) => (t < 0.5 ? 4 * t * t * t : 1 - (-2 * t + 2) ** 3 / 2);
const easeOut = (t) => 1 - (1 - t) ** 3;
const easeOutBack = (t, c = 1.9) => 1 + (c + 1) * (t - 1) ** 3 + c * (t - 1) ** 2;
const mod4 = (n) => ((n % 4) + 4) % 4;
const onMap = () => STOPS[at].id === 'mapa';
const halfDepth = (k) => (k % 2 ? L : BW) / 2;    // from the centre to face k (long sides even, ends odd)

// ── the exact brick, in three.js; the camera stays at the origin looking down −z and the brick moves ─────────
let gl = null;
try {
  const renderer = new THREE.WebGLRenderer({ canvas: $('#brickGl'), antialias: true, alpha: true });
  renderer.setPixelRatio(Math.min(devicePixelRatio || 1, 2));
  renderer.setClearColor(0x000000, 0);
  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(FOV, 1, 0.05, 200);
  const { pose: mesh, mats } = buildBrick();
  scene.add(mesh);
  gl = { renderer, scene, camera, mesh, mats };
} catch (err) {
  console.warn('brick 3D unavailable', err);
}

// ── geometry ────────────────────────────────────────────────────────────────
function layout() {
  vw = innerWidth;
  vh = innerHeight;
  s = Math.max(vw / BW, vh / BH);                  // the smaller faces (the ends) must still cover the screen
  persp = vh / 2 / TAN;

  // zoomed out: the hero's framing at the start of its intro (24% of the width ×1.28, phones 46% ×1.3)
  const aspect = vw / vh, phone = aspect < 0.8;
  const share = phone ? 0.46 : 0.24, big = phone ? 1.3 : 1.28;
  const d = Math.max((3.7 / share) / (2 * TAN * aspect), (2.3 / 0.36) / (2 * TAN));
  far = (d * Math.hypot(1, 0.62)) / big;

  const root = document.documentElement.style;
  root.setProperty('--vw', `${vw}px`);
  root.setProperty('--vh', `${vh}px`);
  stage.style.perspective = `${persp}px`;

  const px = (n) => `${n * s}px`;
  faces.forEach((face) => {
    const k = Number(face.dataset.k);
    const w = (k % 2 ? BW : L) * s, h = BH * s;
    Object.assign(face.style, { width: `${w}px`, height: `${h}px`, left: `${-w / 2}px`, top: `${-h / 2}px` });
    face.style.transform = `rotateY(${k * 90}deg) translateZ(${px(halfDepth(k))})`;
  });
  for (const [cap, sign] of [[capTop, 1], [capBottom, -1]]) {
    Object.assign(cap.style, { width: px(L), height: px(BW), left: px(-L / 2), top: px(-BW / 2) });
    cap.style.transform = `rotateX(${sign * 90}deg) translateZ(${px(BH / 2)})`;
  }
  // the holes, exactly where buildBrick() puts them
  holes.forEach((hole, i) => Object.assign(hole.style, {
    width: px(2 * HOLE_R), height: px(2 * HOLE_R),
    left: px(L / 2 + (i - 1) * L * HOLE_STEP - HOLE_R), top: px(BW / 2 - HOLE_R),
  }));

  if (gl) {
    gl.renderer.setSize(vw, vh, false);
    gl.camera.aspect = aspect;
    gl.camera.updateProjectionMatrix();
  }
  pose(turn * STEP, 0, { pan: STOPS[at].pan, skin: 0 });
  document.body.classList.add('is-set');
}

// ── the pose: one place for both layers ─────────────────────────────────────
const _q = new THREE.Quaternion(), _qPitch = new THREE.Quaternion(), _e = new THREE.Euler();
const _pos = new THREE.Vector3(), _drop = new THREE.Vector3(), _one = new THREE.Vector3(1, 1, 1);
const _m = new THREE.Matrix4(), X = new THREE.Vector3(1, 0, 0);

/**
 * angle: the brick's turn (radians; face k is in front at k·STEP). zoom: 0 = in front of a face (the page),
 * 1 = backed off, looking down on the brick like the hero. pan: which half of a long side is in front (−1 left,
 * 1 right, 0 the middle; it fades out as you back off). drop, rx, rz: the hero's intro (brick units, radians).
 * skin: how much bare brick covers the sections (0 = the website, 1 = only the brick).
 */
function pose(angle, zoom, { pan = 0, drop = 0, rx = 0, rz = 0, skin = SKIN_TURN * clamp01(zoom) } = {}) {
  const k = Math.round(angle / STEP);
  const near = persp / s + lerp(halfDepth(k), halfDepth(k + 1), Math.abs(angle / STEP - k));
  const dist = near * (far / near) ** zoom;          // even in scale, not in distance, so it doesn't rush at the end
  _qPitch.setFromAxisAngle(X, PITCH * zoom);
  _q.setFromEuler(_e.set(rx, angle, rz)).premultiply(_qPitch);
  _pos.set(-pan * (L / 4) * (1 - clamp01(zoom)), 0, -dist).add(_drop.set(0, drop, 0).applyQuaternion(_qPitch));

  // CSS: same matrix, y flipped (CSS y points down), in px, with the screen plane at z = 0
  const e = _m.compose(_pos, _q, _one).elements;
  const css = [
    e[0], -e[1], e[2], 0,
    -e[4], e[5], -e[6], 0,
    e[8], -e[9], e[10], 0,
    e[12] * s, -e[13] * s, e[14] * s + persp, 1,
  ];
  brickEl.style.transform = `matrix3d(${css.map((v) => v.toFixed(6)).join(',')})`;

  if (!gl) return;
  gl.renderer.domElement.style.opacity = skin.toFixed(3);
  if (skin <= 0.001) return;
  gl.mesh.position.copy(_pos);
  gl.mesh.quaternion.copy(_q);
  const now = performance.now() / 1000;
  for (const m of gl.mats) m.uniforms.uTime.value = now;
  gl.renderer.render(gl.scene, gl.camera);
}

// ── moving: a slide along a long side, or a turn at a corner ─────────────────
/** target may run past the ends (−1, N): that sets the direction and wraps round. */
function go(target, { push = true } = {}) {
  if (animating) return;
  const dir = Math.sign(target - at);
  const next = ((target % N) + N) % N;
  if (next === at) return;
  const from = STOPS[at], to = STOPS[next];

  let delta = mod4(to.k - turn);                  // faces to turn: the shortest way, or half round the way you go
  if (delta === 3) delta = -1;
  if (delta === 2) delta = 2 * dir;

  const startAngle = turn * STEP;
  turn += delta;
  const endAngle = turn * STEP;
  at = next;
  setActive(push);

  if (reduced) {
    pose(endAngle, 0, { pan: to.pan, skin: 0 });
    globe?.setRunning(onMap());
    return;
  }

  animating = true;
  globe?.setRunning(true);
  const slide = delta === 0;
  document.body.classList.toggle('is-turning', !slide);
  const duration = slide ? SLIDE_MS : TURN_MS + (Math.abs(delta) - 1) * 500;
  const t0 = performance.now();

  const frame = (now) => {
    const p = clamp01((now - t0) / duration);
    if (slide) {
      // along the same side: it just slides, like a horizontal scroll
      pose(endAngle, 0, { pan: lerp(from.pan, to.pan, easeInOut(p)), skin: 0 });
    } else {
      // back off, turn, come back in; the phases overlap so it never stops
      const out = easeInOut(seg(p, 0, 0.36));
      const back = easeInOut(seg(p, 0.64, 1));
      const spin = easeInOut(seg(p, 0.2, 0.8));
      pose(lerp(startAngle, endAngle, spin), out * (1 - back), { pan: lerp(from.pan, to.pan, spin) });
    }
    if (p < 1) {
      requestAnimationFrame(frame);
    } else {
      animating = false;
      document.body.classList.remove('is-turning');
      globe?.setRunning(onMap());
    }
  };
  requestAnimationFrame(frame);
}

function setActive(push) {
  STOPS.forEach((stop, k) => { stop.el.inert = k !== at; });
  navLinks.forEach((a, k) => (k === at ? a.setAttribute('aria-current', 'true') : a.removeAttribute('aria-current')));
  document.body.dataset.stop = STOPS[at].id;
  $('#faceNo').textContent = pad2(at + 1);
  if (push) history.replaceState(null, '', `#${STOPS[at].id}`);
  $('#hint').classList.add('is-gone');
}

// ── controls: nav, keys, wheel, swipe ───────────────────────────────────────
document.addEventListener('click', (e) => {
  const link = e.target.closest('[data-go]');
  if (!link) return;
  e.preventDefault();
  go(Number(link.dataset.go));
});

addEventListener('keydown', (e) => {
  if (e.target.closest('input, textarea')) return;
  if (['ArrowDown', 'ArrowRight', 'PageDown', ' '].includes(e.key)) { e.preventDefault(); go(at + 1); }
  if (['ArrowUp', 'ArrowLeft', 'PageUp'].includes(e.key)) { e.preventDefault(); go(at - 1); }
  if (e.key === 'Home') go(0);
  if (e.key === 'End') go(N - 1);
});

// one turn per wheel gesture: wait until the wheel has been quiet before another one counts
let wheelSum = 0, wheelQuiet = 0;
addEventListener('wheel', (e) => {
  if (e.ctrlKey || e.metaKey) return;               // Ctrl/⌘ + wheel zooms the globe
  e.preventDefault();
  clearTimeout(wheelQuiet);
  wheelQuiet = setTimeout(() => { wheelSum = 0; }, 220);
  if (animating || wheelSum === null) return;
  wheelSum += e.deltaY || e.deltaX;
  if (Math.abs(wheelSum) > 50) {
    go(at + Math.sign(wheelSum));
    wheelSum = null;                                // ignore the rest of this gesture
  }
}, { passive: false });

// swipe sideways, the way you walk round the brick
let touchStart = null;
stage.addEventListener('pointerdown', (e) => {
  if (e.pointerType === 'mouse' || e.target.closest('#globe, a, button')) return;
  touchStart = { x: e.clientX, y: e.clientY };
});
addEventListener('pointerup', (e) => {
  if (!touchStart) return;
  const dx = e.clientX - touchStart.x, dy = e.clientY - touchStart.y;
  touchStart = null;
  if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy)) go(at + (dx < 0 ? 1 : -1));
});

addEventListener('resize', () => { if (!animating) layout(); });

// dev only: freeze the brick at any moment, for screenshots (brickLab.pose(-Math.PI / 4, 1))
if (import.meta.env.DEV) window.brickLab = { pose, go, STEP, POSE_Y };

// ── start on the section in the URL ─────────────────────────────────────────
at = Math.max(0, STOPS.findIndex((stop) => `#${stop.id}` === location.hash));
turn = STOPS[at].k;
layout();
setActive(false);
intro();

// ── the intro: the hero's drop, then it dives into the first section and the brick fades into the page ──────────
function intro() {
  const body = document.body;
  if (reduced || !gl) {
    $('#hint').classList.remove('is-gone');
    return;
  }
  const end = turn * STEP;
  const start = end + POSE_Y;                        // the hero's three-quarter view of that face
  const { pan } = STOPS[at];
  const t0 = performance.now();
  let raf = 0;
  animating = true;
  body.classList.add('is-intro');

  const finish = () => {
    cancelAnimationFrame(raf);
    pose(end, 0, { pan, skin: 0 });
    animating = false;
    body.classList.remove('is-intro');
    $('#hint').classList.remove('is-gone');
    globe?.setRunning(onMap());
    removeEventListener('keydown', skip, true);
    removeEventListener('pointerdown', skip, true);
    removeEventListener('wheel', skip, true);
  };
  const skip = (e) => { e.preventDefault(); e.stopPropagation(); finish(); };
  addEventListener('keydown', skip, true);
  addEventListener('pointerdown', skip, true);
  addEventListener('wheel', skip, { capture: true, passive: false });

  const frame = (now) => {
    const T = (now - t0) / 1000;
    // 0.2–1.25 s: exactly the hero: it comes down from the top and settles (a soft overshoot, no spin)
    const k = seg(T, 0.2, 1.25);
    const drop = 7 * (1 - easeOutBack(k, 0.9));
    const rx = lerp(0.18, 0, easeOut(k)), rz = lerp(-0.1, 0, easeOut(k));
    // 1.7–3.3 s: it turns its face to you and you go in; from 2.5 s the brick fades and the page is there
    const dive = easeInOut(seg(T, 1.7, 3.3));
    pose(lerp(start, end, dive), 1 - dive, { pan, drop, rx, rz, skin: T < 0.2 ? 0 : 1 - easeInOut(seg(T, 2.5, 3.3)) });
    body.style.setProperty('--intro', seg(T, 2.9, 3.4).toFixed(3));   // the header fades in at the end
    if (T < 3.4) {
      raf = requestAnimationFrame(frame);
    } else {
      finish();
    }
  };
  raf = requestAnimationFrame(frame);
}

// ── ① countdown ─────────────────────────────────────────────────────────────
const END = new Date(config.countdownEndsAt).getTime();
function tick() {
  const s = Math.max(0, Math.floor((END - Date.now()) / 1000));
  $('#days').textContent = Math.floor(s / 86400);
  $('#clock').textContent = `${Math.floor(s / 86400)} d · ${pad2(Math.floor((s % 86400) / 3600))}:${pad2(Math.floor((s % 3600) / 60))}:${pad2(s % 60)}`;
}
tick();
setInterval(tick, 1000);

// ── ② the globe on its side ─────────────────────────────────────────────────
let globe = null;
try {
  const [world, stats, early] = await Promise.all([
    worldData,
    summary,
    Promise.race([located, new Promise((res) => setTimeout(() => res(null), 1200))]),
  ]);
  $('#people').textContent = fmt(stats.total);
  $('#countries').textContent = stats.countries;
  const visits = world.countries.map((c) => stats.visits[c.iso2] || 0);
  const home = world.countries.find((c) => c.iso2 === (early?.iso2 || 'EC'));
  globe = new Globe($('#globe'), world, visits, {
    reducedMotion: reduced,
    start: { lat: early?.lat ?? home?.lat ?? -1.8, lng: early?.lng ?? home?.lng ?? -78.2 },
    wheelNeedsKey: true,
    home: { desktop: 0.8, mobile: 0.8, x: 0.2, y: -0.24 },   // phones: below the text (negative y moves it down)
  });
  globe.setRunning(onMap());
} catch (err) {
  console.warn('globe unavailable', err);
  $('#globe').remove();
}

// ── ③ the approved voices ───────────────────────────────────────────────────
const PLAY = '<svg viewBox="0 0 14 14" aria-hidden="true"><path d="M3 1.5v11l9-5.5z"/></svg>';
const PAUSE = '<svg viewBox="0 0 14 14" aria-hidden="true"><path d="M3 1.5h3v11H3zM8 1.5h3v11H8z"/></svg>';
const player = new Audio();
getJSON(config.routes.voices).then(({ voices }) => {
  if (!voices.length) return;
  const list = $('#voces-list');
  list.innerHTML = voices.map((v, k) => `<li data-k="${k}"><button type="button" aria-label="Escuchar el audio de ${esc(v.place)}">${PLAY}</button><b>${esc(v.place)}</b><span>0:${pad2(Math.round(v.duration || 0))}</span></li>`).join('');
  list.addEventListener('click', (e) => {
    const li = e.target.closest('li[data-k]');
    if (!li) return;
    const v = voices[li.dataset.k];
    const playing = li.classList.contains('is-playing');
    list.querySelectorAll('li').forEach((x) => { x.classList.remove('is-playing'); x.querySelector('button').innerHTML = PLAY; });
    if (playing) { player.pause(); return; }
    player.src = v.url;
    player.play();
    li.classList.add('is-playing');
    li.querySelector('button').innerHTML = PAUSE;
    player.onended = () => { li.classList.remove('is-playing'); li.querySelector('button').innerHTML = PLAY; };
  });
}).catch(() => {});
