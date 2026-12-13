export const CMS_BLOCK_TYPES = ['heading', 'text', 'image', 'gallery', 'button', 'accordion', 'table', 'map', 'quote', 'key-figures', 'timeline'] as const
export type CmsBlockType = typeof CMS_BLOCK_TYPES[number]
export type CmsBlockDraft = { id?: string; type: CmsBlockType; heading: string; body: string; data?: Record<string, unknown> }

export function moveBlock(blocks: CmsBlockDraft[], from: number, to: number): CmsBlockDraft[] {
  if (from < 0 || from >= blocks.length || to < 0 || to >= blocks.length || from === to) return [...blocks]
  const result = [...blocks]
  const [item] = result.splice(from, 1)
  if (item) result.splice(to, 0, item)
  return result
}

export function isDueForPublishing(scheduledAt: string | null | undefined, now = new Date()): boolean {
  if (!scheduledAt) return true
  const date = new Date(scheduledAt)
  return !Number.isNaN(date.getTime()) && date <= now
}
