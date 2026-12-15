<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { useConnectivityStore } from '../core/connectivity'
import { useSyncStore } from '../core/sync-store'
import { portalDb } from '../core/db'
import type { SyncRecord } from '../core/db'
import { useAuthStore } from '../core/auth'
import { useSettingsStore } from '../core/settings'
import { useThemeStore, type ThemePreference } from '../core/theme'
import { portalNavigation, visibleNavigation } from '../core/navigation'
import { SyncBadge, Breadcrumb } from '../ui'

const route = useRoute()
const router = useRouter()
const connectivity = useConnectivityStore()
const sync = useSyncStore()
const auth = useAuthStore()
const settings = useSettingsStore()
const theme = useThemeStore()
const menuOpen = ref(false)
const paletteOpen = ref(false)
const helpOpen = ref(false)
const query = ref('')
const paletteInput = ref<HTMLInputElement | null>(null)
const records = ref<Array<{ label: string; detail: string; href: string }>>([])
const haptics = ref(false)
const navItems = computed(() => visibleNavigation(portalNavigation, auth.session?.permissions || [], (settings.values.features || {}) as Record<string, unknown>))
const title = computed(() => route.path === '/students/new' ? 'Add learner' : route.path.endsWith('/edit') && route.path.startsWith('/students/') ? 'Edit learner' : route.path.startsWith('/students') ? 'Learners' : route.path.startsWith('/admissions') ? 'Admissions' : route.path.startsWith('/news') ? 'News' : route.path.startsWith('/notices') ? 'Notices' : route.path.includes('/inbox') ? 'Website inbox' : route.path.startsWith('/website') ? 'Website' : 'Sync Centre')
const crumbs = computed(() => [{ label: 'Home', href: '/' }, { label: title.value }])
const actions = [
  { label: 'Write a news story', detail: 'Action · News', href: '/news/new', terms: 'news story write' },
  { label: 'Write a notice', detail: 'Action · Notices', href: '/notices/new', terms: 'notice announcement' },
  { label: 'Open sync centre', detail: 'Action · Sync', href: '/sync', terms: 'sync upload waiting' },
]
const results = computed(() => {
  const term = query.value.trim().toLowerCase()
  const destinations = navItems.value.map(item => ({ label: item.label, detail: 'School page', href: item.href, terms: item.label.toLowerCase() }))
  return [...destinations, ...actions, ...records.value.map(item => ({ ...item, terms: `${item.label} ${item.detail}`.toLowerCase() }))]
    .filter(item => !term || `${item.label} ${item.detail} ${item.terms}`.toLowerCase().includes(term)).slice(0, 12)
})
let searchTimer: number | undefined
const activeResult = ref(0)
async function searchLocalRecords(term: string) {
  if (!term.trim()) { records.value = []; return }
  try {
    const collections = ['news_posts', 'notices'] as const
    const saved = (await Promise.all(collections.map(collection => portalDb.records(collection).toArray()))).flat() as SyncRecord[]
    const needle = term.toLowerCase()
    records.value = saved.filter(record => !record.deleted_at && JSON.stringify(record.data || {}).toLowerCase().includes(needle)).slice(0, 8).map(record => {
      const collection = record.collection
      const label = String(record.data?.title || record.data?.name || 'Untitled school update')
      return { label, detail: `Saved ${collection === 'news_posts' ? 'news story' : 'notice'} · on this phone`, href: collection === 'news_posts' ? `/news/${record.id}/edit` : '/notices' }
    })
  } catch { records.value = [] }
}
watch(query, value => { window.clearTimeout(searchTimer); searchTimer = window.setTimeout(() => void searchLocalRecords(value), 140); activeResult.value = 0 })
async function openPalette() { paletteOpen.value = true; await nextTick(); paletteInput.value?.focus() }
function closePalette() { paletteOpen.value = false; query.value = ''; records.value = [] }
function chooseResult(href: string) { closePalette(); void router.push(href) }
function onKeydown(event: KeyboardEvent) {
  if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') { event.preventDefault(); void openPalette(); return }
  if (paletteOpen.value) {
    if (event.key === 'Escape') closePalette()
    if (event.key === 'ArrowDown') { event.preventDefault(); activeResult.value = Math.min(activeResult.value + 1, results.value.length - 1) }
    if (event.key === 'ArrowUp') { event.preventDefault(); activeResult.value = Math.max(0, activeResult.value - 1) }
    if (event.key === 'Enter' && results.value[activeResult.value]) { event.preventDefault(); chooseResult(results.value[activeResult.value].href) }
    return
  }
  if (event.key === '?' && !['INPUT', 'TEXTAREA'].includes((event.target as HTMLElement).tagName)) helpOpen.value = !helpOpen.value
}
function signOut() { void auth.logout().then(() => router.replace('/login')) }
function saveHaptics() { localStorage.setItem('kss.motion.haptics', String(haptics.value)) }
onMounted(() => {
  haptics.value = localStorage.getItem('kss.motion.haptics') === 'true'
  document.addEventListener('keydown', onKeydown, true)
})
onBeforeUnmount(() => { document.removeEventListener('keydown', onKeydown, true); window.clearTimeout(searchTimer) })
</script>

<template>
  <main class="workspace">
    <header class="workspace-header">
      <RouterLink class="workspace-brand" to="/" aria-label="Koreng SS, Koreng Secondary School home"><img src="/brand/koreng-mark.svg" alt="" width="34" height="34"><span>Koreng SS</span></RouterLink>
      <nav aria-label="School tools"><RouterLink v-for="item in navItems" :key="item.href" :to="item.href">{{ item.label }}</RouterLink></nav>
      <button class="workspace-command-trigger" aria-keyshortcuts="Control+K Meta+K" @click="openPalette"><span>Search pages and school records</span><kbd>Ctrl K</kbd></button>
      <RouterLink class="workspace-sync-link" to="/sync"><SyncBadge :state="sync.snapshot.value.state" :count="sync.snapshot.value.state === 'attention' ? sync.snapshot.value.needsHelp : sync.snapshot.value.waiting" :time="sync.snapshot.value.lastSynced ? new Date(sync.snapshot.value.lastSynced).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : undefined" /></RouterLink>
      <button class="workspace-user-button" :aria-label="`${auth.session?.user.name || 'Account'} ▾ account menu`" :aria-expanded="menuOpen" @click="menuOpen = !menuOpen">{{ auth.session?.user.name || 'Account' }} ▾</button>
      <div v-if="menuOpen" class="workspace-user-menu"><label for="workspace-theme">Appearance</label><select id="workspace-theme" :value="theme.preference" @change="theme.setPreference(($event.target as HTMLSelectElement).value as ThemePreference)"><option value="auto">Auto</option><option value="light">Light</option><option value="dark">Dark</option><option value="high-contrast">High contrast</option></select><label class="workspace-check"><input v-model="haptics" type="checkbox" @change="saveHaptics"> Gentle vibration on confirm</label><button @click="helpOpen = true; menuOpen = false">Help and shortcuts</button><button @click="auth.lock(); router.replace('/unlock')">Lock app</button><button @click="signOut">Sign out</button></div>
    </header>
    <div v-if="connectivity.state !== 'online'" class="workspace-offline" role="status">You are offline. Your work is saved on this device.</div>
    <section class="workspace-content"><Breadcrumb :items="crumbs" /><p class="portal-eyebrow">Unity Fosters Change</p><h1>{{ title }}</h1><slot /></section>
    <nav class="workspace-mobile-nav" aria-label="School tools"><RouterLink v-for="item in navItems.filter(item => ['Home', 'News', 'Notices', 'Sync Centre'].includes(item.label))" :key="item.href" :to="item.href">{{ item.label === 'Sync Centre' ? 'Sync' : item.label }}</RouterLink><button @click="openPalette">Search</button><button aria-label="Help" @click="helpOpen = true">?</button></nav>
    <div v-if="paletteOpen" class="workspace-palette-backdrop" @click.self="closePalette"><section class="workspace-palette" role="dialog" aria-modal="true" aria-label="Search pages and school records"><label for="workspace-palette-input">Search pages, actions and saved school records</label><input id="workspace-palette-input" ref="paletteInput" v-model="query" type="search" placeholder="Try “news” or a learner name"><div v-if="results.length" class="workspace-palette-results" role="listbox"><button v-for="(item,index) in results" :key="`${item.href}-${item.label}`" role="option" :aria-selected="index === activeResult" @click="chooseResult(item.href)"><span>{{ item.label }}</span><small>{{ item.detail }}</small></button></div><p v-else class="workspace-palette-empty">No matching pages or saved records.</p><p class="workspace-palette-hint"><kbd>↑</kbd><kbd>↓</kbd> move <kbd>Enter</kbd> open <kbd>Esc</kbd> close</p></section></div>
    <div v-if="helpOpen" class="workspace-help-backdrop" @click.self="helpOpen = false"><aside class="workspace-help" role="dialog" aria-modal="true" aria-label="Help and keyboard shortcuts"><button class="workspace-help-close" aria-label="Close help" @click="helpOpen = false">×</button><p class="portal-eyebrow">Quick help</p><h2>{{ title }}</h2><p>Your {{ title.toLowerCase() }} work is saved on this device and uploads when you are online.</p><h3>Keyboard shortcuts</h3><p><kbd>Ctrl</kbd> + <kbd>K</kbd> Search pages, actions and saved records</p><p><kbd>?</kbd> Open this help drawer</p><RouterLink to="/sync" @click="helpOpen = false">Check sync status</RouterLink></aside></div>
  </main>
</template>

<style scoped>
.workspace{min-height:100vh;background:var(--surface-0);color:var(--text-primary)}.workspace-header{min-height:68px;display:flex;align-items:center;gap:18px;padding:8px max(20px,calc((100vw - 1280px)/2));background:var(--surface-glass);border-bottom:1px solid var(--glass-border);backdrop-filter:blur(var(--glass-blur)) saturate(140%);position:sticky;top:0;z-index:20}.workspace-brand{display:flex;align-items:center;gap:10px;font:700 18px var(--kss-font-heading);color:var(--text-primary);text-decoration:none}.workspace-header nav{display:flex;gap:4px;flex:1}.workspace-header nav a,.workspace-mobile-nav a,.workspace-mobile-nav button{padding:9px 12px;color:var(--text-secondary);text-decoration:none;border-radius:var(--radius-pill);white-space:nowrap}.workspace-header nav a.router-link-active,.workspace-mobile-nav a.router-link-active{background:var(--surface-2);color:var(--text-primary);font-weight:700;box-shadow:inset 0 -2px var(--kss-gold)}.workspace-command-trigger{display:flex;align-items:center;justify-content:space-between;gap:14px;width:min(270px,22vw);min-height:42px;padding:7px 10px;border:1px solid var(--border-subtle);border-radius:var(--radius-pill);background:var(--surface-1);color:var(--text-secondary);text-align:left;cursor:pointer}.workspace-command-trigger span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.workspace-command-trigger kbd,.workspace-palette kbd,.workspace-help kbd{padding:2px 6px;border:1px solid var(--border-subtle);border-radius:5px;background:var(--surface-2);font:12px var(--kss-font-body);white-space:nowrap}.workspace-sync-link{text-decoration:none}.workspace-user-button{min-height:42px;padding:8px 12px;border:0;border-radius:var(--radius-pill);background:var(--surface-2);color:var(--text-primary);font:inherit;cursor:pointer}.workspace-user-menu{position:absolute;z-index:30;right:max(16px,calc((100vw - 1280px)/2));top:60px;display:grid;gap:8px;width:220px;padding:14px;border:1px solid var(--border-subtle);border-radius:var(--radius-3);background:var(--surface-3);box-shadow:var(--shadow-lg)}.workspace-user-menu>label:not(.workspace-check){font-size:13px;font-weight:700;color:var(--text-secondary)}.workspace-user-menu select{min-height:40px;padding:6px 10px;border:1px solid var(--border-subtle);border-radius:var(--radius-2);background:var(--surface-1);color:var(--text-primary);font:inherit}.workspace-user-menu button{min-height:40px;padding:8px 10px;border:0;border-radius:var(--radius-1);background:transparent;color:var(--text-primary);text-align:left;font:inherit;cursor:pointer}.workspace-user-menu button:hover{background:var(--surface-2)}.workspace-check{display:flex;align-items:center;gap:8px;font-size:13px}.workspace-offline{padding:10px 18px;background:var(--kss-gold-tint);color:var(--kss-gold-text);text-align:center}.workspace-content{max-width:1280px;margin:auto;padding:28px 24px 100px}.workspace-content h1{margin:4px 0 10px;color:var(--text-primary);font:700 var(--type-h1)/1.2 var(--kss-font-heading)}.workspace-mobile-nav{display:none}.workspace-palette-backdrop,.workspace-help-backdrop{position:fixed;z-index:100;inset:0;display:grid;place-items:start center;padding:12vh 16px 16px;background:rgb(4 16 27 / 54%)}.workspace-palette{width:min(620px,100%);overflow:hidden;border:1px solid var(--glass-border);border-radius:var(--radius-4);background:var(--surface-3);box-shadow:var(--shadow-lg);padding:20px}.workspace-palette>label{display:block;margin-bottom:10px;font-weight:700}.workspace-palette>input{width:100%;min-height:52px;padding:12px 14px;border:1px solid var(--border-subtle);border-radius:var(--radius-2);background:var(--surface-1);color:var(--text-primary);font:inherit}.workspace-palette-results{display:grid;gap:4px;max-height:52vh;overflow:auto;margin:12px -8px}.workspace-palette-results button{display:grid;gap:2px;padding:10px 12px;border:0;border-radius:var(--radius-2);background:transparent;color:var(--text-primary);text-align:left;font:inherit;cursor:pointer}.workspace-palette-results button[aria-selected=true],.workspace-palette-results button:hover{background:var(--surface-2)}.workspace-palette-results small,.workspace-palette-empty,.workspace-palette-hint{color:var(--text-secondary)}.workspace-palette-hint{display:flex;align-items:center;gap:6px;margin:10px 0 0;font-size:12px}.workspace-help-backdrop{place-items:stretch end;padding:0}.workspace-help{position:relative;width:min(420px,100%);height:100%;padding:28px;background:var(--surface-1);color:var(--text-primary);box-shadow:var(--shadow-lg);overflow:auto}.workspace-help h2{font:700 var(--type-h2)/1.2 var(--kss-font-heading)}.workspace-help-close{position:absolute;right:18px;top:14px;width:44px;height:44px;border:0;border-radius:50%;background:var(--surface-2);color:var(--text-primary);font-size:24px;cursor:pointer}
@media(max-width:1023px){.workspace-header{gap:8px;padding:8px 16px}.workspace-header nav{display:none}.workspace-command-trigger{width:auto;flex:1}}
@media(max-width:767px){.workspace-header{min-height:56px;padding:6px 12px;gap:8px;justify-content:space-between}.workspace-brand span{display:none}.workspace-command-trigger{min-width:0;max-width:180px;padding:6px 10px}.workspace-command-trigger span{font-size:12px}.workspace-command-trigger kbd{display:none}.workspace-user-button{font-size:0;width:42px}.workspace-user-button:after{content:'•••';font-size:15px}.workspace-content{padding:20px 16px 90px}.workspace-content h1{font-size:var(--type-h2)}.workspace-mobile-nav{position:fixed;z-index:40;bottom:10px;left:12px;right:12px;display:flex;justify-content:space-around;align-items:center;padding:6px;border:1px solid var(--glass-border);border-radius:var(--radius-pill);background:var(--surface-glass);box-shadow:var(--shadow-lg),var(--glass-highlight);backdrop-filter:blur(var(--glass-blur)) saturate(140%)}.workspace-mobile-nav a,.workspace-mobile-nav button{display:grid;place-items:center;min-height:44px;min-width:50px;border:0;background:transparent;font:inherit}.workspace-mobile-nav button{color:var(--text-secondary)}.workspace-user-menu{right:10px;top:52px}}
@supports not (backdrop-filter:blur(1px)){.workspace-header,.workspace-mobile-nav{background:var(--surface-1)}}
@media(prefers-reduced-motion:reduce),(prefers-reduced-data:reduce){.workspace-header,.workspace-mobile-nav,.workspace-help{backdrop-filter:none}}
</style>
