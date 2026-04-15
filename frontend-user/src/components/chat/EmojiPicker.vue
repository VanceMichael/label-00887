<template>
  <div class="emoji-wrapper">
    <button class="emoji-trigger" @click="$emit('toggle')">😊</button>
    <div v-if="visible" class="emoji-picker">
      <div class="emoji-grid">
        <span v-for="e in emojis" :key="e" @click="$emit('select', e)">{{ e }}</span>
      </div>
    </div>
  </div>
</template>

<script setup>
defineProps({ visible: Boolean })
defineEmits(['toggle', 'select'])

const emojis = [
  '😀', '😁', '😂', '🤣', '😃', '😄', '😅', '😆', '😉', '😊',
  '😋', '😎', '😍', '🥰', '😘', '😗', '😙', '😚', '🙂', '🤗',
  '🤩', '🤔', '🤨', '😐', '😑', '😶', '🙄', '😏', '😣', '😥',
  '😮', '🤐', '😯', '😪', '😫', '🥱', '😴', '😌', '😛', '😜',
  '😝', '🤤', '😒', '😓', '😔', '😕', '🙃', '🤑', '😲', '🙁',
  '😖', '😞', '😟', '😤', '😢', '😭', '😦', '😧', '😨', '😩',
  '🤯', '😬', '😰', '😱', '🥵', '🥶', '😳', '🤪', '😵', '🥴',
  '😠', '😡', '🤬', '👍', '👎', '👏', '🙌', '👐', '🤝', '❤️',
  '🧡', '💛', '💚', '💙', '💜', '🖤', '💔', '💕', '💖', '💗',
  '💘', '💝', '🔥', '⭐', '🌟', '✨', '💫', '🎉', '🎊', '🎁',
  '🎈', '👻', '💀', '☠️', '👽', '🤖', '🎃', '😺', '😸', '😹',
  '😻', '😼', '😽', '🙀', '😿', '😾'
]
</script>

<style scoped>
.emoji-wrapper { position: relative; }
.emoji-trigger { background: none; border: none; font-size: 16px; cursor: pointer; opacity: 0.5; padding: 4px; }
.emoji-trigger:hover { opacity: 1; }
.emoji-picker { position: absolute; bottom: 100%; left: 0; width: 320px; background: #fff; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.15); padding: 12px; z-index: 100; margin-bottom: 8px; }
.emoji-grid { display: grid; grid-template-columns: repeat(10, 1fr); gap: 4px; max-height: 200px; overflow-y: auto; }
.emoji-grid span { font-size: 20px; cursor: pointer; padding: 4px; text-align: center; border-radius: 4px; transition: background 0.2s; }
.emoji-grid span:hover { background: #f0f0f0; }
.emoji-grid::-webkit-scrollbar { width: 6px; }
.emoji-grid::-webkit-scrollbar-thumb { background: #ddd; border-radius: 3px; }
</style>
