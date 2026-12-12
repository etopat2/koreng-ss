import { describe, expect, it } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useAuthStore } from '../core/auth'
import { can } from './composables'

describe('permission helper', () => {
  it('checks the active signed-in permission snapshot', () => {
    setActivePinia(createPinia())
    useAuthStore().session = { token: 'local', user: { id: 'u1', name: 'Teacher', roles: ['Teacher'], permissions: ['marks.enter'] }, roles: ['Teacher'], permissions: ['marks.enter'] }
    expect(can('marks.enter')).toBe(true)
    expect(can('fees.manage')).toBe(false)
  })
})
