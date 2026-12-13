import { describe, expect, it } from 'vitest'
import { compareHlc, nextHlc, resetHlcForTests } from './hlc'

describe('hybrid logical clock', () => {
  it('creates monotonically ordered stamps on one device', () => {
    resetHlcForTests()
    const first = nextHlc(100, 'device-a')
    const second = nextHlc(100, 'device-a')
    expect(compareHlc(first, second)).toBeLessThan(0)
  })

  it('orders stamps from different devices by time then device id', () => {
    expect(compareHlc('100.0.a', '100.0.b')).toBeLessThan(0)
    expect(compareHlc('99.5.z', '100.0.a')).toBeLessThan(0)
  })
})
