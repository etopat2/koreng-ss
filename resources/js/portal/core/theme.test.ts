import { beforeEach, describe, expect, it } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { applyThemePreference, resolveTheme, THEME_STORAGE_KEY, useThemeStore } from './theme'

describe('portal theme preference', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    localStorage.clear()
    document.documentElement.removeAttribute('data-theme')
    document.documentElement.removeAttribute('data-theme-preference')
  })

  it('resolves Auto from the system setting and keeps explicit choices', () => {
    expect(resolveTheme('auto', true)).toBe('dark')
    expect(resolveTheme('auto', false)).toBe('light')
    expect(resolveTheme('high-contrast', true)).toBe('high-contrast')
  })

  it('applies a selected mode to the document', () => {
    expect(applyThemePreference('dark', false)).toBe('dark')
    expect(document.documentElement.dataset.theme).toBe('dark')
    expect(document.documentElement.dataset.themePreference).toBe('dark')
  })

  it('persists a local preference and restores it on initialization', () => {
    const store = useThemeStore()
    store.setPreference('high-contrast')
    expect(localStorage.getItem(THEME_STORAGE_KEY)).toBe('high-contrast')
    store.setPreference('auto')
    localStorage.setItem(THEME_STORAGE_KEY, 'high-contrast')
    store.initialize()
    expect(store.preference).toBe('high-contrast')
    expect(document.documentElement.dataset.theme).toBe('high-contrast')
  })
})
