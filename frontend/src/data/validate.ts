import { ICON_NAMES } from './icons'
import type { Copy } from './content'

export type AreaId =
  | 'content'
  | 'seo'
  | 'brand'
  | 'hero'
  | 'navigation'
  | 'services'
  | 'about'
  | 'process'
  | 'caseStudies'
  | 'stack'
  | 'insights'
  | 'contact'
  | 'footer'

export type ValidationIssue = { area: AreaId; message: string }

/** In-page anchors that exist in the app shell; nav links must point at one of them. */
export const SECTION_ANCHORS = ['#home', '#about', '#services', '#case-studies', '#insights', '#contact'] as const

const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/
const URL_RE = /^(https?:\/\/|mailto:)/i
const DATE_RE = /^\d{4}-\d{2}-\d{2}$/
const SLUG_RE = /^[a-z0-9]+(?:-[a-z0-9]+)*$/

type Obj = Record<string, unknown>
type FieldKind = 'text' | 'paragraph' | 'list'

const isObj = (v: unknown): v is Obj => typeof v === 'object' && v !== null && !Array.isArray(v)
const isText = (v: unknown): v is string => typeof v === 'string'
const isFilled = (v: unknown): v is string => typeof v === 'string' && v.trim().length > 0
const isFilledList = (v: unknown): v is string[] =>
  Array.isArray(v) && v.length > 0 && v.every(isFilled)

const ICONS: readonly string[] = ICON_NAMES

const COPY_FIELDS = {
  header: { cta: 'text' },
  hero: {
    ctaPrimary: 'text',
    ctaSecondary: 'text',
    scrollCue: 'text',
    sceneHint: 'text',
    stackLabel: 'text',
    stackStatus: 'text',
  },
  services: { eyebrow: 'text', title: 'text', lead: 'paragraph', aside: 'paragraph' },
  about: {
    eyebrow: 'text',
    title: 'text',
    lead: 'paragraph',
    noteStrong: 'text',
    noteParagraphs: 'list',
  },
  process: {
    eyebrow: 'text',
    title: 'text',
    lead: 'paragraph',
    aside: 'paragraph',
    stepPrefix: 'text',
  },
  caseStudies: {
    eyebrow: 'text',
    title: 'text',
    lead: 'paragraph',
    aside: 'paragraph',
    cardLink: 'text',
    dialogTag: 'text',
    problemHeading: 'text',
    architectureHeading: 'text',
    resultHeading: 'text',
    stackHeading: 'text',
    dialogCta: 'text',
  },
  marquee: { title: 'text', hint: 'text' },
  insights: {
    eyebrow: 'text',
    title: 'text',
    lead: 'paragraph',
    aside: 'paragraph',
    cardLink: 'text',
    practiceHeading: 'text',
    practiceBody: 'paragraph',
    practiceCta: 'text',
  },
  contact: {
    eyebrow: 'text',
    title: 'text',
    lead: 'paragraph',
    aside: 'paragraph',
    formTitle: 'text',
    formIntro: 'paragraph',
    nameLabel: 'text',
    emailLabel: 'text',
    companyLabel: 'text',
    companyOptional: 'text',
    projectTypeLabel: 'text',
    projectTypePlaceholder: 'text',
    messageLabel: 'text',
    namePlaceholder: 'text',
    emailPlaceholder: 'text',
    companyPlaceholder: 'text',
    messagePlaceholder: 'text',
    submitLabel: 'text',
    formNote: 'paragraph',
    panelTitle: 'text',
    panelIntro: 'paragraph',
    consultationLabel: 'text',
    consultationValue: 'text',
    emailItemLabel: 'text',
    emailItemHint: 'text',
    locationItemLabel: 'text',
    locationItemHint: 'text',
    panelFoot: 'text',
  },
  footer: { blurb: 'paragraph', exploreHeading: 'text', elsewhereHeading: 'text', rights: 'text' },
} satisfies { [K in keyof Copy]: Record<keyof Copy[K], FieldKind> }

const COPY_SECTION_AREA: Record<keyof Copy, AreaId> = {
  header: 'hero',
  hero: 'hero',
  services: 'services',
  about: 'about',
  process: 'process',
  caseStudies: 'caseStudies',
  marquee: 'stack',
  insights: 'insights',
  contact: 'contact',
  footer: 'footer',
}

/** Copy fields that may be left blank on purpose (the UI simply omits them). */
const OPTIONAL_COPY_FIELDS = new Set(['hero.scrollCue', 'hero.sceneHint', 'hero.stackStatus', 'marquee.hint'])

function humanize(field: string): string {
  return field.replace(/([A-Z])/g, ' $1').toLowerCase()
}

/**
 * Validates the whole content document before it is published from the admin.
 * Returns human-readable issues; an empty list means the content is safe to commit.
 */
export function validateContent(value: unknown): ValidationIssue[] {
  const issues: ValidationIssue[] = []
  const add = (area: AreaId, message: string) => {
    issues.push({ area, message })
  }

  if (!isObj(value)) {
    add('content', 'Content must be a JSON object.')
    return issues
  }

  validateSeo(value.seo, add)
  validateBrand(value.brand, add)
  validateNavigation(value.navItems, add)
  validateTechPills(value.techPills, add)
  validateServices(value.services, add)
  validateProcessSteps(value.processSteps, add)
  validateCaseStudies(value.caseStudies, add)
  validateTechStack(value.techStack, add)
  validateInsights(value.insights, add)
  validateProjectTypes(value.projectTypes, add)
  validateCopy(value.copy, add)

  return issues
}

function validateSeo(seo: unknown, add: (area: AreaId, message: string) => void) {
  if (!isObj(seo)) {
    add('seo', 'SEO settings are missing.')
    return
  }
  if (!isFilled(seo.title)) add('seo', 'SEO title is required.')
  else if (seo.title.length > 90) add('seo', 'SEO title should be 90 characters or fewer.')
  if (!isFilled(seo.description)) add('seo', 'SEO description is required.')
  else if (seo.description.length > 320) add('seo', 'SEO description should be 320 characters or fewer.')
}

function validateBrand(brand: unknown, add: (area: AreaId, message: string) => void) {
  if (!isObj(brand)) {
    add('brand', 'Brand details are missing.')
    return
  }
  const required: Array<[string, string]> = [
    ['name', 'Brand name'],
    ['shortName', 'Short name'],
    ['subBrand', 'Sub-brand line'],
    ['role', 'Role headline'],
    ['base', 'Location line'],
    ['status', 'Availability status'],
    ['promise', 'Hero introduction'],
    ['email', 'Contact email'],
    ['location', 'Location'],
    ['responseTime', 'Response time'],
  ]
  for (const [key, label] of required) {
    if (!isFilled(brand[key])) add('brand', `${label} is required.`)
  }
  if (isFilled(brand.email) && !EMAIL_RE.test(brand.email.trim())) {
    add('brand', 'Contact email must look like name@example.com.')
  }
  if (!isText(brand.bookingUrl)) add('brand', 'Booking URL must be text (leave it blank to use the email fallback).')
  else if (brand.bookingUrl.trim() && !URL_RE.test(brand.bookingUrl.trim())) {
    add('brand', 'Booking URL must start with https:// or mailto:.')
  }
  const socials = brand.socials
  if (!isObj(socials)) {
    add('brand', 'Social links are missing.')
    return
  }
  for (const [key, label] of [
    ['linkedin', 'LinkedIn URL'],
    ['github', 'GitHub URL'],
    ['x', 'X (Twitter) URL'],
  ] as const) {
    const url = socials[key]
    if (!isText(url)) add('brand', `${label} must be text (leave it blank to hide it).`)
    else if (url.trim() && !URL_RE.test(url.trim())) add('brand', `${label} must start with https://.`)
  }
}

function validateNavigation(navItems: unknown, add: (area: AreaId, message: string) => void) {
  if (!Array.isArray(navItems) || navItems.length === 0) {
    add('navigation', 'Add at least one navigation link.')
    return
  }
  if (navItems.length > 6) add('navigation', 'Keep the navigation to 6 links or fewer so it fits the header.')
  const seen = new Set<string>()
  navItems.forEach((item, index) => {
    const where = `Navigation link ${index + 1}`
    if (!isObj(item)) {
      add('navigation', `${where} is malformed.`)
      return
    }
    if (!isFilled(item.label)) add('navigation', `${where}: label is required.`)
    if (!isText(item.href) || !(SECTION_ANCHORS as readonly string[]).includes(item.href)) {
      add('navigation', `${where}: link must be one of ${SECTION_ANCHORS.join(', ')}.`)
    } else if (seen.has(item.href)) {
      add('navigation', `${where}: ${item.href} is already used by another link.`)
    } else {
      seen.add(item.href)
    }
  })
}

function validateTechPills(techPills: unknown, add: (area: AreaId, message: string) => void) {
  if (!Array.isArray(techPills)) {
    add('stack', 'Hero tech pills are missing.')
    return
  }
  if (techPills.length !== 6) {
    add('stack', 'Hero tech pills must be exactly 6 — the 3D scene orbits six nodes.')
  }
  const seen = new Set<string>()
  techPills.forEach((pill, index) => {
    if (!isFilled(pill)) add('stack', `Hero tech pill ${index + 1} is empty.`)
    else if (pill.length > 18) add('stack', `Hero tech pill “${pill}” is too long (18 characters max).`)
    else if (seen.has(pill)) add('stack', `Hero tech pill “${pill}” is duplicated.`)
    else seen.add(pill)
  })
}

function validateSlugId(
  item: Obj,
  where: string,
  area: AreaId,
  seen: Set<string>,
  add: (area: AreaId, message: string) => void,
) {
  if (!isFilled(item.id) || !SLUG_RE.test(item.id)) {
    add(area, `${where}: id must be lowercase words joined by hyphens (e.g. my-item).`)
  } else if (seen.has(item.id)) {
    add(area, `${where}: id “${item.id}” is used twice.`)
  } else {
    seen.add(item.id)
  }
}

function validateServices(services: unknown, add: (area: AreaId, message: string) => void) {
  if (!Array.isArray(services) || services.length === 0) {
    add('services', 'Add at least one service card.')
    return
  }
  if (services.length > 6) add('services', 'Keep services to 6 cards or fewer.')
  const ids = new Set<string>()
  services.forEach((service, index) => {
    const where = `Service ${index + 1}`
    if (!isObj(service)) {
      add('services', `${where} is malformed.`)
      return
    }
    validateSlugId(service, where, 'services', ids, add)
    if (!isFilled(service.title)) add('services', `${where}: title is required.`)
    if (!isText(service.icon) || !ICONS.includes(service.icon)) add('services', `${where}: choose an icon from the list.`)
    if (!isFilled(service.description)) add('services', `${where}: description is required.`)
    if (!isFilledList(service.outcomes)) add('services', `${where}: add at least one outcome and remove any empty ones.`)
    else if (service.outcomes.length > 6) add('services', `${where}: keep outcomes to 6 or fewer.`)
  })
}

function validateProcessSteps(steps: unknown, add: (area: AreaId, message: string) => void) {
  if (!Array.isArray(steps) || steps.length === 0) {
    add('process', 'Add at least one process step.')
    return
  }
  if (steps.length > 6) add('process', 'Keep the process to 6 steps or fewer.')
  const numbers = new Set<string>()
  steps.forEach((step, index) => {
    const where = `Process step ${index + 1}`
    if (!isObj(step)) {
      add('process', `${where} is malformed.`)
      return
    }
    if (!isFilled(step.number)) add('process', `${where}: step number is required (e.g. 01).`)
    else if (step.number.length > 4) add('process', `${where}: keep the step number short (4 characters max).`)
    else if (numbers.has(step.number)) add('process', `${where}: step number “${step.number}” is used twice.`)
    else numbers.add(step.number)
    if (!isFilled(step.title)) add('process', `${where}: title is required.`)
    if (!isFilled(step.description)) add('process', `${where}: description is required.`)
  })
}

function validateCaseStudies(caseStudies: unknown, add: (area: AreaId, message: string) => void) {
  if (!Array.isArray(caseStudies) || caseStudies.length === 0) {
    add('caseStudies', 'Add at least one case study.')
    return
  }
  if (caseStudies.length > 6) add('caseStudies', 'Keep case studies to 6 cards or fewer.')
  const ids = new Set<string>()
  caseStudies.forEach((study, index) => {
    const where = `Case study ${index + 1}`
    if (!isObj(study)) {
      add('caseStudies', `${where} is malformed.`)
      return
    }
    validateSlugId(study, where, 'caseStudies', ids, add)
    const metric = study.metricValue
    if (typeof metric !== 'number' || !Number.isFinite(metric) || metric < 0) {
      add('caseStudies', `${where}: metric number must be 0 or more.`)
    }
    if (!isText(study.metricSuffix)) add('caseStudies', `${where}: metric suffix must be text (it may be blank).`)
    if (!isFilled(study.metricLabel)) add('caseStudies', `${where}: metric label is required.`)
    if (!isFilled(study.headline)) add('caseStudies', `${where}: headline is required.`)
    if (!isFilled(study.client)) add('caseStudies', `${where}: client line is required.`)
    if (!isFilled(study.summary)) add('caseStudies', `${where}: summary is required.`)
    if (!isFilled(study.problem)) add('caseStudies', `${where}: the problem is required.`)
    if (!isFilledList(study.stack)) add('caseStudies', `${where}: add at least one stack tag and remove any empty ones.`)
    if (!isFilledList(study.architecture)) {
      add('caseStudies', `${where}: add at least one architecture point and remove any empty ones.`)
    }
    if (!isFilledList(study.result)) add('caseStudies', `${where}: add at least one result point and remove any empty ones.`)
  })
}

function validateTechStack(techStack: unknown, add: (area: AreaId, message: string) => void) {
  if (!Array.isArray(techStack) || techStack.length === 0) {
    add('stack', 'Add at least one tech stack item to the marquee.')
    return
  }
  if (techStack.length > 24) add('stack', 'Keep the marquee to 24 items or fewer.')
  const names = new Set<string>()
  techStack.forEach((tech, index) => {
    const where = `Tech stack item ${index + 1}`
    if (!isObj(tech)) {
      add('stack', `${where} is malformed.`)
      return
    }
    if (!isFilled(tech.name)) add('stack', `${where}: name is required.`)
    else if (names.has(tech.name.trim().toLowerCase())) add('stack', `${where}: name “${tech.name}” is used twice.`)
    else names.add(tech.name.trim().toLowerCase())
    if (!isText(tech.icon) || !ICONS.includes(tech.icon)) add('stack', `${where}: choose an icon from the list.`)
  })
}

function validateInsights(insights: unknown, add: (area: AreaId, message: string) => void) {
  if (!Array.isArray(insights) || insights.length === 0) {
    add('insights', 'Add at least one insight article.')
    return
  }
  if (insights.length > 6) add('insights', 'Keep insights to 6 cards or fewer.')
  const ids = new Set<string>()
  insights.forEach((article, index) => {
    const where = `Insight ${index + 1}`
    if (!isObj(article)) {
      add('insights', `${where} is malformed.`)
      return
    }
    validateSlugId(article, where, 'insights', ids, add)
    if (!isFilled(article.title)) add('insights', `${where}: title is required.`)
    if (!isFilled(article.category)) add('insights', `${where}: category is required.`)
    if (!isFilled(article.date)) add('insights', `${where}: display date is required (e.g. Nov 18, 2026).`)
    if (!isText(article.dateTime) || !DATE_RE.test(article.dateTime)) {
      add('insights', `${where}: machine date must be in YYYY-MM-DD format.`)
    }
    if (!isFilled(article.readTime)) add('insights', `${where}: read time is required.`)
    if (!isFilled(article.excerpt)) add('insights', `${where}: excerpt is required.`)
    if (!isFilledList(article.body)) add('insights', `${where}: add at least one paragraph and remove any empty ones.`)
  })
}

function validateProjectTypes(projectTypes: unknown, add: (area: AreaId, message: string) => void) {
  if (!Array.isArray(projectTypes) || projectTypes.length === 0) {
    add('contact', 'Add at least one project type to the contact form.')
    return
  }
  if (projectTypes.length > 10) add('contact', 'Keep project types to 10 options or fewer.')
  const seen = new Set<string>()
  projectTypes.forEach((type, index) => {
    if (!isFilled(type)) add('contact', `Project type ${index + 1} is empty.`)
    else if (seen.has(type.trim().toLowerCase())) add('contact', `Project type “${type}” is listed twice.`)
    else seen.add(type.trim().toLowerCase())
  })
}

function validateCopy(copy: unknown, add: (area: AreaId, message: string) => void) {
  if (!isObj(copy)) {
    add('content', 'The page copy section is missing.')
    return
  }
  for (const section of Object.keys(COPY_FIELDS) as Array<keyof Copy>) {
    const area = COPY_SECTION_AREA[section]
    const fields = COPY_FIELDS[section] as Record<string, FieldKind>
    const sectionValue = copy[section]
    if (!isObj(sectionValue)) {
      add(area, `Page copy › ${section}: section is missing.`)
      continue
    }
    for (const [field, kind] of Object.entries(fields)) {
      const value = sectionValue[field]
      const label = `Page copy › ${section} › ${humanize(field)}`
      if (kind === 'list') {
        if (!isFilledList(value)) add(area, `${label}: add at least one entry and remove any empty ones.`)
        continue
      }
      const optional = OPTIONAL_COPY_FIELDS.has(`${section}.${field}`)
      if (!isText(value)) add(area, `${label} must be text.`)
      else if (!optional && !value.trim()) add(area, `${label} is required.`)
    }
  }
}
