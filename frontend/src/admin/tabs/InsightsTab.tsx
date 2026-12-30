import type { Insight, SiteContent } from '../../data/content'
import { ItemList, Panel, StringListField, TextAreaField, TextField } from '../fields'
import { makeId, slugifyId } from '../ids'
import type { TabProps } from './types'

export function InsightsTab({ data, update }: TabProps) {
  const { copy, insights } = data

  const setText = (patch: Partial<SiteContent['copy']['insights']>) =>
    update((d) => ({ ...d, copy: { ...d.copy, insights: { ...d.copy.insights, ...patch } } }))
  const setInsights = (items: Insight[]) => update((d) => ({ ...d, insights: items }))

  return (
    <>
      <Panel title="Section heading" description="The heading block above the insight cards.">
        <TextField label="Eyebrow" value={copy.insights.eyebrow} onChange={(eyebrow) => setText({ eyebrow })} />
        <TextField label="Heading" value={copy.insights.title} onChange={(title) => setText({ title })} />
        <TextAreaField label="Lead paragraph" value={copy.insights.lead} onChange={(lead) => setText({ lead })} rows={3} />
        <TextAreaField label="Side note" value={copy.insights.aside} onChange={(aside) => setText({ aside })} rows={2} />
      </Panel>

      <Panel title="Card & dialog labels" description="Buttons and closing call-to-action inside an article dialog.">
        <div className="grid-2">
          <TextField label="Card link label" value={copy.insights.cardLink} onChange={(cardLink) => setText({ cardLink })} />
          <TextField
            label="Dialog button"
            value={copy.insights.practiceCta}
            onChange={(practiceCta) => setText({ practiceCta })}
          />
        </div>
        <TextField
          label="Dialog section heading"
          value={copy.insights.practiceHeading}
          onChange={(practiceHeading) => setText({ practiceHeading })}
        />
        <TextAreaField
          label="Dialog section paragraph"
          value={copy.insights.practiceBody}
          onChange={(practiceBody) => setText({ practiceBody })}
          rows={3}
        />
      </Panel>

      <Panel title="Articles" description="Each card opens the full article in a dialog. Add, edit, reorder or remove articles.">
        <ItemList
          items={insights}
          onChange={setInsights}
          create={() => ({
            id: makeId('insight', insights.map((item) => item.id)),
            title: 'New article',
            category: '',
            date: '',
            dateTime: '',
            readTime: '',
            excerpt: '',
            body: [],
          })}
          title={(item, index) => `${index + 1}. ${item.title || 'Untitled article'}`}
          addLabel="Add article"
          minItems={1}
          maxItems={6}
          render={(item, patch) => (
            <>
              <TextField label="Title" value={item.title} onChange={(title) => patch({ title })} />
              <div className="grid-2">
                <TextField
                  label="Category"
                  value={item.category}
                  onChange={(category) => patch({ category })}
                  hint="Shown in the tag on the card, e.g. Cloud."
                />
                <TextField
                  label="Read time"
                  value={item.readTime}
                  onChange={(readTime) => patch({ readTime })}
                  hint="e.g. “8 min read”."
                />
              </div>
              <div className="grid-2">
                <TextField
                  label="Display date"
                  value={item.date}
                  onChange={(date) => patch({ date })}
                  hint="Human-readable, e.g. “Nov 18, 2026”."
                />
                <TextField
                  label="Machine date"
                  value={item.dateTime}
                  onChange={(dateTime) => patch({ dateTime })}
                  hint="YYYY-MM-DD, e.g. 2026-11-18."
                  mono
                />
              </div>
              <TextAreaField label="Excerpt" value={item.excerpt} onChange={(excerpt) => patch({ excerpt })} rows={3} />
              <StringListField
                label="Article paragraphs"
                items={item.body}
                onChange={(body) => patch({ body })}
                addLabel="Add paragraph"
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
