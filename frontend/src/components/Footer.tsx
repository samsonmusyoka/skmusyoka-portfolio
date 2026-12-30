import { brand, navItems } from '../data/content'
import { asset } from '../lib/asset'
import { Icon } from './Icons'

const socials = [
  { label: 'LinkedIn', href: brand.socials.linkedin, icon: 'linkedin' as const },
  { label: 'GitHub', href: brand.socials.github, icon: 'github' as const },
  { label: 'X (Twitter)', href: brand.socials.x, icon: 'x' as const },
]

const CURRENT_YEAR = new Date().getFullYear()

export function Footer() {
  return (
    <footer className="site-footer">
      <div className="container">
        <div className="footer-grid">
          <div className="footer-brand">
            <a className="brand" href="#home" aria-label={`${brand.name} — back to top`}>
              <span className="brand-mark">
                <img src={asset('brand/logo-96.png')} alt="" width={42} height={42} />
              </span>
              <span className="brand-copy">
                <span className="brand-name">{brand.name}</span>
                <span className="brand-sub">{brand.subBrand}</span>
              </span>
            </a>
            <p className="footer-blurb">
              Cloud architecture, n8n automation and dependable ICT systems for SMEs and startups — built in Nairobi,
              delivered worldwide.
            </p>
          </div>

          <nav aria-label="Footer">
            <p className="footer-heading">Explore</p>
            <div className="footer-links">
              {navItems.map((item) => (
                <a key={item.href} href={item.href}>
                  {item.label}
                </a>
              ))}
              <a href={`mailto:${brand.email}`}>{brand.email}</a>
            </div>
          </nav>

          <div>
            <p className="footer-heading">Elsewhere</p>
            <div className="footer-social">
              {socials.map((social) => (
                <a key={social.label} href={social.href} target="_blank" rel="noreferrer noopener" aria-label={social.label}>
                  <Icon name={social.icon} />
                </a>
              ))}
            </div>
          </div>
        </div>

        <div className="footer-bottom">
          <span>© {CURRENT_YEAR} {brand.name}. All rights reserved.</span>
          <span>{brand.location}</span>
        </div>
      </div>
    </footer>
  )
}
