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
      input: ['resources/css/app.css', 'resources/js/app.ts', 'resources/js/styleguide.ts', 'resources/js/public/admissions.ts'],
      refresh: true,
    }),
    tailwindcss(),
    vue(),
    VitePWA({
      registerType: 'prompt',
      includeAssets: ['favicon.ico', 'offline.html', 'brand/**/*', 'fonts/*.woff2'],
      manifest: {
        name: 'Koreng SS',
        short_name: 'KSS',
        description: 'Koreng Secondary School platform',
        theme_color: '#23405F',
        background_color: '#F4F7FA',
        display: 'standalone',
        start_url: '/portal/',
        scope: '/portal/',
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
      workbox: {
        navigateFallback: null,
        clientsClaim: true,
        modifyURLPrefix: {
          'assets/': '/build/assets/',
          'manifest.webmanifest': '/build/manifest.webmanifest',
          'manifest.json': '/build/manifest.json',
          'registerSW.js': '/build/registerSW.js',
        },
        globPatterns: ['**/*.{js,css,html,woff2,svg,png,webmanifest}'],
        runtimeCaching: [
          { urlPattern: ({ request, url }) => request.mode === 'navigate' && url.pathname.startsWith('/portal/'), handler: 'NetworkFirst', options: { cacheName: 'portal-shell', networkTimeoutSeconds: 3, plugins: [{ handlerDidError: async () => (await caches.match('/offline.html')) || Response.error() }] } },
          { urlPattern: ({ request, url }) => request.method === 'GET' && url.pathname === '/theme.css', handler: 'StaleWhileRevalidate', options: { cacheName: 'portal-theme' } },
          { urlPattern: ({ request }) => request.destination === 'image', handler: 'CacheFirst', options: { cacheName: 'school-images', expiration: { maxEntries: 80, maxAgeSeconds: 60 * 60 * 24 * 30 } } },
          { urlPattern: ({ url, request }) => request.method === 'GET' && url.pathname.startsWith('/api/v1/settings/public'), handler: 'StaleWhileRevalidate', options: { cacheName: 'public-settings' } },
          { urlPattern: ({ request, url }) => request.mode === 'navigate' && !url.pathname.startsWith('/portal/'), handler: 'NetworkFirst', options: { cacheName: 'public-pages', networkTimeoutSeconds: 3, plugins: [{ handlerDidError: async () => (await caches.match('/offline.html')) || Response.error() }] } },
        ],
      },
    }),
  ],
})
