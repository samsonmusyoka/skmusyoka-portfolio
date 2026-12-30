import { services } from '../data/content'
import { STAGGER } from '../lib/motion'
import { Icon } from './Icons'
import { Reveal } from './Reveal'

export function Services() {
  return (
    <section id="services" className="section" aria-labelledby="services-title">
      <div className="container">
        <div className="section-head">
          <Reveal className="section-head__copy">
            <span className="eyebrow">Services</span>
            <h2 id="services-title" className="section-title">
              Three ways I help growing teams move faster.
            </h2>
            <p className="section-lead">
              Focused engagements that fix the systems slowing you down — each scoped to a business outcome, documented
              for your team, and delivered without enterprise overhead.
            </p>
          </Reveal>
          <Reveal className="section-head__aside" delay={STAGGER}>
            <p>
              Not sure where to start? The free consultation is where we figure out which of these actually matters for
              your next quarter.
            </p>
          </Reveal>
        </div>

        <div className="services-grid">
          {services.map((service, index) => (
            <Reveal key={service.id} className="service-card glass card-trace" delay={index * STAGGER}>
              <div className="service-card__top">
                <span className="icon-badge" aria-hidden="true">
                  <Icon name={service.icon} />
                </span>
                <span className="service-card__index">0{index + 1} / 03</span>
              </div>

              <h3>{service.title}</h3>
              <p className="service-card__desc">{service.description}</p>

              <ul className="service-outcomes">
                {service.outcomes.map((outcome) => (
                  <li key={outcome}>
                    <Icon name="check" />
                    <span>{outcome}</span>
                  </li>
                ))}
              </ul>
            </Reveal>
          ))}
        </div>
      </div>
    </section>
  )
}
