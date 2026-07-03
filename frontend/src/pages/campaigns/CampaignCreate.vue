<script setup>
import { ref, reactive, computed, watch } from 'vue'
import { useRouter } from 'vue-router'
import { campaignApi } from '../../services/campaignService.js'

const router = useRouter()

// ─── Step state (1: Info, 2: Customers) ────────────────────
const step = ref(1)

// ─── Form data ───────────────────────────────────────────────
const form = reactive({
  name:       '',
  subject:    '',
  content:    '',
  maxRetries: 3,
  targetType: 'all',      // 'all' | 'selected'
  selectedIds: []          // id list when targetType = 'selected'
})

const errors = reactive({})

// ─── Customer selector state ──────────────────────────────────
const custLoading   = ref(false)
const custSearch    = ref('')
const custPage      = ref(1)
const custLimit     = 15
const custList      = ref([])
const custTotal     = ref(0)
const custTotalPages= ref(1)
const selectAll     = ref(false)

async function loadCustomers() {
  custLoading.value = true;

  try {
    const { data } = await campaignApi.getCustomers({
      keyword: custSearch.value,
      page: custPage.value,
      per_page: custLimit,
    });

    custList.value = data.data;
    custTotal.value = data.pagination.total;
    custTotalPages.value = data.pagination.last_page;
  } catch (error) {
    console.error(error);

    custList.value = [];
    custTotal.value = 0;
    custTotalPages.value = 1;
  } finally {
    custLoading.value = false;
  }
}

watch([() => form.targetType], ([t]) => {
  if (t === 'selected') loadCustomers()
})
watch(custSearch, () => { custPage.value = 1; loadCustomers() })
watch(custPage,   () => loadCustomers())

function toggleCustomer(id) {
  const idx = form.selectedIds.indexOf(id)
  if (idx === -1) form.selectedIds.push(id)
  else            form.selectedIds.splice(idx, 1)
}
function toggleSelectAll() {
  const pageIds = custList.value.map(c => c.id)
  if (pageIds.every(id => form.selectedIds.includes(id))) {
    form.selectedIds = form.selectedIds.filter(id => !pageIds.includes(id))
    selectAll.value  = false
  } else {
    pageIds.forEach(id => { if (!form.selectedIds.includes(id)) form.selectedIds.push(id) })
    selectAll.value  = true
  }
}
const pageAllChecked = computed(() =>
  custList.value.length > 0 && custList.value.every(c => form.selectedIds.includes(c.id))
)

// ─── Validation ───────────────────────────────────────────────
function validate() {
  Object.keys(errors).forEach(k => delete errors[k])
  if (!form.name.trim())    errors.name    = 'Vui lòng nhập tên chiến dịch'
  if (!form.subject.trim()) errors.subject = 'Vui lòng nhập chủ đề email'
  if (!form.content.trim()) errors.content = 'Vui lòng nhập nội dung email'
  if (!form.maxRetries || form.maxRetries < 1) errors.maxRetries = 'Số lần thử lại phải ≥ 1'
  if (form.targetType === 'selected' && form.selectedIds.length === 0)
    errors.customers = 'Vui lòng chọn ít nhất 1 khách hàng'
  return Object.keys(errors).length === 0
}

// ─── Confirm modal ───────────────────────────────────────────
const showConfirm = ref(false)
const submitting  = ref(false)
const submitError = ref(null)

function openConfirm() {
  if (!validate()) return
  showConfirm.value = true
}

async function submitCampaign() {
  submitting.value  = true
  submitError.value = null
  try {
    const payload = {
      name:         form.name,
      subject:      form.subject,
      content:      form.content,
      channel:      'email',
      max_retries:  Number(form.maxRetries),
      target_type:  form.targetType,
      customer_ids: form.targetType === 'selected' ? form.selectedIds : [],
    }

    // 1. Tạo campaign
    const createRes = await campaignApi.create(payload)
    const campaignId = createRes.data?.data?.id

    if (!campaignId) throw new Error('Không lấy được ID chiến dịch vừa tạo.')

    // 2. Dispatch gửi — API trả về ngay, không chờ gửi xong
    await campaignApi.send(campaignId)

    // 3. Chuyển sang trang detail để theo dõi tiến độ realtime
    router.push({ name: 'CampaignDetail', params: { id: campaignId } })
  } catch (e) {
    submitError.value = e?.response?.data?.message ?? e.message
  } finally {
    submitting.value = false
  }
}

async function saveDraft() {
  if (!form.name.trim()) { errors.name = 'Vui lòng nhập tên chiến dịch'; return }
  submitting.value  = true
  submitError.value = null
  try {
    const payload = {
      name:        form.name,
      subject:     form.subject,
      content:     form.content,
      max_retries: Number(form.maxRetries),
      target_type: form.targetType,
      customer_ids: form.targetType === 'selected' ? form.selectedIds : []
    }
    const campaign = await campaignApi.create(payload)
    router.push('/campaigns')
  } catch (e) {
    submitError.value = e.message
  } finally {
    submitting.value = false
  }
}

// ─── Customer count label ────────────────────────────────────
const custCountLabel = computed(() => {
  if (form.targetType === 'all') return `Tất cả khách hàng (${custTotal.value || '?'})`
  return `Đã chọn ${form.selectedIds.length.toLocaleString('vi-VN')} khách hàng`
})

// ─── Email preview ────────────────────────────────────────────
const previewName = '{{Tên khách hàng}}'
</script>

<template>
  <div>
    <!-- ── Page title ─────────────────────────────────────── -->
    <div class="page-title-row">
      <div>
        <h1>Tạo chiến dịch mới</h1>
        <p class="text-muted mt-1">Thiết lập nội dung và đối tượng nhận email</p>
      </div>
      <RouterLink to="/campaigns" class="btn btn-ghost">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>
        </svg>
        Quay lại
      </RouterLink>
    </div>

    <!-- ── Main layout: Form + Preview ───────────────────── -->
    <div class="create-layout">

      <!-- ════ LEFT: Form ════ -->
      <div class="create-form-col">

        <!-- ── Section 1: Campaign info ───────────────────── -->
        <div class="card">
          <div class="card-header">
            <div class="section-title">
              <span class="section-num">1</span>
              <h3>Thông tin chiến dịch</h3>
            </div>
          </div>
          <div class="card-body">
            <div class="form-grid">
              <!-- Tên chiến dịch -->
              <div class="form-group" style="grid-column: 1/-1">
                <label class="form-label">Tên chiến dịch <span class="required">*</span></label>
                <input
                  id="campaign-name"
                  v-model="form.name"
                  type="text"
                  class="form-input"
                  :class="{ 'input-error': errors.name }"
                  placeholder="VD: Khuyến mãi Tết 2025"
                />
                <span v-if="errors.name" class="form-error">{{ errors.name }}</span>
              </div>

              <!-- Chủ đề email -->
              <div class="form-group" style="grid-column: 1/-1">
                <label class="form-label">Chủ đề email (Subject) <span class="required">*</span></label>
                <input
                  id="campaign-subject"
                  v-model="form.subject"
                  type="text"
                  class="form-input"
                  :class="{ 'input-error': errors.subject }"
                  placeholder="VD: 🎉 Ưu đãi đặc biệt chỉ dành riêng cho bạn!"
                />
                <span v-if="errors.subject" class="form-error">{{ errors.subject }}</span>
              </div>

              <!-- Nội dung email -->
              <div class="form-group" style="grid-column: 1/-1">
                <label class="form-label">Nội dung email <span class="required">*</span></label>
                <textarea
                  id="campaign-content"
                  v-model="form.content"
                  class="form-textarea"
                  :class="{ 'input-error': errors.content }"
                  style="min-height: 200px"
                  placeholder="Nhập nội dung email. Sử dụng {{Tên khách hàng}} để cá nhân hóa..."
                ></textarea>
                <div class="form-hint">Hỗ trợ biến: <code>&#123;&#123;Tên khách hàng&#125;&#125;</code>, <code>&#123;&#123;Email&#125;&#125;</code></div>
                <span v-if="errors.content" class="form-error">{{ errors.content }}</span>
              </div>

              <!-- Số lần thử lại -->
              <div class="form-group">
                <label class="form-label">Số lần thử lại khi thất bại <span class="required">*</span></label>
                <input
                  id="campaign-retry"
                  v-model.number="form.maxRetries"
                  type="number"
                  min="1"
                  max="10"
                  class="form-input"
                  :class="{ 'input-error': errors.maxRetries }"
                  style="max-width: 120px"
                />
                <div class="form-hint">Khuyến nghị: 3 lần</div>
                <span v-if="errors.maxRetries" class="form-error">{{ errors.maxRetries }}</span>
              </div>
            </div>
          </div>
        </div>

        <!-- ── Section 2: Customer selection ──────────────── -->
        <div class="card">
          <div class="card-header">
            <div class="section-title">
              <span class="section-num">2</span>
              <h3>Đối tượng nhận email</h3>
            </div>
            <span v-if="form.targetType === 'selected' && form.selectedIds.length > 0" class="selected-badge">
              {{ form.selectedIds.length.toLocaleString('vi-VN') }} đã chọn
            </span>
          </div>
          <div class="card-body">

            <!-- Target type radio cards -->
            <div class="radio-group" style="margin-bottom: 20px">
              <label class="radio-card" :class="{ active: form.targetType === 'all' }">
                <input type="radio" v-model="form.targetType" value="all" />
                <div>
                  <div class="radio-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:inline;vertical-align:middle;margin-right:6px"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    Tất cả khách hàng
                  </div>
                  <div class="radio-desc">Gửi đến toàn bộ danh sách khách hàng</div>
                </div>
              </label>
              <label class="radio-card" :class="{ active: form.targetType === 'selected' }">
                <input type="radio" v-model="form.targetType" value="selected" />
                <div>
                  <div class="radio-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:inline;vertical-align:middle;margin-right:6px"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                    Chọn từ danh sách
                  </div>
                  <div class="radio-desc">Chọn thủ công khách hàng muốn gửi</div>
                </div>
              </label>
            </div>

            <!-- Customer list table (when selected mode) -->
            <Transition name="slide-up">
              <div v-if="form.targetType === 'selected'" class="cust-selector">
                <!-- Search bar -->
                <div class="cust-search-bar">
                  <div class="search-input-wrap">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="search-icon">
                      <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                    </svg>
                    <input
                      v-model="custSearch"
                      type="text"
                      placeholder="Tìm theo tên, email..."
                      class="form-input search-input"
                    />
                  </div>
                  <span class="cust-total-info text-subtle">{{ custTotal.toLocaleString('vi-VN') }} khách hàng</span>
                </div>

                <!-- Table -->
                <div class="cust-table-wrap">
                  <div v-if="custLoading" class="cust-loading">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="spin"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
                    Đang tải...
                  </div>
                  <table v-else>
                    <thead>
                      <tr>
                        <th style="width:40px">
                          <input type="checkbox" :checked="pageAllChecked" @change="toggleSelectAll" />
                        </th>
                        <th>Tên khách hàng</th>
                        <th>Email</th>
                        <th>Phone</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr
                        v-for="c in custList"
                        :key="c.id"
                        class="cust-row"
                        :class="{ 'cust-row--selected': form.selectedIds.includes(c.id) }"
                        @click="toggleCustomer(c.id)"
                      >
                        <td @click.stop>
                          <input
                            type="checkbox"
                            :checked="form.selectedIds.includes(c.id)"
                            @change="toggleCustomer(c.id)"
                          />
                        </td>
                        <td>{{ c.name }}</td>
                        <td class="text-subtle">{{ c.email }}</td>
                        <td>
                          {{ c.phone || '–' }}
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>

                <!-- Pagination -->
                <div v-if="custTotalPages > 1" class="cust-pagination">
                  <button class="btn btn-ghost btn-sm" :disabled="custPage === 1" @click="custPage--">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
                  </button>
                  <span class="page-info text-subtle">Trang {{ custPage }} / {{ custTotalPages }}</span>
                  <button class="btn btn-ghost btn-sm" :disabled="custPage >= custTotalPages" @click="custPage++">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                  </button>
                </div>

                <span v-if="errors.customers" class="form-error">{{ errors.customers }}</span>
              </div>
            </Transition>
          </div>
        </div>

        <!-- ── Action buttons ─────────────────────────────── -->
        <div v-if="submitError" class="alert-error">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
          {{ submitError }}
        </div>
        <div class="form-actions">
          <button class="btn btn-secondary" :disabled="submitting" @click="saveDraft">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
            Lưu nháp
          </button>
          <button class="btn btn-primary btn-lg" :disabled="submitting" @click="openConfirm">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>
            </svg>
            Gửi chiến dịch
          </button>
        </div>
      </div>

      <!-- ════ RIGHT: Email preview ════ -->
      <div class="preview-col">
        <div class="card preview-card">
          <div class="card-header">
            <h4 style="font-size:14px; font-weight:600">
              <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:middle;margin-right:6px"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
              Xem trước email
            </h4>
          </div>
          <div class="card-body preview-body">
            <!-- Email client mockup -->
            <div class="email-client">
              <div class="email-meta">
                <div class="email-meta-row">
                  <span class="email-meta-label">Từ:</span>
                  <span class="email-meta-val">no-reply@company.com</span>
                </div>
                <div class="email-meta-row">
                  <span class="email-meta-label">Đến:</span>
                  <span class="email-meta-val">{{ previewName }} &lt;customer@example.com&gt;</span>
                </div>
                <div class="email-meta-row">
                  <span class="email-meta-label">Chủ đề:</span>
                  <span class="email-meta-val email-subject-preview">{{ form.subject || 'Chủ đề email của bạn' }}</span>
                </div>
              </div>
              <div class="email-divider"></div>
              <div class="email-body-preview">
                <div v-if="form.content" class="email-content-text" style="white-space:pre-wrap">{{ form.content }}</div>
                <div v-else class="email-placeholder">
                  <span>Nội dung email sẽ hiển thị ở đây...</span>
                </div>
              </div>
            </div>

            <!-- Target summary -->
            <div class="target-summary">
              <div class="target-row">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                <span>{{ custCountLabel }}</span>
              </div>
              <div class="target-row">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
                <span>Tối đa {{ form.maxRetries }} lần thử lại</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ══════════════ CONFIRM MODAL ══════════════ -->
    <Transition name="fade">
      <div v-if="showConfirm" class="modal-overlay" @click.self="showConfirm = false">
        <div class="modal-box">
          <div class="modal-header">
            <div class="modal-icon" style="background:rgba(99,102,241,0.15)">🚀</div>
            <div>
              <h3 style="font-size:18px; margin-bottom:6px">Xác nhận gửi chiến dịch</h3>
              <p class="text-muted" style="font-size:14px">Hệ thống sẽ bắt đầu gửi email ngay lập tức.</p>
            </div>
          </div>
          <div class="modal-body">
            <div class="confirm-summary">
              <div class="confirm-row">
                <span class="confirm-label">Tên chiến dịch</span>
                <span class="confirm-val">{{ form.name }}</span>
              </div>
              <div class="confirm-row">
                <span class="confirm-label">Đối tượng</span>
                <span class="confirm-val">{{ custCountLabel }}</span>
              </div>
              <div class="confirm-row">
                <span class="confirm-label">Chủ đề email</span>
                <span class="confirm-val">{{ form.subject }}</span>
              </div>
              <div class="confirm-row">
                <span class="confirm-label">Số lần thử lại</span>
                <span class="confirm-val">{{ form.maxRetries }} lần</span>
              </div>
            </div>
            <div class="confirm-notice">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
              <span>Chiến dịch sẽ được đưa vào hàng đợi. Bạn có thể theo dõi tiến độ realtime trên trang chi tiết.</span>
            </div>
            <div v-if="submitError" class="alert-error mt-4">{{ submitError }}</div>
          </div>
          <div class="modal-footer">
            <button class="btn btn-secondary" :disabled="submitting" @click="showConfirm = false">Hủy</button>
            <button class="btn btn-primary" :disabled="submitting" @click="submitCampaign">
              <svg v-if="submitting" xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="spin"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
              <svg v-else xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
              {{ submitting ? 'Đang xử lý...' : 'Xác nhận gửi' }}
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </div>
</template>

<style scoped>
/* Layout */
.create-layout {
  display: grid;
  grid-template-columns: 1fr 360px;
  gap: 24px;
  align-items: start;
}
@media (max-width: 1100px) {
  .create-layout { grid-template-columns: 1fr; }
  .preview-col { order: -1; }
}

.create-form-col { display: flex; flex-direction: column; gap: 20px; }

/* Section title */
.section-title { display: flex; align-items: center; gap: 10px; }
.section-num {
  width: 26px; height: 26px;
  background: var(--gradient-primary);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 12px;
  font-weight: 700;
  color: #fff;
  flex-shrink: 0;
}

.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}

.input-error { border-color: var(--clr-danger) !important; }

/* Radio cards */
.radio-title { font-size: 14px; font-weight: 600; color: var(--clr-text); margin-bottom: 3px; }
.radio-desc  { font-size: 12px; color: var(--clr-text-subtle); }

/* Customer selector */
.cust-selector {
  border: 1px solid var(--clr-border);
  border-radius: var(--radius-md);
  overflow: hidden;
}
.cust-search-bar {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px;
  background: var(--clr-surface-2);
  border-bottom: 1px solid var(--clr-border);
}
.search-input-wrap { flex: 1; position: relative; }
.search-icon {
  position: absolute;
  left: 12px; top: 50%;
  transform: translateY(-50%);
  color: var(--clr-text-subtle);
  pointer-events: none;
}
.search-input { padding-left: 36px; }
.cust-total-info { font-size: 12px; white-space: nowrap; }

.cust-table-wrap { max-height: 320px; overflow-y: auto; }
.cust-loading {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  padding: 32px;
  color: var(--clr-text-subtle);
}
.cust-row { cursor: pointer; }
.cust-row--selected { background: rgba(99,102,241,0.06); }

.cust-pagination {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  padding: 10px;
  border-top: 1px solid var(--clr-border);
  background: var(--clr-surface-2);
}
.page-info { font-size: 13px; }

/* Segment tags */
.segment-tag {
  font-size: 11px;
  font-weight: 600;
  padding: 2px 8px;
  border-radius: 100px;
}
.seg-vip      { background: rgba(245,158,11,0.15); color: var(--clr-warning); }
.seg-standard { background: rgba(99,102,241,0.12); color: var(--clr-primary-hover); }
.seg-new      { background: rgba(16,185,129,0.12); color: var(--clr-success); }

/* Selected badge */
.selected-badge {
  background: rgba(99,102,241,0.15);
  color: var(--clr-primary-hover);
  padding: 3px 10px;
  border-radius: 100px;
  font-size: 12px;
  font-weight: 600;
}

/* Form actions */
.form-actions {
  display: flex;
  gap: 12px;
  justify-content: flex-end;
}

/* Alert error */
.alert-error {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 16px;
  background: rgba(239,68,68,0.1);
  border: 1px solid rgba(239,68,68,0.3);
  border-radius: var(--radius-md);
  color: var(--clr-danger);
  font-size: 14px;
  margin-bottom: 4px;
}

/* Preview */
.preview-col { position: sticky; top: 80px; }
.preview-card { overflow: visible; }
.preview-body { padding: 0; }
.email-client {
  background: var(--clr-surface-2);
  border-radius: 0 0 var(--radius-md) var(--radius-md);
}
.email-meta {
  padding: 16px;
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.email-meta-row { display: flex; gap: 8px; align-items: baseline; font-size: 13px; }
.email-meta-label { color: var(--clr-text-subtle); min-width: 64px; font-size: 12px; }
.email-meta-val   { color: var(--clr-text-muted); flex: 1; word-break: break-all; }
.email-subject-preview { color: var(--clr-text); font-weight: 500; }
.email-divider { height: 1px; background: var(--clr-border); }
.email-body-preview { padding: 16px; min-height: 120px; }
.email-content-text { font-size: 13px; color: var(--clr-text-muted); line-height: 1.8; }
.email-placeholder {
  display: flex;
  align-items: center;
  justify-content: center;
  height: 100px;
  color: var(--clr-text-subtle);
  font-size: 13px;
  font-style: italic;
}

/* Target summary */
.target-summary {
  padding: 14px 16px;
  border-top: 1px solid var(--clr-border);
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.target-row {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
  color: var(--clr-text-muted);
}

/* Confirm modal summary */
.confirm-summary {
  background: var(--clr-surface-2);
  border: 1px solid var(--clr-border);
  border-radius: var(--radius-md);
  overflow: hidden;
  margin-bottom: 16px;
}
.confirm-row {
  display: flex;
  gap: 12px;
  padding: 10px 14px;
  border-bottom: 1px solid var(--clr-border);
  font-size: 13px;
}
.confirm-row:last-child { border-bottom: none; }
.confirm-label { color: var(--clr-text-subtle); min-width: 120px; }
.confirm-val   { color: var(--clr-text); font-weight: 500; flex: 1; }
.confirm-notice {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  background: rgba(59,130,246,0.08);
  border: 1px solid rgba(59,130,246,0.2);
  border-radius: var(--radius-md);
  padding: 12px 14px;
  font-size: 13px;
  color: var(--clr-info);
  line-height: 1.5;
}

code {
  background: var(--clr-surface-3);
  padding: 1px 6px;
  border-radius: 4px;
  font-size: 12px;
  color: var(--clr-accent);
}

.mt-4 { margin-top: 16px; }
</style>
