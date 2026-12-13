import { portalDb, type CipherPayload } from '../db'

const encoder = new TextEncoder()
const decoder = new TextDecoder()
let sessionKey: CryptoKey | null = null
const encode64 = (bytes: Uint8Array) => btoa(String.fromCharCode(...bytes))
const decode64 = (value: string) => Uint8Array.from(atob(value), character => character.charCodeAt(0))
const asBuffer = (bytes: Uint8Array) => bytes.slice().buffer as ArrayBuffer

export async function enableSensitiveStorage(pin: string): Promise<void> {
  const entry = await portalDb.meta.get('sensitive-key-salt')
  const salt = entry?.value ? decode64(String(entry.value)) : crypto.getRandomValues(new Uint8Array(16))
  if (!entry) await portalDb.meta.put({ id: 'sensitive-key-salt', value: encode64(salt) })
  const material = await crypto.subtle.importKey('raw', asBuffer(encoder.encode(pin)), 'PBKDF2', false, ['deriveKey'])
  sessionKey = await crypto.subtle.deriveKey({ name: 'PBKDF2', salt: asBuffer(salt), iterations: 250_000, hash: 'SHA-256' }, material, { name: 'AES-GCM', length: 256 }, false, ['encrypt', 'decrypt'])
}

export function disableSensitiveStorage(): void { sessionKey = null }

export async function encryptSensitive(value: unknown): Promise<CipherPayload> {
  if (!sessionKey) throw new Error('Unlock Koreng SS before saving this protected information.')
  const iv = crypto.getRandomValues(new Uint8Array(12))
  const ciphertext = await crypto.subtle.encrypt({ name: 'AES-GCM', iv: asBuffer(iv) }, sessionKey, asBuffer(encoder.encode(JSON.stringify(value))))
  return { iv: encode64(iv), ciphertext: encode64(new Uint8Array(ciphertext)) }
}

export async function decryptSensitive<T>(payload: CipherPayload): Promise<T> {
  if (!sessionKey) throw new Error('Unlock Koreng SS before opening this protected information.')
  const plain = await crypto.subtle.decrypt({ name: 'AES-GCM', iv: asBuffer(decode64(payload.iv)) }, sessionKey, asBuffer(decode64(payload.ciphertext)))
  return JSON.parse(decoder.decode(plain)) as T
}
