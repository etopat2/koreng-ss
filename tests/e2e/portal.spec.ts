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
  await expect(page.getByRole('link', { name: 'Students' })).toHaveCount(0)
  await expect(page.getByRole('link', { name: 'Settings' })).toHaveCount(0)
  const manifest = await page.evaluate(async () => fetch('/build/manifest.webmanifest').then(r => r.json()))
  expect(manifest.start_url).toBe('/portal/')
  await expect.poll(() => page.evaluate(async () => (await navigator.serviceWorker?.getRegistration('/'))?.active?.scriptURL || ''), { timeout: 20_000 }).toContain('/sw.js')
  await page.reload()
  await expect(page.getByRole('heading', { name: 'Unlock Koreng SS' })).toBeVisible()
  await page.getByLabel('Device PIN').fill('7351')
  await page.getByRole('button', { name: 'Unlock' }).click()
  await context.setOffline(true)
  await page.reload()
  await expect(page.getByRole('heading', { name: 'Unlock Koreng SS' })).toBeVisible()
  await page.getByLabel('Device PIN').fill('7351')
  await page.getByRole('button', { name: 'Unlock' }).click()
  await expect(page.getByText('You are offline. Your work is saved on this device.')).toBeVisible()
})

test('sync centre warns when browser storage is almost full and keeps updates manual', async ({ page, context }) => {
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
  await page.evaluate(() => Object.defineProperty(navigator, 'storage', { configurable: true, value: { estimate: async () => ({ usage: 950, quota: 1000 }), persist: async () => true } }))
  await page.evaluate(() => window.dispatchEvent(new Event('kss-update-ready')))
  await expect(page.getByText('Update ready, refresh when convenient.')).toBeVisible()
  await expect(page.getByRole('button', { name: 'Dismiss update message' })).toBeVisible()
  await openSyncCentre(page)
  await expect(page.getByText(/running low on storage/)).toBeVisible()
})
