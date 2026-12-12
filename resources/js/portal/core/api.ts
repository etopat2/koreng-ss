import { useAuthStore } from './auth'

export async function apiFetch(input: RequestInfo | URL, init: RequestInit = {}): Promise<Response> {
  const auth = useAuthStore()
  const headers = new Headers(init.headers)
  headers.set('Accept', 'application/json')
  if (auth.session?.token) headers.set('Authorization', `Bearer ${auth.session.token}`)
  const response = await fetch(input, { ...init, headers })
  if (response.status === 401) {
    const body = await response.clone().json().catch(() => ({})) as { code?: string }
    if (body.code === 'device_revoked') {
      await auth.handleDeviceRevoked()
      window.dispatchEvent(new CustomEvent('kss-device-revoked'))
    }
  }
  return response
}
