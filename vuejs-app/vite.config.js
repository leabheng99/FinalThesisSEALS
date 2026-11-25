import { fileURLToPath, URL } from 'node:url'

import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'

// https://vite.dev/config/
export default defineConfig({
  plugins: [vue()],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url)),
    },
  },
  server: {
    host: '0.0.0.0',
    port: 5173,
    strictPort: true,
    hmr: {
      // Browser reaches the dev server through the host-mapped port
      clientPort: 5273,
    },
    watch: {
      // Bind-mounted folders on Windows/macOS do not emit file events inside Docker
      usePolling: true,
      interval: 1000,
    },
  },
})
