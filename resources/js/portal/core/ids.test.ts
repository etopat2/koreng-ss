import { describe, expect, it } from 'vitest'
import { newId } from './ids'

describe('newId', () => {
  it('creates a ULID suitable for local records', () => {
    expect(newId()).toMatch(/^[0-9A-HJKMNP-TV-Z]{26}$/)
  })
})
