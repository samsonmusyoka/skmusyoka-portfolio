# Samson Musyoka — React Portfolio Frontend

Dark-mode personal site for **Samson Musyoka**, Cloud Engineer, AWS Solutions Architect & n8n Automation Expert (Nairobi → worldwide).

Built with **React 19 + TypeScript + Tailwind CSS v4 + React Three Fiber + drei + Framer Motion**, bundled by Vite.

- Local production build (base `/skmusyoka-portfolio/`): <http://127.0.0.1:4173/skmusyoka-portfolio/>
- Live on GitHub Pages: <https://samsonmusyoka.github.io/skmusyoka-portfolio/>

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
| Copy, metrics, links | [`src/data/content.ts`](src/data/content.ts) | Single source of truth for brand facts, services, process steps, case studies, tech stack, insights and contact details. |
| Design tokens | [`src/index.css`](src/index.css) | CSS custom properties for both themes, typography (Space Grotesk / Inter / JetBrains Mono via Fontsource), glass cards, buttons, layout and responsive rules. |

The contact form is static-host friendly: it validates client-side, focuses the first invalid field, then opens the visitor's email app with a pre-filled message and shows an honest status message. It never pretends a server received the message.

---

## Project structure

```text
frontend/
├── index.html                  # Metadata, theme bootstrap, favicon, #root
├── public/                     # Favicon, OG cover and brand logo copies
├── src/
│   ├── main.tsx                # Fonts, CSS and app mount
│   ├── App.tsx                 # Page shell, theme + reduced-motion state
│   ├── index.css               # Design system, themes, components, responsive rules
│   ├── data/content.ts         # All site copy and structured content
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

## Design notes

- Palette: deep navy `#050B1A → #0A1730`, cyan → azure `#22D3EE → #3B82F6`, amber `#F59E0B` reserved for live/active indicators.
- Glass cards: `1px rgba(255,255,255,.10)` border, 6–8% white fill, 16px blur, 18px radius, soft cyan hover glow.
- Type: Space Grotesk headings, Inter body, JetBrains Mono labels — all self-hosted through Fontsource (no third-party font requests).
- No stock photography, no generic gradient blobs, no emoji, no lorem ipsum, no video background.
