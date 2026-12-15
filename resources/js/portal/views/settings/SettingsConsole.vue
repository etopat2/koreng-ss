<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { apiFetch } from '../../core/api'
import { portalDb } from '../../core/db'
import { useConnectivityStore } from '../../core/connectivity'
import { useSettingsStore } from '../../core/settings'
import { useAuthStore } from '../../core/auth'
import { contrastRatio } from '../../core/contrast'
import { HelpTip } from '../../ui'

const route = useRoute()
const connectivity = useConnectivityStore()
const settings = useSettingsStore()
const auth = useAuthStore()
const page = computed(() => String(route.params.page || ''))
const titles: Record<string, string> = { '': 'Settings', brand: 'Brand', school: 'School profile', website: 'Public website', privacy: 'Privacy', calendar: 'Academic calendar', structure: 'Academic structure', audit: 'Settings audit', assessment: 'Assessment setup', workflows: 'Workflow settings', localisation: 'School labels and formats' }
const title = computed(() => titles[page.value] || 'Settings')
const group = computed(() => ['brand', 'school', 'website', 'privacy', 'assessment', 'workflows', 'localisation'].includes(page.value) ? page.value : '')
const values = reactive<Record<string, unknown>>({})
const rows = ref<Record<string, unknown>[]>([])
const levelOptions = ref<Record<string, unknown>[]>([])
const yearOptions = ref<Record<string, unknown>[]>([])
const streamOptions = ref<Record<string, unknown>[]>([])
const subjectOptions = ref<Record<string, unknown>[]>([])
const collection = ref('')
const audit = ref<Record<string, unknown>[]>([])
const auditQuery = ref('')
const auditGroup = ref('')
const settingsFile = ref<File | null>(null)
const settingsDiff = ref<Record<string, unknown> | null>(null)
const filteredAudit = computed(() => audit.value.filter(row => JSON.stringify(row).toLowerCase().includes(auditQuery.value.toLowerCase()) && (!auditGroup.value || (row.properties as Record<string, unknown> | undefined)?.group === auditGroup.value)))
const error = ref('')
const notice = ref('')
const loading = ref(false)
const alevelEnabled = ref(false)
const strictClassColours = ref(false)
const brandZoom = ref(1)
const brandUploading = ref('')
const brandPreviews = reactive<Record<string, string>>({})
const brandAssetKeys = ['logo.crest', 'logo.horizontal', 'logo.mark', 'signature_image', 'stamp_image']
const canManage = computed(() => connectivity.state === 'online' && auth.can('settings.manage'))
const defaults: Record<string, Record<string, unknown>> = {
  brand: { 'logo.crest': '/brand/koreng-crest.svg', 'logo.horizontal': '/brand/koreng-logo-horizontal.svg', 'logo.mark': '/brand/koreng-mark.svg', tagline: 'Unity Fosters Change', strapline: '', 'colors.crimson': '#C8203F', 'colors.crimson-700': '#A91834', 'colors.ribbon': '#EB2351', 'colors.navy': '#23405F', 'colors.navy-900': '#15293F', 'colors.navy-100': '#E3EAF2', 'colors.green': '#1E7A3C', 'colors.green-bright': '#00A04A', 'colors.green-tint': '#E3F4E9', 'colors.sky': '#3F99CB', 'colors.sky-text': '#1F6F9F', 'colors.sky-tint': '#E6F2F9', 'colors.gold': '#F4B01E', 'colors.gold-tint': '#FEF3D6', 'colors.coral': '#EB4342', 'colors.ink': '#14202B', 'colors.slate': '#5B6B7A', 'colors.line': '#DCE4EC', 'colors.mist': '#F4F7FA', font: 'source-sans-3', letterhead_lines: [], signature_image: '', stamp_image: '' },
  school: { name: 'Koreng Secondary School', short_name: 'Koreng SS', motto: 'Unity Fosters Change', established_year: 2017, village: 'Koreng Village', parish: 'Koreng Parish', sub_county: 'Kangole Sub-county', district: 'Bukedea District', country: 'Uganda', address: '', phone: '', alternate_phone: '', email: '', secretary_email: '', map_pin: '', centre_number: '', emis_number: '', hours: {}, vision: '', mission: '', values: [], history: '', social_links: [], website_domain: '', confirmation_items: ['Confirm official contacts', 'Confirm UNEB centre number', 'Confirm EMIS number', 'Confirm school vision and mission'] },
  website: { hero_heading: 'Unity Fosters Change', hero_intro: 'A community school bringing secondary education closer to families in Bukedea.', hero_photo_url: '', hero_photo_alt: 'Koreng Secondary School', hero_photo_caption: '', hero_primary_label: 'Ask about admission', hero_secondary_label: 'Meet the school', show_figures: true, show_story: true, show_values: true, show_events: true, show_news: true, show_vacancies: true, show_gallery: true, show_partners: true, show_cta: true, news_count: 3, vacancy_count: 2 },
  privacy: { student_retention_years: 7, public_photo_default: false, cookie_notice: 'We use essential site storage and remember your privacy choice.', policy_version: '1' },
  assessment: { configuration: { version: 1, types: [{ code: 'CA', name: 'Coursework', weight: 40 }, { code: 'EXAM', name: 'End of term exam', weight: 60 }], scales: ['percentage', 'competency_0_3'], aggregation: 'weighted_average' } },
  workflows: { approvals: [], student_application_form: [], staff_application_form: [], interview_rubric: [] },
  localisation: { date_format: 'd/m/Y', number_format: 'en-UG', timezone: 'Africa/Kampala', labels: {} },
}
const fieldLabels: Record<string, string> = { 'logo.crest': 'Crest image URL', 'logo.horizontal': 'Horizontal logo URL', 'logo.mark': 'Favicon or app mark URL', tagline: 'Tagline', strapline: 'Strapline', font: 'Approved font', letterhead_lines: 'Letterhead lines', signature_image: 'Signature image URL', stamp_image: 'Stamp image URL', name: 'Official school name', short_name: 'Short school name', motto: 'Motto', established_year: 'Established year', village: 'Village', parish: 'Parish', sub_county: 'Sub-county', district: 'District', country: 'Country', address: 'Address', phone: 'Phone', alternate_phone: 'Alternate phone', email: 'Email', secretary_email: 'Secretary email for website enquiries', map_pin: 'Map pin (latitude, longitude)', centre_number: 'UNEB centre number', emis_number: 'EMIS number', confirmation_items: 'Needs school confirmation (comma separated reminders)', hours: 'Opening hours (day = hours, separated by semicolons)', vision: 'Vision', mission: 'Mission', values: 'Core values (comma separated)', history: 'School history', social_links: 'Social links (comma separated URLs)', website_domain: 'Website domain', hero_heading: 'Homepage headline', hero_intro: 'Homepage introduction', hero_photo_url: 'Approved homepage photo URL or media ID', hero_photo_alt: 'Homepage photo description', hero_photo_caption: 'Homepage photo caption', hero_primary_label: 'Main button label', hero_secondary_label: 'Second button label', show_figures: 'Show school figures', show_story: 'Show story teaser', show_values: 'Show Why Koreng cards', show_events: 'Show upcoming events', show_news: 'Show latest news', show_vacancies: 'Show vacancies', show_gallery: 'Show gallery teaser', show_partners: 'Show partners', show_cta: 'Show contact banner', news_count: 'Number of news cards', vacancy_count: 'Number of vacancies', section_order: 'Homepage section order (comma separated keys)', cookie_notice: 'Cookie choice message', policy_version: 'Privacy notice version', student_retention_years: 'Student record retention (years)', public_photo_default: 'Allow public photos by default' }
const objectValue = (key: string) => values[key]
const inputs = computed(() => Object.keys(defaults[group.value] || {}).filter(key => group.value !== 'brand' || !key.startsWith('colors.')))
const brandColourInputs = computed(() => Object.keys(defaults.brand).filter(key => key.startsWith('colors.')))
const assessmentSummary = computed(() => {
  const config = values.configuration as { types?: Array<{ name?: string; weight?: number }>; aggregation?: string; scales?: string[] } | undefined
  if (!config || !Array.isArray(config.types)) return 'Add assessment types and their weights. These settings describe the plan; the marks engine is scheduled for Phase 3.'
  const types = config.types.map(type => `${type.name || 'Assessment'} ${Number(type.weight || 0)}%`).join(' + ')
  return `${types || 'No assessment types yet'} · ${config.aggregation || 'Choose an aggregation method'} · scales: ${(config.scales || []).join(', ') || 'none selected'}. These rules are stored as setup data; marks calculation is scheduled for Phase 3.`
})
const colorRatio = computed(() => contrastRatio(String(values['colors.crimson'] || '#C8203F')))
const colorWarning = computed(() => colorRatio.value < 4.5)
function parseSetting(key: string, value: unknown): string {
  if (['configuration', 'approvals', 'student_application_form', 'staff_application_form', 'interview_rubric', 'labels'].includes(key)) return JSON.stringify(value ?? {}, null, 2)
  if (key === 'values' || key === 'confirmation_items') return Array.isArray(value) ? value.join(', ') : String(value || '')
  if (key === 'letterhead_lines') return Array.isArray(value) ? value.join('\n') : String(value || '')
  if (key === 'social_links') return Array.isArray(value) ? value.join(', ') : String(value || '')
  if (key === 'hours') return value && typeof value === 'object' ? Object.entries(value).map(([day, hours]) => `${day} = ${hours}`).join('; ') : String(value || '')
  return String(value ?? '')
}
function setValue(key: string, value: string) {
  if (['configuration', 'approvals', 'student_application_form', 'staff_application_form', 'interview_rubric', 'labels'].includes(key)) { try { values[key] = JSON.parse(value) as unknown } catch { error.value = 'Enter valid JSON before saving.' }; return }
  if (key === 'values' || key === 'confirmation_items') values[key] = value.split(',').map(item => item.trim()).filter(Boolean)
  else if (key === 'letterhead_lines') values[key] = value.split('\n').map(item => item.trim()).filter(Boolean)
  else if (key === 'social_links') values[key] = value.split(',').map(item => item.trim()).filter(Boolean)
  else if (key === 'hours') values[key] = Object.fromEntries(value.split(';').map(item => item.trim().split('=').map(part => part.trim())).filter(parts => parts.length === 2 && parts[0] && parts[1]))
  else if (key === 'established_year') values[key] = value === '' ? null : Number(value)
  else values[key] = value
}
async function loadGroup() {
  if (!group.value) return
  loading.value = true; error.value = ''
  const cacheId = `settings:${group.value}`
  try {
    const response = await apiFetch(`/api/v1/settings/${group.value}`)
    if (!response.ok) throw new Error(response.status === 403 ? 'Your account can view these settings but cannot open this editor.' : 'We could not load these settings.')
    const body = await response.json() as { data: Record<string, unknown> }
    Object.assign(values, body.data)
    if (group.value === 'brand') await loadPrivateBrandPreviews()
    await portalDb.cache.put({ id: cacheId, value: body.data })
  } catch (problem) {
    const cached = await portalDb.cache.get(cacheId)
    if (cached?.value && typeof cached.value === 'object') Object.assign(values, cached.value)
    else Object.assign(values, defaults[group.value])
    if (connectivity.state === 'online') error.value = problem instanceof Error ? problem.message : 'We could not load these settings.'
  } finally { loading.value = false }
}
async function loadPrivateBrandPreviews() {
  for (const key of ['signature_image', 'stamp_image']) {
    const path = String(values[key] || '')
    if (!/^\/api\/v1\/settings\/brand\/media\/[0-9A-HJKMNP-TV-Z]{26}$/.test(path)) continue
    const response = await apiFetch(path)
    if (!response.ok) continue
    const old = brandPreviews[key]
    if (old?.startsWith('blob:')) URL.revokeObjectURL(old)
    brandPreviews[key] = URL.createObjectURL(await response.blob())
  }
}
async function uploadBrandAsset(event: Event, key: string) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = ''
  if (!file) return
  if (!file.type.startsWith('image/')) { error.value = 'Choose an image file for this school asset.'; return }
  if (!canManage.value) { error.value = 'Connect to the internet and sign in as a settings administrator to upload images.'; return }
  brandUploading.value = key; error.value = ''; notice.value = ''
  try {
    const bitmap = await createImageBitmap(file)
    const aspect = ['logo.horizontal', 'signature_image'].includes(key) ? 3 : 1
    const cropWidth = Math.min(bitmap.width, bitmap.height * aspect) / brandZoom.value
    const cropHeight = cropWidth / aspect
    const canvas = document.createElement('canvas')
    canvas.width = aspect === 1 ? 1024 : 1536
    canvas.height = Math.round(canvas.width / aspect)
    const context = canvas.getContext('2d')
    if (!context) throw new Error('Image crop is not available on this device.')
    context.drawImage(bitmap, (bitmap.width - cropWidth) / 2, (bitmap.height - cropHeight) / 2, cropWidth, cropHeight, 0, 0, canvas.width, canvas.height)
    bitmap.close()
    const blob = await new Promise<Blob>((resolve, reject) => canvas.toBlob(result => result ? resolve(result) : reject(new Error('This image could not be prepared.')), 'image/webp', 0.9))
    const upload = new FormData()
    upload.append('file', new File([blob], `${file.name.replace(/\.[^.]+$/, '')}.webp`, { type: blob.type || 'image/webp' }))
    upload.append('purpose', key === 'logo.crest' ? 'crest' : key === 'logo.horizontal' ? 'horizontal' : key === 'logo.mark' ? 'mark' : key)
    const response = await apiFetch('/api/v1/settings/brand/media', { method: 'POST', body: upload })
    const body = await response.json().catch(() => ({})) as { data?: { setting_value?: string }; message?: string }
    if (!response.ok || !body.data?.setting_value) throw new Error(body.message || 'This image could not be uploaded. Please try again.')
    const previous = brandPreviews[key]
    if (previous?.startsWith('blob:')) URL.revokeObjectURL(previous)
    values[key] = body.data.setting_value
    brandPreviews[key] = URL.createObjectURL(blob)
    notice.value = 'Cropped image ready. Save settings to use it across the school.'
  } catch (problem) {
    error.value = problem instanceof Error ? problem.message : 'This image could not be uploaded. Please try again.'
  } finally { brandUploading.value = '' }
}
async function saveGroup() {
  notice.value = ''; error.value = ''
  if (!canManage.value) { error.value = 'Settings are saved when you are online.'; return }
  const response = await apiFetch(`/api/v1/settings/${group.value}`, { method: 'PUT', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ data: values }) })
  const body = await response.json().catch(() => ({})) as { data?: Record<string, unknown>; message?: string; errors?: Record<string, string[]> }
  if (!response.ok) { error.value = Object.values(body.errors || {})[0]?.[0] || body.message || 'Please check the fields and try again.'; return }
  Object.assign(values, body.data || {})
  await portalDb.cache.put({ id: `settings:${group.value}`, value: JSON.parse(JSON.stringify(values)) })
  await settings.setGroup(group.value, body.data || values)
  notice.value = 'Settings saved. The school look is updated.'
}
async function resetGroup() {
  const phrase = `RESET ${group.value.toUpperCase()}`
  if (window.prompt(`Type ${phrase} to restore these settings.`) !== phrase) return
  const response = await apiFetch(`/api/v1/settings/${group.value}/reset`, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ confirmation: phrase }) })
  if (!response.ok) { error.value = 'These settings could not be reset.'; return }
  await loadGroup(); notice.value = 'Settings restored to Koreng defaults.'
}
async function resetAllSettings() {
  const phrase = 'RESET ALL SETTINGS'
  if (window.prompt(`Type ${phrase} to restore every settings section.`) !== phrase) return
  const response = await apiFetch('/api/v1/settings/all/reset', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ confirmation: phrase }) })
  if (!response.ok) { error.value = 'School settings could not be reset.'; return }
  notice.value = 'All settings restored to defaults. Review branding and profile details.'
}
async function exportSettings() {
  const response = await apiFetch('/api/v1/settings-export')
  if (!response.ok) { error.value = 'Settings could not be exported.'; return }
  const url = URL.createObjectURL(await response.blob()); const link = document.createElement('a'); link.href = url; link.download = 'koreng-settings.json'; link.click(); URL.revokeObjectURL(url)
}
async function previewSettingsImport(apply = false) {
  if (!settingsFile.value) return
  try {
    const content = JSON.parse(await settingsFile.value.text()) as Record<string, unknown>
    const response = await apiFetch('/api/v1/settings-import', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ ...content, dry_run: !apply }) })
    const body = await response.json() as { data?: { changes?: Record<string, unknown> }; errors?: Record<string, string[]> }
    if (!response.ok) { error.value = Object.values(body.errors || {})[0]?.[0] || 'This settings file could not be read.'; return }
    settingsDiff.value = body.data?.changes || {}
    notice.value = apply ? 'Settings file imported.' : 'Review these changes before applying them.'
  } catch { error.value = 'Choose a valid Koreng settings JSON file.' }
}
async function restoreAudit(row: Record<string, unknown>) {
  const response = await apiFetch(`/api/v1/audit/${row.id}/restore`, { method: 'POST' })
  if (!response.ok) { error.value = 'This change cannot be restored. Private values are not kept in the audit.'; return }
  await loadGroup(); await loadAudit(); notice.value = 'The earlier setting has been restored.'
}
function canRestoreAudit(row: Record<string, unknown>): boolean {
  const properties = row.properties as Record<string, unknown> | undefined
  return typeof properties?.key === 'string' && typeof properties.group === 'string'
}
async function loadCollection(collectionName: string) {
  collection.value = collectionName
  loading.value = true; error.value = ''
  const cacheId = `settings:calendar:${collectionName}`
  try { const response = await apiFetch(`/api/v1/academics/${collectionName}`); if (!response.ok) throw new Error('We could not load school records.'); rows.value = ((await response.json()) as { data: Record<string, unknown>[] }).data; await portalDb.cache.put({ id: cacheId, value: JSON.parse(JSON.stringify(rows.value)) as Record<string, unknown>[] }) }
  catch (problem) { const cached = await portalDb.cache.get(cacheId); rows.value = Array.isArray(cached?.value) ? cached.value as Record<string, unknown>[] : []; if (!rows.value.length && connectivity.state === 'online') error.value = problem instanceof Error ? problem.message : 'We could not load school records.' }
  finally { loading.value = false }
}
async function addRecord(collection: string) {
  let payload: Record<string, unknown>
  if (collection === 'years') payload = { name: String(new Date().getFullYear()), active: rows.value.length === 0 }
  else if (collection === 'terms') { const yearsResponse = await apiFetch('/api/v1/academics/years'); const years = ((await yearsResponse.json()) as { data: Record<string, unknown>[] }).data; const active = years.find(item => item.active) || years[0]; if (!active) { error.value = 'Add an academic year before adding a term.'; return }; const termResponse = await apiFetch('/api/v1/academics/terms'); const terms = ((await termResponse.json()) as { data: Record<string, unknown>[] }).data.filter(term => term.academic_year_id === active.id); const number = Math.max(0, ...terms.map(term => Number(term.number))) + 1; if (number > 4) { error.value = 'This school year already has four terms.'; return }; payload = { academic_year_id: active.id, number, name: `Term ${number}` } }
  else if (collection === 'events') payload = { kind: 'event', name: 'School event', starts_on: new Date().toISOString().slice(0, 10) }
  else if (collection === 'levels') payload = { code: `S${rows.value.length + 1}`, name: `Senior ${rows.value.length + 1}`, stage: rows.value.length >= 4 ? 'A' : 'O', active: rows.value.length < 4, sort_order: rows.value.length + 1 }
  else if (collection === 'streams') { const levels = await apiFetch('/api/v1/academics/levels').then(response => response.json()) as { data: Record<string, unknown>[] }; if (!levels.data[0]) { error.value = 'Add a level before adding a stream.'; return }; payload = { level_id: levels.data[0].id, name: 'A', active: true } }
  else if (collection === 'classes') { const [yearsResponse, levelsResponse] = await Promise.all([apiFetch('/api/v1/academics/years'), apiFetch('/api/v1/academics/levels')]); const years = ((await yearsResponse.json()) as { data: Record<string, unknown>[] }).data; const levels = ((await levelsResponse.json()) as { data: Record<string, unknown>[] }).data; const year = years.find(item => item.active) || years[0]; const level = levels.find(item => item.active); if (!year || !level) { error.value = 'Add an academic year and active level before creating a class.'; return }; payload = { academic_year_id: year.id, level_id: level.id, stream_id: null, name: `${level.name} class`, colour: '#23405F', active: true } }
  else if (collection === 'papers') { const subjects = await apiFetch('/api/v1/academics/subjects').then(response => response.json()) as { data: Record<string, unknown>[] }; const subject = subjects.data.find(item => item.active); if (!subject) { error.value = 'Add a subject before creating a paper.'; return }; payload = { subject_id: subject.id, code: `P${rows.value.length + 1}`, name: `Paper ${rows.value.length + 1}`, maximum_mark: 100, pass_mark: 50, active: true } }
  else if (collection === 'combinations') payload = { code: `COM${rows.value.length + 1}`, name: 'New combination', subjects: ['PHY', 'CHE', 'MTC'], active: true }
  else payload = { code: `SUB${rows.value.length + 1}`, name: 'New subject', type: 'optional', level_availability: [], active: true }
  const response = await apiFetch(`/api/v1/academics/${collection}`, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) })
  if (!response.ok) { error.value = 'Please check the new record details and try again.'; return }
  const body = await response.json().catch(() => ({})) as { meta?: { warning?: string } }
  await loadCollection(collection); notice.value = body.meta?.warning || 'School record added.'
}
async function saveRecord(row: Record<string, unknown>) {
  if (!collection.value || !row.id) return
  const response = await apiFetch(`/api/v1/academics/${collection.value}/${row.id}`, { method: 'PUT', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(row) })
  if (!response.ok) { const body = await response.json().catch(() => ({})) as { errors?: Record<string, string[]> }; error.value = Object.values(body.errors || {})[0]?.[0] || 'Please check the dates and details, then try again.'; return }
  const body = await response.json().catch(() => ({})) as { meta?: { warning?: string } }
  await loadCollection(collection.value); notice.value = body.meta?.warning || 'School record saved.'
}
async function loadAudit() {
  loading.value = true; error.value = ''
  try { const response = await apiFetch('/api/v1/audit'); if (!response.ok) throw new Error('You do not have access to the settings audit.'); audit.value = ((await response.json()) as { data: Record<string, unknown>[] }).data }
  catch (problem) { error.value = problem instanceof Error ? problem.message : 'We could not load the audit.' }
  finally { loading.value = false }
}
async function loadAcademicFeatures() {
  const response = await apiFetch('/api/v1/settings/features')
  if (response.ok) { const body = await response.json() as { data?: Record<string, unknown> }; alevelEnabled.value = body.data?.['alevel.enabled'] === true }
  const levelsResponse = await apiFetch('/api/v1/academics/levels')
  if (levelsResponse.ok) levelOptions.value = ((await levelsResponse.json()) as { data: Record<string, unknown>[] }).data
  const yearsResponse = await apiFetch('/api/v1/academics/years')
  if (yearsResponse.ok) yearOptions.value = ((await yearsResponse.json()) as { data: Record<string, unknown>[] }).data
  const streamsResponse = await apiFetch('/api/v1/academics/streams')
  if (streamsResponse.ok) streamOptions.value = ((await streamsResponse.json()) as { data: Record<string, unknown>[] }).data
  const subjectsResponse = await apiFetch('/api/v1/academics/subjects')
  if (subjectsResponse.ok) subjectOptions.value = ((await subjectsResponse.json()) as { data: Record<string, unknown>[] }).data
  const academicSettings = await apiFetch('/api/v1/settings/academics')
  if (academicSettings.ok) { const body = await academicSettings.json() as { data?: Record<string, unknown> }; strictClassColours.value = body.data?.class_colour_strict === true }
}
async function saveClassColourRule() {
  const response = await apiFetch('/api/v1/settings/academics', { method: 'PUT', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ data: { class_colour_strict: strictClassColours.value } }) })
  if (!response.ok) { error.value = 'The class colour rule could not be saved.'; return }
  notice.value = strictClassColours.value ? 'Each class must now have a different colour.' : 'Duplicate class colours will show a warning.'
}
function printClassColours() { window.print() }
watch(page, async value => { rows.value = []; audit.value = []; if (group.value) await loadGroup(); else if (value === 'calendar') await loadCollection('years'); else if (value === 'structure') { await loadCollection('levels'); await loadAcademicFeatures() } else if (value === 'audit') await loadAudit() }, { immediate: true })
onMounted(() => { void settings.load() })
onBeforeUnmount(() => { for (const url of Object.values(brandPreviews)) if (url.startsWith('blob:')) URL.revokeObjectURL(url) })
</script>

<template>
  <main class="settings-page">
    <header class="settings-head"><a href="/portal/" class="settings-home">Koreng SS</a><nav aria-label="Settings pages"><RouterLink to="/settings">Overview</RouterLink><RouterLink to="/settings/brand">Brand</RouterLink><RouterLink to="/settings/school">School</RouterLink><RouterLink to="/settings/website">Public website</RouterLink><RouterLink to="/settings/privacy">Privacy</RouterLink><RouterLink to="/settings/calendar">Calendar</RouterLink><RouterLink to="/settings/structure">Academic structure</RouterLink><RouterLink to="/settings/houses">Houses and clubs</RouterLink><RouterLink to="/settings/grading">Grading and reports</RouterLink><RouterLink to="/settings/assessment">Assessment setup</RouterLink><RouterLink to="/settings/templates">Document templates</RouterLink><RouterLink to="/settings/workflows">Workflows</RouterLink><RouterLink to="/settings/localisation">Labels and formats</RouterLink><RouterLink to="/settings/features">Features</RouterLink><RouterLink to="/settings/integrations">Integrations</RouterLink><RouterLink to="/settings/roles">Roles</RouterLink><RouterLink to="/settings/users">Users</RouterLink><RouterLink to="/setup">First-run setup</RouterLink><RouterLink to="/settings/audit">Audit</RouterLink></nav></header>
    <section class="settings-content"><p class="settings-eyebrow">School settings</p><h1>{{ title }}</h1><p v-if="connectivity.state !== 'online'" class="settings-offline" role="status">You are offline. Saved settings can be viewed here. Settings are saved when you are online.</p><p v-else-if="!auth.can('settings.manage') && group" class="settings-offline" role="status">You can view these saved settings. An administrator manages changes.</p><p v-if="error" class="settings-error" role="alert">{{ error }}</p><p v-if="notice" class="settings-success" role="status">{{ notice }}</p>
      <section v-if="!page" class="settings-cards" aria-label="Settings groups"><RouterLink v-for="item in [['Brand','Set the school logo, colours and document style.','/settings/brand'],['School profile','Keep school contact and location details up to date.','/settings/school'],['Academic calendar','Set school years, terms and key dates.','/settings/calendar'],['Academic structure','Manage levels, streams, subjects and classes.','/settings/structure'],['Assessment setup','Configure assessment weights and scales.','/settings/assessment'],['Document templates','Build letters, receipts, certificates and IDs.','/settings/templates'],['Workflow settings','Set approvals, application forms and rubrics.','/settings/workflows'],['School labels and formats','Edit school terms, dates and number formats.','/settings/localisation'],['Settings audit','Review and restore non-private values.','/settings/audit']]" :key="item[0]" class="settings-card" :to="item[2]"><span class="settings-card-icon" aria-hidden="true">✦</span><strong>{{ item[0] }}</strong><span>{{ item[1] }}</span><b>Open settings →</b></RouterLink></section>
      <template v-else-if="group">
        <div v-if="loading" class="settings-card" role="status">Loading saved settings…</div>
        <div v-else class="settings-editor" :class="{ 'brand-editor': group === 'brand' }"><section class="settings-form" :class="{ 'brand-form': group === 'brand' }" aria-label="Settings form"><HelpTip text="Saved changes update the school settings for everyone. You can still review the last saved copy when offline." /><p v-if="group === 'school'" class="settings-warning">Needs school confirmation: {{ Array.isArray(values.confirmation_items) ? values.confirmation_items.join(', ') : '' }}</p>
          <label v-if="group === 'brand'" class="settings-field crop-control">Crop zoom for the next image <input v-model.number="brandZoom" type="range" min="1" max="2.5" step="0.1"><span>{{ brandZoom.toFixed(1) }}× · centered crop</span></label>
          <label v-for="key in inputs" :key="key" class="settings-field"><span>{{ fieldLabels[key] || key }}</span>
            <select v-if="key === 'font'" :value="String(values[key] || '')" @change="setValue(key, ($event.target as HTMLSelectElement).value)"><option value="poppins">Poppins</option><option value="source-sans-3">Source Sans 3</option><option value="source-serif-4">Source Serif 4</option><option value="system">System font</option></select>
            <input v-else-if="key.startsWith('colors.')" type="color" :aria-label="fieldLabels[key] || key.replace('colors.','')" :value="String(values[key] || '#FFFFFF')" @input="setValue(key, ($event.target as HTMLInputElement).value)">
            <input v-else-if="key.startsWith('show_') || key === 'public_photo_default'" type="checkbox" :checked="Boolean(values[key])" @change="values[key] = ($event.target as HTMLInputElement).checked">
            <textarea v-else-if="['vision','mission','history','letterhead_lines','hours','hero_intro','configuration','approvals','student_application_form','staff_application_form','interview_rubric','labels'].includes(key)" :value="parseSetting(key, objectValue(key))" rows="3" @input="setValue(key, ($event.target as HTMLTextAreaElement).value)"></textarea>
            <input v-else :type="key.includes('email') ? 'email' : ['established_year','news_count','vacancy_count','student_retention_years'].includes(key) ? 'number' : 'text'" :value="parseSetting(key, objectValue(key))" @input="setValue(key, ($event.target as HTMLInputElement).value)">
            <div v-if="group === 'brand' && brandAssetKeys.includes(key)" class="brand-upload"><input type="file" accept="image/jpeg,image/png,image/webp" :aria-label="`Upload ${fieldLabels[key] || key}`" :disabled="!canManage || Boolean(brandUploading)" @change="uploadBrandAsset($event, key)"><small>{{ brandUploading === key ? 'Preparing and uploading image…' : ['signature_image','stamp_image'].includes(key) ? 'Private asset. Only settings administrators can view it.' : 'Public logo. The processed WebP version is served after saving.' }}</small></div>
          </label>
          <details v-if="group === 'brand'" class="brand-colour-settings"><summary>School brand colours <span>{{ brandColourInputs.length }} colour tokens</span></summary><p>These colours are shared by the portal, public website and school documents.</p><label v-for="key in brandColourInputs" :key="key" class="settings-field"><span>{{ fieldLabels[key] || key.replace('colors.','') }}</span><input type="color" :aria-label="key.replace('colors.','')" :value="String(values[key] || '#FFFFFF')" @input="setValue(key, ($event.target as HTMLInputElement).value)"></label></details>
          <p v-if="group === 'brand' && colorWarning" class="settings-warning" role="status">This colour has {{ colorRatio.toFixed(1) }}:1 contrast on white. Choose a darker shade for small text.</p>
          <p v-if="page === 'assessment'" class="settings-hint">{{ assessmentSummary }}</p><div class="settings-actions"><button class="settings-button secondary" :disabled="!canManage" @click="resetGroup">Reset to Koreng defaults</button><button class="settings-button" :disabled="!canManage" @click="saveGroup">Save settings</button></div>
        </section>
        <aside v-if="group === 'brand'" class="brand-preview"><h2>Live preview</h2><div class="preview-plate"><img :src="brandPreviews['logo.horizontal'] || String(values['logo.horizontal'] || '/brand/koreng-logo-horizontal.svg')" alt="School logo preview"><strong>{{ values.tagline }}</strong></div><div class="preview-dark"><img :src="brandPreviews['logo.crest'] || String(values['logo.crest'] || '/brand/koreng-crest.svg')" alt="Crest on dark background"></div><button class="preview-button" :style="{ background: String(values['colors.crimson'] || '#C8203F') }">Example button</button><article><b>Report card header</b><p>{{ values.tagline }}</p><img v-if="brandPreviews.signature_image" class="private-brand-preview" :src="brandPreviews.signature_image" alt="Head signature preview"><hr>Student name · Class · Term</article><article><b>Receipt header</b><p>{{ values.school_name || 'Koreng Secondary School' }}</p><img v-if="brandPreviews.stamp_image" class="private-brand-preview" :src="brandPreviews.stamp_image" alt="School stamp preview">Payment received</article></aside>
        <aside v-else-if="group === 'website'" class="brand-preview website-preview"><h2>Homepage preview</h2><div class="preview-plate"><img src="/brand/koreng-mark.svg" alt=""><div><small>Koreng Village · Bukedea</small><strong>{{ values.hero_heading || 'Unity Fosters Change' }}</strong><p>{{ values.hero_intro }}</p></div></div><p>{{ values.show_events ? 'Upcoming events shown' : 'Upcoming events hidden' }} · {{ values.show_gallery ? 'Gallery shown' : 'Gallery hidden' }}</p><a class="preview-button" href="/" target="_blank" rel="noopener">Open public preview</a></aside></div>
      </template>
      <template v-else-if="page === 'calendar'"><div class="settings-toolbar"><button class="settings-button" :disabled="!canManage" @click="loadCollection('years')">Academic years</button><button class="settings-button secondary" :disabled="!canManage" @click="addRecord('years')">Add year</button><button class="settings-button secondary" :disabled="!canManage" @click="loadCollection('terms')">Terms</button><button class="settings-button secondary" :disabled="!canManage" @click="addRecord('terms')">Add term</button><button class="settings-button secondary" :disabled="!canManage" @click="loadCollection('events')">Holidays and events</button><button class="settings-button secondary" :disabled="!canManage" @click="addRecord('events')">Add event</button></div><section class="calendar-timeline"><h2>{{ collection === 'terms' ? 'School terms' : collection === 'events' ? 'Holidays and events' : 'Academic years' }}</h2><div class="timeline-track" aria-label="School year months"><span v-for="month in ['Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec']" :key="month">{{ month }}</span></div><article v-for="row in rows" :key="String(row.id)" class="calendar-year"><input v-model="row.name" aria-label="Calendar entry name"><input v-if="collection === 'terms'" v-model.number="row.number" type="number" min="1" max="4" aria-label="Term number"><select v-if="row.kind" v-model="row.kind" aria-label="Calendar event type"><option value="holiday">Holiday</option><option value="exam_window">Exam window</option><option value="results_release">Results release</option><option value="event">School event</option></select><input v-if="row.kind" v-model="row.description" aria-label="Event notes" placeholder="Notes for staff"><label>Starts <input v-model="row.starts_on" type="date" aria-label="Start date"></label><label>Ends <input v-model="row.ends_on" type="date" aria-label="End date"></label><span v-if="row.active">Current year</span><button v-if="row.active === false" :disabled="!canManage" @click="row.active = true; saveRecord(row)">Make current</button><button class="settings-button secondary" :disabled="!canManage" @click="saveRecord(row)">Save dates</button></article><p v-if="!rows.length" class="settings-empty">Nothing has been added here yet. Add an academic year or calendar event.</p></section></template>
      <template v-else-if="page === 'structure'"><div class="settings-toolbar"><button class="settings-button" :disabled="!canManage" @click="loadCollection('levels')">Levels</button><button class="settings-button secondary" :disabled="!canManage" @click="addRecord('levels')">Add level</button><button class="settings-button secondary" :disabled="!canManage" @click="loadCollection('streams')">Streams</button><button class="settings-button secondary" :disabled="!canManage" @click="addRecord('streams')">Add stream</button><button class="settings-button secondary" :disabled="!canManage" @click="loadCollection('subjects')">Subjects</button><button class="settings-button secondary" :disabled="!canManage" @click="addRecord('subjects')">Add subject</button><button class="settings-button secondary" :disabled="!canManage" @click="loadCollection('classes')">Classes</button><button class="settings-button secondary" :disabled="!canManage" @click="addRecord('classes')">Add class</button><button class="settings-button secondary" :disabled="!canManage" @click="loadCollection('papers')">Subject papers</button><button class="settings-button secondary" :disabled="!canManage" @click="addRecord('papers')">Add paper</button><button v-if="alevelEnabled" class="settings-button secondary" :disabled="!canManage" @click="loadCollection('combinations')">A-Level combinations</button><button v-if="alevelEnabled" class="settings-button secondary" :disabled="!canManage" @click="addRecord('combinations')">Add combination</button></div><div v-if="collection === 'classes'" class="settings-toolbar print-hide"><label><input v-model="strictClassColours" type="checkbox" :disabled="!canManage" @change="saveClassColourRule"> Require unique colours per year</label><button class="settings-button secondary" @click="printClassColours">Print class colour chart</button></div><p v-if="!alevelEnabled" class="settings-offline">S5 and S6 are inactive. A-Level combinations will be available when the A-Level feature is enabled.</p><section class="calendar-timeline"><h2>{{ collection === 'classes' ? 'Classes and T-shirt colours' : collection === 'papers' ? 'Subject papers and pass marks' : collection === 'subjects' ? 'Subjects' : collection === 'streams' ? 'Streams' : collection === 'combinations' ? 'Subject combinations' : 'Levels' }}</h2><article v-for="row in rows" :key="String(row.id)" class="calendar-year"><input v-if="collection !== 'classes'" v-model="row.code" aria-label="Code"><input v-model="row.name" aria-label="Name"><select v-if="collection === 'classes'" v-model="row.academic_year_id" aria-label="Academic year"><option v-for="year in yearOptions" :key="String(year.id)" :value="year.id">{{ year.name }}</option></select><select v-if="collection === 'classes'" v-model="row.level_id" aria-label="Class level"><option v-for="level in levelOptions" :key="String(level.id)" :value="level.id">{{ level.name }}</option></select><select v-if="collection === 'classes'" v-model="row.stream_id" aria-label="Class stream"><option :value="null">No stream</option><option v-for="stream in streamOptions" :key="String(stream.id)" :value="stream.id">{{ stream.name }}</option></select><span v-if="collection === 'classes'" class="class-colour"><i :style="{background:String(row.colour)}"></i>{{ row.colour }}</span><input v-if="collection === 'classes'" v-model="row.colour" type="color" aria-label="Class T-shirt colour"><select v-if="collection === 'papers'" v-model="row.subject_id" aria-label="Paper subject"><option v-for="subject in subjectOptions" :key="String(subject.id)" :value="subject.id">{{ subject.name }}</option></select><input v-if="collection === 'papers'" v-model.number="row.maximum_mark" type="number" min="1" aria-label="Maximum mark"><input v-if="collection === 'papers'" v-model.number="row.pass_mark" type="number" min="0" :max="Number(row.maximum_mark)" aria-label="Pass mark"><select v-if="collection === 'streams'" v-model="row.level_id" aria-label="Stream level"><option v-for="level in levelOptions" :key="String(level.id)" :value="level.id">{{ level.name }}</option></select><select v-if="row.type" v-model="row.type" aria-label="Subject type"><option value="compulsory">Compulsory</option><option value="elective">Elective</option><option value="optional">Optional</option></select><input v-if="row.level_availability" :value="(row.level_availability as string[]).join(', ')" aria-label="Available levels" @input="row.level_availability = ($event.target as HTMLInputElement).value.split(',').map(level => level.trim()).filter(Boolean)"><input v-if="row.subjects" :value="(row.subjects as string[]).join(', ')" aria-label="Combination subject codes" @input="row.subjects = ($event.target as HTMLInputElement).value.split(',').map(code => code.trim()).filter(Boolean)"><label v-if="'active' in row"><input v-model="row.active" type="checkbox" :disabled="row.stage === 'A' && !alevelEnabled"> Active{{ row.stage === 'A' && !alevelEnabled ? ' (A-Level is off)' : '' }}</label><button class="settings-button secondary" :disabled="!canManage" @click="saveRecord(row)">Save</button></article><p v-if="!rows.length" class="settings-empty">No records found. Add a level to set up your school structure.</p></section></template>
      <template v-else-if="page === 'audit'"><section class="calendar-timeline"><h2>Who changed what</h2><div class="settings-actions"><button class="settings-button secondary" @click="exportSettings">Download settings file</button><button class="settings-button secondary" @click="resetAllSettings">Reset all settings</button><label class="settings-field">Import settings file<input type="file" accept="application/json,.json" @change="settingsFile=($event.target as HTMLInputElement).files?.[0] || null"></label><button class="settings-button secondary" :disabled="!settingsFile" @click="previewSettingsImport(false)">Preview import changes</button><button class="settings-button" v-if="settingsDiff" :disabled="!settingsFile" @click="previewSettingsImport(true)">Apply import</button></div><pre v-if="settingsDiff">{{ JSON.stringify(settingsDiff, null, 2) }}</pre><label class="settings-field">Search loaded audit entries <input v-model="auditQuery" type="search" placeholder="Search changes"></label><label class="settings-field">Filter by group <select v-model="auditGroup"><option value="">All groups</option><option value="brand">Brand</option><option value="school">School</option><option value="calendar">Calendar</option><option value="features">Features</option></select></label><article v-for="row in filteredAudit" :key="String(row.id)" class="audit-row"><strong>{{ row.description || 'School setting changed' }}</strong><span>{{ row.created_at }} · {{ row.causer_name || 'System' }}</span><pre>{{ JSON.stringify(row.properties || {}, null, 2) }}</pre><button v-if="canRestoreAudit(row)" class="settings-button secondary" @click="restoreAudit(row)">Restore this value</button></article><p v-if="!filteredAudit.length" class="settings-empty">No settings changes match this filter.</p></section></template>
    </section>
  </main>
</template>

<style>
@import '../../portal.css';
.settings-page{min-height:100vh;background:var(--kss-mist,#F4F7FA);color:var(--kss-ink,#14202B)}.settings-head{display:flex;align-items:center;gap:28px;min-height:64px;padding:8px max(16px,calc((100vw - 1180px)/2));background:#fff;border-bottom:1px solid var(--kss-line,#DCE4EC)}.settings-home{font-weight:700;color:var(--kss-navy,#23405F);text-decoration:none}.settings-head nav{display:flex;gap:8px;overflow:auto}.settings-head nav a{padding:10px;color:var(--kss-navy,#23405F);white-space:nowrap;border-radius:8px}.settings-content{max-width:1180px;margin:auto;padding:32px 20px 90px}.settings-content h1{color:var(--kss-navy-900,#15293F);margin:4px 0 8px}.settings-eyebrow{color:var(--kss-crimson,#C8203F);font-weight:700}.settings-offline,.settings-warning{padding:12px 16px;border-radius:10px;background:#FEF3D6;color:#684900}.settings-error{padding:12px;background:#FCE8E9;color:#8D1D30}.settings-success{padding:12px;background:#E3F4E9;color:#185B2E}.settings-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;margin-top:24px}.settings-card,.calendar-timeline,.brand-preview{display:grid;gap:12px;padding:22px;background:white;border-radius:14px;box-shadow:0 1px 2px #23405f10,0 4px 16px #23405f14;color:inherit;text-decoration:none}.settings-card-icon{color:var(--kss-gold,#F4B01E);font-size:24px}.settings-card span{color:var(--kss-slate,#5B6B7A)}.settings-card b{color:var(--kss-navy,#23405F)}.settings-editor{display:grid;grid-template-columns:minmax(0,1fr);gap:20px;margin-top:20px}.settings-form{display:grid;gap:14px;padding:20px;background:white;border-radius:14px}.settings-field{display:grid;gap:6px;font-weight:650}.settings-field input,.settings-field textarea,.settings-field select{width:100%;min-height:44px;padding:10px 12px;border:1px solid #aab6c2;border-radius:10px;font:inherit;background:#fff}.settings-field input[type=color]{padding:4px;width:84px}.settings-actions,.settings-toolbar{display:flex;flex-wrap:wrap;gap:10px;margin-top:6px}.settings-button{min-height:44px;padding:10px 16px;border:0;border-radius:10px;background:var(--kss-crimson,#C8203F);color:#fff;font-weight:700;cursor:pointer}.settings-button.secondary{background:#fff;color:var(--kss-navy,#23405F);border:1px solid #8393a3}.settings-button:disabled{opacity:.5;cursor:not-allowed}.brand-preview{align-content:start}.preview-plate,.preview-dark{display:flex;align-items:center;gap:10px;padding:18px;background:#fff;border:1px solid var(--kss-line,#DCE4EC);border-radius:10px}.preview-plate img{width:120px;height:54px;object-fit:contain}.preview-dark{justify-content:center;background:#15293F}.preview-dark img{width:80px;height:80px;object-fit:contain}.preview-button{min-height:44px;border:0;border-radius:10px;padding:8px 16px;color:#fff;font-weight:700}.brand-preview article{padding:14px;border:1px solid var(--kss-line,#DCE4EC);border-radius:10px}.brand-preview article p{margin:6px 0}.calendar-timeline{margin-top:20px}.calendar-year,.audit-row{display:flex;flex-wrap:wrap;align-items:center;gap:12px;padding:14px;border:1px solid var(--kss-line,#DCE4EC);border-radius:10px;background:#fff}.calendar-year strong,.audit-row strong{min-width:140px}.calendar-year span,.audit-row span{color:var(--kss-slate,#5B6B7A)}.calendar-year em{margin-left:auto;color:#185B2E;font-style:normal}.calendar-year button{margin-left:auto;min-height:40px;border:1px solid #aab6c2;background:white;border-radius:8px;padding:8px 12px}.settings-empty{padding:18px;border-radius:10px;background:#F4F7FA;color:#5B6B7A}.settings-hint{font-size:14px;color:#5B6B7A}.audit-row{display:grid}.audit-row pre{overflow:auto;white-space:pre-wrap;font-size:12px;color:#5B6B7A}@media(min-width:900px){.settings-editor.brand-editor{grid-template-columns:minmax(0,1fr) minmax(300px,.8fr)}.settings-head nav{flex-wrap:wrap}}@media(max-width:640px){.settings-head{align-items:flex-start;flex-direction:column;gap:4px;padding:12px}.settings-content{padding:24px 16px 88px}.settings-actions .settings-button{flex:1}.calendar-year{align-items:flex-start;flex-direction:column}.calendar-year em,.calendar-year button{margin-left:0}}
.class-colour{display:flex;align-items:center;gap:6px}.class-colour i{width:22px;height:22px;border:1px solid currentColor;border-radius:50%}@media print{.print-hide,.settings-head,.settings-toolbar button{display:none!important}}
</style>

<style>
:root[data-theme='dark'] .settings-page,:root[data-theme='dark'] .settings-head,:root[data-theme='dark'] .settings-card,:root[data-theme='dark'] .calendar-timeline,:root[data-theme='dark'] .brand-preview,:root[data-theme='dark'] .settings-form,:root[data-theme='dark'] .calendar-year,:root[data-theme='dark'] .audit-row{background:var(--surface-1);color:var(--text-primary);border-color:var(--border-subtle)}
:root[data-theme='dark'] .settings-home,:root[data-theme='dark'] .settings-head nav a,:root[data-theme='dark'] .settings-content h1,:root[data-theme='dark'] .settings-card b{color:var(--text-primary)}
:root[data-theme='dark'] .settings-card span,:root[data-theme='dark'] .calendar-year span,:root[data-theme='dark'] .audit-row span,:root[data-theme='dark'] .settings-hint{color:var(--text-secondary)}
:root[data-theme='dark'] .settings-field input,:root[data-theme='dark'] .settings-field textarea,:root[data-theme='dark'] .settings-field select,:root[data-theme='dark'] .calendar-year button,:root[data-theme='dark'] .settings-button.secondary{background:var(--surface-2);color:var(--text-primary);border-color:var(--border-strong)}
:root[data-theme='dark'] .settings-empty{background:var(--surface-2);color:var(--text-secondary)}
:root[data-theme='dark'] .preview-plate,:root[data-theme='dark'] .brand-preview article{background:var(--surface-2);color:var(--text-primary);border-color:var(--border-subtle)}
:root[data-theme='dark'] .settings-offline,:root[data-theme='dark'] .settings-warning{background:var(--kss-gold-tint);color:var(--kss-gold-text)}
:root[data-theme='high-contrast'] .settings-card,:root[data-theme='high-contrast'] .calendar-timeline,:root[data-theme='high-contrast'] .brand-preview,:root[data-theme='high-contrast'] .settings-form,:root[data-theme='high-contrast'] .settings-head{border:2px solid currentColor;box-shadow:none}
:root .settings-page{width:100%;box-sizing:border-box;overflow-x:clip}
:root .settings-head{width:100%;min-width:0;box-sizing:border-box}
:root .settings-head nav{width:100%;max-width:100%;min-width:0;overscroll-behavior-x:contain;scrollbar-width:thin}
.brand-upload{display:grid;gap:4px;padding:10px 12px;border:1px dashed var(--border-strong,#8393a3);border-radius:10px;background:var(--surface-2,#f4f7fa)}.brand-upload input{min-height:40px!important;padding:6px!important}.brand-upload small,.crop-control span{font-size:13px;color:var(--text-secondary,#5b6b7a)}.crop-control input[type=range]{width:100%;accent-color:var(--kss-crimson,#c8203f)}.private-brand-preview{display:block;max-width:220px;max-height:72px;object-fit:contain;margin:8px 0}
.brand-colour-settings{padding:12px;border:1px solid var(--border-subtle,#dce4ec);border-radius:12px;background:var(--surface-2,#f4f7fa)}.brand-colour-settings summary{cursor:pointer;font-weight:750}.brand-colour-settings summary span{float:right;color:var(--text-secondary,#5b6b7a);font-size:13px;font-weight:500}.brand-colour-settings>p{color:var(--text-secondary,#5b6b7a);font-size:14px}.brand-form .settings-actions{position:sticky;bottom:8px;z-index:3;padding:10px;background:var(--surface-1,#fff);border:1px solid var(--border-subtle,#dce4ec);border-radius:12px;box-shadow:0 4px 14px #14202b24}
.class-colour{display:flex;align-items:center;gap:6px}.class-colour i{width:22px;height:22px;border:1px solid currentColor;border-radius:50%}@media print{.print-hide,.settings-head,.settings-toolbar button{display:none!important}}
</style>
