<template>
  <div class="modal-overlay" @click.self="$emit('close')">
    <div class="modal-box">
      <header class="modal-header">
        <span>创建群聊</span>
        <button class="close-btn" @click="$emit('close')">×</button>
      </header>
      <div class="modal-body">
        <div class="form-item">
          <label>群名称</label>
          <input v-model="groupName" placeholder="请输入群名称" maxlength="50" />
        </div>
        <div class="form-item">
          <label>选择成员 ({{ selectedIds.length }})</label>
          <div class="member-list">
            <div
              v-for="c in contacts"
              :key="c.id"
              :class="['member-item', { selected: selectedIds.includes(c.id) }]"
              @click="toggleMember(c.id)"
            >
              <div class="checkbox">
                <svg v-if="selectedIds.includes(c.id)" viewBox="0 0 24 24"><path fill="currentColor" d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
              </div>
              <div :class="['member-avatar', getAvatarColor(c.id)]">{{ c.username?.charAt(0)?.toUpperCase() }}</div>
              <span class="member-name">{{ c.username }}</span>
            </div>
            <div v-if="!contacts.length" class="empty">暂无好友可选</div>
          </div>
        </div>
      </div>
      <footer class="modal-footer">
        <button class="btn-cancel" @click="$emit('close')">取消</button>
        <button class="btn-confirm" :disabled="!canCreate || loading" @click="handleCreate">
          {{ loading ? '创建中...' : '创建群聊' }}
        </button>
      </footer>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'

const props = defineProps({
  contacts: { type: Array, default: () => [] },
  loading: Boolean
})
const emit = defineEmits(['close', 'create'])

const groupName = ref('')
const selectedIds = ref([])

const canCreate = computed(() => groupName.value.trim().length >= 2 && selectedIds.value.length >= 1)
const getAvatarColor = (id) => `c${(id || 0) % 8}`

const toggleMember = (id) => {
  const idx = selectedIds.value.indexOf(id)
  if (idx > -1) {
    selectedIds.value.splice(idx, 1)
  } else {
    selectedIds.value.push(id)
  }
}

const handleCreate = () => {
  if (!canCreate.value || props.loading) return
  emit('create', { name: groupName.value.trim(), memberIds: selectedIds.value })
}

defineExpose({
  reset: () => {
    groupName.value = ''
    selectedIds.value = []
  }
})
</script>

<style scoped>
.modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 1000; }
.modal-box { width: 400px; max-height: 500px; background: #fff; border-radius: 8px; display: flex; flex-direction: column; overflow: hidden; }
.modal-header { height: 48px; padding: 0 16px; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #eee; }
.modal-header span { font-size: 15px; font-weight: 500; color: #333; }
.close-btn { width: 28px; height: 28px; border: none; background: transparent; font-size: 20px; color: #999; cursor: pointer; display: flex; align-items: center; justify-content: center; border-radius: 4px; }
.close-btn:hover { background: #f5f5f5; color: #666; }
.modal-body { flex: 1; padding: 16px; overflow-y: auto; }
.form-item { margin-bottom: 16px; }
.form-item label { display: block; font-size: 13px; color: #666; margin-bottom: 8px; }
.form-item input { width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 13px; outline: none; }
.form-item input:focus { border-color: #12b7f5; }
.member-list { max-height: 240px; overflow-y: auto; border: 1px solid #eee; border-radius: 4px; }
.member-item { display: flex; align-items: center; gap: 10px; padding: 10px 12px; cursor: pointer; transition: background 0.2s; }
.member-item:hover { background: #f9f9f9; }
.member-item.selected { background: #e8f7ff; }
.checkbox { width: 18px; height: 18px; border: 1.5px solid #ddd; border-radius: 3px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.member-item.selected .checkbox { background: #12b7f5; border-color: #12b7f5; }
.checkbox svg { width: 14px; height: 14px; color: #fff; }
.member-avatar { width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 12px; flex-shrink: 0; }
.member-name { font-size: 13px; color: #333; }
.empty { padding: 30px; text-align: center; color: #ccc; font-size: 12px; }
.modal-footer { padding: 12px 16px; border-top: 1px solid #eee; display: flex; justify-content: flex-end; gap: 10px; }
.btn-cancel { padding: 8px 20px; border: 1px solid #ddd; background: #fff; border-radius: 4px; font-size: 13px; color: #666; cursor: pointer; }
.btn-cancel:hover { background: #f5f5f5; }
.btn-confirm { padding: 8px 20px; border: none; background: #12b7f5; border-radius: 4px; font-size: 13px; color: #fff; cursor: pointer; }
.btn-confirm:hover:not(:disabled) { background: #0095d9; }
.btn-confirm:disabled { opacity: 0.5; cursor: not-allowed; }
.c0 { background: linear-gradient(135deg, #12b7f5, #0095d9); }
.c1 { background: linear-gradient(135deg, #fa9d3b, #e88a2a); }
.c2 { background: linear-gradient(135deg, #07c160, #06a94f); }
.c3 { background: linear-gradient(135deg, #fa5151, #e04040); }
.c4 { background: linear-gradient(135deg, #6467ef, #5254d8); }
.c5 { background: linear-gradient(135deg, #00b8a9, #009e92); }
.c6 { background: linear-gradient(135deg, #f093fb, #d87ae8); }
.c7 { background: linear-gradient(135deg, #4facfe, #3d9ae8); }
</style>
