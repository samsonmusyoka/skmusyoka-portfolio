import type { CaseStudy, SiteContent } from '../../data/content'
import {
  ItemList,
  NumberField,
  Panel,
  StringListField,
  TextAreaField,
  TextField,
} from '../fields'
import { makeId, slugifyId } from '../ids'
import type { TabProps } from './types'

export function CaseStudiesTab({ data, update }: TabProps) {
  const { copy, caseStudies } = data

  const setText = (patch: Partial<SiteContent['copy']['caseStudies']>) =>
    update((d) => ({ ...d, copy: { ...d.copy, caseStudies: { ...d.copy.caseStudies, ...patch } } }))
  const setCases = (items: CaseStudy[]) => update((d) => ({ ...d, caseStudies: items }))

  return (
    <>
      <Panel title="Section heading" description="The heading block above the case study cards.">
        <TextField label="Eyebrow" value={copy.caseStudies.eyebrow} onChange={(eyebrow) => setText({ eyebrow })} />
        <TextField label="Heading" value={copy.caseStudies.title} onChange={(title) => setText({ title })} />
        <TextAreaField label="Lead paragraph" value={copy.caseStudies.lead} onChange={(lead) => setText({ lead })} rows={3} />
        <TextAreaField label="Side note" value={copy.caseStudies.aside} onChange={(aside) => setText({ aside })} rows={2} />
      </Panel>

      <Panel title="Card & dialog labels" description="Buttons and sub-headings inside the case study cards and the “Read the build” dialog.">
        <div className="grid-3">
          <TextField label="Card link label" value={copy.caseStudies.cardLink} onChange={(cardLink) => setText({ cardLink })} />
          <TextField label="Dialog tag" value={copy.caseStudies.dialogTag} onChange={(dialogTag) => setText({ dialogTag })} />
          <TextField label="Dialog button" value={copy.caseStudies.dialogCta} onChange={(dialogCta) => setText({ dialogCta })} />
        </div>
        <div className="grid-2">
          <TextField
            label="Problem heading"
            value={copy.caseStudies.problemHeading}
            onChange={(problemHeading) => setText({ problemHeading })}
          />
          <TextField
            label="Architecture heading"
            value={copy.caseStudies.architectureHeading}
            onChange={(architectureHeading) => setText({ architectureHeading })}
          />
        </div>
        <div className="grid-2">
          <TextField
            label="Result heading"
            value={copy.caseStudies.resultHeading}
            onChange={(resultHeading) => setText({ resultHeading })}
          />
          <TextField
            label="Stack heading"
            value={copy.caseStudies.stackHeading}
            onChange={(stackHeading) => setText({ stackHeading })}
          />
        </div>
      </Panel>

      <Panel
        title="Case studies"
        description="Each card shows a headline metric; opening the card reveals the problem, architecture and measurable result."
      >
        <ItemList
          items={caseStudies}
          onChange={setCases}
          create={() => ({
            id: makeId('case-study', caseStudies.map((item) => item.id)),
            metricValue: 0,
            metricSuffix: '',
            metricLabel: '',
            headline: 'New case study',
            client: '',
            summary: '',
            stack: [],
            problem: '',
            architecture: [],
            result: [],
          })}
          title={(item, index) => `${index + 1}. ${item.headline || 'Untitled case study'}`}
          addLabel="Add case study"
          minItems={1}
          maxItems={6}
          render={(item, patch) => (
            <>
              <div className="grid-2">
                <TextField label="Headline" value={item.headline} onChange={(headline) => patch({ headline })} />
                <TextField
                  label="Client line"
                  value={item.client}
                  onChange={(client) => patch({ client })}
                  hint="e.g. “Fintech startup · Nairobi”."
                />
              </div>
              <div className="grid-3">
                <NumberField
                  label="Metric number"
                  value={item.metricValue}
                  onChange={(metricValue) => patch({ metricValue })}
                  hint="The number that counts up on the card."
                />
                <TextField
                  label="Metric suffix"
                  value={item.metricSuffix}
                  onChange={(metricSuffix) => patch({ metricSuffix })}
                  hint="e.g. “ hrs/week” (keep the leading space) or “%”. May be blank."
                />
                <TextField
                  label="Metric label"
                  value={item.metricLabel}
                  onChange={(metricLabel) => patch({ metricLabel })}
                  hint="e.g. “saved on invoice handling”."
                />
              </div>
              <TextAreaField label="Summary" value={item.summary} onChange={(summary) => patch({ summary })} rows={2} />
              <StringListField
                label="Stack tags"
                items={item.stack}
                onChange={(stack) => patch({ stack })}
                addLabel="Add stack tag"
                placeholder="e.g. n8n"
              />
              <TextAreaField
                label="The problem"
                value={item.problem}
                onChange={(problem) => patch({ problem })}
                rows={3}
              />
              <StringListField
                label="Architecture & solution"
                items={item.architecture}
                onChange={(architecture) => patch({ architecture })}
                addLabel="Add architecture point"
                multiline
              />
              <StringListField
                label="Measurable result"
                items={item.result}
                onChange={(result) => patch({ result })}
                addLabel="Add result point"
                multiline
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
