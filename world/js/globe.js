import * as THREE from '../vendor/three.module.js';

const DEG = Math.PI / 180;
const TAU = Math.PI * 2;

export function latLngToVec3(lat, lng, r = 1, out = new THREE.Vector3()) {
  const la = lat * DEG, ln = lng * DEG;
  return out.set(Math.cos(la) * Math.sin(ln), Math.sin(la), Math.cos(la) * Math.cos(ln)).multiplyScalar(r);
}

const wrapAngle = (a) => Math.atan2(Math.sin(a), Math.cos(a));
const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
const easeInOut = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
const easeOutBack = (t) => { const c = 1.6; return 1 + (c + 1) * Math.pow(t - 1, 3) + c * Math.pow(t - 1, 2); };

// log scale, then stretched so the leading countries stand out
const heatOf = (v, max) => (v > 0 ? Math.pow(Math.log1p(v) / Math.log1p(max), 1.7) : 0);
const heightOf = (heat) => 0.004 + 0.058 * heat;

// how much closer the camera moves while a country is highlighted (phones get half: less room above the panel)
const FOCUS_ZOOM = 0.3;

// Fallback opening view if no start place is given: Ecuador, DIEM V's home
const HOME = { lat: -1.5, lng: -78.2 };

const COLORS = {
  // the sea is the brand's Gris oscuro (#474747): shade and light stay close to it so it reads as that colour
  deep: '#3b3b3b',      // ocean, shadow side
  lit: '#555555',       // ocean, sunlit side
  trough: '#363636',    // the darker drifting swells
  rim: '#db573c',
  halo: '#ffe3d6',
  land: '#8f8c8a',      // countries without visitors: mid grey, so they show on the dark sea
  visitLow: '#c8461d',
  visitHigh: '#ff8a5c',
  selected: '#ececec',  // the chosen country rises in the brand's Gris
};

// Custom shaders here skip three.js's colour-space conversion, so a normal THREE.Color comes out much darker
// than its hex (#5a5452 rendered almost black). exact() keeps the hex as-is, so it shows as written.
const exact = (hex) => new THREE.Color().setStyle(hex, THREE.LinearSRGBColorSpace);

const GRAIN = /* glsl */`
  float hash(vec2 p) { return fract(sin(dot(p, vec2(12.9898, 78.233))) * 43758.5453); }
`;

// 3D simplex noise, from webgl-noise by Ian McEwan & Stefan Gustavson (MIT licence)
const SIMPLEX3 = /* glsl */`
  vec3 mod289(vec3 x) { return x - floor(x * (1.0 / 289.0)) * 289.0; }
  vec4 mod289(vec4 x) { return x - floor(x * (1.0 / 289.0)) * 289.0; }
  vec4 permute(vec4 x) { return mod289(((x * 34.0) + 10.0) * x); }
  vec4 taylorInvSqrt(vec4 r) { return 1.79284291400159 - 0.85373472095314 * r; }
  float snoise(vec3 v) {
    const vec2 C = vec2(1.0 / 6.0, 1.0 / 3.0);
    const vec4 D = vec4(0.0, 0.5, 1.0, 2.0);
    vec3 i = floor(v + dot(v, C.yyy));
    vec3 x0 = v - i + dot(i, C.xxx);
    vec3 g = step(x0.yzx, x0.xyz);
    vec3 l = 1.0 - g;
    vec3 i1 = min(g.xyz, l.zxy);
    vec3 i2 = max(g.xyz, l.zxy);
    vec3 x1 = x0 - i1 + C.xxx;
    vec3 x2 = x0 - i2 + C.yyy;
    vec3 x3 = x0 - D.yyy;
    i = mod289(i);
    vec4 p = permute(permute(permute(
              i.z + vec4(0.0, i1.z, i2.z, 1.0))
            + i.y + vec4(0.0, i1.y, i2.y, 1.0))
            + i.x + vec4(0.0, i1.x, i2.x, 1.0));
    float n_ = 0.142857142857;
    vec3 ns = n_ * D.wyz - D.xzx;
    vec4 j = p - 49.0 * floor(p * ns.z * ns.z);
    vec4 x_ = floor(j * ns.z);
    vec4 y_ = floor(j - 7.0 * x_);
    vec4 x = x_ * ns.x + ns.yyyy;
    vec4 y = y_ * ns.x + ns.yyyy;
    vec4 h = 1.0 - abs(x) - abs(y);
    vec4 b0 = vec4(x.xy, y.xy);
    vec4 b1 = vec4(x.zw, y.zw);
    vec4 s0 = floor(b0) * 2.0 + 1.0;
    vec4 s1 = floor(b1) * 2.0 + 1.0;
    vec4 sh = -step(h, vec4(0.0));
    vec4 a0 = b0.xzyw + s0.xzyw * sh.xxyy;
    vec4 a1 = b1.xzyw + s1.xzyw * sh.zzww;
    vec3 p0 = vec3(a0.xy, h.x);
    vec3 p1 = vec3(a0.zw, h.y);
    vec3 p2 = vec3(a1.xy, h.z);
    vec3 p3 = vec3(a1.zw, h.w);
    vec4 norm = taylorInvSqrt(vec4(dot(p0, p0), dot(p1, p1), dot(p2, p2), dot(p3, p3)));
    p0 *= norm.x; p1 *= norm.y; p2 *= norm.z; p3 *= norm.w;
    vec4 m = max(0.5 - vec4(dot(x0, x0), dot(x1, x1), dot(x2, x2), dot(x3, x3)), 0.0);
    m = m * m;
    return 105.0 * dot(m * m, vec4(dot(p0, x0), dot(p1, x1), dot(p2, x2), dot(p3, x3)));
  }
`;

export class Globe {
  constructor(canvas, world, visits, { reducedMotion = false, start = HOME, wheelNeedsKey = false, home = {} } = {}) {
    this.wheelNeedsKey = wheelNeedsKey;   // embedded in a scrolling page: plain wheel scrolls the page, Ctrl/⌘ + wheel zooms
    // the resting view: how much of the screen the globe fills, and how far it sits off centre (fractions of the
    // screen; x > 0 moves it right on desktop, y > 0 moves it up on phones). Embedded, it leaves room for the join column.
    this.home = { desktop: 0.94, mobile: 0.96, x: 0, y: 0, ...home };
    this.canvas = canvas;
    this.world = world;
    this.reducedMotion = reducedMotion;
    this.listeners = {};

    this.renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'high-performance' });
    this.renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    this.renderer.setClearColor(0x000000, 0);

    this.scene = new THREE.Scene();
    this.camera = new THREE.PerspectiveCamera(30, 1, 0.1, 100);
    this.group = new THREE.Group();
    this.group.rotation.order = 'XYZ';
    this.scene.add(this.group);

    this.sun = new THREE.Vector3(-0.55, 0.6, 0.75).normalize();
    this.scene.add(new THREE.AmbientLight(0xffffff, 1.4));
    const key = new THREE.DirectionalLight(0xffffff, 2.2);
    key.position.copy(this.sun).multiplyScalar(5);
    this.scene.add(key);

    // view state
    // x = latitude facing camera, y = -longitude. Opens centred on `start`: the visitor's place (from their IP)
    this.rot = { x: clamp(start.lat * DEG, -1.25, 1.25), y: -start.lng * DEG };
    this.vel = { x: 0, y: 0 };
    this.tween = null;
    this.layout = 0; this.layoutTarget = 0;
    this.zoom = 1; this.zoomTarget = 1;
    this.lastInteraction = 4;          // no idle spin while the page loads and finds the visitor
    this.selected = -1; this.selT = 0;
    this.focusZoom = 0;                // 0..1: moves in while a country is highlighted
    this.hover = -1;
    this.build = 0; this.buildStart = null;
    this.time = 0;

    this.#buildOcean();
    this.#buildHalo();
    this.#buildDots(visits);
    this.#buildLandBase(visits);
    this.#buildIndex();
    this.#bindPointer();

    this.resize();
    window.addEventListener('resize', () => this.resize());
    this.prevNow = performance.now();
    this.renderer.setAnimationLoop(() => this.#frame());
  }

  on(name, fn) { (this.listeners[name] ||= []).push(fn); }
  #emit(name, ...args) { (this.listeners[name] || []).forEach((fn) => fn(...args)); }

  // ── scene parts ──────────────────────────────────────────────────────────
  #buildOcean() {
    this.oceanMat = new THREE.ShaderMaterial({
      transparent: true,
      uniforms: {
        uSun: { value: this.sun },
        uDeep: { value: exact(COLORS.deep) },
        uLit: { value: exact(COLORS.lit) },
        uRim: { value: new THREE.Color(COLORS.rim) },
        uTrough: { value: exact(COLORS.trough) },
        // solid land under the bricks (filled in by #buildLandBase)
        uLandMask: { value: null }, uLandLut: { value: null },
        uSelected: { value: -1 }, uSelT: { value: 0 },
        uSelBase: { value: exact(COLORS.selected) },
        uOpacity: { value: 0 },
        uTime: { value: 0 },
      },
      vertexShader: /* glsl */`
        varying vec3 vN; varying vec3 vView; varying vec3 vLocal;
        void main() {
          vec4 wp = modelMatrix * vec4(position, 1.0);
          vN = normalize(mat3(modelMatrix) * normal);
          vView = cameraPosition - wp.xyz;
          vLocal = normalize(position);
          gl_Position = projectionMatrix * viewMatrix * wp;
        }`,
      fragmentShader: /* glsl */`
        uniform vec3 uSun, uDeep, uLit, uRim, uTrough, uSelBase;
        uniform float uOpacity, uTime, uSelected, uSelT;
        uniform sampler2D uLandMask, uLandLut;
        varying vec3 vN; varying vec3 vView; varying vec3 vLocal;
        ${GRAIN}
        ${SIMPLEX3}

        void main() {
          vec3 n = normalize(vN);
          vec3 p = normalize(vLocal);
          vec3 v = normalize(vView);
          float l = dot(n, normalize(uSun));
          float g = hash(floor(gl_FragCoord.xy));
          float T = uTime;

          // a slow flow field: everything below is pushed around by it, so the water drifts and swirls
          vec3 q = p * 2.6;
          vec3 flow = vec3(
            snoise(q + vec3(0.0, 0.0, T * 0.035)),
            snoise(q + vec3(5.2, 1.3, 2.8) - T * 0.03),
            snoise(q + vec3(1.7, 9.2, 3.1) + T * 0.028));

          // fade fine detail at grazing angles and when the globe is small on screen (no shimmering moiré)
          float detail = smoothstep(0.0, 0.3, dot(n, v)) * (1.0 - smoothstep(0.014, 0.045, fwidth(p.x) + fwidth(p.y)));

          float t = smoothstep(-0.65, 0.95, l + (g - 0.5) * 0.38);
          vec3 c = mix(uDeep, uLit, t);

          // broad, soft swells of deeper water drifting by
          float body = snoise(p * 2.8 + flow * 0.6 + vec3(0.0, T * 0.04, 0.0));
          c = mix(c, uTrough, smoothstep(-0.2, 1.0, body) * 0.22);

          // land: a solid base under the bricks, so the water doesn't show between them.
          // the mask holds the country index per lat/lng (255 = sea); the LUT holds each country's base colour.
          vec2 uv = vec2(atan(p.x, p.z) / 6.2831853 + 0.5, asin(clamp(p.y, -1.0, 1.0)) / 3.1415927 + 0.5);
          float idx = floor(texture2D(uLandMask, uv).r * 255.0 + 0.5);
          if (idx < 254.5) {
            vec3 base = texture2D(uLandLut, vec2((idx + 0.5) / 256.0, 0.5)).rgb;
            base = mix(base, uSelBase, step(abs(idx - uSelected), 0.5) * uSelT);
            c = base * (0.42 + 0.78 * max(l, 0.0)) * 0.72 + (g - 0.5) * 0.04;
          }

          float fres = pow(1.0 - max(dot(n, v), 0.0), 2.6);
          c = mix(c, uRim, fres * (0.45 + 0.35 * smoothstep(-0.2, 0.8, l)));
          gl_FragColor = vec4(c, uOpacity);
        }`,
    });
    this.ocean = new THREE.Mesh(new THREE.SphereGeometry(1, 128, 96), this.oceanMat);
    this.group.add(this.ocean);
  }

  #buildHalo() {
    this.haloMat = new THREE.ShaderMaterial({
      transparent: true, depthWrite: false, side: THREE.BackSide,
      uniforms: { uColor: { value: new THREE.Color(COLORS.halo) }, uOpacity: { value: 0 } },
      vertexShader: /* glsl */`
        varying vec3 vN;
        void main() { vN = normalize(normalMatrix * normal); gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0); }`,
      fragmentShader: /* glsl */`
        uniform vec3 uColor; uniform float uOpacity; varying vec3 vN;
        ${GRAIN}
        void main() {
          float t = clamp(-vN.z / 0.5, 0.0, 1.0);
          float a = pow(t, 2.2) * 0.42 + (hash(floor(gl_FragCoord.xy)) - 0.5) * 0.06 * t;
          gl_FragColor = vec4(uColor, a * uOpacity);
        }`,
    });
    this.halo = new THREE.Mesh(new THREE.SphereGeometry(1.16, 96, 64), this.haloMat);
    this.scene.add(this.halo); // not rotated with the globe
  }

  #buildDots(visits) {
    const { dots, countries } = this.world;
    const n = dots.length / 3;
    const geo = new THREE.BoxGeometry(1, 1, 1).translate(0, 0.5, 0);
    const maxV = Math.max(1, ...visits);

    const aCountry = new Float32Array(n), aHeight = new Float32Array(n), aDelay = new Float32Array(n), aHeat = new Float32Array(n);
    this.mat = new THREE.ShaderMaterial({
      uniforms: {
        uSun: { value: this.sun },
        uBuild: { value: 0 },
        uSelected: { value: -1 }, uSelT: { value: 0 },
        uHover: { value: -1 },
        uLand: { value: exact(COLORS.land) },
        uVisitLow: { value: new THREE.Color(COLORS.visitLow) },
        uVisitHigh: { value: new THREE.Color(COLORS.visitHigh) },
        uSelColor: { value: exact(COLORS.selected) },
        uTime: { value: 0 },
      },
      vertexShader: /* glsl */`
        attribute float aCountry, aHeight, aDelay, aHeat;
        uniform float uBuild, uSelected, uSelT, uHover, uTime;
        uniform vec3 uLand, uVisitLow, uVisitHigh, uSelColor;
        varying vec3 vN; varying vec3 vColor; varying float vTop; varying float vGlow;
        void main() {
          float b = clamp(uBuild * 1.8 - aDelay * 0.8, 0.0, 1.0);
          b = b * b * (3.0 - 2.0 * b);
          float isSel = step(abs(aCountry - uSelected), 0.5) * uSelT;
          float isHov = step(abs(aCountry - uHover), 0.5);
          float h = 0.0035 + aHeight;
          h += isSel * (0.018 + aHeight * 1.6 + 0.012 * sin(uTime * 2.2 + aDelay * 40.0) * 0.5);
          h += isHov * (1.0 - isSel) * 0.008;
          h *= b;
          vec3 p = position;
          p.y *= h;
          p.xz *= mix(0.25, 1.0, b);
          vec4 wp = modelMatrix * instanceMatrix * vec4(p, 1.0);
          vN = normalize(mat3(modelMatrix) * mat3(instanceMatrix) * normal);
          vec3 c = aHeat > 0.0 ? mix(uVisitLow, uVisitHigh, aHeat) : uLand;
          c = mix(c, c * 1.25 + 0.1, isHov * (1.0 - isSel));
          c = mix(c, uSelColor, isSel);
          vColor = c;
          vTop = position.y;
          vGlow = aHeat * (1.0 - isSel);
          gl_Position = projectionMatrix * viewMatrix * wp;
        }`,
      fragmentShader: /* glsl */`
        uniform vec3 uSun; varying vec3 vN; varying vec3 vColor; varying float vTop; varying float vGlow;
        ${GRAIN}
        void main() {
          vec3 n = normalize(vN);
          float d = max(dot(n, normalize(uSun)), 0.0);
          vec3 c = vColor * (0.42 + 0.78 * d);
          c *= mix(0.62, 1.0, vTop);                 // darker at the base of each brick
          c += vColor * vGlow * 0.18;                // visited countries glow a little
          c += (hash(floor(gl_FragCoord.xy)) - 0.5) * 0.045;
          gl_FragColor = vec4(c, 1.0);
        }`,
    });

    this.dots = new THREE.InstancedMesh(geo, this.mat, n);
    const m = new THREE.Matrix4(), up = new THREE.Vector3(), east = new THREE.Vector3(), south = new THREE.Vector3();
    const size = 0.0108;
    let seed = 7;
    const rnd = () => ((seed = (seed * 16807) % 2147483647) / 2147483647);
    this.dotCountry = new Int32Array(n);
    this.dotVec = new Float32Array(n * 3);
    for (let i = 0; i < n; i++) {
      const lat = dots[i * 3], lng = dots[i * 3 + 1], ci = dots[i * 3 + 2];
      latLngToVec3(lat, lng, 1, up);
      east.set(Math.cos(lng * DEG), 0, -Math.sin(lng * DEG)).normalize();
      south.crossVectors(east, up);
      m.makeBasis(east, up, south).scale(new THREE.Vector3(size, 1, size)).setPosition(up);
      this.dots.setMatrixAt(i, m);
      const v = visits[ci] || 0;
      const heat = heatOf(v, maxV);
      aCountry[i] = ci;
      aHeat[i] = heat;
      aHeight[i] = v > 0 ? heightOf(heat) * (0.75 + 0.5 * rnd()) : 0;
      aDelay[i] = ((lng + 180) / 360) * 0.65 + rnd() * 0.35;
      this.dotCountry[i] = ci;
      this.dotVec.set([up.x, up.y, up.z], i * 3);
    }
    geo.setAttribute('aCountry', new THREE.InstancedBufferAttribute(aCountry, 1));
    geo.setAttribute('aHeight', new THREE.InstancedBufferAttribute(aHeight, 1));
    geo.setAttribute('aDelay', new THREE.InstancedBufferAttribute(aDelay, 1));
    geo.setAttribute('aHeat', new THREE.InstancedBufferAttribute(aHeat, 1));
    this.heights = aHeight; this.heats = aHeat;
    this.dots.instanceMatrix.needsUpdate = true;
    this.dots.frustumCulled = false;
    this.group.add(this.dots);
    this.maxVisits = maxV;
  }

  // Paints every country onto the sea as a flat base, a darker shade of its bricks' colour.
  #buildLandBase(visits) {
    const { dots } = this.world;
    const W = 2048, H = 1024;
    const mask = new Uint8Array(W * H).fill(255);
    const R = 0.6;                                     // degrees: about half the gap between dots, so the base closes up
    const pxDeg = 360 / W;
    for (let i = 0; i < dots.length; i += 3) {
      const lat = dots[i], lng = dots[i + 1], ci = dots[i + 2];
      const cosLat = Math.max(Math.cos(lat * DEG), 0.05);
      const ry = Math.ceil(R / pxDeg), rx = Math.min(Math.ceil(R / cosLat / pxDeg), W / 2);
      const cx = Math.floor(((lng + 180) / 360) * W), cy = Math.floor(((lat + 90) / 180) * H);
      for (let dy = -ry; dy <= ry; dy++) {
        const y = cy + dy;
        if (y < 0 || y >= H) continue;
        const dLat = dy * pxDeg;
        for (let dx = -rx; dx <= rx; dx++) {
          const dLng = dx * pxDeg * cosLat;
          if (dLat * dLat + dLng * dLng > R * R) continue;
          mask[y * W + ((cx + dx + W) % W)] = ci;
        }
      }
    }
    const maskTex = new THREE.DataTexture(mask, W, H, THREE.RedFormat, THREE.UnsignedByteType);
    maskTex.minFilter = maskTex.magFilter = THREE.NearestFilter;
    maskTex.wrapS = THREE.RepeatWrapping;
    maskTex.needsUpdate = true;

    this.landLut = new Uint8Array(256 * 4);
    this.landLutTex = new THREE.DataTexture(this.landLut, 256, 1, THREE.RGBAFormat, THREE.UnsignedByteType);
    this.landLutTex.minFilter = this.landLutTex.magFilter = THREE.NearestFilter;
    visits.forEach((v, ci) => this.#paintLandBase(ci, v));
    this.oceanMat.uniforms.uLandMask.value = maskTex;
    this.oceanMat.uniforms.uLandLut.value = this.landLutTex;
  }

  // same colour the bricks get in their shader, so base and bricks match
  #paintLandBase(ci, v) {
    if (!this.landLut || ci < 0 || ci > 254) return;
    const u = this.mat.uniforms;
    const c = v > 0
      ? u.uVisitLow.value.clone().lerp(u.uVisitHigh.value, heatOf(v, this.maxVisits))
      : u.uLand.value.clone();
    this.landLut.set([c.r * 255, c.g * 255, c.b * 255, 255].map(Math.round), ci * 4);
    this.landLutTex.needsUpdate = true;
  }

  /** Mark a country as visited at runtime (e.g. the visitor's own country). */
  setVisits(ci, v) {
    const heat = heatOf(v, this.maxVisits);
    const geo = this.dots.geometry;
    for (let i = 0; i < this.dotCountry.length; i++) {
      if (this.dotCountry[i] !== ci) continue;
      this.heats[i] = heat;
      this.heights[i] = v > 0 ? heightOf(heat) : 0;
    }
    geo.attributes.aHeat.needsUpdate = true;
    geo.attributes.aHeight.needsUpdate = true;
    this.#paintLandBase(ci, v);
  }

  // Grid of 2° cells for "which country is under the pointer".
  #buildIndex() {
    this.cells = new Map();
    const { dots } = this.world;
    for (let i = 0; i < dots.length / 3; i++) {
      const k = this.#cellKey(dots[i * 3], dots[i * 3 + 1]);
      if (!this.cells.has(k)) this.cells.set(k, []);
      this.cells.get(k).push(i);
    }
  }
  #cellKey(lat, lng) { return Math.floor((lat + 90) / 2) * 1000 + Math.floor(((lng + 180) % 360) / 2); }

  countryAt(lat, lng) {
    const v = latLngToVec3(lat, lng);
    const latSpan = 1, lngSpan = Math.min(90, Math.ceil(1.2 / Math.max(0.05, Math.cos(lat * DEG))));
    let best = -1, bestDot = Math.cos(1.25 * DEG);
    for (let a = -latSpan; a <= latSpan; a++) {
      for (let b = -lngSpan; b <= lngSpan; b++) {
        const la = lat + a * 2, ln = ((lng + b * 2 + 540) % 360) - 180;
        if (la < -90 || la > 90) continue;
        const list = this.cells.get(this.#cellKey(la, ln));
        if (!list) continue;
        for (const i of list) {
          const d = v.x * this.dotVec[i * 3] + v.y * this.dotVec[i * 3 + 1] + v.z * this.dotVec[i * 3 + 2];
          if (d > bestDot) { bestDot = d; best = this.dotCountry[i]; }
        }
      }
    }
    return best;
  }

  // ── the visitor's brick ──────────────────────────────────────────────────
  setUser(lat, lng) {
    if (this.brick) this.group.remove(this.brick);
    const brick = new THREE.Group();
    // the same brand brick as the hero (hero/js/hero.js): a sharp clay block with three flush dark holes on top,
    // flat Naranja top and Ladrillo sides, a Gris oscuro line on every edge and a thin light-grey outline.
    // Same proportions (3.4 × 0.99 × 1.45), scaled down; unlit colours so the hexes show as written.
    const L = 0.12, H = L * 0.99 / 3.4, W = L * 1.45 / 3.4;
    const LINE = L * 0.02, HALO = L * 0.028;
    const flat = (hex) => new THREE.MeshBasicMaterial({ color: hex });
    const ladrillo = flat('#bb3e18'), naranja = flat('#db573c'), ink = flat('#474747');
    const body = new THREE.Group();
    const geo = new THREE.BoxGeometry(L, H, W);
    body.add(new THREE.Mesh(geo, [ladrillo, ladrillo, naranja, ladrillo, ladrillo, ladrillo]));
    const halo = new THREE.Mesh(geo, new THREE.MeshBasicMaterial({ color: '#c8c8c6', side: THREE.BackSide }));
    halo.scale.set((L + 2 * HALO) / L, (H + 2 * HALO) / H, (W + 2 * HALO) / W);
    body.add(halo);
    const a = L / 2, b = H / 2, c = W / 2;
    const rod = (len) => new THREE.CylinderGeometry(LINE, LINE, len, 8, 1, true);
    for (const y of [-b, b]) for (const z of [-c, c]) { const m = new THREE.Mesh(rod(L), ink); m.rotation.z = Math.PI / 2; m.position.set(0, y, z); body.add(m); }
    for (const x of [-a, a]) for (const z of [-c, c]) { const m = new THREE.Mesh(rod(H), ink); m.position.set(x, 0, z); body.add(m); }
    for (const x of [-a, a]) for (const y of [-b, b]) { const m = new THREE.Mesh(rod(W), ink); m.rotation.x = Math.PI / 2; m.position.set(x, y, 0); body.add(m); }
    const ball = new THREE.SphereGeometry(LINE, 8, 6);
    for (const x of [-a, a]) for (const y of [-b, b]) for (const z of [-c, c]) { const m = new THREE.Mesh(ball, ink); m.position.set(x, y, z); body.add(m); }
    const holeGeo = new THREE.CircleGeometry(L * 0.106, 32).rotateX(-Math.PI / 2);
    for (let i = -1; i <= 1; i++) { const m = new THREE.Mesh(holeGeo, ink); m.position.set(i * L * 0.29, b + L * 0.001, 0); body.add(m); }
    body.position.y = H / 2;
    brick.add(body);
    const stem = new THREE.Mesh(
      new THREE.CylinderGeometry(0.0022, 0.0022, 1, 8).translate(0, 0.5, 0),
      new THREE.MeshBasicMaterial({ color: '#474747' }),
    );
    const ring = new THREE.Mesh(
      new THREE.RingGeometry(0.036, 0.046, 56).rotateX(-Math.PI / 2),
      new THREE.MeshBasicMaterial({ color: '#474747', transparent: true, opacity: 0.9, depthWrite: false }),
    );

    ring.position.y = 0.004;

    const holder = new THREE.Group();
    const up = latLngToVec3(lat, lng);
    const east = new THREE.Vector3(Math.cos(lng * DEG), 0, -Math.sin(lng * DEG)).normalize();
    const south = new THREE.Vector3().crossVectors(east, up);
    holder.quaternion.setFromRotationMatrix(new THREE.Matrix4().makeBasis(east, up, south));
    holder.position.copy(up);
    brick.rotation.y = 0.5;
    holder.add(brick, ring, stem);
    this.group.add(holder);
    this.brick = holder;
    this.brickParts = { brick, ring, stem, dropStart: this.time };
  }

  // ── camera & motion ──────────────────────────────────────────────────────
  flyTo(lat, lng, { duration = 1600, tilt = 0 } = {}) {
    const from = { ...this.rot };
    const toX = clamp((lat + tilt) * DEG, -1.25, 1.25); // + tilt: the place sits a bit below centre, seen from above
    const toY = from.y + wrapAngle(-lng * DEG - from.y);
    this.#tweenTo({ x: toX, y: toY }, duration);
  }

  #tweenTo(to, duration) {
    this.vel.x = this.vel.y = 0;
    this.tween = { from: { ...this.rot }, to, start: this.time, duration: this.reducedMotion ? 0.001 : duration / 1000 };
    this.lastInteraction = this.time + duration / 1000 + 3; // stay put a few seconds before idling again
  }

  /**
   * Open a country. With spin (the first country of a visit): centre on it and spin the world one full turn as a
   * single motion (the spin starts while the centring is still under way), then the country rises as it ends.
   * Without: fly there and it rises straight away.
   */
  focus(ci, lat, lng, { tilt = 0, spin = false } = {}) {
    this.select(ci === this.selected ? ci : -1);
    if (!spin || this.reducedMotion) {
      this.select(ci);
      this.flyTo(lat, lng, { duration: 1500, tilt });
      return;
    }
    const from = { ...this.rot };
    const dx = clamp((lat + tilt) * DEG, -1.25, 1.25) - from.x;
    const dy = wrapAngle(-lng * DEG - from.y);
    const dir = Math.abs(dy) > 0.05 ? Math.sign(dy) : -1;          // spin the way the globe is already turning: no reversal
    const centre = { t0: 0, dur: 0.9, dx, dy };
    // overlaps the centring; if the country is already nearly centred, the spin starts at once
    const turn = { t0: Math.abs(dy) + Math.abs(dx) < 0.15 ? 0.05 : 0.4, dur: 1.9, dx: 0, dy: dir * Math.PI * 2 };
    const duration = turn.t0 + turn.dur;
    this.vel.x = this.vel.y = 0;
    this.tween = { from, start: this.time, duration, segs: [centre, turn], riseAt: duration - 0.35 };
    this.lastInteraction = this.time + duration + 3;
    this.steps = ['rise'];
    this.pendingSel = ci;
  }

  // runs the next queued step of focus()
  #nextStep() {
    const step = this.steps?.shift();
    if (step === 'rise') { const ci = this.pendingSel; this.pendingSel = null; this.select(ci); }
  }

  setLayout(v) { this.layoutTarget = v; }
  select(ci) {
    // any direct selection (or closing) cancels a focus() sequence still in progress
    this.steps = []; this.pendingSel = null;
    if (ci >= 0 && ci !== this.selected) { this.selT = 0; this.mat.uniforms.uSelected.value = ci; }
    this.selected = ci;
  }

  resize() {
    const w = window.innerWidth, h = window.innerHeight;
    this.w = w; this.h = h; this.mobile = w < 820;
    this.renderer.setSize(w, h, false);
    this.camera.aspect = w / h;
    this.camera.updateProjectionMatrix();
  }

  // camera distance so the globe fills `frac` of the limiting side
  #distanceFor(frac, widthShare = 1) {
    const vHalf = (this.camera.fov / 2) * DEG;
    const hHalf = Math.atan(Math.tan(vHalf) * this.camera.aspect * widthShare);
    const half = Math.min(vHalf, hHalf);
    return 1.16 / Math.sin(Math.atan(Math.tan(half) * frac));
  }

  #frame() {
    // real time, so animations keep their duration on slow devices (capped for tab switches)
    const now = performance.now();
    const dt = Math.min((now - this.prevNow) / 1000, 0.25);
    this.prevNow = now;
    this.time += dt;
    const t = this.time;
    if (this.buildStart === null) this.buildStart = t;

    // intro: ocean fades in, bricks build up
    const intro = clamp((t - this.buildStart) / (this.reducedMotion ? 0.01 : 2.8), 0, 1);
    this.build = intro;
    this.mat.uniforms.uBuild.value = intro;
    const fade = clamp((t - this.buildStart) / 0.9, 0, 1);
    this.oceanMat.uniforms.uOpacity.value = fade;
    this.haloMat.uniforms.uOpacity.value = fade;
    const s = 0.9 + 0.1 * easeInOut(fade);
    this.group.scale.setScalar(s);

    // rotation: tween > inertia > idle spin
    if (this.tween) {
      const tw = this.tween, el = t - tw.start;
      const k = clamp(el / tw.duration, 0, 1);
      if (tw.segs) {
        // several overlapping motions added together, each with its own timing
        this.rot.x = tw.from.x; this.rot.y = tw.from.y;
        for (const s of tw.segs) {
          const e = easeInOut(clamp((el - s.t0) / s.dur, 0, 1));
          this.rot.x += s.dx * e; this.rot.y += s.dy * e;
        }
        if (tw.riseAt != null && el >= tw.riseAt) { tw.riseAt = null; this.#nextStep(); }
      } else {
        const e = easeInOut(k);
        this.rot.x = tw.from.x + (tw.to.x - tw.from.x) * e;
        this.rot.y = tw.from.y + (tw.to.y - tw.from.y) * e;
      }
      if (k >= 1) { this.tween = null; this.#nextStep(); }
    } else if (!this.dragging) {
      this.rot.x = clamp(this.rot.x + this.vel.x * dt, -1.25, 1.25);
      this.rot.y += this.vel.y * dt;
      const damp = Math.exp(-dt * 3.2);
      this.vel.x *= damp; this.vel.y *= damp;
      const idle = t - this.lastInteraction > 3 && this.selected < 0 && !this.reducedMotion;
      if (idle) this.rot.y -= dt * 0.06;
    }
    this.group.rotation.set(this.rot.x, this.rot.y, 0);

    // selection rise
    const selGoal = this.selected >= 0 ? 1 : 0;
    this.selT += (selGoal - this.selT) * (1 - Math.exp(-dt * 4));
    if (this.selected < 0 && this.selT < 0.01) this.mat.uniforms.uSelected.value = -1;
    this.mat.uniforms.uSelT.value = this.selT;
    this.mat.uniforms.uHover.value = this.hover;
    this.oceanMat.uniforms.uSelected.value = this.mat.uniforms.uSelected.value;
    this.oceanMat.uniforms.uSelT.value = this.selT;
    this.mat.uniforms.uTime.value = t;
    this.oceanMat.uniforms.uTime.value = this.reducedMotion ? 0 : t;

    // layout: globe slides to the left column (desktop) or up (mobile)
    this.layout += (this.layoutTarget - this.layout) * (1 - Math.exp(-dt * 3.4));
    this.zoom += (this.zoomTarget - this.zoom) * (1 - Math.exp(-dt * 6));
    // zoom in as the country rises (slower than the rise, so it reads as a camera move)
    this.focusZoom += ((this.selected >= 0 ? 1 : 0) - this.focusZoom) * (1 - Math.exp(-dt * 2.2));
    const L = this.layout;
    const d0 = this.#distanceFor(this.mobile ? this.home.mobile : this.home.desktop);   // home view
    const d1 = this.mobile ? this.#distanceFor(0.66) : this.#distanceFor(0.78, 0.5);
    this.camera.position.set(0, 0, (d0 + (d1 - d0) * L) / (this.zoom * (1 + (this.mobile ? 0.15 : FOCUS_ZOOM) * easeInOut(this.focusZoom))));
    const offX = this.mobile ? 0 : this.w * (0.25 * L - this.home.x * (1 - L));
    const offY = this.mobile ? this.h * (0.24 * L + this.home.y * (1 - L)) : 0;
    this.camera.setViewOffset(this.w, this.h, offX, offY, this.w, this.h);

    // brick: drop in, then float
    if (this.brickParts) {
      const { brick, ring, stem, dropStart } = this.brickParts;
      const k = clamp((t - dropStart) / 1.1, 0, 1);
      const drop = (1 - easeOutBack(k)) * 0.6;
      brick.position.y = 0.075 + drop + Math.sin(t * 2) * 0.006 * k;
      brick.rotation.y = 0.5 + t * 0.4;
      stem.scale.y = Math.max(0.001, brick.position.y) * k;
      const pulse = (t * 0.7) % 1;
      ring.scale.setScalar(1 + pulse * 2.2);
      ring.material.opacity = (1 - pulse) * 0.85 * k;
    }

    this.renderer.render(this.scene, this.camera);
    this.#emit('frame', { lat: this.rot.x / DEG, lng: wrapAngle(-this.rot.y) / DEG, user: this.#userScreen() });
  }

  // where the visitor's brick is on screen, for the HTML tag that follows it
  #userScreen() {
    if (!this.brickParts) return null;
    const { brick } = this.brickParts;
    const p = this.brick.localToWorld((this._tmp ||= new THREE.Vector3()).set(0, brick.position.y + 0.03, 0));
    const surface = this.brick.getWorldPosition(this._tmp2 ||= new THREE.Vector3());
    const toCam = (this._tmp3 ||= new THREE.Vector3()).copy(this.camera.position).sub(surface).normalize();
    const facing = toCam.dot(surface.normalize());
    p.project(this.camera);
    return { x: (p.x + 1) / 2 * this.w, y: (1 - p.y) / 2 * this.h, visible: facing > 0.15 };
  }

  // ── pointer ──────────────────────────────────────────────────────────────
  #bindPointer() {
    const c = this.canvas;
    const ray = new THREE.Raycaster();
    const ndc = new THREE.Vector2();
    let down = null, last = null, moved = 0;

    const pick = (x, y) => {
      const r = c.getBoundingClientRect();
      ndc.set(((x - r.left) / r.width) * 2 - 1, -((y - r.top) / r.height) * 2 + 1);
      ray.setFromCamera(ndc, this.camera);
      const hit = ray.intersectObject(this.ocean, false)[0];
      if (!hit) return null;
      const p = this.group.worldToLocal(hit.point.clone()).normalize();
      const lat = Math.asin(clamp(p.y, -1, 1)) / DEG;
      const lng = Math.atan2(p.x, p.z) / DEG;
      return { lat, lng, country: this.countryAt(lat, lng) };
    };

    c.addEventListener('pointerdown', (e) => {
      down = { x: e.clientX, y: e.clientY }; last = { ...down, t: performance.now() }; moved = 0;
      this.dragging = true; this.tween = null; this.vel.x = this.vel.y = 0;
      if (this.pendingSel != null) this.select(this.pendingSel);   // grabbed mid-sequence: skip to the highlight
      this.lastInteraction = this.time;
      c.setPointerCapture(e.pointerId);
      c.classList.add('is-dragging');
    });
    c.addEventListener('pointermove', (e) => {
      if (this.dragging && last) {
        const now = performance.now();
        const dx = e.clientX - last.x, dy = e.clientY - last.y;
        moved += Math.abs(dx) + Math.abs(dy);
        const k = 2.4 / (this.h * (this.camera.position.z / 3.6));
        this.rot.y += dx * k;
        this.rot.x = clamp(this.rot.x + dy * k, -1.25, 1.25);
        const dts = Math.max((now - last.t) / 1000, 0.001);
        this.vel.y = (dx * k) / dts; this.vel.x = (dy * k) / dts;
        last = { x: e.clientX, y: e.clientY, t: now };
        this.lastInteraction = this.time;
        if (moved > 6) { this.hover = -1; this.#emit('hover', -1); }
        return;
      }
      const hit = pick(e.clientX, e.clientY);
      const ci = hit ? hit.country : -1;
      if (ci !== this.hover) { this.hover = ci; }
      this.#emit('hover', ci, e.clientX, e.clientY);
    });
    const end = (e) => {
      if (!this.dragging) return;
      this.dragging = false;
      c.classList.remove('is-dragging');
      if (performance.now() - (last?.t ?? 0) > 80) { this.vel.x = this.vel.y = 0; }
      if (moved < 6 && down) {
        const hit = pick(e.clientX, e.clientY);
        this.#emit('pick', hit ? hit.country : -1, hit);
      }
      down = null;
    };
    c.addEventListener('pointerup', end);
    c.addEventListener('pointercancel', end);
    c.addEventListener('pointerleave', () => { if (!this.dragging) { this.hover = -1; this.#emit('hover', -1); } });
    c.addEventListener('wheel', (e) => {
      if (this.wheelNeedsKey && !(e.ctrlKey || e.metaKey)) return;   // let the page scroll
      e.preventDefault();
      this.zoomTarget = clamp(this.zoomTarget * Math.exp(-e.deltaY * 0.0012), 0.85, 1.9);
      this.lastInteraction = this.time;
    }, { passive: false });
  }
}
