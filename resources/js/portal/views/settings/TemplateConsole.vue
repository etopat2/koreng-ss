<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { apiFetch } from '../../core/api'
import { useAuthStore } from '../../core/auth'
import { useConnectivityStore } from '../../core/connectivity'

type Template = { id?: string; type: string; name: string; content: string; page_size: string; active: boolean; version?: number }
const auth = useAuthStore()
const connectivity = useConnectivityStore()
const canManage = computed(() => connectivity.state === 'online' && auth.can('settings.manage'))
const templates = ref<Template[]>([])
const selected = ref<Template>({ type: 'letter', name: 'New letter', content: 'Koreng Secondary School\n\nDate: {{date}}\n\nTo: {{student.name}}\nClass: {{student.class}}\n\n', page_size: 'A4', active: true })
const revisions = ref<Record<string, unknown>[]>([])
const notice = ref('')
const error = ref('')
const placeholders = ['{{student.name}}', '{{student.class}}', '{{date}}', '{{school.name}}', '{{term.name}}', '{{receipt.number}}', '{{amount.ugx}}']
const sample = computed(() => selected.value.content.replaceAll('{{student.name}}', 'Amina Akello').replaceAll('{{student.class}}', 'S2 North').replaceAll('{{date}}', '14/12/2026').replaceAll('{{school.name}}', 'Koreng Secondary School').replaceAll('{{term.name}}', 'Term 1').replaceAll('{{receipt.number}}', 'KSS-001').replaceAll('{{amount.ugx}}', 'UGX 25,000'))
async function load() { const response = await apiFetch('/api/v1/document-templates'); if (!response.ok) { error.value = 'Templates could not be loaded.'; return }; templates.value = ((await response.json()) as { data: Template[] }).data }
async function save() { const response = await apiFetch(selected.value.id ? `/api/v1/document-templates/${selected.value.id}` : '/api/v1/document-templates', { method: selected.value.id ? 'PUT' : 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(selected.value) }); if (!response.ok) { error.value = 'Check the template fields, then save again.'; return }; const body = await response.json() as { data: Template }; selected.value = body.data; notice.value = 'Template saved with a version history.'; await load(); await loadRevisions() }
async function loadRevisions() { if (!selected.value.id) return; const response = await apiFetch(`/api/v1/document-templates/${selected.value.id}/revisions`); if (response.ok) revisions.value = ((await response.json()) as { data: Record<string, unknown>[] }).data }
async function restore(id: string) { const response = await apiFetch(`/api/v1/document-templates/${selected.value.id}/revisions/${id}/restore`, { method: 'POST' }); if (!response.ok) { error.value = 'That version could not be restored.'; return }; selected.value = ((await response.json()) as { data: Template }).data; notice.value = 'Earlier version restored.'; await loadRevisions() }
function add() { selected.value = { type: 'letter', name: 'New template', content: '{{school.name}}\n{{date}}\n\n{{student.name}}\n{{student.class}}', page_size: 'A4', active: true }; revisions.value = [] }
function insert(value: string) { selected.value.content += value }
function print() { window.print() }
onMounted(() => { void load() })
</script>

<template>
  <main class="template-console">
    <header><RouterLink to="/settings">Settings</RouterLink><p class="eyebrow">Document templates</p><h1>School documents</h1><p>Create reusable layouts for letters, receipts, invoices, certificates and ID cards. Printing workflows will use these templates in later phases.</p></header>
    <p v-if="error" role="alert">{{ error }}</p><p v-if="notice" role="status">{{ notice }}</p>
    <div class="template-layout"><aside aria-label="Saved templates"><button v-for="item in templates" :key="item.id" class="template-link" @click="selected=item; void loadRevisions()">{{ item.name }} · {{ item.type }}</button><button class="template-action" @click="add">New template</button></aside>
      <section class="template-editor"><label>Template name<input v-model="selected.name" maxlength="120"></label><label>Document type<select v-model="selected.type"><option value="letter">Letter</option><option value="receipt">Receipt</option><option value="invoice">Invoice</option><option value="certificate">Certificate</option><option value="id_card">ID card</option></select></label><label>Print size<select v-model="selected.page_size"><option>A4</option><option>A5</option><option>80mm</option></select></label><label>Template content<textarea v-model="selected.content" rows="14"></textarea></label><div><span>Insert a field:</span><button v-for="value in placeholders" :key="value" class="chip" @click="insert(value)">{{ value }}</button></div><div class="actions"><button :disabled="!canManage" @click="save">Save new version</button><button class="secondary" @click="print">Print preview</button></div></section>
      <section class="template-preview"><h2>Sample preview</h2><pre :class="['paper', (selected.page_size === '80mm' ? 'size-80mm' : selected.page_size.toLowerCase())]">{{ sample }}</pre><h2>Version history</h2><article v-for="revision in revisions" :key="String(revision.id)" class="revision"><span>{{ revision.created_at }}</span><button class="secondary" :disabled="!canManage" @click="restore(String(revision.id))">Restore version</button></article></section>
    </div>
  </main>
</template>

<style scoped>
.template-console{min-height:100vh;padding:clamp(20px,4vw,48px);background:var(--surface-page);color:var(--text-primary)}header{max-width:1100px;margin:auto auto 24px}.eyebrow{color:var(--brand-primary);font-weight:700}.template-layout{max-width:1100px;margin:auto;display:grid;grid-template-columns:minmax(180px,.65fr) minmax(260px,1.4fr) minmax(240px,1fr);gap:18px}.template-layout>aside,.template-editor,.template-preview{padding:20px;border:1px solid var(--border-subtle);border-radius:var(--radius-card);background:var(--surface-1);box-shadow:var(--shadow-card)}.template-layout>aside{display:flex;flex-direction:column;gap:8px}.template-link,.template-action,.chip,.actions button,.revision button{min-height:40px;padding:8px 12px;border-radius:10px;border:1px solid var(--border-strong);background:var(--surface-2);color:var(--text-primary);cursor:pointer}.template-editor{display:grid;gap:14px}.template-editor label{display:grid;gap:6px;font-weight:650}.template-editor input,.template-editor select,.template-editor textarea{width:100%;padding:10px;border:1px solid var(--border-strong);border-radius:9px;background:var(--surface-2);color:var(--text-primary);font:inherit}.template-editor>div{display:flex;flex-wrap:wrap;gap:6px}.chip{font-size:12px}.actions{display:flex;gap:8px}.paper{min-height:300px;padding:24px;background:white;color:#20242a;white-space:pre-wrap;box-shadow:0 8px 24px #10182020}.paper.a5{max-width:420px}.paper.size-80mm{max-width:280px}.revision{display:flex;justify-content:space-between;gap:8px;padding:10px 0;border-bottom:1px solid var(--border-subtle)}@media(max-width:850px){.template-layout{grid-template-columns:1fr}.template-layout>aside{flex-direction:row;overflow:auto}.template-link{white-space:nowrap}}@media print{body *{visibility:hidden}.paper,.paper *{visibility:visible}.paper{position:absolute;inset:0;width:100%;max-width:none;box-shadow:none}}
</style>
