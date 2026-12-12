<script setup lang="ts">
defineProps<{ as?: 'h2' | 'h3' }>()
</script>

<template>
  <component
    :is="as ?? 'h2'"
    class="ribbon-title"
  >
    <span><slot /></span>
  </component>
</template>
