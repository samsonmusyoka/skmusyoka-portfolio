import { useEffect, useRef } from 'react'
import type { CSSProperties } from 'react'
import { techPills } from '../data/content'
import type { Theme } from '../hooks/useTheme'
import {
  CLOUD_CENTER_Y,
  NODE_COLORS_DARK,
  NODE_COLORS_LIGHT,
  ORBITS,
  buildParticleSeeds,
  orbitPoint,
} from '../scene/cloudLayout'
import type { Point3 } from '../scene/cloudLayout'

const PARTICLE_COUNT_2D = 420
const SPRITE_SIZE = 48
/** Slightly shorter, varied orbits in 2D so the six pills pass each other less often on small screens. */
const ORBIT_SCALE_2D = [0.94, 0.82, 0.9, 0.78, 0.86, 0.74] as const

type HeroCanvas2DProps = {
  theme: Theme
  reduced: boolean
}

function hexToRgb(hex: string): [number, number, number] {
  const value = hex.replace('#', '')
  const full = value.length === 3 ? value.split('').map((c) => c + c).join('') : value
  const num = parseInt(full, 16)
  return [(num >> 16) & 255, (num >> 8) & 255, num & 255]
}

function makeGlowSprite(hex: string): HTMLCanvasElement {
  const sprite = document.createElement('canvas')
  sprite.width = SPRITE_SIZE
  sprite.height = SPRITE_SIZE
  const g = sprite.getContext('2d')
  if (!g) return sprite
  const [r, gr, b] = hexToRgb(hex)
  const c = SPRITE_SIZE / 2
  const grad = g.createRadialGradient(c, c, 0, c, c, c)
  grad.addColorStop(0, 'rgba(255,255,255,0.95)')
  grad.addColorStop(0.2, `rgba(${r},${gr},${b},0.9)`)
  grad.addColorStop(0.52, `rgba(${r},${gr},${b},0.3)`)
  grad.addColorStop(1, `rgba(${r},${gr},${b},0)`)
  g.fillStyle = grad
  g.fillRect(0, 0, SPRITE_SIZE, SPRITE_SIZE)
  return sprite
}

/**
 * Lightweight canvas-2D version of the hero cloud, used below 768px and whenever WebGL is unavailable.
 * Same composition as the WebGL scene — particle cloud, pulsing core, orbiting pills, bezier links and
 * travelling packets — at a reduced particle count (420 instead of 2,000).
 */
export function HeroCanvas2D({ theme, reduced }: HeroCanvas2DProps) {
  const wrapRef = useRef<HTMLDivElement>(null)
  const canvasRef = useRef<HTMLCanvasElement>(null)
  const pillRefs = useRef<Array<HTMLLIElement | null>>([])
  const light = theme === 'light'
  const nodeColors = light ? NODE_COLORS_LIGHT : NODE_COLORS_DARK

  useEffect(() => {
    const wrap = wrapRef.current
    const canvas = canvasRef.current
    if (!wrap || !canvas) return
    const ctx = canvas.getContext('2d')
    if (!ctx) return

    const isLight = theme === 'light'
    const colors = isLight ? NODE_COLORS_LIGHT : NODE_COLORS_DARK
    const orbits2d = ORBITS.map((orbit, index) => {
      const scale = ORBIT_SCALE_2D[index] ?? 0.86
      return { rx: orbit.rx * scale, ry: orbit.ry * scale, tilt: orbit.tilt, speed: orbit.speed, phase: orbit.phase }
    })
    const seeds = buildParticleSeeds(PARTICLE_COUNT_2D, 77123)
    const spriteCyan = makeGlowSprite(isLight ? '#0891b2' : '#22d3ee')
    const spriteAzure = makeGlowSprite(isLight ? '#2563eb' : '#3b82f6')
    const spriteWhite = makeGlowSprite(isLight ? '#1d4ed8' : '#e0fbff')
    const packetSprites = [spriteWhite, spriteCyan]
    const particleSprites = [spriteWhite, spriteCyan, spriteAzure]
    const lineRgba = isLight ? 'rgba(37, 99, 235, 0.34)' : 'rgba(56, 189, 248, 0.34)'
    const blend: GlobalCompositeOperation = isLight ? 'source-over' : 'lighter'

    const view = { w: 1, h: 1, unit: 1, cx: 0, cy: 0 }
    const node: Point3 = { x: 0, y: 0, z: 0 }

    const resize = () => {
      const rect = wrap.getBoundingClientRect()
      const w = Math.max(1, rect.width)
      const h = Math.max(1, rect.height)
      const dpr = Math.min(window.devicePixelRatio || 1, 2)
      canvas.width = Math.round(w * dpr)
      canvas.height = Math.round(h * dpr)
      canvas.style.width = `${w}px`
      canvas.style.height = `${h}px`
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0)
      view.w = w
      view.h = h
      view.unit = Math.min(w / 6.6, h / 5.0)
      view.cx = w / 2
      view.cy = h * 0.46
    }

    const draw = (t: number) => {
      const { w, h, unit, cx, cy } = view
      ctx.clearRect(0, 0, w, h)
      ctx.save()
      ctx.translate(cx, cy)

      // Pulsing core halo + core
      const pulse = 1 + Math.sin(t * 1.5) * 0.07
      const haloR = 2.3 * unit * (1 + Math.sin(t * 1.1 + 0.8) * 0.04)
      const halo = ctx.createRadialGradient(0, 0, 0, 0, 0, haloR)
      if (isLight) {
        halo.addColorStop(0, 'rgba(37, 99, 235, 0.14)')
        halo.addColorStop(0.55, 'rgba(37, 99, 235, 0.045)')
        halo.addColorStop(1, 'rgba(37, 99, 235, 0)')
      } else {
        halo.addColorStop(0, 'rgba(34, 211, 238, 0.15)')
        halo.addColorStop(0.55, 'rgba(59, 130, 246, 0.06)')
        halo.addColorStop(1, 'rgba(59, 130, 246, 0)')
      }
      ctx.fillStyle = halo
      ctx.beginPath()
      ctx.arc(0, 0, haloR, 0, Math.PI * 2)
      ctx.fill()

      const coreR = 0.95 * unit * pulse
      const core = ctx.createRadialGradient(0, 0, 0, 0, 0, coreR)
      if (isLight) {
        core.addColorStop(0, 'rgba(14, 165, 233, 0.5)')
        core.addColorStop(0.45, 'rgba(56, 189, 248, 0.18)')
        core.addColorStop(1, 'rgba(56, 189, 248, 0)')
      } else {
        core.addColorStop(0, 'rgba(224, 251, 255, 0.8)')
        core.addColorStop(0.38, 'rgba(34, 211, 238, 0.3)')
        core.addColorStop(1, 'rgba(34, 211, 238, 0)')
      }
      ctx.fillStyle = core
      ctx.beginPath()
      ctx.arc(0, 0, coreR, 0, Math.PI * 2)
      ctx.fill()

      // Particle cloud
      ctx.globalCompositeOperation = blend
      for (let i = 0; i < seeds.length; i++) {
        const s = seeds[i]
        const wx = s.lx + Math.sin(t * s.twinkle + s.phase) * 0.024
        const wy = s.ly - CLOUD_CENTER_Y + Math.cos(t * s.twinkle * 0.8 + s.phase) * 0.024
        const px = wx * unit
        const py = -wy * unit
        const tone = s.tone
        const sprite = tone < 0.35 ? particleSprites[0] : tone < 1 ? particleSprites[1] : particleSprites[2]
        const size = (0.105 + s.brightness * 0.085 + (tone > 1 ? 0.045 : 0)) * unit
        const shimmer = 0.68 + 0.28 * Math.sin(t * s.twinkle * 1.6 + s.phase)
        ctx.globalAlpha = Math.min(1, s.brightness * shimmer * (isLight ? 0.72 : 0.78))
        ctx.drawImage(sprite, px - size / 2, py - size / 2, size, size)
      }

      // Orbit links, packets, node dots and DOM pills
      for (let i = 0; i < orbits2d.length; i++) {
        const orbit = orbits2d[i]
        const angle = orbit.phase + t * orbit.speed
        orbitPoint(orbit, angle, node)
        const nx = node.x
        const ny = node.y
        const tx = Math.cos(i * 2.1) * 0.26
        const ty = 0.14 + Math.sin(i * 1.7) * 0.2

        // Quadratic bezier control point, bent perpendicular to the node → core chord
        const midX = (nx + tx) / 2
        const midY = (ny + ty) / 2
        const bend = (i % 2 === 0 ? 1 : -1) * 0.26
        const ctrlX = midX - (ty - ny) * bend
        const ctrlY = midY + (tx - nx) * bend

        ctx.globalCompositeOperation = 'source-over'
        ctx.globalAlpha = 1
        ctx.strokeStyle = lineRgba
        ctx.lineWidth = 1
        ctx.beginPath()
        ctx.moveTo(nx * unit, -ny * unit)
        ctx.quadraticCurveTo(ctrlX * unit, -ctrlY * unit, tx * unit, -ty * unit)
        ctx.stroke()

        ctx.globalCompositeOperation = blend

        // Travelling data packet (one per node at the reduced 2D density)
        const u = (t * 0.26 + i * 0.31 + 0.12) % 1
        const fade = Math.sin(Math.PI * u)
        const inv = 1 - u
        const pktX = (inv * inv * nx + 2 * inv * u * ctrlX + u * u * tx) * unit
        const pktY = -(inv * inv * ny + 2 * inv * u * ctrlY + u * u * ty) * unit
        const pktSize = (0.09 + 0.17 * fade) * unit
        const pktSprite = packetSprites[i % 2]
        ctx.globalAlpha = 0.15 + 0.85 * fade
        ctx.drawImage(pktSprite, pktX - pktSize / 2, pktY - pktSize / 2, pktSize, pktSize)

        // Node glow + dot
        const dotSize = 0.46 * unit
        ctx.globalAlpha = isLight ? 0.5 : 0.65
        ctx.drawImage(i % 2 === 0 ? spriteCyan : spriteAzure, nx * unit - dotSize / 2, -ny * unit - dotSize / 2, dotSize, dotSize)
        ctx.globalCompositeOperation = 'source-over'
        ctx.globalAlpha = 1
        ctx.fillStyle = colors[i]
        ctx.beginPath()
        ctx.arc(nx * unit, -ny * unit, Math.max(2, 0.055 * unit), 0, Math.PI * 2)
        ctx.fill()

        // Glass pill (DOM) follows the projected node
        const pill = pillRefs.current[i]
        if (pill) {
          const sx = cx + nx * unit
          const sy = cy - ny * unit
          pill.style.transform = `translate3d(${sx.toFixed(2)}px, ${sy.toFixed(2)}px, 0) translate(-50%, -50%)`
        }
      }

      ctx.globalAlpha = 1
      ctx.globalCompositeOperation = 'source-over'
      ctx.restore()
    }

    let raf = 0
    let last = 0
    let elapsed = 0
    let inView = true
    let disposed = false

    const loop = (now: number) => {
      if (disposed) return
      if (!last) last = now
      const dt = Math.min((now - last) / 1000, 0.05)
      last = now
      elapsed += dt
      draw(elapsed)
      raf = requestAnimationFrame(loop)
    }
    const start = () => {
      if (raf || reduced || !inView || document.hidden) return
      last = 0
      raf = requestAnimationFrame(loop)
    }
    const stop = () => {
      if (raf) {
        cancelAnimationFrame(raf)
        raf = 0
      }
    }

    resize()
    draw(0)

    const resizeObserver = new ResizeObserver(() => {
      resize()
      draw(elapsed)
    })
    resizeObserver.observe(wrap)

    const intersectionObserver = new IntersectionObserver(
      (entries) => {
        inView = entries[0]?.isIntersecting ?? true
        if (inView) start()
        else stop()
      },
      { threshold: 0.01 },
    )
    intersectionObserver.observe(wrap)

    const onVisibility = () => {
      if (document.hidden) stop()
      else start()
    }
    document.addEventListener('visibilitychange', onVisibility)

    start()

    return () => {
      disposed = true
      stop()
      resizeObserver.disconnect()
      intersectionObserver.disconnect()
      document.removeEventListener('visibilitychange', onVisibility)
    }
  }, [theme, reduced])

  return (
    <div ref={wrapRef} className="fallback-2d" aria-hidden="true">
      <canvas ref={canvasRef} />
      <ul className="fallback-pills">
        {techPills.map((pill, index) => (
          <li
            key={pill}
            ref={(el) => {
              pillRefs.current[index] = el
            }}
            className="fallback-pill"
            style={{ '--pill-color': nodeColors[index] } as unknown as CSSProperties}
          >
            {pill}
          </li>
        ))}
      </ul>
    </div>
  )
}
