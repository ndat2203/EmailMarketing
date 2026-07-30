<script setup>
import { ref, reactive, computed, watch } from 'vue'
import { useRouter } from 'vue-router'
import { campaignApi } from '../../services/campaignService.js'
import { EmailEditor } from 'vue-email-editor'
import { nextTick, toRaw } from 'vue'
import VueMonacoEditor from '@guolao/vue-monaco-editor'
import { Ckeditor } from '@ckeditor/ckeditor5-vue' // 🟢 Dùng Named Import { Ckeditor } thay vì import mặc định
import ClassicEditor from '@ckeditor/ckeditor5-build-classic'
import { QuillEditor } from '@vueup/vue-quill'
import '@vueup/vue-quill/dist/vue-quill.snow.css'
import beautify from 'js-beautify'
import axios from "axios";

const router = useRouter()

// ─── Step state (1: Info, 2: Customers) ────────────────────
const step = ref(1)

// ─── Form data ───────────────────────────────────────────────
const form = reactive({
  name:        '',
  subject:     '',
  content:     '',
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

// ─── Email Editor ───────────────────────────────────────────────
const emailEditor = ref(null)

const minHeight = '650px'
const locale = 'en'
const projectId = 710144

const tools = {}

const options = {
  features: {
    undoRedo: true,
    preview: false
  },
  customBlocks: [
    {
      name: 'carousel',
      label: 'Carousel',
      icon: 'fa-images',
      category: 'Contents',
      tags: ['carousel', 'slider', 'image'],
      attributes: {
        images: [
          { url: 'https://via.placeholder.com/600x300' },
          { url: 'https://via.placeholder.com/600x300' }
        ]
      }
    }
  ]
}

const appearance = {
  theme: 'dark',
  panels: {
    tools: {
      dock: 'right',
    },
  },
}

// ─── PREVIEW MODAL STATE & LOGIC ─────────────────────────────
const showPreviewModal = ref(false)
const previewHtml = ref('')
const previewDevice = ref('desktop') // 'desktop' | 'tablet' | 'mobile'

// Độ rộng màn hình hiện tại (mặc định 1280)
const previewWidth = ref(1280) 

// Danh sách các thiết bị y hệt Unlayer
const devicesList = [
  // Desktop
  { group: 'Desktop', name: 'Surface Book', width: 1500, icon: '💻' },
  { group: 'Desktop', name: 'MacBook Pro', width: 1440, icon: '💻' },
  { group: 'Desktop', name: 'iMac', width: 1280, icon: '💻' },
  { group: 'Desktop', name: 'MacBook', width: 1152, icon: '💻' },
  // Tablet
  { group: 'Tablet', name: 'Surface Pro 4', width: 1368, icon: '📱' },
  { group: 'Tablet', name: 'iPad Pro 12.9"', width: 1024, icon: '📱' },
  { group: 'Tablet', name: 'iPad Pro 11"', width: 834, icon: '📱' },
  { group: 'Tablet', name: 'iPad Mini', width: 768, icon: '📱' },
  // Mobile
  { group: 'Mobile', name: 'iPhone 15 Pro Max', width: 430, icon: '📲' },
  { group: 'Mobile', name: 'iPhone 15 / 14 / 13 Pro', width: 393, icon: '📲' },
  { group: 'Mobile', name: 'iPhone SE', width: 375, icon: '📲' },
]

function selectDevice(width) {
  previewWidth.value = Number(width)
}

// ─── UNDO / REDO HANDLERS ────────────────────────────────────
function handleUndo() {
  if (emailEditor.value?.editor) {
    emailEditor.value.editor.undo()
  }
}
function handleRedo() {
  if (emailEditor.value?.editor) {
    emailEditor.value.editor.redo()
  }
}

const editorLoaded = () => {
  console.log('editorLoaded')
}

const editorReady = () => {
  console.log('--- UNLAYER EDITOR READY ---')

  if (emailEditor.value?.editor) {
    // Bắt sự kiện bấm Preview của Unlayer
    emailEditor.value.editor.registerCallback('preview', (data, done) => {
      console.log('====================================')
      console.log('🚀 [1] Dữ liệu từ tham số (data):', data)
      console.log('🚀 [2] Kiểu dữ liệu của data:', typeof data)

      // Export trực tiếp để xem HTML và Design JSON chuẩn nhất
      emailEditor.value.editor.exportHtml((exportData) => {
        console.log('📄 [3] HTML Email trả ra:', exportData.html)
        console.log('📐 [4] Design JSON trả ra:', exportData.design)
        console.log('====================================')

        // Gán dữ liệu HTML để hiển thị lên Modal của bạn
        previewHtml.value = exportData.html
        showPreviewModal.value = true
      })

      // Hoàn tất callback
      if (typeof done === 'function') done()
    })
  }
}
// Đăng ký component CKEditor (Nếu xài script setup)
const editor = ClassicEditor
const editorConfig = ref({
  licenseKey: 'GPL',
  placeholder: 'Nhập nội dung thư ngỏ / văn bản dạng chữ...',
  toolbar: {
    items: [
      'heading',
      '|',
      'fontFamily', 'fontSize', 'fontColor', 'fontBackgroundColor', // 🟢 Màu chữ & Cỡ chữ
      '|',
      'bold', 'italic', 'underline', 'strikethrough',
      '|',
      'alignment', // 🟢 Căn lề (Trái, Phải, Giữa, Jusstify)
      '|',
      'bulletedList', 'numberedList', 'outdent', 'indent',
      '|',
      'link', 'insertTable', 'blockQuote', 'horizontalLine', // 🟢 Chèn bảng, đường kẻ ngang
      '|',
      'undo', 'redo'
    ],
    shouldNotGroupWhenFull: true // Tự động xuống dòng toolbar nếu màn hình nhỏ, không bị ẩn
  }
})
// ─── Content Mode State: 'builder' | 'html' | 'text' ─────────
const contentType = ref('builder') // Mặc định dùng trình kéo thả

const htmlCode = ref('')      // Chứa code HTML chỉnh sửa tay
const plainText = ref('')     // Chứa văn bản thuần
const richTextContent = ref('')

// Cấu hình options cho Monaco Editor
const monacoOptions = {
  theme: 'vs-dark',          // Giao diện tối như VS Code
  fontSize: 13,
  minimap: { enabled: false },// Tắt bản đồ mini cho gọn
  automaticLayout: true,     // Tự động co giãn theo khung
  scrollBeyondLastLine: false,
  tabSize: 2,
  wordWrap: 'on'             // Tự động xuống dòng khi code quá dài
}

function selectContentType(mode) {
  if (contentType.value === mode) return
  contentType.value = mode
}



// ─── 3. HÀM FORMAT CODE HTML ─────────────────────────────────
function handleFormatHtml() {
  if (!htmlCode.value) return
  htmlCode.value = beautify.html(htmlCode.value, {
    indent_size: 2,
    space_in_empty_paren: true,
    html: { end_with_newline: true }
  })
}


// ─── 4. HÀM LẤY NỘI DUNG CUỐI CÙNG ĐỂ LƯU / GỬI EMAIL ──────────
function getFinalEmailContent() {
  return new Promise((resolve) => {
    // CHẾ ĐỘ 1: Kéo thả (Visual Builder)
    if (contentType.value === 'builder') {
      if (!emailEditor.value?.editor) {
        resolve('')
        return
      }
      emailEditor.value.editor.exportHtml((data) => {
        resolve(data.html)
      })
    } 
    // CHẾ ĐỘ 2: Code HTML tùy biến (Monaco Editor)
    else if (contentType.value === 'html') {
      resolve(htmlCode.value)
    } 
    // CHẾ ĐỘ 3: Văn bản thuần (Plain Text Editor)
    else if (contentType.value === 'text') {
      // Đóng gói văn bản thuần kèm xuống dòng thành HTML chuẩn để gửi email
      const formattedText = `<div style="font-family: Arial, sans-serif; font-size: 14px; line-height: 1.6; color: #333333; white-space: pre-wrap;">${plainText.value}</div>`
      resolve(formattedText)
    }
  })
}
// ─── 5. HÀM MỞ PREVIEW MODAL (Cập nhật lấy đúng dữ liệu Mode đang chọn) ───
async function openPreviewModal() {
  const content = await getFinalEmailContent()
  previewHtml.value = content
  showPreviewModal.value = true
}

// Cập nhật lại hàm exportEmailHtml() để lấy nội dung đúng theo Tab đang chọn
function exportEmailHtml() {
  return new Promise((resolve) => {
    // 1. Nếu đang ở tab Trình kéo thả
    if (contentType.value === 'builder') {
      if (!emailEditor.value?.editor) {
        resolve('')
        return
      }
      emailEditor.value.editor.exportHtml((data) => {
        form.content = data.html
        resolve(data.html)
      })
    } 
    // 2. Nếu đang ở tab Mã HTML
    else if (contentType.value === 'html') {
      form.content = htmlCode.value
      resolve(htmlCode.value)
    } 
    // 3. Nếu đang ở tab Văn bản thuần
    else if (contentType.value === 'text') {
      const formattedTextHtml = `<div style="font-family: sans-serif; white-space: pre-wrap;">${plainText.value}</div>`
      form.content = formattedTextHtml
      resolve(formattedTextHtml)
    }
  })
}

// ─── Validation ───────────────────────────────────────────────
function validate() {
  Object.keys(errors).forEach(k => delete errors[k])
  if (!form.name.trim())    errors.name    = 'Vui lòng nhập tên chiến dịch'
  if (!form.subject.trim()) errors.subject = 'Vui lòng nhập chủ đề email'
  if (!emailEditor.value?.editor) errors.content = 'Vui lòng nhập nội dung email'
  if (!form.maxRetries || form.maxRetries < 1) errors.maxRetries = 'Số lần thử lại phải ≥ 1'
  if (form.targetType === 'selected' && form.selectedIds.length === 0)
    errors.customers = 'Vui lòng chọn ít nhất 1 khách hàng'
  return Object.keys(errors).length === 0
}

// ─── Confirm modal ───────────────────────────────────────────
const showConfirm = ref(false)
const submitting  = ref(false)
const submitError = ref(null)

async function openConfirm() {
  await exportEmailHtml()

  if (!form.content.trim()) {
    errors.content = 'Vui lòng nhập nội dung email'
    return
  }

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

    const createRes = await campaignApi.create(payload)
    const campaignId = createRes.data?.data?.id

    if (!campaignId) throw new Error('Không lấy được ID chiến dịch vừa tạo.')

    await campaignApi.send(campaignId)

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
  <!-- HEADER & BỘ NÚT CHỌN LOẠI LOẠI SOẠN THẢO -->
  <div class="editor-header-bar">
    <div class="mode-selector-label">
      <label class="form-label mb-0">Nội dung email <span class="required">*</span></label>
      <span class="mode-hint">(Chọn hình thức soạn thảo phù hợp)</span>
    </div>

    <!-- 🌟 BỘ NÚT CHỌN CHẾ ĐỘ THIẾT KẾ 🌟 -->
    <div class="content-type-switchers">
      <button 
        type="button" 
        class="btn-switch" 
        :class="{ active: contentType === 'builder' }"
        @click="selectContentType('builder')"
      >
        🎨 Trình kéo thả
      </button>
      <button 
        type="button" 
        class="btn-switch" 
        :class="{ active: contentType === 'html' }"
        @click="selectContentType('html')"
      >
        💻 Mã HTML Tùy biến
      </button>
      <button 
        type="button" 
        class="btn-switch" 
        :class="{ active: contentType === 'text' }"
        @click="selectContentType('text')"
      >
        📝 Văn bản thuần
      </button>
    </div>

    <!-- NÚT XEM TRƯỚC -->
    <div class="editor-actions">
      <button type="button" class="btn-editor-action primary" @click="openPreviewModal">
        👁️ Xem trước
      </button>
    </div>
  </div>

  <!-- ══════════════════════════════════════════════════════════ -->
  <!-- CHẾ ĐỘ 1: UNLAYER BUILDER (KÉO THẢ)                       -->
  <!-- ══════════════════════════════════════════════════════════ -->
  <div v-show="contentType === 'builder'" class="editor-wrapper">
    <EmailEditor
      ref="emailEditor"
      :appearance="appearance"
      :min-height="minHeight"
      :project-id="projectId"
      :locale="locale"
      :tools="tools"
      :options="options"
      @load="editorLoaded"
      @ready="editorReady"
    />
  </div>

  <!-- ══════════════════════════════════════════════════════════ -->
  <!-- CHẾ ĐỘ 2: MONACO CODE EDITOR (HTML)                        -->
  <!-- ══════════════════════════════════════════════════════════ -->
  <div v-show="contentType === 'html'" class="html-editor-wrapper">
    <div class="code-toolbar">
      <div class="code-lang-tag">
        <span class="dot-icon"></span> Monaco HTML Editor
      </div>
      <button type="button" class="btn-format-code" @click="handleFormatHtml">
        🪄 Format Code
      </button>
    </div>

    <VueMonacoEditor
      v-model:value="htmlCode"
      language="html"
      theme="vs-dark"
      height="650px"
      :options="monacoOptions"
    />
  </div>

  <!-- ══════════════════════════════════════════════════════════ -->
  <!-- CHẾ ĐỘ 3: VĂN BẢN THUẦN (TEXT EDITOR)                     -->
  <!-- ══════════════════════════════════════════════════════════ -->
  <div v-show="contentType === 'text'" class="text-editor-wrapper">
    <div class="text-toolbar">
      <span>Soạn thảo thư ngỏ / văn bản thuần dạng chữ</span>
    </div>
    <QuillEditor 
    v-model:content="richTextContent" 
    contentType="html"
    theme="snow"
    toolbar="full" 
    style="height: 500px;"
  />
  </div>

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

    <!-- ══════════════ FULLSCREEN PREVIEW MODAL ══════════════ -->
    <Teleport to="body">
  <Transition name="fade">
    <div v-if="showPreviewModal" class="preview-modal-overlay" @click.self="showPreviewModal = false">
      <div class="preview-modal-container">
        
        <!-- Header công cụ xem trước -->
        <div class="preview-toolbar">
          <div class="device-controls">
            <!-- Quick buttons: Desktop / Tablet / Mobile -->
            <button 
              type="button" 
              class="btn-device-icon" 
              :class="{ active: previewWidth >= 1152 }"
              @click="previewWidth = 1280"
            >
              💻
            </button>
            <button 
              type="button" 
              class="btn-device-icon" 
              :class="{ active: previewWidth >= 768 && previewWidth < 1152 }"
              @click="previewWidth = 768"
            >
              📱
            </button>
            <button 
              type="button" 
              class="btn-device-icon" 
              :class="{ active: previewWidth < 768 }"
              @click="previewWidth = 393"
            >
              📲
            </button>

            <!-- Dropdown Select Thiết bị -->
            <div class="device-select-wrap">
              <select 
                class="device-select" 
                :value="previewWidth" 
                @change="selectDevice($event.target.value)"
              >
                <optgroup label="💻 Desktop">
                  <option v-for="d in devicesList.filter(x => x.group === 'Desktop')" :key="d.name" :value="d.width">
                    {{ d.name }} ({{ d.width }}px)
                  </option>
                </optgroup>
                <optgroup label="📱 Tablet">
                  <option v-for="d in devicesList.filter(x => x.group === 'Tablet')" :key="d.name" :value="d.width">
                    {{ d.name }} ({{ d.width }}px)
                  </option>
                </optgroup>
                <optgroup label="📲 Mobile">
                  <option v-for="d in devicesList.filter(x => x.group === 'Mobile')" :key="d.name" :value="d.width">
                    {{ d.name }} ({{ d.width }}px)
                  </option>
                </optgroup>
              </select>
            </div>

            <!-- Ô nhập Width tùy chỉnh -->
            <div class="custom-width-input">
              <span class="width-label">Width</span>
              <input 
                type="number" 
                v-model.number="previewWidth" 
                min="320" 
                max="1920" 
                class="input-width" 
              />
              <span class="unit">px</span>
            </div>
          </div>

          <button type="button" class="btn-close-modal" @click="showPreviewModal = false">
            ✕ Đóng xem trước
          </button>
        </div>

        <!-- Khung chứa HTML Email Preview -->
        <div class="preview-viewport-bg">
          <div 
            class="preview-window" 
            :style="{ width: previewWidth + 'px', maxWidth: '100%' }"
          >
            <div class="browser-dots">
              <span class="dot red"></span>
              <span class="dot yellow"></span>
              <span class="dot green"></span>
              <span class="current-width-badge">{{ previewWidth }}px</span>
            </div>
            <iframe 
              :srcdoc="previewHtml" 
              frameborder="0" 
              class="email-render-iframe"
            ></iframe>
          </div>
        </div>

      </div>
    </div>
  </Transition>
</Teleport>
  </div>
</template>

<style scoped>
/* Layout */
.create-layout {
  display: grid;
  grid-template-columns: 1fr;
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
.mb-0 { margin-bottom: 0 !important; }

/* Editor Wrapper & Action Bar */
.editor-header-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 8px;
}

.editor-actions {
  display: flex;
  gap: 6px;
}

.btn-editor-action {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 4px 10px;
  font-size: 12px;
  background: var(--clr-surface-2, #1f2937);
  border: 1px solid var(--clr-border, #374151);
  border-radius: 4px;
  color: var(--clr-text, #e5e7eb);
  cursor: pointer;
  transition: all 0.2s;
}

.btn-editor-action:hover {
  background: var(--clr-surface-3, #374151);
  color: #fff;
}

.btn-editor-action.primary {
  background: rgba(99, 102, 241, 0.2);
  color: #818cf8;
  border-color: rgba(99, 102, 241, 0.4);
}

.btn-editor-action.primary:hover {
  background: rgba(99, 102, 241, 0.35);
  color: #fff;
}

.editor-wrapper {
  border: 1px solid var(--clr-border);
  border-radius: var(--radius-md);
  overflow: hidden;
  background: var(--clr-surface);
}

:deep(.unlayer-editor) {
  height: 650px !important;
}

:deep(.unlayer-editor iframe) {
  height: 650px !important;
  border: none;
}

/* ══════════════ PREVIEW MODAL STYLES ══════════════ */
.preview-modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100vw;
  height: 100vh;
  background: rgba(0, 0, 0, 0.85);
  backdrop-filter: blur(4px);
  z-index: 999999;
  display: flex;
  align-items: center;
  justify-content: center;
}

.preview-modal-container {
  width: 95vw;
  height: 92vh;
  background: #111827;
  border-radius: 12px;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
  border: 1px solid #374151;
}

.preview-toolbar {
  height: 52px;
  background: #1f2937;
  border-bottom: 1px solid #374151;
  padding: 0 20px;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.device-buttons {
  display: flex;
  gap: 8px;
}

.btn-device-icon {
  padding: 6px 16px;
  border-radius: 6px;
  border: 1px solid #374151;
  background: transparent;
  color: #9ca3af;
  font-size: 13px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-device-icon:hover {
  background: #374151;
  color: #fff;
}

.btn-device-icon.active {
  background: #6366f1;
  color: #ffffff;
  border-color: #6366f1;
}

.btn-close-modal {
  background: transparent;
  border: none;
  color: #ef4444;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  padding: 6px 12px;
  border-radius: 6px;
}

.btn-close-modal:hover {
  background: rgba(239, 68, 68, 0.1);
}

.preview-viewport-bg {
  flex: 1;
  background: #000000;
  display: flex;
  justify-content: center;
  align-items: flex-start;
  padding: 30px 20px;
  overflow-y: auto;
}

.preview-window {
  background: #ffffff;
  border-radius: 8px;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.5);
  display: flex;
  flex-direction: column;
  transition: width 0.3s ease;
  height: 100%;
  max-height: 800px;
  overflow: hidden;
}

.preview-window.desktop { width: 100%; max-width: 1000px; }
.preview-window.tablet  { width: 768px; }
.preview-window.mobile  { width: 375px; height: 667px; border-radius: 20px; border: 4px solid #374151; }

.browser-dots {
  height: 30px;
  background: #f3f4f6;
  border-bottom: 1px solid #e5e7eb;
  display: flex;
  align-items: center;
  padding: 0 12px;
  gap: 6px;
}

.dot { width: 10px; height: 10px; border-radius: 50%; }
.dot.red { background: #ef4444; }
.dot.yellow { background: #f59e0b; }
.dot.green { background: #10b981; }

.email-render-iframe {
  width: 100%;
  height: 100%;
  flex: 1;
}
.device-controls {
  display: flex;
  align-items: center;
  gap: 12px;
}

/* Select Dropdown */
.device-select-wrap {
  position: relative;
}

.device-select {
  background: #111827;
  color: #e5e7eb;
  border: 1px solid #374151;
  border-radius: 6px;
  padding: 6px 12px;
  font-size: 13px;
  outline: none;
  cursor: pointer;
}

.device-select:hover {
  border-color: #6366f1;
}

/* Ô nhập custom width */
.custom-width-input {
  display: flex;
  align-items: center;
  background: #111827;
  border: 1px solid #374151;
  border-radius: 6px;
  padding: 2px 8px;
  font-size: 12px;
  color: #9ca3af;
}

.width-label {
  margin-right: 6px;
  font-weight: 500;
}

.input-width {
  width: 55px;
  background: transparent;
  border: none;
  color: #fff;
  font-size: 13px;
  font-weight: 600;
  text-align: center;
  outline: none;
}

/* Bỏ mũi tên tăng giảm mặc định của input number */
.input-width::-webkit-inner-spin-button,
.input-width::-webkit-outer-spin-button {
  -webkit-appearance: none;
  margin: 0;
}

.current-width-badge {
  margin-left: auto;
  font-size: 11px;
  color: #6b7280;
  font-weight: 600;
}

/* Animation co giãn mượt mà khi đổi thiết bị */
.preview-window {
  transition: width 0.25s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Chuyển đổi loại nội dung */
.content-type-switchers {
  display: flex;
  background: var(--clr-surface-2, #1f2937);
  padding: 3px;
  border-radius: 6px;
  border: 1px solid var(--clr-border, #374151);
  gap: 2px;
}

.btn-switch {
  padding: 4px 12px;
  font-size: 12px;
  background: transparent;
  border: none;
  color: #9ca3af;
  border-radius: 4px;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-switch:hover {
  color: #fff;
}

.btn-switch.active {
  background: var(--clr-primary, #6366f1);
  color: #fff;
  font-weight: 600;
}

/* Textarea Code HTML */
.html-editor-wrapper, .text-editor-wrapper {
  border: 1px solid var(--clr-border, #374151);
  border-radius: var(--radius-md, 8px);
  overflow: hidden;
  background: #1e1e1e; /* Theme tối chuẩn viết Code */
}

.code-textarea {
  width: 100%;
  height: 650px;
  padding: 16px;
  background: #1e1e1e;
  color: #9cdcfe; /* Màu chữ code */
  font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
  font-size: 13px;
  line-height: 1.6;
  border: none;
  outline: none;
  resize: vertical;
}

.plain-textarea {
  width: 100%;
  height: 650px;
  padding: 16px;
  background: var(--clr-surface, #111827);
  color: #e5e7eb;
  font-family: inherit;
  font-size: 14px;
  line-height: 1.6;
  border: none;
  outline: none;
  resize: vertical;
}


/* 2. Thanh Công Cụ (Toolbar) phía trên - Nền xám nhạt/trắng */
:deep(.ql-toolbar.ql-snow) {
  background-color: #f8fafc !important;
  border: none !important;
  border-bottom: 1px solid #e2e8f0 !important;
}

/* Biểu tượng nút bấm (Icon) trên Toolbar màu tối để nhìn rõ trên nền sáng */
:deep(.ql-snow .ql-stroke) {
  stroke: #334155 !important;
}

:deep(.ql-snow .ql-fill) {
  fill: #334155 !important;
}

:deep(.ql-snow .ql-picker) {
  color: #334155 !important;
}

/* Hiệu ứng di chuột (Hover) nút bấm trên Toolbar */
:deep(.ql-snow .ql-picker-options) {
  background-color: #ffffff !important;
  border-color: #e2e8f0 !important;
}

:deep(.ql-toolbar button:hover .ql-stroke),
:deep(.ql-toolbar button.ql-active .ql-stroke) {
  stroke: #2563eb !important; /* Màu xanh nổi bật khi active */
}

:deep(.ql-toolbar button:hover .ql-fill),
:deep(.ql-toolbar button.ql-active .ql-fill) {
  fill: #2563eb !important;
}

/* 3. Khung Soạn Thảo Văn Bản (Editor Body) - Nền trắng tinh, Chữ đen */
:deep(.ql-container.ql-snow) {
  border: none !important;
  background-color: #ffffff !important;
  font-family: Arial, sans-serif;
  font-size: 15px;
}

:deep(.ql-editor) {
  background-color: #ffffff !important;
  color: #0f172a !important; /* Màu chữ đen xám sắc nét */
  min-height: 420px;
  padding: 20px !important;
}

/* Placeholder (Chữ gợi ý khi chưa nhập gì) */
:deep(.ql-editor.ql-blank::before) {
  color: #94a3b8 !important;
  font-style: normal;
}

</style>