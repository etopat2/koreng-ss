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
