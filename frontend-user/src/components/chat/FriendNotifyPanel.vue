<template>
  <div class="notify-panel">
    <header class="notify-header">
      <span class="header-title">好友通知</span>
    </header>
    <div class="notify-list">
      <template v-if="requests.length">
        <div v-for="req in requests" :key="req.id" class="notify-item">
          <div :class="['item-avatar', getAvatarColor(req.sender?.id)]">{{ req.sender?.username?.charAt(0)?.toUpperCase() }}</div>
          <div class="item-content">
            <div class="item-top">
              <span class="item-name">{{ req.sender?.username }}</span>
              <span class="item-action">请求加为好友</span>
            </div>
            <div class="item-msg">{{ req.message || '请求添加好友' }}</div>
            <div class="item-time">{{ formatTime(req.created_at) }}</div>
          </div>
          <div class="item-btns">
            <template v-if="req.status === 'pending'">
              <button :class="['btn-agree', { loading: loadingAccept === req.id }]" @click="$emit('accept', req.id)" :disabled="loadingAccept === req.id">
                {{ loadingAccept === req.id ? '...' : '同意' }}
              </button>
              <button :class="['btn-reject', { loading: loadingReject === req.id }]" @click="$emit('reject', req.id)" :disabled="loadingReject === req.id">
                {{ loadingReject === req.id ? '...' : '拒绝' }}
              </button>
            </template>
            <span v-else-if="req.status === 'accepted'" class="status-text accepted">已同意</span>
            <span v-else-if="req.status === 'rejected'" class="status-text rejected">已拒绝</span>
          </div>
        </div>
      </template>
      <div v-else class="empty-state">
        <svg class="bell-icon" viewBox="0 0 24 24">
          <path fill="none" stroke="currentColor" stroke-width="1.5" d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
          <path fill="none" stroke="currentColor" stroke-width="1.5" d="M13.73 21a2 2 0 0 1-3.46 0"/>
        </svg>
        <span class="empty-text">暂无通知</span>
      </div>
    </div>
  </div>
</template>

<script setup>
defineProps({
  requests: { type: Array, default: () => [] },
  loadingAccept: { type: Number, default: null },
  loadingReject: { type: Number, default: null }
})
defineEmits(['accept', 'reject'])

const getAvatarColor = (id) => `c${(id || 0) % 8}`

const formatTime = (t) => {
  if (!t) return ''
  const d = new Date(t)
  const now = new Date()
  if (d.toDateString() === now.toDateString()) {
    return d.toLocaleTimeString('zh-CN', { hour: '2-digit', minute: '2-digit' })
  }
  return `${d.getMonth() + 1}/${d.getDate()} ${d.toLocaleTimeString('zh-CN', { hour: '2-digit', minute: '2-digit' })}`
}
</script>

<style scoped>
.notify-panel { flex: 1; display: flex; flex-direction: column; background: #f0f2f5; }
.notify-header { height: 56px; padding: 0 20px; display: flex; align-items: center; background: #fff; border-bottom: 1px solid #e4e6eb; }
.header-title { font-size: 15px; font-weight: 600; color: #1a1a1a; }
.notify-list { flex: 1; overflow-y: auto; padding: 12px; display: flex; flex-direction: column; gap: 10px; }
.notify-list::-webkit-scrollbar { width: 6px; }
.notify-list::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 3px; }
.notify-item { display: flex; align-items: flex-start; gap: 12px; padding: 14px 16px; background: #fff; border-radius: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
.item-avatar { width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 16px; font-weight: 600; flex-shrink: 0; }
.item-content { flex: 1; min-width: 0; }
.item-top { display: flex; align-items: center; gap: 6px; margin-bottom: 6px; flex-wrap: wrap; }
.item-name { font-size: 14px; font-weight: 500; color: #12b7f5; }
.item-action { font-size: 13px; color: #1a1a1a; }
.item-msg { font-size: 12px; color: #8a8d93; margin-bottom: 4px; }
.item-time { font-size: 11px; color: #b0b3b8; }
.item-btns { flex-shrink: 0; display: flex; gap: 8px; align-self: center; }
.btn-agree { padding: 6px 16px; background: #12b7f5; color: #fff; border: none; border-radius: 4px; font-size: 12px; cursor: pointer; }
.btn-agree:hover:not(:disabled) { background: #0095d9; }
.btn-reject { padding: 6px 16px; background: #fff; color: #8a8d93; border: 1px solid #e4e6eb; border-radius: 4px; font-size: 12px; cursor: pointer; }
.btn-reject:hover:not(:disabled) { border-color: #fa5151; color: #fa5151; }
.btn-agree:disabled, .btn-reject:disabled { opacity: 0.6; cursor: not-allowed; }
.status-text { font-size: 12px; color: #999; }
.status-text.rejected { color: #fa5151; }
.empty-state { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 16px; }
.bell-icon { width: 64px; height: 64px; color: #d1d5db; }
.empty-text { font-size: 13px; color: #b0b3b8; }
.c0 { background: linear-gradient(135deg, #12b7f5, #0095d9); }
.c1 { background: linear-gradient(135deg, #fa9d3b, #e88a2a); }
.c2 { background: linear-gradient(135deg, #07c160, #06a94f); }
.c3 { background: linear-gradient(135deg, #fa5151, #e04040); }
.c4 { background: linear-gradient(135deg, #6467ef, #5254d8); }
.c5 { background: linear-gradient(135deg, #00b8a9, #009e92); }
.c6 { background: linear-gradient(135deg, #f093fb, #d87ae8); }
.c7 { background: linear-gradient(135deg, #4facfe, #3d9ae8); }
</style>
