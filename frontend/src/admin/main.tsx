import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import '@fontsource-variable/space-grotesk'
import '@fontsource-variable/inter'
import '@fontsource-variable/jetbrains-mono'
import './admin.css'
import { AdminApp } from './AdminApp'

const container = document.getElementById('root')
if (!container) throw new Error('Admin root element not found')

createRoot(container).render(
  <StrictMode>
    <AdminApp />
  </StrictMode>,
)
