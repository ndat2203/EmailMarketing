<script setup>
import { computed, onMounted, ref, watch } from 'vue'

const props = defineProps({
  success: { type: Number, default: 0 },
  failed:  { type: Number, default: 0 },
  pending: { type: Number, default: 0 },
  size:    { type: Number, default: 180 }
})

const canvasRef = ref(null)

const total = computed(() => props.success + props.failed + props.pending)

function draw() {
  const canvas = canvasRef.value
  if (!canvas) return
  const ctx = canvas.getContext('2d')
  const dpr = window.devicePixelRatio || 1
  const s = props.size
  canvas.width  = s * dpr
  canvas.height = s * dpr
  canvas.style.width  = s + 'px'
  canvas.style.height = s + 'px'
  ctx.scale(dpr, dpr)

  const cx = s / 2, cy = s / 2
  const r  = s / 2 - 16
  const lw = 22

  const t = total.value || 1
  const segments = [
    { value: props.success, color: '#10b981' },
    { value: props.failed,  color: '#ef4444' },
    { value: props.pending, color: '#2a2f52' }
  ]

  ctx.clearRect(0, 0, s, s)

  // Draw segments
  let startAngle = -Math.PI / 2
  segments.forEach(seg => {
    const sweep = (seg.value / t) * 2 * Math.PI
    if (sweep > 0) {
      ctx.beginPath()
      ctx.arc(cx, cy, r, startAngle, startAngle + sweep)
      ctx.strokeStyle = seg.color
      ctx.lineWidth = lw
      ctx.lineCap = 'butt'
      ctx.stroke()
      startAngle += sweep
    }
  })

  // Center text
  const pct = total.value ? Math.round((props.success / total.value) * 100) : 0
  ctx.fillStyle = '#e2e8f0'
  ctx.font = `bold ${Math.round(s * 0.15)}px Inter, sans-serif`
  ctx.textAlign = 'center'
  ctx.textBaseline = 'middle'
  ctx.fillText(pct + '%', cx, cy - 8)

  ctx.fillStyle = '#64748b'
  ctx.font = `${Math.round(s * 0.07)}px Inter, sans-serif`
  ctx.fillText('Thành công', cx, cy + 14)
}

onMounted(draw)
watch(() => [props.success, props.failed, props.pending], draw)
</script>

<template>
  <div class="donut-wrap">
    <canvas ref="canvasRef"></canvas>
    <div class="donut-legend">
      <div class="legend-item">
        <span class="legend-dot" style="background:#10b981"></span>
        <span class="legend-label">Thành công</span>
        <span class="legend-val" style="color:#10b981">{{ success.toLocaleString('vi-VN') }}</span>
      </div>
      <div class="legend-item">
        <span class="legend-dot" style="background:#ef4444"></span>
        <span class="legend-label">Thất bại</span>
        <span class="legend-val" style="color:#ef4444">{{ failed.toLocaleString('vi-VN') }}</span>
      </div>
      <div class="legend-item">
        <span class="legend-dot" style="background:#2a2f52"></span>
        <span class="legend-label">Chờ gửi</span>
        <span class="legend-val" style="color:var(--clr-text-subtle)">{{ pending.toLocaleString('vi-VN') }}</span>
      </div>
    </div>
  </div>
</template>

<style scoped>
.donut-wrap {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 20px;
}
.donut-legend {
  display: flex;
  flex-direction: column;
  gap: 8px;
  width: 100%;
}
.legend-item {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
}
.legend-dot {
  width: 10px; height: 10px;
  border-radius: 50%;
  flex-shrink: 0;
}
.legend-label { flex: 1; color: var(--clr-text-muted); }
.legend-val    { font-weight: 600; }
</style>
