import { defineStore } from 'pinia'
import { ref } from 'vue'

/**
 * Mensajes flotantes (toast) para mostrar el resultado de una operación
 * aunque se cambie de vista (p. ej. "Contacto creado correctamente").
 */
export const useUiStore = defineStore('ui', () => {
  const mensaje = ref(null) // { tipo: 'exito' | 'error' | 'info', texto }
  let temporizador = null

  function mostrar(tipo, texto, duracion = 4000) {
    clearTimeout(temporizador)
    mensaje.value = { tipo, texto }
    temporizador = setTimeout(cerrar, duracion)
  }

  function cerrar() {
    clearTimeout(temporizador)
    mensaje.value = null
  }

  return { mensaje, mostrar, cerrar }
})
