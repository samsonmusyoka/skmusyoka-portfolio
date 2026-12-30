/** Public React site URL (the admin lives at `${SITE_URL}admin/`). */
export const SITE_URL = import.meta.env.BASE_URL

/** Server-rendered PHP admin (same accounts, case studies, insights, inquiries). */
export const PHP_ADMIN_URL = '/admin/'

/** One-time first-administrator setup screen of the PHP admin. */
export const SETUP_URL = '/admin/setup.php'

/** File bundled with the app as the default/fallback content document. */
export const DEFAULT_CONTENT_PATH = 'frontend/src/data/content.json'
