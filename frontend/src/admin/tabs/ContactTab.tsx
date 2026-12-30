import type { SiteContent } from '../../data/content'
import { Panel, StringListField, TextAreaField, TextField } from '../fields'
import type { TabProps } from './types'

export function ContactTab({ data, update }: TabProps) {
  const { copy, projectTypes } = data

  const setText = (patch: Partial<SiteContent['copy']['contact']>) =>
    update((d) => ({ ...d, copy: { ...d.copy, contact: { ...d.copy.contact, ...patch } } }))
  const setTypes = (items: string[]) => update((d) => ({ ...d, projectTypes: items }))

  return (
    <>
      <Panel title="Section heading" description="The heading block above the booking form and contact panel.">
        <TextField label="Eyebrow" value={copy.contact.eyebrow} onChange={(eyebrow) => setText({ eyebrow })} />
        <TextField label="Heading" value={copy.contact.title} onChange={(title) => setText({ title })} />
        <TextAreaField label="Lead paragraph" value={copy.contact.lead} onChange={(lead) => setText({ lead })} rows={3} />
        <TextAreaField label="Side note" value={copy.contact.aside} onChange={(aside) => setText({ aside })} rows={2} />
      </Panel>

      <Panel title="Booking form copy" description="Labels, placeholders and notes on the form card.">
        <div className="grid-2">
          <TextField label="Form title" value={copy.contact.formTitle} onChange={(formTitle) => setText({ formTitle })} />
          <TextField label="Submit button" value={copy.contact.submitLabel} onChange={(submitLabel) => setText({ submitLabel })} />
        </div>
        <TextAreaField label="Form intro" value={copy.contact.formIntro} onChange={(formIntro) => setText({ formIntro })} rows={2} />
        <div className="grid-2">
          <TextField label="Name label" value={copy.contact.nameLabel} onChange={(nameLabel) => setText({ nameLabel })} />
          <TextField
            label="Name placeholder"
            value={copy.contact.namePlaceholder}
            onChange={(namePlaceholder) => setText({ namePlaceholder })}
          />
        </div>
        <div className="grid-2">
          <TextField label="Email label" value={copy.contact.emailLabel} onChange={(emailLabel) => setText({ emailLabel })} />
          <TextField
            label="Email placeholder"
            value={copy.contact.emailPlaceholder}
            onChange={(emailPlaceholder) => setText({ emailPlaceholder })}
          />
        </div>
        <div className="grid-3">
          <TextField
            label="Company label"
            value={copy.contact.companyLabel}
            onChange={(companyLabel) => setText({ companyLabel })}
          />
          <TextField
            label="Company optional note"
            value={copy.contact.companyOptional}
            onChange={(companyOptional) => setText({ companyOptional })}
          />
          <TextField
            label="Company placeholder"
            value={copy.contact.companyPlaceholder}
            onChange={(companyPlaceholder) => setText({ companyPlaceholder })}
          />
        </div>
        <div className="grid-2">
          <TextField
            label="Project type label"
            value={copy.contact.projectTypeLabel}
            onChange={(projectTypeLabel) => setText({ projectTypeLabel })}
          />
          <TextField
            label="Project type placeholder"
            value={copy.contact.projectTypePlaceholder}
            onChange={(projectTypePlaceholder) => setText({ projectTypePlaceholder })}
            hint="The disabled first option in the dropdown."
          />
        </div>
        <TextField
          label="Message label"
          value={copy.contact.messageLabel}
          onChange={(messageLabel) => setText({ messageLabel })}
        />
        <TextAreaField
          label="Message placeholder"
          value={copy.contact.messagePlaceholder}
          onChange={(messagePlaceholder) => setText({ messagePlaceholder })}
          rows={2}
        />
        <TextAreaField label="Form note" value={copy.contact.formNote} onChange={(formNote) => setText({ formNote })} rows={2} />
      </Panel>

      <Panel title="Contact panel copy" description="The glass panel beside the form.">
        <div className="grid-2">
          <TextField label="Panel title" value={copy.contact.panelTitle} onChange={(panelTitle) => setText({ panelTitle })} />
          <TextField label="Panel footer" value={copy.contact.panelFoot} onChange={(panelFoot) => setText({ panelFoot })} />
        </div>
        <TextAreaField label="Panel intro" value={copy.contact.panelIntro} onChange={(panelIntro) => setText({ panelIntro })} rows={2} />
        <div className="grid-2">
          <TextField
            label="Consultation label"
            value={copy.contact.consultationLabel}
            onChange={(consultationLabel) => setText({ consultationLabel })}
          />
          <TextField
            label="Consultation value"
            value={copy.contact.consultationValue}
            onChange={(consultationValue) => setText({ consultationValue })}
          />
        </div>
        <div className="grid-2">
          <TextField
            label="Email item label"
            value={copy.contact.emailItemLabel}
            onChange={(emailItemLabel) => setText({ emailItemLabel })}
          />
          <TextField
            label="Email item hint"
            value={copy.contact.emailItemHint}
            onChange={(emailItemHint) => setText({ emailItemHint })}
          />
        </div>
        <div className="grid-2">
          <TextField
            label="Location item label"
            value={copy.contact.locationItemLabel}
            onChange={(locationItemLabel) => setText({ locationItemLabel })}
          />
          <TextField
            label="Location item hint"
            value={copy.contact.locationItemHint}
            onChange={(locationItemHint) => setText({ locationItemHint })}
          />
        </div>
      </Panel>

      <Panel title="Project types" description="Options in the “Project type” dropdown of the booking form.">
        <StringListField
          label="Options"
          items={projectTypes}
          onChange={setTypes}
          addLabel="Add project type"
          placeholder="e.g. n8n workflow automation"
        />
      </Panel>
    </>
  )
}
