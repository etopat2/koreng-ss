import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useConnectivityStore } from './connectivity'

describe('connectivity store', () => {
  beforeEach(() => { setActivePinia(createPinia()); vi.restoreAllMocks() })
  it('checks the health endpoint and marks a working connection online', async () => {
    vi.stubGlobal('fetch', vi.fn().mockImplementation(() => Promise.resolve(new Response('{"data":{"version":"test"}}', { status: 200, headers: { 'Content-Type': 'application/json' } }))))
    const store = useConnectivityStore()
    await store.ping()
    expect(store.state).toBe('online')
    expect(fetch).toHaveBeenCalledWith('/api/v1/health', expect.objectContaining({ cache: 'no-store', headers: { Accept: 'application/json' } }))
    store.dispose()
  })
  it('distinguishes captive portal or failed health checks from offline', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(new Response('<html>Sign in to Wi-Fi</html>', { status: 200, headers: { 'Content-Type': 'text/html' } })))
    const store = useConnectivityStore()
    await store.ping()
    expect(store.state).toBe('limited')
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(new Response('', { status: 503 })))
    await store.ping()
    expect(store.state).toBe('limited')
    store.dispose()
  })
})
