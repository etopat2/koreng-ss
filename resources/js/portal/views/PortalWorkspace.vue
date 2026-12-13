<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { useConnectivityStore } from '../core/connectivity'
import { useSyncStore } from '../core/sync-store'
import { SyncBadge } from '../ui'

const route = useRoute()
const connectivity = useConnectivityStore()
const sync = useSyncStore()
const title = computed(() => route.path.startsWith('/news') ? 'News' : route.path.startsWith('/notices') ? 'Notices' : route.path.startsWith('/website') ? 'Website' : 'Sync Centre')
</script>

<template>
  <main class="workspace">
    <header class="workspace-header">
      <RouterLink class="workspace-brand" to="/">Koreng SS</RouterLink>
      <nav aria-label="School tools"><RouterLink to="/news">News</RouterLink><RouterLink to="/notices">Notices</RouterLink><RouterLink to="/website">Website</RouterLink><RouterLink to="/sync">Sync Centre</RouterLink></nav>
      <RouterLink class="workspace-sync-link" to="/sync" aria-label="Open Sync Centre"><SyncBadge :state="sync.snapshot.value.state" :count="sync.snapshot.value.state === 'attention' ? sync.snapshot.value.needsHelp : sync.snapshot.value.waiting" :time="sync.snapshot.value.lastSynced ? new Date(sync.snapshot.value.lastSynced).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : undefined" /></RouterLink>
    </header>
    <div v-if="connectivity.state !== 'online'" class="workspace-offline" role="status">You are offline. Your work is saved on this device.</div>
    <section class="workspace-content"><p class="portal-eyebrow">Unity Fosters Change</p><h1>{{ title }}</h1><slot /></section>
    <nav class="workspace-mobile-nav" aria-label="School tools"><RouterLink to="/news">News</RouterLink><RouterLink to="/website">Website</RouterLink><RouterLink to="/sync">Sync</RouterLink></nav>
  </main>
</template>

<style scoped>
.workspace{min-height:100vh;background:var(--kss-mist,#F4F7FA);color:var(--kss-ink,#15293F)}.workspace-header{min-height:64px;display:flex;align-items:center;gap:28px;padding:8px max(20px,calc((100vw - 1180px)/2));background:white;border-bottom:1px solid #dce3e9}.workspace-brand{font-weight:750;font-size:18px;color:#15293f;text-decoration:none}.workspace-header nav{display:flex;gap:8px;flex:1}.workspace-header nav a,.workspace-mobile-nav a{padding:10px 12px;color:#23405f;text-decoration:none;border-radius:8px}.workspace-header nav a.router-link-active,.workspace-mobile-nav a.router-link-active{background:#e8edf2;color:#15293f;font-weight:700}.workspace-sync-link{text-decoration:none}.workspace-offline{padding:10px 18px;background:#fff1d1;color:#735000;text-align:center}.workspace-content{max-width:1120px;margin:auto;padding:28px 24px 100px}.workspace-content h1{margin:4px 0 10px;font-size:30px}.workspace-mobile-nav{display:none}@media(max-width:767px){.workspace-header{min-height:56px;padding:6px 12px;gap:8px;justify-content:space-between}.workspace-header nav{display:none}.workspace-sync-link{margin-left:auto}.workspace-content{padding:20px 16px 90px}.workspace-content h1{font-size:25px}.workspace-mobile-nav{position:fixed;z-index:5;bottom:0;left:0;right:0;display:flex;justify-content:space-around;padding:7px;background:white;border-top:1px solid #dce3e9}.workspace-mobile-nav a{min-width:70px;text-align:center}}
</style>
