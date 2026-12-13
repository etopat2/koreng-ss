import { describe, expect, it } from 'vitest'
import { contrastRatio, ensureContrastColor, hasReadableContrast } from './contrast'

describe('brand contrast guidance', () => {
  it('checks WCAG contrast against a white page', () => {
    expect(contrastRatio('#C8203F')).toBeGreaterThan(4.5)
    expect(hasReadableContrast('#F4B01E')).toBe(false)
  })
  it('rejects malformed colour values', () => expect(contrastRatio('crimson')).toBe(0))
  it('adjusts brand colors for readable light and dark surfaces', () => {
    const light = ensureContrastColor('#F4B01E', '#FFFFFF')
    const dark = ensureContrastColor('#C8203F', '#13263A')
    expect(hasReadableContrast(light, '#FFFFFF')).toBe(true)
    expect(hasReadableContrast(dark, '#13263A')).toBe(true)
  })
  it('leaves colors with sufficient contrast unchanged', () => expect(ensureContrastColor('#C8203F', '#FFFFFF')).toBe('#C8203F'))
})
