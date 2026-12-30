# Samson Musyoka — React Portfolio Frontend

Dark-mode personal site for **Samson Musyoka**, Cloud Engineer, AWS Solutions Architect & n8n Automation Expert (Nairobi → worldwide).

Built with **React 19 + TypeScript + Tailwind CSS v4 + React Three Fiber + drei + Framer Motion**, bundled by Vite.

- Local production build (base `/skmusyoka-portfolio/`): <http://127.0.0.1:4173/skmusyoka-portfolio/>
- Live on GitHub Pages: <https://samsonmusyoka.github.io/skmusyoka-portfolio/>
- Content admin (add / edit / delete / reorder every section): <https://samsonmusyoka.github.io/skmusyoka-portfolio/admin/>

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
| Content admin | A second Vite entry at `/admin/` (see [Content admin](#content-admin)) edits every section of the site and publishes by committing [`src/data/content.json`](src/data/content.json) to `main` through the GitHub Contents API. |

---

## Getting started

Requires **Node.js 20.19+ (22 LTS recommended)** and npm.

```bash
cd frontend
npm install
npm run dev        # Vite dev server (served under /skmusyoka-portfolio/)
npm run build      # tsc -b && vite build → dist/
npm run preview    # serve the production build locally on port 4173
npm run lint       # oxlint
```

Production preview URL: `http://127.0.0.1:4173/skmusyoka-portfolio/`

---

## Configuration

| Setting | Where | Notes |
|---|---|---|
| `base` | [`vite.config.ts`](vite.config.ts) | `/skmusyoka-portfolio/` — matches the GitHub Pages project-site path. Change it if you host at a domain root. |
| `VITE_BOOKING_URL` | optional env var at build time | Real Calendly/Cal.com URL used by the "Free consultation" link. When unset, the link opens a pre-filled `mailto:` to `hello@skmusyoka.in`. |
| Site content | [`src/data/content.json`](src/data/content.json) | Single source of truth for all copy, brand facts, nav, services, process steps, case studies, tech stack, insights and contact details. Edited through the admin or directly in the file. [`src/data/content.ts`](src/data/content.ts) types it (`SiteContent`) and exports sections; a structurally invalid JSON fails the build. |
| Design tokens | [`src/index.css`](src/index.css) | CSS custom properties for both themes, typography (Space Grotesk / Inter / JetBrains Mono via Fontsource), glass cards, buttons, layout and responsive rules. |

The contact form is static-host friendly: it validates client-side, focuses the first invalid field, then opens the visitor's email app with a pre-filled message and shows an honest status message. It never pretends a server received the message.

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
│   │   ├── AdminApp.tsx        # Auth state, draft/snapshot, 8 tabs, publish + deploy polling
│   │   ├── Login.tsx           # GitHub token sign-in card with setup steps
│   │   ├── github.ts           # Contents + Actions API calls (fetch, base64, errors)
│   │   ├── config.ts           # Repo, branch, content path, token storage key
│   │   ├── fields.tsx / ids.ts # Form fields and repeating list editors
│   │   ├── admin.css           # Admin design (dark only)
│   │   └── tabs/               # Brand, Nav & Footer, Services, About & Process,
│   │                           # Case studies, Tech stack, Insights, Contact
│   ├── lib/                    # Easing constants and base-path asset helper
│   ├── hooks/                  # useTheme, usePrefersReducedMotion/useMediaQuery, useActiveSection
│   ├── components/
│   │   ├── Background.tsx      # Blueprint grid + starfield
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

## Deployment (GitHub Pages)

The workflow at [`.github/workflows/pages.yml`](../.github/workflows/pages.yml) builds this folder and publishes `frontend/dist` to GitHub Pages on every push to `main` that touches `frontend/` or the workflow file (and on manual `workflow_dispatch`).

One-time repository setup: **Settings → Pages → Build and deployment → Source: GitHub Actions**.

The build uses Node 22 with npm cache, runs `npm ci` and `npm run build`, uploads the Pages artifact with `actions/upload-pages-artifact`, and deploys with `actions/deploy-pages`.

> Note: the three.js scene chunk is intentionally large (~950 KB raw, ~250 KB gzip). It is lazy-loaded only after the page shell renders, so it does not block first paint. Vite prints a non-blocking chunk-size warning for it.

---

## Content admin

**URL:** <https://samsonmusyoka.github.io/skmusyoka-portfolio/admin/> (also linked as "Admin" in the site footer; local build: `http://127.0.0.1:4173/skmusyoka-portfolio/admin/`).

GitHub Pages is static hosting, so the admin does not keep a database or server of its own. Instead it signs in with a GitHub token stored **only in your browser** and commits [`src/data/content.json`](src/data/content.json) to `main`; the existing Pages workflow then rebuilds and redeploys the site (usually under a minute). The admin shows the deploy status by polling the workflow run for that commit.

### One-time setup: create a fine-grained token

1. Open <https://github.com/settings/personal-access-tokens/new>.
2. **Token name:** e.g. `portfolio-admin`. **Expiration:** your choice (90 days or custom).
3. **Repository access:** Only select repositories → `samsonmusyoka/skmusyoka-portfolio`.
4. **Permissions:** Repository permissions → **Contents: Read and write** (Metadata: Read is added automatically). Optional: **Actions: Read-only** so the admin can show "Live" once the redeploy finishes; without it, it still publishes and links to the workflow page.
5. Generate the token and paste it into the admin login screen. Choose "Remember this token on this device" to keep it in `localStorage` instead of `sessionStorage`, and "Sign out" on a shared computer to clear it.

### What you can edit

All eight tabs write to the same JSON file, with add / edit / delete / reorder (↑ ↓) on every list:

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

Before publishing, the draft is checked against [`src/data/validate.ts`](src/data/validate.ts) (required fields, 1–6 items for the main lists, exactly 6 tech pills, valid section anchors, email/URL/date formats, unique ids). "Publish changes" opens a dialog that lists any issues instead of committing, and even a hand-edited `content.json` that breaks the `SiteContent` type fails `tsc -b` so the previous live version stays online.

Publishing keeps the previous file SHA and sends it with the commit; if someone else changed the file in the meantime GitHub answers 409 and the admin asks you to reload first, so no edit is silently overwritten. The admin page is `noindex, nofollow` and ships no content data of its own.

> To change the repository, branch or content path, edit [`src/admin/config.ts`](src/admin/config.ts).

---

## Design notes

- Palette: deep navy `#050B1A → #0A1730`, cyan → azure `#22D3EE → #3B82F6`, amber `#F59E0B` reserved for live/active indicators.
- Glass cards: `1px rgba(255,255,255,.10)` border, 6–8% white fill, 16px blur, 18px radius, soft cyan hover glow.
- Type: Space Grotesk headings, Inter body, JetBrains Mono labels — all self-hosted through Fontsource (no third-party font requests).
- No stock photography, no generic gradient blobs, no emoji, no lorem ipsum, no video background.
