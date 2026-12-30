import { Line } from '@react-three/drei'
import { Canvas, useFrame } from '@react-three/fiber'
import { useEffect, useMemo, useRef, useState } from 'react'
import type { ComponentRef, CSSProperties, RefObject } from 'react'
import * as THREE from 'three'
import { techPills } from '../data/content'
import type { Theme } from '../hooks/useTheme'
import {
  CLOUD_CENTER_Y,
  NODE_COLORS_DARK,
  NODE_COLORS_LIGHT,
  ORBITS,
  buildParticleSeeds,
  orbitPoint,
} from './cloudLayout'

const PARTICLE_COUNT = 2000
const CAMERA_Z = 9.2
const SEGMENTS = 36
const PACKETS_PER_NODE = 2
const TILT_RADIANS = (6 * Math.PI) / 180
const CORE_SIZE = 1.55
const HALO_SIZE = 4.4
const ZERO_CONTROL: Control = { px: 0, py: 0, scroll: 0 }

type Control = { px: number; py: number; scroll: number }
type CloudSceneProps = { theme: Theme; reduced: boolean }
type DreiLine = ComponentRef<typeof Line>
type PillRefs = RefObject<Array<HTMLLIElement | null>>

function createGlowTexture(): THREE.CanvasTexture {
  const size = 64
  const canvas = document.createElement('canvas')
  canvas.width = size
  canvas.height = size
  const ctx = canvas.getContext('2d')
  if (ctx) {
    const c = size / 2
    const gradient = ctx.createRadialGradient(c, c, 0, c, c, c)
    gradient.addColorStop(0, 'rgba(255,255,255,1)')
    gradient.addColorStop(0.22, 'rgba(255,255,255,0.9)')
    gradient.addColorStop(0.5, 'rgba(200,240,255,0.34)')
    gradient.addColorStop(1, 'rgba(120,200,255,0)')
    ctx.fillStyle = gradient
    ctx.fillRect(0, 0, size, size)
  }
  const texture = new THREE.CanvasTexture(canvas)
  texture.colorSpace = THREE.SRGBColorSpace
  texture.needsUpdate = true
  return texture
}

function buildCloudGeometry(light: boolean) {
  const seeds = buildParticleSeeds(PARTICLE_COUNT, 20260118)
  const positions = new Float32Array(seeds.length * 3)
  const colors = new Float32Array(seeds.length * 3)

  const core = new THREE.Color(light ? '#0ea5e9' : '#e0fbff')
  const mid = new THREE.Color(light ? '#2563eb' : '#22d3ee')
  const edge = new THREE.Color(light ? '#60a5fa' : '#3b82f6')
  const spark = new THREE.Color(light ? '#1d4ed8' : '#ffffff')
  const color = new THREE.Color()

  for (let i = 0; i < seeds.length; i++) {
    const seed = seeds[i]
    positions[i * 3] = seed.lx
    positions[i * 3 + 1] = seed.ly
    positions[i * 3 + 2] = seed.lz

    if (seed.tone > 1) {
      color.copy(mid).lerp(spark, 0.7)
    } else if (seed.tone < 0.5) {
      color.copy(core).lerp(mid, seed.tone / 0.5)
    } else {
      color.copy(mid).lerp(edge, (seed.tone - 0.5) / 0.5)
    }

    colors[i * 3] = color.r * seed.brightness
    colors[i * 3 + 1] = color.g * seed.brightness
    colors[i * 3 + 2] = color.b * seed.brightness
  }

  return { positions, colors }
}

type SceneContentProps = {
  theme: Theme
  reduced: boolean
  control: RefObject<Control>
  pillRefs: PillRefs
}

function SceneContent({ theme, reduced, control, pillRefs }: SceneContentProps) {
  const light = theme === 'light'
  const rootRef = useRef<THREE.Group>(null)
  const cloudRef = useRef<THREE.Group>(null)
  const coreRef = useRef<THREE.Sprite>(null)
  const haloRef = useRef<THREE.Sprite>(null)

  const glowTexture = useMemo(() => createGlowTexture(), [])
  useEffect(() => () => glowTexture.dispose(), [glowTexture])

  const geometry = useMemo(() => {
    const { positions, colors } = buildCloudGeometry(light)
    const geo = new THREE.BufferGeometry()
    geo.setAttribute('position', new THREE.BufferAttribute(positions, 3))
    geo.setAttribute('color', new THREE.BufferAttribute(colors, 3))
    return geo
  }, [light])
  useEffect(() => () => geometry.dispose(), [geometry])

  useFrame((state, delta) => {
    const dt = Math.min(delta, 0.05)
    const pointer = reduced ? ZERO_CONTROL : (control.current ?? ZERO_CONTROL)

    // Cursor parallax: tilt the whole composition up to ±6° toward the pointer, damped.
    const root = rootRef.current
    if (root) {
      const k = 1 - Math.exp(-dt * 3.8)
      root.rotation.y += (pointer.px * TILT_RADIANS - root.rotation.y) * k
      root.rotation.x += (-pointer.py * TILT_RADIANS - root.rotation.x) * k
    }

    // Scroll dolly: ease the camera deeper into the cloud as the hero scrolls away.
    const camera = state.camera
    const goalZ = CAMERA_Z - (reduced ? 0 : pointer.scroll) * 3
    const goalY = (reduced ? 0 : pointer.scroll) * 0.3
    const ck = 1 - Math.exp(-dt * 5)
    camera.position.z += (goalZ - camera.position.z) * ck
    camera.position.y += (goalY - camera.position.y) * ck
    camera.lookAt(0, 0, 0)

    const t = reduced ? 0 : state.clock.elapsedTime

    // Slow rotation of the cloud on its own axis.
    const cloud = cloudRef.current
    if (cloud) {
      cloud.rotation.y = Math.sin(t * 0.24) * 0.2
      cloud.rotation.z = Math.sin(t * 0.17) * 0.032
      cloud.rotation.x = Math.cos(t * 0.2) * 0.026
    }

    // Brighter pulsing core + soft halo.
    const core = coreRef.current
    if (core) {
      core.scale.setScalar(CORE_SIZE * (1 + Math.sin(t * 1.6) * 0.09) * (light ? 0.92 : 1))
      core.material.opacity = (light ? 0.5 : 0.86) * (0.9 + 0.1 * Math.sin(t * 1.6))
    }
    const halo = haloRef.current
    if (halo) {
      halo.scale.setScalar(HALO_SIZE * (1 + Math.sin(t * 1.05 + 0.7) * 0.05))
      halo.material.opacity = (light ? 0.18 : 0.3) * (0.92 + 0.08 * Math.sin(t * 1.05 + 0.7))
    }
  })

  return (
    <group ref={rootRef}>
      <group ref={cloudRef}>
        <points geometry={geometry} frustumCulled={false}>
          <pointsMaterial
            map={glowTexture}
            size={light ? 0.12 : 0.145}
            sizeAttenuation
            vertexColors
            transparent
            opacity={light ? 0.88 : 0.82}
            depthWrite={false}
            blending={light ? THREE.NormalBlending : THREE.AdditiveBlending}
            toneMapped={false}
          />
        </points>

        <sprite ref={haloRef} position={[0, CLOUD_CENTER_Y, 0.05]} scale={HALO_SIZE}>
          <spriteMaterial
            map={glowTexture}
            color={light ? '#60a5fa' : '#3b82f6'}
            transparent
            opacity={light ? 0.18 : 0.3}
            depthWrite={false}
            blending={light ? THREE.NormalBlending : THREE.AdditiveBlending}
            toneMapped={false}
          />
        </sprite>

        <sprite ref={coreRef} position={[0, CLOUD_CENTER_Y, 0.16]} scale={CORE_SIZE}>
          <spriteMaterial
            map={glowTexture}
            color={light ? '#38bdf8' : '#c8f7ff'}
            transparent
            opacity={light ? 0.5 : 0.86}
            depthWrite={false}
            blending={light ? THREE.NormalBlending : THREE.AdditiveBlending}
            toneMapped={false}
          />
        </sprite>
      </group>

      <OrbitSystem
        control={control}
        reduced={reduced}
        light={light}
        glowTexture={glowTexture}
        rootRef={rootRef}
        pillRefs={pillRefs}
      />
    </group>
  )
}

type OrbitSystemProps = {
  control: RefObject<Control>
  reduced: boolean
  light: boolean
  glowTexture: THREE.Texture
  rootRef: RefObject<THREE.Group | null>
  pillRefs: PillRefs
}

function OrbitSystem({ control, reduced, light, glowTexture, rootRef, pillRefs }: OrbitSystemProps) {
  const groupRefs = useRef<Array<THREE.Group | null>>([])
  const lineRefs = useRef<Array<DreiLine | null>>([])
  const clockRef = useRef(0)
  const nodeColors = light ? NODE_COLORS_LIGHT : NODE_COLORS_DARK

  const coreTargets = useMemo(
    () =>
      ORBITS.map(
        (_, i) => new THREE.Vector3(Math.cos(i * 2.1) * 0.26, CLOUD_CENTER_Y + Math.sin(i * 1.7) * 0.2, 0.2),
      ),
    [],
  )

  // Stable point arrays for the initial render of each drei <Line>; updated imperatively every frame.
  const linePoints = useMemo(
    () =>
      ORBITS.map((_, i) => {
        const target = new THREE.Vector3(
          Math.cos(i * 2.1) * 0.26,
          CLOUD_CENTER_Y + Math.sin(i * 1.7) * 0.2,
          0.2,
        )
        return Array.from({ length: SEGMENTS + 1 }, () => target.clone())
      }),
    [],
  )
  const flatPoints = useMemo(() => new Float32Array((SEGMENTS + 1) * 3), [])

  const packets = useMemo(() => {
    const sprites: THREE.Sprite[] = []
    for (let i = 0; i < ORBITS.length; i++) {
      for (let p = 0; p < PACKETS_PER_NODE; p++) {
        const material = new THREE.SpriteMaterial({
          map: glowTexture,
          color: light ? (p === 0 ? '#1d4ed8' : '#0891b2') : p === 0 ? '#e0fbff' : '#7dd3fc',
          transparent: true,
          opacity: 0.9,
          blending: light ? THREE.NormalBlending : THREE.AdditiveBlending,
          depthWrite: false,
          toneMapped: false,
        })
        const sprite = new THREE.Sprite(material)
        sprite.frustumCulled = false
        sprites.push(sprite)
      }
    }
    return sprites
  }, [glowTexture, light])

  useEffect(
    () => () => {
      for (const sprite of packets) (sprite.material as THREE.SpriteMaterial).dispose()
    },
    [packets],
  )

  const scratch = useMemo(
    () => ({
      pointer: new THREE.Vector3(),
      node: new THREE.Vector3(),
      mid: new THREE.Vector3(),
      ctrl: new THREE.Vector3(),
      point: new THREE.Vector3(),
      projected: new THREE.Vector3(),
      curve: new THREE.QuadraticBezierCurve3(new THREE.Vector3(), new THREE.Vector3(), new THREE.Vector3()),
    }),
    [],
  )

  useFrame((state, delta) => {
    const dt = Math.min(delta, 0.05)
    if (!reduced) clockRef.current += dt
    const t = clockRef.current
    const { viewport, camera, size } = state
    const pointer = reduced ? ZERO_CONTROL : (control.current ?? ZERO_CONTROL)
    scratch.pointer.set(pointer.px * (viewport.width / 2), pointer.py * (viewport.height / 2), 0)
    const rootRotation = rootRef.current?.rotation
    camera.updateMatrixWorld()

    for (let i = 0; i < ORBITS.length; i++) {
      const orbit = ORBITS[i]
      const angle = orbit.phase + t * orbit.speed
      orbitPoint(orbit, angle, scratch.node)

      // Nodes ease away from the cursor when it comes close.
      if (!reduced) {
        const dx = scratch.node.x - scratch.pointer.x
        const dy = scratch.node.y - scratch.pointer.y
        const dist = Math.hypot(dx, dy)
        const radius = 1.3
        if (dist < radius && dist > 0.0001) {
          const push = (1 - dist / radius) * 0.42
          scratch.node.x += (dx / dist) * push
          scratch.node.y += (dy / dist) * push
        }
      }

      const group = groupRefs.current[i]
      if (group) group.position.copy(scratch.node)

      // Project the orbiting node to screen space for its glass pill in the DOM overlay.
      const pill = pillRefs.current?.[i]
      if (pill) {
        scratch.projected.copy(scratch.node)
        if (rootRotation) scratch.projected.applyEuler(rootRotation)
        scratch.projected.project(camera)
        const sx = (scratch.projected.x * 0.5 + 0.5) * size.width
        const sy = (-scratch.projected.y * 0.5 + 0.5) * size.height
        pill.style.transform = `translate3d(${sx.toFixed(2)}px, ${sy.toFixed(2)}px, 0) translate(-50%, -50%)`
        if (!pill.classList.contains('is-positioned')) pill.classList.add('is-positioned')
      }

      // Quadratic bezier from the orbiting node to a point inside the cloud core.
      const target = coreTargets[i]
      scratch.mid.copy(scratch.node).add(target).multiplyScalar(0.5)
      const bend = (i % 2 === 0 ? 1 : -1) * 0.26
      scratch.ctrl.set(
        scratch.mid.x - (target.y - scratch.node.y) * bend,
        scratch.mid.y + (target.x - scratch.node.x) * bend,
        scratch.mid.z + 0.4,
      )
      scratch.curve.v0.copy(scratch.node)
      scratch.curve.v1.copy(scratch.ctrl)
      scratch.curve.v2.copy(target)

      for (let s = 0; s <= SEGMENTS; s++) {
        scratch.curve.getPoint(s / SEGMENTS, scratch.point)
        flatPoints[s * 3] = scratch.point.x
        flatPoints[s * 3 + 1] = scratch.point.y
        flatPoints[s * 3 + 2] = scratch.point.z
      }
      const line = lineRefs.current[i]
      if (line) line.geometry.setPositions(flatPoints)

      // Packets travel from the node into the core, fading in and out at both ends.
      for (let p = 0; p < PACKETS_PER_NODE; p++) {
        const sprite = packets[i * PACKETS_PER_NODE + p]
        const u = (t * 0.26 + i * 0.37 + p * 0.5 + 0.1) % 1
        const fade = Math.sin(Math.PI * u)
        scratch.curve.getPoint(u, sprite.position)
        sprite.scale.setScalar(0.1 + 0.2 * fade)
        ;(sprite.material as THREE.SpriteMaterial).opacity = 0.1 + 0.9 * fade
      }
    }
  })

  return (
    <group>
      {ORBITS.map((_, index) => (
        <Line
          key={`link-${index}`}
          ref={(el) => {
            lineRefs.current[index] = el
          }}
          points={linePoints[index]}
          color={light ? '#2563eb' : '#38bdf8'}
          linewidth={1.25}
          transparent
          opacity={light ? 0.36 : 0.34}
          blending={light ? THREE.NormalBlending : THREE.AdditiveBlending}
          depthWrite={false}
          toneMapped={false}
          frustumCulled={false}
        />
      ))}

      {ORBITS.map((_, index) => (
        <group
          key={techPills[index]}
          ref={(el) => {
            groupRefs.current[index] = el
          }}
        >
          <mesh>
            <sphereGeometry args={[0.065, 16, 16]} />
            <meshBasicMaterial color={nodeColors[index]} toneMapped={false} />
          </mesh>
        </group>
      ))}

      {packets.map((sprite, index) => (
        <primitive key={`packet-${index}`} object={sprite} />
      ))}
    </group>
  )
}

/**
 * Lazy-loaded WebGL hero scene (desktop, WebGL-capable, 768px and wider).
 * Loaded through React.lazy so three.js, R3F and drei stay out of the critical bundle.
 */
export default function CloudScene({ theme, reduced }: CloudSceneProps) {
  const wrapRef = useRef<HTMLDivElement>(null)
  const pillRefs = useRef<Array<HTMLLIElement | null>>([])
  const control = useRef<Control>({ px: 0, py: 0, scroll: 0 })
  const [visible, setVisible] = useState(true)
  const [tabVisible, setTabVisible] = useState(true)
  const nodeColors = theme === 'light' ? NODE_COLORS_LIGHT : NODE_COLORS_DARK

  useEffect(() => {
    if (reduced) {
      control.current.px = 0
      control.current.py = 0
      control.current.scroll = 0
      return
    }
    const onPointerMove = (event: PointerEvent) => {
      if (event.pointerType === 'touch') return
      const rect = wrapRef.current?.getBoundingClientRect()
      const cx = rect ? rect.left + rect.width / 2 : window.innerWidth / 2
      const cy = rect ? rect.top + rect.height / 2 : window.innerHeight / 2
      const halfW = Math.max(rect ? rect.width / 2 : 1, 1)
      const halfH = Math.max(rect ? rect.height / 2 : 1, 1)
      control.current.px = Math.max(-1, Math.min(1, (event.clientX - cx) / halfW))
      control.current.py = Math.max(-1, Math.min(1, (event.clientY - cy) / halfH))
    }
    const onScroll = () => {
      const span = Math.max(window.innerHeight * 0.85, 1)
      control.current.scroll = Math.max(0, Math.min(1, window.scrollY / span))
    }
    onScroll()
    window.addEventListener('pointermove', onPointerMove, { passive: true })
    window.addEventListener('pointerdown', onPointerMove, { passive: true })
    window.addEventListener('scroll', onScroll, { passive: true })
    window.addEventListener('resize', onScroll)
    return () => {
      window.removeEventListener('pointermove', onPointerMove)
      window.removeEventListener('pointerdown', onPointerMove)
      window.removeEventListener('scroll', onScroll)
      window.removeEventListener('resize', onScroll)
    }
  }, [reduced])

  useEffect(() => {
    const el = wrapRef.current
    if (!el || typeof IntersectionObserver === 'undefined') return
    const observer = new IntersectionObserver(
      (entries) => setVisible(entries[0]?.isIntersecting ?? true),
      { threshold: 0.01 },
    )
    observer.observe(el)
    return () => observer.disconnect()
  }, [])

  useEffect(() => {
    const onVisibility = () => setTabVisible(!document.hidden)
    onVisibility()
    document.addEventListener('visibilitychange', onVisibility)
    return () => document.removeEventListener('visibilitychange', onVisibility)
  }, [])

  const frameloop = reduced ? 'demand' : visible && tabVisible ? 'always' : 'never'

  return (
    <div ref={wrapRef} className="scene-webgl">
      <Canvas
        flat
        dpr={[1, 1.75]}
        gl={{ antialias: true, alpha: true, powerPreference: 'high-performance' }}
        camera={{ fov: 42, position: [0, 0, CAMERA_Z], near: 0.1, far: 60 }}
        frameloop={frameloop}
      >
        <SceneContent theme={theme} reduced={reduced} control={control} pillRefs={pillRefs} />
      </Canvas>

      <ul className="webgl-pills" aria-hidden="true">
        {techPills.map((pill, index) => (
          <li
            key={pill}
            ref={(el) => {
              pillRefs.current[index] = el
            }}
            className="webgl-pill"
            style={{ '--pill-color': nodeColors[index] } as unknown as CSSProperties}
          >
            <span className="webgl-pill__dot" />
            {pill}
          </li>
        ))}
      </ul>
    </div>
  )
}
