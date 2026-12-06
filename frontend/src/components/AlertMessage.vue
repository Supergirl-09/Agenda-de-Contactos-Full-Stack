<script setup>
// Muestra mensajes de éxito, error o información devueltos por el API
defineProps({
  tipo: { type: String, default: 'info' }, // 'exito' | 'error' | 'info'
  mensaje: { type: String, default: '' },
  cerrable: { type: Boolean, default: true }
})
const emit = defineEmits(['cerrar'])
const iconos = { exito: '✔', error: '✖', info: 'ℹ' }
</script>

<template>
  <div v-if="mensaje" class="alerta" :class="`alerta--${tipo}`" role="alert">
    <span class="alerta__icono" aria-hidden="true">{{ iconos[tipo] || iconos.info }}</span>
    <span class="alerta__texto">{{ mensaje }}</span>
    <button v-if="cerrable" type="button" class="alerta__cerrar" aria-label="Cerrar" @click="emit('cerrar')">×</button>
  </div>
</template>
