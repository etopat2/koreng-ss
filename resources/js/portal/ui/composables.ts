import { computed, onBeforeUnmount, onMounted, ref, watch, type Ref } from 'vue'
import { z, type ZodType } from 'zod'
import { onBeforeRouteLeave } from 'vue-router'
import { useAuthStore } from '../core/auth'

export type ToastMessage = { id: number; message: string; undo?: () => void }
const toastQueue = ref<ToastMessage[]>([])
let toastId = 0
export function useToast() {
  const show = (message: string, undo?: () => void) => {
    const item = { id: ++toastId, message, undo }
    toastQueue.value = [...toastQueue.value, item]
    window.setTimeout(() => dismiss(item.id), 5000)
  }
  const dismiss = (id: number) => { toastQueue.value = toastQueue.value.filter(item => item.id !== id) }
  const undo = (id: number) => { const item = toastQueue.value.find(t => t.id === id); item?.undo?.(); dismiss(id) }
  return { messages: computed(() => toastQueue.value), show, dismiss, undo }
}

export function useBreakpoint() {
  const width = ref(typeof window === 'undefined' ? 1280 : window.innerWidth)
  const update = () => { width.value = window.innerWidth }
  onMounted(() => window.addEventListener('resize', update, { passive: true }))
  onBeforeUnmount(() => window.removeEventListener('resize', update))
  return { width, isMobile: computed(() => width.value < 768), isTablet: computed(() => width.value >= 768 && width.value < 1024), isDesktop: computed(() => width.value >= 1024) }
}

export function can(permission: string): boolean { return useAuthStore().can(permission) }

export function useForm<T extends Record<string, unknown>>(initial: T, schema: ZodType<T>, options: { draftKey?: string; autosaveMs?: number } = {}) {
  const values = ref({ ...initial }) as Ref<T>
  const errors = ref<Record<string, string>>({})
  const baseline = JSON.stringify(initial)
  const dirty = computed(() => JSON.stringify(values.value) !== baseline)
  onBeforeRouteLeave(() => !dirty.value || window.confirm('You have unsaved changes. Leave this page?'))
  let timer: number | undefined
  const validate = () => {
    const result = schema.safeParse(values.value)
    errors.value = result.success ? {} : Object.fromEntries(result.error.issues.map(issue => [String(issue.path[0] || '_form'), plainError(issue)]))
    return result.success
  }
  const saveDraft = () => { if (options.draftKey) localStorage.setItem(options.draftKey, JSON.stringify(values.value)) }
  if (options.draftKey && typeof localStorage !== 'undefined') {
    const saved = localStorage.getItem(options.draftKey)
    if (saved) { try { values.value = { ...initial, ...JSON.parse(saved) } as T } catch { localStorage.removeItem(options.draftKey) } }
    watch(values, () => { window.clearTimeout(timer); timer = window.setTimeout(saveDraft, options.autosaveMs ?? 500) }, { deep: true })
  }
  const reset = () => { values.value = { ...initial }; errors.value = {} }
  const clearDraft = () => { if (options.draftKey) localStorage.removeItem(options.draftKey) }
  return { values, errors, dirty, validate, reset, saveDraft, clearDraft }
}

function plainError(issue: z.ZodIssue): string {
  if (issue.code === 'too_small') return 'Please add the required information.'
  if (issue.code === 'invalid_format') return 'Please check the format and try again.'
  return 'Please check this information and try again.'
}


