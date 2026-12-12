<script setup lang="ts">
import { onMounted } from 'vue'
import { RouterView } from 'vue-router'
import { useSettingsStore } from './core/settings'
import { useConnectivityStore } from './core/connectivity'
const settings = useSettingsStore()
const connectivity = useConnectivityStore()
onMounted(() => { void settings.load(); void connectivity.ping() })
</script>
<template><RouterView /></template>
