export function contrastRatio(hex: string, background = '#FFFFFF'): number {
  const luminance = (value: string) => {
    const channels = value.replace('#', '').match(/.{2}/g)
    if (!channels || channels.length !== 3) return 0
    const [r, g, b] = channels.map(channel => parseInt(channel, 16) / 255).map(channel => channel <= 0.04045 ? channel / 12.92 : ((channel + 0.055) / 1.055) ** 2.4)
    return 0.2126 * r + 0.7152 * g + 0.0722 * b
  }
  if (!/^#[\da-f]{6}$/i.test(hex) || !/^#[\da-f]{6}$/i.test(background)) return 0
  const values = [luminance(hex), luminance(background)].sort((a, b) => b - a)
  return (values[0] + 0.05) / (values[1] + 0.05)
}

export const hasReadableContrast = (hex: string, background = '#FFFFFF') => contrastRatio(hex, background) >= 4.5

function blend(hex: string, target: string, amount: number): string {
  const source = hex.slice(1).match(/.{2}/g)?.map(channel => parseInt(channel, 16))
  const destination = target.slice(1).match(/.{2}/g)?.map(channel => parseInt(channel, 16))
  if (!source || !destination) return hex
  return `#${source.map((channel, index) => Math.round(channel + (destination[index] - channel) * amount).toString(16).padStart(2, '0')).join('')}`
}

/** Move a brand color toward whichever extreme gives readable text on its surface. */
export function ensureContrastColor(hex: string, background: string, minimum = 4.5): string {
  if (!/^#[\da-f]{6}$/i.test(hex) || !/^#[\da-f]{6}$/i.test(background)) return hex
  if (contrastRatio(hex, background) >= minimum) return hex
  const target = contrastRatio('#000000', background) >= contrastRatio('#FFFFFF', background) ? '#000000' : '#FFFFFF'
  let low = 0
  let high = 1
  for (let step = 0; step < 24; step += 1) {
    const middle = (low + high) / 2
    if (contrastRatio(blend(hex, target, middle), background) >= minimum) high = middle
    else low = middle
  }
  return blend(hex, target, high)
}
