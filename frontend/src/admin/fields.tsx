import { useId } from 'react'
import type { ReactNode } from 'react'
import { ICON_NAMES } from '../data/icons'

export function Panel({
  title,
  description,
  children,
}: {
  title: string
  description?: string
  children: ReactNode
}) {
  return (
    <section className="panel">
      <header className="panel__head">
        <h2>{title}</h2>
        {description ? <p>{description}</p> : null}
      </header>
      <div className="panel__body">{children}</div>
    </section>
  )
}

type TextProps = {
  label: string
  value: string
  onChange: (value: string) => void
  hint?: string
  placeholder?: string
  mono?: boolean
}

export function TextField({ label, value, onChange, hint, placeholder, mono }: TextProps) {
  const id = useId()
  return (
    <div className="field">
      <label htmlFor={id}>{label}</label>
      <input
        id={id}
        className={mono ? 'is-mono' : undefined}
        type="text"
        value={value}
        placeholder={placeholder}
        spellCheck={false}
        onChange={(event) => onChange(event.target.value)}
      />
      {hint ? <p className="field__hint">{hint}</p> : null}
    </div>
  )
}

export function TextAreaField({ label, value, onChange, hint, rows = 3, mono }: TextProps & { rows?: number }) {
  const id = useId()
  return (
    <div className="field">
      <label htmlFor={id}>{label}</label>
      <textarea
        id={id}
        className={mono ? 'is-mono' : undefined}
        rows={rows}
        value={value}
        spellCheck={true}
        onChange={(event) => onChange(event.target.value)}
      />
      {hint ? <p className="field__hint">{hint}</p> : null}
    </div>
  )
}

export function IconField({
  label,
  value,
  onChange,
  hint,
}: {
  label: string
  value: string
  onChange: (value: string) => void
  hint?: string
}) {
  const id = useId()
  const known = (ICON_NAMES as readonly string[]).includes(value)
  return (
    <div className="field">
      <label htmlFor={id}>{label}</label>
      <select id={id} value={value} onChange={(event) => onChange(event.target.value)}>
        {known ? null : (
          <option value={value} disabled>
            {value ? `${value} (unknown — pick a valid icon)` : 'Choose an icon…'}
          </option>
        )}
        {ICON_NAMES.map((name) => (
          <option key={name} value={name}>
            {name}
          </option>
        ))}
      </select>
      {hint ? <p className="field__hint">{hint}</p> : null}
    </div>
  )
}

export function SelectField({
  label,
  value,
  options,
  onChange,
  hint,
}: {
  label: string
  value: string
  options: readonly string[]
  onChange: (value: string) => void
  hint?: string
}) {
  const id = useId()
  const values: string[] = options.includes(value) ? [...options] : [value, ...options].filter(Boolean)
  return (
    <div className="field">
      <label htmlFor={id}>{label}</label>
      <select id={id} value={value} onChange={(event) => onChange(event.target.value)}>
        {values.map((option) => (
          <option key={option} value={option}>
            {option}
          </option>
        ))}
      </select>
      {hint ? <p className="field__hint">{hint}</p> : null}
    </div>
  )
}

export function NumberField({
  label,
  value,
  onChange,
  hint,
  min = 0,
  step = 1,
}: {
  label: string
  value: number
  onChange: (value: number) => void
  hint?: string
  min?: number
  step?: number
}) {
  const id = useId()
  return (
    <div className="field">
      <label htmlFor={id}>{label}</label>
      <input
        id={id}
        type="number"
        inputMode="decimal"
        min={min}
        step={step}
        value={Number.isFinite(value) ? String(value) : ''}
        onChange={(event) => {
          const next = event.target.valueAsNumber
          onChange(Number.isNaN(next) ? 0 : next)
        }}
      />
      {hint ? <p className="field__hint">{hint}</p> : null}
    </div>
  )
}

type StringListProps = {
  label: string
  items: string[]
  onChange: (items: string[]) => void
  addLabel?: string
  hint?: string
  multiline?: boolean
  placeholder?: string
}

export function StringListField({
  label,
  items,
  onChange,
  addLabel = 'Add entry',
  hint,
  multiline = false,
  placeholder,
}: StringListProps) {
  const setAt = (index: number, value: string) => onChange(items.map((item, i) => (i === index ? value : item)))
  const remove = (index: number) => onChange(items.filter((_, i) => i !== index))
  const move = (index: number, direction: -1 | 1) => {
    const target = index + direction
    if (target < 0 || target >= items.length) return
    const next = [...items]
    ;[next[index], next[target]] = [next[target], next[index]]
    onChange(next)
  }

  return (
    <div className="field">
      <span className="field__legend">{label}</span>
      {hint ? <p className="field__hint">{hint}</p> : null}
      <div className="strlist">
        {items.map((item, index) => (
          <div className="strlist__row" key={index}>
            {multiline ? (
              <textarea
                rows={3}
                aria-label={`${label} ${index + 1}`}
                value={item}
                placeholder={placeholder}
                onChange={(event) => setAt(index, event.target.value)}
              />
            ) : (
              <input
                type="text"
                aria-label={`${label} ${index + 1}`}
                value={item}
                placeholder={placeholder}
                onChange={(event) => setAt(index, event.target.value)}
              />
            )}
            <div className="row-tools">
              <button type="button" className="tool-btn" onClick={() => move(index, -1)} disabled={index === 0}>
                Up
              </button>
              <button
                type="button"
                className="tool-btn"
                onClick={() => move(index, 1)}
                disabled={index === items.length - 1}
              >
                Down
              </button>
              <button type="button" className="tool-btn tool-btn--danger" onClick={() => remove(index)}>
                Remove
              </button>
            </div>
          </div>
        ))}
      </div>
      <button type="button" className="btn btn-ghost btn-sm" onClick={() => onChange([...items, ''])}>
        {addLabel}
      </button>
    </div>
  )
}

type ItemListProps<T> = {
  items: T[]
  onChange: (items: T[]) => void
  create: () => T
  title: (item: T, index: number) => string
  addLabel: string
  render: (item: T, patch: (partial: Partial<T>) => void) => ReactNode
  minItems?: number
  maxItems?: number
  hint?: string
}

export function ItemList<T>({
  items,
  onChange,
  create,
  title,
  addLabel,
  render,
  minItems = 0,
  maxItems,
  hint,
}: ItemListProps<T>) {
  const patchAt = (index: number, partial: Partial<T>) =>
    onChange(items.map((item, i) => (i === index ? { ...item, ...partial } : item)))
  const remove = (index: number) => onChange(items.filter((_, i) => i !== index))
  const move = (index: number, direction: -1 | 1) => {
    const target = index + direction
    if (target < 0 || target >= items.length) return
    const next = [...items]
    ;[next[index], next[target]] = [next[target], next[index]]
    onChange(next)
  }
  const canAdd = maxItems === undefined || items.length < maxItems

  return (
    <div className="itemlist">
      {hint ? <p className="field__hint">{hint}</p> : null}
      {items.map((item, index) => (
        <article className="item-card" key={index}>
          <header className="item-card__head">
            <h3>{title(item, index)}</h3>
            <div className="row-tools">
              <button type="button" className="tool-btn" onClick={() => move(index, -1)} disabled={index === 0}>
                Up
              </button>
              <button
                type="button"
                className="tool-btn"
                onClick={() => move(index, 1)}
                disabled={index === items.length - 1}
              >
                Down
              </button>
              <button
                type="button"
                className="tool-btn tool-btn--danger"
                onClick={() => remove(index)}
                disabled={items.length <= minItems}
              >
                Remove
              </button>
            </div>
          </header>
          <div className="item-card__body">{render(item, (partial) => patchAt(index, partial))}</div>
        </article>
      ))}
      <button type="button" className="btn btn-ghost btn-sm" onClick={() => onChange([...items, create()])} disabled={!canAdd}>
        {addLabel}
      </button>
    </div>
  )
}
