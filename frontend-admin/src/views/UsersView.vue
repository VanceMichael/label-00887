<template>
  <div class="users-page">
    <h2 class="page-title">用户管理</h2>
    
    <div class="filter-bar card">
      <input 
        v-model="filters.keyword" 
        type="text" 
        class="input" 
        placeholder="搜索用户名或邮箱"
        style="width: 200px"
        @keyup.enter="fetchUsers"
      />
      <select v-model="filters.status" class="select" @change="fetchUsers">
        <option value="">全部状态</option>
        <option value="online">在线</option>
        <option value="offline">离线</option>
        <option value="busy">忙碌</option>
      </select>
      <select v-model="filters.is_active" class="select" @change="fetchUsers">
        <option value="">全部</option>
        <option value="1">正常</option>
        <option value="0">已禁用</option>
      </select>
      <button class="btn btn-primary" @click="fetchUsers">搜索</button>
    </div>

    <div class="table-card card">
      <div class="table-wrapper">
        <table class="table">
          <thead>
            <tr>
              <th>ID</th>
              <th>用户名</th>
              <th>邮箱</th>
              <th>状态</th>
              <th>账号状态</th>
              <th>最后登录</th>
              <th>注册时间</th>
              <th class="th-action">操作</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="user in users" :key="user.id">
              <td>{{ user.id }}</td>
              <td>
                <div class="user-cell">
                  <div class="user-avatar">{{ user.username?.charAt(0)?.toUpperCase() }}</div>
                  <span>{{ user.username }}</span>
                  <span v-if="user.is_admin" class="tag tag-warning">管理员</span>
                </div>
              </td>
              <td>{{ user.email }}</td>
              <td>
                <span :class="['tag', statusClass(user.status)]">{{ statusText(user.status) }}</span>
              </td>
              <td>
                <span :class="['tag', user.is_active ? 'tag-success' : 'tag-error']">
                  {{ user.is_active ? '正常' : '已禁用' }}
                </span>
              </td>
              <td>{{ formatDate(user.last_login_at) }}</td>
              <td>{{ formatDate(user.created_at) }}</td>
              <td class="td-action">
                <div class="actions">
                  <button 
                    v-if="user.is_active && !user.is_admin" 
                    class="btn btn-danger btn-sm"
                    @click="handleDisable(user)"
                  >
                    禁用
                  </button>
                  <button 
                    v-if="!user.is_active" 
                    class="btn btn-success btn-sm"
                    @click="handleEnable(user)"
                  >
                    启用
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      
      <div class="pagination">
        <button :disabled="pagination.current_page <= 1" @click="changePage(pagination.current_page - 1)">上一页</button>
        <span>{{ pagination.current_page }} / {{ pagination.last_page }}</span>
        <button :disabled="pagination.current_page >= pagination.last_page" @click="changePage(pagination.current_page + 1)">下一页</button>
      </div>
    </div>

    <div v-if="showConfirm" class="modal-overlay" @click.self="showConfirm = false">
      <div class="modal-box">
        <div class="modal-title">确认操作</div>
        <div class="modal-content">确定要禁用用户 {{ pendingUser?.username }} 吗？</div>
        <div class="modal-actions">
          <button class="btn btn-default" @click="showConfirm = false">取消</button>
          <button class="btn btn-danger" @click="confirmDisable">确定禁用</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import api from '@/utils/api'
import { useToast } from '@/composables/useToast'

const { showToast } = useToast()

const users = ref([])
const pagination = ref({ current_page: 1, last_page: 1, total: 0 })
const showConfirm = ref(false)
const pendingUser = ref(null)
const filters = reactive({
  keyword: '',
  status: '',
  is_active: ''
})

const fetchUsers = async (page = 1) => {
  const params = { page, per_page: 20 }
  if (filters.keyword) params.keyword = filters.keyword
  if (filters.status) params.status = filters.status
  if (filters.is_active !== '') params.is_active = filters.is_active
  
  try {
    const res = await api.get('/admin/users', { params })
    if (res.success) {
      users.value = res.data.items
      pagination.value = res.data.pagination
    }
  } catch (e) {
    showToast(e.response?.data?.message || '获取用户列表失败', 'error')
  }
}

const changePage = (page) => {
  fetchUsers(page)
}

const handleDisable = async (user) => {
  pendingUser.value = user
  showConfirm.value = true
}

const confirmDisable = async () => {
  const user = pendingUser.value
  showConfirm.value = false
  try {
    const res = await api.put(`/admin/users/${user.id}/disable`)
    if (res.success) {
      showToast('已禁用')
      fetchUsers(pagination.value.current_page)
    }
  } catch (e) {
    showToast(e.response?.data?.message || '操作失败', 'error')
  }
  pendingUser.value = null
}

const handleEnable = async (user) => {
  try {
    const res = await api.put(`/admin/users/${user.id}/enable`)
    if (res.success) {
      showToast('已启用')
      fetchUsers(pagination.value.current_page)
    }
  } catch (e) {
    showToast(e.response?.data?.message || '操作失败', 'error')
  }
}

const statusText = (status) => {
  const map = { online: '在线', offline: '离线', busy: '忙碌' }
  return map[status] || status
}

const statusClass = (status) => {
  const map = { online: 'tag-success', offline: 'tag-default', busy: 'tag-warning' }
  return map[status] || 'tag-default'
}

const formatDate = (date) => {
  if (!date) return '-'
  return new Date(date).toLocaleString('zh-CN')
}

onMounted(() => {
  fetchUsers()
})
</script>

<style scoped>
.page-title {
  font-size: 20px;
  margin-bottom: 24px;
}

.filter-bar {
  padding: 16px;
  margin-bottom: 24px;
  display: flex;
  gap: 12px;
  align-items: center;
}

.table-card {
  overflow: hidden;
}

.table-wrapper {
  overflow-x: auto;
}

.table-wrapper .table {
  min-width: 900px;
}

.th-action,
.td-action {
  position: sticky;
  right: 0;
  background-color: #fff;
  box-shadow: -2px 0 4px rgba(0, 0, 0, 0.05);
  min-width: 80px;
  text-align: center;
}

.th-action {
  background-color: #fafafa;
}

.table tr:hover .td-action {
  background-color: var(--bg-hover);
}

.user-cell {
  display: flex;
  align-items: center;
  gap: 8px;
}

.user-avatar {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  background-color: var(--primary-color);
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 12px;
  font-weight: 600;
}

.actions {
  display: flex;
  gap: 8px;
}

.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}

.modal-box {
  background: #fff;
  border-radius: 8px;
  padding: 24px;
  width: 360px;
}

.modal-title {
  font-size: 16px;
  font-weight: 600;
  margin-bottom: 16px;
}

.modal-content {
  color: var(--text-secondary);
  margin-bottom: 24px;
}

.modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 12px;
}
</style>
