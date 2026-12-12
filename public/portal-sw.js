const SHELL_CACHE = 'kss-portal-shell-v1'
const ASSET_CACHE = 'kss-static-assets-v1'
const SETTINGS_CACHE = 'kss-public-settings-v1'
const PUBLIC_CACHE = 'kss-public-pages-v1'

self.addEventListener('install', event => {
  event.waitUntil((async () => {
    const shell = await caches.open(SHELL_CACHE)
    for (const url of ['/portal/', '/offline.html', '/brand/koreng-crest.svg', '/brand/koreng-mark.svg', '/brand/icon-192.png', '/brand/icon-maskable-512.png']) {
      try { const response = await fetch(url); if (response.ok) await shell.put(url, response) } catch { /* The browser can retry after the next online visit. */ }
    }
  })())
})
self.addEventListener('activate', event => event.waitUntil((async () => {
  await self.clients.claim()
  for (const key of await caches.keys()) if (key.startsWith('kss-') && ![SHELL_CACHE, ASSET_CACHE, SETTINGS_CACHE, PUBLIC_CACHE].includes(key)) await caches.delete(key)
})()))
self.addEventListener('message', event => { if (event.data?.type === 'SKIP_WAITING') void self.skipWaiting() })
self.addEventListener('fetch', event => {
  const request = event.request
  const url = new URL(request.url)
  const staticAsset = request.method === 'GET' && ['image', 'style', 'script', 'font'].includes(request.destination)
  if (url.origin !== self.location.origin) {
    if (staticAsset) event.respondWith((async () => {
      const cache = await caches.open(ASSET_CACHE)
      const cached = await cache.match(request)
      if (cached) return cached
      const response = await fetch(request)
      if (response.ok || response.type === 'opaque') void cache.put(request, response.clone())
      return response
    })())
    return
  }

  if (request.mode === 'navigate' && url.pathname.startsWith('/portal/')) {
    event.respondWith((async () => {
      const cache = await caches.open(SHELL_CACHE)
      try {
        const response = await fetch(request)
        if (response.ok) await cache.put(request, response.clone())
        return response
      } catch {
        return (await cache.match(request)) || (await cache.match('/portal/')) || Response.error()
      }
    })())
    return
  }

  if (request.method === 'GET' && url.pathname === '/api/v1/settings/public') {
    event.respondWith((async () => {
      const cache = await caches.open(SETTINGS_CACHE)
      const cached = await cache.match(request)
      const network = fetch(request).then(response => { if (response.ok) void cache.put(request, response.clone()); return response })
      return cached || network
    })())
    return
  }

  if (request.mode === 'navigate') {
    event.respondWith((async () => {
      const cache = await caches.open(PUBLIC_CACHE)
      try { const response = await fetch(request); if (response.ok) await cache.put(request, response.clone()); return response }
      catch { return (await cache.match(request)) || (await caches.match('/offline.html')) || Response.error() }
    })())
    return
  }

  if (staticAsset) {
    event.respondWith((async () => {
      const cache = await caches.open(ASSET_CACHE)
      const cached = await cache.match(request)
      if (cached) return cached
      const response = await fetch(request)
      if (response.ok) void cache.put(request, response.clone())
      return response
    })())
  }
})
