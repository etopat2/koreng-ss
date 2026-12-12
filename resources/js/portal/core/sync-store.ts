import { ref } from 'vue'

export type SyncState = 'offline' | 'syncing' | 'synced' | 'attention'
export type SyncSnapshot = { state: SyncState; waiting: number; needsHelp: number; lastSynced?: string }
export interface SyncProvider { read(): SyncSnapshot; subscribe(listener: (snapshot: SyncSnapshot) => void): () => void }

/** Local fake provider used until the outbox sync service is connected. */
export class FakeSyncProvider implements SyncProvider {
  private snapshot: SyncSnapshot = { state: navigator.onLine ? 'synced' : 'offline', waiting: 0, needsHelp: 0, lastSynced: 'just now' }
  private listeners = new Set<(snapshot: SyncSnapshot) => void>()
  read() { return { ...this.snapshot } }
  subscribe(listener: (snapshot: SyncSnapshot) => void) { this.listeners.add(listener); listener(this.read()); return () => this.listeners.delete(listener) }
  set(snapshot: Partial<SyncSnapshot>) { this.snapshot = { ...this.snapshot, ...snapshot }; this.listeners.forEach(listener => listener(this.read())) }
}

export const fakeSyncProvider = new FakeSyncProvider()
export function useSyncStore(provider: SyncProvider = fakeSyncProvider) {
  const snapshot = ref(provider.read())
  const unsubscribe = provider.subscribe(value => { snapshot.value = value })
  return { snapshot, dispose: unsubscribe }
}
