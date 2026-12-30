import { brand, copy } from '../data/content'
import type { Theme } from '../hooks/useTheme'
import { HeroVisual } from './HeroVisual'
import { Icon } from './Icons'

type HeroProps = {
  theme: Theme
  reduced: boolean
}

const [firstName, ...restOfName] = brand.name.trim().split(/\s+/)
const lastName = restOfName.join(' ')

export function Hero({ theme, reduced }: HeroProps) {
  return (
    <section id="home" className="hero" aria-labelledby="hero-title">
      <div className="container hero-grid">
        <div className="hero-copy">
          <p className="status-pill">
            <span className="status-dot" aria-hidden="true" />
            {brand.status}
          </p>

          <h1 id="hero-title" className="hero-name">
            <span>{firstName}</span>
            {lastName ? <span className="gradient-text">{lastName}</span> : null}
          </h1>

          <p className="hero-role">{brand.role}</p>

          <p className="hero-intro">{brand.promise}</p>

          <div className="hero-actions">
            <a className="btn btn-primary btn-lg" href="#contact">
              {copy.hero.ctaPrimary}
              <Icon name="arrowRight" />
            </a>
            <a className="btn btn-secondary btn-lg" href="#case-studies">
              {copy.hero.ctaSecondary}
              <Icon name="arrowUpRight" />
            </a>
          </div>

          <p className="hero-meta">
            <span>
              <Icon name="pin" />
              {brand.base}
            </span>
            <span>
              <Icon name="clock" />
              {brand.responseTime}
            </span>
          </p>

          <a className="scroll-cue" href="#services" aria-label="Scroll to services">
            <span className="scroll-cue__rail" aria-hidden="true" />
            {copy.hero.scrollCue}
          </a>
        </div>

        <HeroVisual theme={theme} reduced={reduced} />
      </div>
    </section>
  )
}
