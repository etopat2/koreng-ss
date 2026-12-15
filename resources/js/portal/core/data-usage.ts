const sessionUsageKey = 'kss-session-transfer-bytes'
export const sessionTransferBudgetBytes = 5 * 1024 * 1024

export function sessionTransferBytes(): number {
  return Number(sessionStorage.getItem(sessionUsageKey) || 0)
}

export function recordSessionTransfer(bytes: number): void {
  sessionStorage.setItem(sessionUsageKey, String(sessionTransferBytes() + bytes))
}

export function requiresTransferApproval(size: number, override = false): boolean {
  if (override) return false
  const connection = (navigator as Navigator & { connection?: { saveData?: boolean; type?: string; effectiveType?: string } }).connection
  return sessionTransferBytes() + size > sessionTransferBudgetBytes || Boolean(size > 1_000_000 && (connection?.saveData || connection?.type === 'cellular' || connection?.effectiveType === 'slow-2g' || connection?.effectiveType === '2g'))
}
