<template>
  <div class="card card-clean">
    <div class="card-body">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h5 class="mb-0">Gestión de multas</h5>
        <button v-if="puedeEditar" class="btn btn-primary btn-sm" type="button" @click="abrirNueva">
          <i class="bi bi-plus-lg me-1"></i>Registrar multa
        </button>
      </div>

      <form class="row g-2 align-items-end mb-3" @submit.prevent="cargar">
        <div class="col-md-3">
          <label class="form-label">Lector</label>
          <input v-model.trim="filtros.q" class="form-control" placeholder="Nombre o número de control" />
        </div>
        <div class="col-md-2">
          <label class="form-label">Estado</label>
          <select v-model="filtros.estado" class="form-select">
            <option value="">Todos</option>
            <option value="Pendiente">Pendiente</option>
            <option value="Pagada">Pagada</option>
            <option value="Cancelada">Cancelada</option>
          </select>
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

      <div v-if="cargando" class="text-muted">Cargando multas...</div>
      <DataTableWrapper v-else :data="multas" :columns="columnas">
        <template #column-fecha="{ rowData }">{{ formatFecha(rowData.fecha) }}</template>
        <template #column-monto="{ rowData }">{{ formatMXN(rowData.monto) }}</template>
        <template #column-estado="{ rowData }">
          <StatusBadge tipo="multa" :estado="rowData.estado" />
        </template>
        <template #column-acciones="{ rowData }">
          <div v-if="puedeEditar && rowData.estado === 'Pendiente'" class="d-flex gap-1">
            <button class="btn btn-outline-success btn-sm" type="button" @click="cambiarEstado(rowData, 'Pagada')">Pagar</button>
            <button class="btn btn-outline-secondary btn-sm" type="button" @click="cambiarEstado(rowData, 'Cancelada')">Cancelar</button>
          </div>
          <span v-else class="text-muted small">Sin cambio</span>
        </template>
      </DataTableWrapper>
    </div>

    <ModalBase :visible="modalAbierto" title="Registrar multa" @close="modalAbierto = false">
      <form id="form-multa" @submit.prevent="guardar">
        <div class="mb-3">
          <label class="form-label" for="multa-lector">Lector</label>
          <select id="multa-lector" v-model="form.id_usuario" class="form-select" @change="cargarPrestamos">
            <option value="">Selecciona</option>
            <option v-for="lector in lectores" :key="lector.id" :value="lector.id">
              {{ lector.numero_control || 'S/C' }} — {{ nombreLector(lector) }}
            </option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label" for="multa-prestamo">Préstamo del lector</label>
          <select id="multa-prestamo" v-model="form.id_prestamo" class="form-select">
            <option value="">Selecciona</option>
            <option v-for="prestamo in prestamos" :key="prestamo.id" :value="prestamo.id">
              #{{ prestamo.id }} — {{ formatFecha(prestamo.fecha_prestamo) }} ({{ prestamo.estado }})
            </option>
          </select>
        </div>
        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label" for="multa-tipo">Tipo</label>
            <select id="multa-tipo" v-model="form.id_tipo_multa" class="form-select" @change="aplicarMontoBase">
              <option value="">Selecciona</option>
              <option v-for="tipo in tipos" :key="tipo.id" :value="tipo.id">{{ tipo.nombre }}</option>
            </select>
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label" for="multa-monto">Monto</label>
            <input id="multa-monto" v-model.number="form.monto" type="number" min="0" step="0.01" class="form-control" />
            <div class="form-text">{{ formatMXN(form.monto || 0) }}. Si lo dejas vacío se usa el monto base.</div>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="multa-fecha">Fecha</label>
          <input id="multa-fecha" v-model="form.fecha" type="date" class="form-control" />
        </div>
        <div class="mb-2">
          <label class="form-label" for="multa-obs">Observaciones</label>
          <textarea id="multa-obs" v-model.trim="form.observaciones" class="form-control" rows="2" maxlength="200"></textarea>
        </div>
      </form>
      <template #footer>
        <button class="btn btn-outline-secondary" type="button" @click="modalAbierto = false">Cancelar</button>
        <button class="btn btn-primary" type="submit" form="form-multa" :disabled="guardando">
          {{ guardando ? 'Guardando...' : 'Registrar multa' }}
        </button>
      </template>
    </ModalBase>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import DataTableWrapper from '@/components/ui/DataTableWrapper.vue'
import ModalBase from '@/components/ui/ModalBase.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import { apiGet, apiPatch, apiPost } from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { alertaError, confirmarAccion, toastExito } from '@/utils/alerts'
import { formatFecha, formatMXN } from '@/utils/formatters'

const auth = useAuthStore()
const puedeEditar = computed(() => auth.tieneRol(['Administrador', 'Bibliotecario']))
const cargando = ref(false)
const guardando = ref(false)
const modalAbierto = ref(false)
const multas = ref([])
const lectores = ref([])
const prestamos = ref([])
const tipos = ref([])
const filtros = reactive({ q: '', estado: '', fecha_inicio: '', fecha_fin: '' })
const form = reactive({
  id_usuario: '',
  id_prestamo: '',
  id_tipo_multa: '',
  monto: 0,
  fecha: hoy(),
  observaciones: '',
})

const columnas = [
  { data: 'id', title: 'Folio' },
  { data: 'fecha', name: 'fecha', title: 'Fecha' },
  { data: 'lector', title: 'Lector' },
  { data: 'tipo_multa', title: 'Tipo' },
  { data: 'id_prestamo', title: 'Préstamo' },
  { data: 'monto', name: 'monto', title: 'Monto' },
  { data: 'estado', name: 'estado', title: 'Estado' },
  { data: null, name: 'acciones', title: 'Acciones', orderable: false, searchable: false },
]

function hoy() {
  const fecha = new Date()
  const mes = String(fecha.getMonth() + 1).padStart(2, '0')
  const dia = String(fecha.getDate()).padStart(2, '0')
  return `${fecha.getFullYear()}-${mes}-${dia}`
}

function nombreLector(lector) {
  return [lector.nombre, lector.apellido_paterno, lector.apellido_materno].filter(Boolean).join(' ')
}

async function cargar() {
  cargando.value = true
  try {
    const res = await apiGet('/multas', filtros)
    multas.value = res.datos || []
  } catch (err) {
    await alertaError(err?.message || 'No se pudieron cargar las multas.')
  } finally {
    cargando.value = false
  }
}

async function limpiar() {
  filtros.q = ''
  filtros.estado = ''
  filtros.fecha_inicio = ''
  filtros.fecha_fin = ''
  await cargar()
}

async function abrirNueva() {
  Object.assign(form, {
    id_usuario: '',
    id_prestamo: '',
    id_tipo_multa: '',
    monto: 0,
    fecha: hoy(),
    observaciones: '',
  })
  prestamos.value = []
  modalAbierto.value = true
  try {
    const [usuarios, catalogos] = await Promise.all([
      apiGet('/usuarios', { activo: 1 }),
      apiGet('/catalogos/fijos'),
    ])
    lectores.value = usuarios.datos || []
    tipos.value = catalogos.datos?.tipos_multa || []
  } catch (err) {
    await alertaError(err?.message || 'No se pudieron cargar los catálogos.')
  }
}

async function cargarPrestamos() {
  form.id_prestamo = ''
  prestamos.value = []
  if (!form.id_usuario) return
  try {
    const res = await apiGet('/prestamos', { id_usuario: form.id_usuario })
    prestamos.value = res.datos || []
  } catch (err) {
    await alertaError(err?.message || 'No se pudieron cargar los préstamos del lector.')
  }
}

function aplicarMontoBase() {
  const tipo = tipos.value.find((item) => Number(item.id) === Number(form.id_tipo_multa))
  form.monto = tipo ? Number(tipo.monto_base) : 0
}

async function guardar() {
  if (!form.id_usuario || !form.id_prestamo || !form.id_tipo_multa) {
    await alertaError('Selecciona lector, préstamo y tipo de multa.')
    return
  }
  guardando.value = true
  try {
    const cuerpo = {
      id_usuario: Number(form.id_usuario),
      id_prestamo: Number(form.id_prestamo),
      id_tipo_multa: Number(form.id_tipo_multa),
      fecha: form.fecha,
      observaciones: form.observaciones,
    }
    if (form.monto !== '' && form.monto !== null) {
      cuerpo.monto = Number(form.monto)
    }
    const res = await apiPost('/multas', cuerpo)
    toastExito(res.mensaje || 'Multa registrada')
    modalAbierto.value = false
    await cargar()
    await refrescarContadores()
  } catch (err) {
    await alertaError(err?.message || 'No se pudo registrar la multa.')
  } finally {
    guardando.value = false
  }
}

async function cambiarEstado(fila, estado) {
  const ok = await confirmarAccion(
    estado === 'Pagada' ? 'Marcar como pagada' : 'Cancelar multa',
    `La multa #${fila.id} de ${formatMXN(fila.monto)} pasará a ${estado}. El monto no cambia.`,
    'Sí, actualizar'
  )
  if (!ok) return
  try {
    const res = await apiPatch(`/multas/${fila.id}/estado`, { estado })
    toastExito(res.mensaje || 'Estado actualizado')
    await cargar()
    await refrescarContadores()
  } catch (err) {
    await alertaError(err?.message || 'No se pudo cambiar el estado.')
  }
}

async function refrescarContadores() {
  try {
    const res = await apiGet('/dashboard/resumen')
    auth.actualizarContadores(res.datos?.contadores)
  } catch {
    // El listado ya quedó actualizado.
  }
}

onMounted(cargar)
</script>
