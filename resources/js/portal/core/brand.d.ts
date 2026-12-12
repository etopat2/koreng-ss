declare global {
  var kssBrand:
    | {
        logos: Partial<Record<'crest' | 'horizontal' | 'mark', string>>
      }
    | undefined
}

export {}
