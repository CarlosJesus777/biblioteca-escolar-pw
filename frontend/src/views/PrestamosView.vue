<template>
  <div class="card card-clean">
    <div class="card-body">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h5 class="mb-0">Gestión de préstamos</h5>
        <button class="btn btn-primary btn-sm" type="button" @click="abrirNuevo">
          <i class="bi bi-plus-lg me-1"></i>Nuevo préstamo
        </button>
      </div>

      <form class="row g-2 align-items-end mb-3" @submit.prevent="cargar">
        <div class="col-md-3">
          <label class="form-label">Lector</label>
          <input v-model.trim="filtros.q" class="form-control" placeholder="Nombre o número de control" />
        </div>
        <div class="col-md-2">
          <label class="form-label">Estado</label>
          <select v-model="filtros.id_estado" class="form-select">
            <option value="">Todos</option>
            <option v-for="estado in estados" :key="estado.id" :value="estado.id">{{ estado.nombre }}</option>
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

      <div v-if="cargando" class="text-muted">Cargando préstamos...</div>
      <DataTableWrapper v-else :data="prestamos" :columns="columnas">
        <template #column-fecha="{ rowData }">{{ formatFecha(rowData.fecha_prestamo) }}</template>
        <template #column-limite="{ rowData }">{{ formatFecha(rowData.fecha_limite) }}</template>
        <template #column-estado="{ rowData }">
          <StatusBadge tipo="prestamo" :estado="rowData.estado" />
        </template>
        <template #column-acciones="{ rowData }">
          <button class="btn btn-outline-primary btn-sm" type="button" @click="verDetalle(rowData)">Detalle</button>
        </template>
      </DataTableWrapper>
    </div>

    <ModalBase :visible="modalNuevo" title="Nuevo préstamo" size="lg" @close="modalNuevo = false">
      <form id="form-prestamo" @submit.prevent="guardar">
        <div class="row">
          <div class="col-md-7 mb-3">
            <label class="form-label" for="prestamo-lector">Lector</label>
            <select id="prestamo-lector" v-model="form.id_usuario" class="form-select" @change="consultarLector">
              <option value="">Selecciona</option>
              <option v-for="lector in lectores" :key="lector.id" :value="lector.id">
                {{ lector.numero_control || 'S/C' }} — {{ nombreLector(lector) }}
              </option>
            </select>
          </div>
          <div class="col-md-5 mb-3">
            <label class="form-label" for="prestamo-fecha">Fecha de préstamo</label>
            <input id="prestamo-fecha" v-model="form.fecha_prestamo" type="date" class="form-control" />
          </div>
        </div>

        <div v-if="resumen" class="border rounded p-3 mb-3 bg-light">
          <div class="d-flex flex-wrap gap-3 small">
            <span>Tipo: <strong>{{ resumen.tipo_usuario }}</strong></span>
            <span>Días: <strong>{{ resumen.dias_prestamo }}</strong></span>
            <span>Límite: <strong>{{ resumen.limite_ejemplares }}</strong></span>
            <span>Pendientes: <strong>{{ resumen.ejemplares_pendientes }}</strong></span>
            <span>Fecha límite: <strong>{{ formatFecha(fechaLimite) }}</strong></span>
          </div>
          <div v-if="resumen.prestamos_vencidos > 0" class="alert alert-danger py-2 mt-2 mb-0">
            Este lector tiene {{ resumen.prestamos_vencidos }} préstamo(s) vencido(s). No se puede registrar otro préstamo.
          </div>
          <div v-else-if="resumen.multas_pendientes > 0" class="alert alert-warning py-2 mt-2 mb-0">
            Tiene {{ resumen.multas_pendientes }} multa(s) pendiente(s) por {{ formatMXN(resumen.monto_multas_pendientes) }}.
            El préstamo sí está permitido.
          </div>
        </div>

        <div class="mb-2">
          <label class="form-label">Ejemplares disponibles</label>
          <div class="input-group">
            <input v-model.trim="busquedaEjemplar" class="form-control" placeholder="Código o título" @keyup.enter.prevent="buscarEjemplares" />
            <button class="btn btn-outline-primary" type="button" @click="buscarEjemplares">Buscar</button>
          </div>
          <div class="list-group mt-2" style="max-height: 140px; overflow: auto">
            <button
              v-for="item in disponibles"
              :key="item.id"
              type="button"
              class="list-group-item list-group-item-action py-2"
              @click="agregarEjemplar(item)"
            >
              {{ item.codigo_inventario }} — {{ item.titulo }}
            </button>
            <div v-if="disponibles.length === 0" class="text-muted small p-2">Busca un ejemplar para agregarlo al préstamo.</div>
          </div>
        </div>

        <div class="mb-3">
          <div class="fw-semibold mb-1">Carrito ({{ form.ejemplares.length }})</div>
          <div v-if="form.ejemplares.length === 0" class="text-muted small">Aún no hay ejemplares seleccionados.</div>
          <ul v-else class="list-group">
            <li v-for="item in form.ejemplares" :key="item.id" class="list-group-item d-flex justify-content-between align-items-center">
              <span>{{ item.codigo_inventario }} — {{ item.titulo }}</span>
              <button class="btn btn-sm btn-outline-danger" type="button" @click="quitarEjemplar(item.id)">Quitar</button>
            </li>
          </ul>
          <div v-if="excedeLimite" class="text-danger small mt-1">
            El carrito supera el límite disponible del lector.
          </div>
        </div>

        <div class="mb-2">
          <label class="form-label" for="prestamo-obs">Observaciones</label>
          <textarea id="prestamo-obs" v-model.trim="form.observaciones" class="form-control" rows="2"></textarea>
        </div>
      </form>
      <template #footer>
        <button class="btn btn-outline-secondary" type="button" @click="modalNuevo = false">Cancelar</button>
        <button class="btn btn-primary" type="submit" form="form-prestamo" :disabled="guardando || bloqueado">
          {{ guardando ? 'Guardando...' : 'Registrar préstamo' }}
        </button>
      </template>
    </ModalBase>

    <ModalBase :visible="modalDetalle" title="Detalle del préstamo" size="lg" @close="modalDetalle = false">
      <div v-if="detalle">
        <p class="mb-1"><strong>{{ detalle.lector }}</strong> · {{ detalle.numero_control || 'Sin control' }}</p>
        <p class="mb-1">{{ formatFecha(detalle.fecha_prestamo) }} al {{ formatFecha(detalle.fecha_limite) }}</p>
        <p class="mb-3"><StatusBadge tipo="prestamo" :estado="detalle.estado" /> · {{ detalle.pendientes }} pendiente(s) de {{ detalle.total_ejemplares }}</p>
        <ul class="list-group mb-3">
          <li v-for="item in detalle.ejemplares || []" :key="item.id_ejemplar" class="list-group-item d-flex justify-content-between">
            <span>{{ item.codigo_inventario }} — {{ item.titulo }}</span>
            <span>{{ item.devuelto ? `Devuelto (${item.condicion_entrega})` : 'Pendiente' }}</span>
          </li>
        </ul>
        <div v-if="puedeEditar">
          <label class="form-label" for="detalle-obs">Observaciones</label>
          <textarea id="detalle-obs" v-model.trim="detalle.observaciones" class="form-control" rows="2"></textarea>
        </div>
      </div>
      <template #footer>
        <button class="btn btn-outline-secondary" type="button" @click="modalDetalle = false">Cerrar</button>
        <button v-if="puedeEditar && detalle" class="btn btn-primary" type="button" :disabled="guardando" @click="guardarObservaciones">
          Guardar notas
        </button>
        <button v-if="puedeCancelar" class="btn btn-outline-danger" type="button" :disabled="guardando" @click="cancelarPrestamo">
          Cancelar préstamo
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
import { apiGet, apiPost, apiPut } from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { alertaAdvertencia, alertaError, confirmarAccion, toastExito } from '@/utils/alerts'
import { formatFecha, formatMXN } from '@/utils/formatters'

const auth = useAuthStore()
const puedeEditar = computed(() => auth.tieneRol(['Administrador', 'Bibliotecario']))

const cargando = ref(false)
const guardando = ref(false)
const prestamos = ref([])
const lectores = ref([])
const estados = ref([])
const disponibles = ref([])
const busquedaEjemplar = ref('')
const resumen = ref(null)
const detalle = ref(null)
const modalNuevo = ref(false)
const modalDetalle = ref(false)

const filtros = reactive({ q: '', id_estado: '', fecha_inicio: '', fecha_fin: '' })
const form = reactive({
  id_usuario: '',
  fecha_prestamo: hoy(),
  observaciones: '',
  ejemplares: [],
})

const columnas = [
  { data: 'id', title: 'Folio' },
  { data: 'fecha_prestamo', name: 'fecha', title: 'Préstamo' },
  { data: 'lector', title: 'Lector' },
  { data: 'fecha_limite', name: 'limite', title: 'Límite' },
  { data: 'total_ejemplares', title: 'Ejemplares' },
  { data: 'pendientes', title: 'Pendientes' },
  { data: 'estado', name: 'estado', title: 'Estado' },
  { data: null, name: 'acciones', title: 'Acciones', orderable: false, searchable: false, defaultContent: '' },
]

const fechaLimite = computed(() => {
  if (!resumen.value || !form.fecha_prestamo) return ''
  const base = new Date(`${form.fecha_prestamo}T00:00:00`)
  if (Number.isNaN(base.getTime())) return ''
  base.setDate(base.getDate() + Number(resumen.value.dias_prestamo || 0))
  const mes = String(base.getMonth() + 1).padStart(2, '0')
  const dia = String(base.getDate()).padStart(2, '0')
  return `${base.getFullYear()}-${mes}-${dia}`
})

const espacios = computed(() => {
  if (!resumen.value) return 0
  return Math.max(0, Number(resumen.value.limite_ejemplares) - Number(resumen.value.ejemplares_pendientes))
})

const excedeLimite = computed(() => resumen.value && form.ejemplares.length > espacios.value)
const bloqueado = computed(() => !resumen.value || resumen.value.prestamos_vencidos > 0 || resumen.value.activo !== 1 || form.ejemplares.length === 0 || excedeLimite.value)
const puedeCancelar = computed(() => puedeEditar.value && detalle.value && detalle.value.id_estado === 1 && detalle.value.pendientes === detalle.value.total_ejemplares)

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
    const res = await apiGet('/prestamos', filtros)
    prestamos.value = res.datos || []
  } catch (err) {
    await alertaError(err?.message || 'No se pudieron cargar los préstamos.')
  } finally {
    cargando.value = false
  }
}

async function limpiar() {
  filtros.q = ''
  filtros.id_estado = ''
  filtros.fecha_inicio = ''
  filtros.fecha_fin = ''
  await cargar()
}

function abrirNuevo() {
  resumen.value = null
  disponibles.value = []
  busquedaEjemplar.value = ''
  Object.assign(form, { id_usuario: '', fecha_prestamo: hoy(), observaciones: '', ejemplares: [] })
  modalNuevo.value = true
}

async function consultarLector() {
  resumen.value = null
  form.ejemplares = []
  if (!form.id_usuario) return
  try {
    const res = await apiGet(`/usuarios/${form.id_usuario}/resumen-prestamos`)
    resumen.value = res.datos
    if (res.datos.prestamos_vencidos > 0) {
      await alertaError('Tiene préstamos vencidos. No se puede registrar un préstamo nuevo.', 'Préstamo bloqueado')
    } else if (res.datos.multas_pendientes > 0) {
      await alertaAdvertencia(
        `Tiene multas pendientes por ${formatMXN(res.datos.monto_multas_pendientes)}. El préstamo se permite.`,
        'Multas pendientes'
      )
    }
  } catch (err) {
    await alertaError(err?.message || 'No se pudo consultar al lector.')
  }
}

async function buscarEjemplares() {
  try {
    const res = await apiGet('/ejemplares/disponibles', { busqueda: busquedaEjemplar.value })
    disponibles.value = res.datos || []
  } catch (err) {
    await alertaError(err?.message || 'No se pudieron buscar ejemplares.')
  }
}

function agregarEjemplar(item) {
  if (!resumen.value) {
    alertaError('Selecciona primero un lector.')
    return
  }
  if (form.ejemplares.some((actual) => actual.id === item.id)) return
  if (form.ejemplares.length >= espacios.value) {
    alertaError('El lector ya alcanzó su límite de ejemplares.')
    return
  }
  form.ejemplares.push(item)
}

function quitarEjemplar(id) {
  form.ejemplares = form.ejemplares.filter((item) => item.id !== id)
}

async function guardar() {
  if (bloqueado.value) {
    await alertaError('Revisa el lector, sus vencidos y el límite de ejemplares.', 'No se puede prestar')
    return
  }
  guardando.value = true
  try {
    const res = await apiPost('/prestamos', {
      id_usuario: Number(form.id_usuario),
      fecha_prestamo: form.fecha_prestamo,
      fecha_limite: fechaLimite.value,
      observaciones: form.observaciones,
      ejemplares: form.ejemplares.map((item) => item.id),
    })
    toastExito(res.mensaje || 'Préstamo registrado')
    modalNuevo.value = false
    await cargar()
  } catch (err) {
    await alertaError(err?.message || 'No se pudo registrar el préstamo.')
  } finally {
    guardando.value = false
  }
}

async function verDetalle(fila) {
  try {
    const res = await apiGet(`/prestamos/${fila.id}`)
    detalle.value = res.datos
    modalDetalle.value = true
  } catch (err) {
    await alertaError(err?.message || 'No se pudo abrir el préstamo.')
  }
}

async function guardarObservaciones() {
  guardando.value = true
  try {
    const res = await apiPut(`/prestamos/${detalle.value.id}`, { observaciones: detalle.value.observaciones || '' })
    detalle.value = res.datos
    toastExito(res.mensaje || 'Préstamo actualizado')
    await cargar()
  } catch (err) {
    await alertaError(err?.message || 'No se pudo actualizar el préstamo.')
  } finally {
    guardando.value = false
  }
}

async function cancelarPrestamo() {
  const ok = await confirmarAccion(
    '¿Cancelar préstamo?',
    'Los ejemplares volverán a estar disponibles. No se puede cancelar si ya hubo una devolución.',
    'Sí, cancelar'
  )
  if (!ok) return
  guardando.value = true
  try {
    const res = await apiPost(`/prestamos/${detalle.value.id}/cancelar`, {})
    toastExito(res.mensaje || 'Préstamo cancelado')
    modalDetalle.value = false
    await cargar()
  } catch (err) {
    await alertaError(err?.message || 'No se pudo cancelar el préstamo.')
  } finally {
    guardando.value = false
  }
}

onMounted(async () => {
  try {
    const [usuariosRes, fijosRes] = await Promise.all([
      apiGet('/usuarios', { activo: 1 }),
      apiGet('/catalogos/fijos'),
    ])
    lectores.value = usuariosRes.datos || []
    estados.value = fijosRes.datos?.estados_prestamo || []
  } catch (err) {
    await alertaError(err?.message || 'No se pudieron cargar los catálogos del préstamo.')
  }
  await cargar()
})
</script>
