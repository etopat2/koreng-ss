import AxeBuilder from '@axe-core/playwright'
import { expect, test } from '@playwright/test'

const publicPages = [
  '/', '/about', '/history', '/leadership', '/staff', '/academics', '/admissions', '/fees',
  '/student-life', '/news', '/events', '/gallery', '/downloads', '/vacancies', '/results',
  '/friends-and-partners', '/support-koreng', '/contact', '/privacy',
]

async function openSyncCentre(page: import('@playwright/test').Page) {
  if ((page.viewportSize()?.width || 1024) < 768) {
    await page.getByRole('button', { name: 'More' }).click()
    await page.getByRole('link', { name: 'Sync Centre', exact: true }).click()
    return
  }
  await page.getByRole('link', { name: 'Sync Centre', exact: true }).click()
}

test('public pages have no automated axe violations', async ({ page }) => {
  test.setTimeout(120_000)
  for (const path of publicPages) {
    await page.goto(path)
    const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze()
    expect(results.violations.map(({ id, impact, help, nodes }) => ({ id, impact, help, nodes: nodes.map(node => ({ target: node.target, summary: node.failureSummary })) })), `axe violations on ${path}`).toEqual([])
  }
})

test('portal login has no automated axe violations', async ({ page }) => {
  await page.goto('/portal/login')
  const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze()
  expect(results.violations.map(({ id, impact, help, nodes }) => ({ id, impact, help, nodes: nodes.map(node => ({ target: node.target, summary: node.failureSummary })) }))).toEqual([])
})

test('portal sync centre has no automated axe violations', async ({ page }) => {
  await page.addInitScript(() => {
    const realFetch = window.fetch.bind(window)
    window.fetch = async (input, init) => {
      const url = String(input)
      if (url.includes('/api/v1/health')) return new Response('{"data":{"version":"test"}}', { status: 200, headers: { 'Content-Type': 'application/json' } })
      if (url.includes('/api/v1/settings/public')) return new Response('{"data":{}}', { status: 200, headers: { 'Content-Type': 'application/json' } })
      if (url.includes('/api/v1/auth/login')) return new Response(JSON.stringify({ data: { token: 'axe-test-token', user: { id: 'axe-admin', name: 'QA Administrator' }, roles: ['System Administrator'], permissions: ['cms.view', 'cms.edit', 'sync.view'], settings: {} } }), { status: 200, headers: { 'Content-Type': 'application/json' } })
      return realFetch(input, init)
    }
  })
  await page.goto('/portal/login')
  await page.getByLabel('Username or phone number').fill('qa.admin')
  await page.getByLabel('Password', { exact: true }).fill('test-password')
  await page.getByRole('button', { name: 'Sign in' }).click()
  await page.getByLabel('New PIN').fill('7351')
  await page.getByLabel('Enter the PIN again').fill('7351')
  await page.getByRole('button', { name: 'Save PIN' }).click()
  await openSyncCentre(page)
  await expect(page.getByRole('heading', { name: 'Sync Centre', exact: true })).toBeVisible({ timeout: 30_000 })
  const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze()
  expect(results.violations.map(({ id, impact, help, nodes }) => ({ id, impact, help, nodes: nodes.map(node => ({ target: node.target, summary: node.failureSummary })) }))).toEqual([])
})
