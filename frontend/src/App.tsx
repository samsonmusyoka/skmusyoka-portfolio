import { useEffect } from 'react'
import { Announcements } from './components/Announcements'
import { Background } from './components/Background'
import { CaseStudies } from './components/CaseStudies'
import { Contact } from './components/Contact'
import { Footer } from './components/Footer'
import { Header } from './components/Header'
import { Hero } from './components/Hero'
import { Insights } from './components/Insights'
import { Process } from './components/Process'
import { Services } from './components/Services'
import { TechMarquee } from './components/TechMarquee'
import { seo } from './data/content'
import { usePrefersReducedMotion } from './hooks/useMediaQuery'
import { useTheme } from './hooks/useTheme'

function syncSeo() {
  document.title = seo.title
  const metas: Array<[string, string]> = [
    ['meta[name="description"]', seo.description],
    ['meta[property="og:title"]', seo.title],
    ['meta[property="og:description"]', seo.description],
    ['meta[name="twitter:title"]', seo.title],
    ['meta[name="twitter:description"]', seo.description],
  ]
  for (const [selector, content] of metas) {
    document.querySelector(selector)?.setAttribute('content', content)
  }
}

export default function App() {
  const { theme, toggleTheme } = useTheme()
  const reduced = usePrefersReducedMotion()

  useEffect(() => {
    syncSeo()
  }, [])

  return (
    <>
      <a className="skip-link" href="#main">
        Skip to content
      </a>

      <Background />
      <Announcements />
      <Header theme={theme} onToggleTheme={toggleTheme} />

      <div className="page-shell">
        <main id="main" tabIndex={-1}>
          <Hero theme={theme} reduced={reduced} />
          <Services />
          <hr className="section-divider" />
          <Process />
          <hr className="section-divider" />
          <CaseStudies />
          <TechMarquee />
          <Insights />
          <hr className="section-divider" />
          <Contact />
        </main>
        <Footer />
      </div>
    </>
  )
}
