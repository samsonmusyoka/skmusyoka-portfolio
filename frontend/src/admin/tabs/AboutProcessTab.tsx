import type { ProcessStep, SiteContent } from '../../data/content'
import { ItemList, Panel, StringListField, TextAreaField, TextField } from '../fields'
import type { TabProps } from './types'

export function AboutProcessTab({ data, update }: TabProps) {
  const { copy, processSteps } = data

  const setAbout = (patch: Partial<SiteContent['copy']['about']>) =>
    update((d) => ({ ...d, copy: { ...d.copy, about: { ...d.copy.about, ...patch } } }))
  const setProcess = (patch: Partial<SiteContent['copy']['process']>) =>
    update((d) => ({ ...d, copy: { ...d.copy, process: { ...d.copy.process, ...patch } } }))
  const setSteps = (items: ProcessStep[]) => update((d) => ({ ...d, processSteps: items }))

  return (
    <>
      <Panel title="About band" description="The introduction block at the top of the About section.">
        <TextField label="Eyebrow" value={copy.about.eyebrow} onChange={(eyebrow) => setAbout({ eyebrow })} />
        <TextField label="Heading" value={copy.about.title} onChange={(title) => setAbout({ title })} />
        <TextAreaField label="Lead paragraph" value={copy.about.lead} onChange={(lead) => setAbout({ lead })} rows={4} />
        <TextField
          label="Side note lead-in"
          value={copy.about.noteStrong}
          onChange={(noteStrong) => setAbout({ noteStrong })}
          hint="Shown in bold at the start of the first side-note paragraph."
        />
        <StringListField
          label="Side note paragraphs"
          items={copy.about.noteParagraphs}
          onChange={(noteParagraphs) => setAbout({ noteParagraphs })}
          addLabel="Add paragraph"
          multiline
          hint="The first paragraph continues after the bold lead-in."
        />
      </Panel>

      <Panel title="Process heading" description="Heading block above the four-step timeline.">
        <div className="grid-2">
          <TextField label="Eyebrow" value={copy.process.eyebrow} onChange={(eyebrow) => setProcess({ eyebrow })} />
          <TextField
            label="Step label prefix"
            value={copy.process.stepPrefix}
            onChange={(stepPrefix) => setProcess({ stepPrefix })}
            hint="Shown before each step number, e.g. “Step 01”."
          />
        </div>
        <TextField label="Heading" value={copy.process.title} onChange={(title) => setProcess({ title })} />
        <TextAreaField label="Lead paragraph" value={copy.process.lead} onChange={(lead) => setProcess({ lead })} rows={3} />
        <TextAreaField label="Side note" value={copy.process.aside} onChange={(aside) => setProcess({ aside })} rows={2} />
      </Panel>

      <Panel title="Process steps" description="The steps shown on the timeline, in order. The progress rail adapts to the number of steps.">
        <ItemList
          items={processSteps}
          onChange={setSteps}
          create={() => ({
            number: String(processSteps.length + 1).padStart(2, '0'),
            title: 'New step',
            description: '',
          })}
          title={(item, index) => `${index + 1}. ${item.number} · ${item.title || 'Untitled step'}`}
          addLabel="Add process step"
          minItems={1}
          maxItems={6}
          render={(item, patch) => (
            <>
              <div className="grid-2">
                <TextField
                  label="Step number"
                  value={item.number}
                  onChange={(number) => patch({ number })}
                  hint="Short label such as 01, 02, 03."
                />
                <TextField label="Title" value={item.title} onChange={(title) => patch({ title })} />
              </div>
              <TextAreaField
                label="Description"
                value={item.description}
                onChange={(description) => patch({ description })}
                rows={3}
              />
            </>
          )}
        />
      </Panel>
    </>
  )
}
