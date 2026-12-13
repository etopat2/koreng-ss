import { describe, expect, it } from 'vitest'
import { readAuthResponse } from './auth-response'

describe('auth response parsing', () => {
  it('reads a normal JSON response', async () => {
    await expect(readAuthResponse(new Response('{"data":{"user":{"username":"admin"}}}')))
      .resolves.toEqual({ data: { user: { username: 'admin' } } })
  })

  it('shows a clear message when the server returns HTML or invalid JSON', async () => {
    await expect(readAuthResponse(new Response('<html>Server error</html>', { status: 500 })))
      .rejects.toThrow('We could not complete sign-in just now. Please try again.')
  })
})
