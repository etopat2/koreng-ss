import { createApp, h } from 'vue'

const portalRoot = document.getElementById('portal-app')
if (portalRoot) createApp({ render: () => h('div', { class: 'kss-app-placeholder' }, 'Portal is ready for its first module.') }).mount(portalRoot)
