import { expect, test, type Browser, type Page } from '@playwright/test'
import { mkdir } from 'node:fs/promises'
import { resolve } from 'node:path'

const viewports = [
  { name: '360', width: 360, height: 800 },
  { name: '768', width: 768, height: 1024 },
  { name: '1280', width: 1280, height: 900 },
]
const themes = ['light', 'dark'] as const
const stage = process.env.SHOT_STAGE === 'after' ? 'after' : 'before'
const onlyShot = process.env.SHOT_ONLY
const outputDirectory = resolve('docs/qa/phase-1/shots', stage)

async function installPortalMocks(page: Page) {
  await page.route('**/api/v1/**', async route => {
    const url = new URL(route.request().url())
    if (url.pathname.endsWith('/health')) {
      await route.fulfill({ json: { data: { version: 'shots' }, meta: {} } })
      return
    }
    if (url.pathname.endsWith('/auth/login')) {
      await route.fulfill({
        json: {
          data: {
            token: 'shots-local-token',
            user: { id: 'shots-admin', name: 'Demo Administrator' },
            roles: ['System Administrator'],
            permissions: ['settings.view', 'settings.manage', 'users.view', 'users.manage', 'cms.view', 'cms.edit', 'sync.view', 'students.view', 'students.manage', 'students.import', 'admissions.view', 'admissions.manage', 'admissions.review', 'admissions.approve'],
            settings: { features: {} },
          },
        },
      })
      return
    }

    if (url.pathname.endsWith('/settings/setup')) {
      await route.fulfill({ json: { data: { completed: true } } })
      return
    }

    if (url.pathname.endsWith('/settings/brand')) {
      await route.fulfill({ json: { data: {
        'logo.crest': '/brand/koreng-crest.svg', 'logo.horizontal': '/brand/koreng-logo-horizontal.svg', 'logo.mark': '/brand/koreng-mark.svg',
        tagline: 'Unity Fosters Change', font: 'source-sans-3', 'colors.crimson': '#C8203F', 'colors.crimson-700': '#A91834',
        'colors.ribbon': '#EB2351', 'colors.navy': '#23405F', 'colors.navy-900': '#15293F', 'colors.navy-100': '#E3EAF2',
        'colors.green': '#1E7A3C', 'colors.green-bright': '#00A04A', 'colors.green-tint': '#E3F4E9', 'colors.sky': '#3F99CB',
        'colors.sky-text': '#1F6F9F', 'colors.sky-tint': '#E6F2F9', 'colors.gold': '#F4B01E', 'colors.gold-tint': '#FEF3D6',
        'colors.coral': '#EB4342', 'colors.ink': '#14202B', 'colors.slate': '#5B6B7A', 'colors.line': '#DCE4EC', 'colors.mist': '#F4F7FA',
      }, meta: {} } })
      return
    }

    if (url.pathname.endsWith('/settings/school')) {
      await route.fulfill({ json: { data: {
        name: 'Koreng Secondary School', short_name: 'Koreng SS', motto: 'Unity Fosters Change', established_year: 2017,
        village: 'Koreng Village', parish: 'Koreng Parish', sub_county: 'Kangole Sub-county', district: 'Bukedea District', country: 'Uganda',
      }, meta: {} } })
      return
    }

    if (url.pathname.endsWith('/settings/assessment')) {
      await route.fulfill({ json: { data: { configuration: { version: 1, types: [{ code: 'CA', name: 'Coursework', weight: 40 }, { code: 'EXAM', name: 'End of term exam', weight: 60 }], scales: ['percentage', 'competency_0_3'], aggregation: 'weighted_average' } }, meta: {} } })
      return
    }

    if (url.pathname.endsWith('/users')) {
      await route.fulfill({ json: { data: [{ id: 'shots-user', name: 'Demo Administrator', username: 'demo.admin', phone: '+256700000000', status: 'active', roles: [{ id: 'admin-role', name: 'System Administrator' }] }], meta: {} } })
      return
    }
    if (url.pathname.endsWith('/admissions/intakes')) {
      await route.fulfill({ json: { data: [{ id: '01JADMISSIONINTAKE0000000000', name: '2027 S.1 entry', year: 2027, level: 'S1', seats: 30, published: true, applications_count: 12 }], meta: {} } })
      return
    }
    if (url.pathname.endsWith('/admissions/applications')) {
      await route.fulfill({ json: { data: { data: [{ id: '01JADMISSIONAPPLICATION00', application_no: 'KSS-27-ABCD1234', first_name: 'Amina', last_name: 'Akello', guardian_name: 'Mary Akello', guardian_phone: '+256772123456', parish: 'Koreng', status: 'received', intake: { name: '2027 S.1 entry' } }] }, meta: {} } })
      return
    }
    if (url.pathname.endsWith('/devices')) {
      await route.fulfill({ json: { data: [{ id: 'shots-device', name: 'Office Android', platform: 'Android', last_seen_at: '2026-12-15T08:00:00Z', revoked_at: null, app_version: '0.1.1', storage_used_bytes: 950_000_000, storage_quota_bytes: 1_000_000_000, queued_mutations: 8, queued_uploads: 2, last_reported_at: '2026-12-15T08:00:00Z', sync_last_at: '2026-12-15T07:55:00Z', user: { name: 'Demo Administrator' } }], meta: {} } })
      return
    }
    if (url.pathname.endsWith('/roles')) {
      await route.fulfill({ json: { data: { roles: [], registry: {} }, meta: {} } })
      return
    }

    if (url.pathname.endsWith('/integrations/sms')) {
      await route.fulfill({ json: { data: { enabled: true, live_enabled: false, username: { configured: true }, api_key: { configured: true }, delivery_report_secret: { configured: false }, last_test_at: null, status: 'simulation' }, meta: {} } })
      return
    }
    if (url.pathname.endsWith('/integrations/schoolpay')) {
      await route.fulfill({ json: { data: { live_enabled: false, api_password: { configured: false }, last_test_at: null, status: 'simulation' }, meta: {} } })
      return
    }
    if (url.pathname.endsWith('/settings/sms')) {
      await route.fulfill({ json: { data: { enabled: true, live_enabled: false, provider: 'africas_talking', sender_id: 'KORENGSS', environment: 'sandbox', price_per_sms_ugx: 35, quiet_hours: { start: '20:00', end: '07:00' }, daily_cap: 100, callback_url: '', opt_out_numbers: [], templates: [{ event: 'general_notice', name: 'General school notice', text: '{{school.name}}: ', enabled: true }] }, meta: {} } })
      return
    }
    if (url.pathname.endsWith('/settings/schoolpay')) {
      await route.fulfill({ json: { data: { live_enabled: false, school_code: '', base_url: 'https://schoolpay.co.ug', sync_interval_minutes: 15, look_back_days: 7 }, meta: {} } })
      return
    }
    if (url.pathname.endsWith('/sms/messages') || url.pathname.endsWith('/schoolpay/provider-transactions')) {
      await route.fulfill({ json: { data: [], meta: {} } })
      return
    }

    if (url.pathname.includes('/academics/')) {
      await route.fulfill({ json: { data: [], meta: {} } })
      return
    }

    await route.fulfill({ json: { data: {}, meta: {} } })
  })
}

async function capture(page: Page, name: string, viewport: string, theme: string) {
  if (onlyShot && name !== onlyShot) return
  const path = resolve(outputDirectory, `${name}-${viewport}-${theme}.png`)
  await page.waitForTimeout(250)
  await page.screenshot({ path, fullPage: true, animations: 'disabled' })
}

async function navigateSpa(page: Page, path: string) {
  await page.evaluate(nextPath => {
    window.history.pushState({}, '', nextPath)
    window.dispatchEvent(new PopStateEvent('popstate'))
  }, path)
  await expect(page).toHaveURL(new RegExp(`${path.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}$`))
}

async function capturePortalSet(browser: Browser, viewport: (typeof viewports)[number], theme: (typeof themes)[number]) {
  const context = await browser.newContext({ baseURL: 'http://127.0.0.1:8000', viewport: { width: viewport.width, height: viewport.height }, colorScheme: theme })
  const page = await context.newPage()
  await installPortalMocks(page)

  await page.goto('/portal/login')
  await expect(page.getByRole('heading', { name: 'Welcome to Koreng SS' })).toBeVisible()
  await capture(page, 'login', viewport.name, theme)

  await page.getByLabel('Username or phone number').fill('demo.admin')
  await page.getByLabel('Password', { exact: true }).fill('shots-password')
  await page.getByRole('button', { name: 'Sign in' }).click()
  await expect(page.getByRole('heading', { name: 'Set your device PIN' })).toBeVisible()
  await page.getByLabel('New PIN').fill('7351')
  await page.getByLabel('Enter the PIN again').fill('7351')
  await page.getByRole('button', { name: 'Save PIN' }).click()
  await expect(page.getByRole('heading', { name: /Good .*Demo/i })).toBeVisible({ timeout: 30_000 })
  await capture(page, 'home', viewport.name, theme)

  await page.getByRole('button', { name: /account menu/i }).click()
  await page.getByRole('button', { name: 'Lock app' }).click()
  await expect(page.getByRole('heading', { name: 'Unlock Koreng SS' })).toBeVisible()
  await capture(page, 'lock-screen', viewport.name, theme)
  await page.getByLabel('Device PIN').fill('7351')
  await page.getByRole('button', { name: 'Unlock' }).click()
  await expect(page.getByRole('heading', { name: /Good .*Demo/i })).toBeVisible({ timeout: 30_000 })

  const routes = [
    ['settings', '/portal/settings', 'Settings'],
    ['settings-brand', '/portal/settings/brand', 'Brand'],
    ['settings-calendar', '/portal/settings/calendar', 'Academic calendar'],
    ['settings-structure', '/portal/settings/structure', 'Academic structure'],
    ['settings-assessment', '/portal/settings/assessment', 'Assessment setup'],
    ['settings-templates', '/portal/settings/templates', 'School documents'],
    ['settings-audit', '/portal/settings/audit', 'Settings audit'],
    ['settings-integrations', '/portal/settings/integrations', 'Integrations'],
    ['settings-integrations-sms', '/portal/settings/integrations/sms', 'SMS messaging'],
    ['settings-integrations-schoolpay', '/portal/settings/integrations/schoolpay', 'SchoolPay'],
    ['settings-users', '/portal/settings/users', 'Users and devices'],
    ['news-editor', '/portal/news/new', 'News'],
    ['notice-editor', '/portal/notices/new', 'Notices'],
    ['sync-centre', '/portal/sync', 'Sync Centre'],
    ['students', '/portal/students', 'Learners'],
    ['student-new', '/portal/students/new', 'Add learner'],
    ['admissions', '/portal/admissions', 'Admission calls and applications'],
  ] as const

  const selectedRoutes = onlyShot === 'settings-sms'
    ? [['settings-sms', '/portal/settings/sms', 'SMS settings']] as const
    : routes.filter(([name]) => !onlyShot || name === onlyShot)
  for (const [name, route, heading] of selectedRoutes) {
    await navigateSpa(page, route)
    await expect(page.getByRole('heading', { name: heading, exact: true })).toBeVisible()
    if (name === 'settings-calendar') await expect(page.getByRole('alert')).toHaveCount(0)
    await capture(page, name, viewport.name, theme)
    if (name === 'settings-structure') {
      await page.getByRole('button', { name: 'Classes', exact: true }).click()
      await capture(page, 'settings-classes', viewport.name, theme)
    }
  }

  await page.goto('/portal/_styleguide')
  await expect(page).toHaveTitle(/style guide/i)
  await capture(page, 'style-guide', viewport.name, theme)

  await page.goto('/')
  await expect(page).toHaveTitle(/.+/)
  await capture(page, 'public-home', viewport.name, theme)

  const publicPages = [
    ['public-apply', '/apply', 'Apply for a place'],
    ['public-admission-track', '/admissions/track', 'Check an application'],
    ['public-news', '/news', 'News'],
    ['public-vacancies', '/vacancies', 'Vacancies'],
    ['public-events', '/events', 'Events'],
    ['public-gallery', '/gallery', 'Gallery'],
    ['public-contact', '/contact', 'Contact the school'],
    ['public-support', '/support-koreng', 'Support Koreng'],
  ] as const
  for (const [name, path, heading] of publicPages.filter(([name]) => !onlyShot || name === onlyShot)) {
    await page.goto(path)
    await expect(page.locator('h1').first()).toHaveText(heading)
    await capture(page, name, viewport.name, theme)
  }

  await context.close()
}

test(`capture ${stage} screens at all requested viewport and theme combinations`, async ({ browser }, testInfo) => {
  test.skip(process.env.RUN_SHOTS !== 'true', 'Run the complete screenshot matrix with npm run shots.')
  test.skip(testInfo.project.name === 'chromium-mobile', 'The desktop project captures all viewport widths in the screenshot matrix.')
  test.setTimeout(600_000)
  await mkdir(outputDirectory, { recursive: true })

  for (const viewport of viewports) {
    for (const theme of themes) {
      await capturePortalSet(browser, viewport, theme)
    }
  }
})
