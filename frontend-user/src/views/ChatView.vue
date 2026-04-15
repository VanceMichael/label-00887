<template>
  <div class="qq-wrapper">
    <StarBackground />
    <div class="qq-window">
      <header class="window-header">
        <div class="header-left" @mouseenter="showUserCard" @mouseleave="hideUserCard">
          <div :class="['user-avatar', getAvatarColor(authStore.user?.id)]">{{ authStore.user?.username?.charAt(0)?.toUpperCase() }}</div>
          <span class="user-name">{{ authStore.user?.username }}</span>
        </div>
        <div class="header-right">
          <button class="win-btn close" @click="handleLogout">×</button>
        </div>
      </header>

      <div class="window-body">
        <aside class="nav-sidebar">
          <div :class="['nav-icon', { active: activeTab === 'chat' }]" @click="activeTab = 'chat'">
            <svg viewBox="0 0 24 24"><path fill="currentColor" d="M20 2H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h14l4 4V4c0-1.1-.9-2-2-2zm-2 12H6v-2h12v2zm0-3H6V9h12v2zm0-3H6V6h12v2z"/></svg>
            <span v-if="totalUnread > 0 && activeTab !== 'chat'" class="nav-badge">{{ totalUnread > 99 ? '99+' : totalUnread }}</span>
          </div>
          <div :class="['nav-icon', { active: activeTab === 'contacts' }]" @click="activeTab = 'contacts'">
            <svg viewBox="0 0 24 24"><path fill="currentColor" d="M15 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm-9-2V7H4v3H1v2h3v3h2v-3h3v-2H6zm9 4c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
          </div>
          <div class="nav-spacer"></div>
          <div class="nav-icon" @click="showSearchModal = true">
            <svg viewBox="0 0 24 24"><path fill="currentColor" d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm5 11h-4v4h-2v-4H7v-2h4V7h2v4h4v2z"/></svg>
          </div>
          <div class="nav-icon" @click="showToast('功能开发中')">
            <svg viewBox="0 0 24 24"><path fill="currentColor" d="M4 6h16v2H4zm0 5h16v2H4zm0 5h16v2H4z"/></svg>
          </div>
        </aside>

        <section class="list-panel">
          <div class="search-box">
            <svg viewBox="0 0 24 24"><path fill="currentColor" d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
            <input v-model="searchText" placeholder="搜索" />
            <span class="search-add" @click="showSearchModal = true">+</span>
          </div>

          <ConversationList
            v-if="activeTab === 'chat'"
            :conversations="filteredConversations"
            :current-id="chatStore.currentConversation?.id"
            @select="selectConversation"
          />

          <ContactList
            v-else
            :contacts="chatStore.contacts"
            :friend-requests="chatStore.friendRequests"
            :groups="chatStore.groupList"
            :group-requests="chatStore.groupRequests"
            :selected-id="selectedContact?.id"
            :selected-group-id="selectedGroup?.id"
            :search-text="searchText"
            @select="selectContact"
            @select-group="selectGroup"
            @open-manager="showManagerModal = true"
            @show-notify="handleShowNotify"
            @create-group="showCreateGroupModal = true"
            @send-message="handleContactSendMessage"
          />
        </section>

        <main class="main-area">
          <ChatPanel
            v-if="activeTab === 'chat' && chatStore.currentConversation"
            ref="chatPanelRef"
            :conversation="chatStore.currentConversation"
            :messages="chatStore.messages"
            :current-user-id="authStore.user?.id"
            :loading="loading.send"
            @send="sendMessage"
            @toast="showToast"
            @leave-group="handleLeaveGroup"
            @dissolve-group="handleDissolveGroup"
          />

          <FriendNotifyPanel
            v-else-if="activeTab === 'contacts' && activeNotify === 'friend'"
            :requests="chatStore.friendRequests"
            :loading-accept="loading.accept"
            :loading-reject="loading.rejectFriend"
            @accept="handleAccept"
            @reject="handleRejectFriend"
          />

          <GroupNotifyPanel
            v-else-if="activeTab === 'contacts' && activeNotify === 'group'"
            :requests="chatStore.groupRequests"
            :loading-accept="loading.acceptGroup"
            :loading-reject="loading.rejectGroup"
            @accept="handleAcceptGroup"
            @reject="handleRejectGroup"
          />

          <ContactProfile
            v-else-if="activeTab === 'contacts' && selectedContact"
            :contact="selectedContact"
            @start-chat="startChatWithContact"
            @toast="showToast"
          />

          <div v-else class="empty-main">
            <svg class="penguin" viewBox="0 0 100 100">
              <ellipse cx="50" cy="70" rx="30" ry="25" fill="#e0e0e0"/>
              <ellipse cx="50" cy="45" rx="25" ry="22" fill="#e0e0e0"/>
              <circle cx="42" cy="42" r="4" fill="#999"/>
              <circle cx="58" cy="42" r="4" fill="#999"/>
              <ellipse cx="50" cy="52" rx="6" ry="4" fill="#f5a623"/>
            </svg>
          </div>
        </main>
      </div>
    </div>

    <SearchModal
      v-if="showSearchModal"
      ref="searchModalRef"
      :search-fn="chatStore.searchAll"
      :loading-id="loading.add"
      :loading-group-id="loading.joinGroup"
      @close="showSearchModal = false"
      @add-user="addFriend"
      @join-group="handleJoinGroup"
    />

    <FriendManagerModal
      v-if="showManagerModal"
      ref="managerModalRef"
      :contacts="chatStore.contacts"
      @close="showManagerModal = false"
      @delete="handleDeleteRequest"
      @toast="showToast"
    />

    <ConfirmModal
      v-if="showConfirmModal"
      :message="`确定要删除选中的 ${pendingDeleteIds.length} 个好友吗？`"
      :loading="loading.delete"
      confirm-text="确定"
      confirm-loading-text="删除中..."
      @confirm="doDeleteFriends"
      @cancel="showConfirmModal = false"
    />

    <UserProfileCard
      v-if="hoverUser"
      :user="hoverUser"
      :position="cardPosition"
      @mouseenter="keepCard"
      @mouseleave="hideUserCard"
      @send-message="handleSendMessage"
    />

    <EditProfileModal
      v-if="showEditModal"
      :user="authStore.user"
      :loading="loading.editProfile"
      @close="showEditModal = false"
      @save="saveProfile"
    />

    <CreateGroupModal
      v-if="showCreateGroupModal"
      ref="createGroupModalRef"
      :contacts="chatStore.contacts"
      :loading="loading.createGroup"
      @close="showCreateGroupModal = false"
      @create="handleCreateGroup"
    />
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useChatStore } from '@/stores/chat'
import { useToast } from '@/composables/useToast'
import StarBackground from '@/components/common/StarBackground.vue'
import ConversationList from '@/components/chat/ConversationList.vue'
import ContactList from '@/components/chat/ContactList.vue'
import ChatPanel from '@/components/chat/ChatPanel.vue'
import ContactProfile from '@/components/chat/ContactProfile.vue'
import SearchModal from '@/components/modals/SearchModal.vue'
import FriendManagerModal from '@/components/modals/FriendManagerModal.vue'
import FriendNotifyPanel from '@/components/chat/FriendNotifyPanel.vue'
import GroupNotifyPanel from '@/components/chat/GroupNotifyPanel.vue'
import ConfirmModal from '@/components/modals/ConfirmModal.vue'
import EditProfileModal from '@/components/modals/EditProfileModal.vue'
import UserProfileCard from '@/components/common/UserProfileCard.vue'
import CreateGroupModal from '@/components/modals/CreateGroupModal.vue'

const router = useRouter()
const authStore = useAuthStore()
const chatStore = useChatStore()
const { showToast } = useToast()

const activeTab = ref('chat')
const searchText = ref('')
const selectedContact = ref(null)
const selectedGroup = ref(null)
const showSearchModal = ref(false)
const showManagerModal = ref(false)
const showConfirmModal = ref(false)
const showEditModal = ref(false)
const showCreateGroupModal = ref(false)
const activeNotify = ref(null)
const pendingDeleteIds = ref([])
const loading = ref({ accept: null, add: null, delete: false, send: false, editProfile: false, createGroup: false, joinGroup: null, acceptGroup: null, rejectGroup: null, rejectFriend: null })

const chatPanelRef = ref(null)
const searchModalRef = ref(null)
const managerModalRef = ref(null)
const createGroupModalRef = ref(null)
const hoverUser = ref(null)
const cardPosition = ref({ x: 0, y: 0 })
let hoverTimer = null
let hideTimer = null

const getAvatarColor = (id) => `c${(id || 0) % 8}`

const totalUnread = computed(() => chatStore.conversations.reduce((sum, c) => sum + (c.unread_count || 0), 0))

const filteredConversations = computed(() => {
  if (!searchText.value) return chatStore.conversations
  return chatStore.conversations.filter(c =>
    (c.name || c.other_user?.username || '').toLowerCase().includes(searchText.value.toLowerCase())
  )
})

onMounted(async () => {
  await authStore.fetchUser()
  await Promise.all([
    chatStore.fetchConversations(),
    chatStore.fetchContacts(),
    chatStore.fetchFriendRequests(),
    chatStore.fetchGroupRequests()
  ])
  chatStore.initWebSocket()
})

onUnmounted(() => chatStore.disconnectWebSocket())

const selectConversation = (conv) => {
  chatStore.selectConversation(conv)
  selectedContact.value = null
}

const selectContact = (c) => {
  selectedContact.value = c
  selectedGroup.value = null
  activeNotify.value = null
  chatStore.currentConversation = null
}

const selectGroup = async (g) => {
  selectedGroup.value = g
  selectedContact.value = null
  activeNotify.value = null
  await chatStore.selectConversation(g)
  activeTab.value = 'chat'
}

const handleShowNotify = (type) => {
  activeNotify.value = type
  selectedContact.value = null
  selectedGroup.value = null
  chatStore.currentConversation = null
}

const startChatWithContact = async () => {
  if (!selectedContact.value) return
  await chatStore.createConversation(selectedContact.value.id)
  activeTab.value = 'chat'
  selectedContact.value = null
}

const handleLogout = async () => {
  await authStore.logout()
  router.push('/login')
}

const sendMessage = async (content) => {
  if (loading.value.send) return
  loading.value.send = true
  try {
    const result = await chatStore.sendMessage(chatStore.currentConversation.id, content)
    if (result && result.success === false) {
      showToast(result.message || '发送失败', 'error')
    } else {
      chatPanelRef.value?.clearInput()
    }
  } catch (e) {
    showToast(e.message || '发送失败', 'error')
  } finally {
    loading.value.send = false
  }
}

const handleAccept = async (id) => {
  loading.value.accept = id
  try {
    const r = await chatStore.acceptFriendRequest(id)
    if (r.success) showToast('已添加好友')
    else showToast(r.message || '操作失败', 'error')
  } catch (e) {
    showToast(e.message || '操作失败', 'error')
  } finally {
    loading.value.accept = null
  }
}

const handleRejectFriend = async (id) => {
  if (loading.value.rejectFriend === id) return
  loading.value.rejectFriend = id
  try {
    const r = await chatStore.rejectFriendRequest(id)
    if (r.success) showToast('已拒绝')
    else showToast(r.message || '操作失败', 'error')
  } catch (e) {
    showToast(e.message || '操作失败', 'error')
  } finally {
    loading.value.rejectFriend = null
  }
}

const addFriend = async (id) => {
  if (loading.value.add === id) return
  loading.value.add = id
  try {
    const r = await chatStore.sendFriendRequest(id)
    if (r.success) {
      showToast('好友请求已发送')
      showSearchModal.value = false
      searchModalRef.value?.reset()
    } else {
      showToast(r.message || '发送失败', 'error')
    }
  } catch (e) {
    showToast(e.message || '发送失败', 'error')
  } finally {
    loading.value.add = null
  }
}

const handleJoinGroup = async (groupId) => {
  if (loading.value.joinGroup === groupId) return
  loading.value.joinGroup = groupId
  try {
    const r = await chatStore.joinGroup(groupId)
    if (r.success) {
      showToast(r.message || '申请已提交')
      showSearchModal.value = false
      searchModalRef.value?.reset()
    } else {
      showToast(r.message || '申请失败', 'error')
    }
  } catch (e) {
    showToast(e.message || '申请失败', 'error')
  } finally {
    loading.value.joinGroup = null
  }
}

const handleAcceptGroup = async (requestId) => {
  if (loading.value.acceptGroup === requestId) return
  loading.value.acceptGroup = requestId
  try {
    const r = await chatStore.acceptGroupRequest(requestId)
    if (r.success) {
      showToast('已同意申请')
    } else {
      showToast(r.message || '操作失败', 'error')
    }
  } catch (e) {
    showToast(e.message || '操作失败', 'error')
  } finally {
    loading.value.acceptGroup = null
  }
}

const handleRejectGroup = async (requestId) => {
  if (loading.value.rejectGroup === requestId) return
  loading.value.rejectGroup = requestId
  try {
    const r = await chatStore.rejectGroupRequest(requestId)
    if (r.success) {
      showToast('已拒绝申请')
    } else {
      showToast(r.message || '操作失败', 'error')
    }
  } catch (e) {
    showToast(e.message || '操作失败', 'error')
  } finally {
    loading.value.rejectGroup = null
  }
}

const handleDeleteRequest = (ids) => {
  pendingDeleteIds.value = ids
  showConfirmModal.value = true
}

const doDeleteFriends = async () => {
  loading.value.delete = true
  try {
    for (const id of pendingDeleteIds.value) {
      await chatStore.removeContact(id)
    }
    managerModalRef.value?.clearSelection()
    showToast('删除成功')
  } catch (e) {
    showToast(e.message || '删除失败', 'error')
  } finally {
    loading.value.delete = false
    showConfirmModal.value = false
    pendingDeleteIds.value = []
  }
}

const showUserCard = (e) => {
  clearTimeout(hideTimer)
  clearTimeout(hoverTimer)
  hoverTimer = setTimeout(() => {
    const rect = e.target.closest('.header-left').getBoundingClientRect()
    cardPosition.value = { x: rect.left, y: rect.bottom + 8 }
    hoverUser.value = authStore.user
  }, 400)
}

const hideUserCard = () => {
  clearTimeout(hoverTimer)
  hideTimer = setTimeout(() => { hoverUser.value = null }, 200)
}

const keepCard = () => {
  clearTimeout(hideTimer)
}

const handleEditProfile = () => {
  hoverUser.value = null
  showEditModal.value = true
}

const handleSendMessage = async () => {
  if (!hoverUser.value) return
  const userId = hoverUser.value.id
  hoverUser.value = null
  await chatStore.createConversation(userId)
  activeTab.value = 'chat'
  selectedContact.value = null
  activeNotify.value = null
}

// 从联系人列表浮窗点击发消息
const handleContactSendMessage = async (user) => {
  if (!user) return
  await chatStore.createConversation(user.id)
  activeTab.value = 'chat'
  selectedContact.value = null
  selectedGroup.value = null
  activeNotify.value = null
}

const saveProfile = async (data) => {
  loading.value.editProfile = true
  try {
    const r = await authStore.updateProfile(data)
    if (r.success) {
      showToast('资料更新成功')
      showEditModal.value = false
    } else {
      showToast(r.message || '更新失败', 'error')
    }
  } catch (e) {
    showToast(e.message || '更新失败', 'error')
  } finally {
    loading.value.editProfile = false
  }
}

const handleCreateGroup = async ({ name, memberIds }) => {
  loading.value.createGroup = true
  try {
    const r = await chatStore.createGroup(name, memberIds)
    if (r.success) {
      showToast('群聊创建成功')
      showCreateGroupModal.value = false
      createGroupModalRef.value?.reset()
      activeTab.value = 'chat'
    } else {
      showToast(r.message || '创建失败', 'error')
    }
  } catch (e) {
    showToast(e.message || '创建失败', 'error')
  } finally {
    loading.value.createGroup = false
  }
}

const handleLeaveGroup = async (groupId) => {
  try {
    const r = await chatStore.leaveGroup(groupId)
    if (r.success) {
      showToast('已退出群聊')
    } else {
      showToast(r.message || '退出失败', 'error')
    }
  } catch (e) {
    showToast(e.message || '退出失败', 'error')
  }
}

const handleDissolveGroup = async (groupId) => {
  try {
    const r = await chatStore.dissolveGroup(groupId)
    if (r.success) {
      showToast('群聊已解散')
    } else {
      showToast(r.message || '解散失败', 'error')
    }
  } catch (e) {
    showToast(e.message || '解散失败', 'error')
  }
}
</script>

<style scoped>
* { box-sizing: border-box; margin: 0; padding: 0; }

/* 整体容器 - 深色科技感背景 */
.qq-wrapper { 
  width: 100vw; 
  height: 100vh; 
  display: flex; 
  align-items: center; 
  justify-content: center; 
  background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%); 
  overflow: hidden; 
  position: relative; 
}

/* 主窗口 - QQ风格圆角窗口 */
.qq-window { 
  width: 880px; 
  height: 580px; 
  background: #ebeef5; 
  border-radius: 12px; 
  box-shadow: 0 25px 80px rgba(0,0,0,0.4), 0 0 0 1px rgba(255,255,255,0.1); 
  overflow: hidden; 
  display: flex; 
  flex-direction: column; 
  position: relative; 
  z-index: 10; 
}

/* 标题栏 - 毛玻璃效果 */
.window-header { 
  height: 32px; 
  background: linear-gradient(180deg, #f0f2f5 0%, #e8eaed 100%);
  display: flex; 
  align-items: center; 
  justify-content: space-between; 
  padding: 0 6px; 
  border-bottom: 1px solid #d9dce1;
  -webkit-app-region: drag;
}

.header-left { 
  display: flex; 
  align-items: center; 
  gap: 6px; 
  cursor: pointer; 
  padding: 3px 6px; 
  border-radius: 4px; 
  transition: all 0.2s;
  -webkit-app-region: no-drag;
}
.header-left:hover { background: rgba(0,0,0,0.05); }

.user-avatar { 
  width: 22px; 
  height: 22px; 
  border-radius: 50%; 
  display: flex; 
  align-items: center; 
  justify-content: center; 
  color: #fff; 
  font-size: 10px; 
  font-weight: 600;
  box-shadow: 0 2px 6px rgba(0,0,0,0.15);
}

.user-name { 
  font-size: 12px; 
  color: #333; 
  font-weight: 500;
}

.header-right { display: flex; gap: 2px; -webkit-app-region: no-drag; }

.win-btn { 
  width: 36px; 
  height: 32px; 
  border: none; 
  background: transparent; 
  color: #666; 
  font-size: 14px; 
  cursor: pointer; 
  display: flex; 
  align-items: center; 
  justify-content: center;
  transition: all 0.15s;
}
.win-btn:hover { background: rgba(0,0,0,0.06); }
.win-btn.close:hover { background: #e81123; color: #fff; }

/* 主体区域 */
.window-body { flex: 1; display: flex; overflow: hidden; }

/* 左侧导航栏 - QQ深色侧边栏 */
.nav-sidebar { 
  width: 48px; 
  background: linear-gradient(180deg, #2e3238 0%, #25282e 100%);
  display: flex; 
  flex-direction: column; 
  align-items: center; 
  padding: 12px 0;
}

.nav-icon { 
  width: 32px; 
  height: 32px; 
  display: flex; 
  align-items: center; 
  justify-content: center; 
  border-radius: 8px; 
  cursor: pointer; 
  color: rgba(255,255,255,0.5); 
  margin-bottom: 6px; 
  transition: all 0.2s;
  position: relative;
}
.nav-icon:hover { 
  background: rgba(255,255,255,0.08); 
  color: rgba(255,255,255,0.8); 
}
.nav-icon.active { 
  color: #12b7f5; 
  background: rgba(18, 183, 245, 0.15);
}
.nav-icon.active::before {
  content: '';
  position: absolute;
  left: 0;
  top: 50%;
  transform: translateY(-50%);
  width: 3px;
  height: 18px;
  background: #12b7f5;
  border-radius: 0 2px 2px 0;
}
.nav-icon svg { width: 18px; height: 18px; }
.nav-spacer { flex: 1; }

.nav-badge {
  position: absolute;
  top: 2px;
  right: 2px;
  min-width: 14px;
  height: 14px;
  padding: 0 4px;
  background: linear-gradient(135deg, #ff6b6b, #fa5151);
  color: #fff;
  font-size: 9px;
  font-weight: 600;
  border-radius: 7px;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 1px 4px rgba(250, 81, 81, 0.4);
}

/* 列表面板 */
.list-panel { 
  width: 220px; 
  background: #f7f8fa; 
  border-right: 1px solid #e4e6eb; 
  display: flex; 
  flex-direction: column; 
}

/* 搜索框 - 现代圆角设计 */
.search-box { 
  display: flex; 
  align-items: center; 
  gap: 6px; 
  margin: 10px; 
  padding: 6px 10px; 
  background: #fff;
  border: 1px solid #e4e6eb;
  border-radius: 16px;
  transition: all 0.2s;
}
.search-box:focus-within {
  border-color: #12b7f5;
  box-shadow: 0 0 0 2px rgba(18, 183, 245, 0.1);
}
.search-box svg { width: 14px; height: 14px; color: #b0b3b8; flex-shrink: 0; }
.search-box input { 
  flex: 1; 
  border: none; 
  background: transparent; 
  font-size: 12px; 
  outline: none; 
  color: #333; 
}
.search-box input::placeholder { color: #b0b3b8; }
.search-add { 
  width: 18px;
  height: 18px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #b0b3b8; 
  font-size: 16px; 
  cursor: pointer; 
  line-height: 1;
  border-radius: 50%;
  transition: all 0.2s;
}
.search-add:hover { color: #12b7f5; background: rgba(18, 183, 245, 0.1); }

/* 主内容区 */
.main-area { 
  flex: 1; 
  background: #f0f2f5; 
  display: flex; 
  flex-direction: column; 
}

/* 空状态 */
.empty-main { 
  flex: 1; 
  display: flex; 
  flex-direction: column;
  align-items: center; 
  justify-content: center; 
  background: #f0f2f5;
  gap: 12px;
}
.penguin { width: 80px; height: 80px; opacity: 0.25; }
.penguin { width: 100px; height: 100px; opacity: 0.25; }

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
