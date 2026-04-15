<template>
  <div class="list-scroll">
    <div
      v-for="conv in conversations"
      :key="conv.id"
      :class="['conv-item', { active: currentId === conv.id }]"
      @click="$emit('select', conv)"
      @mouseenter="(e) => showCard(conv, e)"
      @mouseleave="hideCard"
    >
      <div class="conv-avatar-wrap">
        <div :class="['conv-avatar', getAvatarColor(conv.id)]">{{ getAvatarText(conv) }}</div>
        <span v-if="conv.unread_count" class="unread-badge">{{ conv.unread_count > 99 ? '99+' : conv.unread_count }}</span>
        <i v-if="conv.type === 'private'" :class="['status-indicator', conv.other_user?.status || 'offline']"></i>
      </div>
      <div class="conv-info">
        <div class="conv-top">
          <span class="conv-name">{{ conv.name || conv.other_user?.username }}</span>
          <em class="conv-time">{{ formatTime(conv.latest_message?.created_at) }}</em>
        </div>
        <div class="conv-msg">{{ conv.latest_message?.content || '暂无消息' }}</div>
      </div>
    </div>
    <div v-if="!conversations.length" class="empty">暂无消息</div>

    <UserProfileCard
      v-if="hoverUser"
      :user="hoverUser"
      :position="cardPosition"
      @mouseenter="keepCard"
      @mouseleave="hideCard"
      @send-message="handleSendMessage"
    />
  </div>
</template>

<script setup>
import { ref } from 'vue'
import UserProfileCard from '@/components/common/UserProfileCard.vue'

const props = defineProps({
  conversations: { type: Array, default: () => [] },
  currentId: { type: Number, default: null }
})
const emit = defineEmits(['select', 'send-message'])

const hoverUser = ref(null)
const cardPosition = ref({ x: 0, y: 0 })
let hoverTimer = null
let hideTimer = null

const getAvatarColor = (id) => `c${(id || 0) % 8}`
const getAvatarText = (c) => (c.name || c.other_user?.username || '?').charAt(0).toUpperCase()
const formatTime = (t) => {
  if (!t) return ''
  const d = new Date(t), n = new Date()
  if (d.toDateString() === n.toDateString()) return d.toLocaleTimeString('zh-CN', { hour: '2-digit', minute: '2-digit' })
  return `${d.getMonth() + 1}/${d.getDate()}`
}

const showCard = (conv, e) => {
  if (conv.type !== 'private' || !conv.other_user) return
  clearTimeout(hideTimer)
  clearTimeout(hoverTimer)
  hoverTimer = setTimeout(() => {
    const rect = e.target.closest('.conv-item').getBoundingClientRect()
    cardPosition.value = { x: rect.right + 8, y: Math.min(rect.top, window.innerHeight - 260) }
    hoverUser.value = conv.other_user
  }, 400)
}

const hideCard = () => {
  clearTimeout(hoverTimer)
  hideTimer = setTimeout(() => { hoverUser.value = null }, 200)
}

const keepCard = () => {
  clearTimeout(hideTimer)
}

const handleSendMessage = () => {
  const conv = props.conversations.find(c => c.other_user?.id === hoverUser.value?.id)
  if (conv) emit('select', conv)
  hoverUser.value = null
}
</script>

<style scoped>
.list-scroll { flex: 1; overflow-y: auto; background: #f7f8fa; }
.list-scroll::-webkit-scrollbar { width: 5px; }
.list-scroll::-webkit-scrollbar-track { background: transparent; }
.list-scroll::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 3px; }
.list-scroll::-webkit-scrollbar-thumb:hover { background: #b0b5bd; }

.conv-item { 
  display: flex; 
  align-items: center; 
  gap: 10px; 
  padding: 10px 12px; 
  cursor: pointer; 
  border-left: 2px solid transparent; 
  transition: all 0.2s;
  position: relative;
}
.conv-item::after {
  content: '';
  position: absolute;
  bottom: 0;
  left: 54px;
  right: 12px;
  height: 1px;
  background: #e8eaed;
}
.conv-item:last-child::after { display: none; }
.conv-item:hover { background: #eef0f3; }
.conv-item.active { 
  background: linear-gradient(90deg, rgba(18, 183, 245, 0.12) 0%, rgba(18, 183, 245, 0.05) 100%);
  border-left-color: #12b7f5; 
}

.conv-avatar-wrap { position: relative; flex-shrink: 0; }
.conv-avatar { 
  width: 36px; 
  height: 36px; 
  border-radius: 50%; 
  display: flex; 
  align-items: center; 
  justify-content: center; 
  color: #fff; 
  font-size: 13px; 
  font-weight: 600;
  box-shadow: 0 2px 6px rgba(0,0,0,0.1);
}

.unread-badge { 
  position: absolute; 
  top: -3px; 
  right: -3px; 
  min-width: 16px; 
  height: 16px; 
  background: linear-gradient(135deg, #ff6b6b, #fa5151); 
  color: #fff; 
  font-size: 9px; 
  font-weight: 600; 
  border-radius: 8px; 
  display: flex; 
  align-items: center; 
  justify-content: center; 
  padding: 0 4px; 
  border: 2px solid #f7f8fa;
  box-shadow: 0 2px 4px rgba(250, 81, 81, 0.4);
}

.status-indicator { 
  position: absolute; 
  bottom: 1px; 
  right: 1px; 
  width: 8px; 
  height: 8px; 
  border-radius: 50%; 
  border: 2px solid #f7f8fa;
}
.status-indicator.online { background: #07c160; box-shadow: 0 0 4px rgba(7, 193, 96, 0.5); }
.status-indicator.offline { background: #b0b3b8; }
.status-indicator.busy { background: #fa9d3b; box-shadow: 0 0 4px rgba(250, 157, 59, 0.5); }

.conv-info { flex: 1; min-width: 0; display: flex; flex-direction: column; justify-content: center; gap: 2px; }
.conv-top { display: flex; justify-content: space-between; align-items: center; }
.conv-name { 
  font-size: 13px; 
  color: #1a1a1a; 
  font-weight: 500; 
  white-space: nowrap; 
  overflow: hidden; 
  text-overflow: ellipsis; 
}
.conv-time { 
  font-size: 10px; 
  color: #8a8d93; 
  font-style: normal; 
  flex-shrink: 0; 
  margin-left: 6px; 
}
.conv-msg { 
  font-size: 11px; 
  color: #8a8d93; 
  white-space: nowrap; 
  overflow: hidden; 
  text-overflow: ellipsis; 
  line-height: 1.4; 
}

.empty { 
  text-align: center; 
  padding: 40px 16px; 
  color: #b0b3b8; 
  font-size: 12px; 
}

.c0 { background: linear-gradient(135deg, #12b7f5, #0095d9); }
.c1 { background: linear-gradient(135deg, #fa9d3b, #e88a2a); }
.c2 { background: linear-gradient(135deg, #07c160, #06a94f); }
.c3 { background: linear-gradient(135deg, #fa5151, #e04040); }
.c4 { background: linear-gradient(135deg, #6467ef, #5254d8); }
.c5 { background: linear-gradient(135deg, #00b8a9, #009e92); }
.c6 { background: linear-gradient(135deg, #f093fb, #d87ae8); }
.c7 { background: linear-gradient(135deg, #4facfe, #3d9ae8); }
</style>
