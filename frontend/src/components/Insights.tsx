import { useState } from 'react'
import { insights } from '../data/content'
import { STAGGER } from '../lib/motion'
import { Dialog } from './Dialog'
import { Icon } from './Icons'
import { Reveal } from './Reveal'

export function Insights() {
  const [activeId, setActiveId] = useState<string | null>(null)
  const active = insights.find((item) => item.id === activeId) ?? null

  return (
    <section id="insights" className="section" aria-labelledby="insights-title">
      <div className="container">
        <div className="section-head">
          <Reveal className="section-head__copy">
            <span className="eyebrow">Insights</span>
            <h2 id="insights-title" className="section-title">
              Notes from real builds.
            </h2>
            <p className="section-lead">
              Practical write-ups on cloud migrations, automation and technical leadership for teams that are growing
              faster than their systems.
            </p>
          </Reveal>
          <Reveal className="section-head__aside" delay={STAGGER}>
            <p>Short, field-tested reads — the same guidance I give clients during an engagement, written down.</p>
          </Reveal>
        </div>

        <div className="insights-grid">
          {insights.map((article, index) => (
            <Reveal key={article.id} className="insight-card glass" delay={index * STAGGER}>
              <div className="insight-card__meta">
                <span className="category-tag">{article.category}</span>
                <time dateTime={article.dateTime}>{article.date}</time>
              </div>

              <h3>{article.title}</h3>
              <p className="insight-card__excerpt">{article.excerpt}</p>

              <div className="insight-card__footer">
                <span className="insight-card__read">{article.readTime}</span>
                <button
                  type="button"
                  className="text-link"
                  aria-haspopup="dialog"
                  onClick={() => setActiveId(article.id)}
                >
                  Read article
                  <Icon name="arrowRight" />
                </button>
              </div>
            </Reveal>
          ))}
        </div>
      </div>

      <Dialog open={active !== null} onClose={() => setActiveId(null)} labelledBy="insight-dialog-title">
        {active ? (
          <>
            <p className="modal-meta">
              <span className="category-tag">{active.category}</span>
              <time dateTime={active.dateTime}>{active.date}</time>
              <span>·</span>
              <span>{active.readTime}</span>
            </p>
            <h2 id="insight-dialog-title">{active.title}</h2>

            {active.body.map((paragraph) => (
              <p key={paragraph.slice(0, 32)} className="modal-summary">
                {paragraph}
              </p>
            ))}

            <div className="modal-section">
              <h3>Put this into practice</h3>
              <p>
                Want a second opinion on where this applies to your business? Book a free consultation and bring your
                current setup — you&rsquo;ll leave with clear next steps either way.
              </p>
              <p>
                <a className="btn btn-primary btn-sm" href="#contact" onClick={() => setActiveId(null)}>
                  Book a free consultation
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
