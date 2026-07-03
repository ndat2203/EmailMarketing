<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

const route = useRoute()

const breadcrumbs = computed(() => {
  const crumbs = [{ label: 'Trang chủ', to: '/' }]
  if (route.path.startsWith('/campaigns')) {
    crumbs.push({ label: 'Chiến dịch', to: '/campaigns' })
    if (route.path === '/campaigns/create') {
      crumbs.push({ label: 'Tạo mới', to: null })
    } else if (route.params.id) {
      crumbs.push({ label: `#${route.params.id}`, to: null })
    }
  }
  return crumbs
})

const pageTitle = computed(() => route.meta?.title || 'Email Marketing')
</script>

<template>
  <header class="app-header">
    <div class="header-left">
      <!-- Breadcrumb -->
      <nav class="breadcrumb" aria-label="Breadcrumb">
        <template v-for="(crumb, i) in breadcrumbs" :key="i">
          <RouterLink v-if="crumb.to" :to="crumb.to" class="crumb-link">{{ crumb.label }}</RouterLink>
          <span v-else class="crumb-current">{{ crumb.label }}</span>
          <span v-if="i < breadcrumbs.length - 1" class="crumb-sep">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
          </span>
        </template>
      </nav>
      <h1 class="header-title">{{ pageTitle }}</h1>
    </div>

    <div class="header-right">
      <!-- Realtime indicator -->
      <div class="realtime-badge">
        <span class="realtime-dot"></span>
        <span>Realtime</span>
      </div>
      <!-- Avatar -->
      <div class="user-avatar" title="Admin">A</div>
    </div>
  </header>
</template>

<style scoped>
.app-header {
  height: 64px;
  background: var(--clr-surface);
  border-bottom: 1px solid var(--clr-border);
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 32px;
  position: sticky;
  top: 0;
  z-index: 50;
  backdrop-filter: blur(8px);
}

.header-left { display: flex; flex-direction: column; gap: 1px; }

/* Breadcrumb */
.breadcrumb {
  display: flex;
  align-items: center;
  gap: 4px;
  font-size: 12px;
}
.crumb-link {
  color: var(--clr-text-subtle);
  text-decoration: none;
  transition: color var(--transition);
}
.crumb-link:hover { color: var(--clr-primary); }
.crumb-current { color: var(--clr-text-muted); font-weight: 500; }
.crumb-sep { color: var(--clr-text-subtle); display: flex; align-items: center; }

.header-title {
  font-size: 15px;
  font-weight: 600;
  color: var(--clr-text);
  margin: 0;
}

/* Right side */
.header-right { display: flex; align-items: center; gap: 16px; }

.realtime-badge {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  color: var(--clr-success);
  background: rgba(16, 185, 129, 0.1);
  padding: 4px 10px;
  border-radius: 100px;
  border: 1px solid rgba(16, 185, 129, 0.2);
}
.realtime-dot {
  width: 7px; height: 7px;
  background: var(--clr-success);
  border-radius: 50%;
  animation: pulse-dot 2s ease-in-out infinite;
}
@keyframes pulse-dot {
  0%, 100% { opacity: 1; transform: scale(1); }
  50% { opacity: 0.5; transform: scale(0.8); }
}

.user-avatar {
  width: 34px; height: 34px;
  background: var(--gradient-primary);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 13px;
  font-weight: 700;
  color: #fff;
  cursor: pointer;
  box-shadow: var(--shadow-glow);
}
</style>
