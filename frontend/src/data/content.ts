export type IconName =
  | 'cloud'
  | 'workflow'
  | 'systems'
  | 'container'
  | 'terminal'
  | 'code'
  | 'database'
  | 'api'
  | 'layers'
  | 'activity'
  | 'branch'
  | 'arrowRight'
  | 'arrowUpRight'
  | 'calendar'
  | 'mail'
  | 'pin'
  | 'sun'
  | 'moon'
  | 'menu'
  | 'close'
  | 'check'
  | 'spark'
  | 'clock'
  | 'linkedin'
  | 'github'
  | 'x'

export const brand = {
  name: 'Samson Musyoka',
  shortName: 'SK Musyoka',
  subBrand: 'CLOUD · AUTOMATION · ICT',
  role: 'Cloud Engineer, AWS Solutions Architect & n8n Automation Expert',
  base: 'Nairobi, Kenya → working worldwide',
  status: 'Available for 2026 Projects',
  promise:
    'I help SMEs and startups migrate to AWS, automate repetitive work with n8n, and build dependable digital systems — without enterprise overhead or jargon.',
  email: 'hello@skmusyoka.in',
  location: 'Nairobi, Kenya · GMT+3',
  responseTime: 'Replies within one business day',
  calendarUrl:
    import.meta.env.VITE_BOOKING_URL ||
    'mailto:hello@skmusyoka.in?subject=Book%20a%20free%20consultation',
  socials: {
    linkedin: 'https://www.linkedin.com/in/skmusyoka/',
    github: 'https://github.com/skmusyoka',
    x: 'https://x.com/skmusyoka_',
  },
} as const

export const navItems = [
  { label: 'Home', href: '#home' },
  { label: 'About', href: '#about' },
  { label: 'Case Studies', href: '#case-studies' },
  { label: 'Insights', href: '#insights' },
  { label: 'Contact', href: '#contact' },
] as const

export const techPills = ['AWS', 'n8n', 'Docker', 'Linux', 'APIs', 'MySQL'] as const

export const services: ReadonlyArray<{
  id: string
  title: string
  icon: IconName
  description: string
  outcomes: readonly string[]
}> = [
  {
    id: 'cloud-architecture',
    title: 'Cloud & AWS Architecture',
    icon: 'cloud',
    description:
      'AWS migrations, landing zones, backups and cost guardrails designed around uptime and business risk. You get a cloud environment your team can operate with confidence — and a bill that makes sense.',
    outcomes: ['Phased AWS migration with rollback plans', 'Backup, monitoring and cost controls'],
  },
  {
    id: 'n8n-automation',
    title: 'Automation with n8n',
    icon: 'workflow',
    description:
      'Self-hosted or cloud n8n workflows that connect the tools you already pay for. Every workflow is validated, observable and documented — and tied to hours saved or errors removed.',
    outcomes: ['Lead, invoice and onboarding workflows', 'Error handling, retries and human alerts'],
  },
  {
    id: 'ict-systems',
    title: 'ICT Systems & Support',
    icon: 'systems',
    description:
      'Technology audits, 12-month roadmaps, vendor decisions and hands-on support for growing teams that need senior engineering judgement without a full-time hire.',
    outcomes: ['Systems audit and practical roadmap', 'Security baselines and vendor oversight'],
  },
]

export const processSteps: ReadonlyArray<{
  number: string
  title: string
  description: string
}> = [
  {
    number: '01',
    title: 'Discover',
    description:
      'We map the business goal, current systems, risks, spend and the people who depend on them. You leave with a prioritised problem statement — not a sales deck.',
  },
  {
    number: '02',
    title: 'Design',
    description:
      'I turn the findings into a pragmatic architecture or automation plan with clear scope, trade-offs, costs and a rollback path.',
  },
  {
    number: '03',
    title: 'Automate',
    description:
      'Hands-on build in short, testable releases. Workflows and infrastructure are documented as they are created, with monitoring from day one.',
  },
  {
    number: '04',
    title: 'Operate',
    description:
      'We test failure scenarios, hand over runbooks and train your team. Then I stay available for reviews, tuning and the next priority.',
  },
]

export const caseStudies: ReadonlyArray<{
  id: string
  metricValue: number
  metricSuffix: string
  metricLabel: string
  headline: string
  client: string
  summary: string
  stack: readonly string[]
  problem: string
  architecture: readonly string[]
  result: readonly string[]
}> = [
  {
    id: 'invoice-automation',
    metricValue: 12,
    metricSuffix: ' hrs/week',
    metricLabel: 'saved on invoice handling',
    headline: '12 hrs/week saved on finance operations',
    client: 'Fintech startup · Nairobi',
    summary:
      'Manual invoice handling, status chasing and month-end reconciliation moved into a monitored n8n workflow with a human exception queue.',
    stack: ['n8n', 'PHP 8', 'MySQL', 'REST APIs', 'Docker'],
    problem:
      'Finance processed supplier invoices by hand across email, spreadsheets and WhatsApp. Approvals stalled, duplicate entries slipped in, and month-end close depended on one person’s memory.',
    architecture: [
      'An n8n workflow ingests invoice emails and webhooks, validates payloads, and writes normalised records to MySQL.',
      'Idempotency keys prevent duplicate processing; failed runs land in an exception queue with the original payload and a clear alert.',
      'A small PHP 8 operations view gives finance one place to approve, retry or escalate invoices.',
    ],
    result: [
      '12+ hours a week returned to the finance team.',
      'Month-end reconciliation now starts from a complete, auditable trail.',
      'Exceptions reach a person; routine invoices run without intervention.',
    ],
  },
  {
    id: 'aws-cost-reset',
    metricValue: 38,
    metricSuffix: '%',
    metricLabel: 'lower monthly AWS spend',
    headline: '38% lower AWS bill, with stronger recovery',
    client: 'Logistics SME · Mombasa & Nairobi',
    summary:
      'Right-sized compute, storage lifecycle policies, Savings Plans and tested backups cut cloud spend while improving recovery confidence.',
    stack: ['AWS', 'EC2', 'RDS', 'S3', 'CloudWatch', 'Terraform'],
    problem:
      'Three years of organic AWS growth left a bill nobody could explain, untested backups, and production and staging sharing one over-provisioned account.',
    architecture: [
      'A tagged multi-account landing zone separated production from staging with least-privilege IAM.',
      'Compute was right-sized against two weeks of CloudWatch metrics; steady workloads moved to Compute Savings Plans and S3 lifecycle rules retired stale data.',
      'RDS automated backups and cross-region S3 copies were paired with written restore runbooks and budget alarms.',
    ],
    result: [
      '38% reduction in the monthly AWS bill without reducing capacity.',
      'First tested, documented restore completed in under 40 minutes.',
      'Cost ownership moved to monthly tag-based reviews with budget alerts.',
    ],
  },
  {
    id: 'client-portal',
    metricValue: 45,
    metricSuffix: ' min',
    metricLabel: 'client onboarding, down from 4 days',
    headline: '4 days → 45 min client onboarding',
    client: 'Professional services firm · Nakuru',
    summary:
      'A secure PHP 8 + MySQL client portal and automated n8n onboarding sequence replaced email checklists, scattered documents and manual reminders.',
    stack: ['PHP 8', 'MySQL', 'n8n', 'REST APIs', 'Docker'],
    problem:
      'Every new client meant a long email thread to collect documents and approvals. Onboarding took up to four days, files lived in inboxes, and nobody knew what was still outstanding.',
    architecture: [
      'A role-based client portal gives each client a secure checklist, document upload and live status view.',
      'An n8n orchestration workflow creates the workspace, sends sequenced reminders and notifies the delivery lead when a step completes.',
      'Everything is containerised with Docker and backed by a MySQL schema designed for auditability.',
    ],
    result: [
      'Typical onboarding dropped from four days to about 45 minutes of staff effort.',
      'Documents are stored in one permissioned place instead of email attachments.',
      'Clients always know the next step, reducing status-check emails.',
    ],
  },
]

export const techStack: ReadonlyArray<{ name: string; icon: IconName }> = [
  { name: 'AWS', icon: 'cloud' },
  { name: 'n8n', icon: 'workflow' },
  { name: 'Docker', icon: 'container' },
  { name: 'Linux', icon: 'terminal' },
  { name: 'PHP 8', icon: 'code' },
  { name: 'MySQL', icon: 'database' },
  { name: 'Python', icon: 'code' },
  { name: 'REST APIs', icon: 'api' },
  { name: 'Terraform', icon: 'layers' },
  { name: 'CloudWatch', icon: 'activity' },
  { name: 'Git', icon: 'branch' },
  { name: 'PostgreSQL', icon: 'database' },
]

export const insights: ReadonlyArray<{
  id: string
  title: string
  category: string
  date: string
  dateTime: string
  readTime: string
  excerpt: string
  body: readonly string[]
}> = [
  {
    id: 'aws-migration-checklist',
    title: 'The 2026 AWS migration checklist for Kenyan SMEs',
    category: 'Cloud',
    date: 'Nov 18, 2026',
    dateTime: '2026-11-18',
    readTime: '8 min read',
    excerpt:
      'A phase-by-phase checklist covering workload inventory, landing-zone guardrails, migration waves, data-protection notes and the cost controls to set before the first invoice.',
    body: [
      'Most failed cloud migrations do not fail inside AWS. They fail before the first workload moves, because nobody agreed what “done” looks like. The fix is a short, explicit checklist that connects technical work to business risk.',
      'Start by inventorying every workload, its owner, its criticality and the people who depend on it. Rank each system by the cost of downtime, then move the lowest-risk workloads first so the team can practise its rollback and recovery procedures before touching revenue systems.',
      'Build a small landing zone before migrating anything: separate production and non-production accounts, multi-factor authentication, private subnets for databases, automated backups, budget alarms and a simple tagging standard. Guardrails make speed safe.',
      'Finally, treat the first AWS bill as a baseline, not an answer. Review usage monthly, right-size instances, use lifecycle rules for old data and keep a buffer for exchange-rate movement. Cloud cost control is an engineering habit, not a finance clean-up.',
    ],
  },
  {
    id: 'n8n-workflows-that-pay',
    title: 'Seven n8n workflows that pay for themselves in 30 days',
    category: 'Automation',
    date: 'Oct 07, 2026',
    dateTime: '2026-10-07',
    readTime: '6 min read',
    excerpt:
      'From lead capture and invoice processing to daily operations digests and customer onboarding — practical automations that remove repetitive work without adding fragile dependencies.',
    body: [
      'The best automation starts with a process that is already painful, repetitive and measurable. Before building anything, write down who does it, how long it takes and how often it breaks. That baseline is how you prove the workflow paid for itself.',
      'High-return candidates for most SMEs include lead capture into a CRM, invoice attachment processing, a daily operations digest, customer onboarding checklists and payment reconciliation. Each one has a clear trigger, a small number of steps and an obvious owner.',
      'Fragile workflows are usually caused by missing guardrails rather than bad tools. Make every run idempotent, validate data before calling downstream systems, alert a human when a step fails and store credentials in n8n’s credential store rather than in code.',
      'After two weeks in production, compare the new process with the baseline. Good automation does not just save minutes — it makes the process visible, consistent and auditable.',
    ],
  },
  {
    id: 'fractional-cto-signs',
    title: 'When does an SME need a fractional CTO?',
    category: 'Strategy',
    date: 'Sep 22, 2026',
    dateTime: '2026-09-22',
    readTime: '5 min read',
    excerpt:
      'Seven signs that technology has outgrown informal decision-making, what a fractional CTO actually does, and how a useful engagement is structured.',
    body: [
      'Many SMEs reach a point where technology stops being a supporting function. Sales depends on the website, operations depends on the CRM, and finance depends on integrations nobody fully understands. At that point, part-time technical leadership is often more useful than another developer.',
      'Watch for decisions made by whoever shouts loudest, software nobody uses, delivery estimates that keep slipping, reactive security, hiring without senior technical judgement and major platform bets made without an independent review.',
      'A useful fractional CTO engagement is deliberately lightweight: a fixed-scope audit covering infrastructure, applications, vendors, security and team capability, followed by a 12-month roadmap tied to business goals and a clear “not now” list.',
      'The goal is not to create a permanent committee. It is to leave you with clearer decisions, a prioritised roadmap and a team that can execute with less escalation.',
    ],
  },
]

export const projectTypes = [
  'AWS migration or architecture review',
  'n8n workflow automation',
  'ICT systems audit or roadmap',
  'Custom software or integration',
  'Not sure yet — let’s talk',
] as const
