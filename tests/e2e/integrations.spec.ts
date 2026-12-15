import { expect, test } from '@playwright/test'

test('integration settings keep live off until confirmed and show the simulated SMS outbox', async ({ page }) => {
  const smsSettings: Record<string, unknown> = { enabled: true, live_enabled: false, provider: 'africas_talking', environment: 'sandbox', sender_id: 'KORENGSS', username: { configured: false }, api_key: { configured: false }, delivery_report_secret: { configured: false }, price_per_sms_ugx: 30, quiet_hours: { start: '20:00', end: '07:00' }, daily_cap: 100, callback_url: '', opt_out_numbers: [], templates: [{ event: 'general_notice', name: 'General school notice', text: '{{school.name}}: ', enabled: true }] }
  let queued = false
  await page.route('**/api/v1/**', async route => {
    const url = new URL(route.request().url())
    const method = route.request().method()
    if (url.pathname.endsWith('/auth/login')) {
      await route.fulfill({ json: { data: { token: 'integration-test-token', user: { id: 'admin-1', name: 'School Admin', phone: '+256700000001' }, roles: ['System Administrator'], permissions: ['settings.view', 'settings.manage'], settings: {} } } }); return
    }
    if (url.pathname.endsWith('/settings/public')) { await route.fulfill({ json: { data: {} } }); return }
    if (url.pathname.endsWith('/settings/setup')) { await route.fulfill({ json: { data: { completed: true } } }); return }
    if (url.pathname.endsWith('/integrations/sms') && method === 'GET') { await route.fulfill({ json: { data: { status: smsSettings.live_enabled ? 'live' : 'simulation', live_enabled: smsSettings.live_enabled, enabled: smsSettings.enabled, username: smsSettings.username, api_key: smsSettings.api_key, delivery_report_secret: smsSettings.delivery_report_secret, last_test_at: new Date().toISOString() }, meta: {} } }); return }
    if (url.pathname.endsWith('/settings/sms') && method === 'GET') { await route.fulfill({ json: { data: smsSettings } }); return }
    if (url.pathname.endsWith('/sms/messages') && method === 'GET') { await route.fulfill({ json: { data: queued ? [{ id: 'message-1', status: 'held_simulation', recipient: '+256700000001', message: 'School notice', segments: 1 }] : [], meta: {} } }); return }
    if (url.pathname.endsWith('/sms/messages') && method === 'POST') { queued = true; await route.fulfill({ status: 201, json: { data: { status: 'held_simulation' }, meta: { message: 'Not sent - live SMS is off' } } }); return }
    if (url.pathname.endsWith('/integrations/sms/live') && method === 'POST') { smsSettings.live_enabled = route.request().postDataJSON().enabled; await route.fulfill({ json: { data: { live_enabled: smsSettings.live_enabled }, meta: {} } }); return }
    await route.fulfill({ json: { data: {}, meta: {} } })
  })

  await page.goto('/portal/login')
  await page.getByLabel('Username or phone number').fill('admin')
  await page.getByLabel('Password', { exact: true }).fill('test-password')
  await page.getByRole('button', { name: 'Sign in' }).click()
  await page.getByLabel('New PIN').fill('7351')
  await page.getByLabel('Enter the PIN again').fill('7351')
  await page.getByRole('button', { name: 'Save PIN' }).click({ timeout: 30_000 })
  await expect(page.getByRole('heading', { name: /Good .*School/i })).toBeVisible({ timeout: 30_000 })
  await page.evaluate(() => {
    window.history.pushState({}, '', '/portal/settings/integrations/sms')
    window.dispatchEvent(new PopStateEvent('popstate'))
  })
  await expect(page.getByRole('heading', { name: 'SMS messaging' })).toBeVisible()
  await expect(page.getByText('Simulation', { exact: true })).toBeVisible()
  await page.getByLabel('Recipient in Uganda').fill('+256700000001')
  await page.getByLabel('Message', { exact: true }).fill('School notice')
  await page.getByRole('button', { name: 'Queue SMS' }).click()
  await expect(page.getByText('Not sent - live SMS is off', { exact: true })).toBeVisible()
  await expect(page.getByText('+256700000001', { exact: false })).toBeVisible()
})
