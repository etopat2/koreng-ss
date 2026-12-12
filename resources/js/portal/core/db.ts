import Dexie, { type EntityTable } from 'dexie'
import type { StoredVault } from './vault'

export type LocalRecord = { id: string; value: unknown }
class PortalDatabase extends Dexie {
  vault!: EntityTable<{ id: 'auth'; payload: StoredVault; pinFailures: number; lockedOut: boolean }, 'id'>
  cache!: EntityTable<LocalRecord, 'id'>
  constructor() {
    super('koreng-portal')
    this.version(1).stores({ vault: 'id', cache: 'id' })
  }
}
export const portalDb = new PortalDatabase()
