<script setup>
defineProps({
  label:   String,
  value:   [String, Number],
  sub:     String,
  icon:    String,   // raw SVG string
  color:   { type: String, default: 'primary' },
  loading: Boolean
})
</script>

<template>
  <div class="stat-card" :class="`stat-card--${color}`">
    <div class="stat-card-top">
      <div class="stat-label">{{ label }}</div>
      <div class="stat-icon" :class="`stat-icon--${color}`" v-html="icon"></div>
    </div>
    <div class="stat-value">
      <span v-if="loading" class="stat-skeleton"></span>
      <span v-else>{{ typeof value === 'number' ? value.toLocaleString('vi-VN') : (value ?? '–') }}</span>
    </div>
    <div v-if="sub" class="stat-sub">{{ sub }}</div>
  </div>
</template>

<style scoped>
.stat-card {
  background: var(--clr-surface);
  border: 1px solid var(--clr-border);
  border-radius: var(--radius-lg);
  padding: 20px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  position: relative;
  overflow: hidden;
  transition: transform var(--transition), box-shadow var(--transition);
}
.stat-card:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
}
.stat-card::before {
  content: '';
  position: absolute;
  top: 0; left: 0; right: 0;
  height: 2px;
}
.stat-card--primary::before { background: var(--gradient-primary); }
.stat-card--success::before { background: var(--gradient-success); }
.stat-card--danger::before  { background: var(--gradient-danger); }
.stat-card--warning::before { background: var(--gradient-warning); }
.stat-card--info::before    { background: linear-gradient(135deg, #3b82f6, #60a5fa); }

.stat-card-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.stat-label {
  font-size: 12px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.07em;
  color: var(--clr-text-subtle);
}
.stat-icon {
  width: 36px; height: 36px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.stat-icon--primary { background: rgba(99,102,241,0.15); color: var(--clr-primary-hover); }
.stat-icon--success { background: rgba(16,185,129,0.15); color: var(--clr-success); }
.stat-icon--danger  { background: rgba(239,68,68,0.15);  color: var(--clr-danger); }
.stat-icon--warning { background: rgba(245,158,11,0.15); color: var(--clr-warning); }
.stat-icon--info    { background: rgba(59,130,246,0.15); color: var(--clr-info); }

.stat-value {
  font-size: 30px;
  font-weight: 700;
  color: var(--clr-text);
  letter-spacing: -0.03em;
  line-height: 1;
}
.stat-skeleton {
  display: block;
  width: 80px; height: 30px;
  background: linear-gradient(90deg, var(--clr-surface-2) 25%, var(--clr-surface-3) 50%, var(--clr-surface-2) 75%);
  background-size: 200% 100%;
  border-radius: var(--radius-sm);
  animation: skeleton-load 1.5s infinite;
}
@keyframes skeleton-load {
  0% { background-position: 200% 0; }
  100% { background-position: -200% 0; }
}
.stat-sub { font-size: 12px; color: var(--clr-text-subtle); }
</style>
