<script setup lang="ts">
import { onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { z } from 'zod'
import { portalDb } from '../../core/db'
import { newsPosts } from '../../core/sync/repository'
import PortalWorkspace from '../PortalWorkspace.vue'
import { queueUpload } from '../../core/sync/uploads'

const route = useRoute(); const router = useRouter()
const id = typeof route.params.id === 'string' ? route.params.id : ''
const form = reactive({ title: '', slug: '', excerpt: '', body: '', cover_media: '', cover_consent_public: false, category: '', featured: false, scheduled_at: '', status: 'draft' })
const error = ref(''); const savedMessage = ref(''); const busy = ref(false)
const schema = z.object({ title: z.string().trim().min(1), slug: z.string().trim().min(1), body: z.string().trim().min(1) })
const draftKey = `news-editor:${id || 'new'}`
let draftTimer: number | undefined
let isSaving = false

onMounted(async () => {
  if (id) {
    const record = await newsPosts.get(id)
    if (record?.data) Object.assign(form, record.data)
  }
  const draft = await portalDb.meta.get(draftKey)
  if (draft?.value && typeof draft.value === 'object') Object.assign(form, draft.value)
})
watch(form, () => {
  if (isSaving) return
  window.clearTimeout(draftTimer)
  draftTimer = window.setTimeout(() => { void portalDb.meta.put({ id: draftKey, value: { ...form } }); savedMessage.value = 'Draft saved on this phone.' }, 500)
}, { deep: true })
onBeforeUnmount(() => window.clearTimeout(draftTimer))

function updateSlug() { if (!id && !form.slug) form.slug = form.title.toLocaleLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') }
async function save(publish = false) {
  error.value = ''; savedMessage.value = ''
  const parsed = schema.safeParse(form)
  if (!parsed.success) { error.value = 'Add a title and story text before saving.'; return }
  busy.value = true; isSaving = true
  try {
    const fields = { ...form, status: publish ? 'published' : 'draft', published_at: publish ? (form.scheduled_at ? new Date(form.scheduled_at).toISOString() : new Date().toISOString()) : null }
    if (id) await newsPosts.update(id, fields)
    else await newsPosts.create(fields)
    await portalDb.meta.delete(draftKey)
    await router.replace('/news')
  } catch (reason) { error.value = reason instanceof Error ? reason.message : 'We could not save this news story.' }
  finally { busy.value = false; isSaving = false }
}
async function deleteStory() {
  if (!id || !window.confirm('Delete this news story from this device and sync the change when you are online?')) return
  busy.value = true
  try { await newsPosts.delete(id); await portalDb.meta.delete(draftKey); await router.replace('/news') }
  catch (reason) { error.value = reason instanceof Error ? reason.message : 'We could not delete this news story.' }
  finally { busy.value = false }
}
async function chooseCover(event: Event) {
  const file = (event.target as HTMLInputElement).files?.[0]
  if (!file) return
  const queued = await queueUpload(file)
  form.cover_media = queued.id
  savedMessage.value = 'Photo prepared and waiting to upload.'
}
</script>

<template>
  <PortalWorkspace>
    <form class="editor" @submit.prevent="save(false)">
      <label for="news-title">Title <span>Required</span></label><input id="news-title" v-model="form.title" class="kss-control" maxlength="255" required @blur="updateSlug">
      <label for="news-slug">Web address</label><input id="news-slug" v-model="form.slug" class="kss-control" maxlength="255"><small>This short name is used in the story link.</small>
      <label for="news-excerpt">Short summary</label><textarea id="news-excerpt" v-model="form.excerpt" class="kss-control" rows="2" maxlength="1000" />
      <label for="news-category">Category</label><input id="news-category" v-model="form.category" class="kss-control" maxlength="80">
      <label class="check-row" for="news-featured"><input id="news-featured" v-model="form.featured" type="checkbox"> Feature this story on the website</label>
      <label for="news-body">Story <span>Required</span></label><textarea id="news-body" v-model="form.body" class="kss-control" rows="10" required />
      <label for="news-schedule">Publish at (leave blank to publish now)</label><input id="news-schedule" v-model="form.scheduled_at" class="kss-control" type="datetime-local">
      <label for="news-cover">Cover photo</label><input id="news-cover" type="file" accept="image/*" capture="environment" @change="chooseCover"><small v-if="form.cover_media">Photo is {{ savedMessage.includes('waiting') ? 'waiting to upload' : 'queued' }}.</small><label v-if="form.cover_media" class="check-row" for="news-photo-consent"><input id="news-photo-consent" v-model="form.cover_consent_public" type="checkbox">I confirm the school has permission to publish this photo</label>
      <p v-if="savedMessage" class="saved-message" role="status">{{ savedMessage }}</p><p v-if="error" class="editor-error" role="alert">{{ error }}</p>
      <div class="editor-actions"><RouterLink class="back-link" to="/news">Cancel</RouterLink><button v-if="id" class="kss-button kss-button--danger" type="button" :disabled="busy" @click="deleteStory">Delete story</button><button class="kss-button kss-button--secondary" type="submit" :disabled="busy">Save draft</button><button class="kss-button kss-button--primary" type="button" :disabled="busy" @click="save(true)">Publish news</button></div>
    </form>
  </PortalWorkspace>
</template>

<style scoped>
.editor{display:grid;gap:10px;max-width:760px;background:white;padding:24px;border-radius:14px;box-shadow:0 1px 2px #23405f0f,0 4px 16px #23405f14}.editor label{margin-top:8px;font-weight:700}.editor label span{font-weight:400;color:#59697a;font-size:13px}.editor small{color:#59697a}.kss-control{min-height:46px;width:100%;padding:10px 12px;border:1px solid #aab6c2;border-radius:10px;font:inherit}.editor textarea{resize:vertical}.kss-control:focus-visible,.kss-button:focus-visible{outline:3px solid #4aa4d0;outline-offset:2px}.saved-message{color:#1d6834}.editor-error{color:#a51e32}.editor-actions{display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap;margin-top:14px}.kss-button{min-height:46px;border:0;padding:10px 16px;border-radius:10px;font:700 15px inherit;cursor:pointer;text-decoration:none}.kss-button--primary{background:#23405f;color:white}.kss-button--secondary{background:white;color:#23405f;border:1px solid #23405f}.back-link{margin-right:auto;align-self:center;color:#23405f}@media(max-width:600px){.editor{padding:18px}.editor-actions{display:grid;grid-template-columns:1fr 1fr}.back-link{grid-column:1/-1}}
.editor .check-row{display:flex;align-items:center;gap:9px}.kss-button--danger{background:white;color:#a51e32;border:1px solid #a51e32}
</style>
