<template>
  <div class="card card-clean h-100">
    <div class="card-body d-flex align-items-center justify-content-between">
      <div>
        <div class="text-muted small fw-medium">{{ label }}</div>
        <div class="fs-4 fw-bold mt-1">{{ value }}</div>
        <div v-if="hint" class="small text-muted mt-1">{{ hint }}</div>
      </div>
      <div class="rounded-circle p-3" :class="iconBg">
        <i :class="icon" class="fs-4"></i>
      </div>
    </div>
  </div>
</template>

<script setup>
defineProps({
  label: { type: String, required: true },
  value: { type: [String, Number], default: 0 },
  hint: { type: String, default: '' },
  icon: { type: String, default: 'bi bi-bar-chart' },
  iconBg: { type: String, default: 'bg-primary bg-opacity-10 text-primary' },
})
</script>
