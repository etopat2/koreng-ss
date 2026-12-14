import { spawnSync } from 'node:child_process'
import { resolve } from 'node:path'

const stage = process.argv[2] === 'after' ? 'after' : 'before'
const playwrightCli = resolve('node_modules/@playwright/test/cli.js')
const result = spawnSync(process.execPath, [playwrightCli, 'test', 'tests/e2e/shots.spec.ts', '--project=chromium'], {
  cwd: process.cwd(),
  env: { ...process.env, SHOT_STAGE: stage, RUN_SHOTS: 'true' },
  stdio: 'inherit',
})

process.exit(result.status ?? 1)
