<template>
  <div class="card card-clean h-100">
    <div class="card-header bg-white fw-semibold py-2">{{ title }}</div>
    <div class="card-body" style="min-height: 260px">
      <canvas ref="canvasRef"></canvas>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount, watch } from 'vue'
import Chart from 'chart.js/auto'

const props = defineProps({
  title: { type: String, required: true },
  type: { type: String, default: 'bar' }, // bar | doughnut | line | pie
  data: { type: Object, required: true },
  options: { type: Object, default: () => ({}) },
})

const canvasRef = ref(null)
let instance = null

function renderChart() {
  if (!canvasRef.value) return
  if (instance) {
    instance.destroy()
    instance = null
  }
  instance = new Chart(canvasRef.value, {
    type: props.type,
    data: props.data,
    options: {
      responsive: true,
      maintainAspectRatio: false,
      ...props.options,
    },
  })
}

onMounted(renderChart)
watch(() => [props.data, props.type], renderChart, { deep: true })
onBeforeUnmount(() => {
  if (instance) instance.destroy()
})
</script>
