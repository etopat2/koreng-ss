<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import type { SyncRecord } from '../../core/db'
import { useAuthStore } from '../../core/auth'
import PortalWorkspace from '../PortalWorkspace.vue'
import { createStudentOffline, students, type StudentData } from '../../modules/students/repo'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const records = ref<SyncRecord<StudentData>[]>([])
const search = ref('')
const busy = ref(false)
const saved = ref(false)
const error = ref('')
const importFile = ref<File | null>(null)
const importHeaders = ref<string[]>([])
const importMapping = ref<Record<string, string>>({})
const importFields = ['admission_no', 'first_name', 'middle_name', 'last_name', 'sex', 'date_of_birth', 'student_type', 'enrolled_on', 'village', 'parish', 'religion', 'previous_school', 'guardian_name', 'guardian_phone', 'guardian_relationship']
const importPreview = ref<Array<{ row: number; data: Record<string, unknown>; errors: Record<string, string[]>; warnings: string[] }>>([])
const importStatus = ref('')
const importing = ref(false)
const form = ref({ first_name: '', middle_name: '', last_name: '', sex: '', date_of_birth: '', student_type: 'day', status: 'active', enrolled_on: new Date().toISOString().slice(0, 10) })
const subscription = students.live().subscribe({ next: value => { records.value = value }, error: () => { records.value = [] } })
onBeforeUnmount(() => subscription.unsubscribe())
const isNew = computed(() => route.path === '/students/new')
const isEdit = computed(() => route.path.endsWith('/edit'))
const editingId = computed(() => isEdit.value && typeof route.params.id === 'string' ? route.params.id : null)
const selected = computed(() => records.value.find(record => record.id === route.params.id))
const qrCode = ref('')
watch(selected, record => {
  if (!record || !isEdit.value) return
  form.value = { first_name: record.data?.first_name || '', middle_name: record.data?.middle_name || '', last_name: record.data?.last_name || '', sex: record.data?.sex || '', date_of_birth: record.data?.date_of_birth || '', student_type: record.data?.student_type || 'day', status: record.data?.status || 'active', enrolled_on: record.data?.enrolled_on || '' }
}, { immediate: true })
watch(() => route.params.id, async id => {
  qrCode.value = ''
  if (typeof id !== 'string' || !auth.session?.token) return
  try {
    const response = await fetch(`/api/v1/students/${id}/id-card`, { headers: { Authorization: `Bearer ${auth.session.token}`, Accept: 'application/json' } })
    if (response.ok) qrCode.value = ((await response.json()) as { data?: { qr_code?: string } }).data?.qr_code || ''
  } catch { qrCode.value = '' }
}, { immediate: true })
const shown = computed(() => records.value.filter(record => !record.deleted_at && JSON.stringify(record.data).toLowerCase().includes(search.value.toLowerCase())).sort((a, b) => String(a.data?.last_name || '').localeCompare(String(b.data?.last_name || ''))))
async function save() {
  busy.value = true; error.value = ''; saved.value = false
  try {
    const fields = { ...form.value, sex: (form.value.sex || null) as StudentData['sex'], date_of_birth: form.value.date_of_birth || null, student_type: form.value.student_type as StudentData['student_type'], status: form.value.status as StudentData['status'] }
    if (editingId.value) { await students.update(editingId.value, fields); await router.replace(`/students/${editingId.value}`) }
    else await createStudentOffline(fields)
    saved.value = true
    if (!editingId.value) await router.replace('/students')
  } catch { error.value = 'We could not save this learner on this device. Please check the details and try again.' }
  finally { busy.value = false }
}
async function previewImport() {
  if (!importFile.value || !auth.session?.token) return
  importing.value = true; importStatus.value = ''; importPreview.value = []
  const body = new FormData(); body.set('file', importFile.value); Object.entries(importMapping.value).forEach(([field, header]) => { if (header) body.set(`mapping[${field}]`, header) })
  try {
    const response = await fetch('/api/v1/students/import/preview', { method: 'POST', headers: { Authorization: `Bearer ${auth.session.token}`, Accept: 'application/json' }, body })
    const json = await response.json() as { data?: typeof importPreview.value; meta?: { headers?: string[] }; message?: string }
    if (!response.ok) throw new Error(json.message || 'Could not preview this spreadsheet.')
    importPreview.value = json.data || []
    if (json.meta?.headers) {
      importHeaders.value = json.meta.headers
      for (const field of importFields) {
        if (!importMapping.value[field]) importMapping.value[field] = importHeaders.value.find(header => header.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '') === field) || ''
      }
    }
  } catch (cause) { importStatus.value = cause instanceof Error ? cause.message : 'Could not preview this spreadsheet.' }
  finally { importing.value = false }
}
async function commitImport() {
  if (!importFile.value || !auth.session?.token || importPreview.value.some(row => Object.keys(row.errors).length)) return
  importing.value = true
  const body = new FormData(); body.set('file', importFile.value); Object.entries(importMapping.value).forEach(([field, header]) => { if (header) body.set(`mapping[${field}]`, header) })
  try {
    const response = await fetch('/api/v1/students/import', { method: 'POST', headers: { Authorization: `Bearer ${auth.session.token}`, Accept: 'application/json' }, body })
    const json = await response.json() as { data?: { id: string }; message?: string }
    if (!response.ok || !json.data) throw new Error(json.message || 'Could not start this import.')
    importStatus.value = 'Import queued. You can keep using the portal while it runs.'
  } catch (cause) { importStatus.value = cause instanceof Error ? cause.message : 'Could not start this import.' }
  finally { importing.value = false }
}
async function downloadTemplate() {
  if (!auth.session?.token) return
  const response = await fetch('/api/v1/students/import/template', { headers: { Authorization: `Bearer ${auth.session.token}` } })
  if (!response.ok) { importStatus.value = 'Could not download the template.'; return }
  const link = document.createElement('a'); link.href = URL.createObjectURL(await response.blob()); link.download = 'students-template.csv'; link.click(); URL.revokeObjectURL(link.href)
}
function printIdCard() { window.print() }
</script>

<template>
  <PortalWorkspace>
    <template v-if="isNew || isEdit">
      <p class="students-intro">{{ isEdit ? 'Changes save on this device and upload when you are online.' : 'This form works offline. The official admission number arrives when this device syncs.' }}</p>
      <form class="student-form" @submit.prevent="save">
        <label>First name<input v-model.trim="form.first_name" required maxlength="100" autocomplete="given-name"></label>
        <label>Middle name<input v-model.trim="form.middle_name" maxlength="100"></label>
        <label>Last name<input v-model.trim="form.last_name" required maxlength="100" autocomplete="family-name"></label>
        <label>Sex<select v-model="form.sex"><option value="">Not recorded</option><option value="female">Female</option><option value="male">Male</option><option value="other">Other</option></select></label>
        <label>Date of birth<input v-model="form.date_of_birth" type="date" :max="new Date().toISOString().slice(0, 10)"></label>
        <label>Student type<select v-model="form.student_type"><option value="day">Day</option><option value="boarding">Boarding</option></select></label>
        <label>Enrolment date<input v-model="form.enrolled_on" type="date"></label>
        <p v-if="error" role="alert" class="student-error">{{ error }}</p><p v-if="saved" role="status">Saved on this device. Number pending.</p>
        <div class="student-actions"><RouterLink :to="isEdit ? `/students/${editingId}` : '/students'">Cancel</RouterLink><button :disabled="busy">{{ busy ? 'Saving…' : isEdit ? 'Save changes' : 'Save learner' }}</button></div>
      </form>
    </template>
    <template v-else-if="selected">
      <RouterLink class="student-back" to="/students">← All learners</RouterLink><h1>{{ selected.data?.first_name }} {{ selected.data?.middle_name }} {{ selected.data?.last_name }}</h1>
      <RouterLink v-if="auth.can('students.manage')" class="student-button" :to="`/students/${selected.id}/edit`">Edit learner</RouterLink>
      <p class="students-intro">{{ selected.data?.admission_no || 'Number pending' }} · {{ selected.data?.student_type || 'Day' }} · {{ selected.data?.status || 'Active' }} <span v-if="selected.data?.class_colour" class="colour-chip" :style="{ '--student-colour': selected.data.class_colour }">Class T-shirt colour</span></p>
      <section class="student-card id-card"><div><p class="portal-eyebrow">Koreng Secondary School</p><strong>{{ selected.data?.first_name }} {{ selected.data?.last_name }}</strong><p>{{ selected.data?.admission_no || 'Number pending' }}</p><span v-if="selected.data?.class_colour" class="colour-swatch" :style="{ backgroundColor: selected.data.class_colour }">T-shirt colour</span></div><img v-if="qrCode" :src="qrCode" alt="Learner ID QR code"><button type="button" @click="printIdCard">Print ID card</button></section>
      <nav class="student-tabs" aria-label="Learner profile"><a href="#details">Details</a><a href="#guardians">Guardians</a><a href="#fees">Fees</a><a href="#academics">Academics</a><a href="#attendance">Attendance</a><a href="#documents">Documents</a></nav>
      <section id="details" class="student-card"><h2>Details</h2><p>Date of birth: {{ selected.data?.date_of_birth || 'Not recorded' }}</p><p>Class: {{ selected.data?.stream_name || 'Not assigned' }}</p></section>
      <section v-for="tab in ['Guardians', 'Fees', 'Academics', 'Attendance', 'Documents']" :id="tab.toLowerCase()" :key="tab" class="student-card"><h2>{{ tab }}</h2><p>{{ tab === 'Guardians' ? 'Guardian details can be linked once entered.' : `${tab} records will appear here when that school workflow is ready.` }}</p></section>
    </template>
    <template v-else>
      <div class="students-heading"><div><p class="students-intro">Search the learners saved on this device. Changes upload when you are online.</p></div><RouterLink class="student-button" to="/students/new">Add learner</RouterLink></div>
      <label class="student-search">Search by name or number<input v-model="search" type="search" placeholder="Name or admission number"></label>
      <div v-if="shown.length" class="student-list"><RouterLink v-for="record in shown" :key="record.id" class="student-row" :to="`/students/${record.id}`"><span class="student-avatar">{{ record.data?.first_name?.slice(0, 1) }}{{ record.data?.last_name?.slice(0, 1) }}</span><span class="student-name"><strong>{{ record.data?.first_name }} {{ record.data?.middle_name }} {{ record.data?.last_name }}</strong><small>{{ record.data?.admission_no || 'Number pending' }} Â· {{ record.data?.student_type === 'boarding' ? 'Boarding' : 'Day' }}</small></span><span v-if="record.data?.class_colour" class="colour-dot" :style="{ backgroundColor: record.data.class_colour }" aria-label="Class T-shirt colour"></span><span class="student-sync">{{ record._dirty ? 'Waiting to sync' : 'Saved' }}</span></RouterLink></div>
      <section v-else class="student-empty"><h2>No learners on this device</h2><p>Connect and sync, or add a learner now. Their official number will be assigned when the record reaches the school server.</p><RouterLink class="student-button" to="/students/new">Add first learner</RouterLink></section>
      <details v-if="auth.can('students.import')" class="student-import"><summary>Import learners from a spreadsheet</summary><p>Start with the template. Upload a CSV or Excel file to check every row before it is queued.</p><button type="button" class="student-template" @click="downloadTemplate">Download student template</button><label>Choose a spreadsheet<input type="file" accept=".csv,.txt,.xlsx,.xls" @change="importFile = ($event.target as HTMLInputElement).files?.[0] || null; importPreview = []; importHeaders = []"></label><div v-if="importHeaders.length" class="mapping-grid"><label v-for="field in importFields" :key="field">{{ field.replaceAll('_', ' ') }}<select v-model="importMapping[field]"><option value="">Not in this sheet</option><option v-for="header in importHeaders" :key="header" :value="header">{{ header }}</option></select></label></div><button type="button" class="student-button" :disabled="!importFile || importing" @click="previewImport">{{ importing ? 'Checkingâ€¦' : 'Preview rows' }}</button><p v-if="importStatus" role="status">{{ importStatus }}</p><div v-if="importPreview.length" class="import-preview"><p>{{ importPreview.filter(row => !Object.keys(row.errors).length).length }} valid Â· {{ importPreview.filter(row => Object.keys(row.errors).length).length }} with errors</p><article v-for="row in importPreview" :key="row.row"><strong>Row {{ row.row }} Â· {{ row.data.first_name || 'Learner name missing' }} {{ row.data.last_name }}</strong><small v-for="message in Object.values(row.errors).flat()" :key="message" class="student-error">{{ message }}</small><small v-for="message in row.warnings" :key="message">{{ message }}</small></article><button type="button" class="student-button" :disabled="importing || importPreview.some(row => Object.keys(row.errors).length > 0)" @click="commitImport">Queue import</button></div></details>
    </template>
  </PortalWorkspace>
</template>

<style scoped>
.students-heading{display:flex;align-items:center;justify-content:space-between;gap:20px;margin-bottom:18px}
.students-intro{max-width:720px;margin:8px 0 16px;color:var(--text-secondary)}
.student-search{display:grid;gap:8px;margin:22px 0;font-weight:650}
.student-search input,.student-form input,.student-form select,.mapping-grid select{width:100%;min-height:48px;padding:10px 12px;border:1px solid var(--border-subtle);border-radius:var(--radius-2);background:var(--surface-1);color:var(--text-primary);font:inherit}
.student-search input:focus,.student-form input:focus,.student-form select:focus,.mapping-grid select:focus{outline:3px solid color-mix(in srgb,var(--kss-gold) 55%,transparent);outline-offset:2px}
.student-list{display:grid;gap:10px}
.student-row{display:flex;align-items:center;gap:14px;min-height:76px;padding:12px 16px;border:1px solid var(--border-subtle);border-radius:var(--radius-3);background:var(--surface-1);color:var(--text-primary);text-decoration:none;transition:transform .16s ease,border-color .16s ease}
.student-row:hover{transform:translateY(-1px);border-color:var(--kss-gold)}
.student-avatar{display:grid;place-items:center;width:44px;height:44px;border-radius:50%;background:var(--surface-2);font-weight:750;flex:none}
.student-name{display:grid;gap:4px;flex:1;min-width:0}.student-name small,.student-sync{color:var(--text-secondary);font-size:13px}.student-name strong{overflow-wrap:anywhere}
.student-button,.student-actions button{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:10px 18px;border:0;border-radius:var(--radius-pill);background:var(--kss-primary,#23405f);color:white;font-weight:700;text-decoration:none;cursor:pointer}
.student-button:focus-visible,.student-actions button:focus-visible,.student-template:focus-visible{outline:3px solid var(--kss-gold);outline-offset:3px}
.student-button:disabled{opacity:.55;cursor:wait}
.student-empty,.student-card,.student-form{display:grid;gap:14px;padding:22px;border:1px solid var(--border-subtle);border-radius:var(--radius-3);background:var(--surface-1);box-shadow:var(--shadow-sm,0 4px 18px #13263a0d)}
.student-empty{justify-items:center;text-align:center;padding:36px 22px}.student-empty h2,.student-empty p{margin:0}.student-empty p{max-width:600px;color:var(--text-secondary)}
.student-form{grid-template-columns:repeat(2,minmax(0,1fr));margin-top:16px}.student-form label{display:grid;gap:8px;font-weight:650}.student-actions{grid-column:1/-1;display:flex;justify-content:flex-end;align-items:center;gap:18px;margin-top:6px}.student-actions a{display:inline-flex;align-items:center;min-height:44px;color:var(--text-secondary)}
.student-error{color:var(--kss-danger,#a52235)}.student-tabs{display:flex;gap:10px;overflow:auto;padding:12px 0}.student-tabs a{display:grid;place-items:center;min-height:44px;padding:0 14px;border-radius:var(--radius-pill);background:var(--surface-2);color:var(--text-primary);white-space:nowrap;text-decoration:none}.student-card{margin:12px 0}.student-back{display:inline-flex;min-height:44px;align-items:center;color:var(--text-secondary)}
.student-import{display:grid;gap:12px;margin-top:28px;padding:18px;border:1px solid var(--border-subtle);border-radius:var(--radius-3);background:var(--surface-1)}.student-import summary{display:flex;align-items:center;min-height:44px;font-weight:700;cursor:pointer}.student-import label{display:grid;gap:8px}.student-template{min-height:44px;justify-self:start;padding:8px 14px;border:1px solid var(--border-subtle);border-radius:var(--radius-pill);background:var(--surface-2);color:var(--text-primary);font:inherit;cursor:pointer}.import-preview{display:grid;gap:10px}.import-preview article{display:grid;gap:5px;padding:12px;border-radius:var(--radius-2);background:var(--surface-2)}.mapping-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.colour-dot{display:inline-block;width:24px;height:24px;border:1px solid var(--border-subtle);border-radius:50%;flex:none}.colour-swatch{display:inline-flex;align-items:center;width:auto;height:auto;padding:7px 12px;border:1px solid var(--border-subtle);border-radius:var(--radius-pill);font-size:13px}.colour-chip{display:inline-flex;align-items:center;gap:7px;padding:5px 10px;border-radius:var(--radius-pill);background:var(--surface-2);font-size:13px}.colour-chip:before{content:'';width:16px;height:16px;border-radius:50%;background:var(--student-colour);border:1px solid var(--border-subtle)}
.id-card{grid-template-columns:1fr auto auto;align-items:center}.id-card>div{display:grid;gap:6px}.id-card p{margin:0}.id-card img{width:110px;height:110px}.id-card button{min-height:44px;padding:8px 14px;border:1px solid var(--border-subtle);border-radius:var(--radius-pill);background:var(--surface-2);color:var(--text-primary);font:inherit;cursor:pointer}
@media(max-width:640px){.students-heading{align-items:flex-start;flex-direction:column}.student-form{grid-template-columns:1fr;padding:18px}.student-row{align-items:flex-start}.student-sync{max-width:90px;text-align:right}.student-actions{grid-column:auto;justify-content:space-between}.student-button{width:100%}.mapping-grid{grid-template-columns:1fr}.id-card{grid-template-columns:1fr auto}.id-card img{grid-column:1;grid-row:2}.id-card button{grid-column:1/-1}}
@media(max-width:767px){:global(.workspace:has(.student-form) .workspace-mobile-nav){display:none}}
@media(prefers-reduced-motion:reduce){.student-row{transition:none}}
@media print{.student-back,:global(.workspace-header),:global(.workspace-mobile-nav),:global(.workspace-offline),.student-tabs,.student-card:not(.id-card),.student-card.id-card button{display:none!important}.student-card.id-card{display:grid!important;border:0;box-shadow:none;break-inside:avoid}}
</style>


