import { createApp } from 'vue'
import { createPinia } from 'pinia'
import PortalApp from './portal/App.vue'
import { router } from './portal/router'

const portalRoot = document.getElementById('portal-app')
if (portalRoot) {
  createApp(PortalApp).use(createPinia()).use(router).mount(portalRoot)
  if ('serviceWorker' in navigator) void navigator.serviceWorker.register('/sw.js', { scope: '/' }).then(registration => {
    const checkWaiting = () => { if (registration.waiting && navigator.serviceWorker.controller) window.dispatchEvent(new CustomEvent('kss-update-ready')) }
    registration.addEventListener('updatefound', () => registration.installing?.addEventListener('statechange', checkWaiting))
    checkWaiting()
    window.setInterval(() => { void registration.update() }, 60 * 60_000)
  }).catch(() => undefined)
}
