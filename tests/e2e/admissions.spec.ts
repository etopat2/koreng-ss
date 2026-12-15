import { expect, test } from '@playwright/test'

test('public admission application queues offline and confirms after reconnect', async ({ page, context }) => {
  let connected = true
  await page.route('**/api/v1/admissions/intakes/public', route => route.fulfill({ json: { data: [{ id: '01JADMISSIONINTAKE0000000000', name: '2027 S.1 entry', level: 'S1', year: 2027 }], meta: {} } }))
  await page.route('**/api/v1/admissions/apply', route => connected
    ? route.fulfill({ json: { data: { application_no: 'KSS-27-ABCD1234', status: 'received' }, meta: {} }, status: 201 })
    : route.abort('failed'))
  await page.goto('/apply')
  await page.getByLabel('Intake').selectOption('01JADMISSIONINTAKE0000000000')
  await page.getByLabel('First name').fill('Amina')
  await page.getByLabel('Last name').fill('Akello')
  await page.getByRole('button', { name: 'Next: parent or guardian' }).click()
  await page.getByLabel('Parent or guardian name').fill('Mary Akello')
  await page.getByLabel('Phone number').fill('0772123456')
  await context.setOffline(true)
  connected = false
  await page.getByRole('button', { name: 'Send application' }).click()
  await expect(page.getByText('Saved on this device. We will send it when you are online.')).toBeVisible()
  await context.setOffline(false)
  connected = true
  await expect(page.getByText(/Application received\. Your number is KSS-27-ABCD1234/)).toBeVisible()
})
