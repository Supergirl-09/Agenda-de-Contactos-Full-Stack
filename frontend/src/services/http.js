import { getApiUrl } from '@/config/api'

/**
 * Error con el mensaje que devolvió el API (o uno claro si falló la conexión).
 */
export class ApiError extends Error {
  constructor(message, status = 0, data = null) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.data = data
  }
}

// Función que se ejecuta cuando el token ya no es válido (se registra en main.js)
let alExpirarSesion = null
export function setSesionExpiradaHandler(fn) {
  alExpirarSesion = fn
}

/**
 * Interpreta la respuesta como JSON. Si el servidor agregó texto extra
 * (avisos de PHP, BOM, etc.) intenta rescatar el objeto JSON.
 */
function interpretarJson(texto) {
  if (!texto) return null
  try {
    return JSON.parse(texto)
  } catch {
    const inicio = texto.indexOf('{')
    const fin = texto.lastIndexOf('}')
    if (inicio !== -1 && fin > inicio) {
      try {
        return JSON.parse(texto.slice(inicio, fin + 1))
      } catch {
        return null
      }
    }
    return null
  }
}

function pareceErrorDeToken(status, mensaje) {
  if (status === 401 || status === 403) return true
  return /token|sesi[oó]n/i.test(mensaje) && /inv[aá]lid|expir|no proporcionado|requerid|denegad|no autorizad/i.test(mensaje)
}

/**
 * Petición HTTP genérica al API.
 * @param {string} ruta      p. ej. 'auth/login.php'
 * @param {object} opciones  { method, json, formData, token, query }
 *  - json:     objeto que se envía como application/json
 *  - formData: FormData (NO se fija Content-Type; el navegador agrega el boundary)
 *  - token:    se envía como Authorization: Bearer TOKEN
 */
export async function apiRequest(ruta, { method = 'GET', json, formData, token, query } = {}) {
  let base
  try {
    base = await getApiUrl()
  } catch {
    throw new ApiError('No se pudo cargar la configuración del API (config.json).')
  }

  let url = `${base}/${ruta.replace(/^\/+/, '')}`
  if (query) url += `?${new URLSearchParams(query).toString()}`

  const headers = {}
  let body
  if (json !== undefined) {
    headers['Content-Type'] = 'application/json'
    body = JSON.stringify(json)
  } else if (formData) {
    body = formData
  }
  if (token) headers['Authorization'] = `Bearer ${token}`

  let response
  try {
    response = await fetch(url, { method, headers, body })
  } catch {
    throw new ApiError('No se pudo conectar con el servidor. Verifica la URL del API y tu conexión a internet.')
  }

  const data = interpretarJson(await response.text())

  if (!data || typeof data !== 'object') {
    throw new ApiError(`El servidor devolvió una respuesta no válida (HTTP ${response.status}).`, response.status)
  }

  if (data.success !== true) {
    const mensaje = data.message || `Ocurrió un error en la petición (HTTP ${response.status}).`
    if (token && alExpirarSesion && pareceErrorDeToken(response.status, mensaje)) {
      alExpirarSesion()
    }
    throw new ApiError(mensaje, response.status, data)
  }

  return data
}
