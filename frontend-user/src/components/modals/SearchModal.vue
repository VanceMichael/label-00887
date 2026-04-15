<template>
  <div class="modal" @click.self="$emit('close')">
    <div class="search-modal">
      <div class="modal-header">
        <span class="modal-title">综合搜索</span>
        <button class="win-btn close" @click="$emit('close')">×</button>
      </div>

      <div class="search-bar">
        <div class="search-input">
          <svg viewBox="0 0 24 24"><path fill="currentColor" d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
          <input v-model="keyword" placeholder="输入搜索关键词" @keydown.enter="doSearch" />
        </div>
        <button class="search-btn" @click="doSearch">搜索</button>
      </div>

      <div class="tabs">
        <span :class="{ active: activeTab === 'all' }" @click="switchTab('all')">全部</span>
        <span :class="{ active: activeTab === 'user' }" @click="switchTab('user')">用户</span>
        <span :class="{ active: activeTab === 'group' }" @click="switchTab('group')">群聊</span>
      </div>

      <div class="result-list">
        <template v-for="item in filteredResults" :key="item.id + '-' + item.type">
          <!-- 用户结果 -->
          <div v-if="item.type === 'user'" class="result-item">
            <div :class="['item-avatar', getAvatarColor(item.id)]">{{ item.username?.charAt(0)?.toUpperCase() }}</div>
            <div class="item-info">
              <div class="item-name">{{ item.username }}</div>
              <div class="item-meta">
                <svg viewBox="0 0 24 24"><path fill="currentColor" d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
                <span>ID: {{ item.id }}</span>
              </div>
            </div>
            <button 
              :class="['add-btn', { loading: loadingId === item.id }]" 
              @click="$emit('addUser', item.id)" 
              :disabled="loadingId === item.id"
            >
              {{ loadingId === item.id ? '...' : '添加' }}
            </button>
          </div>
          <!-- 群聊结果 -->
          <div v-else class="result-item">
            <div :class="['item-avatar group-avatar', getAvatarColor(item.id)]">
              <svg viewBox="0 0 24 24"><path fill="currentColor" d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
            </div>
            <div class="item-info">
              <div class="item-name">{{ item.name }}</div>
              <div class="item-meta">
                <svg viewBox="0 0 24 24"><path fill="currentColor" d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
                <span>{{ item.member_count }}人</span>
              </div>
            </div>
            <button 
              :class="['add-btn', { loading: loadingGroupId === item.id }]" 
              @click="$emit('joinGroup', item.id)" 
              :disabled="loadingGroupId === item.id"
            >
              {{ loadingGroupId === item.id ? '...' : '申请' }}
            </button>
          </div>
        </template>

        <div v-if="!keyword && !results.length" class="empty-state">
          <svg viewBox="0 0 24 24"><path fill="#ddd" d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
          <p>输入关键词搜索用户或群聊</p>
        </div>

        <div v-else-if="keyword && !filteredResults.length && searched" class="empty-state">
          <svg viewBox="0 0 24 24"><path fill="#ddd" d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
          <p>未找到相关结果</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'

const props = defineProps({
  searchFn: { type: Function, required: true },
  loadingId: { type: Number, default: null },
  loadingGroupId: { type: Number, default: null }
})
defineEmits(['close', 'addUser', 'joinGroup'])

const keyword = ref('')
const results = ref([])
const activeTab = ref('all')
const searched = ref(false)
let timer = null

const getAvatarColor = (id) => `c${(id || 0) % 8}`

const filteredResults = computed(() => {
  if (activeTab.value === 'all') return results.value
  return results.value.filter(r => r.type === activeTab.value)
})

const switchTab = (tab) => {
  activeTab.value = tab
}

const doSearch = () => {
  clearTimeout(timer)
  if (!keyword.value.trim()) {
    results.value = []
    searched.value = false
    return
  }
  timer = setTimeout(async () => {
    results.value = await props.searchFn(keyword.value, activeTab.value)
    searched.value = true
  }, 300)
}

defineExpose({
  reset: () => { keyword.value = ''; results.value = []; searched.value = false; activeTab.value = 'all' }
})
</script>

<style scoped>
.modal { position: fixed; inset: 0; background: rgba(0,0,0,0.4); display: flex; align-items: center; justify-content: center; z-index: 1000; }
.search-modal { width: 580px; height: 480px; background: #fff; border-radius: 8px; overflow: hidden; display: flex; flex-direction: column; box-shadow: 0 8px 32px rgba(0,0,0,0.2); }

.modal-header { display: flex; align-items: center; justify-content: center; height: 44px; background: #fff; border-bottom: 1px solid #e4e6eb; position: relative; }
.modal-title { font-size: 14px; color: #1a1a1a; font-weight: 500; }
.win-btn { width: 44px; height: 44px; border: none; background: transparent; color: #8a8d93; font-size: 18px; cursor: pointer; display: flex; align-items: center; justify-content: center; position: absolute; right: 0; top: 0; }
.win-btn:hover { background: #f0f2f5; }
.win-btn.close:hover { background: #e81123; color: #fff; }

.search-bar { display: flex; align-items: center; gap: 12px; padding: 16px; }
.search-input { flex: 1; display: flex; align-items: center; gap: 10px; padding: 10px 14px; border: 1px solid #e4e6eb; border-radius: 20px; background: #f7f8fa; transition: all 0.2s; }
.search-input:focus-within { border-color: #12b7f5; background: #fff; }
.search-input svg { width: 18px; height: 18px; color: #8a8d93; flex-shrink: 0; }
.search-input input { flex: 1; border: none; outline: none; font-size: 13px; color: #1a1a1a; background: transparent; }
.search-input input::placeholder { color: #b0b3b8; }
.search-btn { padding: 10px 28px; background: linear-gradient(135deg, #12b7f5 0%, #0095d9 100%); color: #fff; border: none; border-radius: 20px; font-size: 13px; font-weight: 500; cursor: pointer; transition: all 0.2s; }
.search-btn:hover { background: linear-gradient(135deg, #0095d9 0%, #0080c0 100%); }

.tabs { display: flex; gap: 24px; padding: 0 16px; border-bottom: 1px solid #e4e6eb; }
.tabs span { padding: 12px 4px; font-size: 13px; color: #8a8d93; cursor: pointer; border-bottom: 2px solid transparent; transition: all 0.2s; font-weight: 500; }
.tabs span:hover { color: #12b7f5; }
.tabs span.active { color: #12b7f5; border-bottom-color: #12b7f5; }

.result-list { flex: 1; overflow-y: auto; padding: 8px 0; }
.result-list::-webkit-scrollbar { width: 6px; }
.result-list::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 3px; }

.result-item { display: flex; align-items: center; gap: 14px; padding: 14px 16px; cursor: pointer; transition: background 0.2s; }
.result-item:hover { background: #f7f8fa; }

.item-avatar { width: 48px; height: 48px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 18px; font-weight: 600; flex-shrink: 0; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
.group-avatar { border-radius: 8px; background: linear-gradient(135deg, #6467ef, #5254d8) !important; }
.group-avatar svg { width: 24px; height: 24px; fill: #fff; }

.item-info { flex: 1; min-width: 0; }
.item-name { font-size: 14px; color: #1a1a1a; font-weight: 500; margin-bottom: 4px; }
.item-meta { display: flex; align-items: center; gap: 6px; font-size: 12px; color: #8a8d93; }
.item-meta svg { width: 14px; height: 14px; }

.add-btn { padding: 8px 20px; background: #fff; color: #1a1a1a; border: 1px solid #e4e6eb; border-radius: 16px; font-size: 12px; font-weight: 500; cursor: pointer; transition: all 0.2s; flex-shrink: 0; }
.add-btn:hover:not(:disabled) { border-color: #12b7f5; color: #12b7f5; background: rgba(18, 183, 245, 0.05); }
.add-btn:disabled { opacity: 0.6; cursor: not-allowed; }

.empty-state { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 60px 20px; color: #8a8d93; }
.empty-state svg { width: 60px; height: 60px; margin-bottom: 16px; }
.empty-state p { font-size: 13px; margin: 0; color: #b0b3b8; }

.c0 { background: linear-gradient(135deg, #12b7f5, #0095d9); }
.c1 { background: linear-gradient(135deg, #fa9d3b, #e88a2a); }
.c2 { background: linear-gradient(135deg, #07c160, #06a94f); }
.c3 { background: linear-gradient(135deg, #fa5151, #e04040); }
.c4 { background: linear-gradient(135deg, #6467ef, #5254d8); }
.c5 { background: linear-gradient(135deg, #00b8a9, #009e92); }
.c6 { background: linear-gradient(135deg, #f093fb, #d87ae8); }
.c7 { background: linear-gradient(135deg, #4facfe, #3d9ae8); }
</style>
