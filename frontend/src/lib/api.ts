/**
 * Base path of the PHP JSON API (same origin as the app).
 * Override at build time with VITE_API_BASE, e.g. "/skmusyoka/api".
 */
const configured = (import.meta.env.VITE_API_BASE as string | undefined)?.trim()

export const API_BASE = (configured && configured.length > 0 ? configured : '/api').replace(/\/+$/, '')
