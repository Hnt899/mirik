import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

export default defineConfig({
  plugins: [react()],
  server: {
    port: 5173,
    host: true,
    // Опционально: проксирование запросов к API (если нужен)
    // proxy: {
    //   '/api': {
    //     target: 'http://glass-admin.local',
    //     changeOrigin: true,
    //   },
    // },
  },
  build: {
    outDir: 'dist',
    sourcemap: false,
  },
})

