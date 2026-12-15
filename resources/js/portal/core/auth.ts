import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { portalDb, wipeDeviceData } from './db'
import { decryptVault, encryptVault } from './vault'
import { disableSensitiveStorage, enableSensitiveStorage } from './sync/crypto'
import { readAuthResponse } from './auth-response'

export type PortalUser = { id: string; name: string; username?: string; phone?: string; roles: string[]; permissions: string[] }
export type AuthSession = { token: string; user: PortalUser; roles: string[]; permissions: string[]; settings?: Record<string, unknown> }
const randomDeviceId = () => {
  const old = localStorage.getItem('kss-device-id')
  if (old) return old
  const id = crypto.randomUUID()
  localStorage.setItem('kss-device-id', id)
  return id
}

export const useAuthStore = defineStore('auth', () => {
  const session = ref<AuthSession | null>(null)
  const pendingPinSession = ref<AuthSession | null>(null)
  const hasVault = ref(false)
  const requiresOnlineLogin = ref(false)
  const message = ref('')
  const revocationPending = ref(false)
  const isAuthenticated = computed(() => session.value !== null)
  const can = (permission: string) => session.value?.permissions.includes(permission) ?? false

  async function boot() {
    const stored = await portalDb.vault.get('auth')
    hasVault.value = Boolean(stored?.payload)
    if (stored?.lockedOut) { requiresOnlineLogin.value = true; hasVault.value = false }
    revocationPending.value = Boolean((await portalDb.meta.get('revocation_pending'))?.value)
  }
  async function login(loginName: string, password: string, deviceName: string) {
    let response: Response
    try {
      response = await fetch('/api/v1/auth/login', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ login: loginName, username: loginName, password, device_id: randomDeviceId(), device_name: deviceName, platform: 'web' }) })
    } catch {
      throw new Error('We could not reach the sign-in service. Check your connection and try again.')
    }

    const envelope = await readAuthResponse(response)
    const data = (envelope.data || envelope) as Record<string, unknown>
    if (!response.ok) throw new Error(String(data.message || 'We could not sign you in. Check your details and try again.'))
    const user = (data.user || {}) as PortalUser
    const roles = (data.roles || user.roles || []) as string[]
    const permissions = (data.permissions || user.permissions || []) as string[]
    const auth: AuthSession = { token: String(data.token || data.plainTextToken || ''), user: { ...user, roles, permissions }, roles, permissions, settings: data.settings as Record<string, unknown> | undefined }
    if (!auth.token) throw new Error('Your account response was incomplete. Please try again.')
    pendingPinSession.value = auth
    requiresOnlineLogin.value = false
  }
  async function setPin(pin: string) {
    if (!pendingPinSession.value) throw new Error('Sign in again before setting your PIN.')
    const payload = await encryptVault(pendingPinSession.value, pin)
    await portalDb.vault.put({ id: 'auth', payload, pinFailures: 0, lockedOut: false })
    session.value = pendingPinSession.value
    await enableSensitiveStorage(pin)
    pendingPinSession.value = null
    hasVault.value = true
    if (navigator.storage?.persist) void navigator.storage.persist()
    window.dispatchEvent(new CustomEvent('kss-session-ready'))
  }
  async function unlock(pin: string) {
    const saved = await portalDb.vault.get('auth')
    if (!saved || saved.lockedOut) { requiresOnlineLogin.value = true; throw new Error('Please sign in with your password while online.') }
    try {
      session.value = await decryptVault<AuthSession>(saved.payload, pin)
      await enableSensitiveStorage(pin)
      await portalDb.vault.put({ ...saved, pinFailures: 0 })
      message.value = ''
      window.dispatchEvent(new CustomEvent('kss-session-ready'))
      return true
    } catch {
      const pinFailures = saved.pinFailures + 1
      if (pinFailures >= 5) {
        await portalDb.vault.put({ ...saved, pinFailures, lockedOut: true })
        hasVault.value = false
        requiresOnlineLogin.value = true
        message.value = 'For your safety, sign in with your password while online.'
      } else {
        await portalDb.vault.put({ ...saved, pinFailures })
        message.value = `That PIN did not match. ${5 - pinFailures} ${5 - pinFailures === 1 ? 'try' : 'tries'} left.`
      }
      return false
    }
  }
  function lock() { disableSensitiveStorage(); session.value = null }
  async function logout() {
    const token = session.value?.token
    if (token) void fetch('/api/v1/auth/logout', { method: 'POST', headers: { Authorization: `Bearer ${token}`, Accept: 'application/json' } }).catch(() => undefined)
    await portalDb.vault.delete('auth')
    disableSensitiveStorage()
    session.value = null; pendingPinSession.value = null; hasVault.value = false; requiresOnlineLogin.value = false
  }
  async function handleDeviceRevoked() {
    try {
      const { syncEngine } = await import('./sync/engine')
      await syncEngine.syncNow()
    } catch { /* The revoked server token may prevent the final push. */ }
    await portalDb.vault.delete('auth')
    await portalDb.meta.put({ id: 'revocation_pending', value: true })
    disableSensitiveStorage()
    session.value = null; pendingPinSession.value = null; hasVault.value = false; requiresOnlineLogin.value = true; revocationPending.value = true
    message.value = 'This device no longer has access. Pending work stays on this phone until you erase it.'
  }
  async function confirmRevocationWipe() {
    await wipeDeviceData()
    revocationPending.value = false
    message.value = 'School data was erased from this device. Sign in again while online.'
  }
  return { session, pendingPinSession, hasVault, requiresOnlineLogin, message, revocationPending, isAuthenticated, can, boot, login, setPin, unlock, lock, logout, handleDeviceRevoked, confirmRevocationWipe }
})
