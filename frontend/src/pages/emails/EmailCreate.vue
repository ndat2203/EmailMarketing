<template>
  <div class="email-create-container">
    <div class="editor-header">
      <div class="header-left">
        <h2>Thiết kế Email</h2>
        <p class="text-muted">Kéo thả các khối để tạo mẫu email của bạn</p>
      </div>
      <div class="header-actions">
        <button @click="saveDesign" class="btn btn-primary">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
          Lưu thiết kế
        </button>
        <button @click="exportHtml" class="btn btn-secondary">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 16 12 12 8 16"></polyline><line x1="12" y1="12" x2="12" y2="21"></line><path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"></path><polyline points="16 16 12 12 8 16"></polyline></svg>
          Xuất HTML
        </button>
      </div>
    </div>

    <div class="editor-wrapper">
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

    <!-- Toast notification feedback -->
    <Transition name="fade">
      <div v-if="toast.show" class="toast-container">
        <div class="toast" :class="toast.type === 'error' ? 'toast-error' : 'toast-success'">
          <span class="badge-dot" :style="{ backgroundColor: toast.type === 'error' ? 'var(--clr-danger)' : 'var(--clr-success)' }"></span>
          <span>{{ toast.message }}</span>
        </div>
      </div>
    </Transition>
  </div>
</template>


<script setup>
import { ref } from 'vue'
import { EmailEditor } from 'vue-email-editor'

const emailEditor = ref(null)

const minHeight = '100%'
const locale = 'en'
const projectId = 0 // replace with your project id

const tools = {
  // disable image tool
  image: {
    enabled: true,
  }
}

const options = {}

const appearance = {
  theme: 'dark',
  panels: {
    tools: {
      dock: 'right',
    },
  },
}

// Toast state
const toast = ref({ show: false, message: '', type: 'success' })
const showToast = (message, type = 'success') => {
  toast.value.message = message
  toast.value.type = type
  toast.value.show = true
  setTimeout(() => {
    toast.value.show = false
  }, 4000)
}

// called when the editor is created
const editorLoaded = () => {
  console.log('editorLoaded')

  // Pass your template JSON here
  // emailEditor.value.editor.loadDesign({})
}

// called when the editor has finished loading
const editorReady = () => {
  console.log('editorReady')
}

const saveDesign = () => {
  if (!emailEditor.value || !emailEditor.value.editor) return
  emailEditor.value.editor.saveDesign((design) => {
    console.group('%c💾 BẢN THIẾT KẾ EMAIL (DESIGN JSON)', 'color: #818cf8; font-size: 14px; font-weight: bold; padding: 4px;')
    console.log('%cKiểu dữ liệu:%c Object (JSON Template)', 'color: #94a3b8;', 'color: #a78bfa; font-weight: bold;')
    console.log('%cMục đích:%c Dùng để lưu vào database (SQL/NoSQL). Khi chỉnh sửa lại email này, hãy truyền JSON này vào `loadDesign(designJSON)` để hiển thị lại thiết kế.', 'color: #94a3b8;', 'color: #e2e8f0;')
    console.log('%cDữ liệu JSON chi tiết:', 'color: #94a3b8;')
    console.log(design)
    console.groupEnd()
    
    showToast('Lưu thiết kế JSON thành công! Hãy F12 để kiểm tra Console.')
  })
}

const exportHtml = () => {
  if (!emailEditor.value || !emailEditor.value.editor) return
  emailEditor.value.editor.exportHtml((data) => {
    const { design, html } = data
    
    console.group('%c🌐 XUẤT BẢN THIẾT KẾ EMAIL (EXPORT HTML)', 'color: #10b981; font-size: 14px; font-weight: bold; padding: 4px;')
    
    console.group('%c1. Dữ liệu HTML (đã được tối ưu cho Email Clients)', 'color: #a78bfa; font-weight: bold;')
    console.log('%cKiểu dữ liệu:%c String (HTML Source Code)', 'color: #94a3b8;', 'color: #f472b6; font-weight: bold;')
    console.log('%cMục đích:%c Dùng làm nội dung email để gửi đi thông qua Mailer (SMTP, Amazon SES, SendGrid,...)', 'color: #94a3b8;', 'color: #e2e8f0;')
    console.log('%cXem mã nguồn HTML:', 'color: #94a3b8;')
    console.log(html)
    console.groupEnd()

    console.group('%c2. Dữ liệu cấu trúc thiết kế (Design JSON)', 'color: #a78bfa; font-weight: bold;')
    console.log(design)
    console.groupEnd()

    console.groupEnd()

    showToast('Xuất bản HTML thành công! Hãy F12 để kiểm tra Console.')
  })
}
</script>

<style scoped>
.email-create-container {
  display: flex;
  flex-direction: column;
  height: calc(100vh - 64px - 48px); /* 100vh - AppHeader (64px) - page-content padding (48px) */
  gap: 16px;
  overflow: hidden;
}

.editor-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-shrink: 0;
}

.editor-header h2 {
  font-size: 1.25rem;
  font-weight: 600;
  margin: 0;
  color: var(--clr-text);
}

.editor-header p {
  font-size: 0.875rem;
  margin: 4px 0 0 0;
}

.header-actions {
  display: flex;
  gap: 10px;
}

.editor-wrapper {
  flex: 1;
  min-height: 0;
  border-radius: var(--radius-lg);
  overflow: hidden;
  border: 1px solid var(--clr-border);
  background-color: var(--clr-surface);
}

/* Ensure the editor internal container stretches to 100% height */
:deep(.unlayer-editor) {
  height: 100% !important;
  min-height: 100% !important;
}

/* Also target the iframe created by Unlayer inside .unlayer-editor */
:deep(.unlayer-editor iframe) {
  height: 100% !important;
  min-height: 100% !important;
  border: none;
}

/* Toast override for local feedback */
.toast-success {
  border-color: var(--clr-success);
}
.toast-error {
  border-color: var(--clr-danger);
}
</style>