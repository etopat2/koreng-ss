import { nextTick } from 'vue'
import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router'
import { useAuthStore } from '../core/auth'
import PortalPage from '../views/PortalPage.vue'

const routes: RouteRecordRaw[] = [
  { path: '/', component: PortalPage, meta: { requiresAuth: true } },
  { path: '/login', component: PortalPage, meta: { authPage: 'login' } },
  { path: '/setup-pin', component: PortalPage, meta: { authPage: 'setup-pin' } },
  { path: '/unlock', component: PortalPage, meta: { authPage: 'unlock' } },
  { path: '/sync', component: () => import('../views/sync/SyncCenterPage.vue'), meta: { requiresAuth: true } },
  { path: '/website', component: () => import('../views/cms/WebsiteConsole.vue'), meta: { requiresAuth: true, permission: 'cms.view' } },
  { path: '/website/inbox', component: () => import('../views/cms/PublicInboxPage.vue'), meta: { requiresAuth: true, permission: 'cms.view' } },
  { path: '/settings', component: () => import('../views/settings/SettingsConsole.vue'), meta: { requiresAuth: true, permission: 'settings.view' } },
  { path: '/settings/templates', component: () => import('../views/settings/TemplateConsole.vue'), meta: { requiresAuth: true, permission: 'settings.view' } },
  { path: '/settings/fees-roadmap', component: () => import('../views/settings/FeesRoadmap.vue'), meta: { requiresAuth: true, permission: 'settings.view' } },
  ...['houses', 'clubs', 'colours', 'grading', 'features', 'roles', 'users'].map(page => ({ path: `/settings/${page}`, component: () => import('../views/settings/SettingsAdvanced.vue'), meta: { requiresAuth: true, permission: 'settings.view' } })),
  { path: '/settings/integrations', component: () => import('../views/settings/IntegrationSettings.vue'), meta: { requiresAuth: true, permission: 'settings.view' } },
  { path: '/settings/integrations/:provider', component: () => import('../views/settings/IntegrationSettings.vue'), meta: { requiresAuth: true, permission: 'settings.view' } },
  { path: '/settings/sms', redirect: '/settings/integrations/sms' },
  { path: '/setup', component: () => import('../views/settings/SettingsAdvanced.vue'), props: { page: 'setup' }, meta: { requiresAuth: true, permission: 'settings.manage', setupPage: true } },
  { path: '/settings/:page', component: () => import('../views/settings/SettingsConsole.vue'), meta: { requiresAuth: true, permission: 'settings.view' } },
  { path: '/news', component: () => import('../views/news/NewsListPage.vue'), meta: { requiresAuth: true, permission: 'cms.view' } },
  { path: '/news/new', component: () => import('../views/news/NewsEditorPage.vue'), meta: { requiresAuth: true, permission: 'cms.edit' } },
  { path: '/news/:id/edit', component: () => import('../views/news/NewsEditorPage.vue'), meta: { requiresAuth: true, permission: 'cms.edit' } },
  { path: '/notices', component: () => import('../views/notices/NoticesPage.vue'), meta: { requiresAuth: true, permission: 'cms.view' } },
  { path: '/notices/new', component: () => import('../views/notices/NoticeEditorPage.vue'), meta: { requiresAuth: true, permission: 'cms.edit' } },
  { path: '/students', component: () => import('../views/students/StudentsPage.vue'), meta: { requiresAuth: true, permission: 'students.view' } },
  { path: '/students/new', component: () => import('../views/students/StudentsPage.vue'), meta: { requiresAuth: true, permission: 'students.manage' } },
  { path: '/students/:id/edit', component: () => import('../views/students/StudentsPage.vue'), meta: { requiresAuth: true, permission: 'students.manage' } },
  { path: '/students/:id', component: () => import('../views/students/StudentsPage.vue'), meta: { requiresAuth: true, permission: 'students.view' } },
  { path: '/admissions', component: () => import('../views/admissions/AdmissionsPage.vue'), meta: { requiresAuth: true, permission: 'admissions.view' } },
  { path: '/403', component: PortalPage, meta: { authPage: '403' } },
  { path: '/error', component: PortalPage, meta: { authPage: 'error' } },
  { path: '/:pathMatch(.*)*', component: PortalPage, meta: { authPage: '404' } },
]

export const router = createRouter({ history: createWebHistory('/portal/'), routes })
router.afterEach((_to, _from, failure) => {
  if (failure || typeof document === 'undefined' || typeof window === 'undefined') return
  const root = document.documentElement as HTMLElement & { startViewTransition?: (update: () => Promise<void>) => unknown }
  if (typeof root.startViewTransition !== 'function' || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return
  try { root.startViewTransition(async () => { await nextTick() }) } catch { /* Vue's opacity transition remains the fallback. */ }
})
router.beforeEach(async to => {
  const auth = useAuthStore()
  if (!auth.hasVault && !auth.session && !auth.pendingPinSession) await auth.boot()
  if (to.meta.requiresAuth && !auth.isAuthenticated) return auth.hasVault && !auth.requiresOnlineLogin ? '/unlock' : '/login'
  if (typeof to.meta.permission === 'string' && !auth.can(to.meta.permission)) return '/403'
  if (to.path === '/setup' && !auth.session?.roles.includes('System Administrator') && !auth.session?.roles.includes('Platform Owner')) return '/403'
  if (auth.isAuthenticated && auth.session?.roles.includes('System Administrator') && to.path === '/') {
    try {
      const response = await fetch('/api/v1/settings/setup', { headers: { Authorization: `Bearer ${auth.session.token}`, Accept: 'application/json' } })
      if (response.ok) {
        const body = await response.json() as { data?: { completed?: boolean } }
        if (body.data?.completed !== true) return '/setup'
      }
    } catch { /* Continue to cached portal pages when offline. */ }
  }
  if (to.path === '/setup' && auth.session?.roles.includes('System Administrator')) {
    try {
      const response = await fetch('/api/v1/settings/setup', { headers: { Authorization: `Bearer ${auth.session.token}`, Accept: 'application/json' } })
      if (response.ok && (await response.json() as { data?: { completed?: boolean } }).data?.completed === true) return '/'
    } catch { /* The wizard remains available from its local state while offline. */ }
  }
  if (typeof to.meta.feature === 'string') {
    const [group, ...parts] = to.meta.feature.split('.')
    const value = parts.reduce<unknown>((current, part) => (current && typeof current === 'object' ? (current as Record<string, unknown>)[part] : undefined), auth.session?.settings?.[group])
    if (value !== true) return '/404'
  }
  if (to.path === '/login' && auth.hasVault && !auth.requiresOnlineLogin) return '/unlock'
  if (to.path === '/setup-pin' && !auth.pendingPinSession) return auth.hasVault ? '/unlock' : '/login'
  if (to.path === '/unlock' && !auth.hasVault) return '/login'
  if (auth.isAuthenticated && ['/login', '/unlock', '/setup-pin'].includes(to.path)) return '/'
})
