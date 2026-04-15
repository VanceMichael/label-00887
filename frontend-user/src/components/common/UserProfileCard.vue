<template>
  <div class="profile-card" :style="cardStyle">
    <div class="card-header">
      <div :class="['card-avatar', getAvatarColor(user?.id)]">{{ user?.username?.charAt(0)?.toUpperCase() }}</div>
      <div class="card-info">
        <div class="card-name">{{ user?.username }}</div>
        <div class="card-id">ID: {{ user?.id }}</div>
        <div class="card-status">
          <i :class="['status-dot', user?.status || 'offline']"></i>
          <span>{{ statusText }}</span>
        </div>
      </div>
    </div>
    <div class="card-body">
      <div class="card-row">
        <span class="row-label">邮箱</span>
        <span class="row-value">{{ user?.email || '-' }}</span>
      </div>
      <div class="card-row">
        <span class="row-label">签名</span>
        <span class="row-value">{{ user?.signature || '这个人很懒，什么都没写' }}</span>
      </div>
    </div>
    <div class="card-footer">
      <button class="card-btn primary full" @click="$emit('send-message')">发消息</button>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  user: { type: Object, default: null },
  position: { type: Object, default: () => ({ x: 0, y: 0 }) }
})
defineEmits(['send-message'])

const getAvatarColor = (id) => `c${(id || 0) % 8}`

const statusText = computed(() => {
  const map = { online: '在线', offline: '离线', busy: '忙碌' }
  return map[props.user?.status] || '离线'
})

const cardStyle = computed(() => ({
  left: `${props.position.x}px`,
  top: `${props.position.y}px`
}))
</script>

<style scoped>
.profile-card {
  position: fixed;
  width: 280px;
  background: #fff;
  border-radius: 8px;
  box-shadow: 0 4px 20px rgba(0,0,0,0.15);
  z-index: 2000;
  overflow: hidden;
}
.card-header {
  display: flex;
  gap: 12px;
  padding: 16px;
  background: linear-gradient(135deg, #f8f9fa 0%, #fff 100%);
  border-bottom: 1px solid #f0f0f0;
}
.card-avatar {
  width: 56px;
  height: 56px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
  font-size: 22px;
  font-weight: 600;
  flex-shrink: 0;
}
.card-info { flex: 1; min-width: 0; }
.card-name { font-size: 16px; font-weight: 600; color: #333; margin-bottom: 4px; }
.card-id { font-size: 11px; color: #999; margin-bottom: 6px; }
.card-status { display: flex; align-items: center; gap: 6px; font-size: 12px; color: #666; }
.status-dot { width: 8px; height: 8px; border-radius: 50%; }
.status-dot.online { background: #07c160; }
.status-dot.offline { background: #ccc; }
.status-dot.busy { background: #fa9d3b; }
.card-body { padding: 12px 16px; }
.card-row { display: flex; margin-bottom: 10px; }
.card-row:last-child { margin-bottom: 0; }
.row-label { width: 40px; font-size: 12px; color: #999; flex-shrink: 0; }
.row-value { flex: 1; font-size: 12px; color: #333; word-break: break-all; }
.card-footer { display: flex; gap: 10px; padding: 12px 16px; border-top: 1px solid #f0f0f0; }
.card-btn { flex: 1; height: 32px; border-radius: 4px; font-size: 12px; cursor: pointer; transition: all 0.2s; }
.card-btn.outline { background: #fff; color: #333; border: 1px solid #ddd; }
.card-btn.outline:hover { border-color: #12b7f5; color: #12b7f5; }
.card-btn.primary { background: #12b7f5; color: #fff; border: none; }
.card-btn.primary:hover { background: #0095d9; }
.card-btn.full { flex: 1; }
.c0 { background: linear-gradient(135deg, #12b7f5, #0095d9); }
.c1 { background: linear-gradient(135deg, #fa9d3b, #e88a2a); }
.c2 { background: linear-gradient(135deg, #07c160, #06a94f); }
.c3 { background: linear-gradient(135deg, #fa5151, #e04040); }
.c4 { background: linear-gradient(135deg, #6467ef, #5254d8); }
.c5 { background: linear-gradient(135deg, #00b8a9, #009e92); }
.c6 { background: linear-gradient(135deg, #f093fb, #d87ae8); }
.c7 { background: linear-gradient(135deg, #4facfe, #3d9ae8); }
</style>
