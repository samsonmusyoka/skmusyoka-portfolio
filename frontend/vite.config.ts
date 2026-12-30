import tailwindcss from '@tailwindcss/vite'
import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

// GitHub Pages project site: https://samsonmusyoka.github.io/skmusyoka-portfolio/
export default defineConfig({
  base: '/skmusyoka-portfolio/',
  plugins: [react(), tailwindcss()],
  build: {
    target: 'es2022',
    cssCodeSplit: true,
    sourcemap: false,
  },
})
