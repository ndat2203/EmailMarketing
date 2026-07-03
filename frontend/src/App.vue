<script setup>
import AppSidebar from './components/layout/AppSidebar.vue'
import AppHeader from './components/layout/AppHeader.vue'
import { useRoute } from 'vue-router'

const route = useRoute()
</script>

<template>
  <div class="page-layout">
    <AppSidebar />
    <div class="page-main">
      <AppHeader />
      <main class="page-content">
        <RouterView v-slot="{ Component, route: r }">
          <Transition name="fade" mode="out-in">
            <component :is="Component" :key="r.path" />
          </Transition>
        </RouterView>
      </main>
    </div>
  </div>
</template>

<style scoped>
</style>
