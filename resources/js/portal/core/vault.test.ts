import { beforeEach, describe, expect, it } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { portalDb } from './db'
import { useAuthStore } from './auth'
import { decryptVault, encryptVault } from './vault'

describe('encrypted device vault', () => {
  beforeEach(async () => { setActivePinia(createPinia()); await portalDb.delete(); await portalDb.open() })
  it('encrypts and decrypts a session with a PIN-derived key', async () => {
    const session = { token: 'secret-token', user: { id: 'u1', name: 'Teacher', roles: ['Teacher'], permissions: [] }, roles: ['Teacher'], permissions: [] }
    const stored = await encryptVault(session, '7351')
    expect(stored.ciphertext).not.toContain('secret-token')
    await expect(decryptVault(stored, '7351')).resolves.toEqual(session)
    await expect(decryptVault(stored, '0000')).rejects.toThrow()
  })
  it('requires password sign-in after five incorrect PINs', async () => {
    const auth = useAuthStore()
    auth.pendingPinSession = { token: 't', user: { id: 'u1', name: 'Teacher', roles: [], permissions: [] }, roles: [], permissions: [] }
    await auth.setPin('7351')
    for (let attempt = 0; attempt < 5; attempt++) await auth.unlock('0000')
    expect(auth.requiresOnlineLogin).toBe(true)
    expect(auth.hasVault).toBe(false)
    expect(await portalDb.vault.get('auth')).toMatchObject({ lockedOut: true })
  }, 30_000)
})
