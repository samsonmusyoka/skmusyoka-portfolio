<?php
/**
 * Curated fallback content.
 *
 * Used only when MySQL is unreachable so the public site still renders cleanly
 * (for example during a quick local preview). The database is the source of
 * truth once database.sql has been imported.
 */
declare(strict_types=1);

$postAwsChecklist = <<<'MD'
## Why Kenyan SMEs are moving to AWS

For most small and mid-sized businesses, the server in the back office worked fine — until it didn't. A failed disk, a power outage, or a sudden surge in orders can take down email, accounting, and customer-facing systems at the worst possible moment. Cloud infrastructure removes the single point of failure, but only when the migration is planned properly.

This checklist is the same framework I use with SMEs that want the reliability of AWS without inheriting an unpredictable bill.

## Phase 1 — Assess before you move

- **Inventory every workload.** List applications, databases, file shares, scheduled jobs, and the people who depend on them. Note operating systems, versions, and licensing.
- **Classify by criticality.** Separate "must stay online" systems from tools that can tolerate a short maintenance window.
- **Map data flows.** Identify which systems exchange customer, payment, or health data, and where that data is allowed to live.
- **Estimate the current cost.** Include hardware refresh, power, internet, backups, and the hours spent maintaining servers. This becomes your comparison baseline.

## Phase 2 — Design a small, safe landing zone

You do not need an enterprise-grade platform on day one, but you do need guardrails:

1. **Accounts and identity:** separate production from non-production, enable multi-factor authentication, and avoid using the root account for daily work.
2. **Network:** a VPC with public subnets for load balancers and private subnets for application servers and databases. No database should be reachable from the internet.
3. **Backups and recovery:** turn on automated backups, copy critical data to a separate storage bucket or account, and write down your recovery time objective (RTO) and recovery point objective (RPO).
4. **Monitoring and budgets:** CloudWatch alarms for disk, CPU, and error rates; AWS Budgets alerts before spend surprises you.
5. **Tagging:** a simple `Project`, `Environment`, and `Owner` tag on every resource makes cost reporting possible later.

## Phase 3 — Migrate in waves

Move the lowest-risk workload first. A typical sequence for an SME looks like this:

- Static websites and file archives to Amazon S3 and CloudFront.
- Internal tools and staging environments to EC2 or containers.
- Databases to Amazon RDS with a tested restore procedure.
- Business-critical applications last, after the team has practised the runbooks.

For each wave, define a rollback plan, a test script, and an owner. "Lift and shift" is not a dirty phrase — it is often the fastest route to stability. You can modernise after you are safely in the cloud.

## Phase 4 — Optimise continuously

The first bill is a baseline, not a final answer. Review costs monthly, right-size instances, buy Savings Plans for steady workloads, and use S3 lifecycle rules for old files. Schedule a quarterly review of who still needs access to what.

## Kenya-specific considerations

- **Data protection:** the Kenya Data Protection Act 2019 applies to personal data wherever it is processed. Know your lawful basis, minimise what you collect, and document where data is stored.
- **Region choice:** pick a region based on latency, service availability, and any contractual data-residency requirements. Confirm current AWS region and edge availability before you commit to an architecture.
- **Currency:** AWS bills in USD. Budget for exchange-rate movement and keep a small buffer in your monthly forecast.
- **Connectivity:** design for intermittent links. Queue writes locally where practical, and monitor your ISP from outside your network.

## The one-page checklist

- [ ] Workload inventory and criticality ranking complete
- [ ] Current-cost baseline documented
- [ ] Separate AWS accounts and MFA enabled
- [ ] Private subnets for databases and internal services
- [ ] Backups tested with a real restore
- [ ] Budgets, alarms, and tagging in place
- [ ] Rollback plan for each migration wave
- [ ] Data-protection notes reviewed

If you want a second opinion on your plan, [book a free consultation](/contact#contact-form) and bring your current setup — we will map the first three moves together.
MD;

$postN8n = <<<'MD'
## What n8n actually does

n8n is a source-available workflow automation platform. You describe a process as a visual chain of triggers and steps, and n8n runs it on a schedule, on a webhook, or when something changes in one of your tools. Unlike purely hosted automation tools, n8n can be self-hosted, which keeps sensitive business data inside your own infrastructure.

For an SME, that means you can connect the apps you already pay for — email, spreadsheets, accounting, CRM, WhatsApp Business, or an internal database — without paying a developer for every small change.

## Self-hosted or cloud?

| Factor | Self-hosted (Docker) | n8n Cloud |
| --- | --- | --- |
| Data location | Your server or VPC | n8n-managed |
| Monthly cost | Server + your time | Subscription per active workflow |
| Custom code | Full access | Full access |
| Maintenance | You patch and back up | Handled for you |

A common pattern for Kenyan SMEs is a small self-hosted instance on AWS or a reliable VPS, behind HTTPS, with a managed PostgreSQL database. Start with the community edition; upgrade only when you need advanced features.

## Five automations that pay for themselves quickly

1. **Lead capture to CRM.** A website form or WhatsApp enquiry creates a contact, tags the source, and pings the sales owner.
2. **Invoice and receipt processing.** Email attachments are parsed, filed in cloud storage, and logged in a spreadsheet or accounting system for review.
3. **Daily operations digest.** Each morning, n8n pulls sales, support, and stock numbers and sends one clean summary to the leadership team.
4. **Customer onboarding.** After a deal is marked won, n8n creates the project folder, sends the welcome sequence, and schedules the kick-off reminder.
5. **Payment reconciliation.** Successful payment webhooks update the order record and notify finance when an amount does not match.

## Design principles that prevent fragile workflows

- **Make every run idempotent.** If a webhook arrives twice, the workflow should not create two invoices. Check for an existing record before writing.
- **Validate at the edge.** Check required fields and formats before calling downstream systems.
- **Fail loudly, recover gracefully.** Add an error branch that alerts a human and stores the payload for a retry.
- **Keep credentials in n8n's credential store.** Never hard-code API keys in a Code node.
- **Version your workflows.** Export JSON after every significant change and keep it in Git.

## A minimal self-hosted setup

```yaml
services:
  n8n:
    image: docker.n8n.io/n8nio/n8n:latest
    restart: unless-stopped
    ports:
      - "127.0.0.1:5678:5678"
    environment:
      - N8N_HOST=automation.example.com
      - WEBHOOK_URL=https://automation.example.com/
      - N8N_ENCRYPTION_KEY=${N8N_ENCRYPTION_KEY}
      - DB_TYPE=postgresdb
      - DB_POSTGRESDB_HOST=postgres
      - DB_POSTGRESDB_DATABASE=n8n
      - DB_POSTGRESDB_USER=n8n
      - DB_POSTGRESDB_PASSWORD=${POSTGRES_PASSWORD}
    volumes:
      - n8n_data:/home/node/.n8n
    depends_on:
      - postgres
```

Put a reverse proxy with TLS in front of it, back up both the database and `N8N_ENCRYPTION_KEY`, and restrict the editor UI to trusted users.

## Measuring the return

Before building anything, write down the manual process: who does it, how long it takes, and how often it breaks. After two weeks of production running, compare. Good automation does not just save minutes — it makes the process visible, consistent, and auditable.

Ready to map your first workflow? [Start with a free consultation](/contact#contact-form).
MD;

$postAwsCost = <<<'MD'
## Cost optimisation is an engineering habit

AWS pricing is deliberately flexible, which is great for growth and dangerous for budgets. The teams that keep costs under control are not the ones that negotiate hardest — they are the ones that look at usage every month and remove waste systematically.

Here are seven levers I review first with startups and SMEs.

## 1. Right-size compute

Most first deployments are over-provisioned. Use CloudWatch to compare CPU, memory, and network usage over at least two weeks, then move to a smaller instance family. For memory-heavy workloads, check the newer Graviton-based families as well — they often deliver better price-performance.

## 2. Commit to steady-state usage

If a workload runs 24/7, On-Demand pricing is rarely the cheapest option. Compute Savings Plans or Reserved Instances can cut the compute portion of your bill in exchange for a one- or three-year commitment. Start with a one-year, no-upfront plan while your usage is still maturing.

## 3. Use Spot for interruptible work

Batch jobs, CI runners, image processing, and test environments can tolerate interruption. Spot Instances can reduce those costs dramatically. Design the workload to checkpoint progress and handle a two-minute termination notice.

## 4. Clean up storage

- Move infrequently accessed objects to S3 Infrequent Access or Glacier Instant Retrieval.
- Delete incomplete multipart uploads and old snapshots with lifecycle rules.
- Find unattached EBS volumes and idle Elastic IPs.
- Check whether logs are retained forever "just in case".

## 5. Turn things off

Non-production environments do not need to run at 3 a.m. A simple scheduler that stops development and staging instances outside working hours can remove a large share of their cost with no architectural change.

## 6. Watch data transfer

Cross-AZ traffic, NAT Gateway processing, and egress to the internet add up quietly. Keep chatty services in the same Availability Zone where high availability allows it, use VPC endpoints for S3 and other AWS services, and put a CDN in front of public assets.

## 7. Make spend visible

You cannot optimise what nobody owns. Tag resources by project, environment, and owner. Enable AWS Budgets with alerts at 80% and 100%, and turn on Cost Anomaly Detection. Review the top five cost drivers in a short monthly meeting.

## A simple monthly rhythm

| Cadence | Activity |
| --- | --- |
| Weekly | Review anomaly alerts and idle resources |
| Monthly | Compare bill by tag and service, update forecast |
| Quarterly | Review commitments, architecture, and storage lifecycle |

Small, consistent actions beat a once-a-year cleanup. If you would like a cost review of your current AWS account, [get in touch](/contact#contact-form).
MD;

$postFractionalCto = <<<'MD'
## The gap between "we have IT" and "we have a technology plan"

Many SMEs reach a point where technology is no longer a supporting function. Sales depends on the website, operations depends on the CRM, and finance depends on integrations that nobody fully understands. At that point, a part-time technical leader is often more useful than another developer — and far more affordable than a full-time CTO.

## Seven signs you need one

1. **Decisions are made by whoever shouts loudest.** Vendors, tools, and hosting are chosen in isolation with no roadmap.
2. **You are paying for things nobody uses.** Software subscriptions and cloud resources have never been audited.
3. **Delivery keeps slipping.** Projects are estimated in isolation and there is no shared definition of "done".
4. **Security is reactive.** Access is removed only when someone remembers, backups are untested, and incidents are handled in panic mode.
5. **Hiring is a guessing game.** You need senior technical judgement to interview and onboard developers.
6. **The board or investors ask questions you cannot answer.** You need a clear, honest view of technical risk and investment priorities.
7. **You are about to make a big bet.** A new platform, a migration, or a major integration deserves an independent review before contracts are signed.

## What a fractional CTO actually does

A good engagement is deliberately lightweight. It typically includes:

- **A technology and spend audit** covering infrastructure, applications, vendors, security, and team capability.
- **A 12-month roadmap** tied to business goals, with a short list of priorities and an explicit "not now" list.
- **Architecture and vendor decisions** documented so the team can execute without guessing.
- **Delivery leadership** — helping shape scope, review estimates, and unblock engineers.
- **A monthly leadership report** written for founders and directors, not just engineers.

## How the engagement usually runs

Start with a fixed-scope audit over two to three weeks. If it is useful, continue with a monthly retainer: a few hours each week for leadership, architecture reviews, vendor calls, and hiring support. You keep ownership of your systems and your team stays intact.

## What it is not

A fractional CTO does not replace your developers, and should not be a permanent committee. The goal is to leave you with clearer decisions, a prioritised roadmap, and a team that can execute with less escalation.

If you are wondering whether this model fits your business, [book a free 30-minute consultation](/contact#contact-form). Bring your current tools, team shape, and the decision that is keeping you up at night.
MD;

return [

    /* ---------------------------------------------------------------------
     * Services
     * ------------------------------------------------------------------ */
    'services' => [
        [
            'id' => 1,
            'slug' => 'cloud-migration',
            'title' => 'Cloud Migration (AWS)',
            'tagline' => 'Move to AWS with confidence — without downtime or surprise bills.',
            'description' => 'I plan and execute pragmatic AWS migrations for SMEs and startups: from a Well-Architected review and landing-zone design to workload migration, backup, monitoring, and cost guardrails. Every engagement starts with your business risks and ends with runbooks your team can actually use.',
            'deliverables' => json_encode(['AWS Well-Architected review', 'Landing zone, IAM and networking', 'Phased migration plan and runbooks', 'Backup, disaster recovery and monitoring', 'Cost optimisation and tagging strategy']),
            'icon' => 'cloud',
            'accent' => 'blue',
            'sort_order' => 1,
            'is_active' => 1,
        ],
        [
            'id' => 2,
            'slug' => 'n8n-workflow-automation',
            'title' => 'n8n Workflow Automation',
            'tagline' => 'Connect your apps, eliminate manual work, and ship reliable automations.',
            'description' => 'Using n8n, I turn repetitive processes into dependable workflows: lead routing, invoice handling, customer onboarding, reporting, and integrations between tools that were never designed to talk to each other. Self-hosted or cloud, documented and monitored.',
            'deliverables' => json_encode(['Process mapping and automation audit', 'Self-hosted or cloud n8n setup', 'API, webhook and AI-powered workflow steps', 'Error handling, alerts and retries', 'Documentation and team handover']),
            'icon' => 'workflow',
            'accent' => 'emerald',
            'sort_order' => 2,
            'is_active' => 1,
        ],
        [
            'id' => 3,
            'slug' => 'ict-consulting',
            'title' => 'ICT Consulting',
            'tagline' => 'Fractional technology leadership for SMEs and startups.',
            'description' => 'Not sure which tool to buy, which hire to make, or why IT costs keep rising? I provide an independent, business-first view of your technology stack: audits, roadmaps, vendor selection, security baselines, and practical advice you can act on.',
            'deliverables' => json_encode(['Technology and spend audit', '12-month ICT roadmap', 'Vendor evaluation and selection', 'Security and backup baseline', 'Fractional CTO advisory']),
            'icon' => 'compass',
            'accent' => 'violet',
            'sort_order' => 3,
            'is_active' => 1,
        ],
        [
            'id' => 4,
            'slug' => 'custom-software',
            'title' => 'Custom Software Development',
            'tagline' => 'Practical web apps and internal tools built around how your business works.',
            'description' => 'When off-the-shelf software does not fit, I design and build focused PHP and MySQL applications: client portals, booking systems, dashboards, and API integrations. Maintainable code, sensible scope, and no dependency on a single developer to keep it running.',
            'deliverables' => json_encode(['Discovery and scope definition', 'PHP 8 / MySQL web applications', 'Admin dashboards and reporting', 'Third-party API integrations', 'Deployment, monitoring and maintenance']),
            'icon' => 'code',
            'accent' => 'amber',
            'sort_order' => 4,
            'is_active' => 1,
        ],
    ],

    /* ---------------------------------------------------------------------
     * Projects / case studies (sample copy — replace with verified results)
     * ------------------------------------------------------------------ */
    'projects' => [
        [
            'id' => 1,
            'slug' => 'aws-migration-nairobi-logistics-sme',
            'title' => 'AWS migration for a Nairobi logistics SME',
            'category' => 'cloud',
            'client_label' => 'Logistics SME · Nairobi, Kenya',
            'summary' => 'Moved ageing on-premise systems to a secure, multi-AZ AWS foundation and replaced reactive firefighting with monitoring and tested backups.',
            'problem' => "The company ran its dispatch system, file server, and email gateway on two ageing servers in a server room with unreliable power. When the primary server failed, operations stopped for most of a day. Backups existed, but nobody had ever tested a restore, and there was no documented recovery plan. The directors wanted the reliability of the cloud without doubling their technology spend.",
            'architecture' => "A dedicated AWS account structured with separate production and backup boundaries. A VPC with public and private subnets across two Availability Zones hosts the application on EC2 behind an Application Load Balancer, with Amazon RDS for MySQL in private subnets. Static files and backups move to Amazon S3, while CloudWatch alarms, AWS Backup, and AWS Budgets provide monitoring, recovery points, and spend alerts. IAM users and roles follow least privilege.",
            'solution' => "We started with a two-week discovery: an inventory of workloads, a current-cost baseline, and a criticality ranking agreed with the directors. The migration ran in three waves — file storage, internal tools, then the dispatch application. Each wave had a test script, a rollback plan, and a short training session for the staff who would use it. After cutover, I wrote operational runbooks and set a monthly cost-and-health review.",
            'result' => "Hosting costs fell below the original server-room baseline once hardware refresh and power were included, while the platform gained automatic failover and verified backups. Staff now work from a stable system that is monitored around the clock, and the directors have a clear recovery objective they can explain to customers and insurers.",
            'metrics' => json_encode([
                ['value' => '42%', 'label' => 'lower monthly hosting cost'],
                ['value' => '99.95%', 'label' => 'target monthly uptime achieved'],
                ['value' => '15 min', 'label' => 'recovery time objective for core app'],
            ]),
            'tech_stack' => json_encode(['AWS', 'EC2', 'RDS', 'S3', 'CloudWatch', 'AWS Backup', 'Linux']),
            'cover_image' => '',
            'accent' => 'blue',
            'featured' => 1,
            'published' => 1,
            'sort_order' => 1,
            'published_at' => '2026-10-14 09:00:00',
            'updated_at' => '2026-11-02 10:30:00',
        ],
        [
            'id' => 2,
            'slug' => 'n8n-invoice-automation-fintech-startup',
            'title' => 'Invoice-to-ledger automation for a fintech startup',
            'category' => 'automation',
            'client_label' => 'Fintech startup · Nairobi, Kenya',
            'summary' => 'Replaced manual invoice collection and reconciliation with monitored n8n workflows that route documents, extract key fields, and post clean records.',
            'problem' => "Every supplier invoice arrived by email and was handled by hand: download the PDF, type the details into a spreadsheet, forward it to finance for approval, and later reconcile it against the bank statement. The process consumed most of an operations associate's week and produced duplicate entries and late-payment penalties.",
            'architecture' => "A self-hosted n8n instance runs in Docker on a private cloud server, backed by managed PostgreSQL and protected by a TLS reverse proxy. A mail trigger and webhook receive documents, an extraction step reads invoice fields, and validation branches flag low-confidence results for human review. Clean records are written to the accounting platform and logged in a reconciliation sheet, while failures land in a review queue with a Slack alert.",
            'solution' => "We mapped the existing process end to end before building anything. The first workflow handled intake, storage, and duplicate detection; the second added extraction and validation; the third reconciled successful payment webhooks against open invoices. Finance retained a simple approval step, so automation supported the control environment instead of bypassing it. Every workflow was exported to Git and documented with screenshots and a failure playbook.",
            'result' => "The operations associate moved from data entry to exception handling. Invoices are filed and recorded the same day they arrive, duplicate payments are caught before they happen, and finance can see every failure in one queue. The system paid for its hosting and build cost within the first quarter.",
            'metrics' => json_encode([
                ['value' => '18 hrs', 'label' => 'saved each week'],
                ['value' => '96%', 'label' => 'fewer manual entries'],
                ['value' => '4 min', 'label' => 'average invoice processing time'],
            ]),
            'tech_stack' => json_encode(['n8n', 'Docker', 'PostgreSQL', 'Webhooks', 'REST APIs', 'Slack']),
            'cover_image' => '',
            'accent' => 'emerald',
            'featured' => 1,
            'published' => 1,
            'sort_order' => 2,
            'published_at' => '2026-09-08 09:00:00',
            'updated_at' => '2026-10-21 14:15:00',
        ],
        [
            'id' => 3,
            'slug' => 'ict-roadmap-healthcare-sme',
            'title' => 'ICT roadmap and security baseline for a healthcare SME',
            'category' => 'consulting',
            'client_label' => 'Healthcare provider · Nakuru, Kenya',
            'summary' => 'Delivered an independent technology audit, a costed 12-month roadmap, and a security baseline for patient and billing systems.',
            'problem' => "The clinic group had grown to three branches, each buying its own software and internet service. Patient records, billing, and backups were inconsistent across sites, and leadership could not tell whether the group was spending too much or too little on technology. A new branch was due to open in six months.",
            'architecture' => "I assessed five layers: infrastructure and connectivity, clinical and billing applications, data protection and access control, vendor contracts, and internal IT capability. Each finding was scored for business impact and effort, then grouped into a 12-month roadmap with owners, indicative costs, and success measures. A security baseline covered access reviews, backup testing, device encryption, email protection, and incident contacts.",
            'solution' => "The engagement began with structured interviews and a review of invoices, contracts, and system configurations. I facilitated a prioritisation workshop with the managing partner and branch leads so that the roadmap reflected clinical realities, not just IT preferences. We consolidated overlapping tools, standardised connectivity, and documented a repeatable branch-opening checklist.",
            'result' => "Leadership now has a single view of technology spend and risk. The first two roadmap phases were delivered on budget, the new branch opened with a standardised setup, and critical data is backed up and restore-tested. The group also renegotiated two overlapping subscriptions.",
            'metrics' => json_encode([
                ['value' => '30%', 'label' => 'reduction in annual IT spend'],
                ['value' => '100%', 'label' => 'critical data backed up and tested'],
                ['value' => '12 mo', 'label' => 'prioritised technology roadmap'],
            ]),
            'tech_stack' => json_encode(['ICT Strategy', 'Security Baseline', 'Vendor Management', 'Backup & DR', 'Microsoft 365']),
            'cover_image' => '',
            'accent' => 'violet',
            'featured' => 1,
            'published' => 1,
            'sort_order' => 3,
            'published_at' => '2026-08-19 09:00:00',
            'updated_at' => '2026-09-30 11:00:00',
        ],
        [
            'id' => 4,
            'slug' => 'client-portal-construction-consultancy',
            'title' => 'Client project portal for a construction consultancy',
            'category' => 'software',
            'client_label' => 'Construction consultancy · Nairobi, Kenya',
            'summary' => 'Built a secure PHP and MySQL client portal that gives project owners real-time visibility of milestones, documents, and approvals.',
            'problem' => "Project managers were sending weekly status updates by email and WhatsApp, and clients still called to ask for drawings, approval status, or payment milestones. Documents lived in different inboxes, version control was unclear, and every status request interrupted billable work.",
            'architecture' => "A server-rendered PHP 8 application with MySQL and PDO, deployed behind HTTPS. Role-based access separates administrators, project managers, and clients, with each client seeing only their own projects. Documents are stored outside the web root with signed download links, and email notifications are queued through a cron job. The front end uses semantic HTML, a lightweight CSS design system, and progressive JavaScript.",
            'solution' => "We scoped the first release around the three jobs clients cared about: see milestones, download the latest document, and approve items online. The portal was delivered in four two-week increments with client feedback after each one. Before launch, I ran accessibility and security checks, wrote an administrator guide, and recorded short training videos for the project managers.",
            'result' => "Routine status calls dropped sharply, documents are versioned and access-controlled, and clients can approve items without waiting for office hours. The consultancy now onboards new projects in days rather than weeks, and project managers have won back hours every week.",
            'metrics' => json_encode([
                ['value' => '70%', 'label' => 'fewer routine status calls'],
                ['value' => '5 days', 'label' => 'to onboard a new client project'],
                ['value' => '24/7', 'label' => 'secure access to project information'],
            ]),
            'tech_stack' => json_encode(['PHP 8', 'MySQL', 'PDO', 'JavaScript', 'Nginx', 'Let’s Encrypt']),
            'cover_image' => '',
            'accent' => 'amber',
            'featured' => 0,
            'published' => 1,
            'sort_order' => 4,
            'published_at' => '2026-07-11 09:00:00',
            'updated_at' => '2026-08-15 16:45:00',
        ],
    ],

    /* ---------------------------------------------------------------------
     * Insights / blog posts
     * ------------------------------------------------------------------ */
    'posts' => [
        [
            'id' => 1,
            'slug' => 'aws-cloud-migration-checklist-kenyan-smes',
            'title' => 'AWS Cloud Migration Checklist for Kenyan SMEs',
            'category' => 'cloud',
            'tags' => 'AWS, Cloud Migration, Kenya, SMEs',
            'excerpt' => 'A practical, phase-by-phase checklist for moving SME workloads to AWS without downtime, runaway bills, or untested backups.',
            'content' => $postAwsChecklist,
            'cover_image' => '',
            'accent' => 'blue',
            'featured' => 1,
            'published' => 1,
            'read_time' => 6,
            'published_at' => '2026-11-18 08:30:00',
            'updated_at' => '2026-11-18 08:30:00',
        ],
        [
            'id' => 2,
            'slug' => 'automating-business-workflows-with-n8n',
            'title' => 'Automating Business Workflows with n8n: A Practical Starter Guide',
            'category' => 'automation',
            'tags' => 'n8n, Automation, Workflows, APIs',
            'excerpt' => 'What n8n is, how to decide between self-hosted and cloud, five workflows that pay for themselves, and the design habits that keep them reliable.',
            'content' => $postN8n,
            'cover_image' => '',
            'accent' => 'emerald',
            'featured' => 1,
            'published' => 1,
            'read_time' => 6,
            'published_at' => '2026-11-05 08:30:00',
            'updated_at' => '2026-11-05 08:30:00',
        ],
        [
            'id' => 3,
            'slug' => 'aws-cost-optimisation-levers-for-startups',
            'title' => '7 AWS Cost Optimisation Levers Every Startup Should Pull',
            'category' => 'cloud',
            'tags' => 'AWS, Cost Optimisation, FinOps, Startups',
            'excerpt' => 'Right-sizing, commitments, Spot, storage hygiene, scheduling, data transfer, and visibility — the seven levers to review every month.',
            'content' => $postAwsCost,
            'cover_image' => '',
            'accent' => 'violet',
            'featured' => 0,
            'published' => 1,
            'read_time' => 4,
            'published_at' => '2026-10-22 08:30:00',
            'updated_at' => '2026-10-22 08:30:00',
        ],
        [
            'id' => 4,
            'slug' => 'when-does-an-sme-need-a-fractional-cto',
            'title' => 'When Does an SME Need a Fractional CTO?',
            'category' => 'strategy',
            'tags' => 'Fractional CTO, ICT Strategy, SMEs, Leadership',
            'excerpt' => 'Seven signs that your business needs part-time technical leadership, what a fractional CTO does, and how a good engagement is structured.',
            'content' => $postFractionalCto,
            'cover_image' => '',
            'accent' => 'amber',
            'featured' => 0,
            'published' => 1,
            'read_time' => 4,
            'published_at' => '2026-10-09 08:30:00',
            'updated_at' => '2026-10-09 08:30:00',
        ],
    ],

    /* ---------------------------------------------------------------------
     * Testimonials (sample copy — replace with approved client quotes)
     * ------------------------------------------------------------------ */
    'testimonials' => [
        [
            'id' => 1,
            'quote' => 'Samson turned a messy server room into a clear AWS plan, then stayed until every workload was live and tested. For the first time, I can tell our directors exactly how we recover from a failure.',
            'author_name' => 'Grace W.',
            'author_role' => 'Operations Director',
            'author_company' => 'Logistics SME, Nairobi',
            'rating' => 5,
            'is_featured' => 1,
            'is_active' => 1,
            'sort_order' => 1,
        ],
        [
            'id' => 2,
            'quote' => 'The n8n workflows paid for themselves in the first month. Invoices are processed the same day, and our finance lead finally has time to focus on exceptions instead of typing.',
            'author_name' => 'Daniel K.',
            'author_role' => 'Founder',
            'author_company' => 'Fintech startup, Nairobi',
            'rating' => 5,
            'is_featured' => 1,
            'is_active' => 1,
            'sort_order' => 2,
        ],
        [
            'id' => 3,
            'quote' => 'Our team finally has a technology roadmap we understand and can afford. Samson asks business questions first and explains technical trade-offs without jargon.',
            'author_name' => 'Aisha M.',
            'author_role' => 'Managing Partner',
            'author_company' => 'Professional services firm, Nakuru',
            'rating' => 5,
            'is_featured' => 1,
            'is_active' => 1,
            'sort_order' => 3,
        ],
    ],
];
