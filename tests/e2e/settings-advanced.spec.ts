import { expect, test } from '@playwright/test'

test('finishes first-run setup, changes feature switches and edits a grading copy', async ({ page }) => {
  test.setTimeout(120_000)
  let setup: Record<string, unknown> = { current_step: 0, completed: false, skipped_steps: [] }
  let features: Record<string, unknown> = { 'boarding.enabled': true, 'sms.enabled': false, 'alevel.enabled': false, 'library.enabled': false, 'health.enabled': false, 'inventory.enabled': false, 'transport.enabled': false, 'alumni.enabled': false, 'donations.enabled': false }
  const original = { id: '01J00000000000000000000001', code: 'G1', name: 'O-Level 9-point', description: 'Seeded scheme', bands: [{ id: '01J00000000000000000000002', code: 'D1', label: 'Excellent', minimum: 80, maximum: 100, points: 1, descriptor: 'Excellent', sort_order: 0 }], aggregation_rules: [{ code: 'default', configuration: { best_subjects: 8 } }] }
  let copied: Record<string, any> | null = null
  await page.route('**/api/v1/**', async route => {
    const url = new URL(route.request().url())
    const path = url.pathname
    const method = route.request().method()
    if (path.endsWith('/auth/login')) { await route.fulfill({ json: { data: { token: 'advanced-test-token', user: { id: 'admin-1', name: 'School Admin' }, roles: ['System Administrator'], permissions: ['settings.view', 'settings.manage', 'users.manage', 'users.view'], settings: {} } } }); return }
    if (path.endsWith('/settings/public')) { await route.fulfill({ json: { data: {} } }); return }
    if (path.endsWith('/settings/setup') && method === 'GET') { await route.fulfill({ json: { data: setup } }); return }
    if (path.endsWith('/settings/setup') && method === 'PUT') { setup = { ...setup, ...(route.request().postDataJSON().data as object) }; await route.fulfill({ json: { data: setup } }); return }
    if (path.endsWith('/settings/features') && method === 'GET') { await route.fulfill({ json: { data: features } }); return }
    if (path.endsWith('/settings/features') && method === 'PUT') { features = { ...features, ...(route.request().postDataJSON().data as object) }; await route.fulfill({ json: { data: features } }); return }
    if (path.endsWith('/settings/reports') && method === 'GET') { await route.fulfill({ json: { data: { grading_scheme: 'G1', report_format: 'R1', level_schemes: {}, level_formats: {} } } }); return }
    if (path.endsWith('/settings/reports') && method === 'PUT') { await route.fulfill({ json: { data: { grading_scheme: 'G1', report_format: 'R1', level_schemes: {}, level_formats: {}, ...route.request().postDataJSON().data } } }); return }
    if (path.endsWith('/settings/advanced/schemes') && method === 'GET') { await route.fulfill({ json: { data: copied ? [original, copied] : [original] } }); return }
    if (path.endsWith('/settings/advanced/formats')) { await route.fulfill({ json: { data: [{ id: 'format-1', code: 'R1', name: 'Classic Term Report', description: 'One-page report' }] } }); return }
    if (path.endsWith('/academics/levels')) { await route.fulfill({ json: { data: [{ id: 'level-1', code: 'S1', name: 'Senior 1' }] } }); return }
    if (path.endsWith('/academics/years')) { await route.fulfill({ json: { data: [{ id: 'year-1', name: '2026', active: true }] } }); return }
    if (path.includes('/grading-schemes/') && path.endsWith('/copy')) { copied = { ...original, id: '01J00000000000000000000003', code: 'G1-COPY-1', name: 'O-Level 9-point (copy)', bands: original.bands.map(band => ({ ...band, id: '01J00000000000000000000004' })) }; await route.fulfill({ status: 201, json: { data: copied } }); return }
    if (path.endsWith('/grading-schemes/01J00000000000000000000003') && method === 'PUT') { copied = { ...copied, ...route.request().postDataJSON() }; await route.fulfill({ json: { data: copied } }); return }
    await route.continue()
  })

  await page.goto('/portal/login')
  await page.getByLabel('Username or phone number').fill('admin')
  await page.getByLabel('Password', { exact: true }).fill('test-password')
  await page.getByRole('button', { name: 'Sign in' }).click()
  await page.getByLabel('New PIN').fill('7351')
  await page.getByLabel('Enter the PIN again').fill('7351')
  await page.getByRole('button', { name: 'Save PIN' }).click({ timeout: 30_000 })
  await expect(page.getByRole('heading', { name: 'School profile' })).toBeVisible({ timeout: 30_000 })
  for (let step = 0; step < 9; step++) await page.getByRole('button', { name: /continue|skip this optional step/i }).click()
  await page.getByRole('button', { name: 'Finish setup' }).click()
  await expect(page.getByRole('heading', { name: 'Setup is complete' })).toBeVisible()

  await page.getByRole('link', { name: 'Features', exact: true }).click()
  await page.getByLabel('Library enabled').check()
  await page.getByRole('button', { name: 'Save feature switches' }).click()
  await expect(page.getByText('Settings saved.')).toBeVisible()
  expect(features['library.enabled']).toBe(true)

  await page.getByRole('link', { name: 'Grading and reports', exact: true }).click()
  await page.getByRole('button', { name: 'Edit as a copy' }).click()
  await expect(page.getByRole('button', { name: 'Save copied scheme' })).toBeVisible()
  await page.getByLabel('Copy name').fill('Koreng G1 variant')
  await page.getByRole('button', { name: 'Save copied scheme' }).click()
  await expect(page.getByText('Your copied grading system was saved. The original remains unchanged.')).toBeVisible()
  expect(original.name).toBe('O-Level 9-point')
  expect(copied?.name).toBe('Koreng G1 variant')
})
