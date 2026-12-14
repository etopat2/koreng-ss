import { gzipSync } from 'node:zlib'
import { readFile } from 'node:fs/promises'
import { resolve } from 'node:path'

const manifestPath = resolve('public/build/manifest.json')
const manifest = JSON.parse(await readFile(manifestPath, 'utf8'))
const entry = manifest['resources/js/app.ts']
const budget = Number(process.env.PORTAL_JS_BUDGET_KB ?? 180) * 1024

if (!entry?.isEntry) {
  console.error('Could not find the portal app entry in public/build/manifest.json. Run npm run build first.')
  process.exit(1)
}

const visited = new Set()
const assets = []
async function collect(key) {
  if (visited.has(key)) return
  visited.add(key)
  const item = manifest[key]
  if (!item) throw new Error(`Missing manifest import: ${key}`)
  if (item.file.endsWith('.js')) {
    const path = resolve('public/build', item.file)
    const source = await readFile(path)
    assets.push({ file: item.file, raw: source.byteLength, gzip: gzipSync(source).byteLength })
  }
  for (const imported of item.imports ?? []) await collect(imported)
}

await collect('resources/js/app.ts')
const total = assets.reduce((sum, asset) => sum + asset.gzip, 0)
console.log('Portal initial route JavaScript (static import graph)')
for (const asset of assets) console.log(`  ${(asset.gzip / 1024).toFixed(2)} KB gzip  ${asset.file}`)
console.log(`Total: ${(total / 1024).toFixed(2)} KB gzip / ${(budget / 1024).toFixed(0)} KB budget`)
if (total > budget) {
  console.error('Portal initial route JavaScript exceeds its gzip budget.')
  process.exitCode = 1
}
