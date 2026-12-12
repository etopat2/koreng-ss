import { expect, test } from '@playwright/test'

test('home page loads on desktop and mobile viewports', async ({ page }) => {
  const response = await page.goto('/')

  expect(response?.ok()).toBeTruthy()
  await expect(page).toHaveTitle(/.+/)
  await expect(page.locator('body')).not.toBeEmpty()
})

test('brand preview fits the requested viewport widths', async ({ page }, testInfo) => {
  await page.goto('/_brand')

  for (const width of [360, 768, 1280]) {
    await page.setViewportSize({ width, height: 900 })
    await expect(page.getByRole('heading', { name: 'Koreng brand tokens' })).toBeVisible()
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(width)
    await page.screenshot({
      path: `test-results/${testInfo.project.name}-brand-${width}.png`,
      fullPage: true,
    })
  }
})
