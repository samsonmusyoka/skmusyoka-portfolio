# Samson Musyoka — SK Musyoka Portfolio & Consulting Website

**Repository description:** Production-ready PHP 8 portfolio and consulting website for Samson Musyoka (SK Musyoka) — Cloud Engineer, AWS Solutions Architect, n8n Automation Expert and ICT Consultant in Nairobi, Kenya. Features a dependency-free 3D hero animation, technical SEO with entity disambiguation, case studies, an Insights blog, a secure contact form, and a MySQL-backed admin panel.

**Suggested GitHub topics:** `php`, `mysql`, `portfolio-website`, `consulting-website`, `seo`, `structured-data`, `json-ld`, `aws`, `n8n`, `web-automation`, `3d-canvas`, `vanilla-javascript`, `kenya`, `small-business`

---

## Full-stack React app (PHP 8 + MySQL at `/app/`)

The **React 19 + TypeScript + Tailwind CSS v4 + React Three Fiber + Framer Motion** portfolio in [`frontend/`](frontend/README.md) is served by the same PHP 8 + MySQL application as the rest of the site — there is no static hosting or GitHub token involved:

- **Public site:** `/app/` (built by Vite into [`app/`](app), served by `router.php` / `.htaccess`)
- **Content admin (add / edit / delete / reorder every section, manage announcements, manage admin accounts, read inquiries, restore revisions):** `/app/admin/` — signs in with the **same admin account as `/admin/`** (email + password from `admin_users`, PHP session cookie + CSRF token) and publishes straight to MySQL
- **Website announcements:** the admin's **Announcements** tab publishes banners, notification bars and popups (public holidays, maintenance, service interruptions, special events, important updates) with start/end dates; they appear automatically on both the React site (`/app/`) and the PHP pages while live and disappear when expired or unpublished. Visitors can dismiss them, and dismissals are remembered per announcement until it is edited again.
- **Admin accounts:** the admin's **Account** tab edits the signed-in administrator's name, e-mail (username) and password, and lists / adds / removes other administrators (`admin_users`, shared by `/app/admin/` and `/admin/`).
- **JSON API (same origin):** `/api/content.php` (published content, ETag/304), `/api/announcements.php` (live announcements), `/api/contact.php` (booking form → `contact_inquiries`), `/api/admin/*.php` (session, login, logout, content save with optimistic locking, inquiries, announcements, account/accounts)
- **Content storage:** MySQL tables `site_content` (one JSON document + `version`), `site_content_revisions` (history) and `announcements` (website notices). [`frontend/src/data/content.json`](frontend/src/data/content.json) is the bundled default and offline fallback; the live site loads content from MySQL at boot.
- **Deployment:** the same PHP 8.1+ + MySQL host as the rest of the site. GitHub Pages cannot host this because it cannot run PHP or MySQL.
- **Local run:** `php -S 127.0.0.1:8000 router.php` from the repository root → <http://127.0.0.1:8000/app/> and <http://127.0.0.1:8000/app/admin/>. Rebuild the bundle with `cd frontend && npm install && npm run build` (writes `../app`).

See [`frontend/README.md`](frontend/README.md) for the React app's structure, design system, scene details and admin, and the [Deployment](#deployment) section below for the full-stack setup steps.

---

## Overview

This repository is the complete source code for **Samson Musyoka (SK Musyoka)** — Cloud Engineer, AWS Solutions Architect, n8n Automation Expert and ICT Consultant serving SMEs and startups in Kenya and worldwide.

It is a hand-built, framework-free PHP 8 application designed to be fast on shared hosting, easy to deploy, secure by default, and technically strong for search engines that need to disambiguate Samson Musyoka from other people who share the name.

The site ships with:

- A conversion-focused **home page** with a custom 3D animation, services, selected case studies, testimonials, FAQ and a consultation form
- **Case studies** presented as Problem → Architecture → Delivery → Measurable Result
- An **Insights** section powered by MySQL with a safe Markdown renderer and auto-generated table of contents
- An **About** page, **Contact** page, **Privacy** page and custom **404** page
- A **password-protected admin panel** for managing case studies, articles and inquiries
- A complete **technical SEO layer**: JSON-LD `@graph`, canonical URLs, Open Graph/Twitter cards, dynamic `sitemap.xml`, `robots.txt` and clean URLs
- A zero-dependency **3D hero canvas** (no Three.js, no external fonts, no CDN)

---

## Highlights

### Design and interaction

- Executive deep navy/slate palette with electric blue and emerald accents, plus a full light/dark theme toggle saved in `localStorage`
- Mobile-first responsive layouts built with CSS Grid, Flexbox and custom properties
- Scroll-reveal transitions, CSS 3D perspective tilt on cards, animated tech-stack marquee, reading progress bar, FAQ accordion, copy-link share button and back-to-top control
- Accessible skip link, visible focus styles, reduced-motion support, semantic landmarks and ARIA labels
- No CSS framework and no JavaScript build step

### Custom 3D animation

The home page hero renders a live 3D scene on a `<canvas>` in [`assets/js/hero-3d.js`](assets/js/hero-3d.js). It includes:

- A glowing volumetric 3D cloud built from eight depth-sorted spherical lobes and a 600+ point particle shell
- An internal architecture mesh, breathing motion, pulsing core glow and twinkling cloud particles
- Tilted orbital rings with travelling beacons and orbiting technology nodes labelled **AWS**, **n8n**, **Docker**, **Linux**, **APIs** and **MySQL**
- Curved data links with inbound and outbound light pulses connecting every technology node to the cloud
- A parallax 3D star field and layered colour glows that respond to pointer movement on desktop
- Device-pixel-ratio capping for sharp rendering without wasting battery
- Automatic pause when the tab is hidden or the canvas scrolls out of view
- `prefers-reduced-motion` support and a pure CSS 3D fallback when canvas is unavailable
- Short labels are rendered inside measured pills so text never overflows

### Content and conversion

- Hero message: *Cloud Engineer, AWS Solutions Architect, n8n Automation Expert, and ICT Consultant*
- **“Available for 2026 Projects”** availability badge
- Primary CTAs: **Book a Free Consultation** and **View Case Studies**
- Services grid: AWS Cloud Migration, n8n Workflow Automation, ICT Consulting, Custom Software Development
- Featured case studies pulled from MySQL (with curated fallback content when the database is offline)
- Insight articles with categories, search, pagination, tags, related posts and sharing
- Contact form configurable to open a booking link (Calendly, Cal.com, etc.) or scroll to the on-site form

### Technical SEO and entity disambiguation

- JSON-LD `@graph` emitted on every page, built from `Person`, `WebSite` and `ProfessionalService` base entities, plus page-specific `WebPage`, `CollectionPage`, `AboutPage`, `ContactPage`, `FAQPage`, `ItemList`, `BlogPosting`, `Article`, `BreadcrumbList` and case-study nodes
- `Person` includes `name`, `alternateName` (**SK Musyoka**), `jobTitle`, `knowsAbout`, `address`, `alumniOf`-style profile details and `sameAs` links to LinkedIn, GitHub and X (`@skmusyoka_`)
- `disambiguatingDescription` and a visible FAQ/callout explicitly distinguish this Samson Musyoka from unrelated people with the same name
- Unique `<title>`, meta description, canonical URL, Open Graph and Twitter card on every page
- One `<h1>` per page and a logical `h1` → `h2` → `h3` hierarchy
- Dynamic XML sitemap at `/sitemap.xml`, generated by `sitemap.php` from the database (or fallback content)
- Clean URLs via `.htaccess` (Apache/LiteSpeed) or `router.php` (PHP built-in server)
- Internal links consistently connect Samson Musyoka, SK Musyoka, `@skmusyoka_`, `skmusyoka.in`, AWS, n8n and Nairobi

### Security

- PDO with native prepared statements throughout
- CSRF tokens verified with `hash_equals()` on every state-changing request
- Output escaped with `htmlspecialchars(ENT_QUOTES | ENT_SUBSTITUTE)`
- `password_hash()` / `password_verify()` for admin accounts, with generic login errors and dummy-hash timing equalisation
- Per-account lockout after 5 failed logins for 15 minutes
- Admin session regeneration, 2-hour idle timeout and POST-only logout
- Contact form spam protection: hidden honeypot field, submit-timing check, 20-second session rate limit and server-side validation
- Sensible security headers in PHP and `.htaccess`; `.env`, application internals, SQL dumps, Markdown files and dev scripts are blocked from the web
- Admin panel is `noindex, nofollow`; there is no default seeded administrator account
- URLs in Markdown are allow-listed; raw HTML in Markdown is escaped
- Inquiry email headers sanitised against newline injection

### Performance and accessibility

- Zero front-end dependencies; no web fonts fetched from third parties, no render-blocking JavaScript
- Scripts are deferred; only the tiny theme bootstrap runs inline to prevent a flash of the wrong theme
- CSS and JavaScript assets are cache-busted with `filemtime()`
- SVG-based cover art means no large cover image downloads; remote covers are lazy-loaded with `loading="lazy"` and `decoding="async"`
- Gzip/Deflate and long-lived asset caching configured in `.htaccess`
- CSS 3D fallback, reduced-motion rules, keyboard-friendly navigation and visible focus outlines

---

## Tech stack

| Layer | Technology |
|---|---|
| Server | PHP 8.1+ (CI lints on PHP 8.2 and 8.3) with `pdo_mysql` and `mbstring` |
| Database | MySQL 8.0+ / MariaDB 10.6+ (InnoDB, `utf8mb4`) |
| Front end | Semantic HTML5, modern CSS3 (Grid, Flexbox, custom properties), vanilla ES6+ JavaScript |
| 3D hero | Custom HTML5 Canvas 2D projection (no library) |
| Web server | Apache 2.4 / LiteSpeed via `.htaccess`; Nginx notes below; PHP built-in server for local development |
| Dependencies | None (no Composer or npm packages required) |

---

## Project structure

```text
.
├── .env.example              # Environment template (copy to .env)
├── .gitignore                # Ignores .env, logs, caches, OS/editor files
├── .htaccess                 # Clean URLs, security blocks, headers, gzip, caching, 404
├── database.sql              # MySQL schema + seed services and testimonials
├── router.php                # Router for `php -S localhost:8000 router.php`
├── robots.txt                # Crawl rules and sitemap location
├── sitemap.php               # Dynamic XML sitemap
├── index.php                 # Home page
├── about.php                 # About Samson / entity disambiguation
├── projects.php              # Case studies archive with category filters + pagination
├── project-detail.php        # Case study detail (Problem → Architecture → Solution → Result)
├── insights.php              # Insights archive with category search + pagination
├── post.php                  # Insight article with Markdown, TOC and share actions
├── contact.php               # Contact page + secure form handler
├── privacy.php               # Privacy policy
├── 404.php                   # Custom 404 page
├── config/
│   ├── app.php               # Env loader, error handling, timezone, headers, session cookie
│   └── db.php                # PDO singleton and safe failure handling
├── includes/
│   ├── bootstrap.php         # Loads config, helpers, content providers and schema builders
│   ├── functions.php         # Escaping, URLs, CSRF, Markdown, icons, cover art, mail helper
│   ├── content.php           # Content queries (DB first, curated fallback when offline) and normalizers
│   ├── site-content.php      # React site content: defaults, validation, load/save, revisions
│   ├── announcements.php     # Announcement types/tones/displays, validation, active query, bar + popup renderers
│   ├── schema.php            # JSON-LD builders (@graph, Person, WebSite, Service, FAQ, Article…)
│   ├── header.php            # Shared <head>, metadata, JSON-LD and site navigation
│   ├── footer.php            # Shared footer and deferred scripts
│   └── contact-form.php      # Reusable accessible contact form partial
├── api/                      # JSON API used by the React site and its admin (same session as /admin/)
│   ├── _bootstrap.php        # JSON envelope, methods, body, CSRF and admin guards
│   ├── content.php           # GET published site content (ETag / 304)
│   ├── announcements.php     # GET live (published + in-window) website announcements
│   ├── contact.php           # POST booking inquiry → contact_inquiries
│   └── admin/
│       ├── session.php       # GET current admin + CSRF token
│       ├── login.php         # POST sign in (admin_authenticate, lockout)
│       ├── logout.php        # POST sign out
│       ├── content.php       # GET content + revisions, PUT save with version check
│       ├── inquiries.php     # GET / PATCH status / DELETE inquiries
│       ├── announcements.php # GET list / POST create / PUT edit / DELETE announcements
│       ├── account.php       # GET profile, PUT name + email, POST change password
│       └── accounts.php      # GET list / POST create / DELETE administrator accounts
├── app/                      # Built React bundle (Vite output, committed; served at /app/ and /app/admin/)
├── frontend/                 # React + TypeScript source for app/ (see frontend/README.md)
├── data/
│   └── fallback.php          # Curated services, case studies, articles and testimonials for DB-less preview and seeding
├── scripts/
│   ├── seed.php              # Idempotent CLI seeder for services, projects and posts
│   ├── seed-content.php      # Seed / --reset / --status for the React site content row
│   └── create-admin.php      # CLI create/reset administrator account
├── admin/
│   ├── bootstrap.php         # Admin auth, idle timeout, POST/CSRF guards, form helpers
│   ├── includes/
│   │   ├── header.php        # Admin layout header/sidebar
│   │   └── footer.php        # Admin layout footer/script
│   ├── login.php             # Hardened login with lockout
│   ├── setup.php             # One-time first-admin setup protected by ADMIN_SETUP_KEY
│   ├── logout.php            # POST + CSRF logout
│   ├── index.php             # Dashboard with stats and recent activity
│   ├── projects.php          # Case studies list + delete
│   ├── project-form.php      # Create/edit case study
│   ├── posts.php             # Insights list + delete
│   ├── post-form.php         # Create/edit Markdown article
│   └── inquiries.php         # Contact inbox with status filters and delete
├── assets/
│   ├── css/
│   │   ├── style.css         # Public design system, components, pages, responsive + motion
│   │   └── admin.css         # Standalone admin/auth stylesheet
│   ├── js/
│   │   ├── hero-3d.js        # Custom 3D hero canvas scene
│   │   ├── main.js           # Theme, nav, reveal, tilt, filters, FAQ, reading progress, copy link
│   │   └── admin.js          # Sidebar, slug preview, counters, read-time estimate, confirms
│   └── img/
│       ├── skm-logo.png      # Master 400×400 gradient S logo
│       ├── logo-96.png       # Header, footer, admin and fallback brand mark
│       ├── favicon-64.png    # PNG favicon
│       ├── favicon.svg       # Self-contained SVG favicon (embeds the exact logo)
│       ├── apple-touch-icon.png # 180×180 touch icon
│       ├── logo-mark.svg     # Vector S brand mark fallback
│       └── og-cover.svg      # 1200×630 social share cover with the new logo
└── .github/
    └── workflows/
        └── ci.yml            # PHP lint + JS syntax + SVG XML validation
```

---

## Requirements

- PHP **8.1+** (8.2/8.3 recommended) with `pdo`, `pdo_mysql`, `mbstring`, `json`, `session` and `fileinfo` (standard on most hosts)
- MySQL **8.0+** or MariaDB **10.6+**
- Apache 2.4 / LiteSpeed with `mod_rewrite` (most cPanel hosts), **or** Nginx, **or** the PHP built-in server for local preview
- A mail transport for contact notifications (`mail()` / `sendmail` / SMTP relay on the host)
- No Composer or Node.js runtime is needed for the site; Node.js is only used in CI to syntax-check JavaScript

---

## Quick start (local development)

### 1. Get the files

```bash
git clone https://github.com/samsonmusyoka/skmusyoka-portfolio.git
cd skmusyoka-portfolio
```

### 2. Configure environment

```bash
cp .env.example .env
```

For **local development** set:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
```

Generate a strong `APP_KEY` and a one-time `ADMIN_SETUP_KEY`:

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Set your database credentials in `.env`:

```dotenv
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=skmusyoka
DB_USER=root
DB_PASS=
DB_CHARSET=utf8mb4
```

### 3. Optional fast preview without a database

The public pages can render immediately using the curated content in `data/fallback.php`:

```bash
php -S localhost:8000 router.php
```

Open <http://localhost:8000>. **The contact form and admin panel require MySQL**; without it, the contact form displays a clear error and nothing is stored or claimed as sent.

### 4. Import the database

Create a database and user (for example `skmusyoka`), then import the schema:

```bash
mysql -u skmusyoka -p skmusyoka < database.sql
```

With XAMPP/Laragon, you can also import `database.sql` through phpMyAdmin.

### 5. Seed sample content

```bash
php scripts/seed.php
```

The seeder is idempotent: rows are matched by unique slug and existing entries are never overwritten.

### 6. Create the first administrator

**Option A — one-time setup page**

1. Ensure `ADMIN_SETUP_KEY` is set to a long random value in `.env`.
2. Open <http://localhost:8000/admin/setup.php>.
3. Enter the setup key, your name, email and a password of at least 12 characters containing a letter and a number.
4. After the account exists, setup closes automatically. Remove or rotate `ADMIN_SETUP_KEY` afterwards.

**Option B — command line**

```bash
php scripts/create-admin.php "Samson Musyoka" "admin@skmusyoka.in" "A-very-strong-passphrase-2026!"
```

Running the command again with the same email resets the password.

### 7. Sign in

Open <http://localhost:8000/admin/login.php> and sign in.

> The built-in server uses `router.php`, which mirrors the clean URLs in `.htaccess` for local development only.

---

## Environment variables

| Variable | Purpose | Default / example |
|---|---|---|
| `APP_NAME` | Site name used in content | `Samson Musyoka` |
| `APP_ENV` | Environment label | `production` |
| `APP_DEBUG` | Show PHP errors (never `true` in production) | `false` |
| `APP_URL` | Canonical base URL, no trailing slash | `https://skmusyoka.in` |
| `APP_TIMEZONE` | PHP timezone | `Africa/Nairobi` |
| `APP_KEY` | Long random secret used for keyed hashing (e.g. IP hash) | generate with `random_bytes(32)` |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_CHARSET` | MySQL/MariaDB connection | see `.env.example` |
| `CONTACT_EMAIL` | Public contact address shown on the site | `hello@skmusyoka.in` |
| `MAIL_TO` | Recipient for contact notifications | `hello@skmusyoka.in` |
| `MAIL_FROM` | From address for notification emails | `no-reply@skmusyoka.in` |
| `MAIL_FROM_NAME` | From display name | `SK Musyoka Website` |
| `BOOKING_URL` | Optional Calendly/Cal.com URL. When blank, CTAs point to the on-site contact form | blank |
| `ADMIN_SETUP_KEY` | One-time key for `/admin/setup.php`; remove after setup | `change-me-setup-key` |
| `LINKEDIN_URL` | LinkedIn profile for `sameAs` and footer | `https://www.linkedin.com/in/skmusyoka/` |
| `GITHUB_URL` | GitHub profile for `sameAs` and footer | `https://github.com/skmusyoka` |
| `X_URL` | X profile for `sameAs` and footer | `https://x.com/skmusyoka_` |

> Verify the social URLs, domain, and email values before launch. They are pre-filled with reasonable brand defaults, not confirmed account ownership.

---

## Database

`database.sql` creates nine tables:

| Table | Purpose |
|---|---|
| `services` | Service cards on the home page and footer |
| `projects` | Case studies with metrics JSON, tech stack, category, featured/published flags |
| `blog_posts` | Markdown insights with category, tags, read time and featured flag |
| `testimonials` | Client quotes shown on the home page |
| `contact_inquiries` | Contact form submissions with status, source and `mail_sent` flag |
| `admin_users` | Administrator accounts, lockout counters and last login |
| `site_content` | Published React site content (one JSON row with `version`, `updated_at`, `updated_by`) |
| `site_content_revisions` | History of every content save (version, JSON, note, `saved_by`, `created_at`) |
| `announcements` | Website-wide announcements: title, message, type, tone, display (banner / bar / popup), start + end dates, published flag |

It seeds four services and three sample testimonials. `scripts/seed.php` seeds the sample case studies and articles from `data/fallback.php`. Services and testimonials are managed directly in MySQL (for example with phpMyAdmin) or by editing the SQL; case studies and insights have full admin CRUD screens. The React site's content lives in `site_content`: `scripts/seed-content.php` seeds it from [`frontend/src/data/content.json`](frontend/src/data/content.json) (`--reset` restores the bundled default, `--status` prints the current version), and the first API call installs the tables automatically if they are missing. Edit it from `/app/admin/` or the PHP admin — every save is recorded in `site_content_revisions`.

### Public content fallback

- If MySQL is unreachable, public pages fall back to the content in `data/fallback.php` so the site does not crash for visitors.
- The contact form and admin panel **never pretend to succeed** without the database.
- Once the database is available, published database rows are used; drafts stay hidden.

### Markdown support

The built-in renderer in `includes/functions.php` supports:

- `##` and `###` headings (with automatic IDs and table of contents)
- Paragraphs, **bold**, *italic*, inline code and fenced code blocks
- Ordered and unordered lists, blockquotes, horizontal rules
- Links (restricted to `http://`, `https://`, `mailto:`, `tel:` and site-relative URLs)
- Pipe tables (wrapped in a horizontal-scroll container)
- Raw HTML is escaped, not executed

---

## Admin panel

Located at `/admin/login.php`:

- **Dashboard:** counts of case studies, insights and inquiries, recent activity and quick actions
- **Case Studies:** list, create, edit, publish/unpublish, feature, reorder, delete
- **Insights:** list, create, edit Markdown articles, tags, excerpt counter, estimated read time, delete
- **Inquiries:** filter by status (`new`, `read`, `replied`, `archived`), update status, reply by email, delete

The React content admin at **`/app/admin/`** uses the same `admin_users` accounts and session (`admin_authenticate()` in [`admin/bootstrap.php`](admin/bootstrap.php)) and adds full editing of every React site section, revision history, the shared inquiry inbox, announcement management and account management. It talks to `/api/admin/*.php` with CSRF tokens and optimistic locking, and never commits to GitHub.

- **Announcements:** create, edit, publish/unpublish and delete website-wide notices for public holidays, maintenance windows, service interruptions, special events and important updates. Each notice has a title, message, type, colour tone (info / warning / critical), display style (banner, notification bar or popup) and optional start/end dates. Live notices appear at the top of every page on both the React site (`/app/`) and the PHP pages; scheduled notices appear automatically when their start date arrives, and expired or unpublished notices disappear from the public site. Visitors can dismiss a notice, and the dismissal is remembered in `localStorage` (`skm-ann-dismissed:{id}:{updatedAt}`) until the notice is edited again.
- **Account:** edit the signed-in administrator's name and e-mail (the e-mail is the username for both `/app/admin/` and `/admin/`), change the password (requires the current password; at least 12 characters with a letter and a number), and add or remove other administrators. You cannot delete the account you are signed in with or the last remaining administrator, and removing an account ends its session immediately.

Security details:

- No default admin is included
- Login is rate-limited per account (5 failed attempts → 15-minute lockout)
- Sessions regenerate on login and expire after 2 hours of inactivity
- Logout is a POST request with CSRF protection
- All admin pages send `X-Robots-Tag`/meta robots `noindex, nofollow` and are blocked from indexing by `robots.txt`

---

## Contact form and email

The contact form appears on the home page and the contact page. It includes:

- Name, email, phone, company, service interest, budget range, message and privacy consent
- Honeypot field (`website`) that silently discards bot submissions
- Submit-timing check (at least 2 seconds, no more than 24 hours)
- 20-second per-session rate limit
- CSRF token and full server-side validation
- Storage in `contact_inquiries` **before** attempting email
- Plain-text notification sent to `MAIL_TO` via PHP `mail()`, with the visitor's email as `Reply-To`
- `mail_sent` is recorded so the admin inbox shows whether the email was handed off successfully

If the host does not provide a working `mail()` transport, configure sendmail or an SMTP relay in `php.ini`/hosting panel. Inquiries remain visible in the admin inbox even when email fails.

---

## SEO and entity disambiguation

This site is built to rank for **“Samson Musyoka”** and **“SK Musyoka”** as the cloud engineer, AWS solutions architect, n8n automation expert and ICT consultant in Nairobi — not any other person with a similar name.

- Base JSON-LD entities are defined once in `includes/schema.php` and combined into an `@graph` on every page:
  - `Person`: Samson Musyoka, alternate name “SK Musyoka”, job titles, `knowsAbout`, Nairobi address, `sameAs` (LinkedIn, GitHub, X), `disambiguatingDescription`
  - `WebSite`: `skmusyoka.in` with search action
  - `ProfessionalService`: service catalogue, area served, price range, contact point and `sameAs`
- Page-level nodes: `WebPage`, `CollectionPage`, `AboutPage`, `ContactPage`, `FAQPage`, `ItemList`, `BlogPosting`, `Article`, `BreadcrumbList` and case-study `CreativeWork`
- Visible disambiguation: an FAQ on the home page and a callout on the About page clearly state who Samson Musyoka is and is not
- Clean canonical URLs on every page (for example `/projects/aws-migration-for-nairobi-logistics-sme`)
- `sitemap.xml` is generated dynamically in PHP from published case studies and insights
- `robots.txt` allows public pages, blocks `/admin/`, internal folders and search query URLs, and points to the sitemap
- Open Graph and Twitter cards use `assets/img/og-cover.svg` and `@skmusyoka_` as creator

**Search Console checklist after launch**

1. Verify `https://skmusyoka.in` in Google Search Console and Bing Webmaster Tools.
2. Submit `https://skmusyoka.in/sitemap.xml`.
3. Validate structured data with the Schema Markup Validator and Google Rich Results Test.
4. Check the homepage and About page for the disambiguation FAQ/callout and update social URLs if needed.
5. Replace sample metrics and testimonials with verified facts (see below).

---

## Deployment

### Apache / LiteSpeed shared hosting (recommended)

1. Upload the repository contents to `public_html` (or a subfolder and point the domain document root to it).
2. Copy `.env.example` to `.env` and set production values:
   - `APP_ENV=production`, `APP_DEBUG=false`
   - `APP_URL=https://skmusyoka.in`
   - real database credentials, `APP_KEY`, `CONTACT_EMAIL`, mail settings
3. Create a MySQL database/user, import `database.sql`, then run `php scripts/seed.php` from SSH or your host's terminal.
4. Optionally run `php scripts/seed-content.php` to seed the React site content (the API seeds it automatically on first load if the tables are empty).
5. Create the admin account via `/admin/setup.php` (then remove `ADMIN_SETUP_KEY`) or `php scripts/create-admin.php`.
6. Enable SSL, then uncomment the HTTPS and non-www redirect blocks at the top of `.htaccess`.
7. Ensure `AllowOverride All` is enabled so `.htaccess` rewrites work.

After deploying, the full-stack app is available at `https://your-domain/app/` (React site) and `https://your-domain/app/admin/` (content admin); the API lives under `https://your-domain/api/`. The committed `app/` build means Node.js is **not** required on the host — rebuild locally and re-upload `app/` only when `frontend/` source changes.

### Nginx

Nginx does not read `.htaccess`. Use a configuration like this (adjust `root`, PHP-FPM socket and domain):

```nginx
server {
    listen 443 ssl http2;
    server_name skmusyoka.in;
    root /var/www/skmusyoka-portfolio;
    index index.php;

    # Block dotfiles and internal paths
    location ~ /\.(?!well-known) { deny all; }
    location ~ ^/(config|includes|data|scripts|frontend|admin/includes)/ { deny all; }
    location ~ ^/api/_ { deny all; }
    location ~* \.(sql|md|log|env|ini|bak|sh|lock)$ { deny all; }

    # Clean URLs
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /sitemap.xml { try_files $uri /sitemap.php; }

    location /about            { try_files $uri /about.php; }
    location /projects         { try_files $uri /projects.php; }
    location /insights         { try_files $uri /insights.php; }
    location /contact          { try_files $uri /contact.php; }
    location /privacy          { try_files $uri /privacy.php; }
    location ~ ^/projects/([a-zA-Z0-9-]+)$ { try_files $uri /project-detail.php?slug=$1; }
    location ~ ^/insights/([a-zA-Z0-9-]+)$ { try_files $uri /post.php?slug=$1; }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
    }

    error_page 404 /404.php;

    add_header X-Content-Type-Options "nosniff" always;
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    add_header Permissions-Policy "camera=(), microphone=(), geolocation=(), payment=()" always;
}

server {
    listen 80;
    server_name skmusyoka.in www.skmusyoka.in;
    return 301 https://skmusyoka.in$request_uri;
}
```

> Note: the Nginx snippet above routes `POST /contact` and other clean URLs through `index.php` via `try_files`; if you rely on the form posting to `/contact`, add explicit `location = /contact { try_files $uri /contact.php; }`-style rules that preserve the request method, or post to `contact.php` (Apache `.htaccess` already handles this with `QSA`). Test form submission after any Nginx customization.

### Production launch checklist

- [ ] `.env` exists outside version control and contains production values
- [ ] `APP_DEBUG=false`, `APP_ENV=production`, `APP_URL=https://skmusyoka.in`
- [ ] `APP_KEY` and `ADMIN_SETUP_KEY` are long random strings; remove `ADMIN_SETUP_KEY` after creating the admin
- [ ] Database imported, seeded and reachable; tables use `utf8mb4`
- [ ] Admin account created with a unique 12+ character password
- [ ] HTTPS enabled and the redirect rules in `.htaccess` uncommented
- [ ] `mail()` / SMTP tested by submitting a real inquiry
- [ ] Sample metrics, case studies, articles and testimonials replaced with verified content (see next section)
- [ ] Google Search Console / Bing verification and sitemap submitted
- [ ] PHP errors logged to a file outside the web root (or `display_errors=0`)

---

## Replacing the demo content before launch

The repository ships with **illustrative sample content** so the design and functionality can be reviewed immediately.

> **Important:** The sample case studies, numerical metrics, client labels and testimonials in `data/fallback.php` and `database.sql` are placeholders. Replace them with verified, approved facts and quotes from real engagements before publishing. Do not present illustrative figures as real client results.

Recommended steps:

1. Sign in to the admin panel and edit or replace the seeded **Case Studies** and **Insights**.
2. Update **Testimonials** and **Services** directly in MySQL (for example via phpMyAdmin) or by editing `database.sql` and re-importing where appropriate.
3. If updating the pre-seeded content is easier in code, edit `data/fallback.php`, then update existing rows in MySQL. `scripts/seed.php` only inserts missing slugs and will not overwrite existing rows.
4. Replace the brand defaults if any differ: `APP_URL`, `CONTACT_EMAIL`, `MAIL_TO`, `MAIL_FROM`, LinkedIn, GitHub and X URLs.
5. Optional: export `assets/img/og-cover.svg` to a 1200×630 **PNG/JPG** for wider social platform support, upload it, and update the `image` setting in `includes/header.php` and the default `image` key to the new file. SVG is used here to keep the repository image-free, but some social crawlers prefer raster images.
6. Optional: add real project/article photos via the admin **Cover image URL or path** field. Use `https://…` or a site-relative path such as `assets/img/my-cover.webp` (recommended 1200×750). Leave it blank to keep the built-in SVG cover art.

---

## Validation and CI

The GitHub Actions workflows in `.github/workflows/` run on every push and pull request to `main`:

- `ci.yml` — PHP syntax lint (`php -l`) across all PHP files on PHP 8.2 and 8.3, JavaScript syntax check (`node --check`) for every file in `assets/js/`, and XML well-formedness check for SVG files in `assets/img/`
Local checks you can run before pushing:

```bash
# PHP syntax
find . -name '*.php' -not -path './.git/*' -exec php -l {} \;

# JavaScript syntax
for f in assets/js/*.js; do node --check "$f"; done

# React frontend type-check, lint and build
cd frontend && npm ci && npm run lint && npm run build
```

Manual QA checklist:

- [ ] Home, About, Case Studies, Case Study detail, Insights, Article, Contact, Privacy and 404 pages render in light and dark mode
- [ ] 3D hero animation runs, pauses when scrolled away, and respects reduced motion
- [ ] Project filters and pagination work
- [ ] Mobile navigation opens/closes, traps focus visually, and closes with `Escape`
- [ ] Contact form validation, successful submission, DB record and notification email work
- [ ] Admin login, lockout, CRUD, inquiry status updates and logout work
- [ ] `/sitemap.xml` and `/robots.txt` return the expected content
- [ ] Rich Results Test reports no JSON-LD errors

---

## License

The source code is released under the [MIT License](LICENSE).

The brand name, personal biography, written articles, case-study copy, testimonial text, logo and illustrative cover artwork belong to Samson Musyoka (SK Musyoka) and are not licensed for reuse as someone else's portfolio content without permission. Replace all sample content before publishing your own version.

---

## Contact

- **Website:** <https://skmusyoka.in>
- **Email:** hello@skmusyoka.in
- **LinkedIn:** <https://www.linkedin.com/in/skmusyoka/>
- **GitHub:** <https://github.com/skmusyoka>
- **X:** <https://x.com/skmusyoka_>

Built for Samson Musyoka (SK Musyoka) — Cloud Engineer, AWS Solutions Architect, n8n Automation Expert and ICT Consultant, Nairobi, Kenya.
