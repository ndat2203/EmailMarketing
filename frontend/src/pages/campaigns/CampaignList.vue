<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRouter } from 'vue-router'
import { campaignApi } from '../../services/campaignService.js'
import StatusBadge from '../../components/ui/StatusBadge.vue'

const router = useRouter()

// ─── State ───────────────────────────────────────────────────
const campaigns  = ref([])
const loading    = ref(true)
const error      = ref(null)
const activeFilter = ref('all')

// ─── Filter tabs ─────────────────────────────────────────────
const filters = [
  { key: 'all',       label: 'Tất cả' },
  { key: 'draft',     label: 'Nháp' },
  { key: 'sending',   label: 'Đang gửi' },
  { key: 'completed', label: 'Hoàn thành' },
  { key: 'failed',    label: 'Thất bại' }
]

const filtered = computed(() =>
  activeFilter.value === 'all'
    ? campaigns.value
    : campaigns.value.filter(c => c.status === activeFilter.value)
)

// ─── Counters for filter badges ───────────────────────────────
function countByStatus(s) {
  return campaigns.value.filter(c => c.status === s).length
}

// ─── Load data ────────────────────────────────────────────────
async function load() {
  loading.value = true;
  error.value = null;

  try {
    const { data } = await campaignApi.getAll();

    campaigns.value = data.data;
  } catch (e) {
    error.value = e.response?.data?.message || e.message;
    campaigns.value = [];
  } finally {
    loading.value = false;
  }
}

onMounted(load)

// ─── Helpers ─────────────────────────────────────────────────
function formatDate(iso) {
  if (!iso) return '–'
  return new Intl.DateTimeFormat('vi-VN', {
    day: '2-digit', month: '2-digit', year: 'numeric',
    hour: '2-digit', minute: '2-digit'
  }).format(new Date(iso))
}

function pct(c) {
  if (!c.total_count) return 0
  return Math.round(((c.success_count || 0) / c.total_count) * 100)
}
</script>

<template>
  <div>
    <!-- ── Page title row ───────────────────────────────────── -->
    <div class="page-title-row">
      <div>
        <h1>Chiến dịch Email</h1>
        <p class="text-muted mt-1">Quản lý và theo dõi các chiến dịch email marketing</p>
      </div>
      <RouterLink to="/campaigns/create" class="btn btn-primary">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        Tạo chiến dịch mới
      </RouterLink>
    </div>

    <!-- ── Filter tabs ───────────────────────────────────────── -->
    <div class="filter-tabs">
      <button
        v-for="f in filters"
        :key="f.key"
        class="filter-tab"
        :class="{ 'filter-tab--active': activeFilter === f.key }"
        @click="activeFilter = f.key"
      >
        {{ f.label }}
        <span v-if="f.key !== 'all'" class="filter-count">
          {{ countByStatus(f.key) }}
        </span>
        <span v-else class="filter-count">{{ campaigns.length }}</span>
      </button>
    </div>

    <!-- ── Content card ──────────────────────────────────────── -->
    <div class="card">
      <!-- Loading skeleton -->
      <div v-if="loading" class="loading-state">
        <div v-for="i in 5" :key="i" class="skeleton-row">
          <div class="skeleton-cell w-40"></div>
          <div class="skeleton-cell w-24"></div>
          <div class="skeleton-cell w-16"></div>
          <div class="skeleton-cell w-16"></div>
          <div class="skeleton-cell w-16"></div>
          <div class="skeleton-cell w-28"></div>
        </div>
      </div>

      <!-- Error -->
      <div v-else-if="error" class="empty-state">
        <div class="empty-state-icon">⚠️</div>
        <h3>Không thể tải dữ liệu</h3>
        <p>{{ error }}</p>
        <button class="btn btn-secondary mt-4" @click="load">Thử lại</button>
      </div>

      <!-- Empty -->
      <div v-else-if="filtered.length === 0" class="empty-state">
        <div class="empty-state-icon">📭</div>
        <h3>Chưa có chiến dịch nào</h3>
        <p>Tạo chiến dịch đầu tiên của bạn để bắt đầu gửi email marketing.</p>
        <RouterLink to="/campaigns/create" class="btn btn-primary mt-4">
          Tạo chiến dịch ngay
        </RouterLink>
      </div>

      <!-- Table -->
      <div v-else class="table-wrapper">
        <table>
          <thead>
            <tr>
              <th>Tên chiến dịch</th>
              <th>Trạng thái</th>
              <th style="text-align:right">Tổng KH</th>
              <th style="text-align:right">Thành công</th>
              <th style="text-align:right">Thất bại</th>
              <th>Tiến độ</th>
              <th>Ngày tạo</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="c in filtered" :key="c.id">
              <!-- Name -->
              <td>
                <div class="campaign-name">{{ c.name }}</div>
                <div class="campaign-subject text-subtle">{{ c.subject }}</div>
              </td>

              <!-- Status -->
              <td><StatusBadge :status="c.status" /></td>

              <!-- Total -->
              <td style="text-align:right">
                <span class="num-cell">{{ (c.total_count || 0).toLocaleString('vi-VN') }}</span>
              </td>

              <!-- Success -->
              <td style="text-align:right">
                <span class="num-cell text-success">{{ (c.success_count || 0).toLocaleString('vi-VN') }}</span>
              </td>

              <!-- Failed -->
              <td style="text-align:right">
                <span class="num-cell text-danger">{{ (c.failed_count || 0).toLocaleString('vi-VN') }}</span>
              </td>

              <!-- Progress mini bar -->
              <td>
                <div class="mini-progress-wrap">
                  <div class="mini-progress-track">
                    <div
                      class="mini-progress-fill"
                      :style="{ width: pct(c) + '%' }"
                      :class="c.status === 'failed' ? 'mini-progress-fill--danger' : 'mini-progress-fill--success'"
                    ></div>
                  </div>
                  <span class="mini-pct text-subtle">{{ pct(c) }}%</span>
                </div>
              </td>

              <!-- Date -->
              <td>
                <span class="text-subtle" style="font-size:13px">{{ formatDate(c.created_at) }}</span>
              </td>

              <!-- Actions -->
              <td>
                <div class="action-btns">
                  <RouterLink :to="`/campaigns/${c.id}`" class="btn btn-ghost btn-sm" title="Xem chi tiết">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                    </svg>
                    Chi tiết
                  </RouterLink>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* Filter Tabs */
.filter-tabs {
  display: flex;
  gap: 4px;
  margin-bottom: 20px;
  background: var(--clr-surface);
  border: 1px solid var(--clr-border);
  border-radius: var(--radius-md);
  padding: 4px;
  width: fit-content;
}
.filter-tab {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 7px 14px;
  border-radius: 6px;
  border: none;
  background: transparent;
  color: var(--clr-text-muted);
  font-size: 13px;
  font-weight: 500;
  cursor: pointer;
  transition: all var(--transition);
  font-family: inherit;
}
.filter-tab:hover { color: var(--clr-text); background: var(--clr-surface-2); }
.filter-tab--active { background: var(--clr-surface-3); color: var(--clr-text); }
.filter-count {
  background: var(--clr-surface-3);
  border-radius: 100px;
  padding: 1px 7px;
  font-size: 11px;
  font-weight: 600;
}
.filter-tab--active .filter-count { background: rgba(99,102,241,0.2); color: var(--clr-primary-hover); }

/* Campaign info in table */
.campaign-name { font-weight: 600; font-size: 14px; margin-bottom: 2px; }
.campaign-subject { font-size: 12px; }

/* Numbers */
.num-cell { font-weight: 600; font-size: 15px; font-variant-numeric: tabular-nums; }

/* Mini progress */
.mini-progress-wrap {
  display: flex;
  align-items: center;
  gap: 8px;
  min-width: 100px;
}
.mini-progress-track {
  flex: 1;
  height: 6px;
  background: var(--clr-surface-3);
  border-radius: 100px;
  overflow: hidden;
}
.mini-progress-fill {
  height: 100%;
  border-radius: 100px;
  transition: width 0.5s ease;
}
.mini-progress-fill--success { background: var(--gradient-success); }
.mini-progress-fill--danger  { background: var(--gradient-danger); }
.mini-pct { font-size: 12px; white-space: nowrap; }

/* Action buttons */
.action-btns { display: flex; gap: 4px; }

/* Loading skeleton */
.loading-state { padding: 8px 0; }
.skeleton-row {
  display: flex;
  gap: 16px;
  align-items: center;
  padding: 16px 16px;
  border-bottom: 1px solid var(--clr-border);
}
.skeleton-cell {
  height: 14px;
  border-radius: 4px;
  background: linear-gradient(90deg, var(--clr-surface-2) 25%, var(--clr-surface-3) 50%, var(--clr-surface-2) 75%);
  background-size: 200% 100%;
  animation: skeleton-load 1.5s infinite;
  flex-shrink: 0;
}
.w-16  { width: 64px; }
.w-24  { width: 96px; }
.w-28  { width: 112px; }
.w-40  { width: 160px; }
@keyframes skeleton-load {
  0% { background-position: 200% 0; }
  100% { background-position: -200% 0; }
}
</style>
