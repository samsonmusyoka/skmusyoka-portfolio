import { useCallback, useEffect, useMemo, useState } from 'react'
import { Dialog } from '../components/Dialog'
import type { SiteContent } from '../data/content'
import { validateContent } from '../data/validate'
import type { AreaId } from '../data/validate'
import { asset } from '../lib/asset'
import { AboutProcessTab } from './tabs/AboutProcessTab'
import { BrandTab } from './tabs/BrandTab'
import { CaseStudiesTab } from './tabs/CaseStudiesTab'
import { ContactTab } from './tabs/ContactTab'
import { InsightsTab } from './tabs/InsightsTab'
import { NavFooterTab } from './tabs/NavFooterTab'
import { ServicesTab } from './tabs/ServicesTab'
import { StackTab } from './tabs/StackTab'
import type { TabProps } from './tabs/types'
import {
  ACTIONS_URL,
  CONTENT_PATH,
  REPO_BRANCH,
  REPO_NAME,
  REPO_OWNER,
  SITE_URL,
  TOKEN_KEY,
} from './config'
import {
  commitContentFile,
  describeError,
  fetchContentFile,
  fetchDeployRun,
  fetchRepo,
  GitHubError,
} from './github'
import { Login } from './Login'

type TabId = 'brand' | 'navigation' | 'services' | 'process' | 'cases' | 'stack' | 'insights' | 'contact'

const TABS: Array<{ id: TabId; label: string; areas: AreaId[]; render: (props: TabProps) => React.ReactNode }> = [
  { id: 'brand', label: 'Brand & Hero', areas: ['seo', 'brand', 'hero'], render: (props) => <BrandTab {...props} /> },
  { id: 'navigation', label: 'Nav & Footer', areas: ['navigation', 'footer'], render: (props) => <NavFooterTab {...props} /> },
  { id: 'services', label: 'Services', areas: ['services'], render: (props) => <ServicesTab {...props} /> },
  { id: 'process', label: 'About & Process', areas: ['about', 'process'], render: (props) => <AboutProcessTab {...props} /> },
  { id: 'cases', label: 'Case studies', areas: ['caseStudies'], render: (props) => <CaseStudiesTab {...props} /> },
  { id: 'stack', label: 'Tech stack', areas: ['stack'], render: (props) => <StackTab {...props} /> },
  { id: 'insights', label: 'Insights', areas: ['insights'], render: (props) => <InsightsTab {...props} /> },
  { id: 'contact', label: 'Contact', areas: ['contact'], render: (props) => <ContactTab {...props} /> },
]

type Phase = 'signedOut' | 'connecting' | 'ready'

type NoticeState = {
  kind: 'success' | 'error' | 'info'
  title: string
  detail?: string
  link?: { href: string; label: string }
}

type DeployState =
  | { phase: 'idle' }
  | { phase: 'watching'; commitSha: string; commitUrl: string }
  | { phase: 'success'; commitSha: string; commitUrl: string; runUrl: string }
  | { phase: 'failure'; commitSha: string; commitUrl: string; runUrl: string }
  | { phase: 'unavailable'; commitSha: string; commitUrl: string }

type Snapshot = { sha: string; data: SiteContent }

const serialize = (data: unknown) => `${JSON.stringify(data, null, 2)}\n`

function isPlainObject(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null && !Array.isArray(value)
}

function readStoredToken(): { token: string; remembered: boolean } | null {
  try {
    const persistent = localStorage.getItem(TOKEN_KEY)
    if (persistent) return { token: persistent, remembered: true }
    const session = sessionStorage.getItem(TOKEN_KEY)
    if (session) return { token: session, remembered: false }
  } catch {
    // storage can be unavailable (private mode); the user can still type a token each visit
  }
  return null
}

export function AdminApp() {
  const [stored] = useState(readStoredToken)
  const [phase, setPhase] = useState<Phase>(stored ? 'connecting' : 'signedOut')
  const [token, setToken] = useState<string | null>(stored?.token ?? null)
  const [authError, setAuthError] = useState<string | null>(null)
  const [snapshot, setSnapshot] = useState<Snapshot | null>(null)
  const [draft, setDraft] = useState<SiteContent | null>(null)
  const [tab, setTab] = useState<TabId>('brand')
  const [notice, setNotice] = useState<NoticeState | null>(null)
  const [deploy, setDeploy] = useState<DeployState>({ phase: 'idle' })
  const [publishOpen, setPublishOpen] = useState(false)
  const [publishing, setPublishing] = useState(false)
  const [reloading, setReloading] = useState(false)

  const connect = useCallback(async (nextToken: string, remember: boolean) => {
    setPhase('connecting')
    setAuthError(null)
    try {
      await fetchRepo(nextToken)
      const file = await fetchContentFile(nextToken)
      let parsed: unknown
      try {
        parsed = JSON.parse(file.text)
      } catch (error) {
        throw new GitHubError(
          `content.json on GitHub is not valid JSON (${describeError(error)}). Fix the file on GitHub first.`,
          0,
        )
      }
      if (!isPlainObject(parsed)) {
        throw new GitHubError('content.json on GitHub does not contain a JSON object.', 0)
      }
      try {
        if (remember) {
          localStorage.setItem(TOKEN_KEY, nextToken)
          sessionStorage.removeItem(TOKEN_KEY)
        } else {
          sessionStorage.setItem(TOKEN_KEY, nextToken)
          localStorage.removeItem(TOKEN_KEY)
        }
      } catch {
        // ignore storage failures — the session still works until the tab closes
      }
      setToken(nextToken)
      setSnapshot({ sha: file.sha, data: parsed as unknown as SiteContent })
      setDraft(parsed as unknown as SiteContent)
      setDeploy({ phase: 'idle' })
      setNotice(null)
      setPhase('ready')
    } catch (error) {
      setPhase('signedOut')
      setAuthError(describeError(error))
    }
  }, [])

  useEffect(() => {
    if (stored) void connect(stored.token, stored.remembered)
  }, [stored, connect])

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

  const watching = deploy.phase === 'watching' ? deploy : null
  const watchingSha = watching?.commitSha ?? null
  const watchingUrl = watching?.commitUrl ?? ''

  useEffect(() => {
    if (!watchingSha || !token) return
    let cancelled = false
    let timer: ReturnType<typeof setTimeout> | undefined
    let attempts = 0

    const finish = (next: DeployState) => {
      if (!cancelled) setDeploy(next)
    }

    const tick = async () => {
      attempts += 1
      const run = await fetchDeployRun(token, watchingSha)
      if (cancelled) return
      if (run && run.status === 'completed') {
        if (run.conclusion === 'success') {
          finish({ phase: 'success', commitSha: watchingSha, commitUrl: watchingUrl, runUrl: run.htmlUrl })
        } else {
          finish({ phase: 'failure', commitSha: watchingSha, commitUrl: watchingUrl, runUrl: run.htmlUrl })
        }
        return
      }
      if ((!run && attempts >= 10) || attempts >= 45) {
        finish({ phase: 'unavailable', commitSha: watchingSha, commitUrl: watchingUrl })
        return
      }
      timer = setTimeout(() => void tick(), 4000)
    }

    timer = setTimeout(() => void tick(), 3000)
    return () => {
      cancelled = true
      if (timer) clearTimeout(timer)
    }
  }, [watchingSha, watchingUrl, token])

  const update = useCallback((mutator: (current: SiteContent) => SiteContent) => {
    setDraft((previous) => (previous ? mutator(previous) : previous))
  }, [])

  const signOut = () => {
    try {
      sessionStorage.removeItem(TOKEN_KEY)
      localStorage.removeItem(TOKEN_KEY)
    } catch {
      // ignore
    }
    setToken(null)
    setSnapshot(null)
    setDraft(null)
    setDeploy({ phase: 'idle' })
    setNotice(null)
    setAuthError(null)
    setPublishOpen(false)
    setPhase('signedOut')
  }

  const discard = () => {
    if (!snapshot) return
    setDraft(snapshot.data)
    setNotice({ kind: 'info', title: 'Changes discarded', detail: 'The editor shows the last version loaded from GitHub.' })
  }

  const reload = async () => {
    if (!token) return
    setReloading(true)
    try {
      const file = await fetchContentFile(token)
      const parsed: unknown = JSON.parse(file.text)
      if (!isPlainObject(parsed)) throw new Error('content.json on GitHub does not contain a JSON object.')
      setSnapshot({ sha: file.sha, data: parsed as unknown as SiteContent })
      setDraft(parsed as unknown as SiteContent)
      setDeploy({ phase: 'idle' })
      setNotice({ kind: 'info', title: 'Reloaded from GitHub', detail: `The editor now matches the latest ${CONTENT_PATH} on ${REPO_BRANCH}.` })
    } catch (error) {
      setNotice({ kind: 'error', title: 'Reload failed', detail: describeError(error) })
    } finally {
      setReloading(false)
    }
  }

  const publish = async (message: string) => {
    if (!token || !snapshot || !draft || issues.length > 0) return
    setPublishing(true)
    try {
      const result = await commitContentFile(
        token,
        serialize(draft),
        snapshot.sha,
        message.trim() || 'Update site content from admin',
      )
      setSnapshot({ sha: result.fileSha, data: draft })
      setPublishOpen(false)
      setNotice({
        kind: 'success',
        title: 'Published to GitHub',
        detail: `Commit ${result.commitSha.slice(0, 7)} on ${REPO_BRANCH}. GitHub Pages is rebuilding the site — usually under a minute.`,
        link: { href: result.commitUrl, label: 'View commit' },
      })
      setDeploy({ phase: 'watching', commitSha: result.commitSha, commitUrl: result.commitUrl })
    } catch (error) {
      const status = error instanceof GitHubError ? error.status : 0
      let detail = describeError(error)
      if (status === 409) {
        detail = `content.json changed on GitHub since you loaded it. Choose “Reload from GitHub”, then re-apply your edits.`
      } else if (status === 401) {
        detail = 'GitHub rejected the token. It may have expired — sign out and connect with a new fine-grained token.'
      } else if (status === 403) {
        detail = 'The token is not allowed to write to this repository. Check that it has Contents: Read and write for this repo.'
      } else if (status === 404) {
        detail = `GitHub could not find the repository or ${CONTENT_PATH} with this token. Check that it has access to ${REPO_OWNER}/${REPO_NAME}.`
      }
      setNotice({ kind: 'error', title: 'Publish failed', detail })
    } finally {
      setPublishing(false)
    }
  }

  if (phase !== 'ready' || !draft) {
    return (
      <Login
        onConnect={(nextToken, remember) => void connect(nextToken, remember)}
        error={authError}
        busy={phase === 'connecting'}
      />
    )
  }

  const activeTab = TABS.find((item) => item.id === tab) ?? TABS[0]

  return (
    <div className="admin-root">
      <header className="admin-top">
        <div className="admin-top__bar">
          <a className="admin-brand" href={SITE_URL} title="Open the public site">
            <img src={asset('brand/logo-96.png')} width={34} height={34} alt="" />
            <span>
              <strong>Content admin</strong>
              <span className="admin-brand__sub">
                Samson Musyoka · {REPO_NAME}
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
              {reloading ? 'Reloading…' : 'Reload from GitHub'}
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
            <button type="button" className="btn btn-ghost btn-sm" onClick={signOut}>
              Sign out
            </button>
          </div>
        </div>

        <StatusStack notice={notice} deploy={deploy} onDismiss={() => setNotice(null)} />
      </header>

      <div className="admin-shell">
        <nav className="admin-tabs" aria-label="Content sections">
          {TABS.map((item) => {
            const count = issues.filter((issue) => item.areas.includes(issue.area)).length
            return (
              <button
                key={item.id}
                type="button"
                className={`admin-tab${item.id === tab ? ' is-active' : ''}`}
                onClick={() => setTab(item.id)}
                aria-current={item.id === tab ? 'true' : undefined}
              >
                <span>{item.label}</span>
                {count > 0 ? <span className="admin-tab__badge">{count}</span> : null}
              </button>
            )
          })}
        </nav>

        <main className="admin-main">
          {generalIssues.length > 0 ? (
            <div className="alert alert--error" role="alert">
              <ul className="issue-list">
                {generalIssues.map((issue, index) => (
                  <li key={index}>{issue.message}</li>
                ))}
              </ul>
            </div>
          ) : null}

          {activeTab.render({ data: draft, update })}

          <details className="admin-json">
            <summary>View content.json</summary>
            <pre>{draftJson}</pre>
          </details>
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
              const message = new FormData(event.currentTarget).get('message')
              void publish(String(message ?? ''))
            }}
          >
            <p className="modal-summary">
              This commits <code>{CONTENT_PATH}</code> to <code>{REPO_BRANCH}</code> on{' '}
              <code>
                {REPO_OWNER}/{REPO_NAME}
              </code>
              . The GitHub Pages workflow rebuilds the site automatically — changes are live in about a minute.
            </p>
            <div className="field">
              <label htmlFor="publish-message">Commit message</label>
              <input id="publish-message" name="message" type="text" defaultValue="Update site content" />
            </div>
            <div className="publish-actions">
              <button type="button" className="btn btn-ghost" onClick={() => setPublishOpen(false)} disabled={publishing}>
                Cancel
              </button>
              <button type="submit" className="btn btn-primary" disabled={publishing}>
                {publishing ? 'Publishing…' : 'Commit & publish'}
              </button>
            </div>
          </form>
        )}
      </Dialog>
    </div>
  )
}

function StatusStack({
  notice,
  deploy,
  onDismiss,
}: {
  notice: NoticeState | null
  deploy: DeployState
  onDismiss: () => void
}) {
  const hasContent = notice !== null || deploy.phase !== 'idle'
  if (!hasContent) return null

  return (
    <div className="status-stack" aria-live="polite">
      {deploy.phase === 'watching' ? (
        <div className="alert alert--info">
          <div>
            <span className="spinner" aria-hidden="true" /> Committed — waiting for GitHub Pages to finish building…{' '}
            <a href={deploy.commitUrl} target="_blank" rel="noreferrer noopener">
              View commit ↗
            </a>
          </div>
        </div>
      ) : null}
      {deploy.phase === 'success' ? (
        <div className="alert alert--success">
          <div>
            Live — the site has been redeployed.{' '}
            <a href={SITE_URL} target="_blank" rel="noreferrer noopener">
              Open site ↗
            </a>{' '}
            ·{' '}
            <a href={deploy.runUrl} target="_blank" rel="noreferrer noopener">
              Workflow run ↗
            </a>
          </div>
        </div>
      ) : null}
      {deploy.phase === 'failure' ? (
        <div className="alert alert--error">
          <div>
            The Pages build failed, so the previous version is still live.{' '}
            <a href={deploy.runUrl} target="_blank" rel="noreferrer noopener">
              Open the workflow log ↗
            </a>
          </div>
        </div>
      ) : null}
      {deploy.phase === 'unavailable' ? (
        <div className="alert alert--info">
          <div>
            Committed to GitHub — Pages rebuilds automatically in about a minute.{' '}
            <a href={ACTIONS_URL} target="_blank" rel="noreferrer noopener">
              Check deploy status ↗
            </a>
          </div>
        </div>
      ) : null}

      {notice ? (
        <div className={`alert alert--${notice.kind}`} role={notice.kind === 'error' ? 'alert' : 'status'}>
          <div>
            <strong>{notice.title}</strong>
            {notice.detail ? <span> — {notice.detail}</span> : null}
            {notice.link ? (
              <>
                {' '}
                <a href={notice.link.href} target="_blank" rel="noreferrer noopener">
                  {notice.link.label} ↗
                </a>
              </>
            ) : null}
          </div>
          <button type="button" className="alert__close" onClick={onDismiss} aria-label="Dismiss message">
            ×
          </button>
        </div>
      ) : null}
    </div>
  )
}
