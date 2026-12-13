let previousWall = 0
let counter = 0

function localDeviceId(): string {
  let id = localStorage.getItem('kss-device-id')
  if (!id) { id = crypto.randomUUID(); localStorage.setItem('kss-device-id', id) }
  return id
}

export function nextHlc(now = Date.now(), deviceId = localDeviceId()): string {
  if (now > previousWall) { previousWall = now; counter = 0 } else counter++
  return `${previousWall}.${String(counter).padStart(4, '0')}.${deviceId}`
}

export function compareHlc(left: string, right: string): number {
  const parse = (stamp: string) => { const [wall = '0', count = '0', device = ''] = stamp.split('.', 3); return [Number(wall), Number(count), device] as const }
  const [leftWall, leftCounter, leftDevice] = parse(left)
  const [rightWall, rightCounter, rightDevice] = parse(right)
  return (leftWall - rightWall) || (leftCounter - rightCounter) || leftDevice.localeCompare(rightDevice)
}

export function resetHlcForTests(): void { previousWall = 0; counter = 0 }
