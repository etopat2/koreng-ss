<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { useAuthStore } from '../../core/auth'
import type { SyncRecord } from '../../core/db'
import { Repo } from '../../core/sync/repository'
import { queueUpload } from '../../core/sync/uploads'
import type { SyncCollection } from '../../core/sync/registry.generated'
import PortalWorkspace from '../PortalWorkspace.vue'
import { CMS_BLOCK_TYPES, moveBlock, type CmsBlockDraft } from '../../modules/cms/editor'

const auth = useAuthStore()
const sections = [
  { key: 'pages', label: 'Pages', collection: 'pages', fields: ['title', 'slug', 'meta_description', 'status', 'scheduled_at', 'published_at'] },
  { key: 'news', label: 'News', collection: 'news_posts', fields: ['title', 'slug', 'category', 'excerpt', 'body', 'cover_media', 'cover_consent_public', 'featured', 'status', 'scheduled_at', 'published_at'] },
  { key: 'events', label: 'Events', collection: 'events', fields: ['name', 'kind', 'starts_on', 'ends_on', 'description', 'featured', 'is_public'] },
  { key: 'albums', label: 'Gallery', collection: 'albums', fields: ['title', 'slug', 'category', 'description', 'is_public'] },
  { key: 'album_photos', label: 'Photos', collection: 'album_photos', fields: ['album_id', 'image_url', 'caption', 'sort_order', 'is_public', 'consent_public'] },
  { key: 'downloads', label: 'Downloads', collection: 'downloads', fields: ['title', 'slug', 'category', 'description', 'file_url', 'is_public'] },
  { key: 'vacancies', label: 'Vacancies', collection: 'vacancies', fields: ['title', 'slug', 'department', 'subjects', 'qualifications', 'duties', 'terms', 'posts', 'how_to_apply', 'description', 'closes_at', 'status', 'scheduled_at', 'published_at', 'is_public'] },
  { key: 'partners', label: 'Partners', collection: 'partners', fields: ['title', 'slug', 'subtitle', 'description', 'image_url', 'is_public'] },
  { key: 'staff_profiles', label: 'Staff profiles', collection: 'staff_profiles', fields: ['title', 'slug', 'subtitle', 'description', 'image_url', 'is_public'] },
] as const
type SectionKey = typeof sections[number]['key']
const active = ref<SectionKey>('pages')
const activeSection = computed(() => sections.find(section => section.key === active.value)!)
const recordRepo = computed(() => new Repo(activeSection.value.collection as SyncCollection))
const records = ref<SyncRecord[]>([])
const editingId = ref<string | null>(null)
const form = ref<Record<string, unknown>>({})
const blocks = ref<CmsBlockDraft[]>([])
const revisions = ref<Array<{ revision: number; created_at: string; snapshot: string }>>([])
const message = ref(''); const error = ref(''); const saving = ref(false)
let subscription: { unsubscribe(): void } | undefined

watch(active, async () => {
  subscription?.unsubscribe()
  subscription = recordRepo.value.live().subscribe({ next: rows => { records.value = rows.filter(row => !row.deleted_at) }, error: () => { records.value = [] } })
  resetForm()
})
watch(() => editingId.value, async id => {
  blocks.value = []
  if (!id || active.value !== 'pages') return
  const page = await recordRepo.value.get(id)
  const saved = page?.data || {}
  Object.assign(form.value, saved)
  const rows = await new Repo('page_blocks').list()
  blocks.value = rows.filter(row => !row.deleted_at && row.data?.page_id === id).sort((a, b) => Number(a.data?.sort_order || 0) - Number(b.data?.sort_order || 0)).map(row => ({ id: row.id, type: String(row.data?.type || 'text') as CmsBlockDraft['type'], heading: String(row.data?.heading || ''), body: String(row.data?.body || ''), data: row.data?.data as Record<string, unknown> | undefined }))
  await loadRevisions(id)
})
onBeforeUnmount(() => subscription?.unsubscribe())

function resetForm() {
  editingId.value = null; revisions.value = []; blocks.value = []; error.value = ''; message.value = ''
  form.value = Object.fromEntries(activeSection.value.fields.map(key => [key, key === 'status' ? 'draft' : key === 'is_public' ? true : key === 'consent_public' || key === 'cover_consent_public' || key === 'featured' ? false : '']))
}

function edit(record: SyncRecord) {
  editingId.value = record.id
  const data = record.data || {}
  form.value = { ...Object.fromEntries(activeSection.value.fields.map(key => [key, ''])), ...data }
  if (active.value === 'vacancies' && data.data && typeof data.data === 'object') Object.assign(form.value, data.data)
  void loadRevisions(record.id)
}

function addBlock(type: CmsBlockDraft['type'] = 'text') { blocks.value.push({ type, heading: '', body: '', data: {} }) }
function move(index: number, delta: number) { blocks.value = moveBlock(blocks.value, index, index + delta) }
function updateBlockData(event: Event, index: number) {
  try { const text = (event.target as HTMLTextAreaElement).value; blocks.value[index]!.data = text.trim() ? JSON.parse(text) as Record<string, unknown> : {}; error.value = '' }
  catch { error.value = 'Extra section details must be valid JSON.' }
}
function setConfirmationFlag(index: number, confirmed: boolean) {
  const block = blocks.value[index]
  if (block) block.data = { ...(block.data || {}), needs_school_confirmation: confirmed }
}
function label(field: string) { return field.replaceAll('_', ' ').replace(/\b\w/g, letter => letter.toUpperCase()) }
function inputType(field: string) { return ['scheduled_at', 'published_at'].includes(field) ? 'datetime-local' : field === 'closes_at' || field === 'starts_on' || field === 'ends_on' ? 'date' : field === 'is_public' || field === 'featured' || field === 'consent_public' || field === 'cover_consent_public' ? 'checkbox' : ['description', 'body', 'excerpt', 'meta_description', 'subjects', 'qualifications', 'duties', 'terms', 'how_to_apply'].includes(field) ? 'textarea' : 'text' }

async function uploadFiles(event: Event) {
  const input = event.target as HTMLInputElement
  const files = Array.from(input.files || [])
  if (!files.length) return
  if (active.value === 'album_photos') {
    const albumId = String(form.value.album_id || '')
    if (!albumId) { error.value = 'Choose the album for these photos first.'; input.value = ''; return }
    for (const file of files) {
      const upload = await queueUpload(file)
      await recordRepo.value.create({ album_id: albumId, image_url: upload.id, caption: '', sort_order: records.value.length, is_public: true, consent_public: false })
    }
    message.value = `${files.length} photo${files.length === 1 ? '' : 's'} saved here and queued for upload.`
  } else {
    const upload = await queueUpload(files[0]!)
    form.value.image_url = upload.id
    form.value.cover_media = upload.id
    form.value.file_url = upload.id
    message.value = 'File saved here and queued for upload.'
  }
  input.value = ''
}

async function save() {
  saving.value = true; error.value = ''; message.value = ''
  try {
    const values = { ...form.value }
    for (const field of ['featured', 'is_public', 'consent_public', 'cover_consent_public']) if (field in values) values[field] = Boolean(values[field])
    for (const field of ['scheduled_at', 'published_at']) if (typeof values[field] === 'string' && values[field]) values[field] = new Date(String(values[field])).toISOString()
    if (values.status === 'published' && !values.published_at) values.published_at = values.scheduled_at || new Date().toISOString()
    if (typeof values.data === 'string' && values.data.trim()) { try { values.data = JSON.parse(values.data) } catch { throw new Error('Check the extra details. They must be valid JSON.') } }
    if (active.value === 'vacancies') {
      const { department, subjects, qualifications, duties, terms, posts, how_to_apply, ...vacancy } = values
      vacancy.data = { ...(typeof values.data === 'object' && values.data ? values.data as Record<string, unknown> : {}), department, subjects, qualifications, duties, terms, posts, how_to_apply }
      for (const key of ['department', 'subjects', 'qualifications', 'duties', 'terms', 'posts', 'how_to_apply']) delete values[key]
      Object.assign(values, vacancy)
    }
    if (editingId.value) await recordRepo.value.update(editingId.value, values)
    else {
      if (active.value === 'vacancies' && ['approved', 'published'].includes(String(values.status)) && !auth.can('cms.publish')) throw new Error('Ask a school approver to approve this vacancy.')
      const record = await recordRepo.value.create(values)
      if (active.value === 'pages') editingId.value = record.id
    }
    if (active.value === 'pages' && editingId.value) await saveBlocks(editingId.value)
    message.value = 'Saved on this phone. It will upload when you are online.'
    if (active.value !== 'pages') resetForm()
  } catch (reason) { error.value = reason instanceof Error ? reason.message : 'We could not save this change.' }
  finally { saving.value = false }
}

async function saveBlocks(pageId: string) {
  const blockRepo = new Repo('page_blocks')
  const existing = (await blockRepo.list()).filter(row => !row.deleted_at && row.data?.page_id === pageId)
  for (const [index, block] of blocks.value.entries()) {
    const fields = { page_id: pageId, sort_order: index, type: block.type, heading: block.heading, body: block.body, data: block.data || {} }
    if (block.id) await blockRepo.update(block.id, fields)
    else { const created = await blockRepo.create(fields); block.id = created.id }
  }
  for (const row of existing) if (!blocks.value.some(block => block.id === row.id)) await blockRepo.delete(row.id)
}

async function loadRevisions(id: string) {
  const token = auth.session?.token
  if (!token || !['pages', 'news', 'vacancies'].includes(active.value)) return
  try {
    const response = await fetch(`/api/v1/cms/${active.value}/${id}/revisions`, { headers: { Authorization: `Bearer ${token}`, Accept: 'application/json' } })
    if (response.ok) revisions.value = ((await response.json()) as { data: typeof revisions.value }).data
  } catch { /* Revision history is available again when online. */ }
}

async function restoreRevision(revision: number) {
  if (!editingId.value || !auth.session?.token) return
  try {
    const response = await fetch(`/api/v1/cms/${active.value}/${editingId.value}/revisions/${revision}/restore`, { method: 'POST', headers: { Authorization: `Bearer ${auth.session.token}`, Accept: 'application/json' } })
    if (!response.ok) throw new Error('Revision restore needs a connection and editor access.')
    message.value = 'Earlier version restored. It will sync to other devices.'
    await loadRevisions(editingId.value)
  } catch (reason) { error.value = reason instanceof Error ? reason.message : 'Could not restore this version.' }
}

async function remove(record: SyncRecord) {
  if (!window.confirm(`Remove “${String(record.data?.title || record.data?.name || 'this item')}” from the website?`)) return
  await recordRepo.value.delete(record.id)
  message.value = 'Removed on this phone. The change will sync when you are online.'
}

async function createPoster(record: SyncRecord) {
  const canvas = document.createElement('canvas'); canvas.width = 1080; canvas.height = 1350
  const context = canvas.getContext('2d'); if (!context) return
  context.fillStyle = '#F4F7FA'; context.fillRect(0, 0, canvas.width, canvas.height)
  context.fillStyle = '#23405F'; context.fillRect(0, 0, canvas.width, 390)
  const crest = new Image(); crest.src = '/brand/koreng-crest-512.png'
  await new Promise<void>(resolve => { crest.onload = () => resolve(); crest.onerror = () => resolve() })
  if (crest.complete && crest.naturalWidth) context.drawImage(crest, 430, 48, 220, 220)
  context.fillStyle = '#FFFFFF'; context.textAlign = 'center'; context.font = '700 48px Arial'; context.fillText('KORENG SECONDARY SCHOOL', 540, 330)
  context.fillStyle = '#A51E32'; context.fillRect(0, 390, canvas.width, 22)
  context.fillStyle = '#15293F'; context.font = '700 68px Arial'
  const title = String(record.data?.title || 'Teaching vacancy')
  const words = title.split(' '); let line = ''; let y = 560
  for (const word of words) { const next = `${line} ${word}`.trim(); if (context.measureText(next).width > 900) { context.fillText(line, 540, y); line = word; y += 92 } else line = next }
  context.fillText(line, 540, y)
  const extra = record.data?.data
  const department = typeof extra === 'object' && extra !== null ? String((extra as Record<string, unknown>).department || '') : ''
  context.fillStyle = '#59697A'; context.font = '36px Arial'; context.fillText(String(record.data?.subtitle || department), 540, y + 105)
  context.fillStyle = '#735000'; context.font = '700 34px Arial'; context.fillText('Unity Fosters Change', 540, 1210)
  const link = document.createElement('a'); link.download = `koreng-vacancy-${record.data?.slug || 'notice'}.png`; link.href = canvas.toDataURL('image/png'); link.click()
}

function shareVacancy(record: SyncRecord) {
  const url = `${window.location.origin}/vacancies/${String(record.data?.slug || '')}`
  window.open(`https://wa.me/?text=${encodeURIComponent(`Koreng Secondary School vacancy: ${String(record.data?.title || '')} ${url}`)}`, '_blank', 'noopener')
}
</script>

<template>
  <PortalWorkspace>
    <p class="lead">Website updates are saved on this device first. They upload when you are online.</p>
    <nav class="tabs" aria-label="Website content"><button v-for="section in sections" :key="section.key" :aria-pressed="active === section.key" @click="active = section.key">{{ section.label }}</button></nav>
    <div class="columns">
      <section class="records" aria-label="Saved content">
        <button class="new-button" @click="resetForm">Add {{ activeSection.label.toLowerCase().replace(/s$/, '') }}</button>
        <p v-if="!records.length" class="empty">Nothing here yet. Add the first item while online or offline.</p>
        <article v-for="record in records" :key="record.id" class="record"><div><strong>{{ String(record.data?.title || record.data?.name || 'Untitled') }}</strong><small>{{ String(record.data?.status || (record._dirty ? 'Waiting to sync' : 'Saved')) }}</small></div><button @click="edit(record)">Edit</button><template v-if="active === 'vacancies'"><button @click="createPoster(record)">Download poster</button><button @click="shareVacancy(record)">Share on WhatsApp</button></template><button class="remove" @click="remove(record)">Remove</button></article>
      </section>
      <form class="editor" @submit.prevent="save">
        <h2>{{ editingId ? 'Edit' : 'New' }} {{ activeSection.label.replace(/s$/, '') }}</h2>
        <label v-for="field in activeSection.fields" :key="field" class="field"><span>{{ label(field) }}</span>
          <input v-if="inputType(field) === 'checkbox'" v-model="form[field]" type="checkbox">
          <textarea v-else-if="inputType(field) === 'textarea'" v-model="form[field] as string" :rows="field === 'body' || field === 'description' ? 5 : 3" />
          <select v-else-if="field === 'status' && active === 'vacancies'" v-model="form[field]"><option value="draft">Draft</option><option value="pending_approval">Send for approval</option><option v-if="auth.can('cms.publish')" value="approved">Approved</option><option v-if="auth.can('cms.publish')" value="published">Published</option></select>
          <select v-else-if="field === 'status' && active === 'news'" v-model="form[field]"><option value="draft">Draft</option><option value="published">Published</option></select>
          <select v-else-if="field === 'status' && active === 'pages'" v-model="form[field]"><option value="draft">Draft</option><option v-if="auth.can('cms.publish')" value="published">Published</option></select>
          <input v-else v-model="form[field]" :type="inputType(field)" :required="['title', 'name', 'slug'].includes(field)">
        </label>
        <label v-if="['album_photos', 'albums', 'downloads', 'vacancies', 'partners', 'staff_profiles'].includes(active)" class="field"><span>{{ active === 'downloads' ? 'Choose a file' : 'Add photo' }}</span><input type="file" :accept="active === 'downloads' ? '.pdf,.doc,.docx,.xls,.xlsx,image/*' : 'image/*'" :multiple="active === 'album_photos'" @change="uploadFiles"></label>
        <section v-if="active === 'pages'" class="block-editor"><h3>Page sections</h3><p>Choose a section, write its content, then move it into order.</p><label for="block-type">Add a section</label><div class="block-add"><select id="block-type" v-model="form._blockType"><option v-for="type in CMS_BLOCK_TYPES" :key="type" :value="type">{{ label(type) }}</option></select><button type="button" @click="addBlock(String(form._blockType || 'text') as CmsBlockDraft['type'])">Add section</button></div>
          <article v-for="(block, index) in blocks" :key="block.id || index" class="block"><header><strong>{{ label(block.type) }}</strong><div><button type="button" :disabled="index === 0" :aria-label="`Move section ${index + 1} up`" @click="move(index, -1)">↑</button><button type="button" :disabled="index === blocks.length - 1" :aria-label="`Move section ${index + 1} down`" @click="move(index, 1)">↓</button><button type="button" :aria-label="`Remove section ${index + 1}`" @click="blocks.splice(index, 1)">Remove</button></div></header><label>Heading<input v-model="block.heading"></label><label>Content<textarea v-model="block.body" rows="3"></textarea></label><label class="confirmation-flag"><input type="checkbox" :checked="Boolean(block.data?.needs_school_confirmation)" @change="setConfirmationFlag(index, ($event.target as HTMLInputElement).checked)"><span>Needs school confirmation — editor reminder only</span></label><label>Section details (optional JSON)<textarea rows="2" :value="JSON.stringify(block.data || {})" @change="updateBlockData($event, index)"></textarea></label></article>
        </section>
        <p v-if="message" role="status" class="success">{{ message }}</p><p v-if="error" role="alert" class="error">{{ error }}</p>
        <button class="save-button" :disabled="saving">{{ saving ? 'Saving…' : 'Save on this phone' }}</button>
        <section v-if="revisions.length" class="revisions"><h3>Earlier versions</h3><div v-for="item in revisions" :key="item.revision"><span>Version {{ item.revision }} · {{ new Date(item.created_at).toLocaleString() }}</span><button type="button" @click="restoreRevision(item.revision)">Restore</button></div></section>
      </form>
    </div>
  </PortalWorkspace>
</template>

<style scoped>
.lead{color:#59697a}.tabs{display:flex;gap:8px;overflow:auto;margin:18px 0}.tabs button,.new-button,.block-add button,.block header button,.record button,.revisions button{min-height:42px;padding:8px 13px;border:1px solid #b7c2cc;border-radius:9px;background:white;color:#23405f;font:inherit;font-weight:650;white-space:nowrap}.tabs button[aria-pressed=true],.new-button,.save-button{background:#23405f;color:white;border-color:#23405f}.columns{display:grid;grid-template-columns:minmax(250px, .85fr) minmax(320px,1.15fr);gap:18px;align-items:start}.records,.editor{display:grid;gap:12px;padding:18px;background:white;border-radius:14px;box-shadow:0 4px 16px #23405f14}.record{display:flex;gap:7px;align-items:center;border-top:1px solid #e2e8ed;padding-top:12px}.record div{display:grid;gap:4px;flex:1;min-width:0}.record small{color:#59697a}.record .remove{color:#93283b}.field{display:grid;gap:6px;font-weight:650}.field input:not([type=checkbox]),.field textarea,.field select,.block input,.block textarea,.block-add select{width:100%;min-height:44px;padding:9px 11px;border:1px solid #aab6c2;border-radius:9px;font:inherit}.field textarea,.block textarea{resize:vertical}.save-button{min-height:48px;border:0;border-radius:9px;font:700 15px inherit}.empty{color:#59697a}.success{color:#1d6834}.error{color:#a51e32}.block-editor{display:grid;gap:10px;padding-top:12px;border-top:1px solid #dce3e9}.block-editor h3,.block-editor p{margin:0}.block-add{display:grid;grid-template-columns:1fr auto;gap:8px}.block{display:grid;gap:8px;padding:12px;border:1px solid #dce3e9;border-radius:9px}.block header,.revisions div{display:flex;align-items:center;justify-content:space-between;gap:8px}.block header div{display:flex;gap:5px}.block header button{min-height:34px;padding:5px 9px}.block label{display:grid;gap:5px}.revisions{display:grid;gap:8px;border-top:1px solid #dce3e9;padding-top:12px}.revisions div{font-size:13px}@media(max-width:740px){.columns{grid-template-columns:1fr}.tabs{margin-inline:-4px}.records{order:2}.editor{order:1}.record{flex-wrap:wrap}.record div{flex-basis:100%}}
</style>

<style scoped>
.block .confirmation-flag{display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:10px;background:var(--kss-gold-tint);color:var(--kss-gold-text);font-size:14px}.block .confirmation-flag input{width:20px;min-height:20px;accent-color:var(--kss-crimson)}
</style>
