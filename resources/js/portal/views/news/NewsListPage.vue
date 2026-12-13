<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { newsPosts } from '../../core/sync/repository'
import type { SyncRecord } from '../../core/db'
import PortalWorkspace from '../PortalWorkspace.vue'

const posts = ref<SyncRecord[]>([])
const subscription = newsPosts.live().subscribe({ next: value => { posts.value = value }, error: () => { posts.value = [] } })
onMounted(() => undefined)
onBeforeUnmount(() => subscription.unsubscribe())
const sortedPosts = computed(() => posts.value.filter(post => !post.deleted_at).sort((a, b) => b.updated_at.localeCompare(a.updated_at)))
</script>

<template>
  <PortalWorkspace>
    <div class="page-actions"><p class="page-intro">News saved on this phone will upload when you are online.</p><RouterLink class="kss-button kss-button--primary" to="/news/new">Write news</RouterLink></div>
    <section v-if="sortedPosts.length" class="news-list" aria-label="News stories">
      <article v-for="post in sortedPosts" :key="post.id" class="news-card">
        <div><span class="news-status">{{ post.data?.status === 'published' ? 'Published' : 'Draft' }}</span><h2>{{ post.data?.title || 'Untitled story' }}</h2><p>{{ post.data?.excerpt || post.data?.body || 'No story text yet.' }}</p><small>{{ post._dirty ? 'Saved here · waiting to sync' : new Date(post.updated_at).toLocaleDateString() }}</small></div>
        <RouterLink :to="`/news/${post.id}/edit`" :aria-label="`Edit ${post.data?.title || 'news story'}`">Open</RouterLink>
      </article>
    </section>
    <section v-else class="news-empty"><h2>No news stories yet</h2><p>Write a short update for the school community.</p><RouterLink class="kss-button kss-button--primary" to="/news/new">Write the first story</RouterLink></section>
  </PortalWorkspace>
</template>

<style scoped>
.page-actions{display:flex;align-items:center;justify-content:space-between;gap:16px;margin:10px 0 20px}.page-intro{color:#59697a}.news-list{display:grid;gap:14px}.news-card,.news-empty{display:flex;justify-content:space-between;align-items:center;gap:16px;background:white;padding:20px;border-radius:14px;box-shadow:0 1px 2px #23405f0f,0 4px 16px #23405f14}.news-card h2{margin:7px 0;font-size:20px}.news-card p{color:#59697a;margin:6px 0}.news-card small{color:#59697a}.news-card>a{color:#23405f;font-weight:700}.news-status{color:#735000;font-size:13px}.news-empty{display:block;text-align:center;padding:48px 20px}.news-empty p{color:#59697a;margin-bottom:20px}.kss-button{display:inline-flex;align-items:center;justify-content:center;min-height:46px;padding:10px 16px;border-radius:10px;text-decoration:none;font-weight:700}.kss-button--primary{background:#23405f;color:white}@media(max-width:600px){.page-actions{align-items:flex-start;flex-direction:column}.news-card{align-items:flex-start}.news-card>a{padding:10px}}
</style>
