<template>
  <div class="table-responsive">
    <DataTable
      :data="data"
      :columns="columns"
      :options="mergedOptions"
      class="table table-hover table-striped align-middle w-100"
    >
      <template v-for="(_, slotName) in $slots" :key="slotName" #[slotName]="slotProps">
        <slot :name="slotName" v-bind="slotProps || {}" />
      </template>
    </DataTable>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import DataTable from 'datatables.net-vue3'
import DataTablesCore from 'datatables.net-bs5'

DataTable.use(DataTablesCore)

const props = defineProps({
  data: { type: Array, default: () => [] },
  columns: { type: Array, default: () => [] },
  options: { type: Object, default: () => ({}) },
})

const mergedOptions = computed(() => ({
  pageLength: 10,
  language: {
    search: 'Buscar:',
    lengthMenu: 'Mostrar _MENU_ registros',
    info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
    infoEmpty: 'Sin registros disponibles',
    infoFiltered: '(filtrado de _MAX_ registros)',
    zeroRecords: 'No se encontraron coincidencias',
    emptyTable: 'No hay datos registrados',
    paginate: {
      first: 'Primero',
      previous: 'Anterior',
      next: 'Siguiente',
      last: 'Último',
    },
  },
  ...props.options,
}))
</script>
