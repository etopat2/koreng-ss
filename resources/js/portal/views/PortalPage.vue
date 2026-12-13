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
import { PinPad } from '../ui'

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
const pageType = computed(() => String(route.meta.authPage || 'home'))
const crestLogo = computed(() => String((settings.values.brand as Record<string, unknown> | undefined)?.['logo.crest'] || window.kssBrand?.logos.crest || '/brand/koreng-crest.svg'))
const markLogo = computed(() => String((settings.values.brand as Record<string, unknown> | undefined)?.['logo.mark'] || window.kssBrand?.logos.mark || '/brand/koreng-mark.svg'))
const title = computed(() => pageType.value === 'home' ? 'Home' : pageType.value === '403' ? 'You do not have access' : pageType.value === '404' ? 'Page not found' : 'Koreng SS')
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
watch(() => connectivity.state, () => { offlineDismissed.value = false })
watch(haptics, setHapticsEnabled)
onMounted(() => { ['pointerdown', 'keydown', 'touchstart'].forEach(name => window.addEventListener(name, resetIdle, { passive: true })); window.addEventListener('keydown', searchShortcut); window.addEventListener('beforeinstallprompt', installHandler); window.addEventListener('kss-update-ready', updateHandler); window.addEventListener('kss-device-revoked', revokedHandler); resetIdle() })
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
      <section class="portal-main"><header class="portal-topbar"><strong>{{ title }}</strong><form class="portal-search" role="search" @submit.prevent="runSearch"><label class="sr-only" for="portal-search">Search school pages</label><input id="portal-search" ref="searchInput" v-model="searchQuery" type="search" placeholder="Search school pages" autocomplete="off"><span aria-hidden="true">Ctrl K</span></form><span v-if="error" class="portal-search-error" role="status">{{ error }}</span><span class="portal-sync" :data-state="connectivity.state">{{ connectivity.state === 'offline' ? 'Offline' : connectivity.state === 'limited' ? 'Connection limited' : sync.snapshot.value.state === 'syncing' ? 'Syncing' : 'All caught up' }}</span><button class="portal-user-button" aria-label="Account menu" @click="menuOpen = !menuOpen">{{ auth.session?.user.name || 'Account' }} ▾</button><div v-if="menuOpen" class="portal-user-menu"><p>{{ auth.session?.user.name }}</p><label class="portal-theme-label" for="portal-theme">Appearance</label><select id="portal-theme" class="portal-theme-select" :value="theme.preference" @change="theme.setPreference(($event.target as HTMLSelectElement).value as ThemePreference)"><option value="auto">Auto</option><option value="light">Light</option><option value="dark">Dark</option><option value="high-contrast">High contrast</option></select><label class="portal-motion-option"><input v-model="haptics" type="checkbox"> Gentle vibration on confirm</label><button @click="auth.lock(); router.replace('/unlock')">Lock app</button><button @click="signOut">Sign out</button></div></header>
      <div v-if="installEvent" class="portal-offline" role="status">Use Koreng SS like an app.<button @click="installApp">Install app</button><button aria-label="Dismiss install message" @click="installEvent = null">×</button></div><div v-if="updateReady" class="portal-offline" role="status">Update ready, refresh when convenient.<button @click="applyUpdate">Refresh now</button><button aria-label="Dismiss update message" @click="updateReady = false">Later</button></div>
      <div v-if="connectivity.state !== 'online' && !offlineDismissed" class="portal-offline" role="status">{{ connectivity.state === 'offline' ? 'You are offline. Your work is saved on this device.' : 'Your internet connection needs attention. Your work is saved on this device.' }}<button aria-label="Dismiss offline message" @click="offlineDismissed = true">×</button></div>
      <main class="portal-content"><h1>Good {{ new Date().getHours() < 12 ? 'morning' : 'day' }}, {{ auth.session?.user.name?.split(' ')[0] || 'welcome' }}</h1><p class="portal-muted">Your Koreng SS portal is ready. {{ connectivity.state === 'offline' ? 'You can keep using saved information on this device.' : 'Choose a task from your available school tools.' }}</p>
        <section class="portal-summary" aria-label="Account and connection status"><article><span class="portal-summary-icon">✓</span><div><strong>{{ auth.session?.user.roles?.join(', ') || 'School account' }}</strong><p>Your access is active on this device.</p></div></article><article><span class="portal-summary-icon">↻</span><div><strong>{{ sync.snapshot.value.waiting }} items waiting to sync</strong><p>{{ connectivity.state === 'online' ? 'Your connection is ready.' : connectivity.state === 'offline' ? 'They will upload when you are online.' : 'Your connection needs attention before work can upload.' }}</p></div></article></section>
      </main><nav class="portal-bottom-tabs" aria-label="Main navigation"><RouterLink v-for="item in navItems.slice(0, 3)" :key="item.href" :to="item.href">{{ item.label === 'Sync Centre' ? 'Sync' : item.label }}</RouterLink><button :aria-expanded="moreOpen" @click="moreOpen = !moreOpen">More</button><div v-if="moreOpen" class="portal-more-menu"><RouterLink v-for="item in navItems.slice(3)" :key="item.href" :to="item.href" @click="moreOpen = false">{{ item.label }}</RouterLink></div></nav>
    </section>
  </div>
</template>

<style>
@import '../portal.css';
</style>
