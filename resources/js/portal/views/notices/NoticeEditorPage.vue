<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { z } from 'zod'
import { notices } from '../../core/sync/repository'
import PortalWorkspace from '../PortalWorkspace.vue'

const router = useRouter(); const form = reactive({ title: '', body: '', audience: ['staff'] as string[], starts_at: '', ends_at: '' }); const error = ref(''); const saving = ref(false)
const schema = z.object({ title: z.string().trim().min(1), body: z.string().trim().min(1), audience: z.array(z.string()).min(1) })
async function save() {
  const parsed = schema.safeParse(form)
  if (!parsed.success) { error.value = 'Add a title, message, and at least one audience.'; return }
  saving.value = true; error.value = ''
  try { const values = JSON.parse(JSON.stringify(form)) as typeof form; await notices.create({ ...values, starts_at: values.starts_at || null, ends_at: values.ends_at || null }); await router.replace('/notices') }
  catch (reason) { error.value = reason instanceof Error ? reason.message : 'We could not save this notice.' }
  finally { saving.value = false }
}
</script>

<template>
  <PortalWorkspace><form class="notice-form" @submit.prevent="save"><label for="notice-title">Title <span>Required</span></label><input id="notice-title" v-model="form.title" class="kss-control" required>
    <label for="notice-body">Message <span>Required</span></label><textarea id="notice-body" v-model="form.body" class="kss-control" rows="7" required />
    <fieldset><legend>Who should see this?</legend><label v-for="group in ['staff', 'students', 'parents']" :key="group" class="audience"><input v-model="form.audience" type="checkbox" :value="group">{{ group[0].toUpperCase() + group.slice(1) }}</label></fieldset>
    <label for="notice-starts">Start date</label><input id="notice-starts" v-model="form.starts_at" type="date" class="kss-control"><label for="notice-ends">End date</label><input id="notice-ends" v-model="form.ends_at" type="date" class="kss-control">
    <p v-if="error" class="notice-error" role="alert">{{ error }}</p><div class="form-actions"><RouterLink to="/notices">Cancel</RouterLink><button class="kss-button" :disabled="saving">Save notice on this phone</button></div>
  </form></PortalWorkspace>
</template>

<style scoped>
.notice-form{display:grid;gap:10px;max-width:720px;padding:24px;background:white;border-radius:14px;box-shadow:0 1px 2px #23405f0f,0 4px 16px #23405f14}.notice-form>label{font-weight:700;margin-top:8px}.notice-form>label span{font-size:13px;color:#59697a;font-weight:400}.kss-control{min-height:46px;width:100%;padding:10px 12px;border:1px solid #aab6c2;border-radius:10px;font:inherit}.notice-form textarea{resize:vertical}fieldset{display:flex;gap:18px;flex-wrap:wrap;border:0;padding:12px 0}legend{font-weight:700;margin-bottom:8px}.audience{display:flex;align-items:center;gap:8px;min-height:44px}.notice-error{color:#a51e32}.form-actions{display:flex;align-items:center;justify-content:flex-end;gap:14px;margin-top:16px}.form-actions a{margin-right:auto;color:#23405f}.kss-button{min-height:46px;padding:10px 16px;border:0;border-radius:10px;background:#23405f;color:white;font-weight:700;cursor:pointer}@media(max-width:600px){.notice-form{padding:18px}.form-actions{align-items:stretch;flex-direction:column}.form-actions a{margin-right:0}}
</style>
