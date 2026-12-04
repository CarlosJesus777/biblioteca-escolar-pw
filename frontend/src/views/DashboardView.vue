<template>
  <div>
    <div class="row g-3 mb-4">
      <div class="col-sm-6 col-xl-3">
        <StatCard label="Títulos en catálogo" :value="resumen.total_titulos" icon="bi bi-journal-bookmark" />
      </div>
      <div class="col-sm-6 col-xl-3">
        <StatCard label="Ejemplares disponibles" :value="resumen.ejemplares_disponibles" icon="bi bi-check-circle" icon-bg="bg-success bg-opacity-10 text-success" />
      </div>
      <div class="col-sm-6 col-xl-3">
        <StatCard label="Préstamos activos / vencidos" :value="`${resumen.prestamos_activos} / ${resumen.prestamos_vencidos}`" icon="bi bi-arrow-left-right" icon-bg="bg-warning bg-opacity-10 text-warning" />
      </div>
      <div class="col-sm-6 col-xl-3">
        <StatCard label="Multas pendientes" :value="formatMXN(resumen.multas_pendientes_monto)" :hint="`${resumen.multas_pendientes_cantidad} registro(s)`" icon="bi bi-cash-coin" icon-bg="bg-danger bg-opacity-10 text-danger" />
      </div>
      <div class="col-sm-6 col-xl-3">
        <StatCard label="Por vencer (2 días)" :value="resumen.prestamos_por_vencer" icon="bi bi-hourglass-split" icon-bg="bg-warning bg-opacity-10 text-warning" />
      </div>
      <div class="col-sm-6 col-xl-3">
        <StatCard label="Reservaciones" :value="`${resumen.reservaciones_pendientes} / ${resumen.reservaciones_disponibles}`" hint="Pendientes / listas" icon="bi bi-bookmark-check" icon-bg="bg-info bg-opacity-10 text-info" />
      </div>
      <div class="col-sm-6 col-xl-3">
        <StatCard label="Ejemplares dañados" :value="resumen.ejemplares_danados" icon="bi bi-exclamation-triangle" icon-bg="bg-danger bg-opacity-10 text-danger" />
      </div>
      <div class="col-sm-6 col-xl-3">
        <StatCard label="Ejemplares en inventario" :value="resumen.total_ejemplares" icon="bi bi-upc-scan" />
      </div>
    </div>

    <div class="row g-3 mb-4">
      <div class="col-lg-6">
        <ChartCard title="Préstamos por mes" type="bar" :data="chartPrestamos" />
      </div>
      <div class="col-lg-6">
        <ChartCard title="Ejemplares por estado" type="doughnut" :data="chartEjemplares" :options="opcionesDona" />
      </div>
      <div class="col-lg-6">
        <ChartCard title="Top 5 libros más prestados" type="bar" :data="chartLibros" :options="opcionesHorizontal" />
      </div>
      <div class="col-lg-6">
        <ChartCard title="Multas pagadas vs pendientes" type="bar" :data="chartMultas" />
      </div>
    </div>

    <div class="card card-clean">
      <div class="card-header bg-white fw-semibold">Alertas operativas</div>
      <div class="card-body">
        <p v-if="alertas.length === 0" class="text-muted mb-0">No hay alertas operativas.</p>
        <div v-else class="d-flex flex-column gap-2">
          <router-link
            v-for="(alerta, indice) in alertas"
            :key="indice"
            :to="alerta.ruta"
            class="alert mb-0 d-flex justify-content-between align-items-center"
            :class="claseAlerta(alerta.tipo)"
          >
            <span>{{ alerta.mensaje }}</span>
            <span class="badge text-bg-light">{{ alerta.cantidad }}</span>
          </router-link>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import StatCard from '@/components/ui/StatCard.vue'
import ChartCard from '@/components/charts/ChartCard.vue'
import { apiGet } from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { formatMXN } from '@/utils/formatters'

const auth = useAuthStore()
const resumen = reactive({
  total_titulos: 0,
  total_ejemplares: 0,
  ejemplares_disponibles: 0,
  prestamos_activos: 0,
  prestamos_vencidos: 0,
  prestamos_por_vencer: 0,
  multas_pendientes_cantidad: 0,
  multas_pendientes_monto: 0,
  reservaciones_pendientes: 0,
  reservaciones_disponibles: 0,
  ejemplares_danados: 0,
})
const alertas = ref([])
const chartPrestamos = ref({ labels: [], datasets: [{ label: 'Préstamos', data: [] }] })
const chartEjemplares = ref({ labels: [], datasets: [{ data: [] }] })
const chartLibros = ref({ labels: [], datasets: [{ label: 'Veces prestado', data: [] }] })
const chartMultas = ref({ labels: ['Pagadas', 'Pendientes'], datasets: [{ label: 'Monto (MXN)', data: [0, 0] }] })
const opcionesDona = { plugins: { legend: { position: 'bottom' } } }
const opcionesHorizontal = { indexAxis: 'y' }

function claseAlerta(tipo) {
  if (tipo === 'danger') return 'alert-danger'
  if (tipo === 'warning') return 'alert-warning'
  if (tipo === 'info') return 'alert-info'
  return 'alert-secondary'
}

onMounted(async () => {
  try {
    const res = await apiGet('/dashboard/resumen')
    const datos = res.datos || {}
    Object.assign(resumen, datos.kpis || {})
    auth.actualizarContadores(datos.contadores)
    alertas.value = datos.alertas || []
    const graficas = datos.graficas || {}
    if (graficas.prestamos_por_mes) chartPrestamos.value = graficas.prestamos_por_mes
    if (graficas.ejemplares_por_estado) chartEjemplares.value = graficas.ejemplares_por_estado
    if (graficas.top_libros_prestados) chartLibros.value = graficas.top_libros_prestados
    if (graficas.multas_por_estado) chartMultas.value = graficas.multas_por_estado
  } catch {
    // Las tarjetas permanecen en cero si el panel no responde.
  }
})
</script>
