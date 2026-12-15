<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { apiFetch } from '../../core/api'
import PortalWorkspace from '../PortalWorkspace.vue'

type Intake = { id: string; name: string; year: number; level: string; seats: number | null; published: boolean; applications_count: number }
type Application = { id: string; application_no: string; first_name: string; last_name: string; guardian_name: string; guardian_phone: string; parish: string | null; status: string; possible_duplicate?: boolean; intake?: Intake }
const intakes = ref<Intake[]>([])
const applications = ref<Application[]>([])
const analytics = ref<Record<string, Array<{ total: number }>> | null>(null)
const filter = ref('')
const busy = ref(false)
const message = ref('')
const requirementText = ref('Birth certificate or baptism card')
const draft = ref({ name: '', year: new Date().getFullYear(), level: 'S1', seats: 30, opens_on: '', closes_on: '', application_fee_ugx: '', published: false })
async function load() {
  busy.value = true
  try {
    const [intakeResponse, applicationResponse, analyticsResponse] = await Promise.all([apiFetch('/api/v1/admissions/intakes'), apiFetch(`/api/v1/admissions/applications${filter.value ? `?status=${encodeURIComponent(filter.value)}` : ''}`), apiFetch('/api/v1/admissions/analytics')])
    if (!intakeResponse.ok || !applicationResponse.ok || !analyticsResponse.ok) throw new Error()
    intakes.value = ((await intakeResponse.json()) as { data: Intake[] }).data
    applications.value = ((await applicationResponse.json()) as { data: { data: Application[] } }).data.data
    analytics.value = ((await analyticsResponse.json()) as { data: Record<string, Array<{ total: number }>> }).data
  } catch { message.value = 'We could not load admissions. Check your connection and permission, then try again.' }
  finally { busy.value = false }
}
async function createIntake() {
  message.value = ''
  const response = await apiFetch('/api/v1/admissions/intakes', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ ...draft.value, application_fee_ugx: draft.value.application_fee_ugx || null, requirements: requirementText.value.split('\n').map(value => value.trim()).filter(Boolean) }) })
  if (!response.ok) { message.value = 'Check the intake dates and details, then save again.'; return }
  draft.value = { ...draft.value, name: '', published: false }
  message.value = 'Admission call saved.'
  await load()
}
async function move(application: Application, status: string) {
  const response = await apiFetch(`/api/v1/admissions/applications/${application.id}`, { method: 'PATCH', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ status }) })
  if (!response.ok) { message.value = 'This step needs another review or your account does not have approval access.'; return }
  message.value = `${application.application_no} moved to ${status.replaceAll('_', ' ')}.`
  await load()
}
async function convert(application: Application) {
  const response = await apiFetch(`/api/v1/admissions/applications/${application.id}/convert`, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ student_type: 'day' }) })
  if (!response.ok) { message.value = 'The learner could not be created. Confirm the application was approved.'; return }
  const body = (await response.json()) as { data: { admission_no: string } }
  message.value = `Learner created with number ${body.data.admission_no}.`
  await load()
}
async function printLetter(application: Application) {
  const response = await apiFetch(`/api/v1/admissions/applications/${application.id}/letter`)
  if (!response.ok) { message.value = 'We could not prepare this letter.'; return }
  const body = (await response.json()) as { data: { html: string } }
  const letter = window.open('', '_blank')
  if (!letter) { message.value = 'Allow pop-ups to print the letter.'; return }
  letter.document.write(body.data.html)
  letter.document.close()
}
async function download(url: string, filename: string) {
  const response = await apiFetch(url)
  if (!response.ok) { message.value = 'We could not prepare that download.'; return }
  const objectUrl = URL.createObjectURL(await response.blob())
  const link = document.createElement('a'); link.href = objectUrl; link.download = filename; link.click(); URL.revokeObjectURL(objectUrl)
}
onMounted(() => void load())
</script>

<template>
  <PortalWorkspace>
    <section class="admissions-workspace">
      <header><div><p class="eyebrow">Learner admissions</p><h2>Admission calls and applications</h2><p>Publish an intake, review applicants and record walk-in applications.</p></div><a class="secondary-link" href="/apply" target="_blank" rel="noopener">Open public application</a></header>
      <p v-if="message" role="status">{{ message }}</p>
      <section class="public-card"><h2>New admission call</h2><form class="admission-intake-form" @submit.prevent="createIntake"><label>Call name<input v-model="draft.name" required placeholder="2027 S.1 entry"></label><label>Year<input v-model.number="draft.year" type="number" min="2020" max="2100" required></label><label>Class<select v-model="draft.level"><option v-for="level in ['S1','S2','S3','S4']" :key="level">{{ level }}</option></select></label><label>Places<input v-model.number="draft.seats" type="number" min="1"></label><label>Opens<input v-model="draft.opens_on" type="date"></label><label>Closes<input v-model="draft.closes_on" type="date"></label><label>Application fee (UGX)<input v-model="draft.application_fee_ugx" type="number" min="0"></label><label>Requirements (one per line)<textarea v-model="requirementText" rows="3"></textarea></label><label class="admission-publish"><input v-model="draft.published" type="checkbox"> Publish on the school website</label><button class="primary-link" :disabled="busy">Save admission call</button></form></section>
      <section class="public-card"><div class="admission-heading"><h2>Current calls</h2><button class="secondary-link" @click="load">Refresh</button></div><ul><li v-for="intake in intakes" :key="intake.id">{{ intake.name }} · {{ intake.level }} · {{ intake.year }} · {{ intake.applications_count }} applications · {{ intake.published ? 'Published' : 'Draft' }} <button class="secondary-link" @click="download(`/api/v1/admissions/merit-list.csv?intake_id=${intake.id}`, 'admissions-merit-list.csv')">Download merit list</button></li></ul><p v-if="!intakes.length">No admission calls yet.</p></section>
      <section class="public-card"><div class="admission-heading"><h2>Applications</h2><label>Filter by step<select v-model="filter" @change="load"><option value="">All applications</option><option v-for="step in ['received','screened','test_scheduled','interview_scheduled','scored','shortlisted','waiting_list','admitted','rejected']" :key="step" :value="step">{{ step.replaceAll('_',' ') }}</option></select></label></div><div class="admission-cards"><article v-for="application in applications" :key="application.id"><h3>{{ application.first_name }} {{ application.last_name }}</h3><p>{{ application.application_no }} · {{ application.status.replaceAll('_',' ') }}</p><p v-if="application.possible_duplicate" role="status">Check for a possible duplicate before deciding.</p><p>Guardian: {{ application.guardian_name }} · {{ application.guardian_phone }}</p><p>{{ application.intake?.name }} · {{ application.parish || 'Parish not given' }}</p><div class="admission-actions"><button v-if="application.status === 'received'" class="secondary-link" @click="move(application, 'screened')">Mark screened</button><button v-if="['screened','scored'].includes(application.status)" class="secondary-link" @click="move(application, 'shortlisted')">Shortlist</button><button v-if="['screened','scored','shortlisted'].includes(application.status)" class="secondary-link" @click="move(application, 'waiting_list')">Waiting list</button><button v-if="['screened','scored','shortlisted','waiting_list'].includes(application.status)" class="secondary-link" @click="move(application, 'admitted')">Approve admission</button><button v-if="['screened','scored','shortlisted','waiting_list'].includes(application.status)" class="secondary-link" @click="move(application, 'rejected')">Reject</button><button v-if="['admitted','waiting_list','rejected'].includes(application.status)" class="secondary-link" @click="printLetter(application)">Print outcome letter</button><button v-if="application.status === 'admitted'" class="primary-link" @click="convert(application)">Create learner</button></div></article></div><p v-if="!applications.length">No applications match this filter.</p></section>
      <section class="public-card"><h2>Applicant summary</h2><div class="admission-heading"><button v-for="group in ['parish','sex','previous_school','source','status']" :key="group" class="secondary-link" @click="download(`/api/v1/admissions/analytics.csv?group=${group}`, `admissions-by-${group}.csv`)">Download {{ group.replaceAll('_',' ') }} report</button></div><p v-if="analytics">Status groups: {{ analytics.status?.map(row => row.total).join(' · ') || 'No applications yet' }}</p></section>
    </section>
  </PortalWorkspace>
</template>

<style scoped>
.admissions-workspace{display:grid;gap:1rem;max-width:1100px;margin:auto;padding:clamp(1rem,3vw,2rem)}header,.admission-heading{display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap}h2{font-size:clamp(1.25rem,3vw,1.8rem)}.admission-intake-form{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1rem}.admission-intake-form label,.admission-heading label{display:grid;gap:.35rem}.admission-intake-form input,.admission-intake-form select,.admission-intake-form textarea,.admission-heading select{min-height:44px;padding:.65rem;border:1px solid var(--line);border-radius:.75rem;background:var(--surface);color:var(--ink)}.admission-publish{display:flex!important;align-items:center}.admission-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:.75rem}.admission-cards article{padding:1rem;border:1px solid var(--line);border-radius:1rem;background:var(--surface)}.admission-actions{display:flex;flex-wrap:wrap;gap:.5rem}@media(max-width:600px){header{align-items:flex-start;flex-direction:column}:global(.workspace:has(.admissions-workspace) .workspace-mobile-nav){display:none}}
</style>
