<template>
  <div v-if="visible" class="modal fade show d-block" tabindex="-1" style="background: rgba(15, 23, 42, 0.55)">
    <div class="modal-dialog modal-dialog-centered" :class="sizeClass">
      <div class="modal-content border-0 shadow">
        <div class="modal-header bg-light">
          <h5 class="modal-title fw-semibold">{{ title }}</h5>
          <button type="button" class="btn-close" @click="$emit('close')"></button>
        </div>
        <div class="modal-body">
          <slot />
        </div>
        <div v-if="$slots.footer" class="modal-footer bg-light">
          <slot name="footer" />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  visible: { type: Boolean, default: false },
  title: { type: String, default: '' },
  size: { type: String, default: 'md' }, // sm | md | lg | xl
})

defineEmits(['close'])

const sizeClass = computed(() => (props.size !== 'md' ? `modal-${props.size}` : ''))
</script>
