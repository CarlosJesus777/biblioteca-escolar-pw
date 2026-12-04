import { reactive, computed } from 'vue'
import { apiGet, apiPost } from '@/services/api'

const state = reactive({
  empleado: null,
  cargado: false,
  contadores: {
    prestamos_vencidos: 0,
    reservaciones_disponibles: 0,
    multas_pendientes: 0,
  },
})

export function useAuthStore() {
  const estaAutenticado = computed(() => Boolean(state.empleado))
  const rolActual = computed(() => state.empleado?.rol || '')

  function tieneRol(rolesPermitidos) {
    if (!rolesPermitidos || rolesPermitidos.length === 0) return true
    return rolesPermitidos.includes(rolActual.value)
  }

  async function cargarSesion(forzar = false) {
    if (state.cargado && !forzar) return state.empleado
    try {
      const res = await apiGet('/auth/me')
      state.empleado = res.datos
    } catch {
      state.empleado = null
    } finally {
      state.cargado = true
    }
    return state.empleado
  }

  function establecerEmpleado(empleado) {
    state.empleado = empleado
    state.cargado = true
  }

  function limpiarSesion() {
    state.empleado = null
    state.cargado = true
  }

  async function cerrarSesion() {
    try {
      await apiPost('/auth/logout', {})
    } finally {
      limpiarSesion()
    }
  }

  function actualizarContadores(nuevos) {
    if (!nuevos) return
    state.contadores = { ...state.contadores, ...nuevos }
  }

  return {
    state,
    estaAutenticado,
    rolActual,
    tieneRol,
    cargarSesion,
    establecerEmpleado,
    limpiarSesion,
    cerrarSesion,
    actualizarContadores,
  }
}
