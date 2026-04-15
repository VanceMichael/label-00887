<template>
  <div class="modal" @click.self="$emit('close')">
    <div class="manager-modal">
      <div class="manager-header">
        <h3>好友管理器</h3>
        <div class="manager-search">
          <svg viewBox="0 0 24 24"><path fill="currentColor" d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
          <input v-model="searchText" placeholder="搜索" />
        </div>
        <div class="manager-win">
          <button class="win-btn close" @click="$emit('close')">×</button>
        </div>
      </div>
      <div class="manager-table">
        <div class="mt-head">
          <span class="mt-check">
            <label class="custom-check">
              <input type="checkbox" @change="toggleSelectAll" :checked="isAllSelected" />
              <span class="checkmark"></span>
            </label>
          </span>
          <span class="mt-name">昵称</span>
          <span class="mt-remark">备注</span>
          <span class="mt-group">分组</span>
          <span class="mt-perm">好友权限</span>
        </div>
        <div class="mt-body">
          <div v-for="c in filteredContacts" :key="c.id" :class="['mt-row', { selected: selectedIds.includes(c.id) }]">
            <span class="mt-check">
              <label class="custom-check">
                <input type="checkbox" :value="c.id" v-model="selectedIds" />
                <span class="checkmark"></span>
              </label>
            </span>
            <span class="mt-name">
              <div :class="['mt-avatar', getAvatarColor(c.id)]">{{ c.username?.charAt(0)?.toUpperCase() }}</div>
              {{ c.username }}
            </span>
            <span class="mt-remark">{{ c.remark || '-' }}</span>
            <span class="mt-group">我的好友 <svg viewBox="0 0 24 24"><path fill="currentColor" d="M7 10l5 5 5-5z"/></svg></span>
            <span class="mt-perm"><svg viewBox="0 0 24 24"><path fill="currentColor" d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/></svg></span>
          </div>
          <div v-if="!filteredContacts.length" class="mt-empty">暂无好友</div>
        </div>
      </div>
      <div class="manager-footer">
        <span v-if="selectedIds.length" class="selected-count">已选 {{ selectedIds.length }} 人</span>
        <span v-else class="selected-count placeholder">请选择好友</span>
        <div class="footer-actions">
          <div :class="['action-item', { disabled: !selectedIds.length }]" @click="selectedIds.length && $emit('toast', '功能开发中')">
            <div class="action-icon">
              <svg viewBox="0 0 24 24"><path fill="currentColor" d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/></svg>
            </div>
            <span>修改权限</span>
          </div>
          <div :class="['action-item', { disabled: !selectedIds.length }]" @click="selectedIds.length && $emit('toast', '功能开发中')">
            <div class="action-icon">
              <svg viewBox="0 0 24 24"><path fill="currentColor" d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
            </div>
            <span>设置分组</span>
          </div>
          <div :class="['action-item', 'delete', { disabled: !selectedIds.length }]" @click="selectedIds.length && $emit('delete', selectedIds)">
            <div class="action-icon">
              <svg viewBox="0 0 24 24"><path fill="currentColor" d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
            </div>
            <span>删除好友</span>
          </div>
          <div :class="['action-item', 'close-action', { disabled: !selectedIds.length }]" @click="selectedIds.length && (selectedIds = [])">
            <div class="action-icon close-icon">
              <svg viewBox="0 0 24 24"><path fill="currentColor" d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'

const props = defineProps({
  contacts: { type: Array, default: () => [] }
})
defineEmits(['close', 'delete', 'toast'])

const searchText = ref('')
const selectedIds = ref([])

const filteredContacts = computed(() => {
  if (!searchText.value) return props.contacts
  return props.contacts.filter(c => c.username?.toLowerCase().includes(searchText.value.toLowerCase()))
})

const isAllSelected = computed(() => {
  return filteredContacts.value.length > 0 && selectedIds.value.length === filteredContacts.value.length
})

const toggleSelectAll = (e) => {
  selectedIds.value = e.target.checked ? filteredContacts.value.map(c => c.id) : []
}

const getAvatarColor = (id) => `c${(id || 0) % 8}`

defineExpose({
  clearSelection: () => { selectedIds.value = [] },
  getSelectedIds: () => selectedIds.value
})
</script>

<style scoped>
.modal { position: fixed; inset: 0; background: rgba(0,0,0,0.4); display: flex; align-items: center; justify-content: center; z-index: 1000; }
.manager-modal { width: 750px; height: 520px; background: #fff; border-radius: 8px; overflow: hidden; display: flex; flex-direction: column; box-shadow: 0 8px 30px rgba(0,0,0,0.2); }
.manager-header { display: flex; align-items: center; padding: 0 16px; height: 40px; background: #fff; border-bottom: 1px solid #e5e5e5; }
.manager-header h3 { font-size: 14px; font-weight: 500; color: #333; margin: 0; margin-right: auto; }
.manager-search { display: flex; align-items: center; gap: 6px; padding: 5px 12px; background: #f3f3f3; border-radius: 4px; width: 180px; }
.manager-search svg { width: 14px; height: 14px; color: #999; flex-shrink: 0; }
.manager-search input { flex: 1; border: none; background: transparent; font-size: 12px; outline: none; }
.manager-win { display: flex; margin-left: 12px; }
.win-btn { width: 36px; height: 40px; border: none; background: transparent; color: #666; font-size: 14px; cursor: pointer; display: flex; align-items: center; justify-content: center; }
.win-btn:hover { background: #e5e5e5; }
.win-btn.close:hover { background: #e81123; color: #fff; }
.manager-table { flex: 1; display: flex; flex-direction: column; overflow: hidden; }
.mt-head { display: flex; align-items: center; padding: 12px 20px; border-bottom: 1px solid #eee; font-size: 13px; color: #999; }
.mt-check { width: 40px; display: flex; align-items: center; }
.mt-name { flex: 2; padding-left: 8px; }
.mt-remark { flex: 1.2; }
.mt-group { flex: 1.2; }
.mt-perm { width: 80px; text-align: center; }
.mt-body { flex: 1; overflow-y: auto; }
.mt-body::-webkit-scrollbar { width: 6px; }
.mt-body::-webkit-scrollbar-thumb { background: #ddd; border-radius: 3px; }
.mt-row { display: flex; align-items: center; padding: 12px 20px; border-bottom: 1px solid #f5f5f5; font-size: 13px; color: #333; transition: background 0.2s; }
.mt-row:hover { background: #fafafa; }
.mt-row.selected { background: #e8f4fc; }
.mt-row .mt-name { display: flex; align-items: center; gap: 10px; }
.mt-avatar { width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 13px; flex-shrink: 0; }
.mt-row .mt-remark { color: #666; }
.mt-row .mt-group { color: #666; display: flex; align-items: center; gap: 4px; }
.mt-row .mt-group svg { width: 16px; height: 16px; color: #999; }
.mt-row .mt-perm svg { width: 18px; height: 18px; color: #ccc; }
.mt-empty { text-align: center; padding: 60px; color: #ccc; font-size: 13px; }
.custom-check { position: relative; display: inline-block; width: 18px; height: 18px; cursor: pointer; }
.custom-check input { opacity: 0; width: 0; height: 0; }
.custom-check .checkmark { position: absolute; top: 0; left: 0; width: 18px; height: 18px; border: 2px solid #ddd; border-radius: 50%; transition: all 0.2s; }
.custom-check input:checked ~ .checkmark { background: #12b7f5; border-color: #12b7f5; }
.custom-check .checkmark::after { content: ''; position: absolute; display: none; left: 5px; top: 2px; width: 4px; height: 8px; border: solid white; border-width: 0 2px 2px 0; transform: rotate(45deg); }
.custom-check input:checked ~ .checkmark::after { display: block; }
.manager-footer { display: flex; align-items: center; padding: 12px 20px; border-top: 1px solid #e5e5e5; background: #f5f5f5; min-height: 70px; }
.selected-count { font-size: 13px; color: #12b7f5; margin-right: auto; font-weight: 500; }
.selected-count.placeholder { color: #999; font-weight: normal; }
.footer-actions { display: flex; gap: 8px; }
.action-item { display: flex; flex-direction: column; align-items: center; gap: 6px; cursor: pointer; color: #666; transition: all 0.2s; padding: 8px 16px; border-radius: 4px; min-width: 60px; border: none; outline: none; background: transparent; }
.action-item:hover:not(.disabled) { background: rgba(0,0,0,0.05); color: #333; }
.action-item.close-action:hover:not(.disabled) { background: transparent; }
.action-item.delete:hover:not(.disabled) { color: #fa5151; }
.action-item.disabled { opacity: 0.4; cursor: not-allowed; }
.action-item.close-action { padding: 8px 12px; min-width: auto; border: none; }
.action-icon { width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; background: #fff; border-radius: 50%; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border: none; }
.action-icon svg { width: 18px; height: 18px; }
.action-icon.close-icon { background: transparent; box-shadow: none; border: none; }
.action-icon.close-icon svg { width: 20px; height: 20px; color: #999; }
.action-item:hover:not(.disabled) .action-icon { box-shadow: 0 2px 6px rgba(0,0,0,0.15); }
.action-item.close-action:hover:not(.disabled) .action-icon.close-icon { box-shadow: none; }
.action-item.close-action:hover:not(.disabled) .action-icon.close-icon svg { color: #333; }
.action-item span { font-size: 12px; white-space: nowrap; }
.c0 { background: linear-gradient(135deg, #12b7f5, #0095d9); }
.c1 { background: linear-gradient(135deg, #fa9d3b, #e88a2a); }
.c2 { background: linear-gradient(135deg, #07c160, #06a94f); }
.c3 { background: linear-gradient(135deg, #fa5151, #e04040); }
.c4 { background: linear-gradient(135deg, #6467ef, #5254d8); }
.c5 { background: linear-gradient(135deg, #00b8a9, #009e92); }
.c6 { background: linear-gradient(135deg, #f093fb, #d87ae8); }
.c7 { background: linear-gradient(135deg, #4facfe, #3d9ae8); }
</style>
