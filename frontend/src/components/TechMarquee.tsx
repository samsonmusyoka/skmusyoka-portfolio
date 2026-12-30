import { techStack } from '../data/content'
import { Icon } from './Icons'

function MarqueeGroup({ hidden = false }: { hidden?: boolean }) {
  return (
    <ul className="marquee-group" aria-hidden={hidden ? 'true' : undefined}>
      {techStack.map((tech) => (
        <li key={tech.name} className="tech-logo">
          <Icon name={tech.icon} />
          <span>{tech.name}</span>
        </li>
      ))}
    </ul>
  )
}

export function TechMarquee() {
  return (
    <section className="marquee-section" aria-labelledby="stack-title">
      <div className="container">
        <div className="marquee-head">
          <h2 id="stack-title" className="eyebrow">
            Tech stack
          </h2>
          <span className="marquee-head__hint">Hover to pause</span>
        </div>

        <div className="marquee-mask">
          <div className="marquee-track">
            <MarqueeGroup />
            <MarqueeGroup hidden />
          </div>
        </div>
      </div>
    </section>
  )
}
