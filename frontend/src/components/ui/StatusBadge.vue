<template>
  <span class="badge" :class="badgeClass">{{ etiqueta }}</span>
</template>

<script setup>
import { computed } from 'vue'
import {
  badgeEstadoEjemplar,
  badgeEstadoMulta,
  badgeEstadoPrestamo,
  badgeEstadoReservacion,
} from '@/utils/formatters'

const props = defineProps({
  tipo: { type: String, required: true }, // ejemplar | prestamo | multa | reservacion | activo
  estado: { type: [String, Number, Boolean], default: '' },
})

const etiqueta = computed(() => {
  if (props.tipo === 'activo') return Number(props.estado) === 1 ? 'Activo' : 'Inactivo'
  return props.estado || '—'
})

const badgeClass = computed(() => {
  if (props.tipo === 'ejemplar') return badgeEstadoEjemplar(props.estado)
  if (props.tipo === 'prestamo') return badgeEstadoPrestamo(props.estado)
  if (props.tipo === 'multa') return badgeEstadoMulta(props.estado)
  if (props.tipo === 'reservacion') return badgeEstadoReservacion(props.estado)
  if (props.tipo === 'activo') return Number(props.estado) === 1 ? 'bg-success' : 'bg-secondary'
  return 'bg-secondary'
})
</script>
