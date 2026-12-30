import { useMemo } from 'react'
import type { CSSProperties } from 'react'

function seeded(seed: number) {
  let a = seed >>> 0
  return () => {
    a = (a + 0x6d2b79f5) >>> 0
    let t = Math.imul(a ^ (a >>> 15), 1 | a)
    t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296
  }
}

const STAR_COUNT = 56

type Star = {
  left: number
  top: number
  size: number
  opacity: number
  duration: number
  delay: number
}

function buildStars(): Star[] {
  const rand = seeded(9031)
  return Array.from({ length: STAR_COUNT }, () => ({
    left: Math.round(rand() * 10000) / 100,
    top: Math.round(rand() * 10000) / 100,
    size: Math.round((1 + rand() * 1.5) * 10) / 10,
    opacity: Math.round((0.25 + rand() * 0.55) * 100) / 100,
    duration: Math.round((4 + rand() * 5) * 10) / 10,
    delay: Math.round(rand() * 6 * 10) / 10,
  }))
}

/** Fixed blueprint grid and sparse starfield behind the whole page. */
export function Background() {
  const stars = useMemo(() => buildStars(), [])

  return (
    <div className="site-backdrop" aria-hidden="true">
      <div className="blueprint-grid" />
      <div className="starfield">
        {stars.map((star, index) => (
          <span
            key={index}
            className="star"
            style={
              {
                left: `${star.left}%`,
                top: `${star.top}%`,
                width: `${star.size}px`,
                height: `${star.size}px`,
                '--star-opacity': star.opacity,
                '--star-duration': `${star.duration}s`,
                '--star-delay': `-${star.delay}s`,
              } as unknown as CSSProperties
            }
          />
        ))}
      </div>
    </div>
  )
}
