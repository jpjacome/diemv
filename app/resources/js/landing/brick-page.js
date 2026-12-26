// The homepage is the brick, and you walk round it (JPJ, 2026-12-21; from the /ladrillo experiment of 2026-12-15).
// The brick is the hero's own (brick.js, same proportions). The sections sit on three of its upright faces, in
// walking order: a long side (the world: Inicio and the map in one, meeting 2026-12-16; the ranking beside it when
// it's on), the top (music: the brick tilts up and is a speaker, JPJ and the meeting of 2026-12-21), the other long
// side (about | the footer). Both ends stay empty: the walk stops at the world and at the footer instead of going
// round, and the top touches every side, so it never crosses a face (JPJ: «it can leave a side, it cannot skip»). «¿Tienes la cura para el desamor?» is not on the brick: it opens
// on top (messages.js).
// On a long side the two sections sit side by side and you slide from one to the other (no backing off); at a corner
// the brick backs off, turns on the spot (around its vertical axis, like a brick on a table) and comes back in.
// You enter a long side on the half next to the face you came from and leave it by the other half.
// The top, with the three holes, is Música (Lucho had thought of a record player there).
//
// Two layers, one pose:
//  · a CSS 3D box whose faces are the live sections (links, forms, the WebGL globe), a normal page at rest;
//  · the exact hero brick in three.js (lines, light edge, grain, holes) on a clear canvas on top.
// The CSS perspective is set to the three.js camera's (30°, the hero's), so both draw the brick in the same place.
// The canvas's opacity is how much "bare brick" covers the sections: 1 in the intro, part of it while turning, 0 at rest.
//
// The other scripts follow along through two events: «diemv:stop» (detail.id: the section now in front, after the
// move) and «diemv:go» (detail.id, detail.focusCity: take me there).
import * as THREE from 'three';
import { BRICK, buildBrick } from './brick.js';
import { $, config, fmt, loadProgress, located, pad2, reduced, summary, worldData } from './shared.js';

const stage = $('#stage');
const brickEl = $('#brick');
const faces = [...document.querySelectorAll('.face')];
// the stops, in walking order (body[data-walk]): which face (data-k) and where on it (pan: −1 left half, 1 right
// half, 0 the whole face). Música is the top (.stop-top): no face, the brick tilts up to it.
const WALK = document.body.dataset.walk.split(' ');
const STOPS = [...document.querySelectorAll('.stop')].map((el) => ({
  el,
  id: el.id,
  view: el.querySelector('.view'),
  top: el.classList.contains('stop-top'),
  k: el.closest('.face') ? Number(el.closest('.face').dataset.k) : null,
  pan: el.classList.contains('stop-a') ? -1 : el.classList.contains('stop-b') ? 1 : 0,
})).sort((a, b) => WALK.indexOf(a.id) - WALK.indexOf(b.id));
const TOP = STOPS.findIndex((stop) => stop.top);
const discs = [...document.querySelectorAll('.disc')];
const shelves = [...document.querySelectorAll('.shelf')];
const capTop = $('.cap-top'), capBottom = $('.cap-bottom');
const holes = [...capTop.querySelectorAll('i')];
const navLinks = [...document.querySelectorAll('.nav a')];
const N = STOPS.length;
// «inicio» (old links, the «Portada» setting) is the world now
const indexOf = (id) => STOPS.findIndex((stop) => stop.id === (id === 'inicio' ? 'mapa' : id));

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
const topView = { dist: 0, x: 0, y: 0, yaw: 0 };   // the top, looking straight at you: distance, offset (brick units), quarter turn
let turn = 0;                                      // faces turned so far (keeps growing; turn mod 4 = the face in front)
let at = 0;                                        // the stop you're at
let animating = false;
let arrived = null;                                // what to do once the current move ends

const clamp01 = (t) => Math.min(1, Math.max(0, t));
const lerp = (a, b, t) => a + (b - a) * t;
const seg = (t, a, b) => clamp01((t - a) / (b - a));
const easeInOut = (t) => (t < 0.5 ? 4 * t * t * t : 1 - (-2 * t + 2) ** 3 / 2);
const mod4 = (n) => ((n % 4) + 4) % 4;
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
  // the ground it lands on in the intro (JPJ 2026-12-21: «isn't the brick falling on actual ground?»): a real floor
  // that only shows the shadows on it, a sun-like light from the upper left that the brick really casts its shadow
  // with (three.js shadow map), and a contact shadow right under it that grows and darkens as it comes down.
  // The floor and the light live in their own group, which tilts with the view but not with the fall.
  renderer.shadowMap.enabled = true;
  renderer.shadowMap.type = THREE.VSMShadowMap;      // soft, and the softness can change while it falls
  mesh.traverse((m) => { if (m.isMesh) m.castShadow = true; });
  const ground = new THREE.Group();
  const floor = new THREE.Mesh(new THREE.PlaneGeometry(60, 60).rotateX(-Math.PI / 2), new THREE.ShadowMaterial({ color: 0x2a2625, opacity: 0.42 }));
  floor.receiveShadow = true;
  floor.position.y = -BH / 2 - 0.001;
  const sun = new THREE.DirectionalLight(0xffffff, 1);
  sun.position.set(-2.6, 6, 1.6);                    // up, to the left, a little in front: the shadow falls right and back
  sun.target.position.set(0, -BH / 2, 0);
  sun.castShadow = true;
  Object.assign(sun.shadow.camera, { left: -7, right: 7, top: 7, bottom: -7, near: 0.5, far: 30 });
  sun.shadow.mapSize.set(2048, 2048);
  sun.shadow.bias = -0.0005;
  const contactMat = new THREE.ShaderMaterial({
    transparent: true, depthWrite: false,
    uniforms: { uHalf: { value: new THREE.Vector2(L / 2, BW / 2) }, uSoft: { value: 0.1 }, uOpacity: { value: 0 } },
    vertexShader: /* glsl */`
      varying vec2 vP;
      void main() { vP = position.xz; gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0); }`,
    fragmentShader: /* glsl */`
      uniform vec2 uHalf; uniform float uSoft, uOpacity;
      varying vec2 vP;
      void main() {
        vec2 d = abs(vP) - uHalf;
        float box = length(max(d, 0.0)) + min(max(d.x, d.y), 0.0);
        gl_FragColor = vec4(0.16, 0.15, 0.15, (1.0 - smoothstep(-uSoft, uSoft, box)) * uOpacity);
      }`,
  });
  const contact = new THREE.Mesh(new THREE.PlaneGeometry(L + 3, BW + 3).rotateX(-Math.PI / 2), contactMat);
  contact.position.y = -BH / 2;
  ground.add(floor, sun, sun.target, contact);
  scene.add(ground);
  gl = { renderer, scene, camera, mesh, mats, ground, sun, floor, contact, contactMat };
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

  // the top (Música): the whole brick seen from above, in the middle of the screen under its title, standing upright
  // (JPJ: «vertically»; the whiteboard of 2026-12-21); on phones lying across, small, with the player and the names below
  const bar = parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--bar')) || 64;
  let len, w, h, cy;                               // len: the brick's length on screen, px; w × h its box
  const cx = 0;
  if (phone) {
    len = Math.min(vw * 0.8, (vh * 0.24) * L / BW);
    [w, h] = [len, len * BW / L];
    cy = -vh / 2 + 160 + h / 2;
  } else {
    const above = 84 + Math.min(104, Math.max(40, vh * 0.11)) + 18;   // the header and «Música»
    const below = vh - bar - 28;
    len = Math.min(below - above, (vw * 0.3) * L / BW);
    [w, h] = [len * BW / L, len];
    cy = (above + below) / 2 - vh / 2;
  }
  const dFace = persp * L / len;                   // px per brick unit at the top's plane = persp / distance
  Object.assign(topView, { dist: dFace + BH / 2, x: cx * dFace / persp, y: -cy * dFace / persp, yaw: phone ? 0 : -Math.PI / 2 });
  root.setProperty('--top-brick-right', `${vw / 2 + cx + w / 2}px`);
  root.setProperty('--top-brick-top', `${vh / 2 + cy - h / 2}px`);
  root.setProperty('--top-brick-bottom', `${vh / 2 + cy + h / 2}px`);

  if (gl) {
    gl.renderer.setSize(vw, vh, false);
    gl.camera.aspect = aspect;
    gl.camera.updateProjectionMatrix();
  }
  restPose();
  document.body.classList.add('is-set');
}

// ── the pose: one place for both layers ─────────────────────────────────────
const _q = new THREE.Quaternion(), _qPitch = new THREE.Quaternion(), _e = new THREE.Euler();
const _pos = new THREE.Vector3(), _drop = new THREE.Vector3(), _one = new THREE.Vector3(1, 1, 1), _base = new THREE.Vector3();
const _m = new THREE.Matrix4(), X = new THREE.Vector3(1, 0, 0);

/**
 * angle: the brick's turn (radians; face k is in front at k·STEP). zoom: 0 = in front of a face (the page),
 * 1 = backed off, looking down on the brick like the hero. pan: which half of a long side is in front (−1 left,
 * 1 right, 0 the middle; it fades out as you back off). drop, rx, rz: the hero's intro (brick units, radians).
 * skin: how much bare brick covers the sections (0 = the website, 1 = only the brick).
 */
function pose(angle, zoom, { pan = 0, up = 0, drop = 0, rx = 0, rz = 0, skin = SKIN_TURN * clamp01(zoom), land = 0, lower = 0 } = {}) {
  const k = Math.round(angle / STEP);
  const near = persp / s + lerp(halfDepth(k), halfDepth(k + 1), Math.abs(angle / STEP - k));
  let dist = near * (far / near) ** zoom;            // even in scale, not in distance, so it doesn't rush at the end
  dist *= (topView.dist / dist) ** up;               // up: tilted towards the top (1 = the top looks straight at you)
  _qPitch.setFromAxisAngle(X, lerp(PITCH * zoom, Math.PI / 2, up));
  _q.setFromEuler(_e.set(rx, angle + topView.yaw * up, rz)).premultiply(_qPitch);   // upright on the top, if so
  // lower: the camera raised, so the brick sits that share of the screen's height below the middle (the intro)
  _pos.set(lerp(-pan * (L / 4) * (1 - clamp01(zoom)), topView.x, up), lerp(0, topView.y, up) - lower * vh * dist / persp, -dist);
  _base.copy(_pos);                                  // where it stands on the ground (the ground stays there)
  _pos.add(_drop.set(0, drop, 0).applyQuaternion(_qPitch));

  // CSS: same matrix, y flipped (CSS y points down), in px, with the screen plane at z = 0
  const e = _m.compose(_pos, _q, _one).elements;
  const css = [
    e[0], -e[1], e[2], 0,
    -e[4], e[5], -e[6], 0,
    e[8], -e[9], e[10], 0,
    e[12] * s, -e[13] * s, e[14] * s + persp, 1,
  ];
  brickEl.style.transform = `matrix3d(${css.map((v) => v.toFixed(6)).join(',')})`;
  if (up > 0.5) placeDiscs();

  if (!gl) return;
  gl.renderer.domElement.style.opacity = skin.toFixed(3);
  if (skin <= 0.001) return;
  gl.mesh.position.copy(_pos);
  gl.mesh.quaternion.copy(_q);
  // the ground (land: 1 in the intro, 0 otherwise). low: 0 up high, 1 on the ground
  const low = 1 - clamp01(Math.max(0, drop) / 7);
  const onGround = land > 0 && up < 1;
  gl.ground.visible = onGround;
  gl.sun.castShadow = onGround;
  if (onGround) {
    gl.ground.position.copy(_base);
    gl.ground.quaternion.copy(_qPitch);
    gl.floor.material.opacity = land * (1 - up) * lerp(0.12, 0.42, low);    // the cast shadow, fainter up high
    gl.sun.shadow.radius = lerp(14, 3, low);                                  // and blurrier
    // the contact shadow: small and faint up high, growing and darkening as it comes down
    gl.contact.rotation.y = angle;
    gl.contact.scale.setScalar(lerp(0.35, 1, low));
    gl.contactMat.uniforms.uSoft.value = lerp(0.5, 0.06, low);
    gl.contactMat.uniforms.uOpacity.value = land * (1 - up) * 0.55 * low * low;
  }
  const now = performance.now() / 1000;
  for (const m of gl.mats) m.uniforms.uTime.value = now;
  gl.renderer.render(gl.scene, gl.camera);
}

const _hole = new THREE.Vector3();
/** The speaker's cones sit in the holes: where the 3D brick draws them now, in reading order (top to bottom, left to right). */
function placeDiscs() {
  if (!discs.length) return;
  const spots = [-1, 0, 1].map((i) => {
    _hole.set(i * L * HOLE_STEP, BH / 2, 0).applyMatrix4(_m);
    const px = persp / -_hole.z;                     // px per brick unit at that depth
    return { x: vw / 2 + _hole.x * px, y: vh / 2 - _hole.y * px, r: HOLE_R * px };
  }).sort((a, b) => (a.x + a.y) - (b.x + b.y));
  discs.forEach((disc, i) => {
    const spot = spots[i];
    for (const el of [disc, shelves[i]]) {           // the cone, and its name with the line that joins them
      el.style.setProperty('--x', `${spot.x.toFixed(1)}px`);
      el.style.setProperty('--y', `${spot.y.toFixed(1)}px`);
      el.style.setProperty('--r', `${spot.r.toFixed(1)}px`);
    }
  });
}

/** Where the stop you're at puts the brick, at rest. */
function restPose() {
  if (STOPS[at].top) pose(turn * STEP, 0, { up: 1, skin: 1 });
  else pose(turn * STEP, 0, { pan: STOPS[at].pan, skin: 0 });
}

// ── moving: a slide along a long side, or a turn at a corner ─────────────────
/** target: a stop's index. Past the first or the last stop nothing moves: the walk doesn't go round the empty side. */
function go(target, { push = true, then = null } = {}) {
  if (animating || target < 0 || target >= N) return;
  const dir = Math.sign(target - at);
  const next = target;
  if (next === at) { then?.(); return; }
  const from = STOPS[at], to = STOPS[next];
  // a jump past Música (the menu) stops on the top on the way: never through the empty end
  if (TOP >= 0 && !from.top && !to.top && (at - TOP) * (next - TOP) < 0) {
    go(TOP, { push, then: () => go(next, { push, then }) });
    return;
  }
  if (from.top || to.top) { tilt(from, to, next, { push, then }); return; }

  // faces to turn: the next one, or (jumping from the menu) two, through the one in between, never the empty side
  let delta = mod4(to.k - turn);
  if (delta === 3) delta = -1;
  if (delta === 2) delta = 2 * dir;

  const startAngle = turn * STEP;
  turn += delta;
  const endAngle = turn * STEP;
  at = next;
  arrived = then;
  setActive(push);
  to.view.scrollTop = 0;

  if (reduced) {
    pose(endAngle, 0, { pan: to.pan, skin: 0 });
    settle();
    return;
  }

  animating = true;
  document.dispatchEvent(new CustomEvent('diemv:moving'));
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
      settle();
    }
  };
  requestAnimationFrame(frame);
}

/**
 * To the top or down from it. Up: the brick tilts back until its top looks at you and backs off to the middle. Down:
 * it turns on the spot (seen from above, like a brick spun on a table) to the side you're going to, then tilts down.
 */
function tilt(from, to, next, { push, then }) {
  // on the top the brick may stand upright (a quarter turn more, topView.yaw): going down, count from where it really
  // is, so it takes the short way (top → Sobre on a desktop is a quarter turn, not half a turn and back; JPJ 2026-12-21)
  const yawSteps = Math.round(topView.yaw / STEP);
  const from0 = from.top ? turn + yawSteps : turn;    // the face it's really showing, in steps
  let delta = 0;
  if (from.top) {
    delta = mod4(to.k - from0);
    if (delta === 3) delta = -1;
    if (delta === 2) delta = 2 * Math.sign(next - at);
    delta += yawSteps;                                 // turn counts without the upright quarter
  }
  const startAngle = from0 * STEP;
  turn += delta;
  const endAngle = turn * STEP;
  at = next;
  arrived = then;
  setActive(push);
  to.view.scrollTop = 0;
  document.body.classList.remove('is-top');

  if (reduced) {
    restPose();
    settle();
    return;
  }
  animating = true;
  document.dispatchEvent(new CustomEvent('diemv:moving'));
  document.body.classList.add('is-turning');
  const duration = TURN_MS + (from.top && Math.abs(endAngle - startAngle) > Math.abs(STEP) * 1.5 ? 300 : 0);
  const t0 = performance.now();
  const frame = (now) => {
    const p = clamp01((now - t0) / duration);
    if (to.top) {
      const u = easeInOut(p);
      pose(endAngle, 0, { pan: from.pan, up: u, skin: easeInOut(seg(p, 0, 0.3)) });
    } else {
      const spin = easeInOut(seg(p, 0, 0.55));
      const down = easeInOut(seg(p, 0.35, 1));
      // pose() adds the upright quarter while up > 0; take it off here so the turn on screen is one smooth sweep
      pose(lerp(startAngle, endAngle, spin) - topView.yaw * (1 - down), 0, { pan: to.pan, up: 1 - down, skin: 1 - easeInOut(seg(p, 0.72, 1)) });
    }
    if (p < 1) {
      requestAnimationFrame(frame);
    } else {
      animating = false;
      document.body.classList.remove('is-turning');
      restPose();
      settle();
    }
  };
  requestAnimationFrame(frame);
}

/** The move is over: tell the other scripts, then run whatever was waiting for it. */
function settle() {
  document.body.classList.toggle('is-top', !!STOPS[at].top);
  document.dispatchEvent(new CustomEvent('diemv:stop', { detail: { id: STOPS[at].id } }));
  const then = arrived;
  arrived = null;
  then?.();
  if (queued) {                                      // a wheel gesture made during the turn
    const dir = queued;
    queued = 0;
    go(at + dir);
  }
}

function setActive(push) {
  STOPS.forEach((stop, k) => { stop.el.inert = k !== at; });
  navLinks.forEach((a) => (a.dataset.go === STOPS[at].id ? a.setAttribute('aria-current', 'true') : a.removeAttribute('aria-current')));
  document.body.dataset.stop = STOPS[at].id;
  $('#faceNo').textContent = pad2(at + 1);
  if (push) history.replaceState(null, '', `#${STOPS[at].id}`);
}

const focusCity = () => document.dispatchEvent(new CustomEvent('diemv:focus-city'));
document.addEventListener('diemv:go', (e) => {
  const k = indexOf(e.detail.id);
  if (k >= 0) go(k, { then: e.detail.focusCity ? focusCity : null });
});

// ── controls: links, keys, wheel, swipe ─────────────────────────────────────
const modalOpen = () => !!document.querySelector('dialog[open]');

// links to a section (the menu, «¿A dónde llevamos esto?», any #id that is a stop)
document.addEventListener('click', (e) => {
  const link = e.target.closest('[data-go], a[href^="#"]');
  if (!link) return;
  const id = link.dataset.go || link.getAttribute('href').slice(1);
  const k = indexOf(id);
  if (k < 0) return;
  e.preventDefault();
  go(k, { then: link.hasAttribute('data-ask') ? focusCity : null });
});

/**
 * The element, from `el` up to the section's window, that can still scroll in that direction (dy > 0: down), if
 * any. A section taller than the screen scrolls first; the brick turns once it's at the end.
 */
function scroller(el, dy) {
  const view = STOPS[at].view;
  for (let node = el instanceof Element ? el : view; node; node = node.parentElement) {
    if (node.scrollHeight > node.clientHeight + 1 && /auto|scroll/.test(getComputedStyle(node).overflowY)) {
      const room = dy > 0 ? node.scrollHeight - node.clientHeight - node.scrollTop : node.scrollTop;
      if (room > 1) return node;
    }
    if (node === view) break;
  }
  return null;
}

const typing = (el) => el.closest?.('input, textarea, select, [contenteditable]');
addEventListener('keydown', (e) => {
  if (modalOpen() || typing(e.target) || e.altKey || e.ctrlKey || e.metaKey) return;
  let dir = 0;
  if (['ArrowDown', 'PageDown'].includes(e.key) || (e.key === ' ' && !e.target.closest('button, a'))) dir = 1;
  if (['ArrowUp', 'PageUp'].includes(e.key)) dir = -1;
  if (dir) {
    e.preventDefault();
    const box = scroller(STOPS[at].view, dir);
    if (box) box.scrollBy({ top: dir * box.clientHeight * 0.8, behavior: reduced ? 'auto' : 'smooth' });
    else go(at + dir);
  }
  if (e.key === 'ArrowRight') { e.preventDefault(); go(at + 1); }
  if (e.key === 'ArrowLeft') { e.preventDefault(); go(at - 1); }
  if (e.key === 'Home') go(0);
  if (e.key === 'End') go(N - 1);
});

// The wheel: one turn per gesture, and every new gesture counts, always (JPJ 2026-12-21: «it has to work every
// time»). A touchpad keeps sending wheel events for a second or more after the fingers leave (inertia): that tail
// mustn't turn the brick again, but a new swipe must, even in the middle of it. A gesture is new after a pause, when
// the direction changes, or when the speed jumps (a fresh flick on top of a fading one). A gesture made while the
// brick is turning waits and runs when the turn ends. A gesture that scrolled a section doesn't turn at its end.
const WHEEL_PAUSE = 250, WHEEL_STEP = 40;
let gesture = null;          // { dir, last, prev, sum, used, usedAt, scrolled }
let queued = 0;              // a turn asked for during a turn
const wheelPx = (e) => {
  const d = e.deltaY || e.deltaX;
  return e.deltaMode === 1 ? d * 16 : e.deltaMode === 2 ? d * innerHeight : d;   // lines, pages → pixels
};
addEventListener('wheel', (e) => {
  if (e.ctrlKey || e.metaKey || modalOpen() || e.target.closest?.('dialog')) return;   // Ctrl/⌘ + wheel zooms the globe
  const dy = wheelPx(e);
  if (!dy) return;
  const dir = Math.sign(dy), size = Math.abs(dy), now = e.timeStamp;
  const g = gesture;
  const fresh = !g || now - g.last > WHEEL_PAUSE || dir !== g.dir || (g.used && now - g.usedAt > 300 && size > 12 && size > g.prev * 1.6);
  if (fresh) gesture = { dir, last: now, prev: size, sum: 0, used: false, usedAt: 0, scrolled: false };
  else Object.assign(g, { last: now, prev: size });
  const cur = gesture;

  if (!cur.used && scroller(e.target, dy)) { cur.scrolled = true; return; }   // let the section scroll
  e.preventDefault();
  if (cur.used || cur.scrolled) return;
  cur.sum += dy;
  if (Math.abs(cur.sum) < WHEEL_STEP) return;
  cur.used = true;                                   // the rest of this gesture is spent
  cur.usedAt = now;
  if (animating) queued = dir;
  else go(at + dir);
}, { passive: false });

// swipes: sideways, the way you walk round the brick; up or down too, once the section is scrolled to its end.
// Sideways on the globe turns the globe, not the brick.
let touch = null;
stage.addEventListener('touchstart', (e) => {
  if (e.touches.length !== 1 || typing(e.target) || e.target.closest('#cityResults, .panel, #cityNames')) { touch = null; return; }
  const t = e.touches[0];
  touch = {
    x: t.clientX, y: t.clientY,
    onGlobe: !!e.target.closest('#globe'),
    canDown: !!scroller(e.target, 1), canUp: !!scroller(e.target, -1),
  };
}, { passive: true });
stage.addEventListener('touchend', (e) => {
  if (!touch || animating) { touch = null; return; }
  const t = e.changedTouches[0];
  const dx = t.clientX - touch.x, dy = t.clientY - touch.y;
  const { onGlobe, canDown, canUp } = touch;
  touch = null;
  if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.2) {
    if (!onGlobe) go(at + (dx < 0 ? 1 : -1));
  } else if (Math.abs(dy) > 60 && Math.abs(dy) > Math.abs(dx) * 1.2) {
    const dir = dy < 0 ? 1 : -1;                     // swipe up: the next section
    if (dir > 0 ? !canDown : !canUp) go(at + dir);
  }
}, { passive: true });

addEventListener('resize', () => { if (!animating) layout(); });

// ── start on the section in the URL, else where the team chose in Ajustes («Portada») ─────────────
at = [location.hash.slice(1), config.startOn, 'mapa'].map(indexOf).find((k) => k >= 0) ?? 0;
turn = STOPS[at].top ? STOPS[TOP - 1].k : STOPS[at].k;   // the top is seen from the side before it (the world)
layout();
setActive(false);
intro();

// ── the intro: the hero's drop, then it dives into the first section and the brick fades into the page ──────────
function intro() {
  const body = document.body;
  const done = () => {
    body.classList.remove('is-intro');
    body.classList.add('is-ready');
    setTimeout(showVisitors, 500);
    settle();
  };
  if (reduced || !gl) {
    done();
    return;
  }
  const end = turn * STEP;
  const start = end + POSE_Y;                        // the hero's three-quarter view of that face
  const { pan, top } = STOPS[at];
  const t0 = performance.now();
  let raf = 0;
  animating = true;
  body.classList.add('is-intro');

  // the loader (JPJ 2026-12-21): the brick falls, then «Construyendo» and its meter under it fill with what's really
  // loading (shared.js); the brick goes in once it's full, never later than 9 s. No skipping: the world must be in.
  const loader = $('#loader'), bar = $('#loaderBar');
  const finish = () => {
    cancelAnimationFrame(raf);
    restPose();
    animating = false;
    loader.classList.add('is-done');
    done();
  };

  let shown = 0, target = 0, since = t0, last = t0, D = null;   // D: when it goes in (s)
  const frame = (now) => {
    const T = (now - t0) / 1000, dt = Math.min(0.1, (now - last) / 1000);
    last = now;
    // 0.2–0.75 s: it falls like a real brick: straight down, no spin, constant acceleration (the height ∝ time²),
    // quick, and it stops dead on the ground. The camera is raised, so it lands in the lower half of the screen; it
    // comes back to the middle as you go in.
    const k = seg(T, 0.2, 0.75);
    const drop = 7 * (1 - k * k);

    // the meter: the real share of what's in, eased; while a step is slow it creeps on a little so it never looks stuck
    if (T > 0.75) loader.classList.add('is-on');
    const real = T > 9 ? 1 : loadProgress();
    if (real !== target) { target = real; since = now; }
    const aim = target >= 1 ? 1 : target + 0.16 * (1 - Math.exp(-(now - since) / 1500));
    // it only fills once it shows, and never faster than about 0.7 s for the whole bar (on a fast connection you still
    // see it fill; on a slow one it follows what's loading)
    if (T > 0.75) shown += Math.min((aim - shown) * Math.min(1, dt * (target >= 1 ? 7 : 3)), dt * 1.4);
    bar.style.transform = `scaleX(${shown.toFixed(4)})`;
    if (D === null && T > 1.3 && target >= 1 && shown > 0.995) {
      D = T + 0.25;                                  // a beat at 100 %, then in
      loader.classList.add('is-done');
    }

    // then it turns its face to you and you go in; halfway the brick fades and the page is there
    const t = D === null ? -1 : T - D;
    const dive = easeInOut(seg(t, 0, 1.6));
    const skin = T < 0.2 ? 0 : top ? 1 : 1 - easeInOut(seg(t, 0.8, 1.6));   // on the top the brick stays
    pose(lerp(start, end, dive), 1 - dive, { pan, up: top ? dive : 0, drop, skin, land: 1, lower: 0.09 * (1 - dive) });
    body.style.setProperty('--intro', seg(t, 1.2, 1.7).toFixed(3));   // the header fades in at the end
    if (D === null || t < 1.7) {
      raf = requestAnimationFrame(frame);
    } else {
      finish();
    }
  };
  raf = requestAnimationFrame(frame);
}

// ── ① the countdown to the show. The end date is set in the admin («Ajustes»); the page renders the first value ──
const END = new Date(config.countdownEndsAt).getTime();
let daysLeft = -1;
function tick() {
  const sec = Math.max(0, Math.floor((END - Date.now()) / 1000));
  const d = Math.floor(sec / 86400);
  if (d !== daysLeft) {
    daysLeft = d;
    $('#days').textContent = d;
    document.querySelectorAll('[data-days]').forEach((el) => { el.textContent = d; });
  }
}
tick();
setInterval(tick, 1000);

// ── ① «En vivo» (beside the world): the same numbers the map shows, counting up once the page is in ─────────────────
const visitors = Promise.all([summary, located, worldData])
  .then(([stats, loc, world]) => {
    const country = world.countries.find((x) => x.iso2 === loc.iso2);
    const name = country?.name ?? loc.country ?? '';
    $('#heroWhere').textContent = loc.city ? `${loc.city}, ${name}` : name;
    return stats;
  })
  .catch(() => { $('#heroLive').hidden = true; return null; });
function countUp(el, to, ms) {
  if (reduced) { el.textContent = fmt(to); return; }
  const t0 = performance.now();
  const step = (now) => {
    const k = Math.min((now - t0) / ms, 1);
    el.textContent = fmt(to * (1 - (1 - k) ** 3));
    if (k < 1) requestAnimationFrame(step);
  };
  requestAnimationFrame(step);
}
function showVisitors() {
  visitors.then((stats) => {
    if (!stats) return;
    countUp($('#heroTotal'), stats.total, 1800);
    countUp($('#heroCountries'), stats.countries, 1200);
  });
}

// ── ③ the ranking (rendered by Laravel when it's switched on): the bars grow the first time you get there ──
const rankList = $('#rankList');
if (rankList) {
  document.addEventListener('diemv:stop', function grow(e) {
    if (e.detail.id !== 'ranking') return;
    rankList.classList.add('is-in');
    document.removeEventListener('diemv:stop', grow);
  });
}

// ── ⑤ Música on the top: a cone and its name are one control. Released and Upcoming… play in the bar at the bottom
// (jukebox.js); DIEM V Beats goes to its page, where the padlock is ──────────────
const shelfEls = [...discs, ...shelves];
const mark = (name, shelf) => shelfEls.forEach((el) => el.classList.toggle(name, el.dataset.shelf === shelf));
for (const el of shelfEls) {
  el.addEventListener('pointerenter', () => mark('is-on', el.dataset.shelf));
  el.addEventListener('pointerleave', () => mark('is-on', null));
  el.addEventListener('click', (e) => {
    const link = $('.shelf a');
    if (el.dataset.shelf === 'beat') {
      if (!e.target.closest('a')) link.click();
      return;
    }
    document.dispatchEvent(new CustomEvent('diemv:shelf', { detail: { shelf: el.dataset.shelf } }));
  });
}
document.addEventListener('diemv:jukebox', (e) => mark('is-playing', e.detail.playing ? e.detail.shelf : null));
