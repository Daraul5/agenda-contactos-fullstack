import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import tailwindcss from '@tailwindcss/vite'

// base: './' permite desplegar en cualquier subdirectorio de GitHub Pages.
export default defineConfig({
  base: './',
  plugins: [vue(), tailwindcss()],
  server: {
    port: 5173,
  },
})
