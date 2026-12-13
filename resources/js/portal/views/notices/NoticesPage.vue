<script setup lang="ts">
import { onBeforeUnmount, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { notices } from '../../core/sync/repository'
import type { SyncRecord } from '../../core/db'
import PortalWorkspace from '../PortalWorkspace.vue'

const rows = ref<SyncRecord[]>([])
const message = ref('')
const subscription = notices.live().subscribe({ next: value => { rows.value = value.filter(row => !row.deleted_at) }, error: () => { rows.value = [] } })
onBeforeUnmount(() => subscription.unsubscribe())
async function deleteNotice(id: string) {
  if (!window.confirm('Delete this notice from this device and sync the change when you are online?')) return
  try { await notices.delete(id); message.value = 'Notice deleted on this phone. The change will sync when you are online.' }
  catch { message.value = 'We could not delete this notice. Please try again.' }
}
</script>

<template>
  <PortalWorkspace><div class="notice-actions"><p>Notices saved on this phone will upload when you are online.</p><RouterLink class="kss-button" to="/notices/new">Write a notice</RouterLink></div><p v-if="message" role="status">{{ message }}</p>
    <section v-if="rows.length" class="notice-list"><article v-for="row in rows" :key="row.id"><span class="notice-status">{{ row._dirty ? 'Waiting to sync' : 'Saved' }}</span><h2>{{ row.data?.title }}</h2><p>{{ row.data?.body }}</p><small v-if="row.data?.starts_at">Starts {{ new Date(String(row.data.starts_at)).toLocaleDateString() }}</small><button class="delete-notice" @click="deleteNotice(row.id)">Delete notice</button></article></section>
    <section v-else class="notice-empty"><h2>No notices yet</h2><p>Create a notice for staff, students, or parents.</p><RouterLink class="kss-button" to="/notices/new">Write the first notice</RouterLink></section>
  </PortalWorkspace>
</template>

<style scoped>
.notice-actions{display:flex;align-items:center;justify-content:space-between;gap:12px;color:#59697a}.notice-list{display:grid;gap:12px}.notice-list article,.notice-empty{padding:20px;background:white;border-radius:14px;box-shadow:0 1px 2px #23405f0f,0 4px 16px #23405f14}.notice-list h2{margin:8px 0}.notice-list p,.notice-empty p{color:#59697a}.notice-status{font-size:13px;color:#735000}.notice-empty{text-align:center;padding:44px 20px}.kss-button{min-height:44px;display:inline-flex;align-items:center;padding:10px 16px;border-radius:10px;background:#23405f;color:white;text-decoration:none;font-weight:700}.delete-notice{min-height:44px;margin-top:12px;padding:8px 12px;border:1px solid #a51e32;border-radius:8px;background:white;color:#a51e32;font:inherit;font-weight:700;cursor:pointer}@media(max-width:600px){.notice-actions{align-items:flex-start;flex-direction:column}}
</style>
