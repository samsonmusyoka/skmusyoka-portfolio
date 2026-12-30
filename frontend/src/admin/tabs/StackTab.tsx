import type { SiteContent, TechItem } from '../../data/content'
import { IconField, ItemList, Panel, StringListField, TextField } from '../fields'
import type { TabProps } from './types'

export function StackTab({ data, update }: TabProps) {
  const { copy, techPills, techStack } = data

  const setMarquee = (patch: Partial<SiteContent['copy']['marquee']>) =>
    update((d) => ({ ...d, copy: { ...d.copy, marquee: { ...d.copy.marquee, ...patch } } }))
  const setPills = (items: string[]) => update((d) => ({ ...d, techPills: items }))
  const setStack = (items: TechItem[]) => update((d) => ({ ...d, techStack: items }))

  return (
    <>
      <Panel
        title="Hero orbit pills"
        description="The six labels that orbit the particle cloud in the 3D hero and sit in the tech-stack card."
      >
        <StringListField
          label="Pills"
          items={techPills}
          onChange={setPills}
          addLabel="Add pill"
          hint="Exactly 6 short labels (18 characters max each) — the 3D scene orbits six nodes."
          placeholder="e.g. AWS"
        />
      </Panel>

      <Panel title="Marquee heading" description="Heading above the scrolling tech stack strip.">
        <div className="grid-2">
          <TextField label="Heading" value={copy.marquee.title} onChange={(title) => setMarquee({ title })} />
          <TextField
            label="Hint"
            value={copy.marquee.hint}
            onChange={(hint) => setMarquee({ hint })}
            hint="Small hint on the right, e.g. “Hover to pause”. Blank hides it."
          />
        </div>
      </Panel>

      <Panel title="Tech marquee items" description="Tools shown in the scrolling strip. Each item has a name and an icon.">
        <ItemList
          items={techStack}
          onChange={setStack}
          create={() => ({ name: '', icon: 'spark' })}
          title={(item, index) => `${index + 1}. ${item.name || 'Untitled item'}`}
          addLabel="Add tech item"
          minItems={1}
          maxItems={24}
          render={(item, patch) => (
            <div className="grid-2">
              <TextField label="Name" value={item.name} onChange={(name) => patch({ name })} placeholder="e.g. Terraform" />
              <IconField label="Icon" value={item.icon} onChange={(icon) => patch({ icon })} />
            </div>
          )}
        />
      </Panel>
    </>
  )
}
