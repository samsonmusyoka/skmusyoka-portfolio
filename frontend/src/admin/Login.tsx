import { useState } from 'react'
import type { FormEvent } from 'react'
import { asset } from '../lib/asset'
import { CONTENT_URL, NEW_TOKEN_URL, REPO_NAME, REPO_OWNER, SITE_URL } from './config'

type LoginProps = {
  onConnect: (token: string, remember: boolean) => void
  error: string | null
  busy: boolean
}

export function Login({ onConnect, error, busy }: LoginProps) {
  const [token, setToken] = useState('')
  const [remember, setRemember] = useState(false)
  const [reveal, setReveal] = useState(false)

  const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    const trimmed = token.trim()
    if (!trimmed || busy) return
    onConnect(trimmed, remember)
  }

  return (
    <div className="login-shell">
      <div className="login-card glass">
        <div className="login-head">
          <img src={asset('brand/logo-96.png')} width={48} height={48} alt="" />
          <div>
            <p className="eyebrow">Samson Musyoka · Content admin</p>
            <h1>Sign in to edit the website</h1>
          </div>
        </div>

        <p className="login-lead">
          This admin publishes directly to{' '}
          <code>
            {REPO_OWNER}/{REPO_NAME}
          </code>
          . Sign in with a GitHub fine-grained token that can edit this one repository.
        </p>

        <ol className="login-steps">
          <li>
            Open GitHub → <strong>Settings → Developer settings → Personal access tokens → Fine-grained tokens</strong>{' '}
            and choose <strong>Generate new token</strong>.{' '}
            <a href={NEW_TOKEN_URL} target="_blank" rel="noreferrer noopener">
              Open token page ↗
            </a>
          </li>
          <li>
            <strong>Repository access:</strong> Only select repositories →{' '}
            <code>
              {REPO_OWNER}/{REPO_NAME}
            </code>
            .
          </li>
          <li>
            <strong>Repository permissions:</strong> Contents → <em>Read and write</em>. Optionally Actions →{' '}
            <em>Read-only</em> so the admin can show live deploy status.
          </li>
          <li>
            Generate the token (it starts with <code>github_pat_</code>), copy it, and paste it below.
          </li>
        </ol>

        <form onSubmit={handleSubmit} className="login-form">
          <div className="field">
            <label htmlFor="admin-token">GitHub fine-grained token</label>
            <div className="token-row">
              <input
                id="admin-token"
                type={reveal ? 'text' : 'password'}
                autoComplete="off"
                spellCheck={false}
                placeholder="github_pat_…"
                value={token}
                onChange={(event) => setToken(event.target.value)}
              />
              <button type="button" className="btn btn-ghost btn-sm" onClick={() => setReveal((value) => !value)}>
                {reveal ? 'Hide' : 'Show'}
              </button>
            </div>
          </div>

          <label className="check">
            <input
              type="checkbox"
              checked={remember}
              onChange={(event) => setRemember(event.target.checked)}
            />
            <span>Remember this token on this device (otherwise it is kept only for this browser session)</span>
          </label>

          {error ? (
            <p className="alert alert--error" role="alert">
              {error}
            </p>
          ) : null}

          <div className="login-actions">
            <button type="submit" className="btn btn-primary" disabled={busy || token.trim().length === 0}>
              {busy ? 'Connecting…' : 'Connect to GitHub'}
            </button>
            <a className="btn btn-ghost" href={SITE_URL}>
              Back to site
            </a>
          </div>
        </form>

        <p className="login-note">
          The token stays in this browser and is sent only to <code>api.github.com</code>. Use a token scoped to this
          repository with an expiry date. Content file:{' '}
          <a href={CONTENT_URL} target="_blank" rel="noreferrer noopener">
            content.json ↗
          </a>
        </p>
      </div>
    </div>
  )
}
