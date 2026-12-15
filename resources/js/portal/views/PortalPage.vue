<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../core/auth'
import { useConnectivityStore } from '../core/connectivity'
import { useSyncStore } from '../core/sync-store'
import { useSettingsStore } from '../core/settings'
import { useThemeStore, type ThemePreference } from '../core/theme'
import { hapticsEnabled, setHapticsEnabled, triggerHaptic } from '../core/motion'
import { portalNavigation, visibleNavigation } from '../core/navigation'
import { BentoCard, BentoGrid, EmptyState, PinPad, RadialProgress, Timeline } from '../ui'
import { portalDb, type SyncRecord } from '../core/db'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const connectivity = useConnectivityStore()
const sync = useSyncStore()
const settings = useSettingsStore()
const theme = useThemeStore()
const haptics = ref(hapticsEnabled())
const formLogin = ref('')
const password = ref('')
const deviceName = ref('This device')
const showPassword = ref(false)
const pin = ref('')
const pinAgain = ref('')
const error = ref('')
const busy = ref(false)
const offlineDismissed = ref(false)
const menuOpen = ref(false)
const moreOpen = ref(false)
const searchQuery = ref('')
const searchInput = ref<HTMLInputElement | null>(null)
const installEvent = ref<Event | null>(null)
const updateReady = ref(false)
const revocationPending = computed(() => auth.revocationPending)
const homeAnnouncements = ref<SyncRecord[]>([])
const homeEvents = ref<Array<{ id: string; title: string; date: string; detail: string }>>([])
const termProgress = ref<{ value: number; label: string; detail: string } | null>(null)
const syncBusy = ref(false)
const pageType = computed(() => String(route.meta.authPage || 'home'))
const crestLogo = computed(() => String((settings.values.brand as Record<string, unknown> | undefined)?.['logo.crest'] || window.kssBrand?.logos.crest || '/brand/koreng-crest.svg'))
const markLogo = computed(() => String((settings.values.brand as Record<string, unknown> | undefined)?.['logo.mark'] || window.kssBrand?.logos.mark || '/brand/koreng-mark.svg'))
const title = computed(() => pageType.value === 'home' ? 'Home' : pageType.value === '403' ? 'You do not have access' : pageType.value === '404' ? 'Page not found' : 'Koreng SS')
const greeting = computed(() => { const hour = new Date().getHours(); return hour < 12 ? 'Good morning' : hour < 17 ? 'Good afternoon' : 'Good evening' })
const featuredNavigation = computed(() => navItems.value.filter(item => item.href !== '/').slice(0, 6))
const nextEvents = computed(() => homeEvents.value.filter(event => event.date >= new Date().toISOString().slice(0, 10)).slice(0, 4).map(event => ({ title: event.title, date: event.date, detail: event.detail })))
let idleTimer: number | undefined
const idleMinutes = computed(() => Number((settings.values.security as Record<string, unknown> | undefined)?.idle_lock_minutes || 5))
function resetIdle() {
  window.clearTimeout(idleTimer)
  if (auth.isAuthenticated) idleTimer = window.setTimeout(() => { auth.lock(); void router.replace('/unlock') }, Math.max(1, idleMinutes.value) * 60_000)
}
const installHandler = (event: Event) => { event.preventDefault(); installEvent.value = event }
const updateHandler = () => { updateReady.value = true }
const revokedHandler = () => { menuOpen.value = false; void router.replace('/login') }
const searchShortcut = (event: KeyboardEvent) => { if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') { event.preventDefault(); searchInput.value?.focus() } }
function runSearch() {
  const match = navItems.value.find(item => item.label.toLowerCase().includes(searchQuery.value.trim().toLowerCase()))
  if (match) void router.push(match.href)
  else error.value = 'No matching school page is available for your account.'
}
async function refreshHomeData() {
  try {
    const [yearsCache, termsCache, eventsCache, news, notices] = await Promise.all([
      portalDb.cache.get('settings:calendar:years'), portalDb.cache.get('settings:calendar:terms'), portalDb.cache.get('settings:calendar:events'), portalDb.records('news_posts').toArray(), portalDb.records('notices').toArray(),
    ])
    const years = (Array.isArray(yearsCache?.value) ? yearsCache.value : []) as Record<string, unknown>[]
    const terms = (Array.isArray(termsCache?.value) ? termsCache.value : []) as Record<string, unknown>[]
    const events = (Array.isArray(eventsCache?.value) ? eventsCache.value : []) as Record<string, unknown>[]
    homeEvents.value = events.filter(record => !record.deleted_at).sort((a, b) => String(a.starts_on || '').localeCompare(String(b.starts_on || ''))).map(record => ({ id: String(record.id || ''), title: String(record.name || 'School date'), date: String(record.starts_on || ''), detail: String(record.description || record.kind || '') }))
    homeAnnouncements.value = [...news, ...notices].filter(record => !record.deleted_at && record.data?.status === 'published').sort((a, b) => b.updated_at.localeCompare(a.updated_at)).slice(0, 3)
    const year = years.find(record => !record.deleted_at && record.active === true)
    const activeTerms = terms.filter(record => !record.deleted_at && record.academic_year_id === year?.id).sort((a, b) => Number(a.number || 0) - Number(b.number || 0))
    const today = new Date().toISOString().slice(0, 10)
    const term = activeTerms.find(record => String(record.starts_on || '') <= today && String(record.ends_on || '9999-12-31') >= today)
    const yearStart = String(year?.starts_on || '')
    const yearEnd = String(year?.ends_on || '')
    if (term && year && yearStart && yearEnd) {
      const range = Math.max(1, new Date(yearEnd).getTime() - new Date(yearStart).getTime())
      const passed = Math.max(0, Math.min(range, new Date(today).getTime() - new Date(yearStart).getTime()))
      termProgress.value = { value: Math.round(passed / range * 100), label: String(term.name || 'This term'), detail: `${String(year.name || 'School year')} · ${activeTerms.length} terms` }
    } else termProgress.value = null
  } catch { homeAnnouncements.value = []; homeEvents.value = []; termProgress.value = null }
}
async function syncHome() {
  syncBusy.value = true
  try { await sync.syncNow(); await refreshHomeData() } finally { syncBusy.value = false }
}
watch(() => connectivity.state, () => { offlineDismissed.value = false })
watch(haptics, setHapticsEnabled)
onMounted(() => { ['pointerdown', 'keydown', 'touchstart'].forEach(name => window.addEventListener(name, resetIdle, { passive: true })); window.addEventListener('keydown', searchShortcut); window.addEventListener('beforeinstallprompt', installHandler); window.addEventListener('kss-update-ready', updateHandler); window.addEventListener('kss-device-revoked', revokedHandler); resetIdle(); if (pageType.value === 'home') void refreshHomeData() })
onBeforeUnmount(() => { ['pointerdown', 'keydown', 'touchstart'].forEach(name => window.removeEventListener(name, resetIdle)); window.removeEventListener('keydown', searchShortcut); window.removeEventListener('beforeinstallprompt', installHandler); window.removeEventListener('kss-update-ready', updateHandler); window.removeEventListener('kss-device-revoked', revokedHandler); window.clearTimeout(idleTimer); sync.dispose() })
async function submitLogin() {
  busy.value = true; error.value = ''
  try { await auth.login(formLogin.value, password.value, deviceName.value); await router.replace('/setup-pin') }
  catch (e) { error.value = e instanceof Error ? e.message : 'We could not sign you in. Try again.' }
  finally { busy.value = false }
}
async function submitPin() {
  error.value = ''; busy.value = true
  try {
    if (pageType.value === 'setup-pin') {
      if (pin.value !== pinAgain.value) { error.value = 'The PINs do not match. Please enter them again.'; return }
      await auth.setPin(pin.value); await router.replace('/')
    } else if (await auth.unlock(pin.value)) { triggerHaptic(); await router.replace('/') }
    else { error.value = auth.message; pin.value = '' }
  } catch (e) { error.value = e instanceof Error ? e.message : 'Please try again.' }
  finally { busy.value = false }
}
async function signOut() {
  if (sync.snapshot.value.waiting > 0 && !window.confirm('Some work is waiting to sync. Try again later, or sign out and leave it on this device?')) return
  await auth.logout(); await router.replace('/login')
}
const navItems = computed(() => visibleNavigation(portalNavigation, auth.session?.permissions || [], (settings.values.features || {}) as Record<string, unknown>))
function copySupport() { void navigator.clipboard?.writeText(`Koreng SS support details: ${location.href}`) }
async function installApp() { const prompt = installEvent.value as (Event & { prompt?: () => Promise<void> }) | null; await prompt?.prompt?.(); installEvent.value = null }
async function applyUpdate() {
  const registration = await navigator.serviceWorker?.getRegistration('/')
  if (!registration?.waiting) return
  navigator.serviceWorker.addEventListener('controllerchange', () => window.location.reload(), { once: true })
  registration.waiting.postMessage({ type: 'SKIP_WAITING' })
}
async function eraseRevokedDevice() { await auth.confirmRevocationWipe(); await router.replace('/login') }
</script>

<template>
  <main v-if="pageType === 'login'" class="portal-auth-page">
    <section class="portal-auth-card" aria-labelledby="login-title">
      <img class="portal-crest" :src="crestLogo" alt="Koreng Secondary School crest">
      <p class="portal-eyebrow">Unity Fosters Change</p><h1 id="login-title">Welcome to Koreng SS</h1>
      <p class="portal-muted">Sign in to continue. Your school work is ready when the internet is not.</p>
      <form @submit.prevent="submitLogin">
        <label for="login-name">Username or phone number</label><input id="login-name" v-model="formLogin" autocomplete="username" required class="portal-input">
        <label for="login-password">Password</label><div class="password-row"><input id="login-password" v-model="password" :type="showPassword ? 'text' : 'password'" autocomplete="current-password" required class="portal-input"><button type="button" class="text-button" @click="showPassword = !showPassword">{{ showPassword ? 'Hide' : 'Show' }}</button></div>
        <label for="device-name">Name this device</label><input id="device-name" v-model="deviceName" autocomplete="off" class="portal-input">
        <p v-if="error" class="portal-error" role="alert">{{ error }}</p><button class="portal-primary" :disabled="busy">{{ busy ? 'Signing in…' : 'Sign in' }}</button>
      </form>
      <p v-if="connectivity.state !== 'online'" class="portal-notice">You need an internet connection for password sign-in.</p>
    </section>
  </main>
  <div v-if="revocationPending" class="portal-revocation-backdrop">
    <section class="portal-revocation-card" role="alertdialog" aria-modal="true" aria-labelledby="revocation-title">
      <h2 id="revocation-title">This device has been signed out</h2>
      <p>We tried to send pending work before signing out. Anything still waiting stays on this phone until you erase it.</p>
      <button class="portal-primary" @click="eraseRevokedDevice">Erase school data from this phone</button>
    </section>
  </div>
  <main v-else-if="pageType === 'setup-pin' || pageType === 'unlock'" class="portal-auth-page">
    <section class="portal-auth-card" aria-labelledby="pin-title">
      <img class="portal-crest" :src="crestLogo" alt="Koreng Secondary School crest">
      <h1 id="pin-title">{{ pageType === 'setup-pin' ? 'Set your device PIN' : 'Unlock Koreng SS' }}</h1>
      <p class="portal-muted">{{ pageType === 'setup-pin' ? 'Use 4 to 6 digits. This PIN protects your saved sign-in on this device.' : 'Enter your PIN to open your school account offline.' }}</p>
      <form @submit.prevent="submitPin"><label for="pin-entry">{{ pageType === 'setup-pin' ? 'New PIN' : 'Device PIN' }}</label><input id="pin-entry" v-model="pin" inputmode="numeric" autocomplete="off" pattern="[0-9]*" maxlength="6" required class="portal-input" type="password">
        <template v-if="pageType === 'setup-pin'"><label for="pin-confirm">Enter the PIN again</label><input id="pin-confirm" v-model="pinAgain" inputmode="numeric" maxlength="6" required class="portal-input" type="password"></template>
        <PinPad v-model="pin" :length="6" @submit="submitPin"/><p v-if="error || auth.message" class="portal-error" role="alert">{{ error || auth.message }}</p><button class="portal-primary" :disabled="busy">{{ pageType === 'setup-pin' ? 'Save PIN' : 'Unlock' }}</button>
      </form><button v-if="auth.requiresOnlineLogin" class="text-button" @click="router.replace('/login')">Sign in with password</button>
    </section>
  </main>
  <main v-else-if="pageType !== 'home'" class="portal-error-page"><h1>{{ title }}</h1><p>{{ pageType === '403' ? 'Your account does not have permission to open this page.' : pageType === '404' ? 'We could not find that page.' : 'Something went wrong. Please try again.' }}</p><button class="portal-primary" @click="router.replace('/')">Go to home</button><button class="text-button" @click="copySupport">Copy details for support</button></main>
  <div v-else class="portal-layout">
    <aside class="portal-sidebar"><img :src="markLogo" alt="" width="38"><span class="portal-sidebar-name">Koreng SS</span><nav aria-label="Main navigation"><RouterLink v-for="item in navItems" :key="item.label" :to="item.href">{{ item.label }}</RouterLink></nav><div class="portal-sidebar-bottom">Unity Fosters Change</div></aside>
      <section class="portal-main"><header class="portal-topbar"><strong>{{ title }}</strong><form class="portal-search" role="search" @submit.prevent="runSearch"><label class="sr-only" for="portal-search">Search school pages</label><input id="portal-search" ref="searchInput" v-model="searchQuery" type="search" placeholder="Search school pages" autocomplete="off"><span aria-hidden="true">Ctrl K</span></form><span v-if="error" class="portal-search-error" role="status">{{ error }}</span><span class="portal-sync" :data-state="connectivity.state">{{ connectivity.state === 'offline' ? 'Offline' : connectivity.state === 'limited' ? 'Connection limited' : sync.snapshot.value.state === 'syncing' ? 'Syncing' : 'All caught up' }}</span><button class="portal-user-button" :aria-label="`${auth.session?.user.name || 'Account'} account menu`" @click="menuOpen = !menuOpen">{{ auth.session?.user.name || 'Account' }} ▾</button><div v-if="menuOpen" class="portal-user-menu"><p>{{ auth.session?.user.name }}</p><label class="portal-theme-label" for="portal-theme">Appearance</label><select id="portal-theme" class="portal-theme-select" :value="theme.preference" @change="theme.setPreference(($event.target as HTMLSelectElement).value as ThemePreference)"><option value="auto">Auto</option><option value="light">Light</option><option value="dark">Dark</option><option value="high-contrast">High contrast</option></select><label class="portal-motion-option"><input v-model="haptics" type="checkbox"> Gentle vibration on confirm</label><button @click="auth.lock(); router.replace('/unlock')">Lock app</button><button @click="signOut">Sign out</button></div></header>
      <div v-if="installEvent" class="portal-offline" role="status">Use Koreng SS like an app.<button @click="installApp">Install app</button><button aria-label="Dismiss install message" @click="installEvent = null">×</button></div><div v-if="updateReady" class="portal-offline" role="status">Update ready, refresh when convenient.<button @click="applyUpdate">Refresh now</button><button aria-label="Dismiss update message" @click="updateReady = false">Later</button></div>
      <div v-if="connectivity.state !== 'online' && !offlineDismissed" class="portal-offline" role="status">{{ connectivity.state === 'offline' ? 'You are offline. Your work is saved on this device.' : 'Your internet connection needs attention. Your work is saved on this device.' }}<button aria-label="Dismiss offline message" @click="offlineDismissed = true">×</button></div>
      <main class="portal-content">
        <header class="portal-greeting"><div><p class="portal-eyebrow">Today at Koreng</p><h1>{{ greeting }}, {{ auth.session?.user.name?.split(' ')[0] || 'welcome' }}</h1><p class="portal-muted">{{ connectivity.state === 'offline' ? 'Your school work is saved on this phone and ready offline.' : 'Your school day at a glance.' }}</p></div><span class="portal-role-pill">{{ auth.session?.user.roles?.[0] || 'School account' }}</span></header>
        <BentoGrid class="portal-today-grid">
          <BentoCard class="portal-today-intro" :span="2"><span class="portal-card-kicker">Your school day</span><h2>Everything important, together.</h2><p>Pick up where you left off. Changes save on this device and upload when you are online.</p><div class="portal-today-shortcuts"><RouterLink v-for="item in featuredNavigation.slice(0, 3)" :key="item.href" :to="item.href">{{ item.label }} <span aria-hidden="true">→</span></RouterLink></div></BentoCard>
          <BentoCard class="portal-term-card"><span class="portal-card-kicker">School term</span><RadialProgress v-if="termProgress" :value="termProgress.value" :label="termProgress.label" :detail="termProgress.detail"/><div v-else class="portal-term-empty"><p>Term dates are not set yet.</p><RouterLink v-if="navItems.some(item => item.href === '/settings')" to="/settings/calendar">Add dates in Settings</RouterLink><span v-else>Ask a school administrator to add dates.</span></div></BentoCard>
          <BentoCard class="portal-sync-card"><div class="portal-sync-card-head"><span class="portal-card-kicker">Sync status</span><span class="portal-sync-dot" :data-state="connectivity.state" aria-hidden="true"></span></div><strong class="portal-sync-count">{{ sync.snapshot.value.waiting }}</strong><p>{{ sync.snapshot.value.waiting === 1 ? 'item waiting to upload' : 'items waiting to upload' }}</p><small>{{ sync.snapshot.value.lastSynced ? `Last checked ${new Date(sync.snapshot.value.lastSynced).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}` : 'No sync check yet' }}</small><button class="portal-sync-now" :disabled="syncBusy || connectivity.state !== 'online'" @click="syncHome">{{ syncBusy ? 'Checking…' : connectivity.state === 'online' ? 'Sync now' : 'Ready when online' }}</button></BentoCard>
          <BentoCard class="portal-next-card"><span class="portal-card-kicker">Next up</span><Timeline v-if="nextEvents.length" :items="nextEvents" label="Upcoming school dates"/><EmptyState v-else title="No dates coming up"/></BentoCard>
          <BentoCard class="portal-role-card" :span="2"><span class="portal-card-kicker">Your tools</span><div v-if="featuredNavigation.length" class="portal-role-tiles"><RouterLink v-for="item in featuredNavigation" :key="item.href" :to="item.href"><span class="portal-tile-mark" aria-hidden="true">{{ item.label.slice(0,1) }}</span><strong>{{ item.label }}</strong><span>Open tool →</span></RouterLink></div><EmptyState v-else title="Your school tools are being set up"/></BentoCard>
          <BentoCard class="portal-announcements-card"><span class="portal-card-kicker">School updates</span><div v-if="homeAnnouncements.length" class="portal-announcements"><RouterLink v-for="item in homeAnnouncements" :key="item.id" :to="item.collection === 'news_posts' ? '/news' : '/notices'"><strong>{{ item.data?.title || item.data?.name || 'School update' }}</strong><small>{{ item.collection === 'news_posts' ? 'News' : 'Notice' }}</small></RouterLink></div><EmptyState v-else title="No new school updates"/></BentoCard>
          <BentoCard class="portal-offline-coach"><span class="portal-card-kicker">{{ connectivity.state === 'offline' ? 'Offline ready' : 'Stay ready' }}</span><h2>{{ connectivity.state === 'offline' ? 'You can keep working.' : 'Take Koreng SS with you.' }}</h2><p>{{ connectivity.state === 'offline' ? 'Your saved school information is available on this device.' : 'Install the app for a quick launch and offline access.' }}</p><button v-if="installEvent" @click="installApp">Install app</button><small v-else>School work saves here first, then uploads when you are online.</small></BentoCard>
        </BentoGrid>
      </main><nav class="portal-bottom-tabs" aria-label="Main navigation"><RouterLink v-for="item in navItems.slice(0, 3)" :key="item.href" :to="item.href">{{ item.label === 'Sync Centre' ? 'Sync' : item.label }}</RouterLink><button :aria-expanded="moreOpen" @click="moreOpen = !moreOpen">More</button><div v-if="moreOpen" class="portal-more-menu"><RouterLink v-for="item in navItems.slice(3)" :key="item.href" :to="item.href" @click="moreOpen = false">{{ item.label }}</RouterLink></div></nav>
    </section>
  </div>
</template>

<style>
@import '../portal.css';
.portal-revocation-backdrop{position:fixed;inset:0;z-index:1000;display:grid;place-items:center;padding:20px;background:#0c1826b8}.portal-revocation-card{width:min(100%,480px);display:grid;gap:14px;padding:24px;border-radius:24px;background:var(--surface-1,#fff);color:var(--text-primary,#14202b);box-shadow:0 24px 80px #0004}.portal-revocation-card h2,.portal-revocation-card p{margin:0}
</style>
