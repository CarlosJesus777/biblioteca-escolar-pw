<template>
  <header class="navbar navbar-expand bg-white border-bottom px-3 px-lg-4 py-2 sticky-top">
    <button class="btn btn-outline-secondary btn-sm d-lg-none me-2" @click="$emit('toggle-sidebar')">
      <i class="bi bi-list fs-5"></i>
    </button>
    <span class="navbar-brand mb-0 h6 fw-semibold text-primary">
      {{ route.meta.title || 'Sistema de Gestión de Biblioteca Escolar' }}
    </span>

    <div class="ms-auto d-flex align-items-center gap-3">
      <div class="text-end d-none sm-block d-sm-block">
        <div class="small fw-semibold">{{ nombreCompleto }}</div>
        <div class="text-muted" style="font-size: 0.75rem">{{ auth.rolActual.value }}</div>
      </div>
      <button class="btn btn-outline-danger btn-sm" @click="onLogout">
        <i class="bi bi-box-arrow-right me-1"></i>Salir
      </button>
    </div>
  </header>
</template>

<script setup>
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { confirmarAccion, toastExito } from '@/utils/alerts'

defineEmits(['toggle-sidebar'])

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

const nombreCompleto = computed(() => {
  const emp = auth.state.empleado
  if (!emp) return 'Personal'
  return `${emp.nombre || ''} ${emp.apellido_paterno || ''}`.trim()
})

async function onLogout() {
  const ok = await confirmarAccion('¿Cerrar sesión?', 'Se cerrará tu sesión actual en el sistema.', 'Sí, salir')
  if (!ok) return
  await auth.cerrarSesion()
  toastExito('Sesión cerrada correctamente')
  router.push({ name: 'login' })
}
</script>
