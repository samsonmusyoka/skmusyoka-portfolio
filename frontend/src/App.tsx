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
import { usePrefersReducedMotion } from './hooks/useMediaQuery'
import { useTheme } from './hooks/useTheme'

export default function App() {
  const { theme, toggleTheme } = useTheme()
  const reduced = usePrefersReducedMotion()

  return (
    <>
      <a className="skip-link" href="#main">
        Skip to content
      </a>

      <Background />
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
