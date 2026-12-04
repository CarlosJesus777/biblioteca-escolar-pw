import Swal from 'sweetalert2'

const Toast = Swal.mixin({
  toast: true,
  position: 'top-end',
  showConfirmButton: false,
  timer: 3000,
  timerProgressBar: true,
})

export function toastExito(mensaje) {
  return Toast.fire({
    icon: 'success',
    title: mensaje,
  })
}

export function alertaError(mensaje, titulo = 'Ocurrió un error') {
  return Swal.fire({
    icon: 'error',
    title: titulo,
    text: mensaje,
    confirmButtonColor: '#0f3d6e',
  })
}

export function alertaAdvertencia(mensaje, titulo = 'Atención') {
  return Swal.fire({
    icon: 'warning',
    title: titulo,
    text: mensaje,
    confirmButtonColor: '#0f3d6e',
  })
}

export async function confirmarAccion(titulo, texto, textoBoton = 'Sí, continuar') {
  const res = await Swal.fire({
    icon: 'question',
    title: titulo,
    text: texto,
    showCancelButton: true,
    confirmButtonText: textoBoton,
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#0f3d6e',
    cancelButtonColor: '#64748b',
  })
  return res.isConfirmed
}

export async function confirmarIncidencia(titulo, texto) {
  const res = await Swal.fire({
    icon: 'warning',
    title: titulo,
    text: texto,
    showCancelButton: true,
    confirmButtonText: 'Confirmar registro',
    cancelButtonText: 'Revisar',
    confirmButtonColor: '#dc2626',
    cancelButtonColor: '#64748b',
  })
  return res.isConfirmed
}
