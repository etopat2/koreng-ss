<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { apiFetch } from '../../core/api'
import { useAuthStore } from '../../core/auth'
import { portalDb } from '../../core/db'
import { decryptSensitive, encryptSensitive } from '../../core/sync/crypto'

type Json = Record<string, any>
const route = useRoute()
const auth = useAuthStore()
const provider = computed(() => String(route.params.provider || ''))
const labels: Record<string, string> = { sms: 'SMS messaging', schoolpay: 'SchoolPay' }
const group = ref<Json>({})
const status = ref<Json>({})
const messages = ref<Json[]>([])
const transactions = ref<Json[]>([])
const error = ref('')
const notice = ref('')
const providerBalance = ref('')
const busy = ref(false)
const apiKey = ref('')
const apiUsername = ref('')
const deliverySecret = ref('')
const schoolPayPassword = ref('')
const templateDraft = ref<Json[]>([])
const optOutText = ref('')
const adminPassword = ref('')
const confirmation = ref('')
const readiness = ref<Record<string, boolean>>({})
const testMessage = ref('Koreng SS connection test. No school information is included.')
const recipient = ref(auth.session?.user.phone || '')
const draftTo = ref('')
const draftMessage = ref('')
const segmentInfo = computed(() => {
  const gsm = /^[\x00-\x7F£€]*$/.test(draftMessage.value)
  const size = draftMessage.value.length
  return { encoding: gsm ? 'GSM-7' : 'Unicode', segments: Math.max(1, size <= (gsm ? 160 : 70) ? 1 : Math.ceil(size / (gsm ? 153 : 67))) }
})
const checkLabels: Record<string, string> = {
  quiet_hours: 'Quiet hours are set and staff know urgent messages wait.',
  opt_outs: 'We will honour opt-outs and only message people for school purposes.',
  consent: 'I checked that recipients may be contacted for this purpose.',
  cost_review: 'I checked the estimated price and daily limit.',
  sync_health: 'The provider sync is healthy and someone will review failures.',
  manual_process: 'The bursar’s manual confirmation process remains available.',
  official_endpoint_review: 'The endpoint details have been confirmed with the provider.',
}
const activeChecks = computed(() => Object.entries(checkLabels).filter(([key]) => provider.value === 'sms'
  ? ['quiet_hours', 'opt_outs', 'consent', 'cost_review'].includes(key)
  : ['sync_health', 'manual_process', 'official_endpoint_review'].includes(key)))

async function call<T = Json>(url: string, init?: RequestInit): Promise<T> {
  const response = await apiFetch(url, init)
  const body = await response.json().catch(() => ({}))
  if (!response.ok) throw new Error(Object.values(body.errors || {}).flat()[0] as string || body.message || 'We could not complete this step.')
  return (body.data || {}) as T
}
async function load() {
  if (!provider.value) return
  error.value = ''
  try {
    const [integration, settings] = await Promise.all([call(`/api/v1/integrations/${provider.value}`), call(`/api/v1/settings/${provider.value}`)])
    status.value = integration
    group.value = settings
    if (provider.value === 'sms') {
      templateDraft.value = Array.isArray(settings.templates) ? settings.templates : []
      optOutText.value = Array.isArray(settings.opt_out_numbers) ? settings.opt_out_numbers.join('\n') : ''
    }
    if (provider.value === 'sms') {
      try { messages.value = await call<Json[]>('/api/v1/sms/messages') }
      catch { messages.value = [] }
    }
    if (provider.value === 'schoolpay') transactions.value = await call<Json[]>('/api/v1/schoolpay/provider-transactions')
  } catch (problem) { error.value = problem instanceof Error ? problem.message : 'We could not load integration settings.' }
}
async function save() {
  busy.value = true; error.value = ''; notice.value = ''
  const data: Json = provider.value === 'sms'
    ? { enabled: group.value.enabled, provider: group.value.provider, environment: group.value.environment, sender_id: group.value.sender_id, price_per_sms_ugx: group.value.price_per_sms_ugx, quiet_hours: group.value.quiet_hours, daily_cap: group.value.daily_cap, callback_url: group.value.callback_url, opt_out_numbers: optOutText.value.split(/\r?\n/).map(value => value.trim()).filter(Boolean), templates: templateDraft.value }
    : { school_code: group.value.school_code, base_url: group.value.base_url, sync_interval_minutes: group.value.sync_interval_minutes, look_back_days: group.value.look_back_days }
  if (provider.value === 'sms') { if (apiUsername.value) data.username = apiUsername.value; if (apiKey.value) data.api_key = apiKey.value; if (deliverySecret.value) data.delivery_report_secret = deliverySecret.value }
  else if (schoolPayPassword.value) data.api_password = schoolPayPassword.value
  try {
    group.value = await call(`/api/v1/settings/${provider.value}`, { method: 'PUT', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ data }) })
    apiUsername.value = ''; apiKey.value = ''; deliverySecret.value = ''; schoolPayPassword.value = ''
    notice.value = 'Settings saved. Any saved passwords remain hidden.'
    await load()
  } catch (problem) { error.value = problem instanceof Error ? problem.message : 'We could not save settings.' }
  finally { busy.value = false }
}
async function testConnection() {
  busy.value = true; error.value = ''; notice.value = ''
  try {
    const data = provider.value === 'sms'
      ? await call('/api/v1/integrations/sms/test', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ recipient: recipient.value, message: testMessage.value }) })
      : await call('/api/v1/integrations/schoolpay/test', { method: 'POST' })
    notice.value = data.message || 'Connection test succeeded. Live sending remains off.'
    await load()
  } catch (problem) { error.value = problem instanceof Error ? problem.message : 'Connection test failed.' }
  finally { busy.value = false }
}
async function setLive(enabled: boolean) {
  busy.value = true; error.value = ''; notice.value = ''
  try {
    await call(`/api/v1/integrations/${provider.value}/live`, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ enabled, password: adminPassword.value, confirmation: confirmation.value, readiness: readiness.value }) })
    adminPassword.value = ''; confirmation.value = ''; readiness.value = {}
    notice.value = enabled ? 'Live connection approved. New messages or syncs may now reach the provider.' : 'Live connection turned off. New work stays in simulation/manual mode.'
    await load()
  } catch (problem) { error.value = problem instanceof Error ? problem.message : 'We could not change the live connection.' }
  finally { busy.value = false }
}
async function loadBalance() {
  try { const result = await call('/api/v1/integrations/sms/balance'); providerBalance.value = result.available ? String(result.balance) : 'Balance is not available from the provider.' }
  catch (problem) { error.value = problem instanceof Error ? problem.message : 'We could not check the balance.' }
}
async function submitMessage(request: Json) {
  return call('/api/v1/sms/messages', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(request) })
}
async function drainOfflineQueue() {
  if (!navigator.onLine) return
  const requests = await portalDb.smsRequests.orderBy('created_at').toArray()
  for (const request of requests) {
    try { await submitMessage(await decryptSensitive<Json>(request.encrypted_payload)); await portalDb.smsRequests.delete(request.id) }
    catch { break }
  }
  await load()
}
async function sendMessage() {
  error.value = ''; notice.value = ''
  const request = { id: crypto.randomUUID(), recipient: draftTo.value.trim(), message: draftMessage.value, event: 'general_notice', created_at: new Date().toISOString(), status: 'pending' as const }
  if (!navigator.onLine) {
    try { await portalDb.smsRequests.put({ id: request.id, encrypted_payload: await encryptSensitive(request), created_at: request.created_at, status: 'pending' }) }
    catch { error.value = 'Unlock the portal while online before saving an SMS request on this phone.'; return }
    draftMessage.value = ''; notice.value = 'SMS request saved on this phone. It will upload when you are online.'
    return
  }
  try {
    const result = await submitMessage(request)
    notice.value = result.status === 'held_simulation' ? 'Not sent - live SMS is off. Message saved in the outbox.' : 'Message sent to the provider.'
    draftMessage.value = ''; await load()
  } catch (problem) { error.value = problem instanceof Error ? problem.message : 'We could not queue this message.' }
}
async function retry(row: Json) {
  try { await call(`/api/v1/sms/messages/${row.id}/retry`, { method: 'POST' }); await load() }
  catch (problem) { error.value = problem instanceof Error ? problem.message : 'Retry failed.' }
}
const isAdmin = computed(() => auth.can('settings.manage'))
watch(provider, load)
onMounted(() => { void load(); window.addEventListener('online', drainOfflineQueue) })
onUnmounted(() => window.removeEventListener('online', drainOfflineQueue))
</script>

<template>
  <main class="integrations-page">
    <header class="integrations-header"><RouterLink to="/settings">Settings</RouterLink><span aria-hidden="true">/</span><span>Integrations</span><RouterLink to="/settings/integrations/sms">SMS</RouterLink><RouterLink to="/settings/integrations/schoolpay">SchoolPay</RouterLink></header>
    <section class="integrations-content">
      <template v-if="!provider">
        <p class="eyebrow">Connections</p><h1>Integrations</h1><p>School connections start in simulation or manual mode. Live connections stay off until an administrator completes the safety checks.</p>
        <div class="integration-cards"><RouterLink to="/settings/integrations/sms"><strong>SMS messaging</strong><span>Templates, cost estimate, test SMS and delivery outbox.</span><b>Open SMS settings →</b></RouterLink><RouterLink to="/settings/integrations/schoolpay"><strong>SchoolPay</strong><span>Provider connection settings and read-only staged transactions.</span><b>Open SchoolPay settings →</b></RouterLink></div>
      </template>
      <template v-else>
        <p class="eyebrow">Integrations</p><h1>{{ labels[provider] || 'Integration settings' }}</h1>
        <p class="status-pill" :data-state="status.status">{{ status.status === 'live' ? 'Live' : status.status === 'simulation' ? 'Simulation' : 'Manual' }}</p>
        <p v-if="error" class="message error" role="alert">{{ error }}</p><p v-if="notice" class="message success" role="status">{{ notice }}</p>
        <section class="integration-card">
          <template v-if="provider === 'sms'">
            <details class="settings-details"><summary>Connection, templates and test settings</summary>
            <p>Messages are held in the outbox while live SMS is off. The “Test SMS” button is an explicit provider test to the administrator’s saved phone.</p>
            <label><input v-model="group.enabled" type="checkbox"> Enable the SMS workspace</label>
            <label>Provider<select v-model="group.provider"><option value="africas_talking">Africa’s Talking</option></select></label>
            <label>Account environment<select v-model="group.environment"><option value="sandbox">Sandbox</option><option value="production">Production</option></select></label>
            <label>Sender ID<input v-model="group.sender_id" maxlength="11"><small>Sender IDs must be registered with mobile operators. KORENGSS is the suggested name.</small></label>
            <label>Provider username<input v-model="apiUsername" autocomplete="off" placeholder="Leave blank to keep saved username"><small>{{ status.username?.configured ? 'Saved' : 'Not set' }}</small></label>
            <label>API key<input v-model="apiKey" type="password" autocomplete="new-password" placeholder="Leave blank to keep saved key"><small>{{ status.api_key?.configured ? 'Saved and hidden' : 'Not set' }}</small></label>
            <label>Delivery-report secret<input v-model="deliverySecret" type="password" autocomplete="new-password" placeholder="Leave blank to keep saved secret"><small>{{ status.delivery_report_secret?.configured ? 'Saved and hidden' : 'Not set' }}</small></label>
            <label>Delivery-report URL<input v-model="group.callback_url" type="url" placeholder="https://school.example/api/v1/sms/delivery-report"></label>
            <div class="paired"><label>Quiet hours start<input v-model="group.quiet_hours.start" type="time"></label><label>Quiet hours end<input v-model="group.quiet_hours.end" type="time"></label></div>
            <div class="paired"><label>Price per segment (UGX)<input v-model.number="group.price_per_sms_ugx" type="number" min="0"></label><label>Daily send limit<input v-model.number="group.daily_cap" type="number" min="1" max="10000"></label></div>
            <label>Opt-out numbers (one per line)<textarea v-model="optOutText" rows="3" placeholder="+256700000000"></textarea><small>Numbers listed here will be excluded from all sends.</small></label>
            <h3>Message templates and event switches</h3><p>Placeholders: <code>&#123;&#123;student.name&#125;&#125;</code>, <code>&#123;&#123;balance&#125;&#125;</code>, <code>&#123;&#123;school.name&#125;&#125;</code>. Do not put full marks or sensitive details in a text.</p>
            <article v-for="(template,index) in templateDraft" :key="template.event" class="outbox-row"><label>{{ template.name }}<input v-model="template.text" maxlength="1000"></label><label><input v-model="template.enabled" type="checkbox"> Allow this event template</label><small>Estimate: {{ Math.max(1, template.text?.length > 160 ? Math.ceil(template.text.length / 153) : 1) }} segment(s)</small><button v-if="templateDraft.length > 1" class="secondary" @click="templateDraft.splice(index,1)">Remove template</button></article>
            <button class="secondary" @click="templateDraft.push({event:'general_notice',name:'New message template',text:'{{school.name}}: ',enabled:true})">Add template</button>
            <button :disabled="busy || !isAdmin" @click="save">Save SMS settings</button>
            <h3>Test the connection</h3><p>A test is sent only to the administrator’s saved phone number.</p>
            <label>Administrator phone<input v-model="recipient" type="tel" autocomplete="tel"></label><label>Test message<textarea v-model="testMessage" maxlength="160" rows="2"></textarea></label>
            <button class="secondary" :disabled="busy || !isAdmin || !group.enabled" @click="testConnection">Send test SMS</button>
            <p>Last successful test: {{ status.last_test_at || 'Not tested' }}</p>
            <button v-if="status.live_enabled" class="secondary" :disabled="busy" @click="loadBalance">Check provider balance</button><p v-if="providerBalance" role="status">{{ providerBalance }}</p>
            </details>
          </template>
          <template v-else-if="provider === 'schoolpay'">
            <p>Provider transactions are staged for review only. No fees ledger entries are created in this phase.</p>
            <label>SchoolPay school code<input v-model="group.school_code" autocomplete="off"></label>
            <label>API password<input v-model="schoolPayPassword" type="password" autocomplete="new-password" placeholder="Leave blank to keep saved password"><small>{{ status.api_password?.configured ? 'Saved and hidden' : 'Not set' }}</small></label>
            <label>Base URL<input v-model="group.base_url" type="url"></label>
            <div class="paired"><label>Sync interval (minutes)<input v-model.number="group.sync_interval_minutes" type="number" min="5" max="1440"></label><label>Look-back (days)<input v-model.number="group.look_back_days" type="number" min="1" max="31"></label></div>
            <button :disabled="busy || !isAdmin" @click="save">Save SchoolPay settings</button><button class="secondary" :disabled="busy || !isAdmin" @click="testConnection">Test connection</button>
            <p>Last successful test: {{ status.last_test_at || 'Not tested' }}</p>
            <p role="status">{{ status.readiness?.recent_backup ? 'A recent backup was found.' : 'No recent backup was found. Run the school backup before approving live sync.' }}</p>
          </template>
        </section>
        <section v-if="isAdmin" class="integration-card safety-card"><h2>Live connection safety checks</h2><p>Complete every check and type the confirmation phrase. Turning live on can contact the provider; turning it off stops future provider calls.</p>
          <label v-for="[key,label] in activeChecks" :key="key" class="check"><input v-model="readiness[key]" type="checkbox">{{ label }}</label>
          <label>Administrator password<input v-model="adminPassword" type="password" autocomplete="current-password"></label>
          <label>Type {{ provider === 'sms' ? 'ENABLE LIVE SMS' : 'ENABLE LIVE SCHOOLPAY' }}<input v-model="confirmation" autocomplete="off"></label>
          <div class="actions"><button :disabled="busy || status.live_enabled" @click="setLive(true)">Turn live on</button><button class="secondary" :disabled="busy || !status.live_enabled" @click="setLive(false)">Turn live off</button></div>
        </section>
        <section v-if="provider === 'sms'" class="integration-card"><h2>Compose a message</h2><p>{{ segmentInfo.encoding }} · {{ segmentInfo.segments }} segment{{ segmentInfo.segments === 1 ? '' : 's' }} · estimated UGX {{ segmentInfo.segments * (group.price_per_sms_ugx || 0) }}</p><label>Recipient in Uganda<input v-model="draftTo" type="tel" placeholder="+2567…"></label><label>Message<textarea v-model="draftMessage" maxlength="2000" rows="4"></textarea></label><button :disabled="!draftTo || !draftMessage" @click="sendMessage">Queue SMS</button><h2>SMS outbox</h2><p v-if="messages.length === 0">No messages are in the outbox yet.</p><article v-for="row in messages" :key="row.id" class="outbox-row"><strong>{{ row.status === 'held_simulation' ? 'Not sent - live SMS is off' : row.status }}</strong><span>{{ row.recipient }} · {{ row.segments }} segment(s)</span><p>{{ row.message }}</p><button v-if="row.status === 'failed'" class="secondary" @click="retry(row)">Retry failed message</button></article></section>
        <section v-else class="integration-card"><h2>Provider transactions</h2><p>Read-only records received from the provider. They do not change fees.</p><p v-if="transactions.length === 0">No provider transactions have been staged.</p><article v-for="row in transactions" :key="row.id" class="outbox-row"><strong>{{ row.provider_receipt_number }}</strong><span>{{ row.student_code || 'No learner code' }} · {{ row.amount_minor }} {{ row.currency }} · {{ row.state }}</span><small>{{ row.provider_paid_at || 'Date not supplied' }}</small></article></section>
      </template>
    </section>
  </main>
</template>

<style scoped>
.integrations-page{min-height:100vh;background:var(--surface-0,#f4f7fa);color:var(--text-primary,#14202b)}.integrations-header{position:sticky;top:0;z-index:2;display:flex;gap:20px;align-items:center;padding:14px max(16px,calc((100vw - 1120px)/2));background:var(--glass,rgba(255,255,255,.9));border-bottom:1px solid var(--border-subtle,#dce4ec)}.integrations-header a{color:var(--brand-navy,#23405f);font-weight:650}.integrations-content{max-width:1120px;margin:auto;padding:32px 20px 100px}.integrations-content h1{font-size:clamp(30px,5vw,42px);margin:4px 0}.eyebrow{color:var(--brand-crimson,#c8203f);font-weight:750}.status-pill{display:inline-flex;padding:7px 12px;border-radius:999px;background:#fff2d4;color:#674c00;font-weight:700;text-transform:capitalize}.status-pill[data-state=live]{background:#ddf5e6;color:#14592f}.status-pill[data-state=manual]{background:#e8eef4;color:#23405f}.integration-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:16px;margin-top:24px}.integration-cards a,.integration-card{display:grid;gap:14px;padding:22px;border-radius:20px;background:var(--surface-1,#fff);box-shadow:var(--shadow-md,0 6px 24px #23405f12);color:inherit;text-decoration:none;margin:18px 0}.integration-cards a span,.integration-card p,.integration-card small{color:var(--text-secondary,#5b6b7a)}.integration-cards a b{color:var(--brand-navy,#23405f)}.integration-card h2,.integration-card h3{margin:2px 0}.integration-card label{display:grid;gap:7px;font-weight:650}.integration-card label input:not([type=checkbox]),.integration-card label textarea,.integration-card label select{width:100%;box-sizing:border-box;min-height:44px;padding:10px 12px;border:1px solid var(--border-strong,#aab6c2);border-radius:10px;background:var(--surface-1,#fff);color:inherit;font:inherit}.integration-card input[type=checkbox]{width:20px;height:20px;accent-color:var(--brand-crimson,#c8203f)}.paired{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.integration-card button{min-height:44px;padding:10px 16px;border:0;border-radius:12px;background:linear-gradient(120deg,var(--brand-crimson,#c8203f),#df5c53);color:#fff;font-weight:750;cursor:pointer}.integration-card button.secondary{background:var(--surface-2,#eef3f7);color:var(--brand-navy,#23405f);border:1px solid var(--border-strong,#aab6c2)}.integration-card button:disabled{opacity:.5;cursor:not-allowed}.check{display:flex!important;grid-template-columns:24px 1fr;align-items:center}.actions{display:flex;gap:10px;flex-wrap:wrap}.message{padding:12px 16px;border-radius:12px}.message.error{background:#fce8e9;color:#8d1d30}.message.success{background:#e3f4e9;color:#185b2e}.outbox-row{display:grid;gap:6px;padding:14px 0;border-top:1px solid var(--border-subtle,#dce4ec)}.outbox-row p{margin:0;white-space:pre-wrap;overflow-wrap:anywhere}@media(max-width:600px){.integrations-header{gap:12px;overflow-x:auto;white-space:nowrap}.integrations-content{padding:24px 14px 100px}.paired{grid-template-columns:1fr}.integration-card{padding:17px;border-radius:16px}}:root[data-theme=dark] .integrations-header{background:var(--glass,rgba(19,38,58,.9))}:root[data-theme=dark] .status-pill{background:#3d3927;color:#f6d36a}:root[data-theme=dark] .status-pill[data-state=live]{background:#173a2a;color:#7cdda0}:root[data-theme=high-contrast] .integration-card,:root[data-theme=high-contrast] .integration-cards a{border:2px solid currentColor;box-shadow:none}
 .settings-details{display:grid;gap:14px}.settings-details summary{cursor:pointer;font-weight:750;color:var(--brand-navy,#23405f);padding:10px 0}
</style>
