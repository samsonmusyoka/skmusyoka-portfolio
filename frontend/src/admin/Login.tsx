import { useState } from 'react'
import type { FormEvent } from 'react'
import { asset } from '../lib/asset'
import { PHP_ADMIN_URL, SETUP_URL, SITE_URL } from './config'

type LoginProps = {
  onLogin: (email: string, password: string) => void
  error: string | null
  busy: boolean
}

export function Login({ onLogin, error, busy }: LoginProps) {
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [reveal, setReveal] = useState(false)

  const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    const trimmedEmail = email.trim()
    if (!trimmedEmail || !password || busy) return
    onLogin(trimmedEmail, password)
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
          This admin edits the React portfolio (content, case studies, insights and contact details) and saves every
          change straight to the <strong>MySQL database</strong> through the PHP API. Changes are live on the site as
          soon as you publish.
        </p>

        <ol className="login-steps">
          <li>
            <strong>Same account as the PHP admin.</strong> Use the email address and password you created for{' '}
            <a href={PHP_ADMIN_URL}>/admin/</a>.
          </li>
          <li>
            <strong>First time on a new installation?</strong> Create the administrator at{' '}
            <a href={SETUP_URL}>/admin/setup.php</a> (or run <code>php scripts/create-admin.php</code> on the server),
            then come back here.
          </li>
          <li>
            <strong>Forgotten password?</strong> Reset it on the server with{' '}
            <code>php scripts/create-admin.php "Full Name" you@example.com "NewPassword123!"</code>.
          </li>
        </ol>

        <form onSubmit={handleSubmit} className="login-form">
          <div className="field">
            <label htmlFor="admin-email">Email address</label>
            <input
              id="admin-email"
              type="email"
              autoComplete="username"
              spellCheck={false}
              placeholder="admin@skmusyoka.in"
              value={email}
              onChange={(event) => setEmail(event.target.value)}
              autoFocus
            />
          </div>

          <div className="field">
            <label htmlFor="admin-password">Password</label>
            <div className="token-row">
              <input
                id="admin-password"
                type={reveal ? 'text' : 'password'}
                autoComplete="current-password"
                value={password}
                onChange={(event) => setPassword(event.target.value)}
              />
              <button type="button" className="btn btn-ghost btn-sm" onClick={() => setReveal((value) => !value)}>
                {reveal ? 'Hide' : 'Show'}
              </button>
            </div>
          </div>

          {error ? (
            <p className="alert alert--error" role="alert">
              <span>{error}</span>
            </p>
          ) : null}

          <div className="login-actions">
            <button type="submit" className="btn btn-primary" disabled={busy || email.trim().length === 0 || password.length === 0}>
              {busy ? 'Signing in…' : 'Sign in'}
            </button>
            <a className="btn btn-ghost" href={SITE_URL}>
              Back to site
            </a>
          </div>
        </form>

        <p className="login-note">
          Sessions are protected by an HttpOnly cookie and a per-session CSRF token, and five failed attempts lock the
          account for 15 minutes. Sign out when you finish on a shared computer.
        </p>
      </div>
    </div>
  )
}
