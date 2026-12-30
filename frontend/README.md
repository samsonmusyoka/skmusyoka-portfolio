# Samson Musyoka — React Portfolio (full-stack, served by the PHP app)

Dark-mode personal site for **Samson Musyoka**, Cloud Engineer, AWS Solutions Architect & n8n Automation Expert (Nairobi → worldwide), as the React front of the PHP 8 + MySQL application in the repository root.

Built with **React 19 + TypeScript + Tailwind CSS v4 + React Three Fiber + drei + Framer Motion**, bundled by Vite into [`../app`](../app) and served at `/app/` by PHP.

- **Public site:** `/app/` — local: <http://127.0.0.1:8000/app/>
- **Content admin (add / edit / delete / reorder every section, manage announcements + admin accounts and read inquiries):** `/app/admin/` — local: <http://127.0.0.1:8000/app/admin/>
- **JSON API (same origin, MySQL):** `/api/` — `content.php`, `announcements.php`, `contact.php`, `admin/session.php`, `admin/login.php`, `admin/logout.php`, `admin/content.php`, `admin/inquiries.php`, `admin/announcements.php`, `admin/account.php`, `admin/accounts.php`

---

## What is in here

| Area | Details |
|---|---|
| Hero scene | A full-viewport React Three Fiber scene: a cloud of ~2,000 glowing particles around a pulsing core, six orbiting glass tech pills (AWS, n8n, Docker, Linux, APIs, MySQL) linked to the core by animated bezier lines carrying travelling data packets. Cursor parallax (±6°, damped), node repulsion from the pointer and a scroll dolly that pushes the camera deeper. |
| Sections | Services, a 4-step process timeline with a scroll-filled progress rail, case studies with count-up metrics and full "Read the build" dialogs, a pausable tech marquee, insights with article dialogs, and a booking form beside a contact panel. |
| Theme | Dark-first (`#050B1A → #0A1730`, blueprint grid, cyan → azure gradients, amber only for live indicators) with a working light theme toggle. Persisted in `localStorage` (`skm-theme`) and applied before first paint by an inline script in `index.html`. |
| Motion | Framer Motion scroll reveals (fade + 24px rise, 60ms sibling stagger, `cubic-bezier(0.22, 1, 0.36, 1)`), count-up numbers, gradient button lift/glow. |
| Fallbacks | Below 768px **or** when WebGL is unavailable, the hero switches to a 2D canvas renderer (`HeroCanvas2D`) with reduced particle count (420) and the same orbiting pills, links and packets. The three.js bundle is lazy-loaded and wrapped in an error boundary. |
| Accessibility | `prefers-reduced-motion` freezes animation and renders a static composition, skip link, visible `:focus-visible` rings, semantic landmarks, keyboard-operable dialogs (`<dialog>` with Escape/backdrop close), labelled form fields with inline errors. |
| Content admin | A second Vite entry at `/app/admin/` (see [Content admin](#content-admin)) edits every section of the site and saves straight to MySQL through the PHP API (`/api/admin/content.php`). |
| Full stack | React SPA at `/app/` pulls its content from MySQL via `GET /api/content.php` (ETag/304) with the bundled [`src/data/content.json`](src/data/content.json) as fallback; the booking form POSTs to `/api/contact.php` and is stored in `contact_inquiries`. Admin signs in against the same `admin_users` table as the PHP admin at `/admin/`. |
| Announcements | `Announcements.tsx` fetches live notices from `GET /api/announcements.php` and renders banners / notification bars in a fixed top stack (`--announce-offset` pushes the header and hero down) plus a centred popup `<dialog>`. Dismissals live in `localStorage` under `skm-ann-dismissed:{id}:{updatedAt}`, shared with the PHP site, so an edited notice is shown again. |

---

## Getting started

Requires **Node.js 20.19+ (22 LTS recommended)** and npm to build the bundle; **PHP 8.1+** with `pdo_mysql` and **MySQL 8 / MariaDB 10.6+** to run the app (see the [root README](../README.md)).

```bash
cd frontend
npm install
npm run dev        # Vite dev server on :5173 (base /app/), proxies /api → http://127.0.0.1:8000
npm run build      # tsc -b && vite build → ../app/ (committed, served by PHP)
npm run lint       # oxlint
```

Run the full stack locally from the repository root:

```bash
php -S 127.0.0.1:8000 router.php
```

Then open <http://127.0.0.1:8000/app/> and <http://127.0.0.1:8000/app/admin/>.

---

## Configuration

| Setting | Where | Notes |
|---|---|---|
| `base` | [`vite.config.ts`](vite.config.ts) | `/app/` — the path the PHP app serves the SPA from. `build.outDir` is `../app`, so the committed build output ships with the PHP application. |
| `VITE_API_BASE` | optional env var at build time | Base URL for the JSON API. Defaults to `/api` (same origin). |
| `VITE_BOOKING_URL` | optional env var at build time | Real Calendly/Cal.com URL used by the "Free consultation" link. When unset, the link opens a pre-filled `mailto:` to `hello@skmusyoka.in`. |
| Site content | [`src/data/content.json`](src/data/content.json) | Bundled default and offline fallback. At runtime the live content comes from MySQL through `GET /api/content.php`; [`src/data/content.ts`](src/data/content.ts) types it (`SiteContent`), validates the shape and exports live bindings updated by `loadSiteContent()`. A structurally invalid JSON fails the build. |
| Design tokens | [`src/index.css`](src/index.css) | CSS custom properties for both themes, typography (Space Grotesk / Inter / JetBrains Mono via Fontsource), glass cards, buttons, layout and responsive rules. |

The contact form POSTs JSON to `/api/contact.php` (honeypot, submit-timing check, server-side field validation, 20-second rate limit). The inquiry is stored in `contact_inquiries` before a notification email is attempted, and the form shows the server's confirmation or field errors.

---

## Project structure

```text
frontend/
├── index.html                  # Metadata, theme bootstrap, favicon, #root
├── admin/index.html            # Second Vite entry: /admin/ content admin (noindex)
├── public/                     # Favicon, OG cover and brand logo copies
├── src/
│   ├── main.tsx                # Fonts, CSS and app mount
│   ├── App.tsx                 # Page shell, theme + reduced-motion state
│   ├── index.css               # Design system, themes, components, responsive rules
│   ├── data/
│   │   ├── content.json        # Editable site content (single source of truth)
│   │   ├── content.ts          # Types + typed exports of each content section
│   │   ├── validate.ts         # Shared content rules (used by the admin)
│   │   └── icons.ts            # Allowed icon names
│   ├── admin/                  # Content admin app (separate CSS, never bundled into the site)
│   │   ├── main.tsx            # Admin mount
│   │   ├── AdminApp.tsx        # Session state, draft/snapshot, 11 tabs, publish, history dialog
│   │   ├── Login.tsx           # Email + password sign-in card (PHP session, same account as /admin/)
│   │   ├── api.ts              # Same-origin /api/admin/* calls with X-CSRF-Token and typed errors
│   │   ├── config.ts           # Site base, PHP admin URL, setup URL, default content path
│   │   ├── fields.tsx / ids.ts # Form fields and repeating list editors
│   │   ├── admin.css           # Admin design (dark only)
│   │   └── tabs/               # Brand, Nav & Footer, Services, About & Process, Case studies,
│   │                           # Tech stack, Insights, Contact, Announcements, Inquiries, Account
│   ├── lib/                    # API_BASE, easing constants, announcement labels/keys, asset helper
│   ├── hooks/                  # useTheme, usePrefersReducedMotion/useMediaQuery, useActiveSection
│   ├── components/
│   │   ├── Background.tsx      # Blueprint grid + starfield
│   │   ├── Announcements.tsx   # Live banners / notification bars + dismissible popup dialog
│   │   ├── Header.tsx          # Sticky glass nav, active section, theme toggle, mobile panel
│   │   ├── Hero.tsx            # Hero copy, status pill, CTAs
│   │   ├── HeroVisual.tsx      # Stage + tech-stack card
│   │   ├── HeroScene.tsx       # Lazy WebGL loader, error boundary, 2D switch
│   │   ├── HeroCanvas2D.tsx    # Canvas 2D fallback (<768px or no WebGL)
│   │   ├── Services.tsx        # 3 service cards
│   │   ├── Process.tsx         # About band + 4-step timeline
│   │   ├── CaseStudies.tsx     # Metric cards + "Read the build" dialogs
│   │   ├── TechMarquee.tsx     # Pausable tech marquee
│   │   ├── Insights.tsx        # Article cards + dialogs
│   │   ├── Contact.tsx         # Booking form + contact panel
│   │   ├── Footer.tsx          # Footer navigation and socials
│   │   ├── Dialog.tsx          # Native <dialog> wrapper
│   │   ├── CountUp.tsx / Reveal.tsx / Icons.tsx
│   │   └── ...
│   └── scene/
│       ├── CloudScene.tsx      # React Three Fiber scene (lazy chunk)
│       └── cloudLayout.ts      # Three-free particle/orbit generation
├── vite.config.ts
└── package.json
```

---

## Deployment (PHP 8 + MySQL host)

This is a full-stack app, not a static site: GitHub Pages cannot host it because it needs PHP and MySQL. It deploys together with the PHP application in the repository root:

1. `npm run build` writes the production bundle to [`../app`](../app) (`base: '/app/'`). The `app/` folder is committed, so a PHP host does not need Node.js.
2. On the host, upload the repository (including `app/` and `api/`) to the document root, import [`../database.sql`](../database.sql) (it creates `site_content` and `site_content_revisions` alongside the PHP site tables), configure `.env`, and create an admin account (see the root README for the full steps).
3. `router.php` (local) and `.htaccess` (Apache/LiteSpeed) serve `/app/` and `/app/admin/` from `app/`, static assets directly, and route `/api/*.php` to PHP.
4. Optionally seed the default content with `php scripts/seed-content.php` — the first API call does this automatically if the tables are empty. Public content is then served from MySQL at `/api/content.php`, and admin saves go live instantly (no rebuild, no commit).

> Note: the three.js scene chunk is intentionally large (~950 KB raw, ~250 KB gzip). It is lazy-loaded only after the page shell renders, so it does not block first paint. Vite prints a non-blocking chunk-size warning for it.

---

## Content admin

**URL:** `/app/admin/` (also linked as "Admin" in the site footer; local: <http://127.0.0.1:8000/app/admin/>).

The admin is part of the PHP + MySQL app and has no static/GitHub-token mode:

- **Sign in** with the same email and password as the PHP admin at `/admin/` (table `admin_users`). The API starts a PHP session (`/api/admin/login.php`), sets an HTTP-only session cookie and returns a CSRF token that every later request sends as `X-CSRF-Token`. No default account is seeded; create one at `/admin/setup.php` or with `php scripts/create-admin.php`. Five failed attempts lock the account for 15 minutes.
- **Session:** on load the admin calls `GET /api/admin/session.php` and restores the signed-in editor if the session is still valid. Signing out calls `POST /api/admin/logout.php` with the CSRF token.
- **No GitHub token, no repository commit, no deploy polling.** "Publish changes" calls `PUT /api/admin/content.php` and the change is live at `/app/` on the next request.

### API endpoints used by the admin

| Endpoint | Methods | Purpose |
|---|---|---|
| `/api/content.php` | `GET` | Public published content with `ETag: W/"content-v{version}"` and `304` support |
| `/api/announcements.php` | `GET` | Public live announcements (published and inside their start/end window, popups first) |
| `/api/contact.php` | `POST` | Stores a booking inquiry in `contact_inquiries` and sends notification email |
| `/api/admin/session.php` | `GET` | Current admin user + CSRF token |
| `/api/admin/login.php` | `POST` | Sign in (CSRF-protected body `{email, password}`) |
| `/api/admin/logout.php` | `POST` | End the admin session |
| `/api/admin/content.php` | `GET`, `PUT` | Load content + revisions (or `?revision=N`); save content with a version check |
| `/api/admin/inquiries.php` | `GET`, `PATCH`, `DELETE` | List the latest 100 inquiries, update status, delete |
| `/api/admin/announcements.php` | `GET`, `POST`, `PUT`, `DELETE` | List every announcement with its status (`live` / `scheduled` / `expired` / `draft`); create, edit, delete (422 `{code: "validation", fields}` on bad input) |
| `/api/admin/account.php` | `GET`, `PUT`, `POST` | Own profile (name + email = sign-in username); `POST` changes the password (current password required, 12+ chars with a letter and a number) and rotates the session + CSRF token |
| `/api/admin/accounts.php` | `GET`, `POST`, `DELETE` | List administrators, create one, delete one (refuses self-deletion `{code: "self"}` and the last admin `{code: "last_admin"}`) |

All admin endpoints use the same session as `/admin/`, verify CSRF with `hash_equals()` and return a JSON envelope (`{ok: true, …}` or `{ok: false, error, code?, issues?, fields?, currentVersion?}` with statuses 400/401/403/404/409/422/423/429/503).

### What you can edit

The eight content tabs edit the `site_content` row (JSON in MySQL), with add / edit / delete / reorder (↑ ↓) on every list, plus Announcements, Inquiries and Account tabs:

| Tab | Covers |
|---|---|
| Brand & Hero | SEO title/description, brand name, role, status pill, email, location, response time, booking URL, social links, header CTA and hero copy |
| Nav & Footer | Navigation links (label + section anchor, up to 6) and footer copy |
| Services | Section copy + service cards with icon, outcomes and slug |
| About & Process | About band copy + process steps |
| Case studies | Section/dialog copy + case studies (metric, stack, problem, architecture, result) |
| Tech stack | Six hero tech pills, marquee copy, tech stack items with icons |
| Insights | Section/dialog copy + articles (category, date, read time, excerpt, body) |
| Contact | Booking form labels/placeholders/notes, contact panel copy, project types |
| Announcements | Website-wide notices: title, message, type (public holiday, maintenance, service interruption, special event, important update), tone (info / warning / critical), display (banner, notification bar, popup), start + optional end date, published toggle; live count badge on the tab |
| Inquiries | Contact-form submissions from both `/app/` and the PHP site: read, update status (new / read / replied / archived), delete |
| Account | Signed-in admin's name + email, password change, and the administrator list with add / delete |

Before publishing, the draft is checked against [`src/data/validate.ts`](src/data/validate.ts) (required fields, 1–6 items for the main lists, exactly 6 tech pills, valid section anchors, email/URL/date formats, unique ids) and again on the server by `site_content_validate()` in [`../includes/site-content.php`](../includes/site-content.php), which mirrors the same rules. Invalid drafts are listed in the dialog instead of being saved and the API answers `422 {code: "validation", issues}`.

**Publishing** sends the draft, the version it was loaded from and an optional note. The server locks the row, compares versions and returns `409 {code: "conflict", currentVersion}` if someone else saved in the meantime, so an edit is never silently overwritten. Each save writes a row to `site_content_revisions` with the note and the admin's email. The **History** dialog lists the last 20 revisions and can load any older version into the editor.

The admin page is `noindex, nofollow` and ships no content data of its own; if the database is unavailable it shows a clear error and does not pretend to save. To change the API base, set `VITE_API_BASE` at build time (see [`src/lib/api.ts`](src/lib/api.ts)).

---

## Design notes

- Palette: deep navy `#050B1A → #0A1730`, cyan → azure `#22D3EE → #3B82F6`, amber `#F59E0B` reserved for live/active indicators.
- Glass cards: `1px rgba(255,255,255,.10)` border, 6–8% white fill, 16px blur, 18px radius, soft cyan hover glow.
- Type: Space Grotesk headings, Inter body, JetBrains Mono labels — all self-hosted through Fontsource (no third-party font requests).
- No stock photography, no generic gradient blobs, no emoji, no lorem ipsum, no video background.
