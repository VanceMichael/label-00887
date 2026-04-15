<template>
  <div class="list-scroll contacts">
    <button class="manager-btn" @click="$emit('openManager')">
      <svg viewBox="0 0 24 24"><path fill="currentColor" d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
      好友管理器
    </button>

    <div class="notify-item" @click="$emit('showNotify', 'friend')">
      <span>好友通知</span>
      <span v-if="friendRequests.length" class="badge">{{ friendRequests.length }}</span>
      <svg viewBox="0 0 24 24"><path fill="currentColor" d="M10 6L8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z"/></svg>
    </div>

    <div class="notify-item" @click="$emit('showNotify', 'group')">
      <span>群通知</span>
      <span v-if="groupRequests.length" class="badge">{{ groupRequests.length }}</span>
      <svg viewBox="0 0 24 24"><path fill="currentColor" d="M10 6L8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z"/></svg>
    </div>

    <div class="tabs-box">
      <div :class="['tab-item', { active: tab === 'friends' }]" @click="tab = 'friends'">好友</div>
      <div :class="['tab-item', { active: tab === 'groups' }]" @click="tab = 'groups'">群聊</div>
    </div>

    <div v-if="tab === 'friends'" class="friend-list">
      <div class="group-header" @click="groupExpanded = !groupExpanded">
        <svg :class="['arrow', { expanded: groupExpanded }]" viewBox="0 0 24 24"><path fill="currentColor" d="M10 6L8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z"/></svg>
        <span class="group-name">我的好友</span>
        <span class="group-count">{{ onlineCount }}/{{ filteredContacts.length }}</span>
      </div>
      <div v-if="groupExpanded" class="group-members">
        <div v-for="c in filteredContacts" :key="c.id" :class="['friend-item', { active: selectedId === c.id }]" @click="$emit('select', c)" @mouseenter="(e) => showCard(c, e)" @mouseleave="hideCard">
          <div :class="['friend-avatar', getAvatarColor(c.id)]">{{ c.username?.charAt(0)?.toUpperCase() }}</div>
          <div class="friend-info">
            <div class="friend-name">{{ c.username }}</div>
            <div class="friend-sig">
              <i :class="['status-icon', c.status || 'offline']"></i>
              <span>{{ c.signature || getStatusText(c.status) }}</span>
            </div>
          </div>
        </div>
      </div>
      <div v-if="!filteredContacts.length" class="empty">{{ searchText ? '未找到匹配的好友' : '暂无好友' }}</div>
    </div>

    <div v-else class="group-list">
      <button class="create-group-btn" @click="$emit('createGroup')">
        <svg viewBox="0 0 24 24"><path fill="currentColor" d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
        创建群聊
      </button>
      <div class="group-header" @click="myGroupsExpanded = !myGroupsExpanded">
        <svg :class="['arrow', { expanded: myGroupsExpanded }]" viewBox="0 0 24 24"><path fill="currentColor" d="M10 6L8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z"/></svg>
        <span class="group-name">我的群聊</span>
        <span class="group-count">{{ filteredGroups.length }}</span>
      </div>
      <div v-if="myGroupsExpanded" class="group-members">
        <div
          v-for="g in filteredGroups"
          :key="g.id"
          :class="['friend-item', { active: selectedGroupId === g.id }]"
          @click="$emit('selectGroup', g)"
        >
          <div :class="['friend-avatar group-avatar', getAvatarColor(g.id)]">
            <svg viewBox="0 0 24 24"><path fill="currentColor" d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
          </div>
          <div class="friend-info">
            <div class="friend-name">{{ g.name }}</div>
            <div class="friend-sig">
              <span>{{ g.member_count || 0 }}人</span>
            </div>
          </div>
        </div>
      </div>
      <div v-if="!filteredGroups.length && myGroupsExpanded" class="empty">{{ searchText ? '未找到匹配的群聊' : '暂无群聊，点击上方创建' }}</div>
    </div>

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
import { ref, computed } from 'vue'
import UserProfileCard from '@/components/common/UserProfileCard.vue'

const props = defineProps({
  contacts: { type: Array, default: () => [] },
  friendRequests: { type: Array, default: () => [] },
  groups: { type: Array, default: () => [] },
  groupRequests: { type: Array, default: () => [] },
  selectedId: { type: Number, default: null },
  selectedGroupId: { type: Number, default: null },
  searchText: { type: String, default: '' }
})
const emit = defineEmits(['select', 'selectGroup', 'openManager', 'sendMessage', 'showNotify', 'createGroup'])

const tab = ref('friends')
const groupExpanded = ref(true)
const myGroupsExpanded = ref(true)
const hoverUser = ref(null)
const cardPosition = ref({ x: 0, y: 0 })
let hoverTimer = null
let hideTimer = null

const onlineCount = computed(() => props.contacts.filter(c => c.status === 'online').length)
const getAvatarColor = (id) => `c${(id || 0) % 8}`
const getStatusText = (s) => ({ online: '在线', offline: '离线', busy: '忙碌' }[s] || '离线')

const filteredContacts = computed(() => {
  if (!props.searchText) return props.contacts
  const kw = props.searchText.toLowerCase()
  return props.contacts.filter(c => c.username?.toLowerCase().includes(kw))
})

const filteredGroups = computed(() => {
  if (!props.searchText) return props.groups
  const kw = props.searchText.toLowerCase()
  return props.groups.filter(g => g.name?.toLowerCase().includes(kw))
})

const showCard = (contact, e) => {
  clearTimeout(hideTimer)
  clearTimeout(hoverTimer)
  hoverTimer = setTimeout(() => {
    const rect = e.target.closest('.friend-item').getBoundingClientRect()
    cardPosition.value = { x: rect.right + 8, y: Math.min(rect.top, window.innerHeight - 260) }
    hoverUser.value = contact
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
  emit('sendMessage', hoverUser.value)
  hoverUser.value = null
}
</script>

<style scoped>
.list-scroll { flex: 1; overflow-y: auto; background: #f7f8fa; }
.list-scroll::-webkit-scrollbar { width: 6px; }
.list-scroll::-webkit-scrollbar-track { background: transparent; }
.list-scroll::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 3px; }
.contacts { padding: 0; }

/* 好友管理器按钮 */
.manager-btn { 
  width: calc(100% - 24px); 
  margin: 12px; 
  padding: 10px 16px; 
  border: 1px solid #e4e6eb; 
  border-radius: 20px; 
  background: #fff; 
  display: flex; 
  align-items: center; 
  justify-content: center; 
  gap: 8px; 
  font-size: 13px; 
  color: #4a4a4a; 
  cursor: pointer; 
  transition: all 0.2s;
  box-shadow: 0 1px 3px rgba(0,0,0,0.04);
}
.manager-btn:hover { 
  border-color: #12b7f5; 
  color: #12b7f5;
  box-shadow: 0 2px 8px rgba(18, 183, 245, 0.15);
}
.manager-btn svg { width: 16px; height: 16px; }

/* 通知项 */
.notify-item { 
  display: flex; 
  align-items: center; 
  padding: 12px 16px; 
  cursor: pointer; 
  font-size: 14px; 
  color: #1a1a1a;
  transition: all 0.2s;
}
.notify-item:hover { background: #eef0f3; }
.notify-item span:first-child { flex: 1; }
.notify-item svg { width: 16px; height: 16px; color: #b0b3b8; }
.badge { 
  background: linear-gradient(135deg, #ff6b6b, #fa5151);
  color: #fff; 
  font-size: 10px; 
  padding: 2px 6px; 
  border-radius: 10px; 
  margin-right: 8px; 
  font-weight: 600;
  box-shadow: 0 2px 6px rgba(250, 81, 81, 0.3);
}

/* Tab 切换 */
.tabs-box { 
  display: flex; 
  margin: 8px 12px 12px; 
  background: #eef0f3; 
  border-radius: 8px; 
  padding: 3px; 
}
.tab-item { 
  flex: 1; 
  text-align: center; 
  padding: 8px 0; 
  font-size: 13px; 
  color: #8a8d93; 
  cursor: pointer; 
  border-radius: 6px; 
  transition: all 0.2s;
  font-weight: 500;
}
.tab-item.active { 
  color: #12b7f5; 
  background: #fff;
  box-shadow: 0 1px 3px rgba(0,0,0,0.08);
}
.tab-item:not(.active):hover { color: #4a4a4a; }

.friend-list { flex: 1; overflow-y: auto; }

/* 分组头部 */
.group-header { 
  display: flex; 
  align-items: center; 
  padding: 10px 16px; 
  cursor: pointer; 
  user-select: none;
  transition: all 0.2s;
}
.group-header:hover { background: #eef0f3; }
.arrow { 
  width: 16px; 
  height: 16px; 
  color: #8a8d93; 
  transition: transform 0.2s; 
  flex-shrink: 0; 
}
.arrow.expanded { transform: rotate(90deg); }
.group-name { flex: 1; font-size: 13px; color: #4a4a4a; margin-left: 6px; font-weight: 500; }
.group-count { font-size: 12px; color: #8a8d93; }

/* 好友项 */
.friend-item { 
  display: flex; 
  align-items: center; 
  gap: 12px; 
  padding: 10px 16px 10px 36px; 
  cursor: pointer; 
  transition: all 0.2s;
  position: relative;
}
.friend-item:hover { background: #eef0f3; }
.friend-item.active { 
  background: linear-gradient(90deg, rgba(18, 183, 245, 0.12) 0%, rgba(18, 183, 245, 0.05) 100%);
}

.friend-avatar { 
  width: 40px; 
  height: 40px; 
  border-radius: 50%; 
  display: flex; 
  align-items: center; 
  justify-content: center; 
  color: #fff; 
  font-size: 15px; 
  font-weight: 600; 
  flex-shrink: 0;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.friend-info { flex: 1; min-width: 0; }
.friend-name { 
  font-size: 14px; 
  color: #1a1a1a; 
  font-weight: 500; 
  margin-bottom: 3px; 
  white-space: nowrap; 
  overflow: hidden; 
  text-overflow: ellipsis; 
}
.friend-sig { 
  display: flex; 
  align-items: center; 
  gap: 6px; 
  font-size: 12px; 
  color: #8a8d93; 
}
.friend-sig span { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

.status-icon { 
  width: 8px; 
  height: 8px; 
  border-radius: 50%; 
  flex-shrink: 0; 
}
.status-icon.online { background: #07c160; box-shadow: 0 0 6px rgba(7, 193, 96, 0.5); }
.status-icon.offline { background: #b0b3b8; }
.status-icon.busy { background: #fa9d3b; box-shadow: 0 0 6px rgba(250, 157, 59, 0.5); }

.empty { 
  text-align: center; 
  padding: 40px 20px; 
  color: #b0b3b8; 
  font-size: 13px; 
}

/* 群聊列表 */
.group-list { flex: 1; overflow-y: auto; }
.create-group-btn { 
  width: calc(100% - 24px); 
  margin: 12px; 
  padding: 10px 16px; 
  border: 2px dashed #12b7f5; 
  border-radius: 10px; 
  background: rgba(18, 183, 245, 0.05); 
  display: flex; 
  align-items: center; 
  justify-content: center; 
  gap: 8px; 
  font-size: 13px; 
  color: #12b7f5; 
  cursor: pointer; 
  transition: all 0.2s;
  font-weight: 500;
}
.create-group-btn:hover { 
  background: rgba(18, 183, 245, 0.1); 
  border-style: solid;
  box-shadow: 0 2px 8px rgba(18, 183, 245, 0.2);
}
.create-group-btn svg { width: 18px; height: 18px; }
.group-avatar { background: linear-gradient(135deg, #6467ef, #5254d8) !important; }
.group-avatar svg { width: 22px; height: 22px; fill: #fff; }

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
