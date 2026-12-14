import { expect, test } from '@playwright/test'

test('mobile CMS editor saves scheduled page blocks and exposes revision restore', async ({ page, context }) => {
  await page.setViewportSize({ width: 360, height: 800 })
  await context.addInitScript(() => {
    const realFetch = window.fetch.bind(window)
    window.fetch = async (input, init) => {
      const url = String(input)
      if (url.includes('/api/v1/health')) return new Response('{"data":{"version":"test"}}', { status: 200, headers: { 'Content-Type': 'application/json' } })
      if (url.includes('/api/v1/settings/public')) return new Response('{"data":{}}', { status: 200, headers: { 'Content-Type': 'application/json' } })
      if (url.includes('/api/v1/auth/login')) return new Response(JSON.stringify({ data: { token: 'cms-settings-token', user: { id: 'cms-admin', name: 'Demo Editor' }, roles: ['System Administrator'], permissions: ['cms.view', 'cms.edit', 'cms.publish', 'settings.view', 'settings.manage'], settings: {} } }), { status: 200, headers: { 'Content-Type': 'application/json' } })
      if (url.includes('/api/v1/settings/setup')) return new Response('{"data":{"completed":true}}', { status: 200, headers: { 'Content-Type': 'application/json' } })
      return realFetch(input, init)
    }
  })
  await page.route('**/api/v1/**', async route => {
    const url = new URL(route.request().url())
    const method = route.request().method()
    if (url.pathname.endsWith('/auth/login')) { await route.fulfill({ json: { data: { token: 'cms-settings-token', user: { id: 'cms-admin', name: 'Demo Editor' }, roles: ['System Administrator'], permissions: ['cms.view', 'cms.edit', 'cms.publish', 'settings.view', 'settings.manage'], settings: {} } } }); return }
    if (url.pathname.endsWith('/settings/setup')) { await route.fulfill({ json: { data: { completed: true } } }); return }
    if (url.pathname.endsWith('/settings/public')) { await route.fulfill({ json: { data: {} } }); return }
    if (url.pathname.endsWith('/sync/snapshot')) { await route.fulfill({ json: { data: { records: [] }, meta: { page: null, downloaded: 0, total: 0 } } }); return }
    if (url.pathname.endsWith('/sync/pull')) { await route.fulfill({ json: { data: { records: [] }, meta: { next_cursor: 0, has_more: false } } }); return }
    if (url.pathname.endsWith('/sync/push')) { await route.fulfill({ json: { data: { results: [] }, meta: { clock_warning: false } } }); return }
    if (url.pathname.includes('/cms/pages/') && url.pathname.endsWith('/revisions')) {
      await route.fulfill({ json: { data: [{ revision: 1, created_at: new Date().toISOString(), snapshot: '{}' }] } })
      return
    }
    if (url.pathname.includes('/cms/pages/') && url.pathname.endsWith('/restore') && method === 'POST') {
      await route.fulfill({ json: { data: { restored: true } } })
      return
    }
    await route.fulfill({ json: { data: [], meta: {} } })
  })
  await context.grantPermissions(['clipboard-read'])
  await page.goto('/portal/login')
  await page.getByLabel('Username or phone number').fill('cms.admin')
  await page.getByLabel('Password', { exact: true }).fill('test-password')
  await page.getByRole('button', { name: 'Sign in' }).click()
  await page.getByLabel('New PIN').fill('7351')
  await page.getByLabel('Enter the PIN again').fill('7351')
  await page.getByRole('button', { name: 'Save PIN' }).click()
  await expect(page.getByRole('heading', { name: /Good .*Demo/i })).toBeVisible({ timeout: 30_000 })
  await page.evaluate(() => {
    window.history.pushState({}, '', '/portal/website')
    window.dispatchEvent(new PopStateEvent('popstate'))
  })
  await expect(page.getByRole('heading', { name: 'Website', exact: true })).toBeVisible()
  await page.getByRole('button', { name: 'Add page' }).click()
  await page.getByLabel('Title', { exact: true }).fill('Term dates')
  await page.getByLabel('Slug', { exact: true }).fill('term-dates')
  await page.getByLabel('Scheduled At').fill('2027-01-04T09:00')
  await page.getByRole('button', { name: 'Add section' }).click()
  await page.locator('.block-editor').getByLabel('Heading').fill('Term 1')
  await page.locator('.block-editor').getByLabel('Content').fill('School opens on 1 February.')
  await page.getByRole('button', { name: 'Save on this phone' }).click()
  await expect(page.getByText('Saved on this phone. It will upload when you are online.')).toBeVisible()
  const savedSchedule = await page.evaluate(() => new Promise<string | null>(resolve => {
    const request = indexedDB.open('koreng-portal')
    request.onsuccess = () => {
      const database = request.result
      const transaction = database.transaction('pages', 'readonly')
      const records = transaction.objectStore('pages').getAll()
      records.onsuccess = () => {
        const pageRecord = (records.result as Array<{ data?: Record<string, unknown> }>).find(record => record.data?.slug === 'term-dates')
        resolve(typeof pageRecord?.data?.scheduled_at === 'string' ? pageRecord.data.scheduled_at : null)
        database.close()
      }
      records.onerror = () => { database.close(); resolve(null) }
    }
    request.onerror = () => resolve(null)
  }))
  expect(savedSchedule).toContain('2027-01-04')
  await expect(page.getByRole('heading', { name: 'Earlier versions' })).toBeVisible()
  await page.getByRole('button', { name: 'Restore' }).click()
  await expect(page.getByText('Earlier version restored. It will sync to other devices.')).toBeVisible()
  expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true)
})
