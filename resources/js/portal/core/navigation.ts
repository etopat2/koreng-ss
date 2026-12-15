export type PortalNavigationItem = { label: string; href: string; permission?: string; feature?: string; implemented: boolean }

export const portalNavigation: PortalNavigationItem[] = [
  { label: 'Home', href: '/', implemented: true },
  { label: 'News', href: '/news', permission: 'cms.view', implemented: true },
  { label: 'Notices', href: '/notices', permission: 'cms.view', implemented: true },
  { label: 'Website', href: '/website', permission: 'cms.view', implemented: true },
  { label: 'Website inbox', href: '/website/inbox', permission: 'cms.view', implemented: true },
  { label: 'Sync Centre', href: '/sync', implemented: true },
  { label: 'Students', href: '/students', permission: 'students.view', implemented: true },
  { label: 'Admissions', href: '/admissions', permission: 'admissions.view', implemented: true },
  { label: 'Fees', href: '/fees', permission: 'fees.view', implemented: false },
  { label: 'Settings', href: '/settings', permission: 'settings.view', implemented: true },
  { label: 'Boarding', href: '/boarding', permission: 'boarding.manage', feature: 'boarding.enabled', implemented: false },
]

export function visibleNavigation(items: PortalNavigationItem[], permissions: string[], features: Record<string, unknown>): PortalNavigationItem[] {
  return items.filter(item => item.implemented
    && (!item.permission || permissions.includes(item.permission))
    && (!item.feature || features[item.feature] === true))
}
