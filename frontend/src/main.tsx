import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import '@fontsource-variable/space-grotesk'
import '@fontsource-variable/inter'
import '@fontsource-variable/jetbrains-mono'
import './index.css'
import { loadSiteContent } from './data/content'

async function start() {
  // Load the published content from MySQL (via /api/content.php) before the app
  // renders, so module-level values such as the hero name are computed once
  // from live data. Falls back to the bundled content.json when offline.
  await loadSiteContent()
  const { default: App } = await import('./App')
  createRoot(document.getElementById('root')!).render(
    <StrictMode>
      <App />
    </StrictMode>,
  )
}

void start()
