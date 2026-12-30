import { useRef } from 'react'
import type { CSSProperties } from 'react'
import { motion, useReducedMotion, useScroll, useTransform } from 'framer-motion'
import { copy, processSteps } from '../data/content'
import { EASE, REVEAL_DURATION, STAGGER } from '../lib/motion'
import { Reveal } from './Reveal'

export function Process() {
  const timelineRef = useRef<HTMLDivElement>(null)
  const reduced = useReducedMotion()
  const { scrollYProgress } = useScroll({
    target: timelineRef,
    offset: ['start 82%', 'end 62%'],
  })
  const progress = useTransform(scrollYProgress, [0, 1], [0, 1])
  const lineStyle = reduced ? { scaleX: 1, scaleY: 1 } : { scaleX: progress, scaleY: progress }

  const renderStep = (step: (typeof processSteps)[number]) => (
    <>
      <span className="timeline-step__dot" aria-hidden="true" />
      <span className="timeline-step__number">
        {copy.process.stepPrefix} {step.number}
      </span>
      <h4>{step.title}</h4>
      <p>{step.description}</p>
    </>
  )

  return (
    <section id="about" className="section" aria-labelledby="about-title">
      <div className="container">
        <div className="about-band">
          <Reveal>
            <span className="eyebrow">{copy.about.eyebrow}</span>
            <h2 id="about-title" className="section-title">
              {copy.about.title}
            </h2>
            <p className="section-lead">{copy.about.lead}</p>
          </Reveal>

          <Reveal className="about-band__note" delay={STAGGER}>
            <p>
              <strong>{copy.about.noteStrong}</strong> {copy.about.noteParagraphs[0]}
            </p>
            {copy.about.noteParagraphs.slice(1).map((paragraph, index) => (
              <p key={index}>{paragraph}</p>
            ))}
          </Reveal>
        </div>

        <div className="section-head">
          <Reveal className="section-head__copy">
            <span className="eyebrow">{copy.process.eyebrow}</span>
            <h3 className="section-title timeline-title">{copy.process.title}</h3>
            <p className="section-lead">{copy.process.lead}</p>
          </Reveal>
          <Reveal className="section-head__aside" delay={STAGGER}>
            <p>{copy.process.aside}</p>
          </Reveal>
        </div>

        <div className="timeline" ref={timelineRef}>
          <div className="timeline__rail" aria-hidden="true" />
          <motion.div className="timeline__progress" aria-hidden="true" style={{ scaleX: reduced ? 1 : progress }} />
          <div className="timeline__mobile-rail" aria-hidden="true" />
          <motion.div className="timeline__mobile-progress" aria-hidden="true" style={lineStyle} />

          <ol
            className="timeline__steps"
            style={{ '--timeline-cols': Math.max(processSteps.length, 1) } as CSSProperties}
          >
            {processSteps.map((step, index) =>
              reduced ? (
                <li key={`${step.number}-${index}`} className="timeline-step">
                  {renderStep(step)}
                </li>
              ) : (
                <motion.li
                  key={`${step.number}-${index}`}
                  className="timeline-step"
                  initial={{ opacity: 0, y: 24 }}
                  whileInView={{ opacity: 1, y: 0 }}
                  viewport={{ once: true, amount: 0.35 }}
                  transition={{ duration: REVEAL_DURATION, ease: EASE, delay: index * STAGGER }}
                >
                  {renderStep(step)}
                </motion.li>
              ),
            )}
          </ol>
        </div>
      </div>
    </section>
  )
}
