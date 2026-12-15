import { ref } from 'vue'
import { apiFetch } from '../api'
import { useAuthStore } from '../auth'
import { collectionNames, portalDb, type OutboxItem, type SyncConflict } from '../db'
import { syncRegistry, type SyncCollection } from './registry.generated'
import { applyServerEnvelope, type ServerEnvelope } from './repository'
import { recordSessionTransfer, requiresTransferApproval } from '../data-usage'

export type SyncSnapshot = {
  state: 'offline' | 'syncing' | 'synced' | 'attention'
  waiting: number
  needsHelp: number
  lastSynced?: string
  clockWarning?: boolean
  bootstrap?: { collection: string; downloaded: number; total: number } | null
}
export type SyncTransport = (url: string, init?: RequestInit) => Promise<Response>
const initial: SyncSnapshot = { state: navigator.onLine ? 'synced' : 'offline', waiting: 0, needsHelp: 0, bootstrap: null }
export const syncSnapshot = ref<SyncSnapshot>(initial)

function localDeviceId(): string {
  let id = localStorage.getItem('kss-device-id')
  if (!id) { id = crypto.randomUUID(); localStorage.setItem('kss-device-id', id) }
  return id
}

export function backoffDelay(attempt: number, random = Math.random): number {
  return Math.round(Math.min(300_000, 5_000 * 2 ** Math.max(0, attempt - 1)) * (0.5 + random()))
}

type MutationResult = { mid: string; status: string; record?: ServerEnvelope | null; reason?: string; reason_code?: string }
type PushResponse = { data?: { results?: MutationResult[] }; meta?: { clock_warning?: boolean } }
type Eviction = { collection: SyncCollection; id: string; op: 'evict' }
type PullResponse = { data?: { records?: Array<ServerEnvelope | Eviction> }; meta?: { next_cursor?: number; has_more?: boolean } }

export class SyncEngine {
  private running = false
  private started = false
  private timer?: number
  private lastDeviceReportAt = 0
  private transport: SyncTransport

  constructor(transport: SyncTransport = apiFetch) { this.transport = transport }

  start(): void {
    if (this.started) return
    this.started = true
    window.addEventListener('online', this.trigger)
    window.addEventListener('focus', this.trigger)
    window.addEventListener('kss-session-ready', this.trigger)
    window.addEventListener('kss-sync-requested', this.trigger)
    this.timer = window.setInterval(this.trigger, 60_000)
    this.trigger()
  }

  stop(): void {
    this.started = false
    window.removeEventListener('online', this.trigger)
    window.removeEventListener('focus', this.trigger)
    window.removeEventListener('kss-session-ready', this.trigger)
    window.removeEventListener('kss-sync-requested', this.trigger)
    if (this.timer) window.clearInterval(this.timer)
  }

  trigger = (): void => { void this.syncNow() }

  async syncNow(): Promise<void> {
    if (this.running) return
    this.running = true
    try {
      await this.refreshCounts()
      if (!navigator.onLine) { syncSnapshot.value = { ...syncSnapshot.value, state: 'offline' }; return }
      const auth = useAuthStore()
      if (!auth.session?.token) { syncSnapshot.value = { ...syncSnapshot.value, state: 'synced' }; return }
      syncSnapshot.value = { ...syncSnapshot.value, state: 'syncing', bootstrap: null }
      await this.uploadPending()
      await this.pushPending()
      if (auth.isAuthenticated) {
        await this.bootstrapIfNeeded(auth.session.permissions)
        await this.pullChanges()
      }
      await this.refreshCounts()
      syncSnapshot.value = { ...syncSnapshot.value, state: syncSnapshot.value.needsHelp ? 'attention' : 'synced', lastSynced: new Date().toISOString(), bootstrap: null }
      await this.reportDeviceHealth()
    } catch (error) {
      if (!navigator.onLine) syncSnapshot.value = { ...syncSnapshot.value, state: 'offline' }
      else syncSnapshot.value = { ...syncSnapshot.value, state: 'attention' }
      const message = error instanceof Error ? error.message : 'Sync paused. Your work is still saved on this device.'
      await this.failOldest(message)
      await this.refreshCounts()
    } finally { this.running = false }
  }

  async refreshCounts(): Promise<void> {
    const [outboxWaiting, uploadWaiting, outboxStuck, uploadStuck, lastSynced, clockWarning] = await Promise.all([
      portalDb.outbox.where('status').equals('pending').count(), portalDb.uploads.where('status').equals('pending').count(),
      portalDb.outbox.where('status').equals('stuck').count(), portalDb.uploads.where('status').equals('stuck').count(),
      portalDb.meta.get('last_synced_at'), portalDb.meta.get('clock_warning'),
    ])
    syncSnapshot.value = { ...syncSnapshot.value, waiting: outboxWaiting + uploadWaiting, needsHelp: outboxStuck + uploadStuck, lastSynced: (lastSynced?.value as string | undefined), clockWarning: Boolean(clockWarning?.value) }
  }

  private async reportDeviceHealth(): Promise<void> {
    const auth = useAuthStore()
    if (!auth.session?.token || Date.now() - this.lastDeviceReportAt < 5 * 60_000) return
    this.lastDeviceReportAt = Date.now()
    const [queuedMutations, queuedUploads, storage] = await Promise.all([
      portalDb.outbox.where('status').equals('pending').count(),
      portalDb.uploads.where('status').equals('pending').count(),
      navigator.storage?.estimate?.().catch(() => undefined),
    ])
    try {
      await this.transport('/api/v1/devices/health', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          app_version: document.querySelector<HTMLMetaElement>('meta[name="app-version"]')?.content || 'unknown',
          storage_used_bytes: storage?.usage ?? null,
          storage_quota_bytes: storage?.quota ?? null,
          queued_mutations: queuedMutations,
          queued_uploads: queuedUploads,
        }),
      })
    } catch { /* Device health must never block a staff sync. */ }
  }

  private async pushPending(): Promise<void> {
    const rows = await portalDb.outbox.where('status').equals('pending').sortBy('created_at')
    const batch = rows.filter(item => !item.retry_at || item.retry_at <= Date.now()).slice(0, 50)
    if (!batch.length) return
    const mutations = await Promise.all(batch.map(async item => ({
      mid: item.mid, collection: item.collection, record_id: item.record_id, op: item.op,
      fields: item.encrypted_payload ? await this.decryptOutbox(item) : item.fields || {},
      hlc: item.hlc, base_version: item.base_version,
    })))
    const response = await this.transport('/api/v1/sync/push', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ device_id: localDeviceId(), client_time: new Date().toISOString(), mutations }) })
    const body = await response.json().catch(() => ({})) as PushResponse & { code?: string }
    if (response.status === 401 && body.code === 'device_revoked') {
      throw new Error('This device has been signed out. Your saved changes remain on this device.')
    }
    if (!response.ok) throw new Error('Changes could not sync yet. They are still saved on this device.')
    syncSnapshot.value = { ...syncSnapshot.value, clockWarning: Boolean(body.meta?.clock_warning) }
    if (body.meta?.clock_warning) await portalDb.meta.put({ id: 'clock_warning', value: true })
    for (const result of body.data?.results || []) await this.handlePushResult(result, batch.find(item => item.mid === result.mid))
    if (mutations.length && batch.some(item => !body.data?.results?.some(result => result.mid === item.mid))) throw new Error('Some changes did not receive a sync response.')
  }

  private async uploadPending(): Promise<void> {
    const pending = await portalDb.uploads.where('status').equals('pending').sortBy('created_at')
    for (const upload of pending) await this.uploadNow(upload.id)
  }

  private async handlePushResult(result: MutationResult, item?: OutboxItem): Promise<void> {
    if (!item) return
    if (['applied', 'merged', 'duplicate'].includes(result.status)) {
      if (result.record) await applyServerEnvelope(result.record)
      else if (item.op === 'delete') await portalDb.records(item.collection).delete(item.record_id)
      await portalDb.outbox.delete(item.mid)
    } else if (result.status === 'conflict') {
      if (result.record) await applyServerEnvelope(result.record)
      await portalDb.outbox.delete(item.mid)
      await this.loadConflictInbox()
    } else {
      const attempts = item.attempts + 1
      const stuck = attempts >= 8
      await portalDb.outbox.put({ ...item, attempts, status: stuck ? 'stuck' : 'pending', last_error: result.reason || 'This change was not accepted. Please check it and try again.', retry_at: Date.now() + backoffDelay(attempts) })
    }
  }

  private async bootstrapIfNeeded(permissions: string[]): Promise<void> {
    if ((await portalDb.meta.get('bootstrap_complete'))?.value === true) return
    for (const collection of collectionNames) {
      const readPermission = syncRegistry[collection].permissions.read
      if (readPermission && !permissions.includes(readPermission)) {
        await portalDb.meta.put({ id: `snapshot:${collection}`, value: { complete: true } })
        continue
      }
      let progress = await portalDb.meta.get(`snapshot:${collection}`)
      if ((progress?.value as { complete?: boolean } | undefined)?.complete) continue
      let page = (progress?.value as { page?: string | null } | undefined)?.page ?? null
      let downloaded = (progress?.value as { downloaded?: number } | undefined)?.downloaded ?? 0
      let total = (progress?.value as { total?: number } | undefined)?.total ?? 0
      do {
        const query = new URLSearchParams({ collection, limit: '200' })
        if (page) query.set('page', page)
        const response = await this.transport(`/api/v1/sync/snapshot?${query}`)
        if (!response.ok) throw new Error('School records could not be downloaded yet. Your saved work is safe.')
        const payload = await response.json() as { data?: { records?: ServerEnvelope[] }; meta?: { page?: string | null; downloaded?: number; total?: number } }
        for (const record of payload.data?.records || []) await applyServerEnvelope(record)
        page = payload.meta?.page ?? null; downloaded = payload.meta?.downloaded ?? downloaded; total = payload.meta?.total ?? total
        await portalDb.meta.put({ id: `snapshot:${collection}`, value: { page, downloaded, total, complete: page === null } })
        syncSnapshot.value = { ...syncSnapshot.value, bootstrap: { collection, downloaded, total } }
      } while (page)
    }
    await portalDb.meta.put({ id: 'bootstrap_complete', value: true })
  }

  private async pullChanges(): Promise<void> {
    let cursor = Number((await portalDb.meta.get('pull_cursor'))?.value || 0)
    let hasMore = true
    while (hasMore) {
      const response = await this.transport(`/api/v1/sync/pull?cursor=${cursor}&limit=500`)
      if (!response.ok) throw new Error('New school updates could not download yet. Your local work is safe.')
      const payload = await response.json() as PullResponse
      for (const record of payload.data?.records || []) await this.applyPulledRecord(record)
      cursor = Number(payload.meta?.next_cursor ?? cursor)
      hasMore = Boolean(payload.meta?.has_more)
      await portalDb.meta.put({ id: 'pull_cursor', value: cursor })
    }
    await portalDb.meta.put({ id: 'last_synced_at', value: new Date().toISOString() })
  }

  private async applyPulledRecord(record: ServerEnvelope | { collection: SyncCollection; id: string; op: 'evict' }): Promise<void> {
    if (!('data' in record)) {
      const pending = await portalDb.outbox.where('[collection+record_id]').equals([record.collection, record.id]).toArray()
      for (const item of pending) {
        if (item.base_version === 0) await portalDb.outbox.delete(item.mid)
        else await portalDb.outbox.put({ ...item, status: 'stuck', last_error: 'Your access to this record changed. Ask an administrator for help.' })
      }
      await portalDb.records(record.collection).delete(record.id)
      return
    }
    await applyServerEnvelope(record)
  }

  private async loadConflictInbox(): Promise<void> {
    const response = await this.transport('/api/v1/sync/conflicts')
    if (!response.ok) return
    const payload = await response.json() as { data?: Array<Record<string, unknown>> }
    for (const row of payload.data || []) {
      const conflict: SyncConflict = {
        id: String(row.id), collection: row.collection as SyncCollection, record_id: String(row.record_id), field: String(row.field),
        server_value: row.server_value, client_value: row.client_value, reason: 'Two devices changed this information. Choose which version to keep.', created_at: String(row.created_at),
      }
      await portalDb.conflicts.put(conflict)
    }
  }

  private async decryptOutbox(item: OutboxItem): Promise<Record<string, unknown>> {
    const { decryptSensitive } = await import('./crypto')
    return decryptSensitive(item.encrypted_payload!)
  }

  private async failOldest(message: string): Promise<void> {
    const item = await portalDb.outbox.where('status').equals('pending').first()
    if (!item) return
    const attempts = item.attempts + 1
    await portalDb.outbox.put({ ...item, attempts, status: attempts >= 8 ? 'stuck' : 'pending', last_error: message, retry_at: Date.now() + backoffDelay(attempts) })
  }

  async retryItem(mid: string): Promise<void> {
    const item = await portalDb.outbox.get(mid)
    if (item) await portalDb.outbox.put({ ...item, status: 'pending', attempts: 0, retry_at: undefined, last_error: null })
    await this.syncNow()
  }

  async discardItem(mid: string): Promise<void> {
    const item = await portalDb.outbox.get(mid)
    if (!item) return
    await portalDb.transaction('rw', [portalDb.outbox, portalDb.records(item.collection)], async () => {
      await portalDb.outbox.delete(mid)
      if (item.base_version === 0) await portalDb.records(item.collection).delete(item.record_id)
    })
    await this.refreshCounts()
  }

  async uploadNow(id: string): Promise<void> {
    const upload = await portalDb.uploads.get(id)
    if (!upload) return
    if (requiresTransferApproval(upload.size, upload.metered_override)) {
      await portalDb.uploads.update(id, { last_error: 'Waiting for Wi-Fi or your one-time approval to use mobile data.' })
      await this.refreshCounts()
      return
    }
    try {
      const form = new FormData(); form.append('file', upload.blob, upload.name); form.append('upload_id', upload.id); if (upload.record_id) form.append('record_id', upload.record_id)
      const response = await this.transport('/api/v1/uploads', { method: 'POST', body: form })
      if (!response.ok) throw new Error('This file is waiting for the upload service.')
      recordSessionTransfer(upload.size)
      await portalDb.uploads.update(id, { status: 'uploaded', last_error: null })
      await this.refreshCounts()
    } catch (error) {
      const attempts = upload.attempts + 1
      await portalDb.uploads.update(id, { attempts, status: attempts >= 8 ? 'stuck' : 'pending', last_error: error instanceof Error ? error.message : 'The file could not upload yet.' })
      await this.refreshCounts()
    }
  }
}

export const syncEngine = new SyncEngine()
export function useSyncStore() {
  return { snapshot: syncSnapshot, syncNow: () => syncEngine.syncNow(), refresh: () => syncEngine.refreshCounts(), retryItem: (id: string) => syncEngine.retryItem(id), discardItem: (id: string) => syncEngine.discardItem(id) }
}

export async function refreshSyncState(): Promise<void> { await syncEngine.refreshCounts() }
