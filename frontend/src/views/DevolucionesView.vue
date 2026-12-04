<template>
  <div class="card card-clean">
    <div class="card-body">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h5 class="mb-0">Registro e historial de devoluciones</h5>
        <button class="btn btn-primary btn-sm" type="button" @click="abrirRegistro">
          <i class="bi bi-box-arrow-in-left me-1"></i>Registrar devolución
        </button>
      </div>

      <form class="row g-2 align-items-end mb-3" @submit.prevent="cargar">
        <div class="col-md-4">
          <label class="form-label">Buscar</label>
          <input v-model.trim="filtros.q" class="form-control" placeholder="Lector, código o título" />
        </div>
        <div class="col-md-2">
          <label class="form-label">Desde</label>
          <input v-model="filtros.fecha_inicio" type="date" class="form-control" />
        </div>
        <div class="col-md-2">
          <label class="form-label">Hasta</label>
          <input v-model="filtros.fecha_fin" type="date" class="form-control" />
        </div>
        <div class="col-auto">
          <button class="btn btn-outline-primary" type="submit" :disabled="cargando">Buscar</button>
        </div>
        <div class="col-auto">
          <button class="btn btn-outline-secondary" type="button" @click="limpiar">Limpiar</button>
        </div>
      </form>

      <div v-if="cargando" class="text-muted">Cargando devoluciones...</div>
      <DataTableWrapper v-else :data="devoluciones" :columns="columnas">
        <template #column-fecha="{ rowData }">{{ formatFecha(rowData.fecha_devolucion) }}</template>
        <template #column-condicion="{ rowData }">
          <StatusBadge tipo="ejemplar" :estado="etiquetaCondicion(rowData.condicion_entrega)" />
        </template>
      </DataTableWrapper>
    </div>

    <ModalBase :visible="modalAbierto" title="Registrar devolución" size="lg" @close="modalAbierto = false">
      <form id="form-devolucion" @submit.prevent="guardar">
        <div class="row">
          <div class="col-md-8 mb-3">
            <label class="form-label" for="dev-prestamo">Préstamo activo o vencido</label>
            <select id="dev-prestamo" v-model="form.id_prestamo" class="form-select" @change="cargarPendientes">
              <option value="">Selecciona</option>
              <option v-for="prestamo in abiertos" :key="prestamo.id" :value="prestamo.id">
                #{{ prestamo.id }} — {{ prestamo.lector }} — límite {{ formatFecha(prestamo.fecha_limite) }} ({{ prestamo.estado }})
              </option>
            </select>
          </div>
          <div class="col-md-4 mb-3">
            <label class="form-label" for="dev-fecha">Fecha de devolución</label>
            <input id="dev-fecha" v-model="form.fecha_devolucion" type="date" class="form-control" @change="recalcularMonto" />
          </div>
        </div>

        <div class="mb-3">
          <div class="fw-semibold mb-1">Ejemplar</div>
          <div v-if="!form.id_prestamo" class="text-muted small">Selecciona un préstamo para ver los ejemplares pendientes.</div>
          <div v-else-if="pendientes.length === 0" class="text-muted small">Este préstamo no tiene ejemplares pendientes.</div>
          <div v-for="item in pendientes" :key="item.id_ejemplar" class="form-check">
            <input
              :id="`ej-${item.id_ejemplar}`"
              v-model="form.id_ejemplar"
              class="form-check-input"
              type="radio"
              :value="item.id_ejemplar"
              @change="recalcularMonto"
            />
            <label class="form-check-label" :for="`ej-${item.id_ejemplar}`">
              {{ item.codigo_inventario }} — {{ item.titulo }}
              <span v-if="item.dias_retraso > 0" class="text-danger">· {{ item.dias_retraso }} día(s) de retraso</span>
            </label>
          </div>
        </div>

        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label" for="dev-condicion">Condición de entrega</label>
            <select id="dev-condicion" v-model="form.condicion_entrega" class="form-select" @change="recalcularMonto">
              <option value="Bueno">Bueno</option>
              <option value="Dañado">Dañado</option>
              <option value="Perdido">Perdido</option>
            </select>
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label" for="dev-monto">Multa sugerida</label>
            <input id="dev-monto" v-model.number="form.monto_multa" type="number" min="0" step="0.01" class="form-control" />
            <div class="form-text">{{ formatMXN(form.monto_multa || 0) }}. Puedes ajustar el monto antes de guardar.</div>
          </div>
        </div>
        <div class="mb-2">
          <label class="form-label" for="dev-obs">Observaciones</label>
          <textarea id="dev-obs" v-model.trim="form.observaciones" class="form-control" rows="2"></textarea>
        </div>
      </form>
      <template #footer>
        <button class="btn btn-outline-secondary" type="button" @click="modalAbierto = false">Cancelar</button>
        <button class="btn btn-primary" type="submit" form="form-devolucion" :disabled="guardando || !form.id_ejemplar">
          {{ guardando ? 'Guardando...' : 'Registrar devolución' }}
        </button>
      </template>
    </ModalBase>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import DataTableWrapper from '@/components/ui/DataTableWrapper.vue'
import ModalBase from '@/components/ui/ModalBase.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import { apiGet, apiPost } from '@/services/api'
import { alertaError, confirmarIncidencia, toastExito } from '@/utils/alerts'
import { formatFecha, formatMXN } from '@/utils/formatters'

const cargando = ref(false)
const guardando = ref(false)
const modalAbierto = ref(false)
const devoluciones = ref([])
const abiertos = ref([])
const pendientes = ref([])
const fechaLimitePrestamo = ref('')
const filtros = reactive({ q: '', fecha_inicio: '', fecha_fin: '' })
const form = reactive({
  id_prestamo: '',
  id_ejemplar: '',
  fecha_devolucion: hoy(),
  condicion_entrega: 'Bueno',
  monto_multa: 0,
  observaciones: '',
})

const columnas = [
  { data: 'fecha_devolucion', name: 'fecha', title: 'Fecha' },
  { data: 'lector', title: 'Lector' },
  { data: 'codigo_inventario', title: 'Código' },
  { data: 'titulo', title: 'Libro' },
  { data: 'condicion_entrega', name: 'condicion', title: 'Condición' },
  { data: 'empleado', title: 'Recibió' },
]

function hoy() {
  const fecha = new Date()
  const mes = String(fecha.getMonth() + 1).padStart(2, '0')
  const dia = String(fecha.getDate()).padStart(2, '0')
  return `${fecha.getFullYear()}-${mes}-${dia}`
}

function etiquetaCondicion(condicion) {
  return condicion || '—'
}

function ejemplarSeleccionado() {
  return pendientes.value.find((item) => item.id_ejemplar === form.id_ejemplar) || null
}

function diasSeleccionados() {
  if (!fechaLimitePrestamo.value || !form.fecha_devolucion) return 0
  const limite = new Date(`${fechaLimitePrestamo.value}T00:00:00`)
  const devolucion = new Date(`${form.fecha_devolucion}T00:00:00`)
  const diff = Math.round((devolucion - limite) / 86400000)
  return diff > 0 ? diff : 0
}

function sugerida(item) {
  if (!item) return 0
  const retraso = diasSeleccionados() * Number(item.tarifa_retraso || 0)
  if (form.condicion_entrega === 'Dañado') return Number(item.multa_dano || 0) + retraso
  if (form.condicion_entrega === 'Perdido') return Number(item.multa_perdida || 0) + retraso
  return retraso
}

function recalcularMonto() {
  form.monto_multa = Number(sugerida(ejemplarSeleccionado()).toFixed(2))
}

async function cargar() {
  cargando.value = true
  try {
    const res = await apiGet('/devoluciones', filtros)
    devoluciones.value = res.datos || []
  } catch (err) {
    await alertaError(err?.message || 'No se pudo cargar el historial.')
  } finally {
    cargando.value = false
  }
}

async function limpiar() {
  filtros.q = ''
  filtros.fecha_inicio = ''
  filtros.fecha_fin = ''
  await cargar()
}

async function abrirRegistro() {
  Object.assign(form, {
    id_prestamo: '',
    id_ejemplar: '',
    fecha_devolucion: hoy(),
    condicion_entrega: 'Bueno',
    monto_multa: 0,
    observaciones: '',
  })
  pendientes.value = []
  try {
    const res = await apiGet('/prestamos')
    abiertos.value = (res.datos || []).filter((prestamo) => prestamo.pendientes > 0 && [1, 3].includes(Number(prestamo.id_estado)))
  } catch (err) {
    await alertaError(err?.message || 'No se pudieron cargar los préstamos abiertos.')
  }
  modalAbierto.value = true
}

async function cargarPendientes() {
  form.id_ejemplar = ''
  form.monto_multa = 0
  pendientes.value = []
  fechaLimitePrestamo.value = ''
  if (!form.id_prestamo) return
  try {
    const res = await apiGet(`/devoluciones/pendientes/${form.id_prestamo}`)
    fechaLimitePrestamo.value = res.datos?.fecha_limite || ''
    pendientes.value = res.datos?.ejemplares || []
  } catch (err) {
    await alertaError(err?.message || 'No se pudieron cargar los ejemplares pendientes.')
  }
}

async function guardar() {
  if (!form.id_ejemplar) {
    await alertaError('Selecciona el ejemplar que se devuelve.')
    return
  }
  if (form.condicion_entrega === 'Dañado' || form.condicion_entrega === 'Perdido') {
    const ok = await confirmarIncidencia(
      `Registrar ${form.condicion_entrega.toLowerCase()}`,
      `Se propondrá una multa de ${formatMXN(form.monto_multa || 0)}. Confirma si la condición y el monto son correctos.`
    )
    if (!ok) return
  }
  guardando.value = true
  try {
    const res = await apiPost('/devoluciones', {
      id_prestamo: Number(form.id_prestamo),
      id_ejemplar: Number(form.id_ejemplar),
      fecha_devolucion: form.fecha_devolucion,
      condicion_entrega: form.condicion_entrega,
      observaciones: form.observaciones,
      monto_multa: Number(form.monto_multa || 0),
    })
    toastExito(res.mensaje || 'Devolución registrada')
    modalAbierto.value = false
    await cargar()
  } catch (err) {
    await alertaError(err?.message || 'No se pudo registrar la devolución.')
  } finally {
    guardando.value = false
  }
}

onMounted(cargar)
</script>
