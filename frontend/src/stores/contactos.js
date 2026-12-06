import { defineStore } from 'pinia'
import { ref } from 'vue'
import { apiRequest } from '@/services/http'
import { useAuthStore } from '@/stores/auth'

/**
 * Store de contactos: CRUD contra los endpoints /api/contactos/*.php
 * Todas las peticiones envían el token del usuario autenticado.
 */
export const useContactosStore = defineStore('contactos', () => {
  const lista = ref([])
  const cargando = ref(false)

  const token = () => useAuthStore().token

  async function listar() {
    cargando.value = true
    try {
      const respuesta = await apiRequest('contactos/listar.php', { token: token() })
      lista.value = Array.isArray(respuesta.data) ? respuesta.data : []
      return lista.value
    } finally {
      cargando.value = false
    }
  }

  async function obtener(id) {
    const respuesta = await apiRequest('contactos/detalle.php', { query: { id }, token: token() })
    return respuesta.data
  }

  async function crear(formData) {
    return apiRequest('contactos/crear.php', { method: 'POST', formData, token: token() })
  }

  async function actualizar(formData) {
    return apiRequest('contactos/actualizar.php', { method: 'POST', formData, token: token() })
  }

  async function eliminar(id) {
    const respuesta = await apiRequest('contactos/eliminar.php', {
      method: 'POST',
      json: { id: Number(id) },
      token: token()
    })
    lista.value = lista.value.filter((c) => String(c.id) !== String(id))
    return respuesta
  }

  function reiniciar() {
    lista.value = []
  }

  return { lista, cargando, listar, obtener, crear, actualizar, eliminar, reiniciar }
})
