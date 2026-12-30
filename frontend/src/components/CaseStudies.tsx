import { useState } from 'react'
import { caseStudies, copy } from '../data/content'
import { STAGGER } from '../lib/motion'
import { CountUp } from './CountUp'
import { Dialog } from './Dialog'
import { Icon } from './Icons'
import { Reveal } from './Reveal'

export function CaseStudies() {
  const [activeId, setActiveId] = useState<string | null>(null)
  const active = caseStudies.find((item) => item.id === activeId) ?? null
  const text = copy.caseStudies

  return (
    <section id="case-studies" className="section" aria-labelledby="case-studies-title">
      <div className="container">
        <div className="section-head">
          <Reveal className="section-head__copy">
            <span className="eyebrow">{text.eyebrow}</span>
            <h2 id="case-studies-title" className="section-title">
              {text.title}
            </h2>
            <p className="section-lead">{text.lead}</p>
          </Reveal>
          <Reveal className="section-head__aside" delay={STAGGER}>
            <p>{text.aside}</p>
          </Reveal>
        </div>

        <div className="case-grid">
          {caseStudies.map((study, index) => (
            <Reveal key={study.id} className="case-card glass" delay={index * STAGGER}>
              <div className="case-card__top">
                <p className="case-card__client">{study.client}</p>
                <p className="case-card__metric">
                  <span className="case-card__metric-value">
                    <CountUp value={study.metricValue} />
                  </span>
                  <span className="case-card__metric-suffix">{study.metricSuffix}</span>
                  <span className="case-card__metric-label">{study.metricLabel}</span>
                </p>
              </div>

              <div className="case-card__body">
                <h3>{study.headline}</h3>
                <p className="case-card__summary">{study.summary}</p>

                <ul className="tag-row" aria-label={`${study.headline} — stack`}>
                  {study.stack.map((tech, techIndex) => (
                    <li key={`${techIndex}-${tech}`} className="mono-tag">
                      {tech}
                    </li>
                  ))}
                </ul>

                <button
                  type="button"
                  className="text-link"
                  aria-haspopup="dialog"
                  onClick={() => setActiveId(study.id)}
                >
                  {text.cardLink}
                  <Icon name="arrowRight" />
                </button>
              </div>
            </Reveal>
          ))}
        </div>
      </div>

      <Dialog open={active !== null} onClose={() => setActiveId(null)} labelledBy="case-dialog-title">
        {active ? (
          <>
            <p className="modal-meta">
              <span className="category-tag">{text.dialogTag}</span>
              <span>{active.client}</span>
            </p>
            <h2 id="case-dialog-title">{active.headline}</h2>

            <p className="modal-metric">
              <strong>
                {active.metricValue}
                {active.metricSuffix}
              </strong>
              <span>{active.metricLabel}</span>
            </p>

            <p className="modal-summary">{active.summary}</p>

            <div className="modal-section">
              <h3>{text.problemHeading}</h3>
              <p>{active.problem}</p>
            </div>

            <div className="modal-section">
              <h3>{text.architectureHeading}</h3>
              <ul>
                {active.architecture.map((point, pointIndex) => (
                  <li key={`${pointIndex}-${point}`}>{point}</li>
                ))}
              </ul>
            </div>

            <div className="modal-section">
              <h3>{text.resultHeading}</h3>
              <ul>
                {active.result.map((point, pointIndex) => (
                  <li key={`${pointIndex}-${point}`}>{point}</li>
                ))}
              </ul>
            </div>

            <div className="modal-section">
              <h3>{text.stackHeading}</h3>
              <div className="tag-row">
                {active.stack.map((tech, techIndex) => (
                  <span key={`${techIndex}-${tech}`} className="mono-tag">
                    {tech}
                  </span>
                ))}
              </div>
              <p>
                <a className="btn btn-primary btn-sm" href="#contact" onClick={() => setActiveId(null)}>
                  {text.dialogCta}
                  <Icon name="arrowRight" />
                </a>
              </p>
            </div>
          </>
        ) : null}
      </Dialog>
    </section>
  )
}
