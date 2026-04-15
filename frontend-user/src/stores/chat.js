import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/utils/api'
import wsClient from '@/utils/websocket'

export const useChatStore = defineStore('chat', () => {
  const conversations = ref([])
  const currentConversation = ref(null)
  const messages = ref([])
  const contacts = ref([])
  const friendRequests = ref([])
  const groups = ref([])
  const groupRequests = ref([])
  const loading = ref(false)
  const wsConnected = ref(false)

  // 计算属性：群聊列表
  const groupList = computed(() => conversations.value.filter(c => c.type === 'group'))

  const initWebSocket = () => {
    const token = localStorage.getItem('token')
    if (!token) return

    wsClient.connect(token)

    wsClient.on('auth_success', (data) => {
      wsConnected.value = true
      console.log('[WS] 认证成功', data)
    })

    wsClient.on('new_message', (data) => {
      console.log('[WS] 收到新消息', data)
      const msg = data.data
      const isCurrentConv = currentConversation.value?.id === msg.conversation_id
      
      if (isCurrentConv) {
        const exists = messages.value.some(m => m.id === msg.id)
        if (!exists) {
          messages.value.push(msg)
        }
      }
      
      const conv = conversations.value.find(c => c.id === msg.conversation_id)
      if (conv) {
        conv.latest_message = msg
        conv.updated_at = msg.created_at
        if (!isCurrentConv) {
          conv.unread_count = (conv.unread_count || 0) + 1
        }
        fetchConversations()
      } else {
        // 会话不在列表中（如刚加入的群），先拉取再设置未读
        fetchConversations().then(() => {
          const newConv = conversations.value.find(c => c.id === msg.conversation_id)
          if (newConv && !isCurrentConv) {
            newConv.unread_count = (newConv.unread_count || 0) + 1
          }
        })
      }
    })

    // 监听用户状态变化
    wsClient.on('user_status', (data) => {
      console.log('[WS] 用户状态变化', data)
      const { user_id, status } = data.data
      // 更新联系人列表中的状态
      const contact = contacts.value.find(c => c.id === user_id)
      if (contact) {
        contact.status = status
      }
      // 更新会话列表中的状态
      conversations.value.forEach(conv => {
        if (conv.other_user?.id === user_id) {
          conv.other_user.status = status
        }
      })
    })

    wsClient.on('error', (data) => {
      console.log('[WS] 错误', data)
    })

    // 监听好友请求通知
    wsClient.on('friend_request', () => {
      fetchFriendRequests()
    })

    // 监听群申请通知
    wsClient.on('group_request', () => {
      fetchGroupRequests()
    })
  }

  const disconnectWebSocket = () => {
    wsClient.disconnect()
    wsConnected.value = false
  }

  const fetchConversations = async () => {
    try {
      const res = await api.get('/conversations')
      if (res.success) {
        // 保留本地未读计数
        const unreadMap = {}
        conversations.value.forEach(c => {
          if (c.unread_count) unreadMap[c.id] = c.unread_count
        })
        conversations.value = res.data.map(c => ({
          ...c,
          unread_count: unreadMap[c.id] || c.unread_count || 0
        }))
      }
    } catch (e) {
      console.error('fetchConversations error:', e)
    }
  }

  const fetchContacts = async () => {
    try {
      const res = await api.get('/contacts')
      if (res.success) {
        contacts.value = res.data
      }
    } catch (e) {
      console.error('fetchContacts error:', e)
    }
  }

  const fetchFriendRequests = async () => {
    try {
      const res = await api.get('/friend-requests')
      if (res.success) {
        friendRequests.value = res.data
      }
    } catch (e) {
      console.error('fetchFriendRequests error:', e)
    }
  }

  const fetchMessages = async (conversationId, page = 1) => {
    loading.value = true
    try {
      const res = await api.get(`/messages/conversation/${conversationId}`, {
        params: { page, per_page: 50 }
      })
      if (res.success) {
        if (page === 1) {
          messages.value = res.data.items
        } else {
          messages.value = [...res.data.items, ...messages.value]
        }
        return res.data.pagination
      }
    } finally {
      loading.value = false
    }
  }

  const sendMessage = async (conversationId, content) => {
    try {
      const res = await api.post('/messages', { conversation_id: conversationId, content })
      if (res.success) {
        const exists = messages.value.some(m => m.id === res.data.id)
        if (!exists) {
          messages.value.push(res.data)
        }
        const conv = conversations.value.find(c => c.id === conversationId)
        if (conv) {
          conv.latest_message = res.data
          conv.updated_at = res.data.created_at
        }
        if (wsConnected.value) {
          wsClient.send({ type: 'notify_message', message_id: res.data.id, conversation_id: conversationId })
        }
      }
      return res
    } catch (e) {
      return { success: false, message: e.message || '发送失败' }
    }
  }

  const selectConversation = async (conversation) => {
    currentConversation.value = conversation
    messages.value = []
    // 清除未读计数
    const conv = conversations.value.find(c => c.id === conversation.id)
    if (conv) {
      conv.unread_count = 0
    }
    await fetchMessages(conversation.id)
  }

  const createConversation = async (userId) => {
    try {
      const res = await api.post('/conversations', { user_id: userId })
      if (res.success) {
        await fetchConversations()
        const conv = conversations.value.find(c => c.id === res.data.id)
        if (conv) {
          await selectConversation(conv)
        }
      }
      return res
    } catch (e) {
      return { success: false, message: e.message || '创建会话失败' }
    }
  }

  const sendFriendRequest = async (receiverId) => {
    try {
      const res = await api.post('/friend-requests', { receiver_id: receiverId })
      if (res.success && wsConnected.value) {
        wsClient.send({ type: 'notify_friend_request', receiver_id: receiverId })
      }
      return res
    } catch (e) {
      return { success: false, message: e.message || '发送失败' }
    }
  }

  const acceptFriendRequest = async (requestId) => {
    try {
      const res = await api.put(`/friend-requests/${requestId}/accept`)
      if (res.success) {
        await fetchFriendRequests()
        await fetchContacts()
      }
      return res
    } catch (e) {
      return { success: false, message: e.message || '操作失败' }
    }
  }

  const rejectFriendRequest = async (requestId) => {
    try {
      const res = await api.put(`/friend-requests/${requestId}/reject`)
      if (res.success) {
        await fetchFriendRequests()
      }
      return res
    } catch (e) {
      return { success: false, message: e.message || '操作失败' }
    }
  }

  const removeContact = async (contactId) => {
    try {
      const res = await api.delete(`/contacts/${contactId}`)
      if (res.success) {
        await fetchContacts()
      }
      return res
    } catch (e) {
      return { success: false, message: e.message || '删除失败' }
    }
  }

  const searchUsers = async (keyword) => {
    try {
      const res = await api.get('/users/search', { params: { keyword } })
      return res.success ? res.data : []
    } catch (e) {
      return []
    }
  }

  // 搜索群聊
  const searchGroups = async (keyword) => {
    try {
      const res = await api.get('/groups/search', { params: { keyword } })
      return res.success ? res.data : []
    } catch (e) {
      return []
    }
  }

  // 综合搜索（用户+群聊）
  const searchAll = async (keyword, type = 'all') => {
    try {
      if (type === 'user') {
        return await searchUsers(keyword)
      } else if (type === 'group') {
        return await searchGroups(keyword)
      } else {
        const [users, groups] = await Promise.all([
          searchUsers(keyword),
          searchGroups(keyword)
        ])
        return [...users.map(u => ({ ...u, type: 'user' })), ...groups]
      }
    } catch (e) {
      return []
    }
  }

  // 加入群聊（申请）
  const joinGroup = async (groupId, message = '') => {
    try {
      const res = await api.post(`/groups/${groupId}/join`, { message })
      if (res.success && wsConnected.value) {
        wsClient.send({ type: 'notify_group_request', group_id: groupId })
      }
      return res
    } catch (e) {
      return { success: false, message: e.message || '申请失败' }
    }
  }

  // 获取群申请列表
  const fetchGroupRequests = async () => {
    try {
      const res = await api.get('/groups/requests')
      if (res.success) {
        groupRequests.value = res.data
      }
    } catch (e) {
      console.error('fetchGroupRequests error:', e)
    }
  }

  // 同意群申请
  const acceptGroupRequest = async (requestId) => {
    try {
      const res = await api.put(`/groups/requests/${requestId}/accept`)
      if (res.success) {
        await fetchGroupRequests()
        await fetchConversations()
      }
      return res
    } catch (e) {
      return { success: false, message: e.message || '操作失败' }
    }
  }

  // 拒绝群申请
  const rejectGroupRequest = async (requestId) => {
    try {
      const res = await api.put(`/groups/requests/${requestId}/reject`)
      if (res.success) {
        await fetchGroupRequests()
      }
      return res
    } catch (e) {
      return { success: false, message: e.message || '操作失败' }
    }
  }

  const addMessage = (message) => {
    if (currentConversation.value?.id === message.conversation_id) {
      messages.value.push(message)
    }
    const conv = conversations.value.find(c => c.id === message.conversation_id)
    if (conv) {
      conv.latest_message = message
      conv.updated_at = message.created_at
    }
  }

  // 清空所有数据（登出时调用）
  const clearAll = () => {
    conversations.value = []
    currentConversation.value = null
    messages.value = []
    contacts.value = []
    friendRequests.value = []
    groups.value = []
    groupRequests.value = []
    disconnectWebSocket()
  }

  // 创建群聊
  const createGroup = async (name, memberIds) => {
    try {
      const res = await api.post('/groups', { name, member_ids: memberIds })
      if (res.success) {
        await fetchConversations()
        const conv = conversations.value.find(c => c.id === res.data.id)
        if (conv) {
          await selectConversation(conv)
        }
      }
      return res
    } catch (e) {
      return { success: false, message: e.message || '创建群聊失败' }
    }
  }

  // 退出群聊
  const leaveGroup = async (groupId) => {
    try {
      const res = await api.post(`/groups/${groupId}/leave`)
      if (res.success) {
        if (currentConversation.value?.id === groupId) {
          currentConversation.value = null
          messages.value = []
        }
      }
      return res
    } catch (e) {
      return { success: false, message: e.message || '退出群聊失败' }
    }
  }

  // 解散群聊
  const dissolveGroup = async (groupId) => {
    try {
      const res = await api.delete(`/groups/${groupId}`)
      if (res.success) {
        await fetchConversations()
        if (currentConversation.value?.id === groupId) {
          currentConversation.value = null
          messages.value = []
        }
      }
      return res
    } catch (e) {
      return { success: false, message: e.message || '解散群聊失败' }
    }
  }

  return {
    conversations,
    currentConversation,
    messages,
    contacts,
    friendRequests,
    groups,
    groupRequests,
    groupList,
    loading,
    wsConnected,
    initWebSocket,
    disconnectWebSocket,
    fetchConversations,
    fetchContacts,
    fetchFriendRequests,
    fetchMessages,
    sendMessage,
    selectConversation,
    createConversation,
    createGroup,
    leaveGroup,
    dissolveGroup,
    clearAll,
    sendFriendRequest,
    acceptFriendRequest,
    rejectFriendRequest,
    removeContact,
    searchUsers,
    searchGroups,
    searchAll,
    joinGroup,
    fetchGroupRequests,
    acceptGroupRequest,
    rejectGroupRequest,
    addMessage
  }
})
