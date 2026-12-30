-- ============================================================================
--  Samson Musyoka (SK Musyoka) — Portfolio & Consulting Website
--  Database schema for MySQL 8.0+ / MariaDB 10.6+
--
--  Usage:
--    1. Create a database and user in cPanel / your hosting panel or CLI.
--    2. Import this file:
--         mysql -u skmusyoka -p skmusyoka < database.sql
--    3. Seed the sample projects and articles (PHP site):
--         php scripts/seed.php
--       Seed the React portfolio content (or leave it — the API seeds it on
--       first request from frontend/src/data/content.json):
--         php scripts/seed-content.php
--    4. Open /admin/setup.php to create the first administrator. The same
--       account signs in to the React admin at /app/admin/.
--
--  Notes:
--    - All tables use InnoDB and utf8mb4.
--    - No default admin account is inserted on purpose. Use the one-time
--      setup screen protected by ADMIN_SETUP_KEY from .env.
--    - Seeded projects, articles, and testimonials are sample copy. Review and
--      replace them with verified client results before launch.
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- ----------------------------------------------------------------------------
-- Services
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS services (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug          VARCHAR(160) NOT NULL,
    title         VARCHAR(180) NOT NULL,
    tagline       VARCHAR(255) NOT NULL,
    description   TEXT NOT NULL,
    deliverables  TEXT NULL COMMENT 'JSON array or comma-separated list',
    icon          VARCHAR(40) NOT NULL DEFAULT 'sparkles',
    accent        ENUM('blue','emerald','violet','amber') NOT NULL DEFAULT 'blue',
    sort_order    SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    is_active     TINYINT(1) NOT NULL DEFAULT 1,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_services_slug (slug),
    KEY idx_services_active_sort (is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Projects / case studies
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS projects (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug          VARCHAR(180) NOT NULL,
    title         VARCHAR(200) NOT NULL,
    category      VARCHAR(40) NOT NULL DEFAULT 'cloud',
    client_label  VARCHAR(160) NOT NULL DEFAULT '',
    summary       VARCHAR(500) NOT NULL,
    problem       MEDIUMTEXT NOT NULL,
    architecture  MEDIUMTEXT NOT NULL,
    solution      MEDIUMTEXT NOT NULL,
    result        MEDIUMTEXT NOT NULL,
    metrics       TEXT NULL COMMENT 'JSON array: [{"value":"42%","label":"lower cost"}]',
    tech_stack    TEXT NULL COMMENT 'JSON array or comma-separated list',
    cover_image   VARCHAR(255) NOT NULL DEFAULT '',
    accent        ENUM('blue','emerald','violet','amber') NOT NULL DEFAULT 'blue',
    featured      TINYINT(1) NOT NULL DEFAULT 0,
    published     TINYINT(1) NOT NULL DEFAULT 1,
    sort_order    SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    published_at  DATETIME NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_projects_slug (slug),
    KEY idx_projects_listing (published, category, sort_order),
    KEY idx_projects_featured (published, featured, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Insights / blog posts
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS blog_posts (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug          VARCHAR(180) NOT NULL,
    title         VARCHAR(220) NOT NULL,
    category      VARCHAR(40) NOT NULL DEFAULT 'cloud',
    tags          VARCHAR(255) NOT NULL DEFAULT '',
    excerpt       VARCHAR(500) NOT NULL,
    content       MEDIUMTEXT NOT NULL COMMENT 'Markdown source',
    cover_image   VARCHAR(255) NOT NULL DEFAULT '',
    accent        ENUM('blue','emerald','violet','amber') NOT NULL DEFAULT 'blue',
    featured      TINYINT(1) NOT NULL DEFAULT 0,
    published     TINYINT(1) NOT NULL DEFAULT 1,
    read_time     SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    published_at  DATETIME NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_posts_slug (slug),
    KEY idx_posts_listing (published, category, published_at),
    KEY idx_posts_featured (published, featured, published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Testimonials
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS testimonials (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    quote           TEXT NOT NULL,
    author_name     VARCHAR(120) NOT NULL,
    author_role     VARCHAR(120) NOT NULL DEFAULT '',
    author_company  VARCHAR(160) NOT NULL DEFAULT '',
    rating          TINYINT UNSIGNED NOT NULL DEFAULT 5,
    is_featured     TINYINT(1) NOT NULL DEFAULT 1,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    sort_order      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_testimonials_active (is_active, is_featured, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Contact inquiries
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS contact_inquiries (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name              VARCHAR(100) NOT NULL,
    email             VARCHAR(190) NOT NULL,
    phone             VARCHAR(30) NOT NULL DEFAULT '',
    company           VARCHAR(120) NOT NULL DEFAULT '',
    service_interest  VARCHAR(80) NOT NULL DEFAULT '',
    budget_range      VARCHAR(40) NOT NULL DEFAULT '',
    message           TEXT NOT NULL,
    source_page       VARCHAR(190) NOT NULL DEFAULT 'contact',
    status            ENUM('new','read','replied','archived') NOT NULL DEFAULT 'new',
    mail_sent         TINYINT(1) NOT NULL DEFAULT 0,
    ip_hash           CHAR(64) NULL,
    user_agent        VARCHAR(255) NULL,
    created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_inquiries_status_created (status, created_at),
    KEY idx_inquiries_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Admin users (created through /admin/setup.php or scripts/create-admin.php)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS admin_users (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name             VARCHAR(120) NOT NULL,
    email            VARCHAR(190) NOT NULL,
    password_hash    VARCHAR(255) NOT NULL,
    role             ENUM('admin','editor') NOT NULL DEFAULT 'admin',
    failed_attempts  TINYINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until     DATETIME NULL,
    last_login_at    DATETIME NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_admin_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- React portfolio content (single JSON document, edited at /app/admin/)
-- One row (id = 1). `version` is incremented on every save and used for
-- optimistic locking so two open admin tabs cannot overwrite each other.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS site_content (
    id          TINYINT UNSIGNED NOT NULL,
    version     INT UNSIGNED NOT NULL DEFAULT 1,
    content     LONGTEXT NOT NULL COMMENT 'JSON document matching SiteContent in frontend/src/data/content.ts',
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    updated_by  VARCHAR(190) NOT NULL DEFAULT '',
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Every saved version of the React site content, newest first in the admin
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS site_content_revisions (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    version     INT UNSIGNED NOT NULL,
    content     LONGTEXT NOT NULL,
    note        VARCHAR(255) NOT NULL DEFAULT '',
    saved_by    VARCHAR(190) NOT NULL DEFAULT '',
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_revisions_version (version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Website announcements (public holidays, maintenance, service interruptions,
-- special events, important updates). Managed at /app/admin/ → Announcements
-- and shown on /app/ (React) and the PHP site while published and between
-- starts_at and ends_at. Also created automatically on first use.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS announcements (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title         VARCHAR(120) NOT NULL,
    message       VARCHAR(600) NOT NULL,
    type          ENUM('holiday','maintenance','outage','event','update') NOT NULL DEFAULT 'update',
    tone          ENUM('info','warning','critical') NOT NULL DEFAULT 'info',
    display       ENUM('banner','bar','popup') NOT NULL DEFAULT 'banner',
    starts_at     DATETIME NOT NULL,
    ends_at       DATETIME NULL,
    is_published  TINYINT(1) NOT NULL DEFAULT 1,
    created_by    VARCHAR(190) NOT NULL DEFAULT '',
    updated_by    VARCHAR(190) NOT NULL DEFAULT '',
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_announcements_active (is_published, starts_at, ends_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Seed: services (projects and articles are seeded by scripts/seed.php)
-- ============================================================================
INSERT IGNORE INTO services (slug, title, tagline, description, deliverables, icon, accent, sort_order, is_active) VALUES
(
    'cloud-migration',
    'Cloud Migration (AWS)',
    'Move to AWS with confidence — without downtime or surprise bills.',
    'I plan and execute pragmatic AWS migrations for SMEs and startups: from a Well-Architected review and landing-zone design to workload migration, backup, monitoring, and cost guardrails. Every engagement starts with your business risks and ends with runbooks your team can actually use.',
    '["AWS Well-Architected review","Landing zone, IAM and networking","Phased migration plan and runbooks","Backup, disaster recovery and monitoring","Cost optimisation and tagging strategy"]',
    'cloud', 'blue', 1, 1
),
(
    'n8n-workflow-automation',
    'n8n Workflow Automation',
    'Connect your apps, eliminate manual work, and ship reliable automations.',
    'Using n8n, I turn repetitive processes into dependable workflows: lead routing, invoice handling, customer onboarding, reporting, and integrations between tools that were never designed to talk to each other. Self-hosted or cloud, documented and monitored.',
    '["Process mapping and automation audit","Self-hosted or cloud n8n setup","API, webhook and AI-powered workflow steps","Error handling, alerts and retries","Documentation and team handover"]',
    'workflow', 'emerald', 2, 1
),
(
    'ict-consulting',
    'ICT Consulting',
    'Fractional technology leadership for SMEs and startups.',
    'Not sure which tool to buy, which hire to make, or why IT costs keep rising? I provide an independent, business-first view of your technology stack: audits, roadmaps, vendor selection, security baselines, and practical advice you can act on.',
    '["Technology and spend audit","12-month ICT roadmap","Vendor evaluation and selection","Security and backup baseline","Fractional CTO advisory"]',
    'compass', 'violet', 3, 1
),
(
    'custom-software',
    'Custom Software Development',
    'Practical web apps and internal tools built around how your business works.',
    'When off-the-shelf software does not fit, I design and build focused PHP and MySQL applications: client portals, booking systems, dashboards, and API integrations. Maintainable code, sensible scope, and no dependency on a single developer to keep it running.',
    '["Discovery and scope definition","PHP 8 / MySQL web applications","Admin dashboards and reporting","Third-party API integrations","Deployment, monitoring and maintenance"]',
    'code', 'amber', 4, 1
);

-- ============================================================================
-- Seed: testimonials (sample copy — replace with approved client quotes)
-- ============================================================================
INSERT IGNORE INTO testimonials (id, quote, author_name, author_role, author_company, rating, is_featured, is_active, sort_order) VALUES
(1, 'Samson turned a messy server room into a clear AWS plan, then stayed until every workload was live and tested. For the first time, I can tell our directors exactly how we recover from a failure.', 'Grace W.', 'Operations Director', 'Logistics SME, Nairobi', 5, 1, 1, 1),
(2, 'The n8n workflows paid for themselves in the first month. Invoices are processed the same day, and our finance lead finally has time to focus on exceptions instead of typing.', 'Daniel K.', 'Founder', 'Fintech startup, Nairobi', 5, 1, 1, 2),
(3, 'Our team finally has a technology roadmap we understand and can afford. Samson asks business questions first and explains technical trade-offs without jargon.', 'Aisha M.', 'Managing Partner', 'Professional services firm, Nakuru', 5, 1, 1, 3);
