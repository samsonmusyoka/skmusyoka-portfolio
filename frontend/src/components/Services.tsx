import { copy, services } from '../data/content'
import { STAGGER } from '../lib/motion'
import { Icon } from './Icons'
import { Reveal } from './Reveal'

export function Services() {
  const total = String(services.length).padStart(2, '0')

  return (
    <section id="services" className="section" aria-labelledby="services-title">
      <div className="container">
        <div className="section-head">
          <Reveal className="section-head__copy">
            <span className="eyebrow">{copy.services.eyebrow}</span>
            <h2 id="services-title" className="section-title">
              {copy.services.title}
            </h2>
            <p className="section-lead">{copy.services.lead}</p>
          </Reveal>
          <Reveal className="section-head__aside" delay={STAGGER}>
            <p>{copy.services.aside}</p>
          </Reveal>
        </div>

        <div className="services-grid">
          {services.map((service, index) => (
            <Reveal key={service.id} className="service-card glass card-trace" delay={index * STAGGER}>
              <div className="service-card__top">
                <span className="icon-badge" aria-hidden="true">
                  <Icon name={service.icon} />
                </span>
                <span className="service-card__index">
                  {String(index + 1).padStart(2, '0')} / {total}
                </span>
              </div>

              <h3>{service.title}</h3>
              <p className="service-card__desc">{service.description}</p>

              <ul className="service-outcomes">
                {service.outcomes.map((outcome, outcomeIndex) => (
                  <li key={`${outcomeIndex}-${outcome}`}>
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
