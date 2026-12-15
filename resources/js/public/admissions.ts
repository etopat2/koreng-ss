export {}
type AdmissionIntake = { id: string; name: string; level: string; year: number; requirements?: string[] }
type Draft = Record<string, string>
const form = document.querySelector<HTMLFormElement>('[data-admission-form] form')
const steps = [...document.querySelectorAll<HTMLElement>('.admission-step')]
const formStatus = document.querySelector<HTMLElement>('[data-admission-form] [data-status]')
const draftKey = 'kss.admissions.draft.v1'
const queueKey = 'kss.admissions.outbox.v1'
const databaseName = 'kss-public-admissions'
let databasePromise: Promise<IDBDatabase> | undefined
let draftRevision = 0

function openDatabase(): Promise<IDBDatabase> {
  databasePromise ??= new Promise((resolve, reject) => {
    const request = indexedDB.open(databaseName, 1)
    request.onupgradeneeded = () => request.result.createObjectStore('keys')
    request.onsuccess = () => resolve(request.result)
    request.onerror = () => reject(request.error)
  })
  return databasePromise
}
async function encryptionKey(): Promise<CryptoKey> {
  const db = await openDatabase()
  const stored = await new Promise<CryptoKey | undefined>((resolve, reject) => {
    const request = db.transaction('keys').objectStore('keys').get('payload') as IDBRequest<CryptoKey | undefined>
    request.onsuccess = () => resolve(request.result)
    request.onerror = () => reject(request.error)
  })
  if (stored) return stored
  const key = await crypto.subtle.generateKey({ name: 'AES-GCM', length: 256 }, false, ['encrypt', 'decrypt'])
  await new Promise<void>((resolve, reject) => {
    const transaction = db.transaction('keys', 'readwrite')
    transaction.objectStore('keys').put(key, 'payload')
    transaction.oncomplete = () => resolve()
    transaction.onerror = () => reject(transaction.error)
  })
  return key
}
async function seal(value: unknown): Promise<string> {
  const iv = crypto.getRandomValues(new Uint8Array(12))
  const encrypted = await crypto.subtle.encrypt({ name: 'AES-GCM', iv }, await encryptionKey(), new TextEncoder().encode(JSON.stringify(value)))
  return btoa(String.fromCharCode(...iv, ...new Uint8Array(encrypted)))
}
async function unseal<T>(value: string): Promise<T> {
  const bytes = Uint8Array.from(atob(value), character => character.charCodeAt(0))
  const decrypted = await crypto.subtle.decrypt({ name: 'AES-GCM', iv: bytes.slice(0, 12) }, await encryptionKey(), bytes.slice(12))
  return JSON.parse(new TextDecoder().decode(decrypted)) as T
}

function values(): Draft {
  if (!form) return {}
  const result: Draft = {}
  const custom: Record<string, string> = {}
  for (const [key, value] of new FormData(form).entries()) {
    const match = /^custom_data\.([a-z][a-z0-9_]{0,39})$/.exec(key)
    if (match) custom[match[1]] = String(value)
    else result[key] = String(value)
  }
  if (Object.keys(custom).length) result.custom_data = JSON.stringify(custom)
  return result
}
async function saveDraft(): Promise<void> {
  const revision = ++draftRevision
  try {
    const encrypted = await seal(values())
    if (revision === draftRevision) localStorage.setItem(draftKey, encrypted)
  } catch { /* Keep the form usable when protected storage is unavailable. */ }
}
async function restoreDraft(): Promise<void> {
  try {
    const stored = localStorage.getItem(draftKey)
    if (!stored) return
    const draft = await unseal<Draft>(stored)
    Object.entries(draft).forEach(([key, value]) => {
      if (key === 'custom_data') {
        try { Object.entries(JSON.parse(value) as Record<string, string>).forEach(([fieldKey, fieldValue]) => { const field = form?.elements.namedItem(`custom_data.${fieldKey}`); if (field instanceof HTMLInputElement) field.value = fieldValue }) } catch { /* Ignore an invalid custom field draft. */ }
        return
      }
      const field = form?.elements.namedItem(key)
      if (field instanceof HTMLInputElement || field instanceof HTMLSelectElement || field instanceof HTMLTextAreaElement) field.value = value
    })
  } catch { /* Ignore an unavailable or invalid local draft. */ }
}
function showStep(index: number): void {
  steps.forEach((step, stepIndex) => { step.hidden = stepIndex !== index })
  steps[index]?.querySelector<HTMLElement>('input, select, textarea')?.focus()
}
async function send(data: Draft): Promise<boolean> {
  try {
    const payload = { ...data, custom_data: data.custom_data ? JSON.parse(data.custom_data) as Record<string, string> : {} }
    const response = await fetch('/api/v1/admissions/apply', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(payload) })
    if (!response.ok) return false
    const body = await response.json() as { data?: { application_no?: string } }
    if (formStatus) formStatus.textContent = `Application received. Your number is ${body.data?.application_no || 'saved'}. Keep it safe to check your progress.`
    localStorage.removeItem(draftKey)
    return true
  } catch { return false }
}
async function flushQueue(): Promise<void> {
  let queue: Draft[]
  try { const stored = localStorage.getItem(queueKey); queue = stored ? await unseal<Draft[]>(stored) : [] } catch { queue = [] }
  while (queue.length) {
    if (!await send(queue[0])) return
    queue.shift()
    try { localStorage.setItem(queueKey, await seal(queue)) } catch { return }
  }
}
if (form) {
  void restoreDraft()
  form.addEventListener('input', () => { void saveDraft() })
  form.querySelector('[data-next]')?.addEventListener('click', () => {
    const fields = [...(steps[0]?.querySelectorAll<HTMLInputElement | HTMLSelectElement>('[required]') || [])]
    const invalid = fields.find(field => !field.reportValidity())
    if (!invalid) showStep(1)
  })
  form.querySelector('[data-back]')?.addEventListener('click', () => showStep(0))
  form.addEventListener('submit', async event => {
    event.preventDefault()
    if (!form.reportValidity()) return
    const payload = values()
    if (await send(payload)) return
    try {
      const stored = localStorage.getItem(queueKey)
      const queue = stored ? await unseal<Draft[]>(stored) : []
      queue.push(payload)
      localStorage.setItem(queueKey, await seal(queue))
      localStorage.setItem(draftKey, await seal(payload))
      if (formStatus) formStatus.textContent = 'Saved on this device. We will send it when you are online.'
    } catch { if (formStatus) formStatus.textContent = 'Your details are still on this page. Keep it open and try again when you are online.' }
  })
  window.addEventListener('online', () => void flushQueue())
  void flushQueue()
}

const tracker = document.querySelector<HTMLFormElement>('[data-admission-track]')
tracker?.addEventListener('submit', async event => {
  event.preventDefault()
  const message = tracker.querySelector<HTMLElement>('[data-status]')
  const data = Object.fromEntries(new FormData(tracker).entries())
  try {
    const response = await fetch('/api/v1/admissions/track', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(data) })
    if (!response.ok) throw new Error('not found')
    const body = await response.json() as { data: { application_no: string; status: string; remarks?: string } }
    if (message) message.textContent = `${body.data.application_no}: ${body.data.status.replaceAll('_', ' ')}${body.data.remarks ? ` — ${body.data.remarks}` : ''}`
  } catch { if (message) message.textContent = 'We could not find an application with those details. Check the number and guardian phone, then try again.' }
})

void fetch('/api/v1/admissions/intakes/public').then(response => response.json()).then((body: { data: AdmissionIntake[] }) => {
  const select = form?.elements.namedItem('intake_id')
  if (!(select instanceof HTMLSelectElement)) return
  if (select.options.length <= 1) body.data.forEach(intake => { const option = document.createElement('option'); option.value = intake.id; option.textContent = `${intake.name} · ${intake.level} · ${intake.year}`; select.add(option) })
  const requirements = document.querySelector<HTMLElement>('[data-intake-requirements]')
  select.addEventListener('change', () => {
    const intake = body.data.find(item => item.id === select.value)
    if (requirements) requirements.textContent = intake?.requirements?.length ? `Please prepare: ${intake.requirements.join(', ')}.` : 'The school will confirm which documents to bring.'
  })
}).catch(() => undefined)
