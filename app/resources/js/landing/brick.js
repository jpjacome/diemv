// The brand's brick (brand/ladrillo-diem.svg) in 3D. One definition for the hero and the /ladrillo experiment,
// so both show exactly the same brick.
// A real clay brick (JPJ 2026-12-21, from the exploration in diemv/exploraciones/2026-12-21-cabezas-y-ladrillo/ronda-4:
// «brick is perfect»): fired clay with mottling, dark specks and pores, three round holes bored into the top, soft
// light from the upper left. No drawn outlines any more (the team found the drawn brick «childish… un poco lego»).
import * as THREE from 'three';

export const BRAND = { gris: '#ececec', grisOscuro: '#474747', ladrillo: '#bb3e18', naranja: '#db573c' };

// shaders here skip three.js colour management, so colours go in as written (same as the globe)
export const exact = (hex) => new THREE.Color().setStyle(hex, THREE.LinearSRGBColorSpace);

export const LIGHT = new THREE.Vector3(-0.45, 1, 0.55).normalize();

export const GRAIN = /* glsl */`
  float hash(vec2 p) { return fract(sin(dot(p, vec2(12.9898, 78.233))) * 43758.5453); }
  // film grain, still (it used to change 24 times a second and read as TV static)
  float grain(vec2 frag, float t) { return hash(frag) - 0.5; }
`;

/**
 * Proportions from the drawing: top long edge ≈ 2.35 × the short one, height ≈ 0.68 × the short one.
 * L along x, H along y (the top face is +y, where the holes are), W along z.
 */
export const BRICK = {
  L: 3.4, W: 1.45, H: 0.99,
  POSE_Y: -0.62,          // resting angle: long side toward the viewer, a three-quarter view
  HOLE_R: 0.36,           // the holes' radius
  HOLE_STEP: 0.29,        // centre to centre, as a share of L
};

// the clay: brick red, lit from the upper left. What makes it read as fired clay and not a sponge (JPJ 2026-12-21):
// the light catches a fine rough relief (bump), the colour varies in broad soft patches (the firing), a fine sand grain,
// a few light grains (sand, lime) and very few dark pits, and the edges are worn lighter. All from the position on the
// brick (no image, no UVs), so it's the same on every face and never stretches.
const CLAY = /* glsl */`
  float h3(vec3 p) { return fract(sin(dot(p, vec3(127.1, 311.7, 74.7))) * 43758.5453); }
  float noise(vec3 p) {
    vec3 i = floor(p), f = fract(p); f = f * f * (3.0 - 2.0 * f);
    return mix(mix(mix(h3(i), h3(i + vec3(1, 0, 0)), f.x), mix(h3(i + vec3(0, 1, 0)), h3(i + vec3(1, 1, 0)), f.x), f.y),
               mix(mix(h3(i + vec3(0, 0, 1)), h3(i + vec3(1, 0, 1)), f.x), mix(h3(i + vec3(0, 1, 1)), h3(i + vec3(1, 1, 1)), f.x), f.y), f.z);
  }
  float rough(vec3 p) { return noise(p * 26.0) * 0.55 + noise(p * 64.0) * 0.3 + noise(p * 150.0) * 0.15; }
  // the surface's normal, roughened
  vec3 bump(vec3 p, vec3 n, float k) {
    float e = 0.004, b = rough(p);
    vec3 g = vec3(rough(p + vec3(e, 0, 0)) - b, rough(p + vec3(0, e, 0)) - b, rough(p + vec3(0, 0, e)) - b) / e;
    return normalize(n - k * (g - dot(g, n) * n));
  }
  vec3 clay(vec3 p, vec3 base) {
    vec3 c = mix(base, base * vec3(1.1, 0.97, 0.88), noise(p * 1.6));       // the firing: more orange here, browner there
    c *= 0.9 + 0.14 * noise(p * 4.5);                                      // soft patches
    c *= 0.93 + 0.14 * noise(p * 190.0);                                   // sand grain
    float grain = step(0.982, h3(floor(p * 95.0)));                        // light grains of sand and lime
    c = mix(c, base * vec3(1.35, 1.3, 1.25) + 0.05, grain * 0.55);
    float pit = step(0.996, h3(floor(p * 80.0) + 3.0));                    // a few small pits
    c = mix(c, base * 0.62, pit * 0.7);
    return c;
  }
`;

const clayMat = (hex, half) => new THREE.ShaderMaterial({
  uniforms: { uColor: { value: exact(hex) }, uLight: { value: LIGHT }, uTime: { value: 0 }, uHalf: { value: half } },
  vertexShader: /* glsl */`
    varying vec3 vP, vNo, vM0, vM1, vM2;
    void main() {
      vM0 = modelMatrix[0].xyz; vM1 = modelMatrix[1].xyz; vM2 = modelMatrix[2].xyz;   // the brick's turn, for the bump
      vNo = normal;
      vP = position;
      gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
    }`,
  fragmentShader: /* glsl */`
    uniform vec3 uColor, uLight, uHalf; uniform float uTime;
    varying vec3 vP, vNo, vM0, vM1, vM2;
    ${CLAY}
    void main() {
      vec3 c = clay(vP, uColor);
      // worn edges: lighter and dustier within a few mm of an edge (the distance to the nearest edge of this face)
      vec3 q = uHalf - abs(vP);
      float edge = q.x + q.y + q.z - min(q.x, min(q.y, q.z)) - max(q.x, max(q.y, q.z));
      float wear = (1.0 - smoothstep(0.0, 0.06, edge)) * (0.6 + 0.4 * noise(vP * 40.0));
      c = mix(c, uColor * vec3(1.25, 1.18, 1.12) + 0.04, wear * 0.55);
      // the light, on the roughened surface (the bump is in the brick's space; turn it like the normal)
      vec3 nb = bump(vP, normalize(vNo), 0.0022);
      vec3 n = normalize(mat3(vM0, vM1, vM2) * nb);
      float l = max(dot(n, uLight), 0.0);
      gl_FragColor = vec4(c * (0.72 + 0.45 * l), 1.0);
    }`,
});

// inside a hole: the same clay, darker the deeper it goes
const holeMat = (hex, depth, bottom = 0) => new THREE.ShaderMaterial({
  side: THREE.DoubleSide,
  uniforms: { uColor: { value: exact(hex) }, uTime: { value: 0 }, uDepth: { value: depth }, uBottom: { value: bottom } },
  vertexShader: /* glsl */`
    varying vec3 vP;
    void main() { vP = position; gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0); }`,
  fragmentShader: /* glsl */`
    uniform vec3 uColor; uniform float uTime, uDepth, uBottom;
    varying vec3 vP;
    ${CLAY}
    void main() {
      float down = max(uBottom, clamp(0.5 - vP.y / uDepth, 0.0, 1.0));      // 0 at the rim, 1 at the bottom
      gl_FragColor = vec4(clay(vP * 1.3, uColor) * mix(0.72, 0.2, pow(down, 0.6)), 1.0);
    }`,
});

/**
 * @returns {{ pose: THREE.Group, mats: THREE.ShaderMaterial[] }} the brick (animate `pose`) and the materials whose
 *   uTime the caller may update
 */
export function buildBrick() {
  const { L, W, H, HOLE_R, HOLE_STEP } = BRICK;
  const pose = new THREE.Group();
  const BASE = '#c4421f';                                                  // fired clay, from the approved image
  const side = clayMat(BASE, new THREE.Vector3(L / 2, H / 2, W / 2)), hole = holeMat(BASE, H * 0.62), bottom = holeMat(BASE, H * 0.62, 1);
  const mats = [side, hole, bottom];

  // the block, without its top: the top is a plate with three holes cut out, so the holes are real
  const none = new THREE.MeshBasicMaterial({ visible: false });
  pose.add(new THREE.Mesh(new THREE.BoxGeometry(L, H, W), [side, side, none, side, side, side]));

  const xs = [-1, 0, 1].map((i) => i * L * HOLE_STEP);
  const plate = new THREE.Shape();
  plate.moveTo(-L / 2, -W / 2).lineTo(L / 2, -W / 2).lineTo(L / 2, W / 2).lineTo(-L / 2, W / 2).closePath();
  for (const x of xs) {
    const h = new THREE.Path();
    h.absarc(x, 0, HOLE_R, 0, Math.PI * 2, true);
    plate.holes.push(h);
  }
  // placed in the geometry (not the mesh), so the clay's texture and worn edges line up with the sides
  pose.add(new THREE.Mesh(new THREE.ShapeGeometry(plate, 48).rotateX(-Math.PI / 2).translate(0, H / 2, 0), side));

  // the holes: a wall going down into the clay and a dark bottom
  const depth = H * 0.62;
  const wall = new THREE.CylinderGeometry(HOLE_R, HOLE_R, depth, 48, 1, true);
  const floor = new THREE.CircleGeometry(HOLE_R, 48).rotateX(-Math.PI / 2);
  for (const x of xs) {
    const w = new THREE.Mesh(wall, hole);
    w.position.set(x, H / 2 - depth / 2, 0);
    pose.add(w);
    const f = new THREE.Mesh(floor, bottom);
    f.position.set(x, H / 2 - depth, 0);
    pose.add(f);
  }

  return { pose, mats };
}
