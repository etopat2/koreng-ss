import { expect, test, type BrowserContext } from '@playwright/test'

type MockSyncServer = { news: Array<Record<string, unknown>> }

async function mockSyncApi(context: BrowserContext, server: MockSyncServer) {
  await context.route('**/api/v1/sync/**', async route => {
    const request = route.request()
    const url = new URL(request.url())
    if (url.pathname.endsWith('/push')) {
      const payload = request.postDataJSON() as { mutations?: Array<{ mid: string; collection: string; id?: string; record_id: string; fields?: Record<string, unknown>; op: string }> }
      const results = (payload.mutations || []).map(mutation => {
        if (mutation.collection === 'news_posts' && mutation.op !== 'delete') {
          const record = { id: mutation.record_id, collection: 'news_posts', data: mutation.fields || {}, version: 1, updated_at: new Date().toISOString(), deleted_at: null, fm: {} }
          server.news = [...server.news.filter(item => item.id !== record.id), record]
        }
        return { mid: mutation.mid, status: 'applied' }
      })
      return route.fulfill({ json: { data: { results }, meta: { clock_warning: false } } })
    }
    if (url.pathname.endsWith('/snapshot')) return route.fulfill({ json: { data: { records: url.searchParams.get('collection') === 'news_posts' ? server.news : [] }, meta: { page: null, downloaded: server.news.length, total: server.news.length } } })
    if (url.pathname.endsWith('/pull')) return route.fulfill({ json: { data: { records: [] }, meta: { next_cursor: 0, has_more: false } } })
    if (url.pathname.endsWith('/conflicts')) return route.fulfill({ json: { data: [] } })
    return route.fulfill({ status: 404, json: { message: 'Not found' } })
  })
}

async function mockLogin(context: BrowserContext, name: string) {
  await context.addInitScript((userName: string) => {
    const realFetch = window.fetch.bind(window)
    window.fetch = async (input, init) => {
      const url = String(input)
      if (url.includes('/api/v1/health')) return new Response('{"data":{"version":"test"}}', { status: 200, headers: { 'Content-Type': 'application/json' } })
      if (url.includes('/api/v1/settings/public')) return new Response('{"data":{}}', { status: 200, headers: { 'Content-Type': 'application/json' } })
      if (url.includes('/api/v1/auth/login')) return new Response(JSON.stringify({ data: { token: `${userName}-token`, user: { id: `user-${userName}`, name: 'Demo Editor' }, roles: ['System Administrator'], permissions: ['cms.view', 'cms.edit'], settings: {} } }), { status: 200, headers: { 'Content-Type': 'application/json' } })
      return realFetch(input, init)
    }
  }, name)
}

test('staff can save news offline, sync it, and download it on a second device', async ({ page, context, browser }) => {
  test.setTimeout(60_000)
  const server: MockSyncServer = { news: [] }
  await mockLogin(context, 'cms-test')
  await mockSyncApi(context, server)
  await page.goto('/portal/login')
  await page.getByLabel('Username or phone number').fill('demo.editor')
  await page.getByLabel('Password', { exact: true }).fill('test-password')
  await page.getByRole('button', { name: 'Sign in' }).click()
  await page.getByLabel('New PIN').fill('7351')
  await page.getByLabel('Enter the PIN again').fill('7351')
  await page.getByRole('button', { name: 'Save PIN' }).click()
  await expect(page.getByRole('heading', { name: /Good .*Demo/i })).toBeVisible()
  await page.evaluate(() => { history.pushState({}, '', '/portal/sync'); window.dispatchEvent(new PopStateEvent('popstate')) })
  await expect(page.getByRole('heading', { name: 'Sync Centre', exact: true })).toBeVisible()
  await page.evaluate(() => { history.pushState({}, '', '/portal/news'); window.dispatchEvent(new PopStateEvent('popstate')) })
  await expect(page.getByRole('heading', { name: 'News', exact: true })).toBeVisible()
  await page.evaluate(() => { history.pushState({}, '', '/portal/news/new'); window.dispatchEvent(new PopStateEvent('popstate')) })
  await expect(page.locator('#news-title')).toBeVisible()
  await context.setOffline(true)
  await page.locator('#news-title').fill('A saved offline story')
  await page.locator('#news-body').fill('This story is stored on this device.')
  await page.getByRole('button', { name: 'Publish news' }).click()
  await expect(page.getByRole('heading', { name: 'A saved offline story' })).toBeVisible()
  await context.setOffline(false)
  await expect.poll(() => server.news.length).toBe(1)
  const publicContext = await browser.newContext({ serviceWorkers: 'block' })
  await publicContext.route('**/news/**', route => route.fulfill({ status: 200, contentType: 'text/html', body: `<main><h1>${String((server.news[0]?.data as Record<string, unknown>)?.title || '')}</h1></main>` }))
  const publicPage = await publicContext.newPage()
  await publicPage.goto('/news/a-saved-offline-story')
  await expect(publicPage.getByRole('heading', { name: 'A saved offline story' })).toBeVisible()
  await publicContext.close()

  const secondContext = await browser.newContext()
  await mockLogin(secondContext, 'cms-second-device')
  await mockSyncApi(secondContext, server)
  const secondPage = await secondContext.newPage()
  await secondPage.goto('/portal/login')
  await secondPage.getByLabel('Username or phone number').fill('demo.editor')
  await secondPage.getByLabel('Password', { exact: true }).fill('test-password')
  await secondPage.getByRole('button', { name: 'Sign in' }).click()
  await secondPage.getByLabel('New PIN').fill('7351')
  await secondPage.getByLabel('Enter the PIN again').fill('7351')
  await secondPage.getByRole('button', { name: 'Save PIN' }).click()
  await expect(secondPage.getByRole('heading', { name: /Good .*Demo/i })).toBeVisible()
  await secondPage.evaluate(() => { history.pushState({}, '', '/portal/news'); window.dispatchEvent(new PopStateEvent('popstate')) })
  await expect(secondPage.getByRole('heading', { name: 'A saved offline story' })).toBeVisible()
  await secondContext.close()

  await page.evaluate(() => { history.pushState({}, '', '/portal/sync'); window.dispatchEvent(new PopStateEvent('popstate')) })
  await expect(page.getByRole('heading', { name: 'Sync Centre', exact: true })).toBeVisible()
  await expect(page.getByText('Nothing is waiting to sync.')).toBeVisible()
})
