import type { IconName } from '../data/icons'

type IconProps = {
  name: string
  className?: string
}

const paths: Record<IconName, React.ReactNode> = {
  cloud: (
    <>
      <path d="M7.2 18.2h9.6a3.7 3.7 0 0 0 .5-7.36A5.6 5.6 0 0 0 6.7 9.6a4.3 4.3 0 0 0 .5 8.6Z" />
      <path d="M9.2 14.4h5.6" />
    </>
  ),
  workflow: (
    <>
      <rect x="3.5" y="4.5" width="5" height="4.5" rx="1" />
      <rect x="15.5" y="15" width="5" height="4.5" rx="1" />
      <rect x="15.5" y="4.5" width="5" height="4.5" rx="1" />
      <path d="M8.5 6.75h7M6 9v4.2a3 3 0 0 0 3 3h6.5" />
    </>
  ),
  systems: (
    <>
      <path d="M12 3.2 4.8 6v5.3c0 4.35 2.95 8.2 7.2 9.5 4.25-1.3 7.2-5.15 7.2-9.5V6L12 3.2Z" />
      <path d="m8.8 12 2.15 2.15L15.4 9.7" />
    </>
  ),
  container: (
    <>
      <path d="M4 8.2 12 4l8 4.2v7.6L12 20l-8-4.2V8.2Z" />
      <path d="M4 8.2 12 12.4l8-4.2M12 12.4V20" />
      <path d="M8.5 6.1 16.5 10.3" />
    </>
  ),
  terminal: (
    <>
      <rect x="3" y="4.5" width="18" height="15" rx="2.2" />
      <path d="m7 9 3 3-3 3M12.5 15H17" />
    </>
  ),
  code: (
    <>
      <path d="m8.3 7.2-4.6 4.8 4.6 4.8M15.7 7.2l4.6 4.8-4.6 4.8M13.5 5.5l-3 13" />
    </>
  ),
  database: (
    <>
      <ellipse cx="12" cy="6.2" rx="7.2" ry="3" />
      <path d="M4.8 6.2v5.6c0 1.66 3.22 3 7.2 3s7.2-1.34 7.2-3V6.2" />
      <path d="M4.8 11.8v5.6c0 1.66 3.22 3 7.2 3s7.2-1.34 7.2-3v-5.6" />
    </>
  ),
  api: (
    <>
      <circle cx="6.5" cy="6.5" r="2.2" />
      <circle cx="17.5" cy="17.5" r="2.2" />
      <circle cx="17.5" cy="6.5" r="2.2" />
      <path d="M8.7 6.5h6.6M6.5 8.7v3.6a2 2 0 0 0 2 2h6.8v1" />
    </>
  ),
  layers: (
    <>
      <path d="m12 3.5 8.5 4.4L12 12.3 3.5 7.9 12 3.5Z" />
      <path d="m4.2 11.6 7.8 4 7.8-4M4.2 15.4l7.8 4 7.8-4" />
    </>
  ),
  activity: (
    <>
      <path d="M3 12h4.2l2.2-5.6 4.4 11.2 2.2-5.6H21" />
    </>
  ),
  branch: (
    <>
      <circle cx="6.5" cy="5.5" r="2" />
      <circle cx="6.5" cy="18.5" r="2" />
      <circle cx="17.5" cy="8.5" r="2" />
      <path d="M6.5 7.5v9M8.5 7.2c3.6 0 7 .8 7 1.3" />
    </>
  ),
  arrowRight: (
    <>
      <path d="M4 12h15M13.5 6.5 19 12l-5.5 5.5" />
    </>
  ),
  arrowUpRight: (
    <>
      <path d="M7 17 17 7M8 7h9v9" />
    </>
  ),
  calendar: (
    <>
      <rect x="3.5" y="5.2" width="17" height="15" rx="2.2" />
      <path d="M7.5 3.5v3.4M16.5 3.5v3.4M3.5 9.7h17" />
    </>
  ),
  mail: (
    <>
      <rect x="3" y="5" width="18" height="14" rx="2.2" />
      <path d="m4 7 8 6 8-6" />
    </>
  ),
  pin: (
    <>
      <path d="M12 21s6.5-5.5 6.5-11a6.5 6.5 0 1 0-13 0c0 5.5 6.5 11 6.5 11Z" />
      <circle cx="12" cy="10" r="2.1" />
    </>
  ),
  sun: (
    <>
      <circle cx="12" cy="12" r="4" />
      <path d="M12 2.5v2.2M12 19.3v2.2M4.6 4.6l1.6 1.6M17.8 17.8l1.6 1.6M2.5 12h2.2M19.3 12h2.2M4.6 19.4l1.6-1.6M17.8 6.2l1.6-1.6" />
    </>
  ),
  moon: (
    <>
      <path d="M20 14.2A8.2 8.2 0 0 1 9.8 4a8.2 8.2 0 1 0 10.2 10.2Z" />
    </>
  ),
  menu: (
    <>
      <path d="M4 7h16M4 12h16M4 17h16" />
    </>
  ),
  close: (
    <>
      <path d="m6 6 12 12M18 6 6 18" />
    </>
  ),
  check: (
    <>
      <path d="m4.5 12.5 4.6 4.6L19.5 6.8" />
    </>
  ),
  spark: (
    <>
      <path d="M12 2.8 13.8 9l6.2 1.8-6.2 1.8L12 18.8l-1.8-6.2L4 10.8 10.2 9 12 2.8Z" />
      <path d="M18.8 16.2 19.6 18l1.8.8-1.8.8-.8 1.8-.8-1.8-1.8-.8 1.8-.8.8-1.8Z" />
    </>
  ),
  clock: (
    <>
      <circle cx="12" cy="12" r="8.5" />
      <path d="M12 7.2V12l3.2 2" />
    </>
  ),
  linkedin: (
    <>
      <rect x="3.2" y="3.2" width="17.6" height="17.6" rx="2.4" />
      <path d="M7.6 10v6.8M7.6 7.4v.1M11.4 16.8V10M11.4 13c0-1.8 1-3 2.6-3 1.7 0 2.4 1.1 2.4 3v3.8" />
    </>
  ),
  github: (
    <>
      <path d="M9 19.2c-4.2 1.3-4.2-2.1-6-2.6M15 21v-3.3c0-.9-.1-1.4-.5-1.9 2.7-.3 5.5-1.3 5.5-5.9a4.6 4.6 0 0 0-1.3-3.2 4.2 4.2 0 0 0-.1-3.2s-1-.3-3.4 1.3a11.5 11.5 0 0 0-6 0C6.8 2.9 5.8 3.2 5.8 3.2a4.2 4.2 0 0 0-.1 3.2 4.6 4.6 0 0 0-1.3 3.2c0 4.6 2.8 5.6 5.5 5.9-.4.5-.5 1-.5 1.9V21" />
    </>
  ),
  x: (
    <>
      <path d="M4.5 4.5 19.5 19.5M19.5 4.5 4.5 19.5" />
    </>
  ),
}

export function Icon({ name, className = 'icon' }: IconProps) {
  const glyph = paths[name as IconName] ?? paths.spark
  return (
    <svg
      className={className}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth="1.6"
      strokeLinecap="round"
      strokeLinejoin="round"
      aria-hidden="true"
      focusable="false"
    >
      {glyph}
    </svg>
  )
}
