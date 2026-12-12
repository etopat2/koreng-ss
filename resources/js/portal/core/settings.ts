import { defineStore } from 'pinia'
import { ref } from 'vue'
import { portalDb } from './db'

export const useSettingsStore = defineStore('settings', () => {
  const values = ref<Record<string, unknown>>({})
  async function load() {
    try {
      const response = await fetch('/api/v1/settings/public', { headers: { Accept: 'application/json' } })
      if (!response.ok) throw new Error('settings unavailable')
      const data = await response.json() as { data?: Record<string, unknown> }
      values.value = data.data || data as Record<string, unknown>
      await portalDb.cache.put({ id: 'public-settings', value: values.value })
    } catch {
      const cached = await portalDb.cache.get('public-settings')
      values.value = (cached?.value || {}) as Record<string, unknown>
    }
    const school = (values.value.school || {}) as Record<string, unknown>
    const brand = (values.value.brand || {}) as Record<string, unknown>
    const title = String(school.short_name || school.name || 'Koreng SS')
    document.title = title
    if (typeof brand.primary_colour === 'string' && /^#[0-9a-f]{6}$/i.test(brand.primary_colour)) document.documentElement.style.setProperty('--kss-primary', brand.primary_colour)
  }
  return { values, load }
})
