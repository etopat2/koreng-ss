<script setup lang="ts">
import { onMounted } from 'vue'
import { RouterView } from 'vue-router'
import { useSettingsStore } from './core/settings'
import { useConnectivityStore } from './core/connectivity'
import { syncEngine } from './core/sync/engine'
import { useThemeStore } from './core/theme'
const settings = useSettingsStore()
const theme = useThemeStore()
const connectivity = useConnectivityStore()
onMounted(() => { theme.initialize(); void settings.load(); void connectivity.ping(); syncEngine.start() })
</script>
<template>
  <RouterView v-slot="{ Component, route }">
    <Transition name="route" mode="out-in">
      <component :is="Component" :key="route.fullPath" />
    </Transition>
  </RouterView>
</template>
