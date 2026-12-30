import type { Service, SiteContent } from '../../data/content'
import {
  IconField,
  ItemList,
  Panel,
  StringListField,
  TextAreaField,
  TextField,
} from '../fields'
import { makeId, slugifyId } from '../ids'
import type { TabProps } from './types'

export function ServicesTab({ data, update }: TabProps) {
  const { copy, services } = data

  const setText = (patch: Partial<SiteContent['copy']['services']>) =>
    update((d) => ({ ...d, copy: { ...d.copy, services: { ...d.copy.services, ...patch } } }))
  const setServices = (items: Service[]) => update((d) => ({ ...d, services: items }))

  return (
    <>
      <Panel title="Section heading" description="The heading block above the service cards.">
        <TextField label="Eyebrow" value={copy.services.eyebrow} onChange={(eyebrow) => setText({ eyebrow })} />
        <TextField label="Heading" value={copy.services.title} onChange={(title) => setText({ title })} />
        <TextAreaField label="Lead paragraph" value={copy.services.lead} onChange={(lead) => setText({ lead })} rows={3} />
        <TextAreaField label="Side note" value={copy.services.aside} onChange={(aside) => setText({ aside })} rows={2} />
      </Panel>

      <Panel title="Service cards" description="Add, edit, reorder or remove cards. Icons come from the built-in icon set.">
        <ItemList
          items={services}
          onChange={setServices}
          create={() => ({
            id: makeId('service', services.map((item) => item.id)),
            title: 'New service',
            icon: 'spark',
            description: '',
            outcomes: [],
          })}
          title={(item, index) => `${index + 1}. ${item.title || 'Untitled service'}`}
          addLabel="Add service card"
          minItems={1}
          maxItems={6}
          render={(item, patch) => (
            <>
              <div className="grid-2">
                <TextField label="Title" value={item.title} onChange={(title) => patch({ title })} />
                <IconField label="Icon" value={item.icon} onChange={(icon) => patch({ icon })} />
              </div>
              <TextAreaField
                label="Description"
                value={item.description}
                onChange={(description) => patch({ description })}
                rows={3}
              />
              <StringListField
                label="Outcomes"
                items={item.outcomes}
                onChange={(outcomes) => patch({ outcomes })}
                addLabel="Add outcome"
                placeholder="e.g. Phased AWS migration with rollback plans"
              />
              <TextField
                label="Anchor id"
                value={item.id}
                onChange={(id) => patch({ id: slugifyId(id) })}
                hint="Lowercase words joined by hyphens. Used internally — not shown on the page."
                mono
              />
            </>
          )}
        />
      </Panel>
    </>
  )
}
