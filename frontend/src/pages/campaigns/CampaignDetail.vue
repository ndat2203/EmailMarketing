<script setup>
import { ref, computed, onMounted, onUnmounted, watch, watchEffect } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { campaignApi } from '../../services/campaignService.js'
import StatusBadge from '../../components/ui/StatusBadge.vue'
import StatCard    from '../../components/ui/StatCard.vue'
import ProgressBar from '../../components/ui/ProgressBar.vue'
import DonutChart  from '../../components/ui/DonutChart.vue'

const route  = useRoute()
const router = useRouter()

// ─── State ────────────────────────────────────────────────────
const campaign  = ref(null)
const logs      = ref([])
const loading   = ref(true)
const error     = ref(null)
const pauseLoading = ref(false)

// Pagination cho logs
const logsPage  = ref(1)
const logsLimit = 20
const logsTotal = ref(0);
const logsTotalPages = ref(1);
const logsFilter = ref('all') // all | success | failed | pending
const logsKeyword = ref("");

// ─── Computed ─────────────────────────────────────────────────
const c = computed(() => campaign.value?.data || {})

const isSending   = computed(() => c.value.status === 'sending')
const isCompleted = computed(() => ['completed', 'failed'].includes(c.value.status))

async function loadLogs(campaignId) {
    loading.value = true;

    try {
        const { data } = await campaignApi.getRecipients(campaignId, {
            page: logsPage.value,
            per_page: logsLimit,
            keyword: logsKeyword.value,
            status: logsFilter.value === "all" ? "" : logsFilter.value,
        });

        logs.value = data.data;
        logsTotal.value = data.pagination.total;
        logsTotalPages.value = data.pagination.last_page;
    } catch (e) {
        console.error(e);

        logs.value = [];
        logsTotal.value = 0;
        logsTotalPages.value = 1;
    } finally {
        loading.value = false;
    }
}

// ─── Icons for StatCards ──────────────────────────────────────
const ICON_USERS = `<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>`
const ICON_CHECK = `<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>`
const ICON_FAIL  = `<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>`
const ICON_CLOCK = `<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>`

// ─── Load data ────────────────────────────────────────────────
async function load(silent = false) {
  if (!silent) loading.value = true
  error.value = null

  try {
    const campaignData = await campaignApi.getById(route.params.id)
    campaign.value = campaignData.data
    console.log(campaign.value)

    // Load danh sách khách hàng của campaign
    await loadLogs(route.params.id)

  } catch (e) {
    error.value = e.message
  } finally {
    loading.value = false
  }
}

watch(logsPage, () => {
  loadLogs(route.params.id)
})

watch(logsFilter, () => {
  logsPage.value = 1
  loadLogs(route.params.id)
})

watchEffect(() => {
  console.log("c =", c.value)
})
// ─── Polling mỗi 3 giây khi đang gửi ─────────────────────────
let pollTimer = null
async function pollProgress() {
  try {
    const { data } = await campaignApi.getProgress(route.params.id)
    const p = data.data // { status, total, sent, failed, pending }
    // c.value = campaign.value?.data — tức là Laravel JSON response { data: {...}, success: true }
    // c.value.data là object campaign thực sự
    if (!campaign.value?.data) return
    campaign.value.data.status           = p.status
    campaign.value.data.total_recipients = p.total
    campaign.value.data.success_count    = p.sent
    campaign.value.data.failed_count     = p.failed
    campaign.value.data.pending_count    = p.pending
  } catch (e) {
    console.error('Progress poll error:', e)
  }
}

function startPolling() {
  if (pollTimer) return
  pollTimer = setInterval(() => {
    if (!isSending.value) { stopPolling(); return }
    pollProgress()
  }, 2000)
}
function stopPolling() {
  clearInterval(pollTimer)
  pollTimer = null
}

watch(isSending, (v) => { if (v) startPolling(); else stopPolling() }, { immediate: true })
watch(() => route.params.id, load)

onMounted(load)
onUnmounted(stopPolling)

// ─── Pause campaign ───────────────────────────────────────────
async function pauseCampaign() {
  pauseLoading.value = true
  try {
    await campaignApi.pause(route.params.id)
    await load(true)
  } catch (e) {
    alert(e.message)
  } finally {
    pauseLoading.value = false
  }
}

// ─── Helpers ─────────────────────────────────────────────────
function formatDate(iso) {
  if (!iso) return '–'
  return new Intl.DateTimeFormat('vi-VN', {
    day: '2-digit', month: '2-digit', year: 'numeric',
    hour: '2-digit', minute: '2-digit', second: '2-digit'
  }).format(new Date(iso))
}
function formatDuration(start, end) {
  if (!start) return '–'
  const s = new Date(start), e = end ? new Date(end) : new Date()
  const secs = Math.floor((e - s) / 1000)
  if (secs < 60) return `${secs}s`
  const m = Math.floor(secs / 60), r = secs % 60
  return `${m}m ${r}s`
}
</script>

<template>
  <div>
    <!-- ── Loading ─────────────────────────────────────────── -->
    <div v-if="loading" class="detail-loading">
      <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="spin" style="color:var(--clr-primary)"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
      <p class="text-muted">Đang tải chiến dịch...</p>
    </div>

    <!-- ── Error ───────────────────────────────────────────── -->
    <div v-else-if="error" class="empty-state">
      <div class="empty-state-icon">⚠️</div>
      <h3>Không thể tải chiến dịch</h3>
      <p>{{ error }}</p>
      <button class="btn btn-secondary mt-4" @click="load()">Thử lại</button>
    </div>

    <template v-else-if="campaign">
      <!-- ── Campaign header ──────────────────────────────── -->
      <div class="detail-header">
        <div class="detail-header-left">
          <RouterLink to="/campaigns" class="back-link">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>
            </svg>
            Tất cả chiến dịch
          </RouterLink>
          <div class="detail-title-row">
            <h1 class="detail-title">{{ c.name }}</h1>
            <StatusBadge :status="c.status" />
            <span v-if="isSending" class="live-badge">
              <span class="live-dot"></span>LIVE
            </span>
          </div>
          <div class="detail-meta">
            <span class="meta-item">
              <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
              Tạo: {{ formatDate(c.created_at) }}
            </span>
            <span v-if="c.started_at" class="meta-item">
              <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
              Đã chạy: {{ formatDuration(c.started_at, c.completed_at) }}
            </span>
          </div>
        </div>

        <div class="detail-header-right">
          <button v-if="isSending" class="btn btn-danger" :disabled="pauseLoading" @click="pauseCampaign">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>
            {{ pauseLoading ? 'Đang dừng...' : 'Dừng chiến dịch' }}
          </button>
          <span v-if="isCompleted" class="completed-tag">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
            Hoàn thành lúc {{ formatDate(c.completed_at) }}
          </span>
        </div>
      </div>

      <!-- ── Stat cards ──────────────────────────────────── -->
      <div class="stats-grid">
        <StatCard
          label="Tổng khách hàng"
          :value="c.total_recipients"
          :icon="ICON_USERS"
          color="primary"
          :loading="loading"
        />
        <StatCard
          label="Gửi thành công"
          :value="c.success_count"
          sub="Đã nhận được email"
          :icon="ICON_CHECK"
          color="success"
          :loading="loading"
        />
        <StatCard
          label="Gửi thất bại"
          :value="c.failed_count"
          sub="Sau tất cả lần thử"
          :icon="ICON_FAIL"
          color="danger"
          :loading="loading"
        />
        <StatCard
          label="Còn lại"
          :value="c.pending_count"
          sub="Chờ xử lý"
          :icon="ICON_CLOCK"
          color="warning"
          :loading="loading"
        />
      </div>

      <!-- ── Progress bar ────────────────────────────────── -->
      <div class="card progress-card">
        <div class="card-body">
          <div class="progress-label-row">
            <h4>Tiến độ gửi email</h4>
            <span v-if="isSending" class="polling-indicator">
              <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="spin"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
              Đang cập nhật...
            </span>
          </div>
          <ProgressBar
            :total="c.total_recipients || 0"
            :done="(c.success_count || 0) + (c.failed_count || 0)"
            size="lg"
            color="primary"
          />
        </div>
      </div>

      <!-- ── Chart + Logs ────────────────────────────────── -->
      <div class="chart-logs-grid">

        <!-- Donut chart -->
        <div class="card chart-card">
          <div class="card-header">
            <h4>Phân tích kết quả</h4>
          </div>
          <div class="card-body chart-body">
            <DonutChart
              :success="c.success_count || 0"
              :failed="c.failed_count || 0"
              :pending="c.pending_count || 0"
              :size="160"
            />
          </div>
        </div>

        <!-- Logs table -->
        <div class="card logs-card">
          <div class="card-header">
            <h4>Lịch sử gửi</h4>
            <!-- Filter chips -->
            <div class="log-filter-chips">
              <button
                v-for="f in [
                  { key: 'all',     label: 'Tất cả' },
                  { key: 'sent',    label: 'Thành công' },
                  { key: 'failed',  label: 'Thất bại' },
                  { key: 'pending', label: 'Chờ gửi' }
                ]"
                :key="f.key"
                class="chip"
                :class="{ 'chip--active': logsFilter === f.key }"
                @click="logsFilter = f.key; logsPage = 1"
              >
                {{ f.label }}
              </button>
            </div>
          </div>

          <!-- Logs table -->
          <div class="table-wrapper">
            <div v-if="logs.length === 0" class="empty-state" style="padding:40px">
              <div style="font-size:32px;margin-bottom:12px">📋</div>
              <p class="text-subtle">Chưa có bản ghi nào</p>
            </div>
            <table v-else>
              <thead>
                <tr>
                  <th>Khách hàng</th>
                  <th>Email</th>
                  <th>Trạng thái</th>
                  <th style="text-align:center">Số lần thử</th>
                  <th>Thời gian</th>
                  <th>Lỗi</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(log, i) in logs" :key="i">
                  <td>
                    <span style="font-weight:500">
                      {{ log.customer_name }}
                    </span>
                  </td>

                  <td>
                    <span class="log-email text-subtle">
                      {{ log.customer_email }}
                    </span>
                  </td>

                  <td>
                    <span class="log-email text-subtle">
                      {{ log.status }}
                    </span>
                  </td>

                  <td style="text-align:center">
                    <span class="attempt-badge" :class="`attempt-${log.status}`">
                      {{ log.retry_count }}
                    </span>
                  </td>

                  <td>
                    <span class="log-email text-subtle">
                      {{ log.sent_at }}
                    </span>
                  </td>

                  <td>
                    <span
                      v-if="log.error_message"
                      class="error-text"
                      :title="log.error_message"
                    >
                      {{ log.error_message.length > 40
                          ? log.error_message.slice(0, 40) + '...'
                          : log.error_message }}
                    </span>

                    <span v-else class="text-subtle">
                      –
                    </span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Logs pagination -->
          <div v-if="logsTotalPages > 1" class="card-footer logs-pagination">
            <button class="btn btn-ghost btn-sm" :disabled="logsPage === 1" @click="logsPage--">
              <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
            </button>
            <span class="text-subtle" style="font-size:13px">
              {{ logsPage }} / {{ logsTotalPages }}
              <span style="margin-left:8px">({{ logsTotal.toLocaleString('vi-VN') }} bản ghi)</span>
            </span>
            <button class="btn btn-ghost btn-sm" :disabled="logsPage >= logsTotalPages" @click="logsPage++">
              <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
            </button>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>

<style scoped>
/* Loading */
.detail-loading {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 16px;
  min-height: 300px;
}

/* Header */
.detail-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 28px;
  flex-wrap: wrap;
}
.detail-header-left { display: flex; flex-direction: column; gap: 10px; }
.back-link {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 13px;
  color: var(--clr-text-subtle);
  text-decoration: none;
  transition: color var(--transition);
}
.back-link:hover { color: var(--clr-primary); }

.detail-title-row {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}
.detail-title { font-size: 1.5rem; font-weight: 700; }

.live-badge {
  display: flex;
  align-items: center;
  gap: 5px;
  background: rgba(239,68,68,0.15);
  color: var(--clr-danger);
  padding: 3px 10px;
  border-radius: 100px;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.08em;
}
.live-dot {
  width: 7px; height: 7px;
  background: var(--clr-danger);
  border-radius: 50%;
  animation: pulse-dot 1s ease-in-out infinite;
}

.detail-meta {
  display: flex;
  align-items: center;
  gap: 20px;
  flex-wrap: wrap;
}
.meta-item {
  display: flex;
  align-items: center;
  gap: 5px;
  font-size: 13px;
  color: var(--clr-text-subtle);
}

.detail-header-right { display: flex; align-items: center; gap: 12px; }
.completed-tag {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 13px;
  color: var(--clr-success);
  background: rgba(16,185,129,0.1);
  border: 1px solid rgba(16,185,129,0.2);
  padding: 6px 12px;
  border-radius: var(--radius-md);
}

/* Stats grid */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 16px;
  margin-bottom: 20px;
}
@media (max-width: 1000px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 600px)  { .stats-grid { grid-template-columns: 1fr; } }

/* Progress card */
.progress-card { margin-bottom: 20px; }
.progress-label-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 16px;
}
.polling-indicator {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  color: var(--clr-primary-hover);
}

/* Chart + Logs layout */
.chart-logs-grid {
  display: grid;
  grid-template-columns: 280px 1fr;
  gap: 20px;
  align-items: start;
}
@media (max-width: 900px) {
  .chart-logs-grid { grid-template-columns: 1fr; }
}

.chart-body {
  display: flex;
  justify-content: center;
  padding: 24px;
}

/* Logs */
.log-filter-chips { display: flex; gap: 4px; flex-wrap: wrap; }
.chip {
  padding: 4px 10px;
  border-radius: 100px;
  border: 1px solid var(--clr-border);
  background: transparent;
  color: var(--clr-text-subtle);
  font-size: 12px;
  font-weight: 500;
  cursor: pointer;
  transition: all var(--transition);
  font-family: inherit;
}
.chip:hover { border-color: var(--clr-border-light); color: var(--clr-text-muted); }
.chip--active {
  background: rgba(99,102,241,0.12);
  border-color: var(--clr-primary);
  color: var(--clr-primary-hover);
}

.logs-pagination {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
}

.log-email { font-size: 13px; }

.attempt-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 24px; height: 24px;
  border-radius: 50%;
  font-size: 12px;
  font-weight: 600;
}
.attempt-success { background: rgba(16,185,129,0.15); color: var(--clr-success); }
.attempt-failed  { background: rgba(239,68,68,0.15);  color: var(--clr-danger); }
.attempt-pending { background: var(--clr-surface-3);   color: var(--clr-text-subtle); }

.error-text {
  font-size: 12px;
  color: var(--clr-danger);
  cursor: help;
}

@keyframes pulse-dot {
  0%, 100% { opacity: 1; transform: scale(1); }
  50% { opacity: 0.4; transform: scale(0.7); }
}
</style>
