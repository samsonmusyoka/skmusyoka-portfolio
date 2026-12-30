export const REPO_OWNER = 'samsonmusyoka'
export const REPO_NAME = 'skmusyoka-portfolio'
export const REPO_BRANCH = 'main'
export const CONTENT_PATH = 'frontend/src/data/content.json'
export const WORKFLOW_FILE = 'pages.yml'

export const REPO_URL = `https://github.com/${REPO_OWNER}/${REPO_NAME}`
export const CONTENT_URL = `${REPO_URL}/blob/${REPO_BRANCH}/${CONTENT_PATH}`
export const ACTIONS_URL = `${REPO_URL}/actions/workflows/${WORKFLOW_FILE}`
export const NEW_TOKEN_URL = 'https://github.com/settings/personal-access-tokens/new'

export const SITE_URL = import.meta.env.BASE_URL
export const TOKEN_KEY = 'skm-admin-token'
