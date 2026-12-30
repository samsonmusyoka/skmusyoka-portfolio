import { useCallback, useEffect, useMemo, useState } from 'react'
import { Dialog } from '../components/Dialog'
import type { SiteContent } from '../data/content'
import { validateContent } from '../data/validate'
import type { AreaId } from '../data/validate'
import { asset } from '../lib/asset'
import {
  ApiError,
  describeError,
  fetchAccounts,
  fetchAdminContent,
  fetchAnnouncements,
  fetchInquiries,
  fetchRevision,
  fetchSession,
  loginAdmin,
  logoutAdmin,
  saveAdminContent,
} from './api'
import type { AdminAccount, AdminUser, Announcement, Inquiry, Revision } from './api'
import { DEFAULT_CONTENT_PATH, SITE_URL } from './config'
import { Login } from './Login'
import { AboutProcessTab } from './tabs/AboutProcessTab'
import { AccountTab } from './tabs/AccountTab'
import { AnnouncementsTab } from './tabs/AnnouncementsTab'
import { BrandTab } from './tabs/BrandTab'
import { CaseStudiesTab } from './tabs/CaseStudiesTab'
import { ContactTab } from './tabs/ContactTab'
import { InquiriesTab } from './tabs/InquiriesTab'
import type { TabNotice } from './tabs/InquiriesTab'
import { InsightsTab } from './tabs/InsightsTab'
import { NavFooterTab } from './tabs/NavFooterTab'
import { ServicesTab } from './tabs/ServicesTab'
import { StackTab } from './tabs/StackTab'
import type { TabProps } from './tabs/types'

type TabId =
  | 'brand'
  | 'navigation'
  | 'services'
  | 'process'
  | 'cases'
  | 'stack'
  | 'insights'
  | 'contact'
  | 'announcements'
  | 'inquiries'
  | 'account'

type ContentTab = { id: TabId; label: string; areas: AreaId[]; render?: (props: TabProps) => React.ReactNode }

const TABS: ContentTab[] = [
  { id: 'brand', label: 'Brand & Hero', areas: ['seo', 'brand', 'hero'], render: (props) => <BrandTab {...props} /> },
  { id: 'navigation', label: 'Nav & Footer', areas: ['navigation', 'footer'], render: (props) => <NavFooterTab {...props} /> },
  { id: 'services', label: 'Services', areas: ['services'], render: (props) => <ServicesTab {...props} /> },
  { id: 'process', label: 'About & Process', areas: ['about', 'process'], render: (props) => <AboutProcessTab {...props} /> },
  { id: 'cases', label: 'Case studies', areas: ['caseStudies'], render: (props) => <CaseStudiesTab {...props} /> },
  { id: 'stack', label: 'Tech stack', areas: ['stack'], render: (props) => <StackTab {...props} /> },
  { id: 'insights', label: 'Insights', areas: ['insights'], render: (props) => <InsightsTab {...props} /> },
  { id: 'contact', label: 'Contact', areas: ['contact'], render: (props) => <ContactTab {...props} /> },
  { id: 'announcements', label: 'Announcements', areas: [] },
  { id: 'inquiries', label: 'Inquiries', areas: [] },
  { id: 'account', label: 'Account', areas: [] },
]

type Phase = 'loading' | 'signedOut' | 'ready'

type NoticeState = {
  kind: 'success' | 'error' | 'info'
  title: string
  detail?: string
}

type Snapshot = { version: number; updatedAt: string; updatedBy: string; data: SiteContent }

const serialize = (data: unknown) => `${JSON.stringify(data, null, 2)}\n`

export function AdminApp() {
  const [phase, setPhase] = useState<Phase>('loading')
  const [user, setUser] = useState<AdminUser | null>(null)
  const [csrf, setCsrf] = useState('')
  const [authError, setAuthError] = useState<string | null>(null)
  const [snapshot, setSnapshot] = useState<Snapshot | null>(null)
  const [draft, setDraft] = useState<SiteContent | null>(null)
  const [revisions, setRevisions] = useState<Revision[]>([])
  const [inquiries, setInquiries] = useState<Inquiry[] | null>(null)
  const [inquiriesError, setInquiriesError] = useState<string | null>(null)
  const [announcements, setAnnouncements] = useState<Announcement[] | null>(null)
  const [announcementsError, setAnnouncementsError] = useState<string | null>(null)
  const [accounts, setAccounts] = useState<AdminAccount[] | null>(null)
  const [accountsError, setAccountsError] = useState<string | null>(null)
  const [tab, setTab] = useState<TabId>('brand')
  const [notice, setNotice] = useState<NoticeState | null>(null)
  const [publishOpen, setPublishOpen] = useState(false)
  const [publishing, setPublishing] = useState(false)
  const [reloading, setReloading] = useState(false)
  const [historyOpen, setHistoryOpen] = useState(false)
  const [loadingRevision, setLoadingRevision] = useState<number | null>(null)

  const sessionLost = useCallback((message: string) => {
    setUser(null)
    setSnapshot(null)
    setDraft(null)
    setRevisions([])
    setInquiries(null)
    setInquiriesError(null)
    setAnnouncements(null)
    setAnnouncementsError(null)
    setAccounts(null)
    setAccountsError(null)
    setPublishOpen(false)
    setHistoryOpen(false)
    setNotice(null)
    setAuthError(message)
    setPhase('signedOut')
    void fetchSession()
      .then((session) => setCsrf(session.csrfToken))
      .catch(() => undefined)
  }, [])

  const loadWorkspace = useCallback(async () => {
    const result = await fetchAdminContent()
    setSnapshot({
      version: result.version,
      updatedAt: result.updatedAt,
      updatedBy: result.updatedBy,
      data: result.content,
    })
    setDraft(result.content)
    setRevisions(result.revisions ?? [])
    setPhase('ready')
  }, [])

  const loadInquiries = useCallback(async () => {
    try {
      const result = await fetchInquiries()
      setInquiries(result.inquiries)
      setInquiriesError(null)
    } catch (error) {
      if (error instanceof ApiError && error.status === 401) {
        sessionLost('Your session expired. Please sign in again.')
        return
      }
      setInquiriesError(describeError(error))
      setInquiries((previous) => previous ?? [])
    }
  }, [sessionLost])

  const loadAnnouncements = useCallback(async () => {
    try {
      const result = await fetchAnnouncements()
      setAnnouncements(result.announcements)
      setAnnouncementsError(null)
    } catch (error) {
      if (error instanceof ApiError && error.status === 401) {
        sessionLost('Your session expired. Please sign in again.')
        return
      }
      setAnnouncementsError(describeError(error))
      setAnnouncements((previous) => previous ?? [])
    }
  }, [sessionLost])

  const loadAccounts = useCallback(async () => {
    try {
      const result = await fetchAccounts()
      setAccounts(result.accounts)
      setAccountsError(null)
    } catch (error) {
      if (error instanceof ApiError && error.status === 401) {
        sessionLost('Your session expired. Please sign in again.')
        return
      }
      setAccountsError(describeError(error))
      setAccounts((previous) => previous ?? [])
    }
  }, [sessionLost])

  // Restore an existing session (same cookie as the PHP admin) on load.
  useEffect(() => {
    let cancelled = false
    const boot = async () => {
      try {
        const session = await fetchSession()
        if (cancelled) return
        setCsrf(session.csrfToken)
        if (!session.authenticated || !session.user) {
          setPhase('signedOut')
          return
        }
        setUser(session.user)
        await loadWorkspace()
        if (!cancelled) void loadInquiries()
        if (!cancelled) void loadAnnouncements()
      } catch (error) {
        if (cancelled) return
        setAuthError(describeError(error))
        setPhase('signedOut')
      }
    }
    void boot()
    return () => {
      cancelled = true
    }
  }, [loadWorkspace, loadInquiries, loadAnnouncements])

  const signIn = useCallback(
    async (email: string, password: string) => {
      if (!csrf) {
        setAuthError('The admin API could not be reached. Reload the page and check that PHP and the database are running.')
        return
      }
      setPhase('loading')
      setAuthError(null)
      try {
        const result = await loginAdmin(email, password, csrf)
        setUser(result.user)
        setCsrf(result.csrfToken)
        await loadWorkspace()
        void loadInquiries()
        void loadAnnouncements()
      } catch (error) {
        setPhase('signedOut')
        setAuthError(describeError(error))
      }
    },
    [csrf, loadWorkspace, loadInquiries, loadAnnouncements],
  )

  const baselineJson = useMemo(() => (snapshot ? serialize(snapshot.data) : ''), [snapshot])
  const draftJson = useMemo(() => (draft ? serialize(draft) : ''), [draft])
  const dirty = phase === 'ready' && draft !== null && draftJson !== baselineJson
  const issues = useMemo(() => (draft ? validateContent(draft) : []), [draft])
  const generalIssues = issues.filter((issue) => issue.area === 'content')

  useEffect(() => {
    if (!dirty) return
    const handler = (event: BeforeUnloadEvent) => {
      event.preventDefault()
      event.returnValue = ''
    }
    window.addEventListener('beforeunload', handler)
    return () => window.removeEventListener('beforeunload', handler)
  }, [dirty])

  const update = useCallback((mutator: (current: SiteContent) => SiteContent) => {
    setDraft((previous) => (previous ? mutator(previous) : previous))
  }, [])

  const notify = useCallback((next: TabNotice) => {
    setNotice(next)
  }, [])

  const signOut = async () => {
    try {
      const result = await logoutAdmin(csrf)
      if (result && typeof result.csrfToken === 'string') setCsrf(result.csrfToken)
    } catch {
      // Even if the API call fails, clear local state so the admin locks itself.
    }
    setUser(null)
    setSnapshot(null)
    setDraft(null)
    setRevisions([])
    setInquiries(null)
    setInquiriesError(null)
    setAnnouncements(null)
    setAnnouncementsError(null)
    setAccounts(null)
    setAccountsError(null)
    setNotice(null)
    setAuthError(null)
    setPublishOpen(false)
    setHistoryOpen(false)
    setPhase('signedOut')
    void fetchSession()
      .then((session) => setCsrf(session.csrfToken))
      .catch(() => undefined)
  }

  const discard = () => {
    if (!snapshot) return
    setDraft(snapshot.data)
    setNotice({ kind: 'info', title: 'Changes discarded', detail: `The editor shows version ${snapshot.version} from the database.` })
  }

  const reload = async () => {
    setReloading(true)
    try {
      const result = await fetchAdminContent()
      setSnapshot({
        version: result.version,
        updatedAt: result.updatedAt,
        updatedBy: result.updatedBy,
        data: result.content,
      })
      setDraft(result.content)
      setRevisions(result.revisions ?? [])
      setNotice({
        kind: 'info',
        title: 'Reloaded from the server',
        detail: `The editor now matches version ${result.version} stored in MySQL.`,
      })
    } catch (error) {
      if (error instanceof ApiError && error.status === 401) {
        sessionLost('Your session expired. Please sign in again.')
        return
      }
      setNotice({ kind: 'error', title: 'Reload failed', detail: describeError(error) })
    } finally {
      setReloading(false)
    }
  }

  const publish = async (note: string) => {
    if (!snapshot || !draft || issues.length > 0) return
    setPublishing(true)
    try {
      const result = await saveAdminContent(draft, snapshot.version, note.trim(), csrf)
      setSnapshot({
        version: result.version,
        updatedAt: result.updatedAt,
        updatedBy: result.updatedBy,
        data: draft,
      })
      setRevisions(result.revisions ?? [])
      setPublishOpen(false)
      setNotice({
        kind: 'success',
        title: `Saved to MySQL — version ${result.version} is live`,
        detail: 'The public site at /app/ reads this version on its next page load.',
      })
    } catch (error) {
      if (error instanceof ApiError && error.status === 401) {
        sessionLost('Your session expired. Please sign in again, then re-apply your changes.')
        return
      }
      let detail = describeError(error)
      if (error instanceof ApiError && error.status === 409) {
        detail = 'The content was changed somewhere else since you loaded it. Choose “Reload from server”, then re-apply your edits.'
      } else if (error instanceof ApiError && error.status === 403) {
        detail = 'Your session expired for security reasons. Reload the page, sign in again and re-apply your changes.'
      } else if (error instanceof ApiError && error.status === 422 && error.issues && error.issues.length > 0) {
        detail = error.issues.join(' ')
      }
      setNotice({ kind: 'error', title: 'Save failed', detail })
    } finally {
      setPublishing(false)
    }
  }

  const loadRevision = async (version: number) => {
    setLoadingRevision(version)
    try {
      const result = await fetchRevision(version)
      setDraft(result.revision.content)
      setHistoryOpen(false)
      setNotice({
        kind: 'info',
        title: `Version ${result.revision.version} loaded into the editor`,
        detail: 'It is not live yet — choose “Publish changes” to restore it.',
      })
    } catch (error) {
      if (error instanceof ApiError && error.status === 401) {
        sessionLost('Your session expired. Please sign in again.')
        return
      }
      setNotice({ kind: 'error', title: 'Could not load that version', detail: describeError(error) })
    } finally {
      setLoadingRevision(null)
    }
  }

  if (phase !== 'ready' || !draft || !snapshot) {
    return (
      <Login
        onLogin={(email, password) => void signIn(email, password)}
        error={authError}
        busy={phase === 'loading'}
      />
    )
  }

  const activeTab = TABS.find((item) => item.id === tab) ?? TABS[0]
  const newInquiries = inquiries ? inquiries.filter((item) => item.status === 'new').length : 0
  const liveAnnouncements = announcements ? announcements.filter((item) => item.status === 'live').length : 0

  return (
    <div className="admin-root">
      <header className="admin-top">
        <div className="admin-top__bar">
          <a className="admin-brand" href={SITE_URL} title="Open the public site">
            <img src={asset('brand/logo-96.png')} width={34} height={34} alt="" />
            <span>
              <strong>Content admin</strong>
              <span className="admin-brand__sub">
                Samson Musyoka · MySQL · v{snapshot.version}
              </span>
            </span>
          </a>

          <div className="admin-top__actions">
            {dirty ? <span className="pill pill--amber">Unsaved changes</span> : <span className="pill pill--ok">Up to date</span>}
            {issues.length > 0 ? (
              <span className="pill pill--error">
                {issues.length} {issues.length === 1 ? 'issue' : 'issues'}
              </span>
            ) : null}
            <a className="btn btn-ghost btn-sm" href={SITE_URL} target="_blank" rel="noreferrer noopener">
              View site ↗
            </a>
            <button type="button" className="btn btn-ghost btn-sm" onClick={() => void reload()} disabled={reloading || publishing}>
              {reloading ? 'Reloading…' : 'Reload from server'}
            </button>
            <button type="button" className="btn btn-ghost btn-sm" onClick={() => setHistoryOpen(true)} disabled={revisions.length === 0}>
              History
            </button>
            {dirty ? (
              <button type="button" className="btn btn-ghost btn-sm" onClick={discard} disabled={publishing}>
                Discard
              </button>
            ) : null}
            <button
              type="button"
              className="btn btn-primary btn-sm"
              onClick={() => setPublishOpen(true)}
              disabled={!dirty || publishing}
            >
              {dirty ? 'Publish changes' : 'Published'}
            </button>
            <button type="button" className="btn btn-ghost btn-sm" onClick={() => void signOut()} title={user ? `Signed in as ${user.email}` : undefined}>
              Sign out
            </button>
          </div>
        </div>

        <StatusStack notice={notice} onDismiss={() => setNotice(null)} />
      </header>

      <div className="admin-shell">
        <nav className="admin-tabs" aria-label="Content sections">
          {TABS.map((item) => {
            const count = issues.filter((issue) => item.areas.includes(issue.area)).length
            const badge =
              item.id === 'inquiries' ? newInquiries : item.id === 'announcements' ? liveAnnouncements : count
            const badgeClass =
              item.id === 'inquiries'
                ? ' admin-tab__badge--new'
                : item.id === 'announcements'
                  ? ' admin-tab__badge--live'
                  : ''
            return (
              <button
                key={item.id}
                type="button"
                className={`admin-tab${item.id === tab ? ' is-active' : ''}`}
                onClick={() => {
                  setTab(item.id)
                  if (item.id === 'inquiries') void loadInquiries()
                  if (item.id === 'announcements') void loadAnnouncements()
                  if (item.id === 'account') void loadAccounts()
                }}
                aria-current={item.id === tab ? 'true' : undefined}
              >
                <span>{item.label}</span>
                {badge > 0 ? (
                  <span className={`admin-tab__badge${badgeClass}`}>{badge}</span>
                ) : null}
              </button>
            )
          })}
        </nav>

        <main className="admin-main">
          {activeTab.id === 'inquiries' ? (
            <InquiriesTab
              csrf={csrf}
              inquiries={inquiries}
              error={inquiriesError}
              onRefresh={loadInquiries}
              notify={notify}
            />
          ) : activeTab.id === 'announcements' ? (
            <AnnouncementsTab
              csrf={csrf}
              announcements={announcements}
              error={announcementsError}
              onRefresh={loadAnnouncements}
              notify={notify}
            />
          ) : activeTab.id === 'account' ? (
            <AccountTab
              csrf={csrf}
              user={user ?? { id: 0, name: '', email: '', role: 'admin' }}
              accounts={accounts}
              accountsError={accountsError}
              onRefreshAccounts={loadAccounts}
              onUserChanged={(next) => setUser(next)}
              onCsrfChanged={(next) => setCsrf(next)}
              notify={notify}
            />
          ) : (
            <>
              {generalIssues.length > 0 ? (
                <div className="alert alert--error" role="alert">
                  <ul className="issue-list">
                    {generalIssues.map((issue, index) => (
                      <li key={index}>{issue.message}</li>
                    ))}
                  </ul>
                </div>
              ) : null}

              {activeTab.render?.({ data: draft, update })}

              <details className="admin-json">
                <summary>View content JSON</summary>
                <pre>{draftJson}</pre>
              </details>
            </>
          )}
        </main>
      </div>

      <Dialog open={publishOpen} onClose={() => setPublishOpen(false)} labelledBy="publish-title">
        <p className="modal-meta">
          <span className="category-tag">Publish</span>
        </p>
        <h2 id="publish-title">Publish changes to the live site</h2>

        {issues.length > 0 ? (
          <>
            <p className="alert alert--error">Fix these issues before publishing:</p>
            <ul className="issue-list">
              {issues.map((issue, index) => (
                <li key={index}>{issue.message}</li>
              ))}
            </ul>
            <p>
              <button type="button" className="btn btn-ghost" onClick={() => setPublishOpen(false)}>
                Close
              </button>
            </p>
          </>
        ) : (
          <form
            className="publish-form"
            onSubmit={(event) => {
              event.preventDefault()
              const note = new FormData(event.currentTarget).get('note')
              void publish(String(note ?? ''))
            }}
          >
            <p className="modal-summary">
              This saves the content document to <code>site_content</code> in MySQL as{' '}
              <strong>version {snapshot.version + 1}</strong>. The React site reads it on the next page load, so the
              change is live immediately — no rebuild or redeploy.
            </p>
            <div className="field">
              <label htmlFor="publish-note">Change note (kept in the version history)</label>
              <input id="publish-note" name="note" type="text" defaultValue="Update site content" />
            </div>
            <div className="publish-actions">
              <button type="button" className="btn btn-ghost" onClick={() => setPublishOpen(false)} disabled={publishing}>
                Cancel
              </button>
              <button type="submit" className="btn btn-primary" disabled={publishing}>
                {publishing ? 'Saving…' : 'Save & publish'}
              </button>
            </div>
          </form>
        )}
      </Dialog>

      <Dialog open={historyOpen} onClose={() => setHistoryOpen(false)} labelledBy="history-title">
        <p className="modal-meta">
          <span className="category-tag">History</span>
        </p>
        <h2 id="history-title">Saved versions</h2>
        <p className="modal-summary">
          Every publish is kept in <code>site_content_revisions</code>. Load an older version into the editor, then
          publish to restore it.
        </p>
        {revisions.length === 0 ? (
          <p className="inquiry-empty">No saved versions yet.</p>
        ) : (
          <ul className="history-list">
            {revisions.map((revision) => (
              <li key={revision.version} className="history-row">
                <div>
                  <strong>Version {revision.version}</strong>
                  <span className="history-row__meta">
                    {revision.note} · {revision.savedBy || 'unknown'} · {revision.createdAt}
                  </span>
                </div>
                <button
                  type="button"
                  className="btn btn-ghost btn-sm"
                  disabled={loadingRevision !== null}
                  onClick={() => void loadRevision(revision.version)}
                >
                  {loadingRevision === revision.version ? 'Loading…' : 'Load into editor'}
                </button>
              </li>
            ))}
          </ul>
        )}
        <p className="modal-summary">
          <code>{DEFAULT_CONTENT_PATH}</code> is the bundled default used for the first seed and as an offline fallback.
        </p>
      </Dialog>
    </div>
  )
}

function StatusStack({ notice, onDismiss }: { notice: NoticeState | null; onDismiss: () => void }) {
  if (!notice) return null

  return (
    <div className="status-stack" aria-live="polite">
      <div className={`alert alert--${notice.kind}`} role={notice.kind === 'error' ? 'alert' : 'status'}>
        <div>
          <strong>{notice.title}</strong>
          {notice.detail ? <span> — {notice.detail}</span> : null}
        </div>
        <button type="button" className="alert__close" onClick={onDismiss} aria-label="Dismiss message">
          ×
        </button>
      </div>
    </div>
  )
}
