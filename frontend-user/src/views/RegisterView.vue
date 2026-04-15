<template>
  <div class="login-page">
    <StarBackground />
    <div class="login-box">
      <div class="login-logo">
        <div class="logo-icon">
          <svg viewBox="0 0 24 24"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z" fill="currentColor"/></svg>
        </div>
        <h1>IM Chat</h1>
        <p class="logo-desc">创建账号</p>
      </div>
      
      <form @submit.prevent="handleRegister" class="login-form">
        <div class="form-field">
          <div class="field-input">
            <svg class="field-icon" viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z" fill="currentColor"/></svg>
            <input v-model="form.username" type="text" placeholder="用户名" required />
          </div>
        </div>
        
        <div class="form-field">
          <div class="field-input">
            <svg class="field-icon" viewBox="0 0 24 24"><path d="M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z" fill="currentColor"/></svg>
            <input v-model="form.email" type="email" placeholder="邮箱" required />
          </div>
        </div>
        
        <div class="form-field">
          <div class="field-input">
            <svg class="field-icon" viewBox="0 0 24 24"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z" fill="currentColor"/></svg>
            <input v-model="form.password" :type="showPwd ? 'text' : 'password'" placeholder="密码" required />
            <button type="button" class="pwd-toggle" @click="showPwd = !showPwd">
              <svg v-if="showPwd" viewBox="0 0 24 24"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z" fill="currentColor"/></svg>
              <svg v-else viewBox="0 0 24 24"><path d="M12 7c2.76 0 5 2.24 5 5 0 .65-.13 1.26-.36 1.83l2.92 2.92c1.51-1.26 2.7-2.89 3.43-4.75-1.73-4.39-6-7.5-11-7.5-1.4 0-2.74.25-3.98.7l2.16 2.16C10.74 7.13 11.35 7 12 7zM2 4.27l2.28 2.28.46.46C3.08 8.3 1.78 10.02 1 12c1.73 4.39 6 7.5 11 7.5 1.55 0 3.03-.3 4.38-.84l.42.42L19.73 22 21 20.73 3.27 3 2 4.27zM7.53 9.8l1.55 1.55c-.05.21-.08.43-.08.65 0 1.66 1.34 3 3 3 .22 0 .44-.03.65-.08l1.55 1.55c-.67.33-1.41.53-2.2.53-2.76 0-5-2.24-5-5 0-.79.2-1.53.53-2.2zm4.31-.78l3.15 3.15.02-.16c0-1.66-1.34-3-3-3l-.17.01z" fill="currentColor"/></svg>
            </button>
          </div>
        </div>
        
        <div class="form-field">
          <div class="field-input">
            <svg class="field-icon" viewBox="0 0 24 24"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z" fill="currentColor"/></svg>
            <input v-model="form.password_confirmation" :type="showPwd ? 'text' : 'password'" placeholder="确认密码" required />
          </div>
        </div>
        
        <button type="submit" class="login-btn" :disabled="loading">
          <span v-if="loading" class="btn-loading"></span>
          <span v-else>注 册</span>
        </button>
      </form>
      
      <div class="login-footer">
        <span>已有账号？</span>
        <router-link to="/login">立即登录</router-link>
      </div>
    </div>
    
    <div class="login-bg">
      <div class="bg-circle c1"></div>
      <div class="bg-circle c2"></div>
      <div class="bg-circle c3"></div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/useToast'
import StarBackground from '@/components/common/StarBackground.vue'

const router = useRouter()
const authStore = useAuthStore()
const { showToast } = useToast()

const loading = ref(false)
const showPwd = ref(false)
const form = reactive({
  username: '',
  email: '',
  password: '',
  password_confirmation: ''
})

const handleRegister = async () => {
  if (form.password !== form.password_confirmation) {
    showToast('两次密码输入不一致', 'error')
    return
  }
  loading.value = true
  try {
    const res = await authStore.register(form.username, form.email, form.password, form.password_confirmation)
    if (res.success) {
      showToast('注册成功')
      router.push('/')
    } else {
      showToast(res.message || '注册失败', 'error')
    }
  } catch (e) {
    showToast(e.message || '注册失败', 'error')
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
.login-page {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
  position: relative;
  overflow: hidden;
}

.login-bg {
  display: none;
}

.bg-circle {
  display: none;
}

.c1 { width: 400px; height: 400px; top: -100px; right: -100px; }
.c2 { width: 300px; height: 300px; bottom: -80px; left: -80px; }
.c3 { width: 200px; height: 200px; top: 50%; left: 10%; transform: translateY(-50%); }

.login-box {
  width: 380px;
  background: #fff;
  border-radius: 16px;
  padding: 36px;
  box-shadow: 0 20px 60px rgba(0,0,0,0.15);
  position: relative;
  z-index: 1;
}

.login-logo {
  text-align: center;
  margin-bottom: 28px;
}

.logo-icon {
  width: 56px;
  height: 56px;
  margin: 0 auto 12px;
  background: linear-gradient(135deg, #12b7f5 0%, #0095d9 100%);
  border-radius: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
}

.logo-icon svg { width: 32px; height: 32px; }

.login-logo h1 {
  font-size: 24px;
  font-weight: 600;
  color: var(--text-primary);
  margin-bottom: 4px;
}

.logo-desc {
  font-size: 14px;
  color: var(--text-secondary);
}

.login-form {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.form-field { position: relative; }

.field-input {
  display: flex;
  align-items: center;
  height: 46px;
  padding: 0 14px;
  background: var(--bg-page);
  border: 1px solid transparent;
  border-radius: 10px;
  transition: all 0.2s;
}

.field-input:focus-within {
  background: #fff;
  border-color: var(--qq-blue);
  box-shadow: 0 0 0 3px rgba(18, 183, 245, 0.12);
}

.field-icon {
  width: 20px;
  height: 20px;
  color: var(--text-placeholder);
  flex-shrink: 0;
  margin-right: 10px;
}

.field-input input {
  flex: 1;
  height: 100%;
  border: none;
  background: transparent;
  font-size: 14px;
  color: var(--text-primary);
}

.field-input input::placeholder { color: var(--text-placeholder); }

.pwd-toggle {
  width: 24px;
  height: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: transparent;
  color: var(--text-placeholder);
  margin-left: 8px;
  transition: color 0.15s;
}

.pwd-toggle:hover { color: var(--text-secondary); }
.pwd-toggle svg { width: 20px; height: 20px; }

.login-btn {
  height: 46px;
  background: linear-gradient(135deg, #12b7f5 0%, #0095d9 100%);
  color: #fff;
  border-radius: 10px;
  font-size: 16px;
  font-weight: 500;
  margin-top: 8px;
  transition: all 0.2s;
  display: flex;
  align-items: center;
  justify-content: center;
}

.login-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 8px 24px rgba(18, 183, 245, 0.35);
}

.login-btn:active:not(:disabled) { transform: translateY(0); }
.login-btn:disabled { opacity: 0.7; cursor: not-allowed; }

.btn-loading {
  width: 20px;
  height: 20px;
  border: 2px solid rgba(255,255,255,0.3);
  border-top-color: #fff;
  border-radius: 50%;
  animation: spin 0.7s linear infinite;
}

@keyframes spin { to { transform: rotate(360deg); } }

.login-footer {
  text-align: center;
  margin-top: 24px;
  font-size: 14px;
  color: var(--text-secondary);
}

.login-footer a {
  color: var(--qq-blue);
  font-weight: 500;
  margin-left: 4px;
}

.login-footer a:hover { text-decoration: underline; }
</style>
