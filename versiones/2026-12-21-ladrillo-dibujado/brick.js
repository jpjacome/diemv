// The brand's brick (brand/ladrillo-diem.svg) in 3D. One definition for the hero and the /ladrillo experiment,
// so both show exactly the same brick.
// A clay brick, not a toy: a sharp block, three dark holes in the top, flat colour (Naranja top, Ladrillo sides),
// a thick Gris oscuro line on every edge and a light Gris edge around the whole thing.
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
  LINE: 0.055,            // half-thickness of the drawn edges
  HALO: 0.08,             // the thin light-grey edge outside the lines
  HALO_COLOR: '#c8c8c6',  // light grey (not the near-white Gris), so it reads as an edge
  HOLE_R: 0.36,           // the holes' radius
  HOLE_STEP: 0.29,        // centre to centre, as a share of L
};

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

/**
 * @returns {{ pose: THREE.Group, mats: THREE.ShaderMaterial[] }} the brick (animate `pose`) and the materials whose
 *   uTime the caller may update
 */
export function buildBrick() {
  const { L, W, H, LINE, HALO, HALO_COLOR, HOLE_R, HOLE_STEP } = BRICK;
  const pose = new THREE.Group();
  const mats = [];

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
  const holeGeo = new THREE.CircleGeometry(HOLE_R, 48).rotateX(-Math.PI / 2);
  for (let i = -1; i <= 1; i++) {
    const m = new THREE.Mesh(holeGeo, ink);
    m.position.set(i * L * HOLE_STEP, b + 0.003, 0);
    pose.add(m);
  }

  return { pose, mats };
}
