import { useRef } from 'react'
import { motion, useReducedMotion, useScroll, useTransform } from 'framer-motion'
import { processSteps } from '../data/content'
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
      <span className="timeline-step__number">Step {step.number}</span>
      <h4>{step.title}</h4>
      <p>{step.description}</p>
    </>
  )

  return (
    <section id="about" className="section" aria-labelledby="about-title">
      <div className="container">
        <div className="about-band">
          <Reveal>
            <span className="eyebrow">About · How I work</span>
            <h2 id="about-title" className="section-title">
              Senior engineering judgement, without the enterprise overhead.
            </h2>
            <p className="section-lead">
              I&rsquo;m Samson Musyoka — a cloud engineer, AWS solutions architect and n8n automation expert based in
              Nairobi, working with SMEs and startups in Kenya and abroad. I design the infrastructure and automations
              that keep growing businesses reliable, then hand them over documented and ready to operate.
            </p>
          </Reveal>

          <Reveal className="about-band__note" delay={STAGGER}>
            <p>
              <strong>Nairobi-based, working worldwide.</strong> I work directly with founders and operations leads —
              no account managers, no jargon, no oversized proposals.
            </p>
            <p>
              Every engagement starts with a free consultation and ends with something your team can run: documented
              systems, trained people and a clear next priority.
            </p>
          </Reveal>
        </div>

        <div className="section-head">
          <Reveal className="section-head__copy">
            <span className="eyebrow">The process</span>
            <h3 className="section-title timeline-title">Four steps from first audit to daily operations.</h3>
            <p className="section-lead">
              The same disciplined path whether we are moving workloads to AWS, automating invoice handling in n8n or
              rebuilding an ICT roadmap — short feedback loops, decisions you can audit and no surprises at handover.
            </p>
          </Reveal>
          <Reveal className="section-head__aside" delay={STAGGER}>
            <p>
              Most first engagements move from Discover to a working Automate release inside two to four weeks, depending
              on how quickly we can access your systems and people.
            </p>
          </Reveal>
        </div>

        <div className="timeline" ref={timelineRef}>
          <div className="timeline__rail" aria-hidden="true" />
          <motion.div className="timeline__progress" aria-hidden="true" style={{ scaleX: reduced ? 1 : progress }} />
          <div className="timeline__mobile-rail" aria-hidden="true" />
          <motion.div className="timeline__mobile-progress" aria-hidden="true" style={lineStyle} />

          <ol className="timeline__steps">
            {processSteps.map((step, index) =>
              reduced ? (
                <li key={step.number} className="timeline-step">
                  {renderStep(step)}
                </li>
              ) : (
                <motion.li
                  key={step.number}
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
