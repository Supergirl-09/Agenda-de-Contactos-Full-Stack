import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { apiRequest } from '@/services/http'

const CLAVE_STORAGE = 'agenda_sesion'

function leerSesionGuardada() {
  try {
    return JSON.parse(localStorage.getItem(CLAVE_STORAGE)) || null
  } catch {
    return null
  }
}

/**
 * Store de autenticación: guarda el token y los datos básicos del usuario
 * en Pinia y los respalda en localStorage para conservar la sesión al recargar.
 */
export const useAuthStore = defineStore('auth', () => {
  const guardada = leerSesionGuardada()
  const token = ref(guardada?.token || '')
  const usuario = ref(guardada?.usuario || null)

  const estaAutenticado = computed(() => Boolean(token.value))

  function persistir() {
    try {
      if (token.value) {
        localStorage.setItem(CLAVE_STORAGE, JSON.stringify({ token: token.value, usuario: usuario.value }))
      } else {
        localStorage.removeItem(CLAVE_STORAGE)
      }
    } catch {
      /* localStorage no disponible: la sesión vive solo en Pinia */
    }
  }

  function limpiarSesion() {
    token.value = ''
    usuario.value = null
    persistir()
  }

  async function login(nombre_de_usuario, password) {
    const respuesta = await apiRequest('auth/login.php', {
      method: 'POST',
      json: { nombre_de_usuario, password }
    })
    if (!respuesta.token) throw new Error('El servidor no devolvió un token.')

    token.value = respuesta.token
    usuario.value = respuesta.usuario || { nombre_de_usuario, foto: '' }
    persistir()
    return respuesta
  }

  async function registrar(formData) {
    return apiRequest('auth/registrar.php', { method: 'POST', formData })
  }

  async function cargarPerfil() {
    const respuesta = await apiRequest('auth/perfil.php', { token: token.value })
    if (respuesta.data) {
      usuario.value = { ...usuario.value, ...respuesta.data }
      persistir()
    }
    return respuesta
  }

  async function editarPerfil(formData) {
    const respuesta = await apiRequest('auth/editar.php', { method: 'POST', formData, token: token.value })
    const nuevos = respuesta.usuario || respuesta.data
    if (nuevos) {
      usuario.value = { ...usuario.value, ...nuevos }
      persistir()
    }
    // Se vuelve a consultar el perfil para mostrar los datos reales del servidor
    await cargarPerfil().catch(() => {})
    return respuesta
  }

  async function logout() {
    try {
      if (token.value) {
        await apiRequest('auth/logout.php', { method: 'POST', json: {}, token: token.value })
      }
    } catch {
      /* aunque falle el servidor, la sesión local se cierra */
    } finally {
      limpiarSesion()
    }
  }

  return { token, usuario, estaAutenticado, login, registrar, cargarPerfil, editarPerfil, logout, limpiarSesion }
})
