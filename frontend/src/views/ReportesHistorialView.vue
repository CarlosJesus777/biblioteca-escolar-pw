<template>
  <div class="card card-clean">
    <div class="card-header bg-white">
      <ul class="nav nav-tabs card-header-tabs">
        <li class="nav-item">
          <button class="nav-link" :class="{ active: tab === 'reportes' }" type="button" @click="tab = 'reportes'">
            Reportes y exportación
          </button>
        </li>
        <li class="nav-item">
          <button class="nav-link" :class="{ active: tab === 'historial' }" type="button" @click="abrirHistorial">
            Historial de movimientos
          </button>
        </li>
      </ul>
    </div>
    <div class="card-body">
      <div v-show="tab === 'reportes'">
        <form class="row g-2 align-items-end mb-3" @submit.prevent="generar">
          <div class="col-md-3">
            <label class="form-label" for="rep-tipo">Reporte</label>
            <select id="rep-tipo" v-model="filtros.tipo" class="form-select">
              <option v-for="tipo in tipos" :key="tipo.id" :value="tipo.id">{{ tipo.label }}</option>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label" for="rep-desde">Desde</label>
            <input id="rep-desde" v-model="filtros.fecha_inicio" type="date" class="form-control" />
          </div>
          <div class="col-md-2">
            <label class="form-label" for="rep-hasta">Hasta</label>
            <input id="rep-hasta" v-model="filtros.fecha_fin" type="date" class="form-control" />
          </div>
          <div class="col-auto">
            <button class="btn btn-outline-primary" type="submit" :disabled="cargando">Generar</button>
          </div>
          <div v-if="puedeExportar" class="col-auto">
            <button class="btn btn-outline-danger" type="button" @click="descargar('pdf')">PDF</button>
          </div>
          <div v-if="puedeExportar" class="col-auto">
            <button class="btn btn-outline-success" type="button" @click="descargar('excel')">Excel</button>
          </div>
        </form>

        <p v-if="totales" class="small text-muted">{{ totales }}</p>
        <div v-if="cargando" class="text-muted">Generando reporte...</div>
        <DataTableWrapper v-else :key="tablaKey" :data="filas" :columns="columnasTabla">
          <template v-for="col in columnas" :key="col.key" #[`column-${col.key}`]="{ rowData }">
            <span v-if="col.tipo === 'fecha'">{{ formatFecha(rowData[col.key]) }}</span>
            <span v-else-if="col.tipo === 'monto'">{{ formatMXN(rowData[col.key]) }}</span>
            <span v-else>{{ rowData[col.key] }}</span>
          </template>
        </DataTableWrapper>
      </div>

      <div v-show="tab === 'historial'">
        <form class="row g-2 align-items-end mb-3" @submit.prevent="cargarHistorial">
          <div class="col-md-3">
            <label class="form-label">Buscar</label>
            <input v-model.trim="historialFiltros.q" class="form-control" placeholder="Lector, control o detalle" />
          </div>
          <div class="col-md-2">
            <label class="form-label">Tipo</label>
            <select v-model="historialFiltros.tipo_evento" class="form-select">
              <option value="">Todos</option>
              <option value="prestamo">Préstamo</option>
              <option value="devolucion">Devolución</option>
              <option value="multa">Multa</option>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Desde</label>
            <input v-model="historialFiltros.fecha_inicio" type="date" class="form-control" />
          </div>
          <div class="col-md-2">
            <label class="form-label">Hasta</label>
            <input v-model="historialFiltros.fecha_fin" type="date" class="form-control" />
          </div>
          <div class="col-auto">
            <button class="btn btn-outline-primary" type="submit" :disabled="cargandoHistorial">Buscar</button>
          </div>
        </form>

        <div v-if="cargandoHistorial" class="text-muted">Cargando historial...</div>
        <DataTableWrapper v-else :data="movimientos" :columns="columnasHistorial">
          <template #column-fecha="{ rowData }">{{ formatFecha(rowData.fecha) }}</template>
          <template #column-monto="{ rowData }">{{ rowData.monto === null ? '—' : formatMXN(rowData.monto) }}</template>
          <template #column-estado="{ rowData }">
            <StatusBadge v-if="rowData.tipo_evento === 'Préstamo'" tipo="prestamo" :estado="rowData.estado" />
            <StatusBadge v-else-if="rowData.tipo_evento === 'Multa'" tipo="multa" :estado="rowData.estado" />
            <StatusBadge v-else tipo="ejemplar" :estado="rowData.estado" />
          </template>
        </DataTableWrapper>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import DataTableWrapper from '@/components/ui/DataTableWrapper.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import { apiGet, buildExportUrl } from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { alertaError } from '@/utils/alerts'
import { formatFecha, formatMXN } from '@/utils/formatters'

const auth = useAuthStore()
const puedeExportar = computed(() => auth.tieneRol(['Administrador', 'Bibliotecario']))
const tab = ref('reportes')
const cargando = ref(false)
const cargandoHistorial = ref(false)
const columnas = ref([])
const filas = ref([])
const totales = ref('')
const tablaKey = ref('prestamos')
const movimientos = ref([])
const historialListo = ref(false)

const tipos = [
  { id: 'prestamos', label: 'Préstamos' },
  { id: 'vencidos', label: 'Préstamos vencidos' },
  { id: 'multas', label: 'Multas' },
  { id: 'inventario', label: 'Inventario' },
  { id: 'top_lectores', label: 'Lectores con más préstamos' },
]
const filtros = reactive({ tipo: 'prestamos', fecha_inicio: '', fecha_fin: '' })
const historialFiltros = reactive({ q: '', tipo_evento: '', fecha_inicio: '', fecha_fin: '' })

const columnasTabla = computed(() =>
  columnas.value.map((col) => ({
    data: col.key,
    name: col.key,
    title: col.titulo,
  }))
)

const columnasHistorial = [
  { data: 'fecha', name: 'fecha', title: 'Fecha' },
  { data: 'tipo_evento', title: 'Movimiento' },
  { data: 'lector', title: 'Lector' },
  { data: 'detalle', title: 'Detalle' },
  { data: 'estado', name: 'estado', title: 'Estado' },
  { data: 'monto', name: 'monto', title: 'Monto' },
]

function rangoInvalido(inicio, fin) {
  if ((inicio && !fin) || (!inicio && fin)) {
    return 'Indica la fecha de inicio y la fecha final.'
  }
  if (inicio && fin && inicio > fin) {
    return 'La fecha de inicio no puede ser posterior a la fecha final.'
  }
  return ''
}

function paramsReporte() {
  return {
    tipo: filtros.tipo,
    fecha_inicio: filtros.fecha_inicio,
    fecha_fin: filtros.fecha_fin,
  }
}

async function generar() {
  const error = rangoInvalido(filtros.fecha_inicio, filtros.fecha_fin)
  if (error) {
    await alertaError(error, 'Fechas del reporte')
    return
  }
  cargando.value = true
  try {
    const res = await apiGet('/reportes/generar', paramsReporte())
    columnas.value = res.datos?.columnas || []
    filas.value = res.datos?.filas || []
    totales.value = res.datos?.totales?.texto || ''
    tablaKey.value = `${filtros.tipo}-${filas.value.length}-${Date.now()}`
  } catch (err) {
    await alertaError(err?.message || 'No se pudo generar el reporte.')
  } finally {
    cargando.value = false
  }
}

function descargar(formato) {
  const error = rangoInvalido(filtros.fecha_inicio, filtros.fecha_fin)
  if (error) {
    alertaError(error, 'Fechas del reporte')
    return
  }
  window.open(buildExportUrl(`/reportes/exportar/${formato}`, paramsReporte()), '_blank')
}

async function cargarHistorial() {
  const error = rangoInvalido(historialFiltros.fecha_inicio, historialFiltros.fecha_fin)
  if (error) {
    await alertaError(error, 'Fechas del historial')
    return
  }
  cargandoHistorial.value = true
  try {
    const res = await apiGet('/historial', historialFiltros)
    movimientos.value = res.datos || []
    historialListo.value = true
  } catch (err) {
    await alertaError(err?.message || 'No se pudo cargar el historial.')
  } finally {
    cargandoHistorial.value = false
  }
}

async function abrirHistorial() {
  tab.value = 'historial'
  if (!historialListo.value) {
    await cargarHistorial()
  }
}

onMounted(generar)
</script>
