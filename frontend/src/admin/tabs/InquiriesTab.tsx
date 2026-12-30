import { useState } from 'react'
import { Panel } from '../fields'
import { deleteInquiry, describeError, updateInquiryStatus } from '../api'
import type { Inquiry, InquiryStatus } from '../api'

export type TabNotice = { kind: 'success' | 'error' | 'info'; title: string; detail?: string }

type InquiriesTabProps = {
  csrf: string
  inquiries: Inquiry[] | null
  error: string | null
  onRefresh: () => Promise<void>
  notify: (notice: TabNotice) => void
}

const STATUSES: Array<{ value: InquiryStatus; label: string }> = [
  { value: 'new', label: 'New' },
  { value: 'read', label: 'Read' },
  { value: 'replied', label: 'Replied' },
  { value: 'archived', label: 'Archived' },
]

const STATUS_LABEL: Record<InquiryStatus, string> = {
  new: 'New',
  read: 'Read',
  replied: 'Replied',
  archived: 'Archived',
}

export function InquiriesTab({ csrf, inquiries, error, onRefresh, notify }: InquiriesTabProps) {
  const [busyId, setBusyId] = useState<number | null>(null)
  const [confirmId, setConfirmId] = useState<number | null>(null)

  const changeStatus = async (inquiry: Inquiry, status: InquiryStatus) => {
    if (busyId !== null) return
    setBusyId(inquiry.id)
    try {
      await updateInquiryStatus(inquiry.id, status, csrf)
      await onRefresh()
      notify({ kind: 'success', title: 'Inquiry updated', detail: `${inquiry.name} marked as ${STATUS_LABEL[status].toLowerCase()}.` })
    } catch (err) {
      notify({ kind: 'error', title: 'Update failed', detail: describeError(err) })
    } finally {
      setBusyId(null)
    }
  }

  const remove = async (inquiry: Inquiry) => {
    if (busyId !== null) return
    if (confirmId !== inquiry.id) {
      setConfirmId(inquiry.id)
      return
    }
    setBusyId(inquiry.id)
    try {
      await deleteInquiry(inquiry.id, csrf)
      setConfirmId(null)
      await onRefresh()
      notify({ kind: 'success', title: 'Inquiry deleted', detail: `The message from ${inquiry.name} was removed.` })
    } catch (err) {
      notify({ kind: 'error', title: 'Delete failed', detail: describeError(err) })
    } finally {
      setBusyId(null)
    }
  }

  const newCount = inquiries ? inquiries.filter((item) => item.status === 'new').length : 0

  return (
    <Panel
      title="Consultation inquiries"
      description="Requests sent from the booking form on the React site and from the PHP contact page. Every inquiry is stored in the contact_inquiries table before any email is attempted."
    >
      {error ? (
        <div className="alert alert--error" role="alert">
          <div>
            <strong>Inquiries could not be loaded.</strong> {error}
          </div>
          <button type="button" className="btn btn-ghost btn-sm" onClick={() => void onRefresh()}>
            Retry
          </button>
        </div>
      ) : null}

      {inquiries === null && !error ? (
        <p className="inquiry-empty">
          <span className="spinner" aria-hidden="true" /> Loading inquiries…
        </p>
      ) : null}

      {inquiries !== null && inquiries.length === 0 ? (
        <p className="inquiry-empty">
          No inquiries yet. When a visitor sends the booking form on the React site or the PHP contact page, the message
          appears here.
        </p>
      ) : null}

      {inquiries !== null && inquiries.length > 0 ? (
        <>
          <p className="inquiry-summary">
            {inquiries.length} {inquiries.length === 1 ? 'inquiry' : 'inquiries'} · {newCount} new
          </p>
          <div className="inquiry-list">
            {inquiries.map((inquiry) => {
              const busy = busyId === inquiry.id
              return (
                <article key={inquiry.id} className="item-card inquiry-card">
                  <div className="item-card__head">
                    <div>
                      <h3>{inquiry.name}</h3>
                      <span className="inquiry-meta">
                        <a href={`mailto:${inquiry.email}`}>{inquiry.email}</a>
                        {inquiry.company ? ` · ${inquiry.company}` : ''}
                        {inquiry.serviceInterest ? ` · ${inquiry.serviceInterest}` : ''}
                      </span>
                    </div>
                    <span className={`pill inquiry-pill inquiry-pill--${inquiry.status}`}>{STATUS_LABEL[inquiry.status]}</span>
                  </div>
                  <div className="item-card__body">
                    <p className="inquiry-message">{inquiry.message}</p>
                    <p className="inquiry-facts">
                      Received {inquiry.createdAt}
                      {inquiry.sourcePage ? ` · source: ${inquiry.sourcePage}` : ''}
                      {inquiry.budgetRange ? ` · budget: ${inquiry.budgetRange}` : ''}
                      {inquiry.phone ? ` · phone: ${inquiry.phone}` : ''}
                      {` · notification email ${inquiry.mailSent ? 'sent' : 'not sent'}`}
                    </p>
                    <div className="row-tools">
                      {STATUSES.map((status) => (
                        <button
                          key={status.value}
                          type="button"
                          className={`tool-btn${inquiry.status === status.value ? ' is-active' : ''}`}
                          aria-pressed={inquiry.status === status.value}
                          disabled={busy || inquiry.status === status.value}
                          onClick={() => void changeStatus(inquiry, status.value)}
                        >
                          {status.label}
                        </button>
                      ))}
                      <button
                        type="button"
                        className="tool-btn tool-btn--danger"
                        disabled={busy}
                        onClick={() => void remove(inquiry)}
                        onBlur={() => {
                          if (confirmId === inquiry.id) setConfirmId(null)
                        }}
                      >
                        {confirmId === inquiry.id ? 'Click again to delete' : 'Delete'}
                      </button>
                    </div>
                  </div>
                </article>
              )
            })}
          </div>
        </>
      ) : null}
    </Panel>
  )
}
