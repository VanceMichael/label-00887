import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/utils/api'

export const useAuthStore = defineStore('auth', () => {
  const user = ref(null)
  const token = ref(localStorage.getItem('admin_token') || null)

  const isLoggedIn = computed(() => !!token.value)

  const setAuth = (userData, tokenValue) => {
    user.value = userData
    token.value = tokenValue
    localStorage.setItem('admin_token', tokenValue)
  }

  const logout = () => {
    user.value = null
    token.value = null
    localStorage.removeItem('admin_token')
  }

  const login = async (username, password) => {
    try {
      const res = await api.post('/auth/login', { username, password })
      if (res.success) {
        if (!res.data.user.is_admin) {
          return { success: false, message: '非管理员账号，无权访问' }
        }
        setAuth(res.data.user, res.data.token)
      }
      return res
    } catch (e) {
      return { success: false, message: e.message || '登录失败' }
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

  const doLogout = async () => {
    try {
      await api.post('/auth/logout')
    } finally {
      logout()
    }
  }

  return {
    user,
    token,
    isLoggedIn,
    login,
    logout: doLogout,
    fetchUser
  }
})
