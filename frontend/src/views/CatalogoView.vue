<template>
  <div class="card card-clean">
    <div class="card-header bg-white">
      <ul class="nav nav-tabs card-header-tabs">
        <li class="nav-item" v-for="tab in tabs" :key="tab.id">
          <button class="nav-link" :class="{ active: tabActiva === tab.id }" type="button" @click="tabActiva = tab.id">
            {{ tab.label }}
          </button>
        </li>
      </ul>
    </div>
    <div class="card-body">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h5 class="mb-0">{{ tituloActivo }}</h5>
        <button v-if="puedeEditar" class="btn btn-primary btn-sm" type="button" @click="abrirNuevo">
          <i class="bi bi-plus-lg me-1"></i>Nuevo registro
        </button>
      </div>

      <form class="row g-2 align-items-end mb-3" @submit.prevent="cargarActiva">
        <div class="col-md-4">
          <label class="form-label">Buscar</label>
          <input v-model.trim="filtros.q" class="form-control" placeholder="Título, autor, ISBN, nombre..." />
        </div>
        <template v-if="tabActiva === 'libros'">
          <div class="col-md-3">
            <label class="form-label">Editorial</label>
            <select v-model="filtros.id_editorial" class="form-select">
              <option value="">Todas</option>
              <option v-for="item in editoriales" :key="item.id" :value="item.id">{{ item.nombre }}</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Categoría</label>
            <select v-model="filtros.id_categoria" class="form-select">
              <option value="">Todas</option>
              <option v-for="item in categorias" :key="item.id" :value="item.id">{{ item.nombre }}</option>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Disponibilidad</label>
            <select v-model="filtros.disponibilidad" class="form-select">
              <option value="">Todas</option>
              <option value="disponible">Con ejemplares disponibles</option>
              <option value="agotado">Sin ejemplares disponibles</option>
            </select>
          </div>
        </template>
        <div class="col-auto">
          <button class="btn btn-outline-primary" type="submit" :disabled="cargando">Buscar</button>
        </div>
        <div class="col-auto">
          <button class="btn btn-outline-secondary" type="button" :disabled="cargando" @click="limpiarFiltros">Limpiar</button>
        </div>
      </form>

      <div v-if="cargando" class="text-muted">Cargando registros...</div>

      <DataTableWrapper v-else-if="tabActiva === 'libros'" :data="libros" :columns="columnasLibros">
        <template #column-disponibles="{ rowData }">
          <span :class="rowData.disponibles > 0 ? 'text-success fw-semibold' : 'text-danger fw-semibold'">
            {{ rowData.disponibles }} / {{ rowData.total_ejemplares }}
          </span>
        </template>
        <template v-if="puedeEditar" #column-acciones="{ rowData }">
          <div class="text-nowrap">
            <button class="btn btn-outline-primary btn-sm me-1" type="button" @click="editarLibro(rowData)">Editar</button>
            <button class="btn btn-outline-danger btn-sm" type="button" @click="eliminarLibro(rowData)">Eliminar</button>
          </div>
        </template>
      </DataTableWrapper>

      <DataTableWrapper v-else-if="tabActiva === 'autores'" :data="autores" :columns="columnasAutores">
        <template v-if="puedeEditar" #column-acciones="{ rowData }">
          <div class="text-nowrap">
            <button class="btn btn-outline-primary btn-sm me-1" type="button" @click="editarSimple('autores', rowData)">Editar</button>
            <button class="btn btn-outline-danger btn-sm" type="button" @click="eliminarSimple('autores', rowData)">Eliminar</button>
          </div>
        </template>
      </DataTableWrapper>

      <DataTableWrapper v-else-if="tabActiva === 'editoriales'" :data="editoriales" :columns="columnasEditoriales">
        <template v-if="puedeEditar" #column-acciones="{ rowData }">
          <div class="text-nowrap">
            <button class="btn btn-outline-primary btn-sm me-1" type="button" @click="editarSimple('editoriales', rowData)">Editar</button>
            <button class="btn btn-outline-danger btn-sm" type="button" @click="eliminarSimple('editoriales', rowData)">Eliminar</button>
          </div>
        </template>
      </DataTableWrapper>

      <DataTableWrapper v-else :data="categorias" :columns="columnasCategorias">
        <template v-if="puedeEditar" #column-acciones="{ rowData }">
          <div class="text-nowrap">
            <button class="btn btn-outline-primary btn-sm me-1" type="button" @click="editarSimple('categorias', rowData)">Editar</button>
            <button class="btn btn-outline-danger btn-sm" type="button" @click="eliminarSimple('categorias', rowData)">Eliminar</button>
          </div>
        </template>
      </DataTableWrapper>
    </div>

    <ModalBase :visible="modalLibro" :title="formLibro.id ? 'Editar libro' : 'Nuevo libro'" size="lg" @close="modalLibro = false">
      <form id="form-libro" @submit.prevent="guardarLibro">
        <div class="mb-3">
          <label class="form-label" for="libro-titulo">Título</label>
          <input id="libro-titulo" v-model.trim="formLibro.titulo" class="form-control" :class="{ 'is-invalid': erroresLibro.titulo }" />
          <div v-if="erroresLibro.titulo" class="invalid-feedback d-block">{{ erroresLibro.titulo }}</div>
        </div>
        <div class="row">
          <div class="col-md-4 mb-3">
            <label class="form-label" for="libro-isbn">ISBN</label>
            <input id="libro-isbn" v-model.trim="formLibro.isbn" class="form-control" :class="{ 'is-invalid': erroresLibro.isbn }" />
            <div v-if="erroresLibro.isbn" class="invalid-feedback d-block">{{ erroresLibro.isbn }}</div>
          </div>
          <div class="col-md-4 mb-3">
            <label class="form-label" for="libro-anio">Año</label>
            <input id="libro-anio" v-model="formLibro.anio_publicacion" type="number" min="1000" max="2100" class="form-control" :class="{ 'is-invalid': erroresLibro.anio_publicacion }" />
            <div v-if="erroresLibro.anio_publicacion" class="invalid-feedback d-block">{{ erroresLibro.anio_publicacion }}</div>
          </div>
          <div class="col-md-4 mb-3">
            <label class="form-label" for="libro-edicion">Edición</label>
            <input id="libro-edicion" v-model.trim="formLibro.edicion" class="form-control" :class="{ 'is-invalid': erroresLibro.edicion }" />
            <div v-if="erroresLibro.edicion" class="invalid-feedback d-block">{{ erroresLibro.edicion }}</div>
          </div>
        </div>
        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label" for="libro-editorial">Editorial</label>
            <select id="libro-editorial" v-model="formLibro.id_editorial" class="form-select" :class="{ 'is-invalid': erroresLibro.id_editorial }">
              <option value="">Selecciona</option>
              <option v-for="item in editoriales" :key="item.id" :value="item.id">{{ item.nombre }}</option>
            </select>
            <div v-if="erroresLibro.id_editorial" class="invalid-feedback d-block">{{ erroresLibro.id_editorial }}</div>
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label" for="libro-categoria">Categoría</label>
            <select id="libro-categoria" v-model="formLibro.id_categoria" class="form-select" :class="{ 'is-invalid': erroresLibro.id_categoria }">
              <option value="">Selecciona</option>
              <option v-for="item in categorias" :key="item.id" :value="item.id">{{ item.nombre }}</option>
            </select>
            <div v-if="erroresLibro.id_categoria" class="invalid-feedback d-block">{{ erroresLibro.id_categoria }}</div>
          </div>
        </div>
        <div class="mb-2">
          <label class="form-label">Autores</label>
          <div class="border rounded p-2" style="max-height: 180px; overflow: auto" :class="{ 'border-danger': erroresLibro.autores_ids }">
            <div v-if="autores.length === 0" class="text-muted small">No hay autores registrados.</div>
            <div v-for="autor in autores" :key="autor.id" class="form-check">
              <input
                :id="`autor-${autor.id}`"
                class="form-check-input"
                type="checkbox"
                :checked="formLibro.autores_ids.includes(autor.id)"
                @change="toggleAutor(autor.id)"
              />
              <label class="form-check-label" :for="`autor-${autor.id}`">{{ nombreAutor(autor) }}</label>
            </div>
          </div>
          <div v-if="erroresLibro.autores_ids" class="text-danger small mt-1">{{ erroresLibro.autores_ids }}</div>
        </div>
      </form>
      <template #footer>
        <button class="btn btn-outline-secondary" type="button" @click="modalLibro = false">Cancelar</button>
        <button class="btn btn-primary" type="submit" form="form-libro" :disabled="guardando">
          {{ guardando ? 'Guardando...' : 'Guardar' }}
        </button>
      </template>
    </ModalBase>

    <ModalBase :visible="modalSimple" :title="tituloModalSimple" @close="modalSimple = false">
      <form id="form-simple" @submit.prevent="guardarSimple">
        <div class="mb-3">
          <label class="form-label" for="simple-nombre">Nombre</label>
          <input id="simple-nombre" v-model.trim="formSimple.nombre" class="form-control" :class="{ 'is-invalid': erroresSimple.nombre }" />
          <div v-if="erroresSimple.nombre" class="invalid-feedback d-block">{{ erroresSimple.nombre }}</div>
        </div>
        <div v-if="tipoSimple === 'autores'" class="mb-3">
          <label class="form-label" for="simple-apellido">Apellido</label>
          <input id="simple-apellido" v-model.trim="formSimple.apellido" class="form-control" :class="{ 'is-invalid': erroresSimple.apellido }" />
          <div v-if="erroresSimple.apellido" class="invalid-feedback d-block">{{ erroresSimple.apellido }}</div>
        </div>
        <div v-if="tipoSimple === 'autores'" class="mb-3">
          <label class="form-label" for="simple-nacionalidad">Nacionalidad</label>
          <input id="simple-nacionalidad" v-model.trim="formSimple.nacionalidad" class="form-control" :class="{ 'is-invalid': erroresSimple.nacionalidad }" />
          <div v-if="erroresSimple.nacionalidad" class="invalid-feedback d-block">{{ erroresSimple.nacionalidad }}</div>
        </div>
        <div v-if="tipoSimple === 'editoriales'" class="mb-3">
          <label class="form-label" for="simple-pais">País</label>
          <input id="simple-pais" v-model.trim="formSimple.pais" class="form-control" :class="{ 'is-invalid': erroresSimple.pais }" />
          <div v-if="erroresSimple.pais" class="invalid-feedback d-block">{{ erroresSimple.pais }}</div>
        </div>
        <div v-if="tipoSimple === 'categorias'" class="mb-3">
          <label class="form-label" for="simple-descripcion">Descripción</label>
          <textarea id="simple-descripcion" v-model.trim="formSimple.descripcion" class="form-control" rows="3" :class="{ 'is-invalid': erroresSimple.descripcion }"></textarea>
          <div v-if="erroresSimple.descripcion" class="invalid-feedback d-block">{{ erroresSimple.descripcion }}</div>
        </div>
      </form>
      <template #footer>
        <button class="btn btn-outline-secondary" type="button" @click="modalSimple = false">Cancelar</button>
        <button class="btn btn-primary" type="submit" form="form-simple" :disabled="guardando">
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
import { apiDelete, apiGet, apiPost, apiPut } from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { alertaError, confirmarAccion, toastExito } from '@/utils/alerts'
import {
  esIsbnValido,
  esNombreAutor,
  esNombreCatalogo,
  esSoloLetrasLugar,
} from '@/utils/validators'

const auth = useAuthStore()
const puedeEditar = computed(() => auth.tieneRol(['Administrador', 'Bibliotecario']))

const tabs = [
  { id: 'libros', label: 'Libros' },
  { id: 'autores', label: 'Autores' },
  { id: 'editoriales', label: 'Editoriales' },
  { id: 'categorias', label: 'Categorías' },
]
const tabActiva = ref('libros')
const cargando = ref(false)
const guardando = ref(false)

const libros = ref([])
const autores = ref([])
const editoriales = ref([])
const categorias = ref([])

const filtros = reactive({
  q: '',
  id_editorial: '',
  id_categoria: '',
  disponibilidad: '',
})

const modalLibro = ref(false)
const modalSimple = ref(false)
const tipoSimple = ref('autores')

const formLibro = reactive({
  id: null,
  titulo: '',
  isbn: '',
  anio_publicacion: '',
  edicion: '',
  id_editorial: '',
  id_categoria: '',
  autores_ids: [],
})
const erroresLibro = reactive({
  titulo: '',
  isbn: '',
  anio_publicacion: '',
  edicion: '',
  id_editorial: '',
  id_categoria: '',
  autores_ids: '',
})

const formSimple = reactive({
  id: null,
  nombre: '',
  apellido: '',
  nacionalidad: '',
  pais: '',
  descripcion: '',
})
const erroresSimple = reactive({
  nombre: '',
  apellido: '',
  nacionalidad: '',
  pais: '',
  descripcion: '',
})

const columnaAcciones = {
  data: null,
  name: 'acciones',
  title: 'Acciones',
  orderable: false,
  searchable: false,
  defaultContent: '',
}

const columnasLibros = computed(() => {
  const columnas = [
    { data: 'titulo', title: 'Título' },
    { data: 'autores', title: 'Autores', defaultContent: '—' },
    { data: 'isbn', title: 'ISBN', defaultContent: '—' },
    { data: 'editorial', title: 'Editorial' },
    { data: 'categoria', title: 'Categoría' },
    { data: 'anio_publicacion', title: 'Año', defaultContent: '—' },
    { data: 'disponibles', name: 'disponibles', title: 'Disponibles' },
  ]
  if (puedeEditar.value) columnas.push(columnaAcciones)
  return columnas
})

const columnasAutores = computed(() => {
  const columnas = [
    { data: 'nombre', title: 'Nombre' },
    { data: 'apellido', title: 'Apellido', defaultContent: '—' },
    { data: 'nacionalidad', title: 'Nacionalidad', defaultContent: '—' },
  ]
  if (puedeEditar.value) columnas.push(columnaAcciones)
  return columnas
})

const columnasEditoriales = computed(() => {
  const columnas = [
    { data: 'nombre', title: 'Nombre' },
    { data: 'pais', title: 'País', defaultContent: '—' },
  ]
  if (puedeEditar.value) columnas.push(columnaAcciones)
  return columnas
})

const columnasCategorias = computed(() => {
  const columnas = [
    { data: 'nombre', title: 'Nombre' },
    { data: 'descripcion', title: 'Descripción', defaultContent: '—' },
  ]
  if (puedeEditar.value) columnas.push(columnaAcciones)
  return columnas
})

const tituloActivo = computed(() => {
  const mapa = {
    libros: 'Catálogo de libros',
    autores: 'Autores',
    editoriales: 'Editoriales',
    categorias: 'Categorías',
  }
  return mapa[tabActiva.value]
})

const tituloModalSimple = computed(() => {
  const nombres = { autores: 'autor', editoriales: 'editorial', categorias: 'categoría' }
  const accion = formSimple.id ? 'Editar' : 'Nuevo'
  return `${accion} ${nombres[tipoSimple.value] || 'registro'}`
})

function nombreAutor(autor) {
  return [autor.nombre, autor.apellido].filter(Boolean).join(' ')
}

function limpiarErrores(destino) {
  Object.keys(destino).forEach((campo) => {
    destino[campo] = ''
  })
}

function aplicarErrores(err, destino) {
  limpiarErrores(destino)
  const detalle = err?.errores
  if (!detalle || typeof detalle !== 'object') return
  Object.entries(detalle).forEach(([campo, mensaje]) => {
    if (campo in destino) destino[campo] = String(mensaje)
  })
}

function paramsLibros() {
  return {
    q: filtros.q,
    id_editorial: filtros.id_editorial,
    id_categoria: filtros.id_categoria,
    disponibilidad: filtros.disponibilidad,
  }
}

async function cargarLibros() {
  const res = await apiGet('/libros', paramsLibros())
  libros.value = res.datos || []
}

async function cargarAutores() {
  const params = tabActiva.value === 'autores' ? { q: filtros.q } : null
  const res = await apiGet('/catalogos/autores', params)
  autores.value = res.datos || []
}

async function cargarEditoriales() {
  const params = tabActiva.value === 'editoriales' ? { q: filtros.q } : null
  const res = await apiGet('/catalogos/editoriales', params)
  editoriales.value = res.datos || []
}

async function cargarCategorias() {
  const params = tabActiva.value === 'categorias' ? { q: filtros.q } : null
  const res = await apiGet('/catalogos/categorias', params)
  categorias.value = res.datos || []
}

async function cargarActiva() {
  cargando.value = true
  try {
    if (tabActiva.value === 'libros') {
      await Promise.all([cargarLibros(), cargarAutores(), cargarEditoriales(), cargarCategorias()])
    } else if (tabActiva.value === 'autores') {
      await cargarAutores()
    } else if (tabActiva.value === 'editoriales') {
      await cargarEditoriales()
    } else {
      await cargarCategorias()
    }
  } catch (err) {
    await alertaError(err?.message || 'No se pudo cargar el catálogo.')
  } finally {
    cargando.value = false
  }
}

async function limpiarFiltros() {
  filtros.q = ''
  filtros.id_editorial = ''
  filtros.id_categoria = ''
  filtros.disponibilidad = ''
  await cargarActiva()
}

function abrirNuevo() {
  if (tabActiva.value === 'libros') {
    Object.assign(formLibro, {
      id: null,
      titulo: '',
      isbn: '',
      anio_publicacion: '',
      edicion: '',
      id_editorial: '',
      id_categoria: '',
      autores_ids: [],
    })
    limpiarErrores(erroresLibro)
    modalLibro.value = true
    return
  }
  tipoSimple.value = tabActiva.value
  Object.assign(formSimple, { id: null, nombre: '', apellido: '', nacionalidad: '', pais: '', descripcion: '' })
  limpiarErrores(erroresSimple)
  modalSimple.value = true
}

function editarLibro(libro) {
  Object.assign(formLibro, {
    id: libro.id,
    titulo: libro.titulo || '',
    isbn: libro.isbn || '',
    anio_publicacion: libro.anio_publicacion || '',
    edicion: libro.edicion || '',
    id_editorial: libro.id_editorial,
    id_categoria: libro.id_categoria,
    autores_ids: [...(libro.autores_ids || [])],
  })
  limpiarErrores(erroresLibro)
  modalLibro.value = true
}

function toggleAutor(id) {
  const indice = formLibro.autores_ids.indexOf(id)
  if (indice === -1) formLibro.autores_ids.push(id)
  else formLibro.autores_ids.splice(indice, 1)
}

function validarLibro() {
  limpiarErrores(erroresLibro)
  if (!formLibro.titulo) erroresLibro.titulo = 'El título es obligatorio.'
  else if (formLibro.titulo.length > 180) erroresLibro.titulo = 'El título no puede superar 180 caracteres.'
  if (formLibro.isbn && !esIsbnValido(formLibro.isbn)) {
    erroresLibro.isbn = 'Ingresa un ISBN válido de 10 o 13 dígitos (solo números, guiones o X final).'
  }
  if (formLibro.anio_publicacion !== '' && formLibro.anio_publicacion !== null) {
    const anio = Number(formLibro.anio_publicacion)
    if (!Number.isInteger(anio) || anio < 1000 || anio > 2100) {
      erroresLibro.anio_publicacion = 'El año de publicación debe estar entre 1000 y 2100.'
    }
  }
  if (!formLibro.id_editorial) erroresLibro.id_editorial = 'Selecciona una editorial.'
  if (!formLibro.id_categoria) erroresLibro.id_categoria = 'Selecciona una categoría.'
  if (formLibro.autores_ids.length === 0) erroresLibro.autores_ids = 'Selecciona al menos un autor.'
  return !Object.values(erroresLibro).some(Boolean)
}

async function guardarLibro() {
  if (!validarLibro()) {
    await alertaError('Revisa los campos marcados.', 'Datos incompletos')
    return
  }
  guardando.value = true
  const cuerpo = {
    titulo: formLibro.titulo,
    isbn: formLibro.isbn,
    anio_publicacion: formLibro.anio_publicacion === '' ? null : Number(formLibro.anio_publicacion),
    edicion: formLibro.edicion,
    id_editorial: Number(formLibro.id_editorial),
    id_categoria: Number(formLibro.id_categoria),
    autores_ids: formLibro.autores_ids,
  }
  try {
    const res = formLibro.id
      ? await apiPut(`/libros/${formLibro.id}`, cuerpo)
      : await apiPost('/libros', cuerpo)
    toastExito(res.mensaje || 'Libro guardado')
    modalLibro.value = false
    await cargarLibros()
  } catch (err) {
    aplicarErrores(err, erroresLibro)
    await alertaError(err?.message || 'No se pudo guardar el libro.')
  } finally {
    guardando.value = false
  }
}

async function eliminarLibro(libro) {
  const ok = await confirmarAccion(
    '¿Eliminar libro?',
    `Se eliminará «${libro.titulo}» solo si no tiene ejemplares ni reservaciones.`,
    'Sí, eliminar'
  )
  if (!ok) return
  try {
    const res = await apiDelete(`/libros/${libro.id}`)
    toastExito(res.mensaje || 'Libro eliminado')
    await cargarLibros()
  } catch (err) {
    await alertaError(err?.message || 'No se pudo eliminar el libro.')
  }
}

function editarSimple(tipo, fila) {
  tipoSimple.value = tipo
  Object.assign(formSimple, {
    id: fila.id,
    nombre: fila.nombre || '',
    apellido: fila.apellido || '',
    nacionalidad: fila.nacionalidad || '',
    pais: fila.pais || '',
    descripcion: fila.descripcion || '',
  })
  limpiarErrores(erroresSimple)
  modalSimple.value = true
}

function validarSimple() {
  limpiarErrores(erroresSimple)
  if (!formSimple.nombre) {
    erroresSimple.nombre = 'El nombre es obligatorio.'
  } else if (tipoSimple.value === 'autores' && !esNombreAutor(formSimple.nombre)) {
    erroresSimple.nombre = 'El nombre del autor solo puede contener letras, espacios y punto para iniciales.'
  } else if (tipoSimple.value !== 'autores' && !esNombreCatalogo(formSimple.nombre)) {
    erroresSimple.nombre = 'El nombre debe incluir letras y no puede ser solo números.'
  }

  if (tipoSimple.value === 'autores') {
    if (formSimple.apellido && !esNombreAutor(formSimple.apellido)) {
      erroresSimple.apellido = 'El apellido del autor solo puede contener letras y espacios (sin números).'
    }
    if (formSimple.nacionalidad && !esSoloLetrasLugar(formSimple.nacionalidad)) {
      erroresSimple.nacionalidad = 'La nacionalidad solo puede contener letras y espacios (sin números).'
    }
  }

  if (tipoSimple.value === 'editoriales' && formSimple.pais && !esSoloLetrasLugar(formSimple.pais)) {
    erroresSimple.pais = 'El país solo puede contener letras y espacios (sin números).'
  }

  return !Object.values(erroresSimple).some(Boolean)
}

function cuerpoSimple() {
  if (tipoSimple.value === 'autores') {
    return { nombre: formSimple.nombre, apellido: formSimple.apellido, nacionalidad: formSimple.nacionalidad }
  }
  if (tipoSimple.value === 'editoriales') {
    return { nombre: formSimple.nombre, pais: formSimple.pais }
  }
  return { nombre: formSimple.nombre, descripcion: formSimple.descripcion }
}

async function guardarSimple() {
  if (!validarSimple()) {
    await alertaError('Revisa los campos marcados.', 'Datos inválidos')
    return
  }
  guardando.value = true
  const ruta = `/catalogos/${tipoSimple.value}`
  try {
    const res = formSimple.id
      ? await apiPut(`${ruta}/${formSimple.id}`, cuerpoSimple())
      : await apiPost(ruta, cuerpoSimple())
    toastExito(res.mensaje || 'Registro guardado')
    modalSimple.value = false
    await cargarActiva()
    if (tipoSimple.value !== 'libros') {
      await Promise.all([cargarAutores(), cargarEditoriales(), cargarCategorias()])
    }
  } catch (err) {
    aplicarErrores(err, erroresSimple)
    await alertaError(err?.message || 'No se pudo guardar el registro.')
  } finally {
    guardando.value = false
  }
}

async function eliminarSimple(tipo, fila) {
  const ok = await confirmarAccion(
    '¿Eliminar registro?',
    `Se eliminará «${fila.nombre}» solo si no tiene libros asociados.`,
    'Sí, eliminar'
  )
  if (!ok) return
  try {
    const res = await apiDelete(`/catalogos/${tipo}/${fila.id}`)
    toastExito(res.mensaje || 'Registro eliminado')
    await cargarActiva()
  } catch (err) {
    await alertaError(err?.message || 'No se pudo eliminar el registro.')
  }
}

onMounted(async () => {
  await cargarActiva()
  await Promise.all([cargarAutores(), cargarEditoriales(), cargarCategorias()])
})
</script>
