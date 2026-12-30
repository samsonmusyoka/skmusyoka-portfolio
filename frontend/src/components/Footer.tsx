import { brand, copy, navItems } from '../data/content'
import { asset } from '../lib/asset'
import { Icon } from './Icons'

const CURRENT_YEAR = new Date().getFullYear()

export function Footer() {
  const socials = [
    { label: 'LinkedIn', href: brand.socials.linkedin, icon: 'linkedin' as const },
    { label: 'GitHub', href: brand.socials.github, icon: 'github' as const },
    { label: 'X (Twitter)', href: brand.socials.x, icon: 'x' as const },
  ].filter((social) => social.href.trim().length > 0)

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
            <p className="footer-blurb">{copy.footer.blurb}</p>
          </div>

          <nav aria-label="Footer">
            <p className="footer-heading">{copy.footer.exploreHeading}</p>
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
            <p className="footer-heading">{copy.footer.elsewhereHeading}</p>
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
          <span>
            © {CURRENT_YEAR} {brand.name}. {copy.footer.rights}
          </span>
          <span className="footer-bottom__meta">
            <span>{brand.location}</span>
            <a className="footer-admin" href={asset('admin/')}>
              Admin
            </a>
          </span>
        </div>
      </div>
    </footer>
  )
}
