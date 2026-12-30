import { useState } from 'react'
import { ApiError, changePassword, createAccount, deleteAccount, describeError, updateAccount } from '../api'
import type { AdminAccount, AdminUser } from '../api'
import { Panel } from '../fields'
import type { TabNotice } from './InquiriesTab'

type AccountTabProps = {
  csrf: string
  user: AdminUser
  accounts: AdminAccount[] | null
  accountsError: string | null
  onRefreshAccounts: () => Promise<void>
  onUserChanged: (user: AdminUser) => void
  onCsrfChanged: (csrf: string) => void
  notify: (notice: TabNotice) => void
}

type FieldErrors = Record<string, string>

function formatWhen(iso: string | null): string {
  if (!iso) return 'never'
  const date = new Date(iso)
  if (Number.isNaN(date.getTime())) return iso
  return date.toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' })
}

function fieldMessages(error: unknown): FieldErrors | null {
  if (error instanceof ApiError && error.fields && Object.keys(error.fields).length > 0) {
    return error.fields
  }
  return null
}

export function AccountTab({
  csrf,
  user,
  accounts,
  accountsError,
  onRefreshAccounts,
  onUserChanged,
  onCsrfChanged,
  notify,
}: AccountTabProps) {
  const [name, setName] = useState(user.name)
  const [email, setEmail] = useState(user.email)
  const [profileFields, setProfileFields] = useState<FieldErrors>({})
  const [profileError, setProfileError] = useState<string | null>(null)
  const [profileBusy, setProfileBusy] = useState(false)

  const [currentPassword, setCurrentPassword] = useState('')
  const [newPassword, setNewPassword] = useState('')
  const [confirmPassword, setConfirmPassword] = useState('')
  const [passwordFields, setPasswordFields] = useState<FieldErrors>({})
  const [passwordError, setPasswordError] = useState<string | null>(null)
  const [passwordBusy, setPasswordBusy] = useState(false)

  const [newName, setNewName] = useState('')
  const [newEmail, setNewEmail] = useState('')
  const [newPasswordValue, setNewPasswordValue] = useState('')
  const [newConfirm, setNewConfirm] = useState('')
  const [createFields, setCreateFields] = useState<FieldErrors>({})
  const [createError, setCreateError] = useState<string | null>(null)
  const [createBusy, setCreateBusy] = useState(false)
  const [busyId, setBusyId] = useState<number | null>(null)
  const [confirmId, setConfirmId] = useState<number | null>(null)

  const self = accounts?.find((item) => item.isSelf) ?? null

  const saveProfile = async () => {
    if (profileBusy) return
    setProfileBusy(true)
    setProfileFields({})
    setProfileError(null)
    try {
      const result = await updateAccount({ name: name.trim(), email: email.trim() }, csrf)
      onUserChanged(result.user)
      if (typeof result.csrfToken === 'string') onCsrfChanged(result.csrfToken)
      setName(result.user.name)
      setEmail(result.user.email)
      await onRefreshAccounts()
      notify({ kind: 'success', title: 'Profile updated', detail: `You now sign in as ${result.user.email}.` })
    } catch (err) {
      const messages = fieldMessages(err)
      if (messages) {
        setProfileFields(messages)
        setProfileError('Fix the highlighted fields.')
      } else {
        setProfileError(describeError(err))
      }
    } finally {
      setProfileBusy(false)
    }
  }

  const savePassword = async () => {
    if (passwordBusy) return
    setPasswordBusy(true)
    setPasswordFields({})
    setPasswordError(null)
    try {
      const result = await changePassword({ currentPassword, newPassword, confirmPassword }, csrf)
      if (typeof result.csrfToken === 'string') onCsrfChanged(result.csrfToken)
      setCurrentPassword('')
      setNewPassword('')
      setConfirmPassword('')
      notify({ kind: 'success', title: 'Password updated', detail: 'Use your new password the next time you sign in.' })
    } catch (err) {
      const messages = fieldMessages(err)
      if (messages) {
        setPasswordFields(messages)
        setPasswordError('Fix the highlighted fields.')
      } else {
        setPasswordError(describeError(err))
      }
    } finally {
      setPasswordBusy(false)
    }
  }

  const addAccount = async () => {
    if (createBusy) return
    setCreateBusy(true)
    setCreateFields({})
    setCreateError(null)
    try {
      const result = await createAccount(
        { name: newName.trim(), email: newEmail.trim(), password: newPasswordValue, confirmPassword: newConfirm },
        csrf,
      )
      setNewName('')
      setNewEmail('')
      setNewPasswordValue('')
      setNewConfirm('')
      await onRefreshAccounts()
      notify({
        kind: 'success',
        title: 'Administrator added',
        detail: `${result.account.name} can now sign in as ${result.account.email}.`,
      })
    } catch (err) {
      const messages = fieldMessages(err)
      if (messages) {
        setCreateFields(messages)
        setCreateError('Fix the highlighted fields.')
      } else {
        setCreateError(describeError(err))
      }
    } finally {
      setCreateBusy(false)
    }
  }

  const removeAccount = async (account: AdminAccount) => {
    if (busyId !== null) return
    if (confirmId !== account.id) {
      setConfirmId(account.id)
      return
    }
    setBusyId(account.id)
    try {
      await deleteAccount(account.id, csrf)
      setConfirmId(null)
      await onRefreshAccounts()
      notify({
        kind: 'success',
        title: 'Administrator removed',
        detail: `${account.name} (${account.email}) can no longer sign in.`,
      })
    } catch (err) {
      notify({ kind: 'error', title: 'Delete failed', detail: describeError(err) })
    } finally {
      setBusyId(null)
    }
  }

  return (
    <>
      <Panel
        title="My account"
        description="The name and email address you sign in with. Your email is your username and works for both /app/admin/ and the PHP admin at /admin/."
      >
        <form
          className="account-form"
          aria-label="My account"
          onSubmit={(event) => {
            event.preventDefault()
            void saveProfile()
          }}
        >
          {profileError ? (
            <p className="alert alert--error" role="alert">
              {profileError}
            </p>
          ) : null}
          <div className="grid-2">
            <div className="field">
              <label htmlFor="account-name">Full name</label>
              <input
                id="account-name"
                type="text"
                maxLength={120}
                autoComplete="name"
                value={name}
                onChange={(event) => setName(event.target.value)}
              />
              {profileFields.name ? (
                <p className="field__error" role="alert">
                  {profileFields.name}
                </p>
              ) : null}
            </div>
            <div className="field">
              <label htmlFor="account-email">Email address (username)</label>
              <input
                id="account-email"
                type="email"
                maxLength={190}
                autoComplete="username"
                value={email}
                onChange={(event) => setEmail(event.target.value)}
              />
              {profileFields.email ? (
                <p className="field__error" role="alert">
                  {profileFields.email}
                </p>
              ) : (
                <p className="field__hint">You will use this email the next time you sign in.</p>
              )}
            </div>
          </div>
          {self ? (
            <p className="inquiry-facts">
              Role: {self.role} · account created {formatWhen(self.createdAt)} · last sign-in {formatWhen(self.lastLoginAt)}
            </p>
          ) : null}
          <div className="account-actions">
            <button type="submit" className="btn btn-primary btn-sm" disabled={profileBusy}>
              {profileBusy ? 'Saving…' : 'Save profile'}
            </button>
          </div>
        </form>
      </Panel>

      <Panel
        title="Change password"
        description="Use at least 12 characters with a letter and a number. You stay signed in on this device after changing it."
      >
        <form
          className="account-form"
          aria-label="Change password"
          onSubmit={(event) => {
            event.preventDefault()
            void savePassword()
          }}
        >
          {passwordError ? (
            <p className="alert alert--error" role="alert">
              {passwordError}
            </p>
          ) : null}
          <div className="field">
            <label htmlFor="account-current-password">Current password</label>
            <input
              id="account-current-password"
              type="password"
              autoComplete="current-password"
              value={currentPassword}
              onChange={(event) => setCurrentPassword(event.target.value)}
            />
            {passwordFields.currentPassword ? (
              <p className="field__error" role="alert">
                {passwordFields.currentPassword}
              </p>
            ) : null}
          </div>
          <div className="grid-2">
            <div className="field">
              <label htmlFor="account-new-password">New password</label>
              <input
                id="account-new-password"
                type="password"
                autoComplete="new-password"
                value={newPassword}
                onChange={(event) => setNewPassword(event.target.value)}
              />
              {passwordFields.newPassword ? (
                <p className="field__error" role="alert">
                  {passwordFields.newPassword}
                </p>
              ) : (
                <p className="field__hint">12+ characters, with a letter and a number.</p>
              )}
            </div>
            <div className="field">
              <label htmlFor="account-confirm-password">Confirm new password</label>
              <input
                id="account-confirm-password"
                type="password"
                autoComplete="new-password"
                value={confirmPassword}
                onChange={(event) => setConfirmPassword(event.target.value)}
              />
              {passwordFields.confirmPassword ? (
                <p className="field__error" role="alert">
                  {passwordFields.confirmPassword}
                </p>
              ) : null}
            </div>
          </div>
          <div className="account-actions">
            <button type="submit" className="btn btn-primary btn-sm" disabled={passwordBusy}>
              {passwordBusy ? 'Updating…' : 'Update password'}
            </button>
          </div>
        </form>
      </Panel>

      <Panel
        title="Administrator accounts"
        description="Everyone who can sign in to /app/admin/ and /admin/. Add an account for a collaborator or remove one you no longer need — removed accounts are signed out immediately."
      >
        {accountsError ? (
          <div className="alert alert--error" role="alert">
            <div>
              <strong>Accounts could not be loaded.</strong> {accountsError}
            </div>
            <button type="button" className="btn btn-ghost btn-sm" onClick={() => void onRefreshAccounts()}>
              Retry
            </button>
          </div>
        ) : null}

        {accounts === null && !accountsError ? (
          <p className="inquiry-empty">
            <span className="spinner" aria-hidden="true" /> Loading accounts…
          </p>
        ) : null}

        {accounts !== null ? (
          <div className="inquiry-list">
            {accounts.map((account) => {
              const busy = busyId === account.id
              return (
                <article key={account.id} className="item-card account-card">
                  <div className="item-card__head">
                    <div>
                      <h3>{account.name}</h3>
                      <span className="inquiry-meta">{account.email}</span>
                    </div>
                    {account.isSelf ? <span className="pill inquiry-pill inquiry-pill--replied">You</span> : null}
                  </div>
                  <div className="item-card__body">
                    <p className="inquiry-facts">
                      Role: {account.role} · created {formatWhen(account.createdAt)} · last sign-in {formatWhen(account.lastLoginAt)}
                    </p>
                    <div className="row-tools">
                      <button
                        type="button"
                        className="tool-btn tool-btn--danger"
                        disabled={account.isSelf || busy}
                        title={account.isSelf ? 'You cannot delete the account you are signed in with.' : undefined}
                        onClick={() => void removeAccount(account)}
                        onBlur={() => {
                          if (confirmId === account.id) setConfirmId(null)
                        }}
                      >
                        {account.isSelf
                          ? 'Signed in'
                          : confirmId === account.id
                            ? 'Click again to delete'
                            : 'Delete'}
                      </button>
                    </div>
                  </div>
                </article>
              )
            })}
          </div>
        ) : null}

        <form
          className="account-form account-form--new"
          aria-label="Add administrator"
          onSubmit={(event) => {
            event.preventDefault()
            void addAccount()
          }}
        >
          <h3>Add an administrator</h3>
          {createError ? (
            <p className="alert alert--error" role="alert">
              {createError}
            </p>
          ) : null}
          <div className="grid-2">
            <div className="field">
              <label htmlFor="new-admin-name">Full name</label>
              <input
                id="new-admin-name"
                type="text"
                maxLength={120}
                autoComplete="off"
                value={newName}
                onChange={(event) => setNewName(event.target.value)}
              />
              {createFields.name ? (
                <p className="field__error" role="alert">
                  {createFields.name}
                </p>
              ) : null}
            </div>
            <div className="field">
              <label htmlFor="new-admin-email">Email address (username)</label>
              <input
                id="new-admin-email"
                type="email"
                maxLength={190}
                autoComplete="off"
                value={newEmail}
                onChange={(event) => setNewEmail(event.target.value)}
              />
              {createFields.email ? (
                <p className="field__error" role="alert">
                  {createFields.email}
                </p>
              ) : null}
            </div>
          </div>
          <div className="grid-2">
            <div className="field">
              <label htmlFor="new-admin-password">Password</label>
              <input
                id="new-admin-password"
                type="password"
                autoComplete="new-password"
                value={newPasswordValue}
                onChange={(event) => setNewPasswordValue(event.target.value)}
              />
              {createFields.password ? (
                <p className="field__error" role="alert">
                  {createFields.password}
                </p>
              ) : (
                <p className="field__hint">12+ characters, with a letter and a number.</p>
              )}
            </div>
            <div className="field">
              <label htmlFor="new-admin-confirm">Confirm password</label>
              <input
                id="new-admin-confirm"
                type="password"
                autoComplete="new-password"
                value={newConfirm}
                onChange={(event) => setNewConfirm(event.target.value)}
              />
              {createFields.confirmPassword ? (
                <p className="field__error" role="alert">
                  {createFields.confirmPassword}
                </p>
              ) : null}
            </div>
          </div>
          <div className="account-actions">
            <button type="submit" className="btn btn-primary btn-sm" disabled={createBusy}>
              {createBusy ? 'Creating…' : 'Create administrator'}
            </button>
          </div>
        </form>
      </Panel>
    </>
  )
}
