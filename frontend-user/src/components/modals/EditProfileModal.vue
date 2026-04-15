<template>
  <div class="modal-overlay" @click.self="$emit('close')">
    <div class="modal-box">
      <header class="modal-header">
        <span>编辑资料</span>
        <button class="close-btn" @click="$emit('close')">×</button>
      </header>
      <div class="modal-body">
        <div class="avatar-section">
          <div class="avatar-wrapper" @click="triggerUpload">
            <img v-if="avatarPreview" :src="avatarPreview" class="avatar-img" />
            <div v-else :class="['avatar-placeholder', getAvatarColor(user?.id)]">
              {{ user?.username?.charAt(0)?.toUpperCase() }}
            </div>
            <div class="avatar-overlay">
              <svg viewBox="0 0 24 24"><path fill="currentColor" d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
            </div>
          </div>
          <input ref="fileInput" type="file" accept="image/*" style="display:none" @change="handleFileChange" />
        </div>

        <div class="form-item">
          <label>昵称</label>
          <div class="input-wrap">
            <input v-model="form.username" type="text" maxlength="36" placeholder="请输入昵称" />
            <span class="char-count">{{ form.username.length }}/36</span>
          </div>
        </div>

        <div class="form-item">
          <label>个签</label>
          <div class="input-wrap">
            <input v-model="form.signature" type="text" maxlength="80" placeholder="请输入个性签名" />
            <span class="char-count">{{ form.signature.length }}/80</span>
          </div>
        </div>

        <div class="form-item">
          <label>性别</label>
          <div class="custom-select" @click="showGenderDropdown = !showGenderDropdown" v-click-outside="() => showGenderDropdown = false">
            <span :class="['select-value', { placeholder: !form.gender }]">{{ genderLabel }}</span>
            <svg class="arrow" viewBox="0 0 24 24"><path fill="currentColor" d="M7 10l5 5 5-5z"/></svg>
            <div v-if="showGenderDropdown" class="dropdown-list">
              <div v-for="opt in genderOptions" :key="opt.value" :class="['dropdown-item', { active: form.gender === opt.value }]" @click.stop="selectGender(opt.value)">
                {{ opt.label }}
              </div>
            </div>
          </div>
        </div>

        <div class="form-item">
          <label>生日</label>
          <div class="date-select-group">
            <div class="custom-select date-select" @click.stop="showYearDropdown = !showYearDropdown; showMonthDropdown = false; showDayDropdown = false" v-click-outside="() => showYearDropdown = false">
              <span :class="['select-value', { placeholder: !dateForm.year }]">{{ dateForm.year || '年' }}</span>
              <svg class="arrow" viewBox="0 0 24 24"><path fill="currentColor" d="M7 10l5 5 5-5z"/></svg>
              <div v-if="showYearDropdown" class="dropdown-list date-dropdown">
                <div v-for="y in yearOptions" :key="y" :class="['dropdown-item', { active: dateForm.year === y }]" @click.stop="selectYear(y)">{{ y }}</div>
              </div>
            </div>
            <div class="custom-select date-select" @click.stop="showMonthDropdown = !showMonthDropdown; showYearDropdown = false; showDayDropdown = false" v-click-outside="() => showMonthDropdown = false">
              <span :class="['select-value', { placeholder: !dateForm.month }]">{{ dateForm.month ? dateForm.month + '月' : '月' }}</span>
              <svg class="arrow" viewBox="0 0 24 24"><path fill="currentColor" d="M7 10l5 5 5-5z"/></svg>
              <div v-if="showMonthDropdown" class="dropdown-list date-dropdown">
                <div v-for="m in 12" :key="m" :class="['dropdown-item', { active: dateForm.month === m }]" @click.stop="selectMonth(m)">{{ m }}月</div>
              </div>
            </div>
            <div class="custom-select date-select" @click.stop="showDayDropdown = !showDayDropdown; showYearDropdown = false; showMonthDropdown = false" v-click-outside="() => showDayDropdown = false">
              <span :class="['select-value', { placeholder: !dateForm.day }]">{{ dateForm.day ? dateForm.day + '日' : '日' }}</span>
              <svg class="arrow" viewBox="0 0 24 24"><path fill="currentColor" d="M7 10l5 5 5-5z"/></svg>
              <div v-if="showDayDropdown" class="dropdown-list date-dropdown">
                <div v-for="d in daysInMonth" :key="d" :class="['dropdown-item', { active: dateForm.day === d }]" @click.stop="selectDay(d)">{{ d }}日</div>
              </div>
            </div>
          </div>
        </div>

        <div class="form-item">
          <label>邮箱</label>
          <div class="input-wrap">
            <input v-model="form.email" type="email" placeholder="请输入邮箱" />
          </div>
        </div>
      </div>
      <footer class="modal-footer">
        <button class="btn primary" :disabled="loading" @click="handleSave">
          {{ loading ? '保存中...' : '保存' }}
        </button>
        <button class="btn cancel" @click="$emit('close')">取消</button>
      </footer>
    </div>
  </div>
</template>

<script setup>
import { ref, watch, computed } from 'vue'

const props = defineProps({
  user: { type: Object, default: null },
  loading: { type: Boolean, default: false }
})
const emit = defineEmits(['close', 'save'])

const fileInput = ref(null)
const avatarPreview = ref(null)
const avatarFile = ref(null)
const showGenderDropdown = ref(false)
const showYearDropdown = ref(false)
const showMonthDropdown = ref(false)
const showDayDropdown = ref(false)

const genderOptions = [
  { value: '', label: '请选择' },
  { value: 'male', label: '男' },
  { value: 'female', label: '女' },
  { value: 'other', label: '保密' }
]

const currentYear = new Date().getFullYear()
const yearOptions = Array.from({ length: 100 }, (_, i) => currentYear - i)

const dateForm = ref({ year: null, month: null, day: null })

const daysInMonth = computed(() => {
  if (!dateForm.value.year || !dateForm.value.month) return 31
  return new Date(dateForm.value.year, dateForm.value.month, 0).getDate()
})

const selectYear = (y) => {
  dateForm.value.year = y
  showYearDropdown.value = false
  if (dateForm.value.day > daysInMonth.value) dateForm.value.day = daysInMonth.value
}

const selectMonth = (m) => {
  dateForm.value.month = m
  showMonthDropdown.value = false
  if (dateForm.value.day > daysInMonth.value) dateForm.value.day = daysInMonth.value
}

const selectDay = (d) => {
  dateForm.value.day = d
  showDayDropdown.value = false
}

const form = ref({
  username: '',
  signature: '',
  gender: '',
  birthday: '',
  email: ''
})

const getAvatarColor = (id) => `c${(id || 0) % 8}`

const genderLabel = computed(() => {
  const opt = genderOptions.find(o => o.value === form.value.gender)
  return opt ? opt.label : '请选择'
})

const selectGender = (val) => {
  form.value.gender = val
  showGenderDropdown.value = false
}

watch(() => props.user, (u) => {
  if (u) {
    form.value = {
      username: u.username || '',
      signature: u.signature || '',
      gender: u.gender || '',
      birthday: u.birthday || '',
      email: u.email || ''
    }
    avatarPreview.value = u.avatar || null
    if (u.birthday) {
      const parts = u.birthday.split('-')
      dateForm.value = {
        year: parseInt(parts[0]) || null,
        month: parseInt(parts[1]) || null,
        day: parseInt(parts[2]) || null
      }
    } else {
      dateForm.value = { year: null, month: null, day: null }
    }
  }
}, { immediate: true })

const triggerUpload = () => {
  fileInput.value?.click()
}

const handleFileChange = (e) => {
  const file = e.target.files?.[0]
  if (file) {
    avatarFile.value = file
    const reader = new FileReader()
    reader.onload = (ev) => {
      avatarPreview.value = ev.target.result
    }
    reader.readAsDataURL(file)
  }
}

const handleSave = () => {
  let birthday = ''
  if (dateForm.value.year && dateForm.value.month && dateForm.value.day) {
    birthday = `${dateForm.value.year}-${String(dateForm.value.month).padStart(2, '0')}-${String(dateForm.value.day).padStart(2, '0')}`
  }
  emit('save', { ...form.value, birthday, avatarFile: avatarFile.value })
}

const vClickOutside = {
  mounted(el, binding) {
    el._clickOutside = (e) => {
      if (!el.contains(e.target)) binding.value()
    }
    document.addEventListener('click', el._clickOutside)
  },
  unmounted(el) {
    document.removeEventListener('click', el._clickOutside)
  }
}
</script>

<style scoped>
.modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 3000; }
.modal-box { width: 420px; background: #f5f5f5; border-radius: 8px; overflow: hidden; }
.modal-header { height: 48px; padding: 0 16px; display: flex; align-items: center; justify-content: center; position: relative; background: #f5f5f5; border-bottom: 1px solid #e5e5e5; }
.modal-header span { font-size: 15px; font-weight: 500; color: #333; }
.close-btn { position: absolute; right: 12px; width: 28px; height: 28px; border: none; background: transparent; font-size: 20px; color: #999; cursor: pointer; display: flex; align-items: center; justify-content: center; border-radius: 4px; }
.close-btn:hover { background: #eee; color: #666; }
.modal-body { padding: 20px 24px; max-height: 500px; overflow-y: auto; }
.avatar-section { display: flex; justify-content: center; margin-bottom: 24px; }
.avatar-wrapper { width: 100px; height: 100px; border-radius: 50%; position: relative; cursor: pointer; overflow: hidden; border: 3px solid #fff; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
.avatar-img { width: 100%; height: 100%; object-fit: cover; }
.avatar-placeholder { width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 36px; font-weight: 600; }
.avatar-overlay { position: absolute; inset: 0; background: rgba(0,0,0,0.4); display: flex; align-items: center; justify-content: center; opacity: 0; transition: opacity 0.2s; }
.avatar-wrapper:hover .avatar-overlay { opacity: 1; }
.avatar-overlay svg { width: 32px; height: 32px; color: #fff; }
.form-item { margin-bottom: 16px; background: #fff; border-radius: 6px; padding: 12px 16px; display: flex; align-items: center; }
.form-item label { width: 50px; font-size: 14px; color: #333; flex-shrink: 0; }
.input-wrap { flex: 1; display: flex; align-items: center; }
.input-wrap input { flex: 1; border: none; background: transparent; font-size: 14px; color: #333; outline: none; }
.input-wrap input::placeholder { color: #bbb; }
.char-count { font-size: 12px; color: #999; margin-left: 8px; }
.custom-select { flex: 1; position: relative; display: flex; align-items: center; cursor: pointer; user-select: none; }
.select-value { flex: 1; font-size: 14px; color: #333; }
.select-value.placeholder { color: #bbb; }
.custom-select .arrow { width: 18px; height: 18px; color: #999; flex-shrink: 0; }
.dropdown-list { position: absolute; top: calc(100% + 8px); left: -16px; right: -16px; background: #fff; border-radius: 6px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); z-index: 10; overflow: hidden; max-height: 200px; overflow-y: auto; }
.dropdown-item { padding: 10px 16px; font-size: 14px; color: #333; cursor: pointer; transition: background 0.15s; }
.dropdown-item:hover { background: #f5f5f5; }
.dropdown-item.active { color: #12b7f5; background: #e8f7ff; }
.date-select-group { flex: 1; display: flex; gap: 8px; }
.date-select { flex: 1; min-width: 0; background: #f5f5f5; border-radius: 4px; padding: 6px 8px; }
.date-select .select-value { font-size: 13px; }
.date-select .arrow { width: 14px; height: 14px; }
.date-dropdown { left: 0; right: 0; min-width: 80px; }
.modal-footer { display: flex; justify-content: center; gap: 16px; padding: 16px 24px; background: #f5f5f5; }
.btn { padding: 10px 32px; border-radius: 4px; font-size: 14px; cursor: pointer; transition: all 0.2s; }
.btn.primary { background: #12b7f5; color: #fff; border: none; }
.btn.primary:hover { background: #0095d9; }
.btn.primary:disabled { opacity: 0.6; cursor: not-allowed; }
.btn.cancel { background: #fff; color: #333; border: 1px solid #ddd; }
.btn.cancel:hover { border-color: #999; }
.c0 { background: linear-gradient(135deg, #12b7f5, #0095d9); }
.c1 { background: linear-gradient(135deg, #fa9d3b, #e88a2a); }
.c2 { background: linear-gradient(135deg, #07c160, #06a94f); }
.c3 { background: linear-gradient(135deg, #fa5151, #e04040); }
.c4 { background: linear-gradient(135deg, #6467ef, #5254d8); }
.c5 { background: linear-gradient(135deg, #00b8a9, #009e92); }
.c6 { background: linear-gradient(135deg, #f093fb, #d87ae8); }
.c7 { background: linear-gradient(135deg, #4facfe, #3d9ae8); }
</style>
