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
 * content.json is the single source of truth edited by the admin at /admin/.
 * This assignment is type-checked at build time, so a malformed commit fails the
 * Pages build and the previously deployed site stays live.
 */
const content: SiteContent = rawContent

function resolveCalendarUrl(brand: Brand): string {
  const booking = brand.bookingUrl.trim()
  if (booking) return booking
  const fromEnv = (import.meta.env.VITE_BOOKING_URL as string | undefined)?.trim()
  if (fromEnv) return fromEnv
  return `mailto:${brand.email}?subject=${encodeURIComponent('Book a free consultation')}`
}

export const seo = content.seo
export const brand = { ...content.brand, calendarUrl: resolveCalendarUrl(content.brand) }
export const navItems = content.navItems
export const techPills = content.techPills
export const services = content.services
export const processSteps = content.processSteps
export const caseStudies = content.caseStudies
export const techStack = content.techStack
export const insights = content.insights
export const projectTypes = content.projectTypes
export const copy = content.copy
