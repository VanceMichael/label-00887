<template>
  <div class="dashboard">
    <h2 class="page-title">仪表盘</h2>
    <div class="stats-grid">
      <div class="stat-card card">
        <div class="stat-icon users">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
            <circle cx="9" cy="7" r="4"></circle>
          </svg>
        </div>
        <div class="stat-info">
          <div class="stat-value">{{ stats.totalUsers }}</div>
          <div class="stat-label">总用户数</div>
        </div>
      </div>
      <div class="stat-card card">
        <div class="stat-icon online">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10"></circle>
            <polyline points="12 6 12 12 16 14"></polyline>
          </svg>
        </div>
        <div class="stat-info">
          <div class="stat-value">{{ stats.onlineUsers }}</div>
          <div class="stat-label">在线用户</div>
        </div>
      </div>
      <div class="stat-card card">
        <div class="stat-icon messages">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
          </svg>
        </div>
        <div class="stat-info">
          <div class="stat-value">{{ stats.totalMessages }}</div>
          <div class="stat-label">消息总数</div>
        </div>
      </div>
      <div class="stat-card card">
        <div class="stat-icon today">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
            <line x1="16" y1="2" x2="16" y2="6"></line>
            <line x1="8" y1="2" x2="8" y2="6"></line>
            <line x1="3" y1="10" x2="21" y2="10"></line>
          </svg>
        </div>
        <div class="stat-info">
          <div class="stat-value">{{ stats.todayMessages }}</div>
          <div class="stat-label">今日消息</div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '@/utils/api'

const stats = ref({
  totalUsers: 0,
  onlineUsers: 0,
  totalMessages: 0,
  todayMessages: 0
})

onMounted(async () => {
  try {
    const res = await api.get('/admin/dashboard')
    if (res.success) {
      stats.value.totalUsers = res.data.total_users
      stats.value.onlineUsers = res.data.online_users
      stats.value.totalMessages = res.data.total_messages
      stats.value.todayMessages = res.data.today_messages
    }
  } catch (e) {}
})
</script>

<style scoped>
.page-title {
  font-size: 20px;
  margin-bottom: 24px;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
  gap: 24px;
}

.stat-card {
  padding: 24px;
  display: flex;
  align-items: center;
  gap: 20px;
}

.stat-icon {
  width: 56px;
  height: 56px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.stat-icon.users {
  background-color: #e6f7ff;
  color: var(--primary-color);
}

.stat-icon.online {
  background-color: #f6ffed;
  color: var(--success-color);
}

.stat-icon.messages {
  background-color: #fff7e6;
  color: var(--warning-color);
}

.stat-icon.today {
  background-color: #f9f0ff;
  color: #722ed1;
}

.stat-value {
  font-size: 28px;
  font-weight: 600;
  color: var(--text-color);
}

.stat-label {
  font-size: 14px;
  color: var(--text-secondary);
  margin-top: 4px;
}
</style>
