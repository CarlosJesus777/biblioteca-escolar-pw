/**
 * Utilidades de formato para moneda (MXN), fechas (dd/mm/aaaa) y badges de estado.
 */

const mxnFormatter = new Intl.NumberFormat('es-MX', {
  style: 'currency',
  currency: 'MXN',
  minimumFractionDigits: 2,
  maximumFractionDigits: 2,
})

export function formatMXN(valor) {
  const num = Number(valor ?? 0)
  return mxnFormatter.format(Number.isNaN(num) ? 0 : num)
}

export function formatFecha(fechaSql) {
  if (!fechaSql) return '—'
  const str = String(fechaSql).slice(0, 10)
  const partes = str.split('-')
  if (partes.length !== 3) return str
  return `${partes[2]}/${partes[1]}/${partes[0]}`
}

export function badgeEstadoEjemplar(estado) {
  const mapa = {
    Disponible: 'bg-success',
    Bueno: 'bg-success',
    Prestado: 'bg-warning text-dark',
    Dañado: 'bg-danger',
    Perdido: 'bg-dark',
    Mantenimiento: 'bg-secondary',
  }
  return mapa[estado] || 'bg-secondary'
}

export function badgeEstadoPrestamo(estado) {
  const mapa = {
    Activo: 'bg-primary',
    Devuelto: 'bg-success',
    Vencido: 'bg-danger',
    Cancelado: 'bg-secondary',
  }
  return mapa[estado] || 'bg-secondary'
}

export function badgeEstadoMulta(estado) {
  const mapa = {
    Pendiente: 'bg-danger',
    Pagada: 'bg-success',
    Cancelada: 'bg-secondary',
  }
  return mapa[estado] || 'bg-secondary'
}

export function badgeEstadoReservacion(estado) {
  const mapa = {
    Pendiente: 'bg-warning text-dark',
    Disponible: 'bg-info text-dark',
    Atendida: 'bg-success',
    Cancelada: 'bg-secondary',
    Vencida: 'bg-danger',
  }
  return mapa[estado] || 'bg-secondary'
}
