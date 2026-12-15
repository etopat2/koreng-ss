import { setActivePinia, createPinia } from 'pinia'
import { beforeEach, describe, expect, it } from 'vitest'
import { portalDb } from './db'
import { useAuthStore } from './auth'

describe('revoked device data erasure', () => {
  beforeEach(async () => {
    setActivePinia(createPinia())
    await Promise.all(portalDb.tables.map(table => table.clear()))
  })

  it('clears local school data and pending revocation state only after confirmation', async () => {
    await portalDb.cache.put({ id: 'school-record', value: { name: 'Local record' } })
    await portalDb.meta.put({ id: 'revocation_pending', value: true })
    const auth = useAuthStore()
    await auth.boot()
    expect(auth.revocationPending).toBe(true)

    await auth.confirmRevocationWipe()

    expect(auth.revocationPending).toBe(false)
    expect(await portalDb.cache.count()).toBe(0)
    expect(await portalDb.meta.count()).toBe(0)
  })
})
