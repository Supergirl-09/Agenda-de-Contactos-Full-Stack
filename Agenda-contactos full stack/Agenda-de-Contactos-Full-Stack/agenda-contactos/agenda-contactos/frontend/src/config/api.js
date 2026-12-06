// Lee la URL base del API desde ./config.json (ruta relativa).
// Así el docente puede cambiar "API_URL" sin recompilar el proyecto.
let apiUrlCache = null

export async function getApiUrl() {
  if (apiUrlCache) return apiUrlCache

  // no-store: siempre leer la versión publicada más reciente del archivo
  const response = await fetch('./config.json', { cache: 'no-store' })
  if (!response.ok) throw new Error('No se pudo leer config.json')

  const config = await response.json()
  if (!config.API_URL) throw new Error('config.json no contiene la propiedad API_URL')

  apiUrlCache = String(config.API_URL).trim().replace(/\/+$/, '')
  return apiUrlCache
}
