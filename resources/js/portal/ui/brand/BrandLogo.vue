<script setup lang="ts">
import { computed } from 'vue'

const props = withDefaults(
  defineProps<{
    variant?: 'crest' | 'horizontal' | 'mark'
    src?: string
    alt?: string
  }>(),
  { variant: 'horizontal', src: undefined, alt: 'Koreng Secondary School' },
)

const defaults = {
  crest: '/brand/koreng-crest.svg',
  horizontal: '/brand/koreng-logo-horizontal.svg',
  mark: '/brand/koreng-mark.svg',
} as const

const source = computed(() => props.src ?? globalThis.kssBrand?.logos[props.variant] ?? defaults[props.variant])
</script>

<template>
  <img
    :src="source"
    :alt="alt"
    v-bind="$attrs"
  >
</template>
