import { useEffect, useRef, useState } from 'react'
import type { MouseEvent } from 'react'
import { AnimatePresence, motion, useReducedMotion } from 'framer-motion'
import { navItems, brand } from '../data/content'
import { useActiveSection } from '../hooks/useActiveSection'
import { useMediaQuery } from '../hooks/useMediaQuery'
import type { Theme } from '../hooks/useTheme'
import { asset } from '../lib/asset'
import { EASE } from '../lib/motion'
import { Icon } from './Icons'

const SECTION_IDS = navItems.map((item) => item.href.slice(1))

type HeaderProps = {
  theme: Theme
  onToggleTheme: () => void
}

export function Header({ theme, onToggleTheme }: HeaderProps) {
  const [scrolled, setScrolled] = useState(false)
  const [open, setOpen] = useState(false)
  const [quickExit, setQuickExit] = useState(false)
  const pendingTarget = useRef<string | null>(null)
  const active = useActiveSection(SECTION_IDS)
  const reduced = useReducedMotion()
  const isDesktop = useMediaQuery('(min-width: 981px)')

  useEffect(() => {
    const onScroll = () => setScrolled(window.scrollY > 12)
    onScroll()
    window.addEventListener('scroll', onScroll, { passive: true })
    return () => window.removeEventListener('scroll', onScroll)
  }, [])

  useEffect(() => {
    if (isDesktop) setOpen(false)
  }, [isDesktop])

  useEffect(() => {
    if (!open) return
    const onKeyDown = (event: KeyboardEvent) => {
      if (event.key === 'Escape') setOpen(false)
    }
    window.addEventListener('keydown', onKeyDown)
    return () => window.removeEventListener('keydown', onKeyDown)
  }, [open])

  const closeMenu = () => {
    pendingTarget.current = null
    setQuickExit(false)
    setOpen(false)
  }

  /**
   * With the mobile menu open, collapsing it shifts the whole document, which cancels the browser's
   * native fragment scroll. Close the menu without its exit animation and scroll once it has unmounted.
   */
  const handleMobileNav = (event: MouseEvent<HTMLAnchorElement>, href: string) => {
    if (!open || !href.startsWith('#')) return
    event.preventDefault()
    pendingTarget.current = href
    setQuickExit(true)
    setOpen(false)
  }

  const handleExitComplete = () => {
    const href = pendingTarget.current
    pendingTarget.current = null
    setQuickExit(false)
    if (!href) return
    const target = document.getElementById(href.slice(1))
    if (!target) return
    target.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'start' })
    history.replaceState(null, '', href)
  }

  const themeLabel = theme === 'dark' ? 'Switch to light theme' : 'Switch to dark theme'

  return (
    <header className={`site-header${scrolled ? ' is-scrolled' : ''}${open ? ' is-open' : ''}`}>
      <div className="container header-inner">
        <a
          className="brand"
          href="#home"
          aria-label={`${brand.name} — home`}
          onClick={(event) => {
            if (open) handleMobileNav(event, '#home')
            else closeMenu()
          }}
        >
          <span className="brand-mark">
            <img src={asset('brand/logo-96.png')} alt="" width={42} height={42} />
          </span>
          <span className="brand-copy">
            <span className="brand-name">{brand.name}</span>
            <span className="brand-sub">{brand.subBrand}</span>
          </span>
        </a>

        <nav className="desktop-nav" aria-label="Primary">
          {navItems.map((item) => {
            const id = item.href.slice(1)
            return (
              <a
                key={item.href}
                className="nav-link"
                href={item.href}
                aria-current={active === id ? 'true' : undefined}
              >
                {item.label}
              </a>
            )
          })}
        </nav>

        <div className="header-actions">
          <button
            type="button"
            className="icon-button theme-toggle"
            onClick={onToggleTheme}
            aria-label={themeLabel}
            title={themeLabel}
          >
            <Icon name="sun" className="icon icon-sun" />
            <Icon name="moon" className="icon icon-moon" />
          </button>

          <a className="btn btn-primary btn-sm header-cta" href="#contact">
            Book a free consultation
            <Icon name="arrowRight" />
          </a>

          <button
            type="button"
            className="icon-button nav-toggle"
            aria-expanded={open}
            aria-controls="mobile-nav"
            aria-label={open ? 'Close menu' : 'Open menu'}
            onClick={() => setOpen((value) => !value)}
          >
            <Icon name={open ? 'close' : 'menu'} />
          </button>
        </div>
      </div>

      <AnimatePresence initial={false} onExitComplete={handleExitComplete}>
        {open ? (
          <motion.nav
            id="mobile-nav"
            className="mobile-nav"
            aria-label="Mobile"
            initial={reduced ? false : { opacity: 0, y: -10 }}
            animate={{ opacity: 1, y: 0 }}
            exit={
              reduced || quickExit
                ? { opacity: 0, transition: { duration: 0 } }
                : { opacity: 0, y: -10, transition: { duration: 0.22, ease: EASE } }
            }
            transition={{ duration: 0.28, ease: EASE }}
          >
            <div className="container mobile-nav__inner">
              {navItems.map((item) => (
                <a
                  key={item.href}
                  className="mobile-nav__link"
                  href={item.href}
                  onClick={(event) => handleMobileNav(event, item.href)}
                >
                  {item.label}
                  <Icon name="arrowUpRight" />
                </a>
              ))}
              <a className="btn btn-primary" href="#contact" onClick={(event) => handleMobileNav(event, '#contact')}>
                Book a free consultation
                <Icon name="arrowRight" />
              </a>
            </div>
          </motion.nav>
        ) : null}
      </AnimatePresence>
    </header>
  )
}
