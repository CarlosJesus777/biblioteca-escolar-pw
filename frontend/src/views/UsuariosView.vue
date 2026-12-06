<template>
  <div class="card card-clean">
    <div class="card-body">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h5 class="mb-0">Gestión de usuarios (lectores)</h5>
        <button class="btn btn-primary btn-sm" type="button" @click="abrirNuevo">
          <i class="bi bi-person-plus me-1"></i>Registrar lector
        </button>
      </div>

      <form class="row g-2 align-items-end mb-3" @submit.prevent="cargar">
        <div class="col-md-4">
          <label class="form-label" for="filtro-busqueda">Buscar</label>
          <input id="filtro-busqueda" v-model.trim="filtros.busqueda" class="form-control" placeholder="Nombre, control o correo" />
        </div>
        <div class="col-md-3">
          <label class="form-label" for="filtro-tipo">Tipo de usuario</label>
          <select id="filtro-tipo" v-model="filtros.id_tipo_usuario" class="form-select">
            <option value="">Todos</option>
            <option v-for="tipo in tipos" :key="tipo.id" :value="tipo.id">{{ tipo.nombre }}</option>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label" for="filtro-activo">Estado</label>
          <select id="filtro-activo" v-model="filtros.activo" class="form-select">
            <option value="">Todos</option>
            <option value="1">Activos</option>
            <option value="0">Inactivos</option>
          </select>
        </div>
        <div class="col-auto">
          <button class="btn btn-outline-primary" type="submit" :disabled="cargando">Buscar</button>
        </div>
        <div class="col-auto">
          <button class="btn btn-outline-secondary" type="button" :disabled="cargando" @click="limpiar">Limpiar</button>
        </div>
      </form>

      <div v-if="cargando" class="text-muted">Cargando lectores...</div>
      <DataTableWrapper v-else :data="usuarios" :columns="columnas">
        <template #column-fecha="{ rowData }">{{ formatFecha(rowData.fecha_registro) }}</template>
        <template #column-activo="{ rowData }">
          <StatusBadge tipo="activo" :estado="rowData.activo" />
        </template>
        <template #column-acciones="{ rowData }">
          <div class="text-nowrap">
            <button class="btn btn-outline-secondary btn-sm me-1" type="button" @click="verResumen(rowData)">Resumen</button>
            <button v-if="puedeGestionar" class="btn btn-outline-primary btn-sm me-1" type="button" @click="editar(rowData)">Editar</button>
            <button v-if="puedeGestionar" class="btn btn-outline-warning btn-sm" type="button" @click="cambiarEstado(rowData)">
              {{ Number(rowData.activo) === 1 ? 'Inactivar' : 'Activar' }}
            </button>
          </div>
        </template>
      </DataTableWrapper>
    </div>

    <ModalBase :visible="modalAbierto" :title="form.id ? 'Editar lector' : 'Registrar lector'" size="lg" @close="modalAbierto = false">
      <form id="form-lector" @submit.prevent="guardar">
        <div class="row">
          <div class="col-md-4 mb-3">
            <label class="form-label" for="lector-control">Número de control</label>
            <input id="lector-control" v-model.trim="form.numero_control" class="form-control" :class="{ 'is-invalid': errores.numero_control }" />
            <div v-if="errores.numero_control" class="invalid-feedback d-block">{{ errores.numero_control }}</div>
          </div>
          <div class="col-md-8 mb-3">
            <label class="form-label" for="lector-tipo">Tipo de usuario</label>
            <select id="lector-tipo" v-model="form.id_tipo_usuario" class="form-select" :class="{ 'is-invalid': errores.id_tipo_usuario }">
              <option value="">Selecciona</option>
              <option v-for="tipo in tipos" :key="tipo.id" :value="tipo.id">
                {{ tipo.nombre }} — {{ tipo.dias_prestamo }} días, límite {{ tipo.limite_ejemplares }}
              </option>
            </select>
            <div v-if="errores.id_tipo_usuario" class="invalid-feedback d-block">{{ errores.id_tipo_usuario }}</div>
          </div>
        </div>
        <div class="row">
          <div class="col-md-4 mb-3">
            <label class="form-label" for="lector-nombre">Nombre</label>
            <input id="lector-nombre" v-model.trim="form.nombre" class="form-control" :class="{ 'is-invalid': errores.nombre }" />
            <div v-if="errores.nombre" class="invalid-feedback d-block">{{ errores.nombre }}</div>
          </div>
          <div class="col-md-4 mb-3">
            <label class="form-label" for="lector-paterno">Apellido paterno</label>
            <input id="lector-paterno" v-model.trim="form.apellido_paterno" class="form-control" :class="{ 'is-invalid': errores.apellido_paterno }" />
            <div v-if="errores.apellido_paterno" class="invalid-feedback d-block">{{ errores.apellido_paterno }}</div>
          </div>
          <div class="col-md-4 mb-3">
            <label class="form-label" for="lector-materno">Apellido materno</label>
            <input id="lector-materno" v-model.trim="form.apellido_materno" class="form-control" :class="{ 'is-invalid': errores.apellido_materno }" />
            <div v-if="errores.apellido_materno" class="invalid-feedback d-block">{{ errores.apellido_materno }}</div>
          </div>
        </div>
        <div class="row">
          <div class="col-md-7 mb-3">
            <label class="form-label" for="lector-correo">Correo</label>
            <input id="lector-correo" v-model.trim="form.correo" type="email" class="form-control" :class="{ 'is-invalid': errores.correo }" />
            <div v-if="errores.correo" class="invalid-feedback d-block">{{ errores.correo }}</div>
          </div>
          <div class="col-md-5 mb-3">
            <label class="form-label" for="lector-telefono">Teléfono</label>
            <input
              id="lector-telefono"
              v-model.trim="form.telefono"
              type="tel"
              inputmode="numeric"
              maxlength="10"
              placeholder="10 dígitos"
              class="form-control"
              :class="{ 'is-invalid': errores.telefono }"
            />
            <div v-if="errores.telefono" class="invalid-feedback d-block">{{ errores.telefono }}</div>
          </div>
        </div>
      </form>
      <template #footer>
        <button class="btn btn-outline-secondary" type="button" @click="modalAbierto = false">Cancelar</button>
        <button class="btn btn-primary" type="submit" form="form-lector" :disabled="guardando">
          {{ guardando ? 'Guardando...' : 'Guardar' }}
        </button>
      </template>
    </ModalBase>

    <ModalBase :visible="modalResumen" title="Resumen de préstamos" @close="modalResumen = false">
      <div v-if="resumen">
        <p class="mb-2"><strong>{{ resumenNombre }}</strong></p>
        <p class="mb-1">Tipo: {{ resumen.tipo_usuario }}</p>
        <p class="mb-1">Días de préstamo: {{ resumen.dias_prestamo }}</p>
        <p class="mb-1">Límite de ejemplares: {{ resumen.limite_ejemplares }}</p>
        <p class="mb-1">Ejemplares pendientes: {{ resumen.ejemplares_pendientes }}</p>
        <p class="mb-1">Préstamos vencidos: {{ resumen.prestamos_vencidos }}</p>
        <p class="mb-0">
          Multas pendientes: {{ resumen.multas_pendientes }}
          ({{ formatMXN(resumen.monto_multas_pendientes) }})
        </p>
      </div>
      <template #footer>
        <button class="btn btn-primary" type="button" @click="modalResumen = false">Cerrar</button>
      </template>
    </ModalBase>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import DataTableWrapper from '@/components/ui/DataTableWrapper.vue'
import ModalBase from '@/components/ui/ModalBase.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import { apiGet, apiPatch, apiPost, apiPut } from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { alertaError, confirmarAccion, toastExito } from '@/utils/alerts'
import { formatFecha, formatMXN } from '@/utils/formatters'
import {
  esCodigoAlfanumerico,
  esCorreoValido,
  esNombrePersona,
  esTelefono10,
} from '@/utils/validators'

const auth = useAuthStore()
const puedeGestionar = computed(() => auth.tieneRol(['Administrador', 'Bibliotecario']))

const cargando = ref(false)
const guardando = ref(false)
const modalAbierto = ref(false)
const modalResumen = ref(false)
const usuarios = ref([])
const tipos = ref([])
const resumen = ref(null)
const resumenNombre = ref('')

const filtros = reactive({ busqueda: '', id_tipo_usuario: '', activo: '' })
const form = reactive({
  id: null,
  numero_control: '',
  nombre: '',
  apellido_paterno: '',
  apellido_materno: '',
  correo: '',
  telefono: '',
  id_tipo_usuario: '',
})
const errores = reactive({
  numero_control: '',
  nombre: '',
  apellido_paterno: '',
  apellido_materno: '',
  correo: '',
  telefono: '',
  id_tipo_usuario: '',
})

const columnas = [
  { data: 'numero_control', title: 'Control', defaultContent: '—' },
  {
    data: null,
    title: 'Nombre',
    render: (data, type, row) => [row.nombre, row.apellido_paterno, row.apellido_materno].filter(Boolean).join(' '),
  },
  { data: 'correo', title: 'Correo' },
  { data: 'tipo_usuario', title: 'Tipo' },
  { data: 'fecha_registro', name: 'fecha', title: 'Registro' },
  { data: 'activo', name: 'activo', title: 'Estado' },
  { data: null, name: 'acciones', title: 'Acciones', orderable: false, searchable: false, defaultContent: '' },
]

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
    const res = await apiGet('/usuarios', {
      busqueda: filtros.busqueda,
      id_tipo_usuario: filtros.id_tipo_usuario,
      activo: filtros.activo,
    })
    usuarios.value = res.datos || []
  } catch (err) {
    await alertaError(err?.message || 'No se pudieron cargar los lectores.')
  } finally {
    cargando.value = false
  }
}

async function limpiar() {
  filtros.busqueda = ''
  filtros.id_tipo_usuario = ''
  filtros.activo = ''
  await cargar()
}

function abrirNuevo() {
  Object.assign(form, {
    id: null,
    numero_control: '',
    nombre: '',
    apellido_paterno: '',
    apellido_materno: '',
    correo: '',
    telefono: '',
    id_tipo_usuario: '',
  })
  limpiarErrores()
  modalAbierto.value = true
}

function editar(fila) {
  Object.assign(form, {
    id: fila.id,
    numero_control: fila.numero_control || '',
    nombre: fila.nombre || '',
    apellido_paterno: fila.apellido_paterno || '',
    apellido_materno: fila.apellido_materno || '',
    correo: fila.correo || '',
    telefono: fila.telefono || '',
    id_tipo_usuario: fila.id_tipo_usuario,
  })
  limpiarErrores()
  modalAbierto.value = true
}

function validar() {
  limpiarErrores()
  if (form.numero_control) {
    if (form.numero_control.length > 30) {
      errores.numero_control = 'El número de control no puede superar 30 caracteres.'
    } else if (!esCodigoAlfanumerico(form.numero_control)) {
      errores.numero_control = 'El número de control solo puede contener letras, números y guiones (sin espacios).'
    }
  }
  if (!form.nombre) {
    errores.nombre = 'El nombre es obligatorio.'
  } else if (!esNombrePersona(form.nombre)) {
    errores.nombre = 'El nombre solo puede contener letras y espacios (sin números).'
  }
  if (!form.apellido_paterno) {
    errores.apellido_paterno = 'El apellido paterno es obligatorio.'
  } else if (!esNombrePersona(form.apellido_paterno)) {
    errores.apellido_paterno = 'El apellido paterno solo puede contener letras y espacios (sin números).'
  }
  if (form.apellido_materno && !esNombrePersona(form.apellido_materno)) {
    errores.apellido_materno = 'El apellido materno solo puede contener letras y espacios (sin números).'
  }
  if (!form.correo) {
    errores.correo = 'El correo electrónico es obligatorio.'
  } else if (!esCorreoValido(form.correo)) {
    errores.correo = 'Ingresa un correo electrónico válido.'
  }
  if (form.telefono && !esTelefono10(form.telefono)) {
    errores.telefono = 'El teléfono debe tener exactamente 10 dígitos numéricos.'
  }
  if (!form.id_tipo_usuario) errores.id_tipo_usuario = 'Selecciona un tipo de usuario.'
  return !Object.values(errores).some(Boolean)
}

async function guardar() {
  if (!validar()) {
    await alertaError('Revisa los campos marcados.', 'Datos incompletos')
    return
  }
  guardando.value = true
  const cuerpo = {
    numero_control: form.numero_control,
    nombre: form.nombre,
    apellido_paterno: form.apellido_paterno,
    apellido_materno: form.apellido_materno,
    correo: form.correo,
    telefono: form.telefono,
    id_tipo_usuario: Number(form.id_tipo_usuario),
  }
  try {
    const res = form.id ? await apiPut(`/usuarios/${form.id}`, cuerpo) : await apiPost('/usuarios', cuerpo)
    toastExito(res.mensaje || 'Lector guardado')
    modalAbierto.value = false
    await cargar()
  } catch (err) {
    aplicarErrores(err)
    await alertaError(err?.message || 'No se pudo guardar el lector.')
  } finally {
    guardando.value = false
  }
}

async function cambiarEstado(fila) {
  const activar = Number(fila.activo) !== 1
  const ok = await confirmarAccion(
    activar ? '¿Activar lector?' : '¿Inactivar lector?',
    'El historial de préstamos, multas y reservaciones se conserva.',
    activar ? 'Sí, activar' : 'Sí, inactivar'
  )
  if (!ok) return
  try {
    const res = await apiPatch(`/usuarios/${fila.id}/estado`, { activo: activar ? 1 : 0 })
    toastExito(res.mensaje || 'Estado actualizado')
    await cargar()
  } catch (err) {
    await alertaError(err?.message || 'No se pudo cambiar el estado.')
  }
}

async function verResumen(fila) {
  try {
    const res = await apiGet(`/usuarios/${fila.id}/resumen-prestamos`)
    resumen.value = res.datos
    resumenNombre.value = [fila.nombre, fila.apellido_paterno].filter(Boolean).join(' ')
    modalResumen.value = true
  } catch (err) {
    await alertaError(err?.message || 'No se pudo obtener el resumen.')
  }
}

onMounted(async () => {
  try {
    const fijos = await apiGet('/catalogos/fijos')
    tipos.value = fijos.datos?.tipos_usuario || []
  } catch (err) {
    await alertaError(err?.message || 'No se pudieron cargar los tipos de usuario.')
  }
  await cargar()
})
</script>
