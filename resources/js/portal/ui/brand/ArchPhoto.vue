<script setup lang="ts">
withDefaults(defineProps<{ src: string; alt: string; caption?: string }>(), { caption: '' })
</script>

<template>
  <figure class="arch-photo">
    <img
      :src="src"
      :alt="alt"
      loading="lazy"
      decoding="async"
    >
    <figcaption v-if="caption">
      {{ caption }}
    </figcaption>
  </figure>
</template>
