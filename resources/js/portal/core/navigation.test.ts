import { describe, expect, it } from 'vitest'
import { portalNavigation, visibleNavigation } from './navigation'

describe('portal navigation', () => {
  it('shows only built destinations, filtered by permission and feature switch', () => {
    const adminNav = visibleNavigation([
      ...portalNavigation,
      { label: 'Reports', href: '/reports', permission: 'reports.view', implemented: true },
      { label: 'Health', href: '/health', permission: 'health.manage', feature: 'health.enabled', implemented: true },
    ], ['students.view', 'reports.view', 'health.manage'], { 'health.enabled': true })
    expect(adminNav.map(item => item.label)).toEqual(['Home', 'Sync Centre', 'Students', 'Reports', 'Health'])
    expect(visibleNavigation(portalNavigation, ['students.view'], {}).map(item => item.label)).toEqual(['Home', 'Sync Centre', 'Students'])
  })
})
