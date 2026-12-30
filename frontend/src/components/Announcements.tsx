import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import { API_BASE } from '../lib/api'
import {
  ANNOUNCEMENT_TYPE_ICON,
  ANNOUNCEMENT_TYPE_LABEL,
  announcementDismissKey,
  isAnnouncementDisplay,
  isAnnouncementTone,
  isAnnouncementType,
} from '../lib/announcements'
import type { AnnouncementDisplay, AnnouncementTone, AnnouncementType } from '../lib/announcements'
import { Dialog } from './Dialog'
import { Icon } from './Icons'

type PublicAnnouncement = {
  id: number
  title: string
  message: string
  type: AnnouncementType
  tone: AnnouncementTone
  display: AnnouncementDisplay
  startsAt: string
  endsAt: string | null
  updatedAt: string
}

const DISMISS_PREFIX = 'skm-ann-dismissed:'

function parseAnnouncements(data: unknown): PublicAnnouncement[] {
  if (!data || typeof data !== 'object') return []
  const list = (data as { announcements?: unknown }).announcements
  if (!Array.isArray(list)) return []

  const result: PublicAnnouncement[] = []
  for (const item of list) {
    if (!item || typeof item !== 'object') continue
    const raw = item as Record<string, unknown>
    if (typeof raw.id !== 'number' || typeof raw.title !== 'string' || typeof raw.message !== 'string') continue
    if (!isAnnouncementType(raw.type) || !isAnnouncementTone(raw.tone) || !isAnnouncementDisplay(raw.display)) continue
    result.push({
      id: raw.id,
      title: raw.title,
      message: raw.message,
      type: raw.type,
      tone: raw.tone,
      display: raw.display,
      startsAt: typeof raw.startsAt === 'string' ? raw.startsAt : '',
      endsAt: typeof raw.endsAt === 'string' ? raw.endsAt : null,
      updatedAt: typeof raw.updatedAt === 'string' ? raw.updatedAt : '',
    })
  }
  return result
}

function readDismissedKeys(): Set<string> {
  const keys = new Set<string>()
  try {
    for (let index = 0; index < window.localStorage.length; index++) {
      const key = window.localStorage.key(index)
      if (key && key.startsWith(DISMISS_PREFIX) && window.localStorage.getItem(key) === '1') {
        keys.add(key)
      }
    }
  } catch {
    // Storage can be unavailable (private mode); announcements stay visible.
  }
  return keys
}

/**
 * Website-wide announcements published from the admin: banner / notification
 * bar at the top of the page plus a dismissible popup dialog. Visitors only
 * see what the API returns as active (published and within its dates).
 */
export function Announcements() {
  const [announcements, setAnnouncements] = useState<PublicAnnouncement[]>([])
  const [dismissed, setDismissed] = useState<Set<string>>(() => readDismissedKeys())
  const [popupOpen, setPopupOpen] = useState(false)
  const stackRef = useRef<HTMLDivElement>(null)

  useEffect(() => {
    let cancelled = false
    fetch(`${API_BASE}/announcements.php`, {
      headers: { Accept: 'application/json' },
      cache: 'no-store',
    })
      .then((response) => (response.ok ? response.json() : null))
      .then((data) => {
        if (!cancelled) setAnnouncements(parseAnnouncements(data))
      })
      .catch(() => undefined)
    return () => {
      cancelled = true
    }
  }, [])

  const isVisible = useCallback(
    (announcement: PublicAnnouncement) => !dismissed.has(announcementDismissKey(announcement.id, announcement.updatedAt)),
    [dismissed],
  )

  const bars = useMemo(
    () => announcements.filter((item) => (item.display === 'banner' || item.display === 'bar') && isVisible(item)),
    [announcements, isVisible],
  )
  const popup = useMemo(
    () => announcements.find((item) => item.display === 'popup' && isVisible(item)) ?? null,
    [announcements, isVisible],
  )

  // Open the popup shortly after the page appears.
  useEffect(() => {
    if (!popup) return
    const timer = window.setTimeout(() => setPopupOpen(true), 900)
    return () => window.clearTimeout(timer)
  }, [popup])

  // Push the fixed header and hero down by the height of the visible bars.
  useEffect(() => {
    const stack = stackRef.current
    const root = document.documentElement
    if (!stack || bars.length === 0) {
      root.style.removeProperty('--announce-offset')
      return
    }
    const apply = () => root.style.setProperty('--announce-offset', `${Math.ceil(stack.getBoundingClientRect().height)}px`)
    apply()
    const observer = new ResizeObserver(apply)
    observer.observe(stack)
    window.addEventListener('resize', apply)
    return () => {
      observer.disconnect()
      window.removeEventListener('resize', apply)
      root.style.removeProperty('--announce-offset')
    }
  }, [bars.length])

  const dismiss = useCallback((announcement: PublicAnnouncement) => {
    const key = announcementDismissKey(announcement.id, announcement.updatedAt)
    try {
      window.localStorage.setItem(key, '1')
    } catch {
      // Ignore unavailable storage — the announcement is still hidden for this view.
    }
    setDismissed((previous) => {
      const next = new Set(previous)
      next.add(key)
      return next
    })
    setPopupOpen(false)
  }, [])

  return (
    <>
      {bars.length > 0 ? (
        <div className="ann-stack" ref={stackRef}>
          {bars.map((announcement) => (
            <div
              key={announcement.id}
              className={`ann-notice ann-notice--${announcement.display} ann-notice--${announcement.tone}`}
              role="status"
              data-announcement-id={announcement.id}
              data-announcement-display={announcement.display}
            >
              <div className="container ann__inner">
                <span className="ann__icon" aria-hidden="true">
                  <Icon name={ANNOUNCEMENT_TYPE_ICON[announcement.type]} />
                </span>
                <p className="ann__text">
                  <strong className="ann__title">{announcement.title}</strong>
                  <span className="ann__message">{announcement.message}</span>
                </p>
                <button
                  type="button"
                  className="ann__close"
                  onClick={() => dismiss(announcement)}
                  aria-label={`Dismiss announcement: ${announcement.title}`}
                  title="Dismiss"
                >
                  <Icon name="close" />
                </button>
              </div>
            </div>
          ))}
        </div>
      ) : null}

      {popup ? (
        <Dialog open={popupOpen} onClose={() => dismiss(popup)} labelledBy="announcement-popup-title">
          <div className={`ann-popup ann-popup--${popup.tone}`} data-announcement-id={popup.id} data-announcement-display="popup">
            <p className="ann-popup__eyebrow">
              <span className="ann-popup__badge">
                <Icon name={ANNOUNCEMENT_TYPE_ICON[popup.type]} />
                {ANNOUNCEMENT_TYPE_LABEL[popup.type]}
              </span>
            </p>
            <h2 id="announcement-popup-title">{popup.title}</h2>
            <p className="ann-popup__message">{popup.message}</p>
            <div className="ann-popup__actions">
              <button type="button" className="btn btn-primary" onClick={() => dismiss(popup)}>
                Got it
              </button>
            </div>
          </div>
        </Dialog>
      ) : null}
    </>
  )
}
