<script setup>
import { computed } from 'vue'

const props = defineProps({
  status: {
    type: String,
    required: true
  }
})

const CONFIG = {
  draft:     { label: 'Nháp',        color: '#94a3b8', bg: 'rgba(148,163,184,0.12)', dot: '#94a3b8', pulse: false },
  sending:   { label: 'Đang gửi',    color: '#3b82f6', bg: 'rgba(59,130,246,0.12)',  dot: '#3b82f6', pulse: true  },
  completed: { label: 'Hoàn thành',  color: '#10b981', bg: 'rgba(16,185,129,0.12)', dot: '#10b981', pulse: false },
  failed:    { label: 'Thất bại',    color: '#ef4444', bg: 'rgba(239,68,68,0.12)',   dot: '#ef4444', pulse: false },
  paused:    { label: 'Tạm dừng',    color: '#f59e0b', bg: 'rgba(245,158,11,0.12)', dot: '#f59e0b', pulse: false },
  success:   { label: 'Thành công',  color: '#10b981', bg: 'rgba(16,185,129,0.12)', dot: '#10b981', pulse: false },
  pending:   { label: 'Chờ gửi',     color: '#64748b', bg: 'rgba(100,116,139,0.12)',dot: '#64748b', pulse: false },
}

const cfg = computed(() => CONFIG[props.status] || CONFIG.draft)
</script>

<template>
  <span
    class="status-badge"
    :style="{
      color: cfg.color,
      background: cfg.bg,
      borderColor: cfg.color + '33'
    }"
  >
    <span
      class="status-dot"
      :class="{ 'status-dot--pulse': cfg.pulse }"
      :style="{ background: cfg.dot }"
    ></span>
    {{ cfg.label }}
  </span>
</template>

<style scoped>
.status-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 3px 10px;
  border-radius: 100px;
  font-size: 12px;
  font-weight: 500;
  border: 1px solid transparent;
  white-space: nowrap;
}
.status-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  flex-shrink: 0;
}
.status-dot--pulse {
  animation: pulse-badge 1.5s ease-in-out infinite;
}
@keyframes pulse-badge {
  0%, 100% { opacity: 1; transform: scale(1); }
  50%       { opacity: 0.4; transform: scale(0.65); }
}
</style>
