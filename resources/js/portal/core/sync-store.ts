import { ref } from 'vue'
import { syncEngine, syncSnapshot, type SyncSnapshot } from './sync/engine'

export type SyncState = SyncSnapshot['state']
export interface SyncProvider { read(): SyncSnapshot; subscribe(listener: (snapshot: SyncSnapshot) => void): () => void }

/** Fake provider remains available for style-guide states and component previews. */
export class FakeSyncProvider implements SyncProvider {
  private snapshot: SyncSnapshot = { state: navigator.onLine ? 'synced' : 'offline', waiting: 0, needsHelp: 0, lastSynced: 'just now' }
  private listeners = new Set<(snapshot: SyncSnapshot) => void>()
  read() { return { ...this.snapshot } }
  subscribe(listener: (snapshot: SyncSnapshot) => void) { this.listeners.add(listener); listener(this.read()); return () => this.listeners.delete(listener) }
  set(snapshot: Partial<SyncSnapshot>) { this.snapshot = { ...this.snapshot, ...snapshot }; this.listeners.forEach(listener => listener(this.read())) }
}

export const fakeSyncProvider = new FakeSyncProvider()
export function useSyncStore(provider?: SyncProvider) {
  if (!provider) return { snapshot: syncSnapshot, dispose: () => undefined, syncNow: () => syncEngine.syncNow() }
  const snapshot = ref(provider.read())
  const unsubscribe = provider.subscribe(value => { snapshot.value = value })
  return { snapshot, dispose: unsubscribe, syncNow: () => syncEngine.syncNow() }
}
