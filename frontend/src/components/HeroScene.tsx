import { Component, Suspense, lazy, useEffect, useState } from 'react'
import type { ReactNode } from 'react'
import type { Theme } from '../hooks/useTheme'
import { HeroCanvas2D } from './HeroCanvas2D'

const CloudScene = lazy(() => import('../scene/CloudScene'))

function supportsWebGL(): boolean {
  try {
    const canvas = document.createElement('canvas')
    return Boolean(canvas.getContext('webgl2') || canvas.getContext('webgl'))
  } catch {
    return false
  }
}

type BoundaryProps = { fallback: ReactNode; children: ReactNode }
type BoundaryState = { failed: boolean }

/** If the WebGL scene throws at runtime (driver loss, context limit) we keep the hero alive with the 2D version. */
class SceneBoundary extends Component<BoundaryProps, BoundaryState> {
  state: BoundaryState = { failed: false }

  static getDerivedStateFromError(): BoundaryState {
    return { failed: true }
  }

  render() {
    return this.state.failed ? this.props.fallback : this.props.children
  }
}

type HeroSceneProps = {
  theme: Theme
  reduced: boolean
}

export function HeroScene({ theme, reduced }: HeroSceneProps) {
  const [compact, setCompact] = useState(() => window.matchMedia('(max-width: 767px)').matches)
  const [webgl] = useState(supportsWebGL)

  useEffect(() => {
    const mql = window.matchMedia('(max-width: 767px)')
    const onChange = () => setCompact(mql.matches)
    mql.addEventListener('change', onChange)
    return () => mql.removeEventListener('change', onChange)
  }, [])

  const fallback = <HeroCanvas2D theme={theme} reduced={reduced} />

  if (!webgl || compact) return fallback

  return (
    <SceneBoundary fallback={fallback}>
      <Suspense
        fallback={
          <div className="scene-loading" role="status">
            Assembling cloud…
          </div>
        }
      >
        <CloudScene key={theme} theme={theme} reduced={reduced} />
      </Suspense>
    </SceneBoundary>
  )
}
