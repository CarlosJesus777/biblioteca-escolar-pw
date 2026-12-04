/**
 * Cliente AJAX centralizado (Unidad 2: Fetch API + JSON).
 * Todas las peticiones envían cookies de sesión (credentials: 'include')
 * y procesan el contrato uniforme: { exito, mensaje, datos, errores }.
 */

const BASE_API = '/api'

async function request(method, path, body = null, params = null) {
  let url = path.startsWith('/api') ? path : `${BASE_API}${path}`

  if (params && typeof params === 'object') {
    const query = new URLSearchParams()
    Object.entries(params).forEach(([key, val]) => {
      if (val !== undefined && val !== null && val !== '') {
        query.append(key, String(val))
      }
    })
    const qs = query.toString()
    if (qs) {
      url += (url.includes('?') ? '&' : '?') + qs
    }
  }

  const options = {
    method,
    credentials: 'include',
    headers: {
      Accept: 'application/json',
    },
  }

  if (body !== null && method !== 'GET' && method !== 'HEAD') {
    options.headers['Content-Type'] = 'application/json'
    options.body = JSON.stringify(body)
  }

  const response = await fetch(url, options)
  let payload = null

  try {
    payload = await response.json()
  } catch {
    payload = {
      exito: false,
      mensaje: `Error inesperado del servidor (HTTP ${response.status})`,
      datos: null,
      errores: null,
    }
  }

  if (response.status === 401 && !url.includes('/auth/login')) {
    window.dispatchEvent(new CustomEvent('biblioteca:unauthorized'))
  }

  if (!response.ok || payload?.exito === false) {
    const err = new Error(payload?.mensaje || `Error HTTP ${response.status}`)
    err.status = response.status
    err.errores = payload?.errores || null
    err.payload = payload
    throw err
  }

  return payload
}

export const apiGet = (path, params = null) => request('GET', path, null, params)
export const apiPost = (path, body = {}) => request('POST', path, body)
export const apiPut = (path, body = {}) => request('PUT', path, body)
export const apiPatch = (path, body = {}) => request('PATCH', path, body)
export const apiDelete = (path, body = null) => request('DELETE', path, body)

export function buildExportUrl(path, params = {}) {
  const base = path.startsWith('/api') ? path : `${BASE_API}${path}`
  const query = new URLSearchParams()
  Object.entries(params).forEach(([k, v]) => {
    if (v !== undefined && v !== null && v !== '') {
      query.append(k, String(v))
    }
  })
  const qs = query.toString()
  return qs ? `${base}?${qs}` : base
}
