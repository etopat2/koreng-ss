<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { portalDb, resetSyncData, type OutboxItem, type SyncConflict, type QueuedUpload } from '../../core/db'
import { collectionNames } from '../../core/db'
import { syncEngine, useSyncStore } from '../../core/sync/engine'
import { apiFetch } from '../../core/api'
import { sessionTransferBudgetBytes, sessionTransferBytes } from '../../core/data-usage'
import PortalWorkspace from '../PortalWorkspace.vue'
import { ConflictCard } from '../../ui'

const sync = useSyncStore()
const outbox = ref<OutboxItem[]>([])
const conflicts = ref<SyncConflict[]>([])
const uploads = ref<QueuedUpload[]>([])
const storage = ref({ used: 0, quota: 0 })
const storageLow = computed(() => storage.value.quota > 0 && (storage.value.quota - storage.value.used < 100 * 1024 * 1024 || storage.value.used / storage.value.quota >= 0.9))
const transferUsage = ref(sessionTransferBytes())
const busy = ref(false)
const message = ref('')
const deviceLabel = /Android/i.test(navigator.userAgent) ? 'Android phone or tablet' : 'This browser'
const groups = computed(() => collectionNames.map(collection => ({ collection, items: outbox.value.filter(item => item.collection === collection) })).filter(group => group.items.length))
let timer: number | undefined

async function refresh() {
  outbox.value = await portalDb.outbox.orderBy('created_at').toArray()
  conflicts.value = await portalDb.conflicts.orderBy('created_at').reverse().toArray()
  uploads.value = await portalDb.uploads.orderBy('created_at').toArray()
  const estimate = await navigator.storage?.estimate?.()
  storage.value = { used: estimate?.usage || 0, quota: estimate?.quota || 0 }
  await sync.refresh()
  transferUsage.value = sessionTransferBytes()
}
onMounted(() => { void refresh(); timer = window.setInterval(() => void refresh(), 2500) })
onBeforeUnmount(() => window.clearInterval(timer))

async function syncNow() { busy.value = true; message.value = ''; await sync.syncNow(); await refresh(); busy.value = false; message.value = sync.snapshot.value.state === 'attention' ? 'Some items need your attention.' : 'Sync check finished.' }
async function chooseConflict(conflict: SyncConflict, choice: 'mine' | 'latest') {
  const response = await apiFetch(`/api/v1/sync/conflicts/${encodeURIComponent(conflict.id)}/resolve`, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ choice: choice === 'mine' ? 'client' : 'server' }) })
  if (!response.ok) { message.value = 'We could not save that choice. Try again when you are online.'; return }
  await portalDb.conflicts.delete(conflict.id); await refresh()
  if (choice === 'mine') await syncNow()
}
async function resetLocal() {
  if (outbox.value.length || uploads.value.some(file => file.status !== 'uploaded')) { message.value = 'Sync or discard the waiting work before resetting this device.'; return }
  if (!window.confirm('Remove downloaded school records and sync history from this device? Your sign-in stays active.')) return
  busy.value = true
  await resetSyncData()
  for (const collection of collectionNames) await portalDb.records(collection).clear()
  await refresh(); busy.value = false; message.value = 'Downloaded records were removed from this device.'
}
function formatBytes(bytes: number) { return bytes < 1024 * 1024 ? `${Math.round(bytes / 1024)} KB` : `${(bytes / 1024 / 1024).toFixed(1)} MB` }
function collectionLabel(name: string) { return name === 'news_posts' ? 'News stories' : name === 'notices' ? 'Notices' : name }
async function allowMobileUpload(file: QueuedUpload) { await portalDb.uploads.update(file.id, { metered_override: true }); await syncEngine.uploadNow(file.id); await refresh() }
</script>

<template>
  <PortalWorkspace>
    <section class="summary" aria-label="Sync status">
      <div><strong>{{ sync.snapshot.value.waiting }}</strong><span>waiting to sync</span></div>
      <div><strong>{{ sync.snapshot.value.needsHelp }}</strong><span>need your attention</span></div>
      <div><strong>{{ sync.snapshot.value.lastSynced ? new Date(sync.snapshot.value.lastSynced).toLocaleString() : 'Not yet' }}</strong><span>last synced</span></div>
      <button class="primary" :disabled="busy" @click="syncNow">{{ busy ? 'Checking…' : 'Sync now' }}</button>
    </section>
    <p v-if="sync.snapshot.value.clockWarning" class="notice" role="status">This device clock is far from the school server clock. Sync can still continue.</p>
    <p v-if="storageLow" class="notice" role="status">This device is running low on storage. Sync important work and remove downloads you no longer need.</p>
    <p class="notice" role="status">This session used {{ formatBytes(transferUsage) }} of {{ formatBytes(sessionTransferBudgetBytes) }} for large uploads. Large files wait for Wi-Fi or a one-time mobile-data approval.</p>
    <p v-if="sync.snapshot.value.bootstrap" class="notice" role="status">Downloading {{ sync.snapshot.value.bootstrap.collection }}: {{ sync.snapshot.value.bootstrap.downloaded }} of {{ sync.snapshot.value.bootstrap.total }}.</p>
    <p v-if="message" role="status" class="message">{{ message }}</p>

    <section class="panel"><h2>Waiting school work</h2><p v-if="!groups.length">Nothing is waiting to sync.</p>
      <div v-for="group in groups" :key="group.collection" class="group"><h3>{{ collectionLabel(group.collection) }} ({{ group.items.length }})</h3><ul><li v-for="item in group.items" :key="item.mid"><span>{{ item.last_error || (item.status === 'stuck' ? 'This item needs help before it can sync.' : 'Saved on this device.') }}</span><div><button v-if="item.status === 'stuck'" @click="sync.retryItem(item.mid)">Try again</button><button @click="sync.discardItem(item.mid)">Discard</button></div></li></ul></div>
    </section>

    <section class="panel"><h2>Photos waiting to upload</h2><p v-if="!uploads.length">No photos are waiting.</p><ul><li v-for="file in uploads" :key="file.id"><span>{{ file.name }} · {{ formatBytes(file.size) }} · {{ file.status === 'uploaded' ? 'Uploaded' : file.status === 'stuck' ? 'Needs help' : file.last_error || 'Waiting' }}</span><div><button v-if="file.status !== 'uploaded'" @click="syncEngine.uploadNow(file.id)">Upload now on Wi-Fi</button><button v-if="file.status !== 'uploaded' && file.size > 1000000" @click="allowMobileUpload(file)">Use mobile data once</button><button v-if="file.status !== 'uploaded'" @click="portalDb.uploads.delete(file.id).then(refresh)">Discard</button></div></li></ul></section>

    <section class="panel"><h2>Conflict inbox</h2><p v-if="!conflicts.length">No conflicting changes.</p><div v-for="conflict in conflicts" :key="conflict.id" class="conflict"><h3>{{ collectionLabel(conflict.collection) }} · {{ conflict.field || 'record' }}</h3><ConflictCard :detail="conflict.reason" @keep-mine="chooseConflict(conflict, 'mine')" @use-latest="chooseConflict(conflict, 'latest')"/><dl><dt>My version</dt><dd>{{ conflict.client_value ?? 'No value' }}</dd><dt>Latest version</dt><dd>{{ conflict.server_value ?? 'No value' }}</dd></dl></div></section>

    <section class="panel"><h2>This device</h2><p>Browser storage used: {{ formatBytes(storage.used) }}<span v-if="storage.quota"> of {{ formatBytes(storage.quota) }}</span></p><p>Device: {{ deviceLabel }}</p><p>Your waiting changes and queued photos stay on this device until they sync.</p><button class="secondary" :disabled="busy" @click="resetLocal">Reset downloaded data</button></section>
  </PortalWorkspace>
</template>

<style scoped>
.summary{display:grid;grid-template-columns:repeat(3,1fr) auto;gap:16px;align-items:center;background:white;padding:20px;border-radius:14px;box-shadow:0 1px 2px #23405f0f,0 4px 16px #23405f14}.summary div{display:grid;gap:4px}.summary strong{font-size:18px}.summary span,.panel>p{color:#59697a}.primary,.secondary,li button{min-height:42px;padding:9px 14px;border:1px solid #23405f;border-radius:9px;font:inherit;font-weight:700;cursor:pointer}.primary{background:#23405f;color:white}.secondary,li button{background:white;color:#23405f}.panel{margin-top:18px;padding:20px;background:white;border-radius:14px;box-shadow:0 1px 2px #23405f0f,0 4px 16px #23405f14}.panel h2{margin:0 0 10px}.group{border-top:1px solid #dce3e9;margin-top:14px;padding-top:10px}.group h3,.conflict h3{font-size:16px}.panel ul{list-style:none;padding:0;margin:0}.panel li{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:10px 0;border-top:1px solid #edf0f3}.panel li div{display:flex;gap:8px;flex-shrink:0}.conflict{border-top:1px solid #dce3e9;padding:12px 0}.conflict dl{display:grid;grid-template-columns:130px 1fr;gap:6px;margin:10px 0}.conflict dt{font-weight:700}.conflict dd{margin:0;overflow-wrap:anywhere}.notice,.message{padding:12px;border-radius:9px;background:#fff1d1;color:#735000}.message{background:#e8f4ea;color:#1d6834}@media(max-width:767px){.summary{grid-template-columns:1fr 1fr}.summary .primary{grid-column:1/-1}.panel li{align-items:flex-start;flex-direction:column}.conflict dl{grid-template-columns:1fr}}
</style>
