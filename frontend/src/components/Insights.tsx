import { useState } from 'react'
import { copy, insights } from '../data/content'
import { STAGGER } from '../lib/motion'
import { Dialog } from './Dialog'
import { Icon } from './Icons'
import { Reveal } from './Reveal'

export function Insights() {
  const [activeId, setActiveId] = useState<string | null>(null)
  const active = insights.find((item) => item.id === activeId) ?? null
  const text = copy.insights

  return (
    <section id="insights" className="section" aria-labelledby="insights-title">
      <div className="container">
        <div className="section-head">
          <Reveal className="section-head__copy">
            <span className="eyebrow">{text.eyebrow}</span>
            <h2 id="insights-title" className="section-title">
              {text.title}
            </h2>
            <p className="section-lead">{text.lead}</p>
          </Reveal>
          <Reveal className="section-head__aside" delay={STAGGER}>
            <p>{text.aside}</p>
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
                  {text.cardLink}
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

            {active.body.map((paragraph, index) => (
              <p key={index} className="modal-summary">
                {paragraph}
              </p>
            ))}

            <div className="modal-section">
              <h3>{text.practiceHeading}</h3>
              <p>{text.practiceBody}</p>
              <p>
                <a className="btn btn-primary btn-sm" href="#contact" onClick={() => setActiveId(null)}>
                  {text.practiceCta}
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
