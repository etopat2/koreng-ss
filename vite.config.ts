import tailwindcss from '@tailwindcss/vite'
import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vite'
import laravel from 'laravel-vite-plugin'
import { VitePWA } from 'vite-plugin-pwa'

export default defineConfig({
  publicDir: 'public',
  build: { copyPublicDir: false },
  plugins: [
    laravel({
      input: ['resources/css/app.css', 'resources/js/app.ts', 'resources/js/styleguide.ts'],
      refresh: true,
    }),
    tailwindcss(),
    vue(),
    VitePWA({
      registerType: 'prompt',
      includeAssets: ['favicon.ico', 'brand/**/*', 'fonts/*.woff2'],
      manifest: {
        name: 'Koreng Secondary School',
        short_name: 'Koreng SS',
        description: 'Koreng Secondary School platform',
        theme_color: '#23405F',
        background_color: '#F4F7FA',
        display: 'standalone',
        start_url: '/',
        scope: '/',
        icons: [
          { src: '/brand/icon-192.png', sizes: '192x192', type: 'image/png' },
          { src: '/brand/icon-512.png', sizes: '512x512', type: 'image/png' },
          {
            src: '/brand/icon-maskable-512.png',
            sizes: '512x512',
            type: 'image/png',
            purpose: 'maskable',
          },
        ],
      },
    }),
  ],
})
