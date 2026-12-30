import { useState } from 'react'
import {
  ANNOUNCEMENT_DISPLAYS,
  ANNOUNCEMENT_DISPLAY_HINT,
  ANNOUNCEMENT_DISPLAY_LABEL,
  ANNOUNCEMENT_TONES,
  ANNOUNCEMENT_TONE_LABEL,
  ANNOUNCEMENT_TYPES,
  ANNOUNCEMENT_TYPE_LABEL,
} from '../../lib/announcements'
import type { AnnouncementDisplay, AnnouncementTone, AnnouncementType } from '../../lib/announcements'
import { ApiError, createAnnouncement, deleteAnnouncement, describeError, updateAnnouncement } from '../api'
import type { Announcement, AnnouncementInput } from '../api'
import { Panel } from '../fields'
import type { TabNotice } from './InquiriesTab'

type AnnouncementsTabProps = {
  csrf: string
  announcements: Announcement[] | null
  error: string | null
  onRefresh: () => Promise<void>
  notify: (notice: TabNotice) => void
}

type Draft = {
  id: number | null
  title: string
  message: string
  type: AnnouncementType
  tone: AnnouncementTone
  display: AnnouncementDisplay
  startsAt: string
  endsAt: string
  isPublished: boolean
}

const STATUS_LABEL: Record<Announcement['status'], string> = {
  live: 'Live',
  scheduled: 'Scheduled',
  expired: 'Expired',
  draft: 'Draft',
}

const STATUS_NOTE: Record<Announcement['status'], string> = {
  live: 'It is live on the public site now.',
  scheduled: 'It will appear on the public site automatically at its start date.',
  expired: 'Its end date has already passed, so it is hidden from the public site.',
  draft: 'Saved as a draft — publish it when you are ready.',
}

const pad = (value: number) => String(value).padStart(2, '0')

function toLocalInput(iso: string | null): string {
  if (!iso) return ''
  const date = new Date(iso)
  if (Number.isNaN(date.getTime())) return ''
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`
}

function toIso(local: string): string | null {
  if (!local) return null
  const date = new Date(local)
  return Number.isNaN(date.getTime()) ? null : date.toISOString()
}

function formatWhen(iso: string | null): string {
  if (!iso) return '—'
  const date = new Date(iso)
  if (Number.isNaN(date.getTime())) return iso
  return date.toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' })
}

function newDraft(): Draft {
  const now = new Date()
  return {
    id: null,
    title: '',
    message: '',
    type: 'update',
    tone: 'info',
    display: 'banner',
    startsAt: toLocalInput(now.toISOString()),
    endsAt: '',
    isPublished: true,
  }
}

function draftFrom(announcement: Announcement): Draft {
  return {
    id: announcement.id,
    title: announcement.title,
    message: announcement.message,
    type: announcement.type,
    tone: announcement.tone,
    display: announcement.display,
    startsAt: toLocalInput(announcement.startsAt),
    endsAt: toLocalInput(announcement.endsAt),
    isPublished: announcement.isPublished,
  }
}

function draftToInput(draft: Draft): AnnouncementInput {
  return {
    title: draft.title.trim(),
    message: draft.message.trim(),
    type: draft.type,
    tone: draft.tone,
    display: draft.display,
    startsAt: toIso(draft.startsAt) ?? '',
    endsAt: toIso(draft.endsAt),
    isPublished: draft.isPublished,
  }
}

export function AnnouncementsTab({ csrf, announcements, error, onRefresh, notify }: AnnouncementsTabProps) {
  const [editing, setEditing] = useState<Draft | null>(null)
  const [fields, setFields] = useState<Record<string, string>>({})
  const [formError, setFormError] = useState<string | null>(null)
  const [saving, setSaving] = useState(false)
  const [busyId, setBusyId] = useState<number | null>(null)
  const [confirmId, setConfirmId] = useState<number | null>(null)

  const patch = (partial: Partial<Draft>) => {
    setEditing((current) => (current ? { ...current, ...partial } : current))
    setFields((current) => {
      const next = { ...current }
      for (const key of Object.keys(partial)) delete next[key]
      return next
    })
  }

  const beginEdit = (announcement: Announcement) => {
    setEditing(draftFrom(announcement))
    setFields({})
    setFormError(null)
  }

  const cancelEdit = () => {
    setEditing(null)
    setFields({})
    setFormError(null)
  }

  const save = async () => {
    if (!editing || saving) return
    setSaving(true)
    setFields({})
    setFormError(null)
    try {
      const input = draftToInput(editing)
      const result =
        editing.id === null
          ? await createAnnouncement(input, csrf)
          : await updateAnnouncement(editing.id, input, csrf)
      setEditing(null)
      await onRefresh()
      notify({
        kind: 'success',
        title: editing.id === null ? 'Announcement created' : 'Announcement saved',
        detail: `“${result.announcement.title}” — ${STATUS_NOTE[result.announcement.status]}`,
      })
    } catch (err) {
      if (err instanceof ApiError && err.fields && Object.keys(err.fields).length > 0) {
        setFields(err.fields)
        setFormError('Fix the highlighted fields.')
      } else {
        setFormError(describeError(err))
      }
    } finally {
      setSaving(false)
    }
  }

  const togglePublish = async (announcement: Announcement) => {
    if (busyId !== null) return
    setBusyId(announcement.id)
    try {
      const input: AnnouncementInput = {
        title: announcement.title,
        message: announcement.message,
        type: announcement.type,
        tone: announcement.tone,
        display: announcement.display,
        startsAt: announcement.startsAt,
        endsAt: announcement.endsAt,
        isPublished: !announcement.isPublished,
      }
      const result = await updateAnnouncement(announcement.id, input, csrf)
      await onRefresh()
      notify({
        kind: 'success',
        title: result.announcement.isPublished ? 'Announcement published' : 'Announcement unpublished',
        detail: result.announcement.isPublished
          ? STATUS_NOTE[result.announcement.status]
          : 'It is now hidden from the public site.',
      })
    } catch (err) {
      notify({ kind: 'error', title: 'Update failed', detail: describeError(err) })
    } finally {
      setBusyId(null)
    }
  }

  const remove = async (announcement: Announcement) => {
    if (busyId !== null) return
    if (confirmId !== announcement.id) {
      setConfirmId(announcement.id)
      return
    }
    setBusyId(announcement.id)
    try {
      await deleteAnnouncement(announcement.id, csrf)
      setConfirmId(null)
      if (editing?.id === announcement.id) cancelEdit()
      await onRefresh()
      notify({ kind: 'success', title: 'Announcement deleted', detail: `“${announcement.title}” was removed.` })
    } catch (err) {
      notify({ kind: 'error', title: 'Delete failed', detail: describeError(err) })
    } finally {
      setBusyId(null)
    }
  }

  const liveCount = announcements ? announcements.filter((item) => item.status === 'live').length : 0

  return (
    <Panel
      title="Website announcements"
      description="Publish banners, notification bars and popups for public holidays, maintenance windows, service interruptions, special events and important updates. They appear on the public site (React at /app/ and the PHP pages) while published and between their start and end dates, and disappear automatically when they expire."
    >
      <div className="announce-toolbar">
        <p className="inquiry-summary">
          {announcements === null
            ? 'Loading announcements…'
            : `${announcements.length} ${announcements.length === 1 ? 'announcement' : 'announcements'} · ${liveCount} live now`}
        </p>
        <button
          type="button"
          className="btn btn-primary btn-sm"
          onClick={() => {
            setEditing(newDraft())
            setFields({})
            setFormError(null)
          }}
          disabled={editing !== null || saving}
        >
          New announcement
        </button>
      </div>

      {error ? (
        <div className="alert alert--error" role="alert">
          <div>
            <strong>Announcements could not be loaded.</strong> {error}
          </div>
          <button type="button" className="btn btn-ghost btn-sm" onClick={() => void onRefresh()}>
            Retry
          </button>
        </div>
      ) : null}

      {editing ? (
        <form
          className="announce-editor"
          aria-label={editing.id === null ? 'New announcement' : 'Edit announcement'}
          onSubmit={(event) => {
            event.preventDefault()
            void save()
          }}
        >
          <h3>{editing.id === null ? 'New announcement' : 'Edit announcement'}</h3>
          {formError ? (
            <p className="alert alert--error" role="alert">
              {formError}
            </p>
          ) : null}

          <div className="field">
            <label htmlFor="ann-title">Title</label>
            <input
              id="ann-title"
              type="text"
              maxLength={120}
              value={editing.title}
              placeholder="e.g. Office closed for public holiday"
              onChange={(event) => patch({ title: event.target.value })}
            />
            {fields.title ? (
              <p className="field__error" role="alert">
                {fields.title}
              </p>
            ) : (
              <p className="field__hint">Shown as the headline of banners, bars and popups. Up to 120 characters.</p>
            )}
          </div>

          <div className="field">
            <label htmlFor="ann-message">Message</label>
            <textarea
              id="ann-message"
              rows={4}
              maxLength={600}
              value={editing.message}
              placeholder="What visitors need to know, and what to do instead."
              onChange={(event) => patch({ message: event.target.value })}
            />
            {fields.message ? (
              <p className="field__error" role="alert">
                {fields.message}
              </p>
            ) : (
              <p className="field__hint">{editing.message.length}/600 characters.</p>
            )}
          </div>

          <div className="grid-3">
            <div className="field">
              <label htmlFor="ann-type">Type</label>
              <select
                id="ann-type"
                value={editing.type}
                onChange={(event) => {
                  const type = event.target.value as AnnouncementType
                  const preset = ANNOUNCEMENT_TYPES.find((item) => item.value === type)
                  patch({ type, ...(preset ? { tone: preset.tone } : {}) })
                }}
              >
                {ANNOUNCEMENT_TYPES.map((item) => (
                  <option key={item.value} value={item.value}>
                    {item.label}
                  </option>
                ))}
              </select>
              {fields.type ? (
                <p className="field__error" role="alert">
                  {fields.type}
                </p>
              ) : null}
            </div>

            <div className="field">
              <label htmlFor="ann-tone">Style</label>
              <select id="ann-tone" value={editing.tone} onChange={(event) => patch({ tone: event.target.value as AnnouncementTone })}>
                {ANNOUNCEMENT_TONES.map((item) => (
                  <option key={item.value} value={item.value}>
                    {item.label}
                  </option>
                ))}
              </select>
              {fields.tone ? (
                <p className="field__error" role="alert">
                  {fields.tone}
                </p>
              ) : (
                <p className="field__hint">Info, warning or critical colours.</p>
              )}
            </div>

            <div className="field">
              <label htmlFor="ann-display">Display</label>
              <select
                id="ann-display"
                value={editing.display}
                onChange={(event) => patch({ display: event.target.value as AnnouncementDisplay })}
              >
                {ANNOUNCEMENT_DISPLAYS.map((item) => (
                  <option key={item.value} value={item.value}>
                    {item.label}
                  </option>
                ))}
              </select>
              {fields.display ? (
                <p className="field__error" role="alert">
                  {fields.display}
                </p>
              ) : (
                <p className="field__hint">{ANNOUNCEMENT_DISPLAY_HINT[editing.display]}</p>
              )}
            </div>
          </div>

          <div className="grid-2">
            <div className="field">
              <label htmlFor="ann-starts">Starts</label>
              <input
                id="ann-starts"
                type="datetime-local"
                value={editing.startsAt}
                onChange={(event) => patch({ startsAt: event.target.value })}
              />
              {fields.startsAt ? (
                <p className="field__error" role="alert">
                  {fields.startsAt}
                </p>
              ) : (
                <p className="field__hint">Shown from this moment (your local time).</p>
              )}
            </div>

            <div className="field">
              <label htmlFor="ann-ends">Ends (optional)</label>
              <input
                id="ann-ends"
                type="datetime-local"
                value={editing.endsAt}
                onChange={(event) => patch({ endsAt: event.target.value })}
              />
              {fields.endsAt ? (
                <p className="field__error" role="alert">
                  {fields.endsAt}
                </p>
              ) : (
                <p className="field__hint">Leave blank to keep it until you unpublish it.</p>
              )}
            </div>
          </div>

          <label className="announce-check" htmlFor="ann-published">
            <input
              id="ann-published"
              type="checkbox"
              checked={editing.isPublished}
              onChange={(event) => patch({ isPublished: event.target.checked })}
            />
            <span>
              <strong>Published</strong>
              <span>Visible on the public site when the current time is between the start and end dates.</span>
            </span>
          </label>

          <div className="announce-editor__actions">
            <button type="button" className="btn btn-ghost btn-sm" onClick={cancelEdit} disabled={saving}>
              Cancel
            </button>
            <button type="submit" className="btn btn-primary btn-sm" disabled={saving}>
              {saving ? 'Saving…' : editing.id === null ? 'Create announcement' : 'Save announcement'}
            </button>
          </div>
        </form>
      ) : null}

      {announcements === null && !error ? (
        <p className="inquiry-empty">
          <span className="spinner" aria-hidden="true" /> Loading announcements…
        </p>
      ) : null}

      {announcements !== null && announcements.length === 0 && !editing ? (
        <p className="inquiry-empty">
          No announcements yet. Create one to show a banner, notification bar or popup on the public site.
        </p>
      ) : null}

      {announcements !== null && announcements.length > 0 ? (
        <div className="inquiry-list">
          {announcements.map((announcement) => {
            const busy = busyId === announcement.id
            return (
              <article key={announcement.id} className={`item-card announce-card announce-card--${announcement.tone}`}>
                <div className="item-card__head">
                  <div>
                    <h3>{announcement.title}</h3>
                    <span className="inquiry-meta">
                      {ANNOUNCEMENT_TYPE_LABEL[announcement.type]} · {ANNOUNCEMENT_DISPLAY_LABEL[announcement.display]} ·{' '}
                      {ANNOUNCEMENT_TONE_LABEL[announcement.tone]}
                    </span>
                  </div>
                  <span className={`pill inquiry-pill announce-pill announce-pill--${announcement.status}`}>
                    {STATUS_LABEL[announcement.status]}
                  </span>
                </div>
                <div className="item-card__body">
                  <p className="inquiry-message">{announcement.message}</p>
                  <p className="inquiry-facts">
                    Starts {formatWhen(announcement.startsAt)}
                    {announcement.endsAt ? ` · ends ${formatWhen(announcement.endsAt)}` : ' · no end date'}
                    {announcement.updatedBy ? ` · last edited by ${announcement.updatedBy}` : ''}
                  </p>
                  <div className="row-tools">
                    <button type="button" className="tool-btn" disabled={busy || saving} onClick={() => beginEdit(announcement)}>
                      Edit
                    </button>
                    <button
                      type="button"
                      className={`tool-btn${announcement.isPublished ? ' is-active' : ''}`}
                      disabled={busy || saving}
                      onClick={() => void togglePublish(announcement)}
                    >
                      {announcement.isPublished ? 'Unpublish' : 'Publish'}
                    </button>
                    <button
                      type="button"
                      className="tool-btn tool-btn--danger"
                      disabled={busy}
                      onClick={() => void remove(announcement)}
                      onBlur={() => {
                        if (confirmId === announcement.id) setConfirmId(null)
                      }}
                    >
                      {confirmId === announcement.id ? 'Click again to delete' : 'Delete'}
                    </button>
                  </div>
                </div>
              </article>
            )
          })}
        </div>
      ) : null}
    </Panel>
  )
}
