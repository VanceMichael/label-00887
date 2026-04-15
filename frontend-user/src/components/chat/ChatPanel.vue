<template>
  <div class="chat-panel">
    <header class="chat-header">
      <span class="header-title">{{ conversation?.name || conversation?.other_user?.username }}</span>
      <button v-if="conversation?.type === 'group'" class="more-btn" @click="openSidebar">
        <svg viewBox="0 0 24 24"><path fill="currentColor" d="M6 10c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm12 0c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm-6 0c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2z"/></svg>
      </button>
    </header>
    
    <div class="chat-messages" ref="messagesRef">
      <template v-for="(msg, idx) in messages" :key="msg.id">
        <div v-if="showTimeLabel(idx)" class="time-label">{{ formatMsgTime(msg.created_at) }}</div>
        <div :class="['msg', { mine: msg.sender?.id === currentUserId }]">
          <div :class="['msg-avatar', getAvatarColor(msg.sender?.id)]">{{ msg.sender?.username?.charAt(0)?.toUpperCase() }}</div>
          <div class="msg-body">
            <div class="msg-name">{{ msg.sender?.username }}</div>
            <div class="msg-text">{{ msg.content }}</div>
          </div>
        </div>
      </template>
    </div>
    
    <div class="chat-input">
      <div class="tools">
        <EmojiPicker :visible="showEmoji" @toggle="showEmoji = !showEmoji" @select="insertEmoji" />
        <button @click="$emit('toast', '图片功能开发中')">📷</button>
        <button @click="$emit('toast', '文件功能开发中')">📁</button>
      </div>
      <textarea v-model="inputText" placeholder="输入消息..." @keydown.enter.exact.prevent="handleSend"></textarea>
      <div class="input-bottom">
        <span>按Enter发送</span>
        <button class="send" @click="handleSend" :disabled="!inputText.trim() || loading">
          {{ loading ? '发送中...' : '发送' }}
        </button>
      </div>
    </div>

    <!-- 群聊侧边栏 -->
    <div v-if="showSidebar" class="sidebar-mask" @click="showSidebar = false"></div>
    <transition name="slide">
      <div v-if="showSidebar" class="group-sidebar">
        <div class="sidebar-header">
          <span>群聊设置</span>
          <button class="close-btn" @click="showSidebar = false">×</button>
        </div>
        <div class="sidebar-content">
          <div class="group-info">
            <div :class="['group-avatar', getAvatarColor(conversation?.id)]">
              <svg viewBox="0 0 24 24"><path fill="#fff" d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
            </div>
            <div class="group-name">{{ conversation?.name }}</div>
            <div class="group-count">{{ groupMembers.length || conversation?.member_count || 0 }} 人</div>
          </div>

          <!-- 群成员列表 -->
          <div class="members-section">
            <div class="section-header">
              <span class="section-title">群聊成员</span>
              <span class="member-count">{{ groupMembers.length }}人</span>
            </div>
            <div v-if="loadingMembers" class="members-loading">加载中...</div>
            <div v-else class="members-grid">
              <div v-for="member in groupMembers" :key="member.id" class="member-item">
                <div class="member-avatar-wrap">
                  <div :class="['member-avatar', getAvatarColor(member.id)]">
                    {{ member.username?.charAt(0)?.toUpperCase() }}
                  </div>
                  <span v-if="member.role === 'owner'" class="owner-badge">主</span>
                </div>
                <span class="member-name">{{ member.username }}</span>
              </div>
            </div>
          </div>

          <div class="sidebar-actions">
            <button v-if="isOwner()" class="action-item danger" @click="showDissolveConfirm = true">
              <svg viewBox="0 0 24 24"><path fill="currentColor" d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
              <span>解散群聊</span>
            </button>
            <button v-else class="action-item danger" @click="showLeaveConfirm = true">
              <svg viewBox="0 0 24 24"><path fill="currentColor" d="M10.09 15.59L11.5 17l5-5-5-5-1.41 1.41L12.67 11H3v2h9.67l-2.58 2.59zM19 3H5c-1.11 0-2 .9-2 2v4h2V5h14v14H5v-4H3v4c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2z"/></svg>
              <span>退出群聊</span>
            </button>
          </div>
        </div>
      </div>
    </transition>

    <!-- 退出确认弹框 -->
    <transition name="fade">
      <div v-if="showLeaveConfirm" class="confirm-overlay" @click.self="showLeaveConfirm = false">
        <div class="confirm-box">
          <div class="confirm-content">
            <svg class="confirm-icon" viewBox="0 0 24 24"><path fill="#fa9d3b" d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
            <p>确定要退出该群聊吗？</p>
          </div>
          <div class="confirm-btns">
            <button class="btn-cancel" @click="showLeaveConfirm = false">取消</button>
            <button class="btn-confirm" @click="confirmLeave">确定</button>
          </div>
        </div>
      </div>
    </transition>

    <!-- 解散确认弹框 -->
    <transition name="fade">
      <div v-if="showDissolveConfirm" class="confirm-overlay" @click.self="showDissolveConfirm = false">
        <div class="confirm-box">
          <div class="confirm-content">
            <svg class="confirm-icon" viewBox="0 0 24 24"><path fill="#fa5151" d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
            <p>解散后群聊将被删除且无法恢复，确定要解散吗？</p>
          </div>
          <div class="confirm-btns">
            <button class="btn-cancel" @click="showDissolveConfirm = false">取消</button>
            <button class="btn-confirm" @click="confirmDissolve">解散</button>
          </div>
        </div>
      </div>
    </transition>
  </div>
</template>

<script setup>
import { ref, watch, nextTick } from 'vue'
import EmojiPicker from './EmojiPicker.vue'
import api from '@/utils/api'

const props = defineProps({
  conversation: Object,
  messages: { type: Array, default: () => [] },
  currentUserId: Number,
  loading: Boolean
})
const emit = defineEmits(['send', 'toast', 'leaveGroup', 'dissolveGroup'])

const inputText = ref('')
const showEmoji = ref(false)
const showSidebar = ref(false)
const showLeaveConfirm = ref(false)
const showDissolveConfirm = ref(false)
const messagesRef = ref(null)
const groupMembers = ref([])
const loadingMembers = ref(false)

const getAvatarColor = (id) => `c${(id || 0) % 8}`
const formatMsgTime = (t) => {
  if (!t) return ''
  const d = new Date(t)
  return d.toLocaleTimeString('zh-CN', { hour: '2-digit', minute: '2-digit' })
}
const showTimeLabel = (i) => {
  if (i === 0) return true
  return new Date(props.messages[i].created_at) - new Date(props.messages[i - 1].created_at) > 300000
}
const insertEmoji = (emoji) => {
  inputText.value += emoji
  showEmoji.value = false
}
const handleSend = () => {
  if (!inputText.value.trim() || props.loading) return
  emit('send', inputText.value)
}
const confirmLeave = () => {
  emit('leaveGroup', props.conversation?.id)
  showLeaveConfirm.value = false
  showSidebar.value = false
}
const confirmDissolve = () => {
  emit('dissolveGroup', props.conversation?.id)
  showDissolveConfirm.value = false
  showSidebar.value = false
}
const isOwner = () => props.conversation?.owner_id === props.currentUserId

const fetchGroupMembers = async () => {
  if (!props.conversation?.id || props.conversation?.type !== 'group') return
  loadingMembers.value = true
  try {
    const res = await api.get(`/groups/${props.conversation.id}/members`)
    if (res.success) {
      groupMembers.value = res.data
    }
  } catch (e) {
    console.error('获取群成员失败', e)
  } finally {
    loadingMembers.value = false
  }
}

const openSidebar = () => {
  showSidebar.value = true
  fetchGroupMembers()
}

watch(() => props.messages.length, () => {
  nextTick(() => {
    if (messagesRef.value) messagesRef.value.scrollTop = messagesRef.value.scrollHeight
  })
}, { immediate: true })

watch(() => props.conversation?.id, () => {
  showSidebar.value = false
  nextTick(() => {
    if (messagesRef.value) messagesRef.value.scrollTop = messagesRef.value.scrollHeight
  })
})

defineExpose({
  clearInput: () => { inputText.value = '' }
})
</script>

<style scoped>
.chat-panel { 
  flex: 1; 
  display: flex; 
  flex-direction: column; 
  background: #f0f2f5; 
  min-height: 0;
  position: relative;
}

/* 聊天头部 */
.chat-header { 
  height: 44px; 
  background: #fff; 
  border-bottom: 1px solid #e4e6eb; 
  display: flex; 
  align-items: center; 
  justify-content: space-between;
  padding: 0 12px 0 16px; 
  flex-shrink: 0;
  box-shadow: 0 1px 3px rgba(0,0,0,0.04);
}
.header-title { 
  font-size: 13px; 
  color: #1a1a1a; 
  font-weight: 600; 
}
.more-btn {
  width: 28px;
  height: 28px;
  border: none;
  background: transparent;
  border-radius: 4px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
}
.more-btn:hover { background: #f0f2f5; }
.more-btn svg { width: 16px; height: 16px; color: #8a8d93; }

/* 消息区域 */
.chat-messages { 
  flex: 1; 
  overflow-y: auto; 
  padding: 14px; 
  background: linear-gradient(180deg, #f0f2f5 0%, #e8eaed 100%);
  min-height: 0; 
}
.chat-messages::-webkit-scrollbar { width: 5px; }
.chat-messages::-webkit-scrollbar-track { background: transparent; }
.chat-messages::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 3px; }

/* 时间标签 */
.time-label { 
  text-align: center; 
  font-size: 10px; 
  color: #8a8d93; 
  margin: 12px 0;
  position: relative;
}
.time-label::before, .time-label::after {
  content: '';
  position: absolute;
  top: 50%;
  width: 50px;
  height: 1px;
  background: #d1d5db;
}
.time-label::before { right: calc(50% + 40px); }
.time-label::after { left: calc(50% + 40px); }

/* 消息气泡 */
.msg { display: flex; gap: 8px; margin-bottom: 12px; animation: fadeIn 0.2s ease; }
@keyframes fadeIn {
  from { opacity: 0; transform: translateY(10px); }
  to { opacity: 1; transform: translateY(0); }
}
.msg.mine { flex-direction: row-reverse; }
.msg-avatar { 
  width: 30px; height: 30px; border-radius: 50%; 
  display: flex; align-items: center; justify-content: center; 
  color: #fff; font-size: 11px; font-weight: 600; flex-shrink: 0;
  box-shadow: 0 2px 6px rgba(0,0,0,0.1);
}
.msg-body { max-width: 65%; }
.msg-name { font-size: 10px; color: #8a8d93; margin-bottom: 3px; padding: 0 3px; }
.msg.mine .msg-name { text-align: right; }
.msg-text { 
  background: #fff; padding: 8px 12px; border-radius: 4px 12px 12px 12px; 
  font-size: 12px; color: #1a1a1a; line-height: 1.5;
  box-shadow: 0 1px 2px rgba(0,0,0,0.06); word-break: break-word;
}
.msg.mine .msg-text { 
  background: linear-gradient(135deg, #12b7f5 0%, #0095d9 100%);
  color: #fff; border-radius: 12px 4px 12px 12px;
  box-shadow: 0 2px 6px rgba(18, 183, 245, 0.3);
}

/* 输入区域 */
.chat-input { background: #fff; border-top: 1px solid #e4e6eb; flex-shrink: 0; }
.tools { display: flex; gap: 3px; padding: 6px 12px; border-bottom: 1px solid #f0f2f5; position: relative; }
.tools button { 
  background: none; border: none; font-size: 15px; cursor: pointer; 
  opacity: 0.6; padding: 3px 6px; border-radius: 4px;
}
.tools button:hover { opacity: 1; background: #f0f2f5; }
.chat-input textarea { 
  width: 100%; height: 55px; border: none; padding: 10px 12px; 
  font-size: 12px; resize: none; outline: none; font-family: inherit; line-height: 1.5;
}
.chat-input textarea::placeholder { color: #b0b3b8; }
.input-bottom { display: flex; justify-content: space-between; align-items: center; padding: 6px 12px 10px; }
.input-bottom span { font-size: 10px; color: #8a8d93; }
.send { 
  padding: 6px 18px; background: linear-gradient(135deg, #12b7f5 0%, #0095d9 100%);
  color: #fff; border: none; border-radius: 4px; font-size: 12px; font-weight: 500; cursor: pointer; outline: none;
}
.send:disabled { opacity: 0.6; cursor: not-allowed; }

/* 侧边栏遮罩 */
.sidebar-mask {
  position: absolute;
  inset: 0;
  background: rgba(0,0,0,0.3);
  z-index: 10;
}

/* 群聊侧边栏 */
.group-sidebar {
  position: absolute;
  top: 0;
  right: 0;
  width: 220px;
  height: 100%;
  background: #fff;
  box-shadow: -4px 0 16px rgba(0,0,0,0.1);
  z-index: 11;
  display: flex;
  flex-direction: column;
}
.slide-enter-active, .slide-leave-active { transition: transform 0.25s ease; }
.slide-enter-from, .slide-leave-to { transform: translateX(100%); }

.sidebar-header {
  height: 44px;
  padding: 0 12px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  border-bottom: 1px solid #e4e6eb;
  flex-shrink: 0;
}
.sidebar-header span { font-size: 14px; font-weight: 600; color: #1a1a1a; }
.close-btn {
  width: 24px; height: 24px; border: none; background: transparent;
  font-size: 18px; color: #8a8d93; cursor: pointer; border-radius: 4px;
  display: flex; align-items: center; justify-content: center;
}
.close-btn:hover { background: #f0f2f5; }

.sidebar-content { flex: 1; overflow-y: auto; }

.group-info {
  padding: 16px 12px;
  display: flex;
  flex-direction: column;
  align-items: center;
  border-bottom: 1px solid #e4e6eb;
}
.group-avatar {
  width: 48px; height: 48px; border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  margin-bottom: 8px;
}
.group-avatar svg { width: 24px; height: 24px; }
.group-name { font-size: 14px; font-weight: 600; color: #1a1a1a; margin-bottom: 2px; }
.group-count { font-size: 12px; color: #8a8d93; }

/* 群成员列表 */
.members-section { padding: 12px; border-bottom: 1px solid #e4e6eb; }
.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 12px;
}
.section-title { font-size: 12px; color: #1a1a1a; font-weight: 500; }
.member-count { font-size: 11px; color: #8a8d93; }
.members-loading { 
  text-align: center; padding: 16px; font-size: 12px; color: #8a8d93; 
}
.members-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 12px 8px;
  max-height: 180px;
  overflow-y: auto;
}
.members-grid::-webkit-scrollbar { width: 4px; }
.members-grid::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 2px; }
.member-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
}
.member-avatar-wrap {
  position: relative;
}
.member-avatar {
  width: 36px; height: 36px; border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  color: #fff; font-size: 13px; font-weight: 600;
}
.owner-badge {
  position: absolute;
  bottom: -2px;
  right: -2px;
  width: 14px; height: 14px;
  background: #fa9d3b;
  color: #fff;
  font-size: 8px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  border: 1px solid #fff;
}
.member-name { 
  font-size: 10px; color: #1a1a1a; 
  max-width: 42px;
  overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
  text-align: center;
}

.sidebar-actions { padding: 8px; }
.action-item {
  width: 100%;
  padding: 10px 12px;
  border: none;
  background: transparent;
  border-radius: 6px;
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 13px;
  color: #1a1a1a;
  cursor: pointer;
}
.action-item:hover { background: #f7f8fa; }
.action-item svg { width: 18px; height: 18px; }
.action-item.danger { color: #fa5151; }
.action-item.danger:hover { background: rgba(250, 81, 81, 0.08); }

/* 确认弹框 */
.confirm-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,0.4);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 100;
}
.confirm-box {
  width: 280px;
  background: #fff;
  border-radius: 10px;
  overflow: hidden;
  box-shadow: 0 8px 32px rgba(0,0,0,0.2);
}
.confirm-content {
  padding: 24px 20px 20px;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
}
.confirm-icon { width: 40px; height: 40px; margin-bottom: 12px; }
.confirm-content p { font-size: 14px; color: #1a1a1a; margin: 0; }
.confirm-btns {
  display: flex;
  border-top: 1px solid #e4e6eb;
}
.confirm-btns button {
  flex: 1;
  padding: 12px;
  border: none;
  background: transparent;
  font-size: 13px;
  cursor: pointer;
}
.btn-cancel { color: #8a8d93; border-right: 1px solid #e4e6eb; }
.btn-cancel:hover { background: #f7f8fa; }
.btn-confirm { color: #fa5151; font-weight: 500; }
.btn-confirm:hover { background: rgba(250, 81, 81, 0.05); }
.fade-enter-active, .fade-leave-active { transition: opacity 0.2s; }
.fade-enter-from, .fade-leave-to { opacity: 0; }

/* 头像颜色 */
.c0 { background: linear-gradient(135deg, #12b7f5, #0095d9); }
.c1 { background: linear-gradient(135deg, #fa9d3b, #e88a2a); }
.c2 { background: linear-gradient(135deg, #07c160, #06a94f); }
.c3 { background: linear-gradient(135deg, #fa5151, #e04040); }
.c4 { background: linear-gradient(135deg, #6467ef, #5254d8); }
.c5 { background: linear-gradient(135deg, #00b8a9, #009e92); }
.c6 { background: linear-gradient(135deg, #f093fb, #d87ae8); }
.c7 { background: linear-gradient(135deg, #4facfe, #3d9ae8); }
</style>
