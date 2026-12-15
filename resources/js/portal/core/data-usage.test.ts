import { beforeEach, describe, expect, it } from 'vitest'
import { recordSessionTransfer, requiresTransferApproval, sessionTransferBudgetBytes, sessionTransferBytes } from './data-usage'

describe('session transfer budget', () => {
  beforeEach(() => sessionStorage.clear())

  it('tracks sent upload bytes for the current browser session', () => {
    recordSessionTransfer(1024)
    expect(sessionTransferBytes()).toBe(1024)
  })

  it('pauses transfers that would exceed the per-session budget', () => {
    recordSessionTransfer(sessionTransferBudgetBytes - 200)
    expect(requiresTransferApproval(300)).toBe(true)
    expect(requiresTransferApproval(300, true)).toBe(false)
  })
})
