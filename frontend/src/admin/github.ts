import { CONTENT_PATH, REPO_BRANCH, REPO_NAME, REPO_OWNER, WORKFLOW_FILE } from './config'

const API = 'https://api.github.com'

export class GitHubError extends Error {
  status: number

  constructor(message: string, status: number) {
    super(message)
    this.name = 'GitHubError'
    this.status = status
  }
}

type RequestOptions = { method?: string; body?: unknown }

async function request<T>(token: string, path: string, options: RequestOptions = {}): Promise<T> {
  const headers: Record<string, string> = {
    Accept: 'application/vnd.github+json',
    'X-GitHub-Api-Version': '2022-11-28',
    Authorization: `Bearer ${token}`,
  }
  const init: RequestInit = { method: options.method ?? 'GET', headers }
  if (options.body !== undefined) {
    headers['Content-Type'] = 'application/json'
    init.body = JSON.stringify(options.body)
  }

  let response: Response
  try {
    response = await fetch(`${API}${path}`, init)
  } catch {
    throw new GitHubError('Could not reach api.github.com. Check your connection and try again.', 0)
  }

  if (!response.ok) {
    let message = `GitHub responded with ${response.status} ${response.statusText}.`
    try {
      const data = (await response.json()) as { message?: string }
      if (data && typeof data.message === 'string' && data.message) message = data.message
    } catch {
      // keep the status-based message
    }
    throw new GitHubError(message, response.status)
  }

  return (await response.json()) as T
}

function encodeBase64Utf8(text: string): string {
  const bytes = new TextEncoder().encode(text)
  let binary = ''
  const chunk = 0x8000
  for (let index = 0; index < bytes.length; index += chunk) {
    binary += String.fromCharCode(...bytes.subarray(index, index + chunk))
  }
  return btoa(binary)
}

function decodeBase64Utf8(base64: string): string {
  const binary = atob(base64.replace(/\s+/g, ''))
  const bytes = new Uint8Array(binary.length)
  for (let index = 0; index < binary.length; index += 1) bytes[index] = binary.charCodeAt(index)
  return new TextDecoder().decode(bytes)
}

export type RepoInfo = {
  full_name: string
  html_url: string
  private: boolean
  default_branch: string
}

export function fetchRepo(token: string): Promise<RepoInfo> {
  return request<RepoInfo>(token, `/repos/${REPO_OWNER}/${REPO_NAME}`)
}

export type ContentFile = { sha: string; text: string }

type ContentResponse = { sha?: string; content?: string; encoding?: string; type?: string }

export async function fetchContentFile(token: string): Promise<ContentFile> {
  const data = await request<ContentResponse>(
    token,
    `/repos/${REPO_OWNER}/${REPO_NAME}/contents/${CONTENT_PATH}?ref=${encodeURIComponent(REPO_BRANCH)}`,
  )
  if (typeof data.sha !== 'string' || typeof data.content !== 'string') {
    throw new GitHubError(`GitHub did not return the contents of ${CONTENT_PATH}.`, 0)
  }
  return { sha: data.sha, text: decodeBase64Utf8(data.content) }
}

export type CommitResult = { commitSha: string; commitUrl: string; fileSha: string }

export async function commitContentFile(
  token: string,
  text: string,
  sha: string,
  message: string,
): Promise<CommitResult> {
  const data = await request<{
    content: { sha: string }
    commit: { sha: string; html_url: string }
  }>(token, `/repos/${REPO_OWNER}/${REPO_NAME}/contents/${CONTENT_PATH}`, {
    method: 'PUT',
    body: { message, content: encodeBase64Utf8(text), sha, branch: REPO_BRANCH },
  })
  return { commitSha: data.commit.sha, commitUrl: data.commit.html_url, fileSha: data.content.sha }
}

export type DeployRun = { status: string; conclusion: string | null; htmlUrl: string }

type WorkflowRunsResponse = {
  workflow_runs?: Array<{ status: string; conclusion: string | null; html_url: string; head_sha: string }>
}

/** Returns the Pages workflow run for a commit, or null when it is not visible (e.g. token lacks Actions read). */
export async function fetchDeployRun(token: string, commitSha: string): Promise<DeployRun | null> {
  try {
    const data = await request<WorkflowRunsResponse>(
      token,
      `/repos/${REPO_OWNER}/${REPO_NAME}/actions/workflows/${WORKFLOW_FILE}/runs?head_sha=${commitSha}&per_page=5`,
    )
    const run = data.workflow_runs?.find((item) => item.head_sha === commitSha)
    if (!run) return null
    return { status: run.status, conclusion: run.conclusion, htmlUrl: run.html_url }
  } catch {
    return null
  }
}

export function describeError(error: unknown): string {
  if (error instanceof GitHubError) return error.message
  if (error instanceof Error) return error.message
  return 'Something went wrong. Please try again.'
}
