import { mkdir } from 'node:fs/promises'
import { chromium } from '@playwright/test'
import { env } from 'node:process'

const baseUrl = env.KSS_STYLEGUIDE_URL ?? 'http://127.0.0.1:8000/portal/_styleguide'
const outputDir = 'docs/qa/phase-1'
await mkdir(outputDir, { recursive: true })
const browser = await chromium.launch({ headless: true })

try {
  for (const width of [360, 768, 1280]) {
    const page = await browser.newPage({ viewport: { width, height: 1000 } })
    const response = await page.goto(baseUrl, { waitUntil: 'networkidle' })
    if (!response?.ok()) throw new Error(`Style guide returned ${response?.status() ?? 'no response'}`)
    await page.locator('.sg-preview').waitFor()
    await page.screenshot({ path: `${outputDir}/styleguide-${width}.png`, fullPage: true })
    await page.close()
  }
} finally {
  await browser.close()
}

