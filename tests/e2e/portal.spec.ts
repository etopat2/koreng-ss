import { expect, test } from '@playwright/test'

async function openSyncCentre(page: import('@playwright/test').Page) {
  if ((page.viewportSize()?.width || 1024) < 768) {
    await page.getByRole('button', { name: 'More' }).click()
    await page.getByRole('link', { name: 'Sync Centre', exact: true }).click()
    return
  }
  await page.getByRole('link', { name: 'Sync Centre', exact: true }).click()
}

test('portal login, PIN setup, offline startup and unlock', async ({ page, context }) => {
  test.setTimeout(60_000)
  await page.addInitScript(() => {
    const realFetch = window.fetch.bind(window)
    window.fetch = async (input, init) => {
      const url = String(input)
      if (url.includes('/api/v1/health')) return new Response('{"data":{"version":"test"}}', { status: 200, headers: { 'Content-Type': 'application/json' } })
      if (url.includes('/api/v1/settings/public')) return new Response('{"data":{}}', { status: 200, headers: { 'Content-Type': 'application/json' } })
      if (url.includes('/api/v1/auth/login')) return new Response(JSON.stringify({ data: { token: 'test-token', user: { id: 'user-1', name: 'Demo Teacher' }, roles: ['Teacher'], permissions: ['students.view'], settings: {} } }), { status: 200, headers: { 'Content-Type': 'application/json' } })
      return realFetch(input, init)
    }
  })
  await page.goto('/portal/login')
  await page.getByLabel('Username or phone number').fill('demo.teacher')
  await page.getByLabel('Password', { exact: true }).fill('test-password')
  await page.getByRole('button', { name: 'Sign in' }).click()
  await expect(page.getByRole('heading', { name: 'Set your device PIN' })).toBeVisible()
  await page.getByLabel('New PIN').fill('7351')
  await page.getByLabel('Enter the PIN again').fill('7351')
  await page.getByRole('button', { name: 'Save PIN' }).click()
  await expect(page.getByRole('heading', { name: /Good .*Demo/i })).toBeVisible()
  await expect(page.getByRole('link', { name: 'Home' })).toBeVisible()
  await expect(page.getByRole('link', { name: 'Students' }).first()).toBeVisible()
  await expect(page.getByRole('link', { name: 'Settings' })).toHaveCount(0)
  const manifest = await page.evaluate(async () => fetch('/build/manifest.webmanifest').then(r => r.json()))
  expect(manifest.start_url).toBe('/portal/')
  await expect.poll(() => page.evaluate(async () => (await navigator.serviceWorker?.getRegistration('/'))?.active?.scriptURL || ''), { timeout: 20_000 }).toContain('/sw.js')
  await page.reload()
  await expect.poll(() => page.evaluate(() => navigator.serviceWorker.controller?.scriptURL || '')).toContain('/sw.js')
  await expect(page.getByRole('heading', { name: 'Unlock Koreng SS' })).toBeVisible()
  await page.getByLabel('Device PIN').fill('7351')
  await page.getByRole('button', { name: 'Unlock' }).click()
  await page.goto('/portal/unlock')
  await expect(page.getByRole('heading', { name: 'Unlock Koreng SS' })).toBeVisible()
  await context.setOffline(true)
  await page.reload()
  await expect(page.getByRole('heading', { name: 'Unlock Koreng SS' })).toBeVisible()
  await page.getByLabel('Device PIN').fill('7351')
  await page.getByRole('button', { name: 'Unlock' }).click()
  await expect(page.getByText('You are offline. Your work is saved on this device.')).toBeVisible()
  await context.setOffline(false)
  await page.goto('/')
  await expect(page.locator('h1').first()).toContainText('Unity Fosters Change')
  await expect.poll(() => page.evaluate(async () => Boolean(await caches.match(`${location.origin}/`)))).toBe(true)
  await context.setOffline(true)
  await page.reload()
  await expect(page.locator('h1').first()).toContainText('Unity Fosters Change')
})

test('sync centre warns when browser storage is almost full and keeps updates manual', async ({ page }) => {
  test.setTimeout(60_000)
  await page.addInitScript(() => {
    Object.defineProperty(navigator, 'storage', { configurable: true, value: { estimate: async () => ({ usage: 950, quota: 1000 }), persist: async () => true } })
    const realFetch = window.fetch.bind(window)
    window.fetch = async (input, init) => {
      const url = String(input)
      if (url.includes('/api/v1/health')) return new Response('{"data":{"version":"test"}}', { status: 200, headers: { 'Content-Type': 'application/json' } })
      if (url.includes('/api/v1/settings/public')) return new Response('{"data":{}}', { status: 200, headers: { 'Content-Type': 'application/json' } })
      if (url.includes('/api/v1/auth/login')) return new Response(JSON.stringify({ data: { token: 'test-token', user: { id: 'user-2', name: 'Demo Teacher' }, roles: ['System Administrator'], permissions: ['cms.view'], settings: {} } }), { status: 200, headers: { 'Content-Type': 'application/json' } })
      return realFetch(input, init)
    }
  })
  await page.goto('/portal/login')
  await page.getByLabel('Username or phone number').fill('demo.admin')
  await page.getByLabel('Password', { exact: true }).fill('test-password')
  await page.getByRole('button', { name: 'Sign in' }).click()
  await page.getByLabel('New PIN').fill('7351')
  await page.getByLabel('Enter the PIN again').fill('7351')
  await page.getByRole('button', { name: 'Save PIN' }).click()
  await expect(page.getByRole('heading', { name: /Good .*Demo/ })).toBeVisible()
  await page.evaluate(() => Object.defineProperty(navigator, 'storage', { configurable: true, value: { estimate: async () => ({ usage: 950, quota: 1000 }), persist: async () => true } }))
  await page.evaluate(() => window.dispatchEvent(new Event('kss-update-ready')))
  await expect(page.getByText('Update ready, refresh when convenient.')).toBeVisible()
  await expect(page.getByRole('button', { name: 'Dismiss update message' })).toBeVisible()
  await openSyncCentre(page)
  await expect(page.getByText(/running low on storage/)).toBeVisible()
})

test('portal shell opens the offline command palette and keyboard help', async ({ page }) => {
  test.setTimeout(60_000)
  await page.addInitScript(() => {
    const realFetch = window.fetch.bind(window)
    window.fetch = async (input, init) => {
      const url = String(input)
      if (url.includes('/api/v1/health')) return new Response('{"data":{"version":"test"}}', { status: 200, headers: { 'Content-Type': 'application/json' } })
      if (url.includes('/api/v1/settings/public')) return new Response('{"data":{}}', { status: 200, headers: { 'Content-Type': 'application/json' } })
      if (url.includes('/api/v1/auth/login')) return new Response(JSON.stringify({ data: { token: 'test-token', user: { id: 'palette-user', name: 'Demo Teacher' }, roles: ['Teacher'], permissions: ['cms.view', 'cms.edit'], settings: {} } }), { status: 200, headers: { 'Content-Type': 'application/json' } })
      return realFetch(input, init)
    }
  })
  await page.goto('/portal/login')
  await page.getByLabel('Username or phone number').fill('demo.teacher')
  await page.getByLabel('Password', { exact: true }).fill('test-password')
  await page.getByRole('button', { name: 'Sign in' }).click()
  await page.getByLabel('New PIN').fill('7351')
  await page.getByLabel('Enter the PIN again').fill('7351')
  await page.getByRole('button', { name: 'Save PIN' }).click()
  await openSyncCentre(page)
  await expect(page.getByRole('heading', { name: 'Sync Centre' })).toBeVisible()
  await page.getByRole('button', { name: /Search pages and school records/ }).click()
  await expect(page.getByRole('dialog', { name: 'Search pages and school records' })).toBeVisible()
  await page.keyboard.press('Escape')
  // Chromium reserves Ctrl+K for its address bar, so dispatch the shortcut into the page.
  await page.evaluate(() => document.dispatchEvent(new KeyboardEvent('keydown', { key: 'k', ctrlKey: true, bubbles: true })))
  await expect(page.getByRole('dialog', { name: 'Search pages and school records' })).toBeVisible()
  await page.getByLabel('Search pages, actions and saved school records').fill('Write a news story')
  await page.keyboard.press('Enter')
  await expect(page).toHaveURL(/\/portal\/news\/new$/)
  await page.getByRole('button', { name: /account menu/i }).click()
  await page.getByRole('button', { name: 'Help and shortcuts' }).click()
  await expect(page.getByRole('dialog', { name: 'Help and keyboard shortcuts' })).toBeVisible()
})

test('creates a learner offline and receives an official admission number on sync', async ({ page, context }) => {
  test.setTimeout(60_000)
  await page.addInitScript(() => {
    const realFetch = window.fetch.bind(window)
    window.fetch = async (input, init) => {
      const url = String(input)
      if (url.includes('/api/v1/health')) return new Response('{"data":{"version":"test"}}', { status: 200, headers: { 'Content-Type': 'application/json' } })
      if (url.includes('/api/v1/settings/public')) return new Response('{"data":{}}', { status: 200, headers: { 'Content-Type': 'application/json' } })
      if (url.includes('/api/v1/auth/login')) return new Response(JSON.stringify({ data: { token: 'test-token', user: { id: 'student-user', name: 'Demo Registrar' }, roles: ['System Administrator'], permissions: ['students.view', 'students.manage', 'students.import'], settings: {} } }), { status: 200, headers: { 'Content-Type': 'application/json' } })
      if (url.includes('/api/v1/sync/snapshot')) return new Response('{"data":{"records":[]},"meta":{"page":null,"downloaded":0,"total":0}}', { status: 200, headers: { 'Content-Type': 'application/json' } })
      if (url.includes('/api/v1/sync/push')) {
        const request = JSON.parse(String(init?.body || '{}')) as { mutations?: Array<{ mid: string; collection: string; record_id: string; fields: Record<string, unknown> }> }
        const result = (request.mutations || []).map(mutation => ({ mid: mutation.mid, status: 'applied', record: { id: mutation.record_id, collection: mutation.collection, data: { ...mutation.fields, admission_no: 'KSS/26/0001', provisional_ref: null }, version: 2, updated_at: new Date().toISOString(), deleted_at: null, fm: {} } }))
        return new Response(JSON.stringify({ data: { results: result }, meta: {} }), { status: 200, headers: { 'Content-Type': 'application/json' } })
      }
      if (url.includes('/api/v1/sync/pull')) return new Response('{"data":{"records":[]},"meta":{"next_cursor":0,"has_more":false}}', { status: 200, headers: { 'Content-Type': 'application/json' } })
      return realFetch(input, init)
    }
  })
  await page.goto('/portal/login')
  await page.getByLabel('Username or phone number').fill('demo.registrar')
  await page.getByLabel('Password', { exact: true }).fill('test-password')
  await page.getByRole('button', { name: 'Sign in' }).click()
  await page.getByLabel('New PIN').fill('7351')
  await page.getByLabel('Enter the PIN again').fill('7351')
  await page.getByRole('button', { name: 'Save PIN' }).click()
  await page.getByRole('link', { name: 'Students', exact: true }).first().click()
  await page.getByRole('link', { name: 'Add learner' }).click()
  await context.setOffline(true)
  await page.getByLabel('First name').fill('Amina')
  await page.getByLabel('Last name').fill('Akello')
  await page.getByRole('button', { name: 'Save learner' }).click()
  await expect(page.getByText('Number pending')).toBeVisible()
  await context.setOffline(false)
  await page.evaluate(() => {
    window.history.pushState({}, '', '/portal/sync')
    window.dispatchEvent(new PopStateEvent('popstate'))
  })
  await page.getByRole('button', { name: 'Sync now' }).click()
  await page.evaluate(() => {
    window.history.pushState({}, '', '/portal/students')
    window.dispatchEvent(new PopStateEvent('popstate'))
  })
  await expect(page.getByText('KSS/26/0001')).toBeVisible({ timeout: 10_000 })
})
