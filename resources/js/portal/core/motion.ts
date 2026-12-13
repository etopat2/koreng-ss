export const HAPTICS_STORAGE_KEY = 'kss.motion.haptics'

export function prefersReducedMotion(): boolean {
  return typeof window !== 'undefined' && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches === true
}

export function prefersReducedData(): boolean {
  if (typeof window === 'undefined') return false
  const connection = (navigator as Navigator & { connection?: { saveData?: boolean } }).connection
  return window.matchMedia?.('(prefers-reduced-data: reduce)').matches === true || connection?.saveData === true
}

export function hapticsEnabled(): boolean {
  try { return typeof localStorage !== 'undefined' && localStorage.getItem(HAPTICS_STORAGE_KEY) === 'true' } catch { return false }
}

export function setHapticsEnabled(enabled: boolean): void {
  try { localStorage.setItem(HAPTICS_STORAGE_KEY, String(enabled)) } catch { /* Haptics can still be used for this session by the caller. */ }
}

export function triggerHaptic(duration = 8): boolean {
  if (prefersReducedMotion() || prefersReducedData() || !hapticsEnabled() || typeof navigator === 'undefined' || !navigator.vibrate) return false
  return navigator.vibrate(duration)
}

export function staggerDelay(index: number, step = 32, limit = 8): string {
  return `${Math.max(0, Math.min(index, limit - 1)) * step}ms`
}
