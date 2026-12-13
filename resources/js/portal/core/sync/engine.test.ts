import { beforeEach, describe, expect, it } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useAuthStore } from '../auth'
import { portalDb } from '../db'
import { newsPosts } from './repository'
import { backoffDelay, SyncEngine } from './engine'

describe('sync retry backoff', () => {
  it('grows exponentially, adds bounded jitter, and caps at five minutes', () => {
    expect(backoffDelay(1, () => 0)).toBe(2500)
    expect(backoffDelay(1, () => 1)).toBe(7500)
    expect(backoffDelay(99, () => 1)).toBe(450000)
  })
})

describe('sync engine', () => {
  beforeEach(async () => {
    setActivePinia(createPinia())
    const auth = useAuthStore()
    auth.session = { token: 'test-token', user: { id: 'user-1', name: 'Test', roles: [], permissions: ['cms.view', 'cms.edit'] }, roles: [], permissions: ['cms.view', 'cms.edit'] }
    await portalDb.outbox.clear()
    await portalDb.conflicts.clear()
    await portalDb.meta.clear()
    await portalDb.records('news_posts').clear()
    await portalDb.records('notices').clear()
  })

  it('replays server acknowledgements and removes matching outbox entries', async () => {
    const record = await newsPosts.create({ title: 'Offline story', slug: 'offline-story', body: 'Draft' })
    const engine = new SyncEngine(async input => {
      if (String(input).includes('/sync/push')) {
        const item = await portalDb.outbox.toCollection().first()
        return Response.json({ data: { results: [{ mid: item!.mid, status: 'applied' }] } })
      }
      return Response.json({ data: { records: [] }, meta: { next_cursor: 0, has_more: false } })
    })
    await portalDb.meta.put({ id: 'bootstrap_complete', value: true })
    await engine.syncNow()
    expect(await portalDb.outbox.count()).toBe(0)
    expect((await portalDb.records('news_posts').get(record.id))?._dirty).toBe(true)
  })

  it('applies permission evictions from the pull feed', async () => {
    const record = await newsPosts.create({ title: 'Private update' })
    await portalDb.outbox.clear()
    await portalDb.meta.put({ id: 'bootstrap_complete', value: true })
    const engine = new SyncEngine(async input => String(input).includes('/sync/pull')
      ? Response.json({ data: { records: [{ collection: 'news_posts', id: record.id, op: 'evict' }] }, meta: { next_cursor: 1, has_more: false } })
      : Response.json({ data: { results: [] } }))
    await engine.syncNow()
    expect(await portalDb.records('news_posts').get(record.id)).toBeUndefined()
  })

  it('resumes a saved snapshot page instead of downloading the first page again', async () => {
    await portalDb.meta.put({ id: 'snapshot:news_posts', value: { page: 'cGFnZTI=', downloaded: 200, total: 201 } })
    const requested: string[] = []
    const engine = new SyncEngine(async input => {
      const url = String(input)
      requested.push(url)
      if (url.includes('/sync/snapshot')) return Response.json({ data: { records: [] }, meta: { page: null, downloaded: 201, total: 201 } })
      return Response.json({ data: { records: [] }, meta: { next_cursor: 0, has_more: false } })
    })
    await engine.syncNow()
    expect(requested.some(url => url.includes('page=cGFnZTI%3D'))).toBe(true)
    expect((await portalDb.meta.get('bootstrap_complete'))?.value).toBe(true)
  })
})
