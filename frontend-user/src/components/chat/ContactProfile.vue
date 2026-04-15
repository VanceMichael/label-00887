<template>
  <div class="profile">
    <div class="profile-top">
      <div :class="['p-avatar', getAvatarColor(contact.id)]">{{ contact.username?.charAt(0)?.toUpperCase() }}</div>
      <div class="p-info">
        <h2>{{ contact.username }}</h2>
        <p class="p-id">ID: {{ contact.id }}</p>
        <p class="p-status"><i :class="['dot', contact.status || 'offline']"></i>{{ getStatusText(contact.status) }}</p>
      </div>
      <div class="p-like" @click="$emit('toast', '功能开发中')">
        <svg viewBox="0 0 24 24"><path fill="currentColor" d="M1 21h4V9H1v12zm22-11c0-1.1-.9-2-2-2h-6.31l.95-4.57.03-.32c0-.41-.17-.79-.44-1.06L14.17 1 7.59 7.59C7.22 7.95 7 8.45 7 9v10c0 1.1.9 2 2 2h9c.83 0 1.54-.5 1.84-1.22l3.02-7.05c.09-.23.14-.47.14-.73v-2z"/></svg>
        <span>赞</span>
      </div>
    </div>
    <div class="profile-body">
      <div class="p-row clickable" @click="$emit('toast', '功能开发中')">
        <svg viewBox="0 0 24 24"><path fill="currentColor" d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
        <label>备注</label><span class="val">设置好友备注</span>
      </div>
      <div class="p-row clickable" @click="$emit('toast', '功能开发中')">
        <svg viewBox="0 0 24 24"><path fill="currentColor" d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93zm6.9-2.54c-.26-.81-1-1.39-1.9-1.39h-1v-3c0-.55-.45-1-1-1H8v-2h2c.55 0 1-.45 1-1V7h2c1.1 0 2-.9 2-2v-.41c2.93 1.19 5 4.06 5 7.41 0 2.08-.8 3.97-2.1 5.39z"/></svg>
        <label>好友分组</label><span class="val">我的好友</span>
      </div>
      <div class="p-row">
        <svg viewBox="0 0 24 24"><path fill="currentColor" d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
        <label>签名</label><span class="val sig">{{ contact.signature || '这个人很懒，什么都没写' }}</span>
      </div>
    </div>
    <div class="profile-actions">
      <button class="btn-primary" @click="$emit('startChat')">发消息</button>
    </div>
  </div>
</template>

<script setup>
defineProps({ contact: { type: Object, required: true } })
defineEmits(['startChat', 'toast'])

const getAvatarColor = (id) => `c${(id || 0) % 8}`
const getStatusText = (s) => ({ online: '在线', offline: '离线', busy: '忙碌' }[s] || '离线')
</script>

<style scoped>
.profile { flex: 1; background: #fff; display: flex; flex-direction: column; }
.profile-top { display: flex; align-items: flex-start; padding: 30px 40px 20px; gap: 16px; }
.p-avatar { width: 70px; height: 70px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 28px; font-weight: 600; flex-shrink: 0; }
.p-info { flex: 1; }
.p-info h2 { font-size: 18px; color: #333; font-weight: 500; margin: 0 0 6px; }
.p-id { font-size: 12px; color: #999; margin: 0 0 4px; }
.p-status { font-size: 12px; color: #666; display: flex; align-items: center; gap: 6px; margin: 0; }
.p-like { display: flex; flex-direction: column; align-items: center; color: #999; cursor: pointer; transition: color 0.2s; }
.p-like:hover { color: #12b7f5; }
.p-like svg { width: 20px; height: 20px; }
.p-like span { font-size: 11px; margin-top: 2px; }
.profile-body { flex: 1; padding: 0 40px; }
.p-row { display: flex; align-items: center; padding: 14px 0; border-bottom: 1px solid #f0f0f0; gap: 12px; }
.p-row svg { width: 18px; height: 18px; color: #999; flex-shrink: 0; }
.p-row label { font-size: 13px; color: #333; width: 70px; }
.p-row .val { flex: 1; font-size: 13px; color: #999; }
.p-row .val.sig { color: #333; }
.p-row.clickable { cursor: pointer; transition: background 0.2s; }
.p-row.clickable:hover { background: #f8f8f8; }
.profile-actions { display: flex; justify-content: center; gap: 12px; padding: 20px 40px 30px; }
.btn-primary { padding: 10px 50px; border: none; border-radius: 4px; background: #12b7f5; font-size: 13px; color: #fff; cursor: pointer; transition: all 0.2s; }
.btn-primary:hover { background: #0095d9; transform: translateY(-1px); box-shadow: 0 4px 12px rgba(18, 183, 245, 0.3); }
.dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; }
.dot.online { background: #07c160; }
.dot.offline { background: #ccc; }
.dot.busy { background: #fa9d3b; }
.c0 { background: linear-gradient(135deg, #12b7f5, #0095d9); }
.c1 { background: linear-gradient(135deg, #fa9d3b, #e88a2a); }
.c2 { background: linear-gradient(135deg, #07c160, #06a94f); }
.c3 { background: linear-gradient(135deg, #fa5151, #e04040); }
.c4 { background: linear-gradient(135deg, #6467ef, #5254d8); }
.c5 { background: linear-gradient(135deg, #00b8a9, #009e92); }
.c6 { background: linear-gradient(135deg, #f093fb, #d87ae8); }
.c7 { background: linear-gradient(135deg, #4facfe, #3d9ae8); }
</style>
