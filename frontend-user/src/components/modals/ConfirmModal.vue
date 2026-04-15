<template>
  <div class="modal" @click.self="$emit('cancel')">
    <div class="confirm-modal">
      <div class="confirm-icon">
        <svg viewBox="0 0 24 24"><path fill="#fa9d3b" d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
      </div>
      <div class="confirm-text">{{ message }}</div>
      <div class="confirm-btns">
        <button class="confirm-cancel" @click="$emit('cancel')">取消</button>
        <button :class="['confirm-ok', { loading }]" @click="$emit('confirm')" :disabled="loading">
          {{ loading ? confirmLoadingText : confirmText }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
defineProps({
  message: { type: String, required: true },
  confirmText: { type: String, default: '确定' },
  confirmLoadingText: { type: String, default: '处理中...' },
  loading: { type: Boolean, default: false }
})
defineEmits(['confirm', 'cancel'])
</script>

<style scoped>
.modal { position: fixed; inset: 0; background: rgba(0,0,0,0.4); display: flex; align-items: center; justify-content: center; z-index: 1000; }
.confirm-modal { width: 320px; background: #fff; border-radius: 8px; padding: 24px; text-align: center; }
.confirm-icon svg { width: 48px; height: 48px; }
.confirm-text { font-size: 14px; color: #333; margin: 16px 0 24px; }
.confirm-btns { display: flex; gap: 12px; justify-content: center; }
.confirm-cancel { padding: 8px 24px; border: 1px solid #ddd; border-radius: 4px; background: #fff; font-size: 13px; color: #666; cursor: pointer; transition: all 0.2s; }
.confirm-cancel:hover { background: #f5f5f5; transform: translateY(-1px); }
.confirm-ok { padding: 8px 24px; border: none; border-radius: 4px; background: #12b7f5; font-size: 13px; color: #fff; cursor: pointer; transition: all 0.2s; min-width: 80px; }
.confirm-ok:hover:not(:disabled) { background: #0095d9; transform: translateY(-1px); }
.confirm-ok:disabled { opacity: 0.7; cursor: not-allowed; transform: none; }
</style>
