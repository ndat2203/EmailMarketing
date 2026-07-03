<script setup>
import { computed } from 'vue'

const props = defineProps({
  value: { type: Number, default: 0 },     // 0–100
  total: { type: Number, default: 0 },
  done:  { type: Number, default: 0 },
  color: { type: String, default: 'primary' }, // primary | success | warning
  showLabel: { type: Boolean, default: true },
  size: { type: String, default: 'md' } // sm | md | lg
})

const pct = computed(() => {
  if (props.total === 0) return 0
  return Math.min(100, Math.round((props.done / props.total) * 100))
})

const heightMap = { sm: '6px', md: '10px', lg: '14px' }
const barHeight = computed(() => heightMap[props.size] || '10px')
</script>

<template>
  <div class="progress-wrap">
    <div v-if="showLabel" class="progress-header">
      <span class="progress-pct">{{ pct }}%</span>
      <span class="progress-count text-subtle">{{ done?.toLocaleString('vi-VN') }} / {{ total?.toLocaleString('vi-VN') }}</span>
    </div>
    <div class="progress-track" :style="{ height: barHeight }">
      <div
        class="progress-fill"
        :class="`progress-fill--${color}`"
        :style="{ width: pct + '%' }"
      >
        <span v-if="pct > 5 && size === 'lg'" class="progress-shimmer"></span>
      </div>
    </div>
  </div>
</template>

<style scoped>
.progress-wrap { width: 100%; display: flex; flex-direction: column; gap: 8px; }
.progress-header {
  display: flex;
  justify-content: space-between;
  align-items: baseline;
}
.progress-pct  { font-size: 14px; font-weight: 700; color: var(--clr-text); }
.progress-count{ font-size: 12px; }

.progress-track {
  width: 100%;
  background: var(--clr-surface-3);
  border-radius: 100px;
  overflow: hidden;
  position: relative;
}
.progress-fill {
  height: 100%;
  border-radius: 100px;
  transition: width 0.6s cubic-bezier(0.4, 0, 0.2, 1);
  position: relative;
  overflow: hidden;
}
.progress-fill--primary { background: var(--gradient-primary); }
.progress-fill--success { background: var(--gradient-success); }
.progress-fill--warning { background: var(--gradient-warning); }

.progress-shimmer {
  position: absolute;
  top: 0; bottom: 0;
  left: -100%;
  width: 60%;
  background: linear-gradient(90deg, transparent, rgba(255,255,255,0.25), transparent);
  animation: shimmer 2s infinite;
}
@keyframes shimmer {
  0%   { left: -60%; }
  100% { left: 120%; }
}
</style>
