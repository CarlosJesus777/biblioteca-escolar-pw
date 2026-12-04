<template>
  <div class="card card-clean">
    <div class="card-body">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h5 class="mb-0">Gestión de reservaciones</h5>
        <button class="btn btn-primary btn-sm" type="button" @click="abrirNueva">
          <i class="bi bi-bookmark-plus me-1"></i>Nueva reservación
        </button>
      </div>

      <form class="row g-2 align-items-end mb-3" @submit.prevent="cargar">
        <div class="col-md-4">
          <label class="form-label">Buscar</label>
          <input v-model.trim="filtros.q" class="form-control" placeholder="Lector, control o título" />
        </div>
        <div class="col-md-3">
          <label class="form-label">Estado</label>
          <select v-model="filtros.estado" class="form-select">
            <option value="">Todos</option>
            <option v-for="estado in estados" :key="estado" :value="estado">{{ estado }}</option>
          </select>
        </div>
        <div class="col-auto">
          <button class="btn btn-outline-primary" type="submit" :disabled="cargando">Buscar</button>
        </div>
        <div class="col-auto">
          <button class="btn btn-outline-secondary" type="button" @click="limpiar">Limpiar</button>
        </div>
      </form>

      <div v-if="cargando" class="text-muted">Cargando reservaciones...</div>
      <DataTableWrapper v-else :data="reservaciones" :columns="columnas">
        <template #column-fecha="{ rowData }">{{ formatFecha(rowData.fecha_reservacion) }}</template>
        <template #column-vence="{ rowData }">{{ formatFecha(rowData.fecha_vencimiento) }}</template>
        <template #column-estado="{ rowData }">
          <StatusBadge tipo="reservacion" :estado="rowData.estado" />
        </template>
        <template #column-acciones="{ rowData }">
          <div class="d-flex flex-wrap gap-1">
            <button
              v-for="accion in accionesDe(rowData.estado)"
              :key="accion.estado"
              class="btn btn-sm"
              :class="accion.clase"
              type="button"
              @click="cambiarEstado(rowData, accion.estado)"
            >
              {{ accion.texto }}
            </button>
          </div>
        </template>
      </DataTableWrapper>
    </div>

    <ModalBase :visible="modalAbierto" title="Nueva reservación" @close="modalAbierto = false">
      <form id="form-reservacion" @submit.prevent="guardar">
        <div class="mb-3">
          <label class="form-label" for="res-lector">Lector activo</label>
          <select id="res-lector" v-model="form.id_usuario" class="form-select">
            <option value="">Selecciona</option>
            <option v-for="lector in lectores" :key="lector.id" :value="lector.id">
              {{ lector.numero_control || 'S/C' }} — {{ nombreLector(lector) }}
            </option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label" for="res-libro">Título sin ejemplares disponibles</label>
          <select id="res-libro" v-model="form.id_libro" class="form-select">
            <option value="">Selecciona</option>
            <option v-for="libro in libros" :key="libro.id" :value="libro.id">{{ libro.titulo }}</option>
          </select>
          <div class="form-text">Solo se reservan títulos con 0 ejemplares disponibles. La vigencia es de 7 días.</div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="res-fecha">Fecha de reservación</label>
          <input id="res-fecha" v-model="form.fecha_reservacion" type="date" class="form-control" />
        </div>
        <div class="mb-2">
          <label class="form-label" for="res-obs">Observaciones</label>
          <textarea id="res-obs" v-model.trim="form.observaciones" class="form-control" rows="2" maxlength="200"></textarea>
        </div>
      </form>
      <template #footer>
        <button class="btn btn-outline-secondary" type="button" @click="modalAbierto = false">Cancelar</button>
        <button class="btn btn-primary" type="submit" form="form-reservacion" :disabled="guardando">
          {{ guardando ? 'Guardando...' : 'Registrar reservación' }}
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
import { useAuthStore } from '@/stores/auth'
import { alertaError, confirmarAccion, toastExito } from '@/utils/alerts'
import { formatFecha } from '@/utils/formatters'

const auth = useAuthStore()
const cargando = ref(false)
const guardando = ref(false)
const modalAbierto = ref(false)
const reservaciones = ref([])
const lectores = ref([])
const libros = ref([])
const filtros = reactive({ q: '', estado: '' })
const form = reactive({ id_usuario: '', id_libro: '', fecha_reservacion: hoy(), observaciones: '' })
const estados = ['Pendiente', 'Disponible', 'Atendida', 'Cancelada', 'Vencida']
const transiciones = {
  Pendiente: [
    { estado: 'Disponible', texto: 'Disponible', clase: 'btn-outline-info' },
    { estado: 'Cancelada', texto: 'Cancelar', clase: 'btn-outline-secondary' },
    { estado: 'Vencida', texto: 'Vencer', clase: 'btn-outline-danger' },
  ],
  Disponible: [
    { estado: 'Atendida', texto: 'Atendida', clase: 'btn-outline-success' },
    { estado: 'Cancelada', texto: 'Cancelar', clase: 'btn-outline-secondary' },
    { estado: 'Vencida', texto: 'Vencer', clase: 'btn-outline-danger' },
  ],
}

const columnas = [
  { data: 'id', title: 'Folio' },
  { data: 'fecha_reservacion', name: 'fecha', title: 'Reservación' },
  { data: 'fecha_vencimiento', name: 'vence', title: 'Vence' },
  { data: 'lector', title: 'Lector' },
  { data: 'titulo', title: 'Título' },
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

function accionesDe(estado) {
  return transiciones[estado] || []
}

async function cargar() {
  cargando.value = true
  try {
    const res = await apiGet('/reservaciones', filtros)
    reservaciones.value = res.datos || []
  } catch (err) {
    await alertaError(err?.message || 'No se pudieron cargar las reservaciones.')
  } finally {
    cargando.value = false
  }
}

async function limpiar() {
  filtros.q = ''
  filtros.estado = ''
  await cargar()
}

async function abrirNueva() {
  Object.assign(form, { id_usuario: '', id_libro: '', fecha_reservacion: hoy(), observaciones: '' })
  modalAbierto.value = true
  try {
    const [usuarios, catalogo] = await Promise.all([
      apiGet('/usuarios', { activo: 1 }),
      apiGet('/libros', { disponibilidad: 'agotado' }),
    ])
    lectores.value = usuarios.datos || []
    libros.value = catalogo.datos || []
  } catch (err) {
    await alertaError(err?.message || 'No se pudieron cargar lectores y títulos.')
  }
}

async function guardar() {
  if (!form.id_usuario || !form.id_libro) {
    await alertaError('Selecciona el lector y un título sin ejemplares disponibles.')
    return
  }
  guardando.value = true
  try {
    const res = await apiPost('/reservaciones', {
      id_usuario: Number(form.id_usuario),
      id_libro: Number(form.id_libro),
      fecha_reservacion: form.fecha_reservacion,
      observaciones: form.observaciones,
    })
    toastExito(res.mensaje || 'Reservación registrada')
    modalAbierto.value = false
    await cargar()
    await refrescarContadores()
  } catch (err) {
    await alertaError(err?.message || 'No se pudo registrar la reservación.')
  } finally {
    guardando.value = false
  }
}

async function cambiarEstado(fila, estado) {
  const ok = await confirmarAccion(
    'Cambiar estado',
    `La reservación #${fila.id} pasará de ${fila.estado} a ${estado}.`,
    'Sí, cambiar'
  )
  if (!ok) return
  try {
    const res = await apiPost(`/reservaciones/${fila.id}/estado`, { estado })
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
