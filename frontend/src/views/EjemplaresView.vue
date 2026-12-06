<template>
  <div class="card card-clean">
    <div class="card-body">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h5 class="mb-0">Inventario de ejemplares físicos</h5>
        <button v-if="puedeEditar" class="btn btn-primary btn-sm" type="button" @click="abrirNuevo">
          <i class="bi bi-plus-lg me-1"></i>Registrar ejemplar
        </button>
      </div>

      <form class="row g-2 align-items-end mb-3" @submit.prevent="cargar">
        <div class="col-md-3">
          <label class="form-label" for="filtro-busqueda">Buscar</label>
          <input id="filtro-busqueda" v-model.trim="filtros.busqueda" class="form-control" placeholder="Código, título o ISBN" />
        </div>
        <div class="col-md-3">
          <label class="form-label" for="filtro-libro">Libro</label>
          <select id="filtro-libro" v-model="filtros.id_libro" class="form-select">
            <option value="">Todos</option>
            <option v-for="libro in libros" :key="libro.id" :value="libro.id">{{ libro.titulo }}</option>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label" for="filtro-estado">Estado</label>
          <select id="filtro-estado" v-model="filtros.id_estado" class="form-select">
            <option value="">Todos</option>
            <option v-for="estado in estados" :key="estado.id" :value="estado.id">{{ estado.nombre }}</option>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label" for="filtro-ubicacion">Ubicación</label>
          <input id="filtro-ubicacion" v-model.trim="filtros.ubicacion" class="form-control" placeholder="Estante" />
        </div>
        <div class="col-auto">
          <button class="btn btn-outline-primary" type="submit" :disabled="cargando">Buscar</button>
        </div>
        <div class="col-auto">
          <button class="btn btn-outline-secondary" type="button" :disabled="cargando" @click="limpiar">Limpiar</button>
        </div>
      </form>

      <div v-if="cargando" class="text-muted">Cargando ejemplares...</div>
      <DataTableWrapper v-else :data="ejemplares" :columns="columnas">
        <template #column-estado="{ rowData }">
          <StatusBadge tipo="ejemplar" :estado="rowData.estado" />
        </template>
        <template #column-fecha="{ rowData }">
          {{ formatFecha(rowData.fecha_adquisicion) }}
        </template>
        <template v-if="puedeEditar" #column-acciones="{ rowData }">
          <div class="text-nowrap">
            <button class="btn btn-outline-primary btn-sm me-1" type="button" @click="editar(rowData)">Editar</button>
            <button class="btn btn-outline-danger btn-sm" type="button" @click="eliminar(rowData)">Eliminar</button>
          </div>
        </template>
      </DataTableWrapper>
    </div>

    <ModalBase :visible="modalAbierto" :title="form.id ? 'Editar ejemplar' : 'Registrar ejemplar'" size="lg" @close="modalAbierto = false">
      <form id="form-ejemplar" @submit.prevent="guardar">
        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label" for="ej-codigo">Código de inventario</label>
            <input id="ej-codigo" v-model.trim="form.codigo_inventario" class="form-control" :class="{ 'is-invalid': errores.codigo_inventario }" />
            <div v-if="errores.codigo_inventario" class="invalid-feedback d-block">{{ errores.codigo_inventario }}</div>
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label" for="ej-estado">Estado</label>
            <select id="ej-estado" v-model="form.id_estado" class="form-select" :class="{ 'is-invalid': errores.id_estado }">
              <option value="">Selecciona</option>
              <option v-for="estado in estados" :key="estado.id" :value="estado.id">{{ estado.nombre }}</option>
            </select>
            <div v-if="errores.id_estado" class="invalid-feedback d-block">{{ errores.id_estado }}</div>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="ej-libro">Libro</label>
          <select id="ej-libro" v-model="form.id_libro" class="form-select" :class="{ 'is-invalid': errores.id_libro }">
            <option value="">Selecciona</option>
            <option v-for="libro in libros" :key="libro.id" :value="libro.id">{{ libro.titulo }}</option>
          </select>
          <div v-if="errores.id_libro" class="invalid-feedback d-block">{{ errores.id_libro }}</div>
        </div>
        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label" for="ej-ubicacion">Ubicación</label>
            <input id="ej-ubicacion" v-model.trim="form.ubicacion" class="form-control" :class="{ 'is-invalid': errores.ubicacion }" />
            <div v-if="errores.ubicacion" class="invalid-feedback d-block">{{ errores.ubicacion }}</div>
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label" for="ej-fecha">Fecha de adquisición</label>
            <input id="ej-fecha" v-model="form.fecha_adquisicion" type="date" class="form-control" :class="{ 'is-invalid': errores.fecha_adquisicion }" />
            <div v-if="errores.fecha_adquisicion" class="invalid-feedback d-block">{{ errores.fecha_adquisicion }}</div>
          </div>
        </div>
        <div class="mb-2">
          <label class="form-label" for="ej-obs">Observaciones</label>
          <textarea id="ej-obs" v-model.trim="form.observaciones" class="form-control" rows="2" :class="{ 'is-invalid': errores.observaciones }"></textarea>
          <div v-if="errores.observaciones" class="invalid-feedback d-block">{{ errores.observaciones }}</div>
        </div>
      </form>
      <template #footer>
        <button class="btn btn-outline-secondary" type="button" @click="modalAbierto = false">Cancelar</button>
        <button class="btn btn-primary" type="submit" form="form-ejemplar" :disabled="guardando">
          {{ guardando ? 'Guardando...' : 'Guardar' }}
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
import { apiDelete, apiGet, apiPost, apiPut } from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { alertaError, confirmarAccion, toastExito } from '@/utils/alerts'
import { formatFecha } from '@/utils/formatters'
import { esCodigoAlfanumerico } from '@/utils/validators'

const auth = useAuthStore()
const puedeEditar = computed(() => auth.tieneRol(['Administrador', 'Bibliotecario']))

const cargando = ref(false)
const guardando = ref(false)
const modalAbierto = ref(false)
const ejemplares = ref([])
const libros = ref([])
const estados = ref([])

const filtros = reactive({
  busqueda: '',
  id_libro: '',
  id_estado: '',
  ubicacion: '',
})

const form = reactive({
  id: null,
  codigo_inventario: '',
  id_libro: '',
  id_estado: 1,
  ubicacion: '',
  fecha_adquisicion: '',
  observaciones: '',
})

const errores = reactive({
  codigo_inventario: '',
  id_libro: '',
  id_estado: '',
  ubicacion: '',
  fecha_adquisicion: '',
  observaciones: '',
})

const columnas = computed(() => {
  const base = [
    { data: 'codigo_inventario', title: 'Código' },
    { data: 'titulo', title: 'Libro' },
    { data: 'isbn', title: 'ISBN', defaultContent: '—' },
    { data: 'ubicacion', title: 'Ubicación', defaultContent: '—' },
    { data: 'fecha_adquisicion', name: 'fecha', title: 'Adquisición' },
    { data: 'estado', name: 'estado', title: 'Estado' },
  ]
  if (puedeEditar.value) {
    base.push({
      data: null,
      name: 'acciones',
      title: 'Acciones',
      orderable: false,
      searchable: false,
      defaultContent: '',
    })
  }
  return base
})

function limpiarErrores() {
  Object.keys(errores).forEach((campo) => {
    errores[campo] = ''
  })
}

function aplicarErrores(err) {
  limpiarErrores()
  const detalle = err?.errores
  if (!detalle || typeof detalle !== 'object') return
  Object.entries(detalle).forEach(([campo, mensaje]) => {
    if (campo in errores) errores[campo] = String(mensaje)
  })
}

async function cargar() {
  cargando.value = true
  try {
    const res = await apiGet('/ejemplares', {
      busqueda: filtros.busqueda,
      id_libro: filtros.id_libro,
      id_estado: filtros.id_estado,
      ubicacion: filtros.ubicacion,
    })
    ejemplares.value = res.datos || []
  } catch (err) {
    await alertaError(err?.message || 'No se pudo cargar el inventario.')
  } finally {
    cargando.value = false
  }
}

async function limpiar() {
  filtros.busqueda = ''
  filtros.id_libro = ''
  filtros.id_estado = ''
  filtros.ubicacion = ''
  await cargar()
}

function abrirNuevo() {
  Object.assign(form, {
    id: null,
    codigo_inventario: '',
    id_libro: '',
    id_estado: 1,
    ubicacion: '',
    fecha_adquisicion: '',
    observaciones: '',
  })
  limpiarErrores()
  modalAbierto.value = true
}

function editar(fila) {
  Object.assign(form, {
    id: fila.id,
    codigo_inventario: fila.codigo_inventario || '',
    id_libro: fila.id_libro,
    id_estado: fila.id_estado,
    ubicacion: fila.ubicacion || '',
    fecha_adquisicion: fila.fecha_adquisicion ? String(fila.fecha_adquisicion).slice(0, 10) : '',
    observaciones: fila.observaciones || '',
  })
  limpiarErrores()
  modalAbierto.value = true
}

function validar() {
  limpiarErrores()
  if (!form.codigo_inventario) {
    errores.codigo_inventario = 'El código de inventario es obligatorio.'
  } else if (form.codigo_inventario.length > 40) {
    errores.codigo_inventario = 'El código de inventario no puede superar 40 caracteres.'
  } else if (!esCodigoAlfanumerico(form.codigo_inventario)) {
    errores.codigo_inventario = 'El código solo puede contener letras, números y guiones (sin espacios).'
  }
  if (!form.id_libro) errores.id_libro = 'Selecciona un libro.'
  if (!form.id_estado) errores.id_estado = 'Selecciona un estado.'
  return !Object.values(errores).some(Boolean)
}

async function guardar() {
  if (!validar()) {
    await alertaError('Revisa los campos marcados.', 'Datos incompletos')
    return
  }
  guardando.value = true
  const cuerpo = {
    codigo_inventario: form.codigo_inventario,
    id_libro: Number(form.id_libro),
    id_estado: Number(form.id_estado),
    ubicacion: form.ubicacion,
    fecha_adquisicion: form.fecha_adquisicion || null,
    observaciones: form.observaciones,
  }
  try {
    const res = form.id
      ? await apiPut(`/ejemplares/${form.id}`, cuerpo)
      : await apiPost('/ejemplares', cuerpo)
    toastExito(res.mensaje || 'Ejemplar guardado')
    modalAbierto.value = false
    await cargar()
  } catch (err) {
    aplicarErrores(err)
    await alertaError(err?.message || 'No se pudo guardar el ejemplar.')
  } finally {
    guardando.value = false
  }
}

async function eliminar(fila) {
  const ok = await confirmarAccion(
    '¿Eliminar ejemplar?',
    `Se eliminará ${fila.codigo_inventario} solo si no tiene historial de préstamos o devoluciones.`,
    'Sí, eliminar'
  )
  if (!ok) return
  try {
    const res = await apiDelete(`/ejemplares/${fila.id}`)
    toastExito(res.mensaje || 'Ejemplar eliminado')
    await cargar()
  } catch (err) {
    await alertaError(err?.message || 'No se pudo eliminar el ejemplar.')
  }
}

onMounted(async () => {
  try {
    const [librosRes, fijosRes] = await Promise.all([
      apiGet('/libros'),
      apiGet('/catalogos/fijos'),
    ])
    libros.value = librosRes.datos || []
    estados.value = fijosRes.datos?.estados_ejemplar || []
  } catch (err) {
    await alertaError(err?.message || 'No se pudieron cargar los catálogos del inventario.')
  }
  await cargar()
})
</script>
