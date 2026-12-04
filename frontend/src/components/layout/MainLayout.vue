<template>
  <div class="app-wrapper">
    <Sidebar :abierto="sidebarAbierto" @cerrar="sidebarAbierto = false" />
    <div class="app-main">
      <Navbar @toggle-sidebar="sidebarAbierto = !sidebarAbierto" />
      <main class="app-content">
        <router-view />
      </main>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import Sidebar from './Sidebar.vue'
import Navbar from './Navbar.vue'
import { apiGet } from '@/services/api'
import { useAuthStore } from '@/stores/auth'

const sidebarAbierto = ref(false)
const auth = useAuthStore()

onMounted(async () => {
  try {
    const res = await apiGet('/dashboard/resumen')
    auth.actualizarContadores(res.datos?.contadores)
  } catch {
    // El menú sigue usable si el resumen no está disponible.
  }
})
</script>
