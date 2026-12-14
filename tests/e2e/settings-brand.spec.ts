import { expect, test } from '@playwright/test'

test('brand colour and tagline update the portal without a rebuild', async ({ page }) => {
  test.setTimeout(60_000)
  let brand: Record<string, unknown> = {
    'logo.crest': '/brand/koreng-crest.svg', 'logo.horizontal': '/brand/koreng-logo-horizontal.svg',
    tagline: 'Unity Fosters Change', strapline: '', 'colors.crimson': '#C8203F', font: 'source-sans-3',
    letterhead_lines: [], signature_image: '', stamp_image: '',
  }
  await page.route('**/api/v1/**', async route => {
    const url = new URL(route.request().url())
    if (url.pathname.endsWith('/auth/login')) {
      await route.fulfill({ json: { data: { token: 'settings-test-token', user: { id: 'admin-1', name: 'School Admin' }, roles: ['System Administrator'], permissions: ['settings.view', 'settings.manage'], settings: {} } } }); return
    }
    if (url.pathname.endsWith('/settings/public')) { await route.fulfill({ json: { data: { brand } } }); return }
    if (url.pathname.endsWith('/settings/brand/media') && route.request().method() === 'POST') { await route.fulfill({ status: 201, json: { data: { id: '01J1KORENGBRANDASSET000001', purpose: 'crest', setting_value: '/brand-media/01J1KORENGBRANDASSET000001', widths: [480, 960], image_ready: true }, meta: {} } }); return }
    if (url.pathname.endsWith('/settings/brand') && route.request().method() === 'GET') { await route.fulfill({ json: { data: brand } }); return }
    if (url.pathname.endsWith('/settings/brand') && route.request().method() === 'PUT') {
      brand = route.request().postDataJSON().data as Record<string, unknown>
      await route.fulfill({ json: { data: brand } }); return
    }
    await route.continue()
  })
  await page.route('**/theme.css', route => route.fulfill({ contentType: 'text/css', body: `:root{--kss-crimson:${brand['colors.crimson']}}` }))
  await page.goto('/portal/login')
  await page.getByLabel('Username or phone number').fill('admin')
  await page.getByLabel('Password', { exact: true }).fill('test-password')
  await page.getByRole('button', { name: 'Sign in' }).click()
  await page.getByLabel('New PIN').fill('7351')
  await page.getByLabel('Enter the PIN again').fill('7351')
  await page.getByRole('button', { name: 'Save PIN' }).click()
  await page.getByRole('link', { name: 'Settings' }).last().click()
  await page.getByRole('link', { name: 'Brand', exact: true }).click()
  await page.getByLabel('Tagline').fill('Learning opens new doors')
  await page.getByLabel('Crop zoom for the next image').fill('1.4')
  await page.getByLabel('Upload Crest image URL').setInputFiles('public/brand/koreng-crest-512.png')
  await expect(page.getByText('Cropped image ready. Save settings to use it across the school.')).toBeVisible()
  await expect(page.getByRole('complementary').getByRole('img', { name: 'Crest on dark background' })).toHaveAttribute('src', /^blob:/)
  await page.getByLabel('crimson', { exact: true }).evaluate(element => {
    const input = element as HTMLInputElement
    input.value = '#23405F'
    input.dispatchEvent(new Event('input', { bubbles: true }))
  })
  await page.getByRole('button', { name: 'Save settings' }).focus()
  await page.keyboard.press('Enter')
  await expect(page.getByText('Settings saved. The school look is updated.')).toBeVisible({ timeout: 20_000 })
  await expect(page.locator('html')).toHaveCSS('--kss-crimson', '#23405f')
  await expect(page.getByRole('complementary').getByText('Learning opens new doors').first()).toBeVisible()
})
