/**
 * Validaciones de formato compartidas para formularios Vue 3.
 * Deben mantenerse alineadas con las reglas de los controladores en CodeIgniter 4.
 */

export function esNombrePersona(valor) {
  const s = String(valor ?? '').trim()
  return s !== '' && /^[\p{L}\s'-]+$/u.test(s) && /\p{L}/u.test(s)
}

export function esNombreAutor(valor) {
  const s = String(valor ?? '').trim()
  return s !== '' && /^[\p{L}\s.'-]+$/u.test(s) && /\p{L}/u.test(s)
}

export function esSoloLetrasLugar(valor) {
  const s = String(valor ?? '').trim()
  return s !== '' && /^[\p{L}\s-]+$/u.test(s) && /\p{L}/u.test(s)
}

export function esNombreCatalogo(valor) {
  const s = String(valor ?? '').trim()
  return s !== '' && /^[\p{L}\p{N}\s.'&-]+$/u.test(s) && /\p{L}/u.test(s)
}

export function esTelefono10(valor) {
  const s = String(valor ?? '').trim()
  return /^\d{10}$/.test(s)
}

export function esIsbnValido(valor) {
  const s = String(valor ?? '').trim()
  if (!/^[\d\s-]*[\dXx]$/.test(s)) return false
  const limpio = s.replace(/[\s-]+/g, '')
  return /^(?:\d{9}[\dXx]|\d{13})$/.test(limpio)
}

export function esCorreoValido(valor) {
  const s = String(valor ?? '').trim()
  return s !== '' && s.length <= 100 && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(s)
}

export function esCodigoAlfanumerico(valor) {
  const s = String(valor ?? '').trim()
  return s !== '' && /^[A-Za-z0-9-]+$/.test(s)
}

export function esUsuarioValido(valor) {
  const s = String(valor ?? '').trim()
  return /^[A-Za-z0-9._-]{3,50}$/.test(s)
}
