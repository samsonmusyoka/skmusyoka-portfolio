/**
 * Shared, three.js-free layout data for the hero cloud scene.
 * Used by the WebGL scene (desktop) and the lightweight 2D canvas fallback (mobile / no WebGL).
 */

export type Lobe = {
  p: readonly [number, number, number]
  r: number
}

/** Eight spherical lobes that together read as a cumulus cloud silhouette from the camera. */
export const LOBES: readonly Lobe[] = [
  { p: [0, 0.18, 0], r: 1.12 },
  { p: [-1.02, -0.12, 0.12], r: 0.82 },
  { p: [1.04, -0.08, -0.1], r: 0.86 },
  { p: [-0.52, 0.6, 0.18], r: 0.7 },
  { p: [0.5, 0.66, -0.12], r: 0.64 },
  { p: [-1.62, -0.32, 0.04], r: 0.5 },
  { p: [1.66, -0.34, 0.08], r: 0.52 },
  { p: [0.02, -0.48, 0.22], r: 0.76 },
]

export type Orbit = {
  rx: number
  ry: number
  tilt: number
  speed: number
  phase: number
}

/** Elliptical paths for AWS, n8n, Docker, Linux, APIs and MySQL — different radii, tilts and speeds. */
export const ORBITS: readonly Orbit[] = [
  { rx: 2.4, ry: 1.5, tilt: -0.42, speed: 0.34, phase: 0.35 },
  { rx: 2.55, ry: 1.65, tilt: 0.5, speed: -0.27, phase: 2.35 },
  { rx: 2.05, ry: 1.9, tilt: 0.24, speed: 0.42, phase: 4.25 },
  { rx: 2.45, ry: 1.3, tilt: -0.18, speed: -0.31, phase: 1.35 },
  { rx: 2.25, ry: 1.75, tilt: 0.72, speed: 0.38, phase: 5.3 },
  { rx: 2.45, ry: 1.45, tilt: -0.62, speed: -0.24, phase: 3.3 },
]

export const NODE_COLORS_DARK = ['#22d3ee', '#3b82f6', '#38bdf8', '#60a5fa', '#22d3ee', '#3b82f6'] as const
export const NODE_COLORS_LIGHT = ['#0891b2', '#2563eb', '#0284c7', '#1d4ed8', '#0e7490', '#3b82f6'] as const

export const CLOUD_CENTER_Y = 0.05

/** Deterministic PRNG so server, client and re-mounts produce the same star/particle layout. */
export function mulberry32(seed: number) {
  let a = seed >>> 0
  return () => {
    a = (a + 0x6d2b79f5) >>> 0
    let t = Math.imul(a ^ (a >>> 15), 1 | a)
    t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296
  }
}

export type Point3 = { x: number; y: number; z: number }

export function orbitPoint(orbit: Orbit, angle: number, out: Point3): Point3 {
  const ex = Math.cos(angle) * orbit.rx
  const ey = Math.sin(angle) * orbit.ry
  const ct = Math.cos(orbit.tilt)
  const st = Math.sin(orbit.tilt)
  out.x = ex * ct - ey * st
  out.y = ex * st + ey * ct
  out.z = Math.sin(angle * 1.5) * 0.26
  return out
}

export type ParticleSeed = {
  lx: number
  ly: number
  lz: number
  /** 0 = cloud core palette, 1 = outer edge palette, >1 = spark */
  tone: number
  brightness: number
  twinkle: number
  phase: number
}

/** Generates deterministic particle offsets in cloud-local coordinates (independent of renderer). */
export function buildParticleSeeds(count: number, seed: number): ParticleSeed[] {
  const rand = mulberry32(seed)
  const weights = LOBES.map((lobe) => lobe.r * lobe.r)
  const total = weights.reduce((sum, weight) => sum + weight, 0)
  const cdf: number[] = []
  let acc = 0
  for (const weight of weights) {
    acc += weight / total
    cdf.push(acc)
  }

  const seeds: ParticleSeed[] = []
  for (let i = 0; i < count; i++) {
    const pick = rand()
    let index = 0
    while (index < cdf.length - 1 && pick > cdf[index]) index++
    const lobe = LOBES[index]
    const yv = rand() * 2 - 1
    const theta = rand() * Math.PI * 2
    const rxy = Math.sqrt(Math.max(0, 1 - yv * yv))
    const shell = 0.58 + 0.42 * Math.cbrt(rand())
    const rr = lobe.r * shell
    const x = lobe.p[0] + rxy * Math.cos(theta) * rr
    const y = lobe.p[1] + yv * rr
    const z = lobe.p[2] + rxy * Math.sin(theta) * rr * 0.85
    const dx = x
    const dy = y - CLOUD_CENTER_Y
    const dist = Math.sqrt(dx * dx + dy * dy) / 2.35
    const spark = rand() > 0.93
    seeds.push({
      lx: x,
      ly: y,
      lz: z,
      tone: spark ? 1.4 : Math.min(1, dist),
      brightness: 0.55 + rand() * 0.45,
      twinkle: 0.5 + rand() * 1.4,
      phase: rand() * Math.PI * 2,
    })
  }
  return seeds
}
