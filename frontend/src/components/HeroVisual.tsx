import { techPills } from '../data/content'
import type { Theme } from '../hooks/useTheme'
import { HeroScene } from './HeroScene'

type HeroVisualProps = {
  theme: Theme
  reduced: boolean
}

export function HeroVisual({ theme, reduced }: HeroVisualProps) {
  return (
    <div className="hero-visual">
      <div className="scene-stage">
        <div className="scene-fallback-wrap">
          <HeroScene theme={theme} reduced={reduced} />
        </div>
        <span className="scene-hint" aria-hidden="true">
          <span className="scene-hint__line" />
          Live cloud topology
        </span>
      </div>

      <aside className="tech-stack-card" aria-label="Current tech stack">
        <div className="tech-stack-card__head">
          <span className="tech-stack-card__label">Tech stack</span>
          <span className="live-indicator">Live</span>
        </div>
        <ul className="tech-pills">
          {techPills.map((pill) => (
            <li key={pill} className="tech-pill">
              {pill}
            </li>
          ))}
        </ul>
      </aside>
    </div>
  )
}
