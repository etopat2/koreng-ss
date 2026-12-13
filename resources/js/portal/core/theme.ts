import { defineStore } from 'pinia'
import { computed, ref } from 'vue'

export type ThemePreference = 'auto' | 'light' | 'dark' | 'high-contrast'
export type ResolvedTheme = Exclude<ThemePreference, 'auto'>
export const THEME_STORAGE_KEY = 'kss.theme.preference'

export function isThemePreference(value: unknown): value is ThemePreference {
  return value === 'auto' || value === 'light' || value === 'dark' || value === 'high-contrast'
}

export function resolveTheme(preference: ThemePreference, systemDark: boolean): ResolvedTheme {
  return preference === 'auto' ? (systemDark ? 'dark' : 'light') : preference
}

export function applyThemePreference(preference: ThemePreference, systemDark?: boolean): ResolvedTheme {
  const dark = systemDark ?? (typeof window !== 'undefined' && window.matchMedia('(prefers-color-scheme: dark)').matches)
  const resolved = resolveTheme(preference, dark)
  if (typeof document !== 'undefined') {
    document.documentElement.dataset.theme = resolved
    document.documentElement.dataset.themePreference = preference
  }
  return resolved
}

export const useThemeStore = defineStore('theme', () => {
  const preference = ref<ThemePreference>('auto')
  const resolved = computed<ResolvedTheme>(() => typeof document === 'undefined'
    ? resolveTheme(preference.value, false)
    : (document.documentElement.dataset.theme as ResolvedTheme | undefined) || resolveTheme(preference.value, false))
  let media: MediaQueryList | undefined

  function syncSystemTheme() {
    if (preference.value === 'auto') applyThemePreference('auto', media?.matches)
  }

  function initialize() {
    try {
      const saved = localStorage.getItem(THEME_STORAGE_KEY)
      if (isThemePreference(saved)) preference.value = saved
    } catch { /* Storage can be unavailable in private browsing. */ }
    if (typeof window !== 'undefined' && window.matchMedia) {
      media = window.matchMedia('(prefers-color-scheme: dark)')
      media.addEventListener?.('change', syncSystemTheme)
    }
    applyThemePreference(preference.value, media?.matches)
  }

  function setPreference(value: ThemePreference) {
    preference.value = value
    applyThemePreference(value, media?.matches)
    try { localStorage.setItem(THEME_STORAGE_KEY, value) } catch { /* Keep the current session preference. */ }
  }

  return { preference, resolved, initialize, setPreference }
})
