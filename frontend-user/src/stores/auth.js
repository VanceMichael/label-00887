import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/utils/api'
import { useChatStore } from './chat'

export const useAuthStore = defineStore('auth', () => {
  const user = ref(null)
  const token = ref(localStorage.getItem('token') || null)

  const isLoggedIn = computed(() => !!token.value)

  const setAuth = (userData, tokenValue) => {
    user.value = userData
    token.value = tokenValue
    localStorage.setItem('token', tokenValue)
  }

  const logout = () => {
    user.value = null
    token.value = null
    localStorage.removeItem('token')
  }

  const login = async (username, password) => {
    try {
      const res = await api.post('/auth/login', { username, password })
      if (res.success) {
        if (res.data.user.is_admin) {
          return { success: false, message: '管理员账号请前往管理后台登录' }
        }
        setAuth(res.data.user, res.data.token)
      }
      return res
    } catch (e) {
      return { success: false, message: e.message || '登录失败' }
    }
  }

  const register = async (username, email, password, password_confirmation) => {
    try {
      const res = await api.post('/auth/register', { username, email, password, password_confirmation })
      if (res.success) {
        setAuth(res.data.user, res.data.token)
      }
      return res
    } catch (e) {
      return { success: false, message: e.message || '注册失败' }
    }
  }

  const fetchUser = async () => {
    if (!token.value) return
    try {
      const res = await api.get('/auth/me')
      if (res.success) {
        user.value = res.data
      }
    } catch (e) {
      logout()
    }
  }

  const updateProfile = async (data) => {
    try {
      const formData = new FormData()
      if (data.username) formData.append('username', data.username)
      if (data.email) formData.append('email', data.email)
      if (data.signature !== undefined) formData.append('signature', data.signature || '')
      if (data.gender) formData.append('gender', data.gender)
      if (data.birthday) formData.append('birthday', data.birthday)
      if (data.avatarFile) formData.append('avatar', data.avatarFile)
      
      const res = await api.post('/user/profile', formData, {
        headers: { 'Content-Type': 'multipart/form-data' }
      })
      if (res.success) {
        user.value = { ...user.value, ...res.data }
      }
      return res
    } catch (e) {
      return { success: false, message: e.message || '更新失败' }
    }
  }

  const doLogout = async () => {
    try {
      await api.post('/auth/logout')
    } finally {
      // 清空聊天数据
      const chatStore = useChatStore()
      chatStore.clearAll()
      logout()
    }
  }

  return {
    user,
    token,
    isLoggedIn,
    login,
    register,
    logout: doLogout,
    fetchUser,
    updateProfile
  }
})
