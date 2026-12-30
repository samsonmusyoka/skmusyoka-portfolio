import type { SiteContent } from '../../data/content'
import { SECTION_ANCHORS } from '../../data/validate'
import { ItemList, Panel, SelectField, TextAreaField, TextField } from '../fields'
import type { TabProps } from './types'

export function NavFooterTab({ data, update }: TabProps) {
  const { navItems, copy } = data

  const setNav = (items: SiteContent['navItems']) => update((d) => ({ ...d, navItems: items }))
  const setFooter = (patch: Partial<SiteContent['copy']['footer']>) =>
    update((d) => ({ ...d, copy: { ...d.copy, footer: { ...d.copy.footer, ...patch } } }))

  return (
    <>
      <Panel
        title="Navigation"
        description="Top-bar and footer links. Each link scrolls to a section of the single-page site."
      >
        <ItemList
          items={navItems}
          onChange={setNav}
          create={() => ({
            label: 'New link',
            href: SECTION_ANCHORS.find((anchor) => !navItems.some((item) => item.href === anchor)) ?? '#home',
          })}
          title={(item) => item.label || 'Untitled link'}
          addLabel="Add navigation link"
          maxItems={6}
          hint="Up to 6 links so they fit the header."
          render={(item, patch) => (
            <div className="grid-2">
              <TextField label="Label" value={item.label} onChange={(label) => patch({ label })} />
              <SelectField
                label="Section"
                value={item.href}
                options={SECTION_ANCHORS}
                onChange={(href) => patch({ href })}
                hint="The page section this link scrolls to."
              />
            </div>
          )}
        />
      </Panel>

      <Panel title="Footer copy" description="Text used in the footer across every page.">
        <TextAreaField
          label="Footer blurb"
          value={copy.footer.blurb}
          onChange={(blurb) => setFooter({ blurb })}
          rows={3}
        />
        <div className="grid-3">
          <TextField
            label="Explore heading"
            value={copy.footer.exploreHeading}
            onChange={(exploreHeading) => setFooter({ exploreHeading })}
          />
          <TextField
            label="Elsewhere heading"
            value={copy.footer.elsewhereHeading}
            onChange={(elsewhereHeading) => setFooter({ elsewhereHeading })}
          />
          <TextField
            label="Rights line"
            value={copy.footer.rights}
            onChange={(rights) => setFooter({ rights })}
            hint="Shown after “© year Name.”"
          />
        </div>
      </Panel>
    </>
  )
}
