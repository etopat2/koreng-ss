<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { apiFetch } from '../../core/api'
import PortalWorkspace from '../PortalWorkspace.vue'

type InboxItem = { id: string; name: string; email: string | null; phone: string | null; subject?: string; message?: string; interest?: string; status: string; assigned_to: string | null; staff_notes: string | null; created_at: string }
const section = ref<'enquiries' | 'support'>('enquiries')
const items = ref<InboxItem[]>([])
const selected = ref<InboxItem | null>(null)
const error = ref('')
const notice = ref('')
const loading = ref(false)
const statusOptions = computed(() => section.value === 'enquiries' ? ['new', 'reviewing', 'waiting', 'replied', 'closed'] : ['new', 'contacted', 'planning', 'completed', 'closed'])

async function load() {
  loading.value = true; error.value = ''
  try {
    const response = await apiFetch(`/api/v1/website/${section.value === 'enquiries' ? 'enquiries' : 'support-pledges'}`)
    if (!response.ok) throw new Error('We could not load the school inbox. Please try again when online.')
    items.value = ((await response.json()) as { data: InboxItem[] }).data
    selected.value = items.value.find(item => item.id === selected.value?.id) || items.value[0] || null
  } catch (reason) { error.value = reason instanceof Error ? reason.message : 'We could not load the school inbox.' }
  finally { loading.value = false }
}

async function save() {
  if (!selected.value) return
  const endpoint = section.value === 'enquiries' ? 'enquiries' : 'support-pledges'
  const response = await apiFetch(`/api/v1/website/${endpoint}/${selected.value.id}`, { method: 'PATCH', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ status: selected.value.status, assigned_to: selected.value.assigned_to, staff_notes: selected.value.staff_notes }) })
  if (!response.ok) { error.value = 'This follow-up could not be saved. Check your connection and try again.'; return }
  const body = await response.json() as { data: InboxItem }
  selected.value = body.data
  items.value = items.value.map(item => item.id === body.data.id ? body.data : item)
  notice.value = 'Follow-up saved.'; error.value = ''
}

function replyHref(item: InboxItem) {
  if (item.email) return `mailto:${item.email}?subject=${encodeURIComponent(`Re: ${item.subject || 'Koreng Secondary School enquiry'}`)}`
  if (item.phone) return `https://wa.me/${item.phone.replace(/\D/g, '')}?text=${encodeURIComponent('Hello, this is Koreng Secondary School following up on your message.')}`
  return ''
}
async function downloadReport() {
  const response = await apiFetch('/api/v1/website/support-pledges/report.csv')
  if (!response.ok) { error.value = 'The follow-up report could not be downloaded.'; return }
  const blob = await response.blob(); const url = URL.createObjectURL(blob); const link = document.createElement('a'); link.href = url; link.download = 'koreng-support-follow-ups.csv'; link.click(); URL.revokeObjectURL(url)
}
onMounted(() => void load())
</script>

<template>
  <PortalWorkspace>
    <p class="lead">Messages and support offers sent to the school website. Contact details are visible to authorised school staff only.</p>
    <div class="inbox-actions"><div class="inbox-tabs" role="group" aria-label="Inbox type"><button :aria-pressed="section === 'enquiries'" @click="section = 'enquiries'; void load()">Enquiries</button><button :aria-pressed="section === 'support'" @click="section = 'support'; void load()">Support offers</button></div><button v-if="section === 'support'" class="report-button" @click="downloadReport">Download follow-up list</button></div>
    <p v-if="error" class="inbox-error" role="alert">{{ error }}</p><p v-if="notice" class="inbox-success" role="status">{{ notice }}</p>
    <div class="inbox-layout"><section class="inbox-list" aria-label="Inbox messages"><p v-if="loading">Loading messages…</p><button v-for="item in items" :key="item.id" class="inbox-item" :aria-current="selected?.id === item.id ? 'true' : undefined" @click="selected = item"><strong>{{ item.name }}</strong><span>{{ item.subject || item.interest }}</span><small>{{ item.created_at }} · {{ item.status }}</small></button><p v-if="!loading && !items.length" class="empty">Nothing has arrived yet. New website messages will appear here.</p></section>
      <section v-if="selected" class="inbox-detail" aria-label="Selected message"><p class="inbox-label">{{ section === 'enquiries' ? 'Website enquiry' : 'Support offer' }}</p><h2>{{ selected.subject || selected.interest }}</h2><p class="inbox-from">{{ selected.name }} · {{ selected.created_at }}</p><p class="inbox-message">{{ selected.message || 'No message was added.' }}</p><dl><div><dt>Email</dt><dd>{{ selected.email || 'Not provided' }}</dd></div><div><dt>Phone</dt><dd>{{ selected.phone || 'Not provided' }}</dd></div></dl><a v-if="replyHref(selected)" class="reply-link" :href="replyHref(selected)" target="_blank" rel="noopener">Reply by {{ selected.email ? 'email' : 'WhatsApp' }}</a><label>Status<select v-model="selected.status"><option v-for="status in statusOptions" :key="status" :value="status">{{ status.replace('_', ' ') }}</option></select></label><label>Staff follow-up notes<textarea v-model="selected.staff_notes" rows="4" maxlength="10000" placeholder="Add a note for school staff"></textarea></label><button class="save-button" @click="save">Save follow-up</button></section>
    </div>
  </PortalWorkspace>
</template>

<style scoped>
.lead{color:var(--text-secondary)}.inbox-actions,.inbox-tabs{display:flex;align-items:center;gap:8px;flex-wrap:wrap}.inbox-actions{justify-content:space-between;margin:18px 0}.inbox-tabs button,.report-button{min-height:44px;padding:9px 14px;border:1px solid var(--border-strong);border-radius:12px;background:var(--surface-1);color:var(--text-primary);font:inherit;font-weight:700}.inbox-tabs button[aria-pressed=true],.save-button{background:var(--kss-navy);color:white}.inbox-layout{display:grid;grid-template-columns:minmax(260px,.75fr) minmax(0,1.25fr);gap:16px;align-items:start}.inbox-list,.inbox-detail{display:grid;gap:12px;padding:18px;border:1px solid var(--border-subtle);border-radius:18px;background:var(--surface-1);box-shadow:var(--shadow-card)}.inbox-item{display:grid;gap:4px;padding:12px;border:1px solid var(--border-subtle);border-radius:12px;background:var(--surface-0);color:var(--text-primary);text-align:left}.inbox-item[aria-current=true]{border-color:var(--kss-crimson);box-shadow:0 0 0 2px color-mix(in srgb,var(--kss-crimson) 18%,transparent)}.inbox-item span,.inbox-item small,.inbox-from{color:var(--text-secondary)}.inbox-detail h2{margin:0}.inbox-label{margin:0;color:var(--kss-crimson);font-weight:800;text-transform:uppercase;letter-spacing:.08em;font-size:.8rem}.inbox-message{white-space:pre-wrap}.inbox-detail dl{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.inbox-detail dl div{padding:10px;border-radius:10px;background:var(--surface-0)}.inbox-detail dt{font-size:.8rem;color:var(--text-secondary)}.inbox-detail dd{margin:0;overflow-wrap:anywhere}.inbox-detail label{display:grid;gap:6px;font-weight:700}.inbox-detail input,.inbox-detail select,.inbox-detail textarea{width:100%;min-height:44px;padding:10px;border:1px solid var(--border-strong);border-radius:10px;background:var(--surface-0);color:var(--text-primary);font:inherit}.reply-link{color:var(--text-link);font-weight:700}.save-button{min-height:46px;border:0;border-radius:11px;font:inherit;font-weight:800}.inbox-error,.inbox-success,.empty{padding:12px;border-radius:12px;background:var(--surface-2)}.inbox-error{color:var(--color-danger)}.inbox-success{color:var(--color-success)}@media(max-width:740px){.inbox-layout{grid-template-columns:1fr}.inbox-detail dl{grid-template-columns:1fr}}
</style>
