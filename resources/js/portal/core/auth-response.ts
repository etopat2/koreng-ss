export async function readAuthResponse(response: Response): Promise<Record<string, unknown>> {
  try {
    return await response.json() as Record<string, unknown>
  } catch {
    throw new Error('We could not complete sign-in just now. Please try again.')
  }
}
