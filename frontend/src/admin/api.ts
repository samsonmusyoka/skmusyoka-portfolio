import type { SiteContent } from '../data/content'
import { API_BASE } from '../lib/api'
import type { AnnouncementDisplay, AnnouncementTone, AnnouncementType } from '../lib/announcements'

export class ApiError extends Error {
  status: number
  code?: string
  issues?: string[]
  fields?: Record<string, string>
  currentVersion?: number

  constructor(message: string, status: number, payload?: ApiErrorPayload) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.code = payload?.code
    this.issues = payload?.issues
    this.fields = payload?.fields
    this.currentVersion = payload?.currentVersion
  }
}

type ApiErrorPayload = {
  error?: string
  code?: string
  issues?: string[]
  fields?: Record<string, string>
  currentVersion?: number
}

type RequestOptions = { method?: string; body?: unknown; csrf?: string }

async function request<T>(path: string, options: RequestOptions = {}): Promise<T> {
  const headers: Record<string, string> = { Accept: 'application/json' }
  const init: RequestInit = {
    method: options.method ?? 'GET',
    headers,
    credentials: 'same-origin',
    cache: 'no-store',
  }
  if (options.body !== undefined) {
    headers['Content-Type'] = 'application/json'
    init.body = JSON.stringify(options.body)
  }
  if (options.csrf) headers['X-CSRF-Token'] = options.csrf

  let response: Response
  try {
    response = await fetch(`${API_BASE}${path}`, init)
  } catch {
    throw new ApiError('Could not reach the server. Check your connection and try again.', 0)
  }

  let payload: unknown = null
  try {
    payload = await response.json()
  } catch {
    // Non-JSON response (static host, proxy error page); handled below.
  }

  if (!response.ok) {
    const data = (payload ?? {}) as ApiErrorPayload
    let message =
      typeof data.error === 'string' && data.error
        ? data.error
        : `The server responded with ${response.status} ${response.statusText}.`
    if (response.status === 404 && (payload === null || typeof data.error !== 'string')) {
      message = `The admin API was not found at ${API_BASE}. Serve this site with PHP so the API is available.`
    }
    throw new ApiError(message, response.status, data)
  }

  if (payload === null || typeof payload !== 'object') {
    throw new ApiError('The server returned an unexpected response. Make sure the PHP API is deployed.', response.status)
  }

  return payload as T
}

export type AdminUser = { id: number; name: string; email: string; role: string }

export type SessionInfo = {
  ok: boolean
  authenticated: boolean
  user: AdminUser | null
  csrfToken: string
}

export type Revision = { version: number; note: string; savedBy: string; createdAt: string }

export type ContentSnapshot = {
  ok: boolean
  content: SiteContent
  version: number
  updatedAt: string
  updatedBy: string
  revisions: Revision[]
}

export type RevisionDetail = {
  version: number
  content: SiteContent
  note: string
  savedBy: string
  createdAt: string
}

export type InquiryStatus = 'new' | 'read' | 'replied' | 'archived'

export type Inquiry = {
  id: number
  name: string
  email: string
  phone: string
  company: string
  serviceInterest: string
  budgetRange: string
  message: string
  sourcePage: string
  status: InquiryStatus
  mailSent: boolean
  createdAt: string
}

export function fetchSession(): Promise<SessionInfo> {
  return request<SessionInfo>('/admin/session.php')
}

export function loginAdmin(
  email: string,
  password: string,
  csrf: string,
): Promise<{ ok: boolean; user: AdminUser; csrfToken: string }> {
  return request('/admin/login.php', { method: 'POST', body: { email, password }, csrf })
}

export function logoutAdmin(csrf: string): Promise<{ ok: boolean; csrfToken: string }> {
  return request('/admin/logout.php', { method: 'POST', body: {}, csrf })
}

export function fetchAdminContent(): Promise<ContentSnapshot> {
  return request<ContentSnapshot>('/admin/content.php')
}

export function fetchRevision(
  version: number,
): Promise<{ ok: boolean; revision: RevisionDetail }> {
  return request(`/admin/content.php?revision=${encodeURIComponent(String(version))}`)
}

export function saveAdminContent(
  content: SiteContent,
  version: number,
  note: string,
  csrf: string,
): Promise<ContentSnapshot> {
  return request<ContentSnapshot>('/admin/content.php', {
    method: 'PUT',
    body: { content, version, note },
    csrf,
  })
}

export function fetchInquiries(): Promise<{ ok: boolean; inquiries: Inquiry[] }> {
  return request('/admin/inquiries.php')
}

export function updateInquiryStatus(
  id: number,
  status: InquiryStatus,
  csrf: string,
): Promise<{ ok: boolean; inquiry: Inquiry | null }> {
  return request('/admin/inquiries.php', { method: 'PATCH', body: { id, status }, csrf })
}

export function deleteInquiry(id: number, csrf: string): Promise<{ ok: boolean; id: number }> {
  return request(`/admin/inquiries.php?id=${encodeURIComponent(String(id))}`, { method: 'DELETE', csrf })
}

export type AnnouncementStatus = 'draft' | 'scheduled' | 'live' | 'expired'

export type Announcement = {
  id: number
  title: string
  message: string
  type: AnnouncementType
  tone: AnnouncementTone
  display: AnnouncementDisplay
  startsAt: string
  endsAt: string | null
  updatedAt: string
  isPublished: boolean
  status: AnnouncementStatus
  createdAt: string | null
  createdBy: string
  updatedBy: string
}

export type AnnouncementInput = {
  title: string
  message: string
  type: AnnouncementType
  tone: AnnouncementTone
  display: AnnouncementDisplay
  startsAt: string
  endsAt: string | null
  isPublished: boolean
}

export function fetchAnnouncements(): Promise<{ ok: boolean; announcements: Announcement[]; now: string }> {
  return request('/admin/announcements.php')
}

export function createAnnouncement(
  input: AnnouncementInput,
  csrf: string,
): Promise<{ ok: boolean; announcement: Announcement }> {
  return request('/admin/announcements.php', { method: 'POST', body: input, csrf })
}

export function updateAnnouncement(
  id: number,
  input: AnnouncementInput,
  csrf: string,
): Promise<{ ok: boolean; announcement: Announcement }> {
  return request('/admin/announcements.php', { method: 'PUT', body: { id, ...input }, csrf })
}

export function deleteAnnouncement(id: number, csrf: string): Promise<{ ok: boolean; id: number }> {
  return request(`/admin/announcements.php?id=${encodeURIComponent(String(id))}`, { method: 'DELETE', csrf })
}

export type AdminAccount = AdminUser & {
  lastLoginAt: string | null
  createdAt: string | null
  isSelf: boolean
}

export function fetchAccount(): Promise<{ ok: boolean; user: AdminAccount }> {
  return request('/admin/account.php')
}

export function updateAccount(
  input: { name: string; email: string },
  csrf: string,
): Promise<{ ok: boolean; user: AdminAccount; csrfToken: string }> {
  return request('/admin/account.php', { method: 'PUT', body: input, csrf })
}

export function changePassword(
  input: { currentPassword: string; newPassword: string; confirmPassword: string },
  csrf: string,
): Promise<{ ok: boolean; message: string; csrfToken: string }> {
  return request('/admin/account.php', { method: 'POST', body: input, csrf })
}

export function fetchAccounts(): Promise<{ ok: boolean; accounts: AdminAccount[] }> {
  return request('/admin/accounts.php')
}

export function createAccount(
  input: { name: string; email: string; password: string; confirmPassword: string },
  csrf: string,
): Promise<{ ok: boolean; account: AdminAccount }> {
  return request('/admin/accounts.php', { method: 'POST', body: input, csrf })
}

export function deleteAccount(id: number, csrf: string): Promise<{ ok: boolean; id: number }> {
  return request(`/admin/accounts.php?id=${encodeURIComponent(String(id))}`, { method: 'DELETE', csrf })
}

export function describeError(error: unknown): string {
  if (error instanceof ApiError) return error.message
  if (error instanceof Error) return error.message
  return 'Something went wrong. Please try again.'
}
