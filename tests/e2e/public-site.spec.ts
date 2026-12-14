import { expect, test } from '@playwright/test'

test('public site stays readable on a narrow, slow connection', async ({ page, browserName }) => {
  await page.setViewportSize({ width: 360, height: 800 })
  if (browserName === 'chromium') {
    const session = await page.context().newCDPSession(page)
    await session.send('Network.enable')
    await session.send('Network.emulateNetworkConditions', {
      offline: false,
      latency: 400,
      downloadThroughput: 400_000,
      uploadThroughput: 200_000,
      connectionType: 'cellular3g',
    })
  }
  await page.goto('/')
  await expect(page.getByRole('heading', { name: 'Unity Fosters Change' })).toBeVisible()
  await expect(page.getByRole('link', { name: 'Ask about admission' }).first()).toBeVisible()
  const cookieNotice = page.getByRole('complementary', { name: 'Cookie choices' })
  await expect(cookieNotice).toBeVisible()
  await cookieNotice.getByRole('button', { name: 'Essential only' }).click()
  await expect(cookieNotice).toBeHidden()
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(360)
  await page.getByRole('link', { name: 'Contact', exact: true }).click()
  await expect(page.getByRole('heading', { name: 'Contact the school' })).toBeVisible()
  await expect(page.locator('form.enquiry-form[method="post"]')).toBeVisible()
})
