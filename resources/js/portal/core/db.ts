import Dexie, { type Table } from 'dexie'
import type { StoredVault } from './vault'
import { syncRegistry, type SyncCollection } from './sync/registry.generated'

export type CipherPayload = { iv: string; ciphertext: string }
export type SyncRecord<T extends Record<string, unknown> = Record<string, unknown>> = {
  id: string
  collection: SyncCollection
  data?: T
  encrypted_payload?: CipherPayload
  version: number
  updated_at: string
  deleted_at: string | null
  fm: Record<string, string>
  _dirty?: boolean
}
export type OutboxItem = {
  mid: string
  collection: SyncCollection
  record_id: string
  op: 'create' | 'update' | 'delete'
  fields?: Record<string, unknown>
  encrypted_payload?: CipherPayload
  hlc: Record<string, string>
  base_version: number
  created_at: string
  attempts: number
  last_error: string | null
  status: 'pending' | 'stuck'
  retry_at?: number
}
export type SyncConflict = {
  id: string
  collection: SyncCollection
  record_id: string
  field?: string
  server_value?: unknown
  client_value?: unknown
  reason: string
  created_at: string
}
export type QueuedUpload = {
  id: string
  record_id?: string
  name: string
  mime_type: string
  size: number
  blob: Blob
  status: 'pending' | 'stuck' | 'uploaded'
  attempts: number
  last_error: string | null
  created_at: string
  metered_override?: boolean
}
export type MetaEntry<T = unknown> = { id: string; value: T }
export type SmsRequest = { id: string; encrypted_payload: CipherPayload; created_at: string; status: 'pending' | 'sending' }

export class PortalDatabase extends Dexie {
  vault!: Table<{ id: 'auth'; payload: StoredVault; pinFailures: number; lockedOut: boolean }, string>
  cache!: Table<{ id: string; value: unknown }, string>
  outbox!: Table<OutboxItem, string>
  meta!: Table<MetaEntry, string>
  conflicts!: Table<SyncConflict, string>
  uploads!: Table<QueuedUpload, string>
  smsRequests!: Table<SmsRequest, string>

  constructor() {
    super('koreng-portal')
    this.version(1).stores({ vault: 'id', cache: 'id' })
    const collections = Object.fromEntries(Object.entries(syncRegistry).map(([collection, definition]) => [collection, ['&id', ...definition.indexes].join(',')]))
    this.version(2).stores({
      vault: 'id', cache: 'id', meta: 'id', outbox: 'mid,collection,record_id,[collection+record_id],status,created_at,retry_at',
      conflicts: 'id,collection,record_id,created_at', uploads: 'id,status,created_at,record_id', ...collections,
    })
    this.version(3).stores({ smsRequests: 'id,status,created_at' })
    this.on('versionchange', () => this.close())
  }

  records<T extends Record<string, unknown> = Record<string, unknown>>(collection: SyncCollection): Table<SyncRecord<T>, string> {
    return this.table(collection) as Table<SyncRecord<T>, string>
  }
}

export const portalDb = new PortalDatabase()
export const collectionNames = Object.keys(syncRegistry) as SyncCollection[]

export async function resetSyncData(): Promise<void> {
  await portalDb.transaction('rw', [portalDb.meta, portalDb.outbox, portalDb.conflicts, portalDb.uploads, ...collectionNames.map(name => portalDb.table(name))], async () => {
    await Promise.all([portalDb.meta.clear(), portalDb.outbox.clear(), portalDb.conflicts.clear(), portalDb.uploads.clear(), ...collectionNames.map(name => portalDb.table(name).clear())])
  })
}

export async function wipeDeviceData(): Promise<void> {
  await portalDb.transaction('rw', portalDb.tables, async () => {
    await Promise.all(portalDb.tables.map(table => table.clear()))
  })
}
