import { copy, techStack } from '../data/content'
import { Icon } from './Icons'

function MarqueeGroup({ hidden = false }: { hidden?: boolean }) {
  return (
    <ul className="marquee-group" aria-hidden={hidden ? 'true' : undefined}>
      {techStack.map((tech, index) => (
        <li key={`${index}-${tech.name}`} className="tech-logo">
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
            {copy.marquee.title}
          </h2>
          {copy.marquee.hint ? <span className="marquee-head__hint">{copy.marquee.hint}</span> : null}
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
