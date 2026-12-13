<script setup lang="ts">
import { onBeforeUnmount, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { notices } from '../../core/sync/repository'
import type { SyncRecord } from '../../core/db'
import PortalWorkspace from '../PortalWorkspace.vue'

const rows = ref<SyncRecord[]>([])
const subscription = notices.live().subscribe({ next: value => { rows.value = value.filter(row => !row.deleted_at) }, error: () => { rows.value = [] } })
onBeforeUnmount(() => subscription.unsubscribe())
</script>

<template>
  <PortalWorkspace><div class="notice-actions"><p>Notices saved on this phone will upload when you are online.</p><RouterLink class="kss-button" to="/notices/new">Write a notice</RouterLink></div>
    <section v-if="rows.length" class="notice-list"><article v-for="row in rows" :key="row.id"><span class="notice-status">{{ row._dirty ? 'Waiting to sync' : 'Saved' }}</span><h2>{{ row.data?.title }}</h2><p>{{ row.data?.body }}</p><small v-if="row.data?.starts_at">Starts {{ new Date(String(row.data.starts_at)).toLocaleDateString() }}</small></article></section>
    <section v-else class="notice-empty"><h2>No notices yet</h2><p>Create a notice for staff, students, or parents.</p><RouterLink class="kss-button" to="/notices/new">Write the first notice</RouterLink></section>
  </PortalWorkspace>
</template>

<style scoped>
.notice-actions{display:flex;align-items:center;justify-content:space-between;gap:12px;color:#59697a}.notice-list{display:grid;gap:12px}.notice-list article,.notice-empty{padding:20px;background:white;border-radius:14px;box-shadow:0 1px 2px #23405f0f,0 4px 16px #23405f14}.notice-list h2{margin:8px 0}.notice-list p,.notice-empty p{color:#59697a}.notice-status{font-size:13px;color:#735000}.notice-empty{text-align:center;padding:44px 20px}.kss-button{min-height:44px;display:inline-flex;align-items:center;padding:10px 16px;border-radius:10px;background:#23405f;color:white;text-decoration:none;font-weight:700}@media(max-width:600px){.notice-actions{align-items:flex-start;flex-direction:column}}
</style>
