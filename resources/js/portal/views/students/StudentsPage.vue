<script setup lang="ts">
import { computed, onBeforeUnmount, ref } from 'vue'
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
const importPreview = ref<Array<{ row: number; data: Record<string, unknown>; errors: Record<string, string[]>; warnings: string[] }>>([])
const importStatus = ref('')
const importing = ref(false)
const form = ref({ first_name: '', middle_name: '', last_name: '', sex: '', date_of_birth: '', student_type: 'day', status: 'active', enrolled_on: new Date().toISOString().slice(0, 10) })
const subscription = students.live().subscribe({ next: value => { records.value = value }, error: () => { records.value = [] } })
onBeforeUnmount(() => subscription.unsubscribe())
const isNew = computed(() => route.path === '/students/new')
const selected = computed(() => records.value.find(record => record.id === route.params.id))
const shown = computed(() => records.value.filter(record => !record.deleted_at && JSON.stringify(record.data).toLowerCase().includes(search.value.toLowerCase())).sort((a, b) => String(a.data?.last_name || '').localeCompare(String(b.data?.last_name || ''))))
async function save() {
  busy.value = true; error.value = ''; saved.value = false
  try {
    await createStudentOffline({ ...form.value, sex: (form.value.sex || null) as StudentData['sex'], date_of_birth: form.value.date_of_birth || null, student_type: form.value.student_type as StudentData['student_type'], status: form.value.status as StudentData['status'] })
    saved.value = true
    await router.replace('/students')
  } catch { error.value = 'We could not save this learner on this device. Please check the details and try again.' }
  finally { busy.value = false }
}
async function previewImport() {
  if (!importFile.value || !auth.session?.token) return
  importing.value = true; importStatus.value = ''; importPreview.value = []
  const body = new FormData(); body.set('file', importFile.value)
  try {
    const response = await fetch('/api/v1/students/import/preview', { method: 'POST', headers: { Authorization: `Bearer ${auth.session.token}`, Accept: 'application/json' }, body })
    const json = await response.json() as { data?: typeof importPreview.value; message?: string }
    if (!response.ok) throw new Error(json.message || 'Could not preview this spreadsheet.')
    importPreview.value = json.data || []
  } catch (cause) { importStatus.value = cause instanceof Error ? cause.message : 'Could not preview this spreadsheet.' }
  finally { importing.value = false }
}
async function commitImport() {
  if (!importFile.value || !auth.session?.token || importPreview.value.some(row => Object.keys(row.errors).length)) return
  importing.value = true
  const body = new FormData(); body.set('file', importFile.value)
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
</script>

<template>
  <PortalWorkspace>
    <template v-if="isNew">
      <p class="students-intro">This form works offline. The official admission number arrives when this device syncs.</p>
      <form class="student-form" @submit.prevent="save">
        <label>First name<input v-model.trim="form.first_name" required maxlength="100" autocomplete="given-name"></label>
        <label>Middle name<input v-model.trim="form.middle_name" maxlength="100"></label>
        <label>Last name<input v-model.trim="form.last_name" required maxlength="100" autocomplete="family-name"></label>
        <label>Sex<select v-model="form.sex"><option value="">Not recorded</option><option value="female">Female</option><option value="male">Male</option><option value="other">Other</option></select></label>
        <label>Date of birth<input v-model="form.date_of_birth" type="date" :max="new Date().toISOString().slice(0, 10)"></label>
        <label>Student type<select v-model="form.student_type"><option value="day">Day</option><option value="boarding">Boarding</option></select></label>
        <label>Enrolment date<input v-model="form.enrolled_on" type="date"></label>
        <p v-if="error" role="alert" class="student-error">{{ error }}</p><p v-if="saved" role="status">Saved on this device. Number pending.</p>
        <div class="student-actions"><RouterLink to="/students">Cancel</RouterLink><button :disabled="busy">{{ busy ? 'Saving…' : 'Save learner' }}</button></div>
      </form>
    </template>
    <template v-else-if="selected">
      <RouterLink class="student-back" to="/students">← All learners</RouterLink><h1>{{ selected.data?.first_name }} {{ selected.data?.middle_name }} {{ selected.data?.last_name }}</h1>
      <p class="students-intro">{{ selected.data?.admission_no || 'Number pending' }} · {{ selected.data?.student_type || 'Day' }} · {{ selected.data?.status || 'Active' }}</p>
      <nav class="student-tabs" aria-label="Learner profile"><a href="#details">Details</a><a href="#guardians">Guardians</a><a href="#fees">Fees</a><a href="#academics">Academics</a><a href="#attendance">Attendance</a><a href="#documents">Documents</a></nav>
      <section id="details" class="student-card"><h2>Details</h2><p>Date of birth: {{ selected.data?.date_of_birth || 'Not recorded' }}</p><p>Class: {{ selected.data?.stream_name || 'Not assigned' }}</p></section>
      <section v-for="tab in ['Guardians', 'Fees', 'Academics', 'Attendance', 'Documents']" :id="tab.toLowerCase()" :key="tab" class="student-card"><h2>{{ tab }}</h2><p>{{ tab === 'Guardians' ? 'Guardian details can be linked once entered.' : `${tab} records will appear here when that school workflow is ready.` }}</p></section>
    </template>
    <template v-else>
      <div class="students-heading"><div><h1>Learners</h1><p class="students-intro">Search the learners saved on this device. Changes upload when you are online.</p></div><RouterLink class="student-button" to="/students/new">Add learner</RouterLink></div>
      <label class="student-search">Search by name or number<input v-model="search" type="search" placeholder="Name or admission number"></label>
      <div v-if="shown.length" class="student-list"><RouterLink v-for="record in shown" :key="record.id" class="student-row" :to="`/students/${record.id}`"><span class="student-avatar">{{ record.data?.first_name?.slice(0, 1) }}{{ record.data?.last_name?.slice(0, 1) }}</span><span class="student-name"><strong>{{ record.data?.first_name }} {{ record.data?.middle_name }} {{ record.data?.last_name }}</strong><small>{{ record.data?.admission_no || 'Number pending' }} · {{ record.data?.student_type === 'boarding' ? 'Boarding' : 'Day' }}</small></span><span class="student-sync">{{ record._dirty ? 'Waiting to sync' : 'Saved' }}</span></RouterLink></div>
      <section v-else class="student-empty"><h2>No learners on this device</h2><p>Connect and sync, or add a learner now. Their official number will be assigned when the record reaches the school server.</p><RouterLink class="student-button" to="/students/new">Add first learner</RouterLink></section>
      <details v-if="auth.can('students.import')" class="student-import"><summary>Import learners from a spreadsheet</summary><p>Start with the template. Upload a CSV or Excel file to check every row before it is queued.</p><button type="button" class="student-template" @click="downloadTemplate">Download student template</button><label>Choose a spreadsheet<input type="file" accept=".csv,.txt,.xlsx,.xls" @change="importFile = ($event.target as HTMLInputElement).files?.[0] || null"></label><button type="button" class="student-button" :disabled="!importFile || importing" @click="previewImport">{{ importing ? 'Checking…' : 'Preview rows' }}</button><p v-if="importStatus" role="status">{{ importStatus }}</p><div v-if="importPreview.length" class="import-preview"><p>{{ importPreview.filter(row => !Object.keys(row.errors).length).length }} valid · {{ importPreview.filter(row => Object.keys(row.errors).length).length }} with errors</p><article v-for="row in importPreview" :key="row.row"><strong>Row {{ row.row }} · {{ row.data.first_name || 'Learner name missing' }} {{ row.data.last_name }}</strong><small v-for="message in Object.values(row.errors).flat()" :key="message" class="student-error">{{ message }}</small><small v-for="message in row.warnings" :key="message">{{ message }}</small></article><button type="button" class="student-button" :disabled="importing || importPreview.some(row => Object.keys(row.errors).length > 0)" @click="commitImport">Queue import</button></div></details>
    </template>
  </PortalWorkspace>
</template>

<style scoped>
.student-import{display:grid;gap:12px;margin-top:28px;padding:18px;border:1px solid var(--border-subtle);border-radius:var(--radius-3);background:var(--surface-1)}.student-import summary{font-weight:700;cursor:pointer;min-height:44px;display:flex;align-items:center}.student-import label{display:grid;gap:8px}.student-template{min-height:44px;justify-self:start;padding:8px 14px;border:1px solid var(--border-subtle);border-radius:var(--radius-pill);background:var(--surface-2);color:var(--text-primary);font:inherit}.import-preview{display:grid;gap:10px}.import-preview article{display:grid;gap:5px;padding:12px;border-radius:var(--radius-2);background:var(--surface-2)}
</style>
