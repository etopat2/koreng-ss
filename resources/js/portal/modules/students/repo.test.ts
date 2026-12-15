import { beforeEach, describe, expect, it } from 'vitest'
import { portalDb } from '../../core/db'
import { createStudentOffline, students } from './repo'

describe('offline student records', () => {
  beforeEach(async () => { await portalDb.delete(); await portalDb.open() })

  it('saves a student locally with a provisional reference and pending number', async () => {
    const id = await createStudentOffline({ first_name: 'Amina', last_name: 'Akello', student_type: 'day', status: 'active' })
    const record = await students.get(id)
    const queued = await portalDb.outbox.where('[collection+record_id]').equals(['students', id]).first()
    expect(record?.data?.provisional_ref).toMatch(/^LOCAL-/)
    expect(record?.data?.admission_no).toBeNull()
    expect(queued?.op).toBe('create')
  })
})
