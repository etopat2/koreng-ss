import imageCompression from 'browser-image-compression'
import { newId } from '../ids'
import { portalDb, type QueuedUpload } from '../db'
import { refreshSyncState } from './engine'

export async function queueUpload(file: File, recordId?: string): Promise<QueuedUpload> {
  const blob = file.type.startsWith('image/')
    ? await imageCompression(file, { maxSizeMB: 1, maxWidthOrHeight: 1600, useWebWorker: true })
    : file
  const item: QueuedUpload = {
    id: newId(), record_id: recordId, name: file.name, mime_type: blob.type || file.type,
    size: blob.size, blob, status: 'pending', attempts: 0, last_error: null, created_at: new Date().toISOString(),
  }
  await portalDb.uploads.add(item)
  await refreshSyncState()
  window.dispatchEvent(new CustomEvent('kss-sync-requested'))
  return item
}
