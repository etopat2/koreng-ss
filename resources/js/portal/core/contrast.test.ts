import { describe, expect, it } from 'vitest'
import { contrastRatio, hasReadableContrast } from './contrast'

describe('brand contrast guidance', () => {
  it('checks WCAG contrast against a white page', () => {
    expect(contrastRatio('#C8203F')).toBeGreaterThan(4.5)
    expect(hasReadableContrast('#F4B01E')).toBe(false)
  })
  it('rejects malformed colour values', () => expect(contrastRatio('crimson')).toBe(0))
})
