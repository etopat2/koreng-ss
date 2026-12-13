import { describe, expect, it } from 'vitest'
import { isDueForPublishing, moveBlock } from './editor'

describe('CMS editor helpers', () => {
  it('moves blocks into the requested order without mutating the original', () => {
    const blocks = [{ type: 'text' as const, heading: 'One', body: '' }, { type: 'quote' as const, heading: 'Two', body: '' }]
    expect(moveBlock(blocks, 0, 1).map(block => block.heading)).toEqual(['Two', 'One'])
    expect(blocks.map(block => block.heading)).toEqual(['One', 'Two'])
  })

  it('marks scheduled content publishable only when its time has arrived', () => {
    expect(isDueForPublishing('2027-01-01T12:00:00Z', new Date('2027-01-01T11:59:00Z'))).toBe(false)
    expect(isDueForPublishing('2027-01-01T12:00:00Z', new Date('2027-01-01T12:00:00Z'))).toBe(true)
    expect(isDueForPublishing(null)).toBe(true)
  })
})
