import { beforeEach, describe, expect, it } from 'vitest'
import { HAPTICS_STORAGE_KEY, hapticsEnabled, setHapticsEnabled, staggerDelay } from './motion'

describe('motion preferences', () => {
  beforeEach(() => localStorage.clear())

  it('keeps haptics off until the user enables them', () => {
    expect(hapticsEnabled()).toBe(false)
    setHapticsEnabled(true)
    expect(localStorage.getItem(HAPTICS_STORAGE_KEY)).toBe('true')
    expect(hapticsEnabled()).toBe(true)
  })

  it('caps stagger timing to the first eight items', () => {
    expect(staggerDelay(0)).toBe('0ms')
    expect(staggerDelay(7)).toBe('224ms')
    expect(staggerDelay(20)).toBe('224ms')
  })
})
