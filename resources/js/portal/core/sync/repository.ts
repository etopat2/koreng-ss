import Dexie, { liveQuery, type Observable } from 'dexie'
import { newId } from '../ids'
import { collectionNames, portalDb, type OutboxItem, type SyncRecord } from '../db'
import type { SyncCollection } from './registry.generated'
import { syncRegistry } from './registry.generated'
import { decryptSensitive, encryptSensitive } from './crypto'
import { nextHlc } from './hlc'

type Fields = Record<string, unknown>
type InputRecord = { id: string; data: Fields; version?: number; updated_at?: string; deleted_at?: string | null; fm?: Record<string, string> }

export type ServerEnvelope = { id: string; collection: SyncCollection; data: Fields; version: number; updated_at: string; deleted_at: string | null; fm: Record<string, string> }

export async function applyServerEnvelope(envelope: ServerEnvelope): Promise<void> {
  const table = portalDb.records(envelope.collection)
  const sensitive = syncRegistry[envelope.collection].sensitive
  const record: SyncRecord = { ...envelope, _dirty: false }
  if (sensitive) {
    const encrypted_payload = await encryptSensitive(envelope.data)
    await table.put({ ...record, data: undefined, encrypted_payload })
  } else await table.put(record)
}

export class Repo<T extends Fields = Fields> {
  constructor(readonly collection: SyncCollection) {
    if (!collectionNames.includes(collection)) throw new Error('This record type is not available for offline use.')
  }

  private get table() { return portalDb.records<T>(this.collection) }
  private get sensitive() { return syncRegistry[this.collection].sensitive }

  async create(data: T, id = newId()): Promise<SyncRecord<T>> {
    return this.write(id, data, 'create', 0, {})
  }

  async update(id: string, fields: Partial<T>): Promise<SyncRecord<T>> {
    const current = await this.get(id)
    if (!current) throw new Error('This record is no longer on this device.')
    return this.write(id, fields as T, 'update', current.version, current.fm, current)
  }

  async delete(id: string): Promise<void> {
    const record = await this.get(id)
    if (!record) return
    await portalDb.transaction('rw', [this.table, portalDb.outbox], async () => {
      const pending = await portalDb.outbox.where('[collection+record_id]').equals([this.collection, id]).filter(item => item.status === 'pending').first()
      if (pending?.op === 'create') {
        await portalDb.outbox.where('[collection+record_id]').equals([this.collection, id]).delete()
        await this.table.delete(id)
        return
      }
      const now = new Date().toISOString()
      await this.table.put({ ...record, deleted_at: now, updated_at: now, _dirty: true })
      await this.enqueue({ id, data: {} as T }, 'delete', record.version, {}, now)
    })
  }

  async get(id: string): Promise<SyncRecord<T> | undefined> {
    const record = await this.table.get(id)
    if (!record || !this.sensitive || !record.encrypted_payload) return record
    return { ...record, data: await decryptSensitive<T>(record.encrypted_payload), encrypted_payload: undefined }
  }

  async list(): Promise<SyncRecord<T>[]> {
    const rows = await this.table.orderBy('updated_at').reverse().toArray()
    return Promise.all(rows.map(async row => this.sensitive && row.encrypted_payload
      ? { ...row, data: await decryptSensitive<T>(row.encrypted_payload), encrypted_payload: undefined }
      : row))
  }

  live(): Observable<SyncRecord<T>[]> { return liveQuery(() => this.list()) }

  private async write(id: string, fields: T, op: 'create' | 'update', baseVersion: number, fm: Record<string, string>, previous?: SyncRecord<T>): Promise<SyncRecord<T>> {
    const now = new Date().toISOString()
    const updatedFields: Record<string, string> = {}
    for (const key of Object.keys(fields)) updatedFields[key] = nextHlc()
    const data = { ...(previous?.data || {}), ...fields } as T
    const record: SyncRecord<T> = { id, collection: this.collection, data, version: previous?.version ?? 1, updated_at: now, deleted_at: null, fm: { ...fm, ...updatedFields }, _dirty: true }
    const encrypted = this.sensitive ? await encryptSensitive(data) : undefined
    const outboxFields = this.sensitive ? undefined : fields
    const encryptedFields = this.sensitive ? await encryptSensitive(fields) : undefined
    await portalDb.transaction('rw', [this.table, portalDb.outbox], async () => {
      await this.table.put(this.sensitive ? { ...record, data: undefined, encrypted_payload: encrypted } : record)
      await this.enqueue({ id, data: fields }, op, baseVersion, updatedFields, now, encryptedFields, outboxFields)
    })
    return record
  }

  private async enqueue(record: InputRecord, op: OutboxItem['op'], baseVersion: number, hlc: Record<string, string>, createdAt: string, encryptedPayload?: OutboxItem['encrypted_payload'], fields: Record<string, unknown> = record.data): Promise<void> {
    const existing = await portalDb.outbox.where('[collection+record_id]').equals([this.collection, record.id]).filter(item => item.status === 'pending').first()
    if (existing) {
      const oldFields = this.sensitive && existing.encrypted_payload ? await Dexie.waitFor(decryptSensitive<Record<string, unknown>>(existing.encrypted_payload)) : existing.fields || {}
      const mergedFields = op === 'delete' ? {} : { ...oldFields, ...fields }
      const mergedCipher = this.sensitive && op !== 'delete' ? await Dexie.waitFor(encryptSensitive(mergedFields)) : undefined
      await portalDb.outbox.put({ ...existing, op: existing.op === 'create' ? (op === 'delete' ? 'delete' : 'create') : op, fields: this.sensitive ? undefined : mergedFields, encrypted_payload: mergedCipher, hlc: { ...existing.hlc, ...hlc }, status: 'pending', last_error: null })
      return
    }
    await portalDb.outbox.put({ mid: newId(), collection: this.collection, record_id: record.id, op, fields: this.sensitive ? undefined : fields, encrypted_payload: encryptedPayload, hlc, base_version: baseVersion, created_at: createdAt, attempts: 0, last_error: null, status: 'pending' })
  }
}

export function repo<T extends Fields = Fields>(collection: SyncCollection): Repo<T> { return new Repo<T>(collection) }
export const newsPosts = repo('news_posts')
export const notices = repo('notices')
