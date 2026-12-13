import { beforeEach, describe, expect, it } from 'vitest'
import { portalDb } from '../db'
import { newsPosts } from './repository'

describe('offline news repository', () => {
  beforeEach(async () => {
    await portalDb.outbox.clear()
    await portalDb.records('news_posts').clear()
  })

  it('stores a record with its outbox mutation in one local write and coalesces edits', async () => {
    const record = await newsPosts.create({ title: 'First title', status: 'draft' })
    await newsPosts.update(record.id, { title: 'Updated title' })
    await newsPosts.update(record.id, { excerpt: 'Short summary' })

    const saved = await newsPosts.get(record.id)
    const changes = await portalDb.outbox.toArray()
    expect(saved?.data).toMatchObject({ title: 'Updated title', excerpt: 'Short summary' })
    expect(changes).toHaveLength(1)
    expect(changes[0]).toMatchObject({ op: 'create', fields: { title: 'Updated title', excerpt: 'Short summary' } })
  })

  it('removes an unsent create and its outbox item when deleted', async () => {
    const record = await newsPosts.create({ title: 'Remove me' })
    await newsPosts.delete(record.id)
    expect(await newsPosts.get(record.id)).toBeUndefined()
    expect(await portalDb.outbox.count()).toBe(0)
  })
})
