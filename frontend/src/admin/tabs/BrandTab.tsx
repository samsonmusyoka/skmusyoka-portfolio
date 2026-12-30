import type { SiteContent } from '../../data/content'
import { Panel, TextAreaField, TextField } from '../fields'
import type { TabProps } from './types'

export function BrandTab({ data, update }: TabProps) {
  const { seo, brand, copy } = data

  const setSeo = (patch: Partial<SiteContent['seo']>) => update((d) => ({ ...d, seo: { ...d.seo, ...patch } }))
  const setBrand = (patch: Partial<SiteContent['brand']>) => update((d) => ({ ...d, brand: { ...d.brand, ...patch } }))
  const setSocial = (key: keyof SiteContent['brand']['socials'], value: string) =>
    update((d) => ({ ...d, brand: { ...d.brand, socials: { ...d.brand.socials, [key]: value } } }))
  const setHeaderCta = (cta: string) => update((d) => ({ ...d, copy: { ...d.copy, header: { ...d.copy.header, cta } } }))
  const setHero = (patch: Partial<SiteContent['copy']['hero']>) =>
    update((d) => ({ ...d, copy: { ...d.copy, hero: { ...d.copy.hero, ...patch } } }))

  return (
    <>
      <Panel
        title="Search & social preview"
        description="Updates the browser tab title and social-share description when the page loads. For crawlers that do not run JavaScript, also keep frontend/index.html in sync."
      >
        <TextField
          label="SEO title"
          value={seo.title}
          onChange={(title) => setSeo({ title })}
          hint="Up to 90 characters. Shown in the browser tab and search results."
        />
        <TextAreaField
          label="SEO description"
          value={seo.description}
          onChange={(description) => setSeo({ description })}
          rows={3}
          hint="Up to 320 characters. Shown in search results and social shares."
        />
      </Panel>

      <Panel title="Brand" description="Name, role and contact details used across the hero, footer and contact section.">
        <div className="grid-2">
          <TextField
            label="Full name"
            value={brand.name}
            onChange={(name) => setBrand({ name })}
            hint="The hero shows the first word and the rest (gradient) automatically."
          />
          <TextField label="Short name" value={brand.shortName} onChange={(shortName) => setBrand({ shortName })} />
        </div>
        <TextField
          label="Sub-brand line"
          value={brand.subBrand}
          onChange={(subBrand) => setBrand({ subBrand })}
          hint="Shown under the name in the header and footer."
        />
        <TextField label="Role headline" value={brand.role} onChange={(role) => setBrand({ role })} />
        <TextAreaField label="Hero introduction" value={brand.promise} onChange={(promise) => setBrand({ promise })} rows={3} />
        <div className="grid-2">
          <TextField
            label="Status pill"
            value={brand.status}
            onChange={(status) => setBrand({ status })}
            hint="The badge at the top of the hero, e.g. “Available for 2026 Projects”."
          />
          <TextField label="Location line" value={brand.base} onChange={(base) => setBrand({ base })} />
        </div>
        <div className="grid-2">
          <TextField
            label="Contact email"
            value={brand.email}
            onChange={(email) => setBrand({ email })}
            hint="Contact form requests are addressed to this inbox."
          />
          <TextField
            label="Response time"
            value={brand.responseTime}
            onChange={(responseTime) => setBrand({ responseTime })}
          />
        </div>
        <div className="grid-2">
          <TextField label="Location" value={brand.location} onChange={(location) => setBrand({ location })} />
          <TextField
            label="Booking URL"
            value={brand.bookingUrl}
            onChange={(bookingUrl) => setBrand({ bookingUrl })}
            hint="Calendly, Cal.com or similar. Leave blank to fall back to the email address."
            mono
          />
        </div>
      </Panel>

      <Panel title="Social links" description="Leave a field blank to hide that icon in the footer.">
        <div className="grid-3">
          <TextField
            label="LinkedIn"
            value={brand.socials.linkedin}
            onChange={(value) => setSocial('linkedin', value)}
            mono
          />
          <TextField label="GitHub" value={brand.socials.github} onChange={(value) => setSocial('github', value)} mono />
          <TextField label="X (Twitter)" value={brand.socials.x} onChange={(value) => setSocial('x', value)} mono />
        </div>
      </Panel>

      <Panel title="Header & hero" description="Button labels and small captions in the top bar and hero.">
        <TextField label="Header button label" value={copy.header.cta} onChange={setHeaderCta} />
        <div className="grid-2">
          <TextField
            label="Primary hero button"
            value={copy.hero.ctaPrimary}
            onChange={(ctaPrimary) => setHero({ ctaPrimary })}
          />
          <TextField
            label="Secondary hero button"
            value={copy.hero.ctaSecondary}
            onChange={(ctaSecondary) => setHero({ ctaSecondary })}
          />
        </div>
        <div className="grid-3">
          <TextField
            label="Scroll cue"
            value={copy.hero.scrollCue}
            onChange={(scrollCue) => setHero({ scrollCue })}
            hint="Under the hero. Blank hides it."
          />
          <TextField
            label="Scene hint"
            value={copy.hero.sceneHint}
            onChange={(sceneHint) => setHero({ sceneHint })}
            hint="Caption under the 3D scene. Blank hides it."
          />
          <TextField
            label="Stack card label"
            value={copy.hero.stackLabel}
            onChange={(stackLabel) => setHero({ stackLabel })}
          />
        </div>
        <TextField
          label="Stack card status"
          value={copy.hero.stackStatus}
          onChange={(stackStatus) => setHero({ stackStatus })}
          hint="The “Live” indicator on the tech stack card. Blank hides it."
        />
      </Panel>
    </>
  )
}
