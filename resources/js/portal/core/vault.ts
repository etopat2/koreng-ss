const ITERATIONS = 310_000
const encoder = new TextEncoder()
const decoder = new TextDecoder()
const buffer = (bytes: Uint8Array): ArrayBuffer => bytes.slice().buffer as ArrayBuffer

export type StoredVault = { salt: string; iv: string; ciphertext: string }

const toBase64 = (bytes: Uint8Array) => btoa(String.fromCharCode(...bytes))
const fromBase64 = (value: string) => Uint8Array.from(atob(value), c => c.charCodeAt(0))

async function derive(pin: string, salt: Uint8Array): Promise<CryptoKey> {
  const material = await crypto.subtle.importKey('raw', buffer(encoder.encode(pin)), 'PBKDF2', false, ['deriveKey'])
  return crypto.subtle.deriveKey({ name: 'PBKDF2', salt: buffer(salt), iterations: ITERATIONS, hash: 'SHA-256' }, material, { name: 'AES-GCM', length: 256 }, false, ['encrypt', 'decrypt'])
}

export async function encryptVault<T>(value: T, pin: string): Promise<StoredVault> {
  if (!/^\d{4,6}$/.test(pin)) throw new Error('Choose a PIN with 4 to 6 digits.')
  const salt = crypto.getRandomValues(new Uint8Array(16))
  const iv = crypto.getRandomValues(new Uint8Array(12))
  const key = await derive(pin, salt)
  const ciphertext = await crypto.subtle.encrypt({ name: 'AES-GCM', iv: buffer(iv) }, key, buffer(encoder.encode(JSON.stringify(value))))
  return { salt: toBase64(salt), iv: toBase64(iv), ciphertext: toBase64(new Uint8Array(ciphertext)) }
}

export async function decryptVault<T>(vault: StoredVault, pin: string): Promise<T> {
  const key = await derive(pin, fromBase64(vault.salt))
  const plain = await crypto.subtle.decrypt({ name: 'AES-GCM', iv: buffer(fromBase64(vault.iv)) }, key, buffer(fromBase64(vault.ciphertext)))
  return JSON.parse(decoder.decode(plain)) as T
}
