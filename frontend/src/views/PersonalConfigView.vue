<template>
  <div class="card card-clean">
    <div class="card-header bg-white">
      <ul class="nav nav-tabs card-header-tabs">
        <li class="nav-item">
          <button class="nav-link" :class="{ active: tab === 'empleados' }" type="button" @click="tab = 'empleados'">
            Empleados
          </button>
        </li>
        <li class="nav-item">
          <button class="nav-link" :class="{ active: tab === 'tipos_usuario' }" type="button" @click="tab = 'tipos_usuario'">
            Tipos de usuario
          </button>
        </li>
        <li class="nav-item">
          <button class="nav-link" :class="{ active: tab === 'tipos_multa' }" type="button" @click="tab = 'tipos_multa'">
            Tipos de multa
          </button>
        </li>
      </ul>
    </div>
    <div class="card-body">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h5 class="mb-0">{{ tituloTab }}</h5>
        <button v-if="tab === 'empleados'" class="btn btn-primary btn-sm" type="button" @click="abrirEmpleado()">
          <i class="bi bi-person-plus me-1"></i>Nuevo empleado
        </button>
      </div>

      <div v-if="cargando" class="text-muted">Cargando configuración...</div>

      <DataTableWrapper v-else-if="tab === 'empleados'" :data="empleados" :columns="columnasEmpleados">
        <template #column-activo="{ rowData }">
          <StatusBadge tipo="activo" :estado="rowData.activo" />
        </template>
        <template #column-acciones="{ rowData }">
          <div class="text-nowrap">
            <button class="btn btn-outline-primary btn-sm me-1" type="button" @click="abrirEmpleado(rowData)">Editar</button>
            <button
              class="btn btn-outline-warning btn-sm"
              type="button"
              :disabled="esCuentaActual(rowData) && Number(rowData.activo) === 1"
              @click="cambiarEstadoEmpleado(rowData)"
            >
              {{ Number(rowData.activo) === 1 ? 'Inactivar' : 'Activar' }}
            </button>
          </div>
        </template>
      </DataTableWrapper>

      <DataTableWrapper v-else-if="tab === 'tipos_usuario'" :data="tiposUsuario" :columns="columnasTiposUsuario">
        <template #column-acciones="{ rowData }">
          <button class="btn btn-outline-primary btn-sm" type="button" @click="abrirTipoUsuario(rowData)">Editar</button>
        </template>
      </DataTableWrapper>

      <DataTableWrapper v-else :data="tiposMulta" :columns="columnasTiposMulta">
        <template #column-monto="{ rowData }">{{ formatMXN(rowData.monto_base) }}</template>
        <template #column-acciones="{ rowData }">
          <button class="btn btn-outline-primary btn-sm" type="button" @click="abrirTipoMulta(rowData)">Editar</button>
        </template>
      </DataTableWrapper>
    </div>

    <ModalBase :visible="modalEmpleado" :title="formEmpleado.id ? 'Editar empleado' : 'Nuevo empleado'" size="lg" @close="modalEmpleado = false">
      <form id="form-empleado" @submit.prevent="guardarEmpleado">
        <div class="row">
          <div class="col-md-4 mb-3">
            <label class="form-label" for="emp-nombre">Nombre</label>
            <input id="emp-nombre" v-model.trim="formEmpleado.nombre" class="form-control" :class="{ 'is-invalid': erroresEmpleado.nombre }" />
            <div v-if="erroresEmpleado.nombre" class="invalid-feedback d-block">{{ erroresEmpleado.nombre }}</div>
          </div>
          <div class="col-md-4 mb-3">
            <label class="form-label" for="emp-paterno">Apellido paterno</label>
            <input id="emp-paterno" v-model.trim="formEmpleado.apellido_paterno" class="form-control" :class="{ 'is-invalid': erroresEmpleado.apellido_paterno }" />
            <div v-if="erroresEmpleado.apellido_paterno" class="invalid-feedback d-block">{{ erroresEmpleado.apellido_paterno }}</div>
          </div>
          <div class="col-md-4 mb-3">
            <label class="form-label" for="emp-materno">Apellido materno</label>
            <input id="emp-materno" v-model.trim="formEmpleado.apellido_materno" class="form-control" :class="{ 'is-invalid': erroresEmpleado.apellido_materno }" />
            <div v-if="erroresEmpleado.apellido_materno" class="invalid-feedback d-block">{{ erroresEmpleado.apellido_materno }}</div>
          </div>
        </div>
        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label" for="emp-correo">Correo</label>
            <input id="emp-correo" v-model.trim="formEmpleado.correo" type="email" class="form-control" :class="{ 'is-invalid': erroresEmpleado.correo }" />
            <div v-if="erroresEmpleado.correo" class="invalid-feedback d-block">{{ erroresEmpleado.correo }}</div>
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label" for="emp-usuario">Usuario</label>
            <input id="emp-usuario" v-model.trim="formEmpleado.usuario" class="form-control" :class="{ 'is-invalid': erroresEmpleado.usuario }" />
            <div v-if="erroresEmpleado.usuario" class="invalid-feedback d-block">{{ erroresEmpleado.usuario }}</div>
          </div>
        </div>
        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label" for="emp-pass">Contraseña</label>
            <input id="emp-pass" v-model="formEmpleado.contrasena" type="password" class="form-control" :class="{ 'is-invalid': erroresEmpleado.contrasena }" autocomplete="new-password" />
            <div class="form-text">{{ formEmpleado.id ? 'Déjala vacía si no deseas cambiarla.' : 'Mínimo 6 caracteres.' }}</div>
            <div v-if="erroresEmpleado.contrasena" class="invalid-feedback d-block">{{ erroresEmpleado.contrasena }}</div>
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label" for="emp-rol">Rol</label>
            <select id="emp-rol" v-model="formEmpleado.id_rol" class="form-select" :class="{ 'is-invalid': erroresEmpleado.id_rol }">
              <option value="">Selecciona</option>
              <option v-for="rol in roles" :key="rol.id" :value="rol.id">{{ rol.nombre }}</option>
            </select>
            <div v-if="erroresEmpleado.id_rol" class="invalid-feedback d-block">{{ erroresEmpleado.id_rol }}</div>
          </div>
        </div>
      </form>
      <template #footer>
        <button class="btn btn-outline-secondary" type="button" @click="modalEmpleado = false">Cancelar</button>
        <button class="btn btn-primary" type="submit" form="form-empleado" :disabled="guardando">
          {{ guardando ? 'Guardando...' : 'Guardar' }}
        </button>
      </template>
    </ModalBase>

    <ModalBase :visible="modalTipoUsuario" title="Editar tipo de usuario" @close="modalTipoUsuario = false">
      <form id="form-tipo-usuario" @submit.prevent="guardarTipoUsuario">
        <p class="fw-semibold">{{ formTipoUsuario.nombre }}</p>
        <div class="mb-3">
          <label class="form-label" for="dias-prestamo">Días de préstamo</label>
          <input id="dias-prestamo" v-model.number="formTipoUsuario.dias_prestamo" type="number" min="1" step="1" class="form-control" :class="{ 'is-invalid': erroresTipo.dias_prestamo }" />
          <div v-if="erroresTipo.dias_prestamo" class="invalid-feedback d-block">{{ erroresTipo.dias_prestamo }}</div>
        </div>
        <div class="mb-2">
          <label class="form-label" for="limite-ejemplares">Límite de ejemplares</label>
          <input id="limite-ejemplares" v-model.number="formTipoUsuario.limite_ejemplares" type="number" min="1" step="1" class="form-control" :class="{ 'is-invalid': erroresTipo.limite_ejemplares }" />
          <div v-if="erroresTipo.limite_ejemplares" class="invalid-feedback d-block">{{ erroresTipo.limite_ejemplares }}</div>
        </div>
      </form>
      <template #footer>
        <button class="btn btn-outline-secondary" type="button" @click="modalTipoUsuario = false">Cancelar</button>
        <button class="btn btn-primary" type="submit" form="form-tipo-usuario" :disabled="guardando">Guardar</button>
      </template>
    </ModalBase>

    <ModalBase :visible="modalTipoMulta" title="Editar tipo de multa" @close="modalTipoMulta = false">
      <form id="form-tipo-multa" @submit.prevent="guardarTipoMulta">
        <p class="fw-semibold mb-1">{{ formTipoMulta.nombre }}</p>
        <p class="text-muted small">{{ formTipoMulta.descripcion }}</p>
        <label class="form-label" for="monto-base">Monto base</label>
        <input id="monto-base" v-model.number="formTipoMulta.monto_base" type="number" min="0" step="0.01" class="form-control" :class="{ 'is-invalid': erroresMulta.monto_base }" />
        <div class="form-text">Equivalente mostrado: {{ formatMXN(formTipoMulta.monto_base || 0) }}</div>
        <div v-if="erroresMulta.monto_base" class="invalid-feedback d-block">{{ erroresMulta.monto_base }}</div>
      </form>
      <template #footer>
        <button class="btn btn-outline-secondary" type="button" @click="modalTipoMulta = false">Cancelar</button>
        <button class="btn btn-primary" type="submit" form="form-tipo-multa" :disabled="guardando">Guardar</button>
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
import { formatMXN } from '@/utils/formatters'
import {
  esCorreoValido,
  esNombrePersona,
  esUsuarioValido,
} from '@/utils/validators'

const auth = useAuthStore()
const tab = ref('empleados')
const cargando = ref(false)
const guardando = ref(false)
const empleados = ref([])
const tiposUsuario = ref([])
const tiposMulta = ref([])
const roles = ref([])

const modalEmpleado = ref(false)
const modalTipoUsuario = ref(false)
const modalTipoMulta = ref(false)

const formEmpleado = reactive({
  id: null,
  nombre: '',
  apellido_paterno: '',
  apellido_materno: '',
  correo: '',
  usuario: '',
  contrasena: '',
  id_rol: '',
  activo: 1,
})
const erroresEmpleado = reactive({
  nombre: '',
  apellido_paterno: '',
  apellido_materno: '',
  correo: '',
  usuario: '',
  contrasena: '',
  id_rol: '',
})
const formTipoUsuario = reactive({ id: null, nombre: '', dias_prestamo: 1, limite_ejemplares: 1 })
const erroresTipo = reactive({ dias_prestamo: '', limite_ejemplares: '' })
const formTipoMulta = reactive({ id: null, nombre: '', descripcion: '', monto_base: 0 })
const erroresMulta = reactive({ monto_base: '' })

const tituloTab = computed(() => {
  if (tab.value === 'tipos_usuario') return 'Política de tipos de usuario'
  if (tab.value === 'tipos_multa') return 'Política de tipos de multa'
  return 'Personal de la biblioteca'
})

const columnasEmpleados = [
  {
    data: null,
    title: 'Nombre',
    render: (data, type, row) => [row.nombre, row.apellido_paterno, row.apellido_materno].filter(Boolean).join(' '),
  },
  { data: 'usuario', title: 'Usuario' },
  { data: 'correo', title: 'Correo' },
  { data: 'rol', title: 'Rol' },
  { data: 'activo', name: 'activo', title: 'Estado' },
  { data: null, name: 'acciones', title: 'Acciones', orderable: false, searchable: false, defaultContent: '' },
]
const columnasTiposUsuario = [
  { data: 'nombre', title: 'Tipo' },
  { data: 'dias_prestamo', title: 'Días de préstamo' },
  { data: 'limite_ejemplares', title: 'Límite de ejemplares' },
  { data: null, name: 'acciones', title: 'Acciones', orderable: false, searchable: false, defaultContent: '' },
]
const columnasTiposMulta = [
  { data: 'nombre', title: 'Tipo' },
  { data: 'descripcion', title: 'Descripción', defaultContent: '—' },
  { data: 'monto_base', name: 'monto', title: 'Monto base' },
  { data: null, name: 'acciones', title: 'Acciones', orderable: false, searchable: false, defaultContent: '' },
]

function esCuentaActual(fila) {
  return Number(fila.id) === Number(auth.state.empleado?.id)
}

function limpiar(destino) {
  Object.keys(destino).forEach((campo) => {
    destino[campo] = ''
  })
}

function aplicar(err, destino) {
  limpiar(destino)
  const detalle = err?.errores
  if (!detalle || typeof detalle !== 'object') return
  Object.entries(detalle).forEach(([campo, mensaje]) => {
    if (campo in destino) destino[campo] = String(mensaje)
  })
}

async function cargarTodo() {
  cargando.value = true
  try {
    const [emp, tipos, multas, fijos] = await Promise.all([
      apiGet('/empleados'),
      apiGet('/configuracion/tipos-usuario'),
      apiGet('/configuracion/tipos-multa'),
      apiGet('/catalogos/fijos'),
    ])
    empleados.value = emp.datos || []
    tiposUsuario.value = tipos.datos || []
    tiposMulta.value = multas.datos || []
    roles.value = fijos.datos?.roles || []
  } catch (err) {
    await alertaError(err?.message || 'No se pudo cargar la configuración.')
  } finally {
    cargando.value = false
  }
}

function abrirEmpleado(fila = null) {
  Object.assign(formEmpleado, fila ? {
    id: fila.id,
    nombre: fila.nombre || '',
    apellido_paterno: fila.apellido_paterno || '',
    apellido_materno: fila.apellido_materno || '',
    correo: fila.correo || '',
    usuario: fila.usuario || '',
    contrasena: '',
    id_rol: fila.id_rol,
    activo: fila.activo,
  } : {
    id: null,
    nombre: '',
    apellido_paterno: '',
    apellido_materno: '',
    correo: '',
    usuario: '',
    contrasena: '',
    id_rol: '',
    activo: 1,
  })
  limpiar(erroresEmpleado)
  modalEmpleado.value = true
}

function validarEmpleado() {
  limpiar(erroresEmpleado)
  if (!formEmpleado.nombre) {
    erroresEmpleado.nombre = 'El nombre es obligatorio.'
  } else if (!esNombrePersona(formEmpleado.nombre)) {
    erroresEmpleado.nombre = 'El nombre solo puede contener letras y espacios (sin números).'
  }
  if (!formEmpleado.apellido_paterno) {
    erroresEmpleado.apellido_paterno = 'El apellido paterno es obligatorio.'
  } else if (!esNombrePersona(formEmpleado.apellido_paterno)) {
    erroresEmpleado.apellido_paterno = 'El apellido paterno solo puede contener letras y espacios (sin números).'
  }
  if (formEmpleado.apellido_materno && !esNombrePersona(formEmpleado.apellido_materno)) {
    erroresEmpleado.apellido_materno = 'El apellido materno solo puede contener letras y espacios (sin números).'
  }
  if (!formEmpleado.correo) {
    erroresEmpleado.correo = 'El correo es obligatorio.'
  } else if (!esCorreoValido(formEmpleado.correo)) {
    erroresEmpleado.correo = 'Ingresa un correo electrónico válido.'
  }
  if (!formEmpleado.usuario) {
    erroresEmpleado.usuario = 'El usuario es obligatorio.'
  } else if (!esUsuarioValido(formEmpleado.usuario)) {
    erroresEmpleado.usuario = 'El usuario debe tener entre 3 y 50 caracteres (solo letras, números, punto, guion y guion bajo).'
  }
  if (!formEmpleado.id) {
    if (!formEmpleado.contrasena) erroresEmpleado.contrasena = 'La contraseña es obligatoria.'
    else if (formEmpleado.contrasena.trim().length < 6) erroresEmpleado.contrasena = 'La contraseña debe tener al menos 6 caracteres.'
  } else if (formEmpleado.contrasena.trim() && formEmpleado.contrasena.trim().length < 6) {
    erroresEmpleado.contrasena = 'La contraseña debe tener al menos 6 caracteres.'
  }
  if (!formEmpleado.id_rol) erroresEmpleado.id_rol = 'Selecciona un rol.'
  return !Object.values(erroresEmpleado).some(Boolean)
}

async function guardarEmpleado() {
  if (!validarEmpleado()) {
    await alertaError('Revisa los campos marcados.', 'Datos incompletos')
    return
  }
  guardando.value = true
  const cuerpo = {
    nombre: formEmpleado.nombre,
    apellido_paterno: formEmpleado.apellido_paterno,
    apellido_materno: formEmpleado.apellido_materno,
    correo: formEmpleado.correo,
    usuario: formEmpleado.usuario,
    contrasena: formEmpleado.contrasena,
    id_rol: Number(formEmpleado.id_rol),
    activo: Number(formEmpleado.activo) === 1 ? 1 : 0,
  }
  try {
    const res = formEmpleado.id
      ? await apiPut(`/empleados/${formEmpleado.id}`, cuerpo)
      : await apiPost('/empleados', cuerpo)
    if (res.datos && Object.prototype.hasOwnProperty.call(res.datos, 'contrasena')) {
      throw new Error('La respuesta no debe incluir la contraseña.')
    }
    toastExito(res.mensaje || 'Empleado guardado')
    modalEmpleado.value = false
    await cargarTodo()
  } catch (err) {
    aplicar(err, erroresEmpleado)
    await alertaError(err?.message || 'No se pudo guardar el empleado.')
  } finally {
    guardando.value = false
  }
}

async function cambiarEstadoEmpleado(fila) {
  const activar = Number(fila.activo) !== 1
  if (!activar && esCuentaActual(fila)) {
    await alertaError('No puedes desactivar tu propia cuenta mientras tienes la sesión iniciada.')
    return
  }
  const ok = await confirmarAccion(
    activar ? '¿Activar empleado?' : '¿Inactivar empleado?',
    activar ? 'El empleado podrá iniciar sesión de nuevo.' : 'El empleado no podrá iniciar sesión.',
    activar ? 'Sí, activar' : 'Sí, inactivar'
  )
  if (!ok) return
  try {
    const res = await apiPatch(`/empleados/${fila.id}/estado`, { activo: activar ? 1 : 0 })
    toastExito(res.mensaje || 'Estado actualizado')
    await cargarTodo()
  } catch (err) {
    await alertaError(err?.message || 'No se pudo cambiar el estado.')
  }
}

function abrirTipoUsuario(fila) {
  Object.assign(formTipoUsuario, {
    id: fila.id,
    nombre: fila.nombre,
    dias_prestamo: fila.dias_prestamo,
    limite_ejemplares: fila.limite_ejemplares,
  })
  limpiar(erroresTipo)
  modalTipoUsuario.value = true
}

async function guardarTipoUsuario() {
  limpiar(erroresTipo)
  if (!Number.isInteger(formTipoUsuario.dias_prestamo) || formTipoUsuario.dias_prestamo <= 0) {
    erroresTipo.dias_prestamo = 'Los días de préstamo deben ser un entero mayor que cero.'
  }
  if (!Number.isInteger(formTipoUsuario.limite_ejemplares) || formTipoUsuario.limite_ejemplares <= 0) {
    erroresTipo.limite_ejemplares = 'El límite de ejemplares debe ser un entero mayor que cero.'
  }
  if (erroresTipo.dias_prestamo || erroresTipo.limite_ejemplares) {
    await alertaError('Revisa los valores de la política.', 'Datos inválidos')
    return
  }
  guardando.value = true
  try {
    const res = await apiPut(`/configuracion/tipos-usuario/${formTipoUsuario.id}`, {
      dias_prestamo: formTipoUsuario.dias_prestamo,
      limite_ejemplares: formTipoUsuario.limite_ejemplares,
    })
    toastExito(res.mensaje || 'Política actualizada')
    modalTipoUsuario.value = false
    await cargarTodo()
  } catch (err) {
    aplicar(err, erroresTipo)
    await alertaError(err?.message || 'No se pudo actualizar el tipo de usuario.')
  } finally {
    guardando.value = false
  }
}

function abrirTipoMulta(fila) {
  Object.assign(formTipoMulta, {
    id: fila.id,
    nombre: fila.nombre,
    descripcion: fila.descripcion || '',
    monto_base: fila.monto_base,
  })
  limpiar(erroresMulta)
  modalTipoMulta.value = true
}

async function guardarTipoMulta() {
  limpiar(erroresMulta)
  if (formTipoMulta.monto_base === '' || Number.isNaN(Number(formTipoMulta.monto_base)) || Number(formTipoMulta.monto_base) < 0) {
    erroresMulta.monto_base = 'El monto base debe ser un número igual o mayor que cero.'
    await alertaError(erroresMulta.monto_base, 'Datos inválidos')
    return
  }
  guardando.value = true
  try {
    const res = await apiPut(`/configuracion/tipos-multa/${formTipoMulta.id}`, {
      monto_base: Number(formTipoMulta.monto_base),
    })
    toastExito(res.mensaje || 'Multa actualizada')
    modalTipoMulta.value = false
    await cargarTodo()
  } catch (err) {
    aplicar(err, erroresMulta)
    await alertaError(err?.message || 'No se pudo actualizar el tipo de multa.')
  } finally {
    guardando.value = false
  }
}

onMounted(cargarTodo)
</script>
