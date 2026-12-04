import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { alertaAdvertencia } from '@/utils/alerts'

import MainLayout from '@/components/layout/MainLayout.vue'
import LoginView from '@/views/LoginView.vue'
import DashboardView from '@/views/DashboardView.vue'
import CatalogoView from '@/views/CatalogoView.vue'
import EjemplaresView from '@/views/EjemplaresView.vue'
import UsuariosView from '@/views/UsuariosView.vue'
import PrestamosView from '@/views/PrestamosView.vue'
import DevolucionesView from '@/views/DevolucionesView.vue'
import ReservacionesView from '@/views/ReservacionesView.vue'
import MultasView from '@/views/MultasView.vue'
import ReportesHistorialView from '@/views/ReportesHistorialView.vue'
import PersonalConfigView from '@/views/PersonalConfigView.vue'

const ALL_ROLES = ['Administrador', 'Bibliotecario', 'Auxiliar']

const routes = [
  {
    path: '/login',
    name: 'login',
    component: LoginView,
    meta: { guestOnly: true, title: 'Iniciar sesión' },
  },
  {
    path: '/',
    component: MainLayout,
    meta: { requiresAuth: true },
    children: [
      { path: '', redirect: { name: 'dashboard' } },
      {
        path: 'dashboard',
        name: 'dashboard',
        component: DashboardView,
        meta: { requiresAuth: true, roles: ALL_ROLES, title: 'Dashboard' },
      },
      {
        path: 'catalogo',
        name: 'catalogo',
        component: CatalogoView,
        meta: { requiresAuth: true, roles: ALL_ROLES, title: 'Catálogo bibliográfico' },
      },
      {
        path: 'ejemplares',
        name: 'ejemplares',
        component: EjemplaresView,
        meta: { requiresAuth: true, roles: ALL_ROLES, title: 'Ejemplares (Inventario)' },
      },
      {
        path: 'usuarios',
        name: 'usuarios',
        component: UsuariosView,
        meta: { requiresAuth: true, roles: ALL_ROLES, title: 'Usuarios (Lectores)' },
      },
      {
        path: 'prestamos',
        name: 'prestamos',
        component: PrestamosView,
        meta: { requiresAuth: true, roles: ALL_ROLES, title: 'Préstamos' },
      },
      {
        path: 'devoluciones',
        name: 'devoluciones',
        component: DevolucionesView,
        meta: { requiresAuth: true, roles: ALL_ROLES, title: 'Devoluciones' },
      },
      {
        path: 'reservaciones',
        name: 'reservaciones',
        component: ReservacionesView,
        meta: { requiresAuth: true, roles: ALL_ROLES, title: 'Reservaciones' },
      },
      {
        path: 'multas',
        name: 'multas',
        component: MultasView,
        meta: { requiresAuth: true, roles: ALL_ROLES, title: 'Multas' },
      },
      {
        path: 'reportes',
        name: 'reportes',
        component: ReportesHistorialView,
        meta: { requiresAuth: true, roles: ALL_ROLES, title: 'Reportes e Historial' },
      },
      {
        path: 'personal',
        name: 'personal',
        component: PersonalConfigView,
        meta: { requiresAuth: true, roles: ['Administrador'], title: 'Personal y Configuración' },
      },
    ],
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: { name: 'dashboard' },
  },
]

const router = createRouter({
  history: createWebHistory('/'),
  routes,
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()
  await auth.cargarSesion()

  if (to.meta.requiresAuth && !auth.estaAutenticado.value) {
    return { name: 'login' }
  }

  if (to.meta.guestOnly && auth.estaAutenticado.value) {
    return { name: 'dashboard' }
  }

  if (to.meta.roles && !auth.tieneRol(to.meta.roles)) {
    alertaAdvertencia('No tienes permisos para acceder a esta sección.')
    return { name: 'dashboard' }
  }

  document.title = `${to.meta.title || 'Sistema'} — Biblioteca Escolar`
  return true
})

window.addEventListener('biblioteca:unauthorized', () => {
  const auth = useAuthStore()
  auth.limpiarSesion()
  if (router.currentRoute.value.name !== 'login') {
    router.push({ name: 'login' })
  }
})

export default router
