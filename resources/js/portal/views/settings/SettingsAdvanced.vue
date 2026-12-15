<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { apiFetch } from '../../core/api'
import { useAuthStore } from '../../core/auth'
import { useConnectivityStore } from '../../core/connectivity'
import { useSettingsStore } from '../../core/settings'
import { portalDb } from '../../core/db'

type Row = Record<string, any>
const route = useRoute()
const auth = useAuthStore()
const connectivity = useConnectivityStore()
const settings = useSettingsStore()
const page = computed(() => route.path === '/setup' ? 'setup' : String(route.params.page || route.path.split('/').pop() || 'houses'))
const titles: Record<string, string> = { houses: 'Houses, clubs and colours', grading: 'Grading and reports', features: 'Feature switches', sms: 'SMS settings', roles: 'Roles and permissions', users: 'Users and devices', setup: 'First-run setup' }
const title = computed(() => titles[page.value] || 'School setup')
const rows = ref<Row[]>([])
const schemes = ref<Row[]>([])
const formats = ref<Row[]>([])
const levels = ref<Row[]>([])
const years = ref<Row[]>([])
const roles = ref<Row[]>([])
const registry = ref<Record<string, string[]>>({})
const users = ref<Row[]>([])
const devices = ref<Row[]>([])
const group = ref<Row>({})
const error = ref('')
const notice = ref('')
const loading = ref(false)
const canManage = computed(() => connectivity.state === 'online' && (auth.can('settings.manage') || auth.can('academics.manage')))
const selectedRole = ref<Row | null>(null)
const search = ref('')
const userDraft = ref<Row>({ name: '', username: '', phone: '', email: '', roles: [] })
const importFile = ref<File | null>(null)
const importPreview = ref<Row[]>([])
const wizardStep = ref(0)
const wizardComplete = ref(false)
const wizardSkipped = ref<string[]>([])
const testPhone = ref('')
const testMessage = ref('Koreng SS SMS test. No school information is included.')
const savedCredentials = ref<Row[]>([])
const stepNames = ['School profile', 'Brand', 'Calendar', 'Levels and subjects', 'Grading and reports', 'Houses', 'Fees', 'SMS', 'First users', 'Review']
const wizardLinks = ['/settings/school', '/settings/brand', '/settings/calendar', '/settings/structure', '/settings/grading', '/settings/houses', '/settings/fees-roadmap', '/settings/sms', '/settings/users', '/settings']
const wizardCopy = (step: number) => ['Check the school name, address and contact details.', 'Choose the crest, tagline and approved school colours.', 'Set the current academic year and term dates.', 'Confirm active levels, streams, subjects and class colours.', 'Choose grading and report layouts for each level.', 'Add houses and their colours.', 'Fees are set up in Phase 2. Review the fees roadmap for the planned setup.', 'Set an SMS sender and quiet hours. Live sending stays off until separately approved.', 'Create staff accounts and assign roles.', 'Review the settings, then finish the first-run guide.'][step]
const featureRows = [
  ['boarding.enabled', 'Boarding', 'Show boarding tools and fee items. Turning this off keeps all records.'], ['sms.enabled', 'SMS', 'Enable the SMS workspace. No message is sent unless live SMS is separately turned on.'], ['alevel.enabled', 'A-Level', 'Enable S5 and S6 workflows. Turning this off keeps existing records.'], ['library.enabled', 'Library', 'Enable library tools. Existing records stay saved.'], ['health.enabled', 'Health', 'Enable health tools. Existing records stay saved.'], ['inventory.enabled', 'Inventory', 'Enable inventory tools. Existing records stay saved.'], ['transport.enabled', 'Transport', 'Enable transport tools. Existing records stay saved.'], ['alumni.enabled', 'Alumni', 'Enable alumni tools. Existing records stay saved.'], ['donations.enabled', 'Donations', 'Enable donation tools. Existing records stay saved.'],
]
const filteredUsers = computed(() => users.value.filter(user => `${user.name} ${user.username} ${user.phone || ''}`.toLowerCase().includes(search.value.toLowerCase())))
const canEditRole = computed(() => selectedRole.value?.editable !== false)

async function json(url: string, init?: RequestInit): Promise<any> {
  const cacheKey = `advanced-settings:${url}`
  let response: Response
  try { response = await apiFetch(url, init) }
  catch (problem) {
    if (!init?.method || init.method === 'GET') {
      const cached = await portalDb.cache.get(cacheKey)
      if (cached) return cached.value
    }
    throw problem
  }
  const body = await response.json().catch(() => ({}))
  if (!response.ok) throw new Error(Object.values(body.errors || {}).flat()[0] as string || body.message || 'We could not save these changes.')
  if (!init?.method || init.method === 'GET') await portalDb.cache.put({ id: cacheKey, value: body.data })
  return body.data
}
function tell(problem: unknown) { error.value = problem instanceof Error ? problem.message : 'We could not load these settings.' }
async function loadCollection(name: string) { rows.value = await json(`/api/v1/settings/advanced/${name}`) }
async function loadGroup(name: string) { group.value = await json(`/api/v1/settings/${name}`) }
async function saveGroup(name: string, values: Row = group.value) {
  const data = await json(`/api/v1/settings/${name}`, { method: 'PUT', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ data: values }) })
  group.value = data
  await settings.setGroup(name, data)
  notice.value = 'Settings saved.'
}
async function saveSms() {
  const data: Row = { enabled: group.value.enabled, live_enabled: group.value.live_enabled, provider: group.value.provider, sender_id: group.value.sender_id, environment: group.value.environment, price_per_sms_ugx: group.value.price_per_sms_ugx, quiet_hours: group.value.quiet_hours }
  for (const [input, key] of [['username_input', 'username'], ['api_key_input', 'api_key'], ['delivery_report_secret_input', 'delivery_report_secret']]) if (group.value[input]) data[key] = group.value[input]
  try { await saveGroup('sms', data); group.value.username_input = ''; group.value.api_key_input = ''; group.value.delivery_report_secret_input = '' }
  catch (problem) { tell(problem) }
}
function testSms() {
  if (!group.value.enabled) notice.value = 'SMS is disabled. No test message was queued.'
  else if (!testPhone.value.trim()) notice.value = 'Enter the administrator phone number before queuing a test.'
  else if (!group.value.live_enabled) {
    void portalDb.meta.put({ id: 'sms:test-message:last', value: { to: testPhone.value, message: testMessage.value, status: 'not_sent_live_off', created_at: new Date().toISOString() } })
    notice.value = connectivity.state === 'online' ? 'Test message queued in simulation only: Not sent - live SMS is off.' : 'Test saved on this device. It will stay unsent while SMS is disabled or offline.'
  }
  else notice.value = 'A live test requires the SMS readiness check, successful test send and administrator password confirmation.'
}
async function saveRecord(row: Row, collection: string) {
  try {
    const create = !row.id
    await json(`/api/v1/settings/advanced/${collection}${create ? '' : `/${row.id}`}`, { method: create ? 'POST' : 'PUT', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(row) })
    await loadCollection(collection); notice.value = 'Saved.'
  } catch (problem) { tell(problem) }
}
async function addRecord(collection: string) {
  const defaults: Record<string, Row> = { houses: { name: 'New house', colour: '#23405F', second_colour: '', motto: '', master: '', crest: '' }, clubs: { name: 'New club', patron: '', meeting_day: '', colour: '#1E7A3C', description: '' }, colours: { kind: 'class', name: 'New colour', hex: '#23405F', active: true } }
  await saveRecord(defaults[collection], collection)
}
async function loadGrading() {
  const [schemeData, formatData] = await Promise.all(['schemes', 'formats'].map(name => json(`/api/v1/settings/advanced/${name}`)))
  schemes.value = schemeData; formats.value = formatData
  levels.value = await json('/api/v1/academics/levels')
  years.value = await json('/api/v1/academics/years')
  await loadGroup('reports')
}
function printPreview() { window.print() }
function assignment(type: 'level_schemes' | 'level_formats', level: Row, year: Row) { return (group.value[type] || {})[`${year.id}:${level.code}`] || (type === 'level_schemes' ? group.value.grading_scheme : group.value.report_format) }
async function setAssignment(type: 'level_schemes' | 'level_formats', level: Row, year: Row, value: string) {
  const map = { ...(group.value[type] || {}), [`${year.id}:${level.code}`]: value }
  await saveGroup('reports', { [type]: map })
}
async function copyScheme(scheme: Row) {
  try { const copy = await json(`/api/v1/settings/grading-schemes/${scheme.id}/copy`, { method: 'POST' }); await loadGrading(); notice.value = `${copy.code} is a separate copy. The original stays unchanged.` }
  catch (problem) { tell(problem) }
}
async function saveCopiedScheme(scheme: Row) {
  try {
    await json(`/api/v1/settings/grading-schemes/${scheme.id}`, { method: 'PUT', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ name: scheme.name, description: scheme.description, configuration: scheme.configuration, aggregation_rules: scheme.aggregation_rules, bands: scheme.bands.map((band: Row, sort_order: number) => ({ id: band.id, code: band.code, label: band.label, minimum: band.minimum, maximum: band.maximum, points: band.points, descriptor: band.descriptor, sort_order })) }) })
    await loadGrading(); notice.value = 'Your copied grading system was saved. The original remains unchanged.'
  } catch (problem) { tell(problem) }
}
function setSchemeConfiguration(scheme: Row, value: string) {
  try { scheme.configuration = JSON.parse(value); error.value = '' }
  catch { error.value = 'Enter valid JSON for the copied grading settings.' }
}
async function loadRoles() {
  const data = await json('/api/v1/roles'); roles.value = data.roles; registry.value = data.registry
  selectedRole.value = roles.value[0] || null
}
async function saveRole() {
  if (!selectedRole.value || !canEditRole.value) return
  try {
    const role = selectedRole.value
    const data = await json(`/api/v1/roles/${role.id}`, { method: 'PUT', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ name: role.name, permissions: role.permissions }) })
    await loadRoles(); selectedRole.value = roles.value.find(item => item.id === data.id) || null
    notice.value = 'Role permissions saved. They apply on the next sign-in or request.'
  } catch (problem) { tell(problem) }
}
async function createRole() {
  const name = window.prompt('Name this role')
  if (!name) return
  try { await json('/api/v1/roles', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ name, permissions: [] }) }); await loadRoles(); selectedRole.value = roles.value.find(role => role.name === name) || null }
  catch (problem) { tell(problem) }
}
function preset(name: string) {
  if (!selectedRole.value || !canEditRole.value) return
  const map: Record<string, string[]> = { Teacher: ['academics.view', 'students.view', 'marks.view', 'marks.enter', 'reports.view', 'cms.view'], Bursar: ['students.view', 'fees.view', 'fees.record', 'fees.manage', 'reports.view'], Librarian: ['students.view', 'library.manage'], 'System Administrator': Object.values(registry.value).flat() }
  selectedRole.value.permissions = [...(map[name] || [])]
}
async function loadUsers() { const data = await json('/api/v1/users'); users.value = data }
async function loadDevices() { const data = await json('/api/v1/devices'); devices.value = data }
async function createUser() {
  try { const result = await json('/api/v1/users', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(userDraft.value) }); userDraft.value = { name: '', username: '', phone: '', email: '', roles: [] }; savedCredentials.value = [{ id: result.user.id, name: result.user.name, username: result.user.username, temporary_password: result.temporary_password }]; notice.value = `Account created for ${result.user.name}. Print the temporary credential slip and give it to them privately.`; await loadUsers() }
  catch (problem) { tell(problem) }
}
async function patchUser(user: Row, patch: Row) { try { await json(`/api/v1/users/${user.id}`, { method: 'PUT', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(patch) }); await loadUsers(); notice.value = 'User account updated.' } catch (problem) { tell(problem) } }
async function resetPassword(user: Row) { try { const result = await json(`/api/v1/users/${user.id}/reset-password`, { method: 'POST' }); notice.value = `Temporary password for ${user.name}: ${result.temporary_password}` } catch (problem) { tell(problem) } }
async function revoke(device: Row) { try { await json(`/api/v1/devices/${device.id}/revoke`, { method: 'POST' }); await loadDevices(); notice.value = 'Device signed out.' } catch (problem) { tell(problem) } }
async function previewImport() {
  if (!importFile.value) return
  const form = new FormData(); form.append('file', importFile.value)
  try { const data = await json('/api/v1/users/import/preview', { method: 'POST', body: form }); importPreview.value = data; notice.value = 'This is a dry run. No accounts have been created.' } catch (problem) { tell(problem) }
}
async function importUsers() {
  if (!importFile.value || !window.confirm('Create accounts for the rows in this spreadsheet?')) return
  const form = new FormData(); form.append('file', importFile.value)
  try {
    const result = await json('/api/v1/users/import', { method: 'POST', body: form })
    savedCredentials.value = result.map((item: Row) => ({ ...item }))
    await loadUsers(); notice.value = `${result.length} account(s) created. Print their temporary credential slips and hand them out privately.`
  } catch (problem) { tell(problem) }
}
async function printCredentials() {
  try {
    const response = await apiFetch('/api/v1/users/credential-slips', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ credentials: savedCredentials.value.map(({ id, temporary_password }) => ({ id, temporary_password })) }) })
    if (!response.ok) throw new Error('We could not prepare the credential slips.')
    const url = URL.createObjectURL(await response.blob()); window.open(url, '_blank', 'noopener'); window.setTimeout(() => URL.revokeObjectURL(url), 60_000)
  } catch (problem) { tell(problem) }
}
async function downloadTemplate() {
  try {
    const response = await apiFetch('/api/v1/users/template')
    if (!response.ok) throw new Error('We could not download the spreadsheet template.')
    const url = URL.createObjectURL(await response.blob()); const link = document.createElement('a'); link.href = url; link.download = 'users-template.csv'; link.click(); URL.revokeObjectURL(url)
  } catch (problem) { tell(problem) }
}
async function loadWizard() {
  const data = await json('/api/v1/settings/setup')
  wizardStep.value = Number(data.current_step || 0); wizardComplete.value = data.completed === true; wizardSkipped.value = data.skipped_steps || []
}
async function wizardContinue(skip = false) {
  const skipped = [...wizardSkipped.value]
  if (skip && !skipped.includes(stepNames[wizardStep.value])) skipped.push(stepNames[wizardStep.value])
  const next = Math.min(wizardStep.value + 1, stepNames.length - 1)
  try { await saveGroup('setup', { current_step: next, skipped_steps: skipped }); wizardStep.value = next; wizardSkipped.value = skipped }
  catch (problem) { tell(problem) }
}
async function finishWizard() { try { await saveGroup('setup', { completed: true, current_step: stepNames.length - 1, skipped_steps: wizardSkipped.value }); wizardComplete.value = true } catch (problem) { tell(problem) } }
watch(page, async value => {
  loading.value = true; error.value = ''; notice.value = ''
  try {
    if (['houses', 'clubs', 'colours'].includes(value)) await loadCollection(value)
    else if (value === 'grading') await loadGrading()
    else if (value === 'features' || value === 'sms') { await loadGroup(value); if (value === 'features') featureRows.forEach(([key]) => { if (!(key in group.value)) group.value[key] = false }) }
    else if (value === 'roles') await loadRoles()
    else if (value === 'users') { await Promise.all([loadUsers(), loadDevices()]); await loadRoles() }
    else if (value === 'setup') await loadWizard()
  } catch (problem) { tell(problem) } finally { loading.value = false }
}, { immediate: true })
onMounted(() => { void settings.load() })
</script>

<template>
  <main class="advanced-settings">
    <header><a href="/portal/">Koreng SS</a><nav aria-label="Settings pages"><RouterLink to="/settings/houses">Houses and clubs</RouterLink><RouterLink to="/settings/grading">Grading and reports</RouterLink><RouterLink to="/settings/features">Features</RouterLink><RouterLink to="/settings/sms">SMS</RouterLink><RouterLink to="/settings/roles">Roles</RouterLink><RouterLink to="/settings/users">Users</RouterLink><RouterLink to="/setup">First-run setup</RouterLink></nav></header>
    <article class="content"><p class="eyebrow">School settings</p><h1>{{ title }}</h1><p v-if="connectivity.state !== 'online'" class="message">You are offline. Saved information is available to view. Settings are saved when you are online.</p><p v-if="error" class="error" role="alert">{{ error }}</p><p v-if="notice" class="success" role="status">{{ notice }}</p><p v-if="loading" role="status">Loading saved information…</p>

      <template v-if="['houses','clubs','colours'].includes(page)"><div class="actions"><button @click="addRecord(page)" :disabled="!canManage">Add {{ page === 'houses' ? 'house' : page === 'clubs' ? 'club' : 'colour' }}</button><span v-if="page === 'colours'">Colour use counts will appear when student assignments are available.</span></div><div class="records"><article v-for="row in rows" :key="row.id" class="card record"><template v-if="page === 'houses'"><label>Name<input v-model="row.name"></label><label>House master<input v-model="row.master"></label><label>Motto<input v-model="row.motto"></label><label>First colour<input v-model="row.colour" type="color"></label><label>Second colour<input v-model="row.second_colour" type="color"></label><label>Crest URL<input v-model="row.crest"></label></template><template v-else-if="page === 'clubs'"><label>Club name<input v-model="row.name"></label><label>Patron<input v-model="row.patron"></label><label>Meeting day<select v-model="row.meeting_day"><option value="">Choose a day</option><option v-for="day in ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday']" :key="day">{{ day }}</option></select></label><label>Colour<input v-model="row.colour" type="color"></label><label>Description<textarea v-model="row.description"></textarea></label></template><template v-else><label>Kind<select v-model="row.kind"><option v-for="kind in ['class','house','club','sport','other']" :key="kind">{{ kind }}</option></select></label><label>Name<input v-model="row.name"></label><label>Swatch<input v-model="row.hex" type="color"></label><span class="swatch" :style="{background:row.hex}">{{ row.hex }}</span><label><input v-model="row.active" type="checkbox"> Active</label><span>Assigned learners: {{ row.usage_count || 0 }}</span></template><button @click="saveRecord(row, page)" :disabled="!canManage">Save</button></article><p v-if="!rows.length" class="empty">Nothing here yet. Add a record to get started.</p></div></template>

      <template v-else-if="page === 'features'"><p>Turn a workspace on or off. Turning it off hides its menus and tiles; it never deletes school records.</p><section class="records"><label v-for="[key,name,help] in featureRows" :key="key" class="card switch"><span><strong>{{ name }}</strong><small>{{ help }}</small></span><input v-model="group[key]" type="checkbox" :aria-label="`${name} enabled`"></label></section><button @click="saveGroup('features')" :disabled="!canManage">Save feature switches</button></template>

      <template v-else-if="page === 'sms'"><p>SMS provider settings are encrypted. Saved credentials are write-only and are never shown again.</p><section class="card form"><label><input v-model="group.enabled" type="checkbox"> Enable SMS workspace</label><label><input v-model="group.live_enabled" type="checkbox"> Allow live sending (requires a separate readiness check)</label><label>Provider<select v-model="group.provider"><option value="africas_talking">Africa’s Talking</option></select></label><label>Sender ID (up to 11 characters)<input v-model="group.sender_id" maxlength="11"><small>KORENGSS is the recommended name. Operator registration can take several weeks.</small></label><label>Account environment<select v-model="group.environment"><option value="sandbox">Sandbox</option><option value="production">Production</option></select></label><label>Username<input v-model="group.username_input" autocomplete="off" placeholder="Leave blank to keep saved username"></label><label>API key<input v-model="group.api_key_input" type="password" autocomplete="new-password" placeholder="Leave blank to keep saved key"></label><label>Delivery report secret<input v-model="group.delivery_report_secret_input" type="password" autocomplete="new-password" placeholder="Leave blank to keep saved secret"></label><label>Quiet hours <span><input v-model="group.quiet_hours.start" type="time"> to <input v-model="group.quiet_hours.end" type="time"></span></label><label>Estimated price per SMS (UGX)<input v-model.number="group.price_per_sms_ugx" type="number" min="0"></label><p>Cost and balance display will be available when the provider account is connected.</p><button @click="saveSms" :disabled="!canManage">Save SMS settings</button><label>Administrator phone<input v-model="testPhone" type="tel" placeholder="+256…"></label><label>Test message<input v-model="testMessage" maxlength="160"></label><button class="secondary" @click="testSms">Queue test message</button><p role="status">{{ group.enabled ? (group.live_enabled ? 'A test message can be queued for a live readiness check.' : 'Test messages stay in the outbox: Not sent - live SMS is off.') : 'SMS is disabled. No test message was queued.' }}</p></section></template>

      <template v-else-if="page === 'grading'"><p>Choose a scheme and report format for each level and year. Scheme definitions are versioned copies; seeded schemes remain unchanged.</p><h2>Apply by level and year</h2><div v-for="year in years" :key="year.id" class="card"><h3>{{ year.name }}{{ year.active ? ' · Current year' : '' }}</h3><div v-for="level in levels" :key="level.id" class="assignment"><strong>{{ level.name }}</strong><label>Grading system<select :value="assignment('level_schemes',level,year)" @change="setAssignment('level_schemes',level,year,($event.target as HTMLSelectElement).value)"><option v-for="scheme in schemes" :key="scheme.code" :value="scheme.code">{{ scheme.code }} · {{ scheme.name }}</option></select></label><label>Report format<select :value="assignment('level_formats',level,year)" @change="setAssignment('level_formats',level,year,($event.target as HTMLSelectElement).value)"><option v-for="format in formats" :key="format.code" :value="format.code">{{ format.code }} · {{ format.name }}</option></select></label></div></div><h2>Grading systems</h2><article v-for="scheme in schemes" :key="scheme.id" class="card"><div class="actions"><h3>{{ scheme.code }} · {{ scheme.name }}</h3><label v-if="scheme.code.includes('-COPY-')">Copy name<input v-model="scheme.name"></label><button v-if="!scheme.code.includes('-COPY-')" class="secondary" @click="copyScheme(scheme)" :disabled="!canManage">Edit as a copy</button><button v-else @click="saveCopiedScheme(scheme)" :disabled="!canManage">Save copied scheme</button></div><p>{{ scheme.description }}<span v-if="scheme.code.startsWith('G3')"> A-Level workflows remain hidden until A-Level is enabled.</span></p><label v-if="scheme.code.includes('-COPY-')">Grading settings (JSON)<textarea rows="5" :value="JSON.stringify(scheme.configuration || {}, null, 2)" @change="setSchemeConfiguration(scheme,($event.target as HTMLTextAreaElement).value)"></textarea></label><table><thead><tr><th>Band</th><th>Range</th><th>Points</th><th>Descriptor</th></tr></thead><tbody><tr v-for="band in scheme.bands" :key="band.id"><td>{{ band.code }}</td><td v-if="!scheme.code.includes('-COPY-')">{{ band.minimum }}–{{ band.maximum }}</td><td v-else><input v-model.number="band.minimum" type="number" min="0" max="100">–<input v-model.number="band.maximum" type="number" min="0" max="100"></td><td>{{ band.points ?? '—' }}</td><td v-if="!scheme.code.includes('-COPY-')">{{ band.descriptor }}</td><td v-else><input v-model="band.descriptor"></td></tr></tbody></table><details><summary>Aggregation rules</summary><pre>{{ JSON.stringify(scheme.aggregation_rules, null, 2) }}</pre></details></article><h2>Printable report previews</h2><div class="records"><article v-for="format in formats" :key="format.id" class="card print-preview"><p class="eyebrow">Koreng Secondary School · Unity Fosters Change</p><h3>{{ format.code }} · {{ format.name }}</h3><p>{{ format.description }}</p><p>Sample learner: Amina Akello · S2 North · Term 1</p><table><thead><tr><th>Subject</th><th>Score</th><th>Grade</th><th>Comment</th></tr></thead><tbody><tr><td>English</td><td>78</td><td>{{ format.code === 'R2' ? 'D2' : 'B' }}</td><td>Very good progress</td></tr><tr><td>Mathematics</td><td>84</td><td>{{ format.code === 'R2' ? 'D1' : 'A' }}</td><td>Keep it up</td></tr></tbody></table><button class="secondary" @click="printPreview">Print preview</button></article></div></template>

      <template v-else-if="page === 'roles'"><div class="actions"><label>Role<select v-model="selectedRole"><option v-for="role in roles" :key="role.id" :value="role">{{ role.name }}</option></select></label><button @click="createRole" :disabled="!canManage">Add custom role</button></div><div v-if="selectedRole" class="card"><label>Role name<input v-model="selectedRole.name" :disabled="!canEditRole"></label><div class="actions"><span>Start with a preset:</span><button v-for="presetName in ['Teacher','Bursar','Librarian','System Administrator']" :key="presetName" class="secondary" @click="preset(presetName)" :disabled="!canEditRole">{{ presetName }}</button></div><p>Summary: {{ selectedRole.permissions.length ? selectedRole.permissions.join(', ') : 'This role has no permissions yet.' }}</p><div v-for="[module,permissions] in Object.entries(registry)" :key="module" class="permission-group"><h3>{{ module }}</h3><label v-for="permission in permissions" :key="permission"><input v-model="selectedRole.permissions" type="checkbox" :value="permission" :disabled="!canEditRole">{{ permission }}</label></div><button @click="saveRole" :disabled="!canManage || !canEditRole">Save role</button></div></template>

      <template v-else-if="page === 'users'"><label>Search accounts<input v-model="search" type="search" placeholder="Name, username or phone"></label><form class="card form" @submit.prevent="createUser"><h2>Create account</h2><label>Name<input v-model="userDraft.name" required></label><label>Username<input v-model="userDraft.username" required></label><label>Phone<input v-model="userDraft.phone"></label><label>Email<input v-model="userDraft.email" type="email"></label><label>Roles<select v-model="userDraft.roles" multiple><option v-for="role in roles" :key="role.id" :value="role.name">{{ role.name }}</option></select></label><button :disabled="!canManage">Create account</button></form><p><button class="secondary" @click="downloadTemplate">Download spreadsheet template</button></p><button v-if="savedCredentials.length" class="secondary" @click="printCredentials">Print temporary credential slips</button><section class="card"><h2>Spreadsheet preview (dry run)</h2><input type="file" accept=".csv,.xlsx,.xls" @change="importFile=($event.target as HTMLInputElement).files?.[0] || null"><button @click="previewImport" :disabled="!canManage || !importFile">Preview import</button><ul><li v-for="item in importPreview" :key="item.row">Row {{ item.row }}: {{ item.errors.length ? JSON.stringify(item.errors) : item.data.name+' is ready' }}</li></ul><button class="secondary" v-if="importPreview.length" @click="importUsers" :disabled="!canManage || importPreview.some(item=>item.errors.length)">Create these accounts</button></section><h2>Accounts</h2><article v-for="user in filteredUsers" :key="user.id" class="card user-row"><strong>{{ user.name }}</strong><span>{{ user.username }} · {{ user.phone || 'No phone' }} · {{ user.status }}</span><label>Roles<select :value="user.roles?.map((role: Row)=>role.name) || []" multiple @change="patchUser(user,{roles:Array.from(($event.target as HTMLSelectElement).selectedOptions).map(option=>option.value)})"><option v-for="role in roles" :key="role.id" :value="role.name">{{ role.name }}</option></select></label><button class="secondary" @click="patchUser(user,{status:user.status==='active'?'inactive':'active'})">{{ user.status === 'active' ? 'Deactivate' : 'Activate' }}</button><button class="secondary" @click="resetPassword(user)">Reset password</button></article><h2>Devices</h2><p>Device details update when each phone next syncs. Old reports may be out of date.</p><p v-if="devices.some((device: Row) => !device.revoked_at && (device.storage_quota_bytes && device.storage_used_bytes / device.storage_quota_bytes >= 0.9 || device.queued_mutations + device.queued_uploads > 0))" role="status">Some devices need attention. Ask staff to connect to Wi-Fi, sync, and free phone storage if it is nearly full.</p><article v-for="device in devices" :key="device.id" class="card user-row"><strong>{{ device.name || 'Unnamed device' }}</strong><span>{{ device.user?.name }} · {{ device.last_seen_at || 'Not seen yet' }} · {{ device.revoked_at ? 'Revoked' : 'Active' }}</span><span>App {{ device.app_version || 'Not reported' }} · last sync {{ device.sync_last_at || 'Not reported' }}</span><span>Storage {{ device.storage_used_bytes == null ? 'Not reported' : `${Math.round(device.storage_used_bytes / 1048576)} MB` }} / {{ device.storage_quota_bytes ? `${Math.round(device.storage_quota_bytes / 1048576)} MB` : 'unknown' }}</span><span>Waiting: {{ device.queued_mutations || 0 }} changes, {{ device.queued_uploads || 0 }} uploads · report {{ device.last_reported_at || 'Not received' }}</span><p v-if="device.storage_quota_bytes && device.storage_used_bytes / device.storage_quota_bytes >= 0.9 || device.queued_mutations + device.queued_uploads > 0">Recovery: connect to Wi-Fi, sync pending work, then free phone storage if needed.</p><button class="secondary" @click="revoke(device)" :disabled="!!device.revoked_at">{{ device.revoked_at ? 'Revoked' : 'Sign out device' }}</button></article></template>

      <template v-else-if="page === 'setup'"><section v-if="wizardComplete" class="card"><h2>Setup is complete</h2><p>You can return to this guide any time.</p><RouterLink to="/settings">Open settings</RouterLink></section><section v-else class="card wizard"><p>Step {{ wizardStep + 1 }} of {{ stepNames.length }}</p><progress :value="wizardStep + 1" :max="stepNames.length"></progress><h2>{{ stepNames[wizardStep] }}</h2><p>{{ wizardCopy(wizardStep) }}</p><RouterLink :to="wizardLinks[wizardStep]">{{ wizardStep === 6 ? 'Read the Phase 2 fees roadmap' : `Open ${stepNames[wizardStep].toLowerCase()} settings` }}</RouterLink><p v-if="wizardStep === 6" class="message">Fees are set up in Phase 2. No fees are configured here, and nothing will be collected yet.</p><p v-if="wizardSkipped.length">Skipped: {{ wizardSkipped.join(', ') }}</p><div class="actions"><button class="secondary" v-if="wizardStep > 0" @click="wizardStep--">Back</button><button v-if="wizardStep < stepNames.length - 1" @click="wizardContinue(wizardStep === 6 || wizardStep === 7)">{{ wizardStep === 6 || wizardStep === 7 ? 'Skip this optional step' : 'Save progress and continue' }}</button><button v-if="wizardStep === stepNames.length - 1" @click="finishWizard">Finish setup</button></div></section></template>
    </article>
  </main>
</template>

<style>
.advanced-settings{min-height:100vh;background:#F4F7FA;color:#14202B}.advanced-settings header{display:flex;gap:24px;align-items:center;flex-wrap:wrap;padding:14px max(16px,calc((100vw - 1180px)/2));background:white;border-bottom:1px solid #DCE4EC}.advanced-settings header>a{font-weight:800;color:#23405F}.advanced-settings nav{display:flex;gap:8px;overflow:auto}.advanced-settings nav a{padding:8px;color:#23405F;white-space:nowrap}.advanced-settings .content{max-width:1180px;margin:auto;padding:28px 18px 90px}.advanced-settings h1,.advanced-settings h2{color:#15293F}.advanced-settings .eyebrow{color:#C8203F;font-weight:700}.advanced-settings .card{display:grid;gap:12px;padding:18px;margin:14px 0;background:#fff;border-radius:14px;box-shadow:0 3px 14px #23405f12}.advanced-settings .records{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:12px}.advanced-settings label{display:grid;gap:5px;font-weight:650}.advanced-settings label input:not([type=checkbox]),.advanced-settings label textarea,.advanced-settings label select,.advanced-settings input[type=search]{min-height:42px;padding:8px 10px;border:1px solid #9eacb9;border-radius:8px;font:inherit}.advanced-settings button{min-height:42px;padding:8px 14px;border:0;border-radius:9px;background:#C8203F;color:#fff;font-weight:700;cursor:pointer}.advanced-settings button.secondary{background:white;color:#23405F;border:1px solid #9eacb9}.advanced-settings button:disabled{opacity:.5}.advanced-settings .actions{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin:10px 0}.advanced-settings .switch{display:flex;align-items:center;justify-content:space-between}.advanced-settings .switch small{display:block;color:#5B6B7A;margin-top:5px}.advanced-settings .assignment{display:grid;grid-template-columns:140px 1fr 1fr;align-items:center;gap:12px;padding:10px;border-top:1px solid #DCE4EC}.advanced-settings table{border-collapse:collapse;width:100%}.advanced-settings th,.advanced-settings td{text-align:left;padding:8px;border-bottom:1px solid #DCE4EC}.advanced-settings .permission-group{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:8px;border-top:1px solid #DCE4EC;padding:12px 0}.advanced-settings .permission-group h3{grid-column:1/-1;text-transform:capitalize}.advanced-settings .permission-group label{display:flex;align-items:center;font-weight:400}.advanced-settings .success{padding:12px;background:#E3F4E9;color:#185B2E}.advanced-settings .error{padding:12px;background:#FCE8E9;color:#8D1D30}.advanced-settings .message{padding:12px;background:#FEF3D6;color:#684900}.advanced-settings .empty{padding:18px;background:#fff;border-radius:10px}.advanced-settings .user-row{display:flex;align-items:center;gap:12px;flex-wrap:wrap}.advanced-settings .swatch{padding:8px;border-radius:8px;color:#fff;text-shadow:0 1px 3px #000}.advanced-settings .print-preview{break-inside:avoid}@media(max-width:640px){.advanced-settings .assignment{grid-template-columns:1fr}.advanced-settings .user-row{align-items:flex-start;flex-direction:column}}@media print{.advanced-settings header,.advanced-settings button{display:none}.advanced-settings .content{max-width:none}.advanced-settings .print-preview{box-shadow:none;border:1px solid #999}}
</style>

<style>
:root[data-theme='dark'] .advanced-settings{background:var(--surface-0);color:var(--text-primary)}
:root[data-theme='dark'] .advanced-settings header,:root[data-theme='dark'] .advanced-settings .card,:root[data-theme='dark'] .advanced-settings .empty{background:var(--surface-1);color:var(--text-primary);border-color:var(--border-subtle)}
:root[data-theme='dark'] .advanced-settings header>a,:root[data-theme='dark'] .advanced-settings nav a,:root[data-theme='dark'] .advanced-settings h1,:root[data-theme='dark'] .advanced-settings h2{color:var(--text-primary)}
:root[data-theme='dark'] .advanced-settings label small,:root[data-theme='dark'] .advanced-settings .switch small{color:var(--text-secondary)}
:root[data-theme='dark'] .advanced-settings label input:not([type=checkbox]),:root[data-theme='dark'] .advanced-settings label textarea,:root[data-theme='dark'] .advanced-settings label select,:root[data-theme='dark'] .advanced-settings input[type=search],:root[data-theme='dark'] .advanced-settings button.secondary{background:var(--surface-2);color:var(--text-primary);border-color:var(--border-strong)}
:root[data-theme='high-contrast'] .advanced-settings .card,:root[data-theme='high-contrast'] .advanced-settings header{border:2px solid currentColor;box-shadow:none}
:root .advanced-settings{width:100%;box-sizing:border-box;overflow-x:clip}
:root .advanced-settings header{width:100%;min-width:0;box-sizing:border-box}
:root .advanced-settings nav{max-width:100%;min-width:0;overflow-x:auto;overscroll-behavior-x:contain;scrollbar-width:thin}
</style>
