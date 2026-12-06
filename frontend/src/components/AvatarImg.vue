<script setup>
import { ref, watch, computed } from 'vue'
import { iniciales } from '@/utils/texto'

// Muestra la imagen usando la URL completa que entrega el API.
// Si no hay foto o no carga, muestra las iniciales.
const props = defineProps({
  src: { type: String, default: '' },
  nombre: { type: String, default: '' },
  tamano: { type: Number, default: 48 }
})

const fallo = ref(false)
watch(() => props.src, () => (fallo.value = false))

const estilo = computed(() => ({
  width: `${props.tamano}px`,
  height: `${props.tamano}px`,
  fontSize: `${Math.round(props.tamano * 0.38)}px`
}))
</script>

<template>
  <img
    v-if="src && !fallo"
    :src="src"
    :alt="`Foto de ${nombre}`"
    class="avatar"
    :style="estilo"
    loading="lazy"
    @error="fallo = true"
  />
  <span v-else class="avatar avatar--iniciales" :style="estilo" aria-hidden="true">{{ iniciales(nombre) }}</span>
</template>
