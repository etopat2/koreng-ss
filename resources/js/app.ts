import { createApp, h } from 'vue'

const portalRoot = document.getElementById('portal-app')

if (portalRoot) {
  createApp({ render: () => h('div') }).mount(portalRoot)
}
