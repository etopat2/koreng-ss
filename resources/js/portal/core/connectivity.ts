import { defineStore } from 'pinia'
import { ref } from 'vue'

export const useConnectivityStore = defineStore('connectivity', () => {
  const state = ref<'online' | 'offline' | 'limited'>(navigator.onLine ? 'online' : 'offline')
  let timer: number | undefined
  const ping = async () => {
    if (!navigator.onLine) { state.value = 'offline'; return }
    try {
      const controller = new AbortController()
      timer = window.setTimeout(() => controller.abort(), 3500)
      const response = await fetch('/api/v1/health', { cache: 'no-store', signal: controller.signal, headers: { Accept: 'application/json' } })
      const contentType = response.headers.get('content-type') || ''
      const payload = contentType.includes('application/json') ? await response.json().catch(() => null) as { data?: { version?: string } } | null : null
      state.value = response.ok && typeof payload?.data?.version === 'string' ? 'online' : 'limited'
    } catch { state.value = navigator.onLine ? 'limited' : 'offline' }
    finally { if (timer) window.clearTimeout(timer) }
  }
  const online = () => { void ping() }
  const offline = () => { state.value = 'offline' }
  window.addEventListener('online', online)
  window.addEventListener('offline', offline)
  void ping()
  return { state, ping, dispose: () => { window.removeEventListener('online', online); window.removeEventListener('offline', offline); if (timer) window.clearTimeout(timer) } }
})
