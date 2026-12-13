import { defineStore } from 'pinia'
import { ref } from 'vue'
import { portalDb } from './db'

export const useSettingsStore = defineStore('settings', () => {
  const values = ref<Record<string, unknown>>({})
  function applyTheme() {
    const school = (values.value.school || {}) as Record<string, unknown>
    const brand = (values.value.brand || {}) as Record<string, unknown>
    document.title = String(school.short_name || school.name || 'Koreng SS')
    const primary = typeof brand.primary_colour === 'string' ? brand.primary_colour : typeof brand['colors.crimson'] === 'string' ? brand['colors.crimson'] : undefined
    if (typeof primary === 'string' && /^#[0-9a-f]{6}$/i.test(primary)) {
      document.documentElement.style.setProperty('--kss-primary', primary)
      document.documentElement.style.setProperty('--kss-crimson', primary)
    }
  }
  async function setGroup(group: string, value: Record<string, unknown>) {
    values.value = { ...values.value, [group]: value }
    await portalDb.cache.put({ id: 'public-settings', value: JSON.parse(JSON.stringify(values.value)) })
    applyTheme()
  }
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
    applyTheme()
  }
  return { values, load, setGroup }
})
