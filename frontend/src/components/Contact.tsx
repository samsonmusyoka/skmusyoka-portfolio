import { useState } from 'react'
import type { ChangeEvent, FormEvent } from 'react'
import { brand, copy, projectTypes } from '../data/content'
import { Icon } from './Icons'

type FormState = {
  name: string
  email: string
  company: string
  projectType: string
  message: string
}

type FormErrors = Partial<Record<keyof FormState, string>>

const initialForm: FormState = {
  name: '',
  email: '',
  company: '',
  projectType: '',
  message: '',
}

function validate(values: FormState): FormErrors {
  const errors: FormErrors = {}
  if (values.name.trim().length < 2) errors.name = 'Please enter your full name.'
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(values.email.trim())) {
    errors.email = 'Enter a valid email address, e.g. you@company.com.'
  }
  if (!values.projectType) errors.projectType = 'Choose the option closest to your project.'
  if (values.message.trim().length < 12) {
    errors.message = 'Tell me a little more — at least a sentence or two.'
  }
  return errors
}

export function Contact() {
  const [form, setForm] = useState<FormState>(initialForm)
  const [errors, setErrors] = useState<FormErrors>({})
  const [mailtoHref, setMailtoHref] = useState<string | null>(null)
  const text = copy.contact

  const update =
    (field: keyof FormState) =>
    (event: ChangeEvent<HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement>) => {
      const { value } = event.target
      setForm((previous) => ({ ...previous, [field]: value }))
      setErrors((previous) => (previous[field] ? { ...previous, [field]: undefined } : previous))
    }

  const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    const nextErrors = validate(form)
    setErrors(nextErrors)

    const firstInvalid = (Object.keys(nextErrors) as Array<keyof FormState>)[0]
    if (firstInvalid) {
      setMailtoHref(null)
      const field = event.currentTarget.elements.namedItem(firstInvalid)
      if (field instanceof HTMLElement) field.focus()
      return
    }

    const subject = `Free consultation request — ${form.projectType}`
    const lines = [
      'Hi Samson,',
      '',
      `Name: ${form.name.trim()}`,
      `Email: ${form.email.trim()}`,
      form.company.trim() ? `Company: ${form.company.trim()}` : null,
      `Project type: ${form.projectType}`,
      '',
      'About the project:',
      form.message.trim(),
    ].filter((line): line is string => line !== null)
    const href = `mailto:${brand.email}?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(
      lines.join('\n'),
    )}`

    // Static site: hand the composed request to the visitor's email client instead of faking a server success.
    setMailtoHref(href)
    window.location.href = href
  }

  return (
    <section id="contact" className="section" aria-labelledby="contact-title">
      <div className="container">
        <div className="section-head">
          <div className="section-head__copy">
            <span className="eyebrow">{text.eyebrow}</span>
            <h2 id="contact-title" className="section-title">
              {text.title}
            </h2>
            <p className="section-lead">{text.lead}</p>
          </div>
          <div className="section-head__aside">
            <p>{text.aside}</p>
          </div>
        </div>

        <div className="contact-grid">
          <div className="contact-form-card glass">
            <h3>{text.formTitle}</h3>
            <p className="contact-form-card__intro">{text.formIntro}</p>

            <form className="booking-form" noValidate onSubmit={handleSubmit}>
              <div className="form-row">
                <div className={`form-field${errors.name ? ' has-error' : ''}`}>
                  <label htmlFor="contact-name">{text.nameLabel}</label>
                  <input
                    id="contact-name"
                    name="name"
                    type="text"
                    autoComplete="name"
                    placeholder={text.namePlaceholder}
                    value={form.name}
                    onChange={update('name')}
                    aria-invalid={errors.name ? 'true' : undefined}
                    aria-describedby={errors.name ? 'contact-name-error' : undefined}
                    required
                  />
                  {errors.name ? (
                    <span id="contact-name-error" className="form-error">
                      {errors.name}
                    </span>
                  ) : null}
                </div>

                <div className={`form-field${errors.email ? ' has-error' : ''}`}>
                  <label htmlFor="contact-email">{text.emailLabel}</label>
                  <input
                    id="contact-email"
                    name="email"
                    type="email"
                    autoComplete="email"
                    placeholder={text.emailPlaceholder}
                    value={form.email}
                    onChange={update('email')}
                    aria-invalid={errors.email ? 'true' : undefined}
                    aria-describedby={errors.email ? 'contact-email-error' : undefined}
                    required
                  />
                  {errors.email ? (
                    <span id="contact-email-error" className="form-error">
                      {errors.email}
                    </span>
                  ) : null}
                </div>
              </div>

              <div className="form-row">
                <div className="form-field">
                  <label htmlFor="contact-company">
                    {text.companyLabel} <span aria-hidden="true">{text.companyOptional}</span>
                  </label>
                  <input
                    id="contact-company"
                    name="company"
                    type="text"
                    autoComplete="organization"
                    placeholder={text.companyPlaceholder}
                    value={form.company}
                    onChange={update('company')}
                  />
                </div>

                <div className={`form-field${errors.projectType ? ' has-error' : ''}`}>
                  <label htmlFor="contact-project-type">{text.projectTypeLabel}</label>
                  <select
                    id="contact-project-type"
                    name="projectType"
                    value={form.projectType}
                    onChange={update('projectType')}
                    aria-invalid={errors.projectType ? 'true' : undefined}
                    aria-describedby={errors.projectType ? 'contact-project-type-error' : undefined}
                    required
                  >
                    <option value="" disabled>
                      {text.projectTypePlaceholder}
                    </option>
                    {projectTypes.map((type) => (
                      <option key={type} value={type}>
                        {type}
                      </option>
                    ))}
                  </select>
                  {errors.projectType ? (
                    <span id="contact-project-type-error" className="form-error">
                      {errors.projectType}
                    </span>
                  ) : null}
                </div>
              </div>

              <div className={`form-field${errors.message ? ' has-error' : ''}`}>
                <label htmlFor="contact-message">{text.messageLabel}</label>
                <textarea
                  id="contact-message"
                  name="message"
                  rows={5}
                  placeholder={text.messagePlaceholder}
                  value={form.message}
                  onChange={update('message')}
                  aria-invalid={errors.message ? 'true' : undefined}
                  aria-describedby={errors.message ? 'contact-message-error' : undefined}
                  required
                />
                {errors.message ? (
                  <span id="contact-message-error" className="form-error">
                    {errors.message}
                  </span>
                ) : null}
              </div>

              <div className="form-foot">
                <button type="submit" className="btn btn-primary btn-lg">
                  {text.submitLabel}
                  <Icon name="arrowRight" />
                </button>
                <p className="form-note">{text.formNote}</p>
              </div>

              {mailtoHref ? (
                <p className="form-status" role="status">
                  Your email app should now be open with the request ready to send. If nothing happened,{' '}
                  <a href={mailtoHref}>open the message directly</a> or email{' '}
                  <a href={`mailto:${brand.email}`}>{brand.email}</a>.
                </p>
              ) : null}
            </form>
          </div>

          <aside className="contact-panel glass" aria-label="Other ways to reach Samson">
            <h3>{text.panelTitle}</h3>
            <p className="contact-panel__intro">{text.panelIntro}</p>

            <div className="contact-list">
              <a className="contact-item" href={brand.calendarUrl}>
                <span className="contact-item__icon" aria-hidden="true">
                  <Icon name="calendar" />
                </span>
                <span className="contact-item__copy">
                  <span className="contact-item__label">{text.consultationLabel}</span>
                  <span className="contact-item__value">{text.consultationValue}</span>
                  <span className="contact-item__hint">{brand.responseTime}</span>
                </span>
              </a>

              <a className="contact-item" href={`mailto:${brand.email}`}>
                <span className="contact-item__icon" aria-hidden="true">
                  <Icon name="mail" />
                </span>
                <span className="contact-item__copy">
                  <span className="contact-item__label">{text.emailItemLabel}</span>
                  <span className="contact-item__value">{brand.email}</span>
                  <span className="contact-item__hint">{text.emailItemHint}</span>
                </span>
              </a>

              <div className="contact-item">
                <span className="contact-item__icon" aria-hidden="true">
                  <Icon name="pin" />
                </span>
                <span className="contact-item__copy">
                  <span className="contact-item__label">{text.locationItemLabel}</span>
                  <span className="contact-item__value">{brand.location}</span>
                  <span className="contact-item__hint">{text.locationItemHint}</span>
                </span>
              </div>
            </div>

            <p className="contact-panel__foot">
              <span className="status-dot" aria-hidden="true" />
              {text.panelFoot}
            </p>
          </aside>
        </div>
      </div>
    </section>
  )
}
