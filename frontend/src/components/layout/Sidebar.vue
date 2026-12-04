<template>
  <aside class="app-sidebar p-3 d-flex flex-column" :class="{ show: abierto }">
    <div class="d-flex align-items-center justify-content-between mb-4 px-1">
      <div class="d-flex align-items-center gap-2">
        <i class="bi bi-book-half fs-4"></i>
        <div>
          <div class="fw-bold lh-1">Biblioteca</div>
          <small class="text-white-50">Control Escolar</small>
        </div>
      </div>
      <button class="btn btn-sm btn-outline-light d-lg-none" @click="$emit('cerrar')">
        <i class="bi bi-x-lg"></i>
      </button>
    </div>

    <ul class="nav nav-pills flex-column flex-grow-1">
      <li v-for="item in menuFiltrado" :key="item.to" class="nav-item">
        <router-link :to="item.to" class="nav-link" active-class="active" @click="$emit('cerrar')">
          <span><i :class="item.icon" class="me-2"></i>{{ item.label }}</span>
          <span v-if="item.badge && item.badge > 0" class="badge rounded-pill" :class="item.badgeClass || 'bg-danger'">
            {{ item.badge }}
          </span>
        </router-link>
      </li>
    </ul>

    <div class="border-top border-white border-opacity-25 pt-3 small text-white-50 px-1">
      Rol: <strong class="text-white">{{ auth.rolActual.value || '—' }}</strong>
    </div>
  </aside>
</template>

<script setup>
import { computed } from 'vue'
import { useAuthStore } from '@/stores/auth'

defineProps({
  abierto: { type: Boolean, default: false },
})
defineEmits(['cerrar'])

const auth = useAuthStore()

const menuItems = computed(() => [
  { to: '/dashboard', label: 'Dashboard', icon: 'bi bi-speedometer2', roles: null },
  { to: '/catalogo', label: 'Catálogo', icon: 'bi bi-journal-bookmark', roles: null },
  { to: '/ejemplares', label: 'Ejemplares', icon: 'bi bi-upc-scan', roles: null },
  { to: '/usuarios', label: 'Usuarios', icon: 'bi bi-people', roles: null },
  {
    to: '/prestamos',
    label: 'Préstamos',
    icon: 'bi bi-arrow-left-right',
    roles: null,
    badge: auth.state.contadores.prestamos_vencidos,
    badgeClass: 'bg-danger',
  },
  { to: '/devoluciones', label: 'Devoluciones', icon: 'bi bi-box-arrow-in-left', roles: null },
  {
    to: '/reservaciones',
    label: 'Reservaciones',
    icon: 'bi bi-bookmark-check',
    roles: null,
    badge: auth.state.contadores.reservaciones_disponibles,
    badgeClass: 'bg-info text-dark',
  },
  {
    to: '/multas',
    label: 'Multas',
    icon: 'bi bi-cash-coin',
    roles: null,
    badge: auth.state.contadores.multas_pendientes,
    badgeClass: 'bg-warning text-dark',
  },
  { to: '/reportes', label: 'Reportes e Historial', icon: 'bi bi-file-earmark-bar-graph', roles: null },
  { to: '/personal', label: 'Personal y Config.', icon: 'bi bi-shield-lock', roles: ['Administrador'] },
])

const menuFiltrado = computed(() =>
  menuItems.value.filter((item) => !item.roles || auth.tieneRol(item.roles))
)
</script>
