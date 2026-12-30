import { API_BASE } from '../lib/api'
import rawContent from './content.json'
import { ICON_NAMES } from './icons'
import type { IconName } from './icons'

export { ICON_NAMES }
export type { IconName }

export type Brand = {
  name: string
  shortName: string
  subBrand: string
  role: string
  base: string
  status: string
  promise: string
  email: string
  location: string
  responseTime: string
  bookingUrl: string
  socials: { linkedin: string; github: string; x: string }
}

export type NavItem = { label: string; href: string }

export type Service = {
  id: string
  title: string
  icon: string
  description: string
  outcomes: string[]
}

export type ProcessStep = {
  number: string
  title: string
  description: string
}

export type CaseStudy = {
  id: string
  metricValue: number
  metricSuffix: string
  metricLabel: string
  headline: string
  client: string
  summary: string
  stack: string[]
  problem: string
  architecture: string[]
  result: string[]
}

export type TechItem = { name: string; icon: string }

export type Insight = {
  id: string
  title: string
  category: string
  date: string
  dateTime: string
  readTime: string
  excerpt: string
  body: string[]
}

export type Seo = { title: string; description: string }

export type Copy = {
  header: { cta: string }
  hero: {
    ctaPrimary: string
    ctaSecondary: string
    scrollCue: string
    sceneHint: string
    stackLabel: string
    stackStatus: string
  }
  services: { eyebrow: string; title: string; lead: string; aside: string }
  about: {
    eyebrow: string
    title: string
    lead: string
    noteStrong: string
    noteParagraphs: string[]
  }
  process: {
    eyebrow: string
    title: string
    lead: string
    aside: string
    stepPrefix: string
  }
  caseStudies: {
    eyebrow: string
    title: string
    lead: string
    aside: string
    cardLink: string
    dialogTag: string
    problemHeading: string
    architectureHeading: string
    resultHeading: string
    stackHeading: string
    dialogCta: string
  }
  marquee: { title: string; hint: string }
  insights: {
    eyebrow: string
    title: string
    lead: string
    aside: string
    cardLink: string
    practiceHeading: string
    practiceBody: string
    practiceCta: string
  }
  contact: {
    eyebrow: string
    title: string
    lead: string
    aside: string
    formTitle: string
    formIntro: string
    nameLabel: string
    emailLabel: string
    companyLabel: string
    companyOptional: string
    projectTypeLabel: string
    projectTypePlaceholder: string
    messageLabel: string
    namePlaceholder: string
    emailPlaceholder: string
    companyPlaceholder: string
    messagePlaceholder: string
    submitLabel: string
    formNote: string
    panelTitle: string
    panelIntro: string
    consultationLabel: string
    consultationValue: string
    emailItemLabel: string
    emailItemHint: string
    locationItemLabel: string
    locationItemHint: string
    panelFoot: string
  }
  footer: {
    blurb: string
    exploreHeading: string
    elsewhereHeading: string
    rights: string
  }
}

export type SiteContent = {
  seo: Seo
  brand: Brand
  navItems: NavItem[]
  techPills: string[]
  services: Service[]
  processSteps: ProcessStep[]
  caseStudies: CaseStudy[]
  techStack: TechItem[]
  insights: Insight[]
  projectTypes: string[]
  copy: Copy
}

/**
 * content.json bundled with the app: the build-time default and the fallback
 * when the PHP API is unreachable. The live document is edited in the admin at
 * /app/admin/ and served from MySQL by GET /api/content.php. The assignment
 * below keeps the bundled copy structurally type-checked at build time.
 */
const bundled: SiteContent = rawContent

export type ContentSource = 'api' | 'bundled'

const ARRAY_KEYS = [
  'navItems',
  'techPills',
  'services',
  'processSteps',
  'caseStudies',
  'techStack',
  'insights',
  'projectTypes',
] as const
const OBJECT_KEYS = ['seo', 'brand', 'copy'] as const

function isPlainObject(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null && !Array.isArray(value)
}

/** Light shape check for content coming from the API; the server validates the rest. */
function isSiteContent(value: unknown): value is SiteContent {
  if (!isPlainObject(value)) return false
  for (const key of ARRAY_KEYS) {
    if (!Array.isArray(value[key])) return false
  }
  for (const key of OBJECT_KEYS) {
    if (!isPlainObject(value[key])) return false
  }
  const copy = value.copy as Record<string, unknown>
  return isPlainObject(copy.header) && isPlainObject(copy.hero) && isPlainObject(copy.contact)
}

function resolveCalendarUrl(brand: Brand): string {
  const booking = brand.bookingUrl.trim()
  if (booking) return booking
  const fromEnv = (import.meta.env.VITE_BOOKING_URL as string | undefined)?.trim()
  if (fromEnv) return fromEnv
  return `mailto:${brand.email}?subject=${encodeURIComponent('Book a free consultation')}`
}

function brandWithCalendar(brand: Brand): Brand & { calendarUrl: string } {
  return { ...brand, calendarUrl: resolveCalendarUrl(brand) }
}

// Live bindings: components read these during render, after loadSiteContent().
export let seo: Seo = bundled.seo
export let brand: Brand & { calendarUrl: string } = brandWithCalendar(bundled.brand)
export let navItems: NavItem[] = bundled.navItems
export let techPills: string[] = bundled.techPills
export let services: Service[] = bundled.services
export let processSteps: ProcessStep[] = bundled.processSteps
export let caseStudies: CaseStudy[] = bundled.caseStudies
export let techStack: TechItem[] = bundled.techStack
export let insights: Insight[] = bundled.insights
export let projectTypes: string[] = bundled.projectTypes
export let copy: Copy = bundled.copy
export let contentSource: ContentSource = 'bundled'

/**
 * Fetch the published content from the PHP API and apply it to the exported
 * bindings. Falls back silently to the bundled document when the API is not
 * reachable. Call this once before rendering the app.
 */
export async function loadSiteContent(): Promise<ContentSource> {
  try {
    const response = await fetch(`${API_BASE}/content.php`, {
      headers: { Accept: 'application/json' },
      cache: 'no-cache',
    })
    if (!response.ok) return contentSource
    const data: unknown = await response.json()
    if (!isSiteContent(data)) return contentSource

    seo = data.seo
    brand = brandWithCalendar(data.brand)
    navItems = data.navItems
    techPills = data.techPills
    services = data.services
    processSteps = data.processSteps
    caseStudies = data.caseStudies
    techStack = data.techStack
    insights = data.insights
    projectTypes = data.projectTypes
    copy = data.copy
    contentSource = 'api'
  } catch {
    // API unreachable — keep the bundled content so the page still renders.
  }
  return contentSource
}
