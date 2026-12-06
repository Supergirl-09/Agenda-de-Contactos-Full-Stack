<script setup>
import { ref, computed, watch, onBeforeUnmount } from 'vue'
import { validarImagen, MAX_IMAGEN_MB } from '@/utils/validaciones'

// Selector de imagen con vista previa y validación de formato (JPG, PNG, WEBP) y tamaño
const archivo = defineModel({ default: null })

const props = defineProps({
  etiqueta: { type: String, default: 'Foto' },
  obligatoria: { type: Boolean, default: false },
  actual: { type: String, default: '' }, // URL de la imagen guardada (al editar)
  error: { type: String, default: '' },
  id: { type: String, default: 'foto' }
})
const emit = defineEmits(['update:error'])

const vistaPrevia = ref('')
const input = ref(null)

const imagenMostrada = computed(() => vistaPrevia.value || props.actual)

function liberar() {
  if (vistaPrevia.value) URL.revokeObjectURL(vistaPrevia.value)
  vistaPrevia.value = ''
}

function alSeleccionar(evento) {
  const seleccionado = evento.target.files?.[0] || null
  liberar()
  if (!seleccionado) {
    archivo.value = null
    emit('update:error', props.obligatoria ? 'La foto es obligatoria.' : '')
    return
  }
  const mensaje = validarImagen(seleccionado)
  if (mensaje) {
    archivo.value = null
    evento.target.value = ''
    emit('update:error', mensaje)
    return
  }
  archivo.value = seleccionado
  vistaPrevia.value = URL.createObjectURL(seleccionado)
  emit('update:error', '')
}

function quitar() {
  liberar()
  archivo.value = null
  if (input.value) input.value.value = ''
  emit('update:error', '')
}

// Si el componente padre limpia el archivo (p. ej. después de guardar), se limpia la vista previa
watch(archivo, (valor) => {
  if (!valor) {
    liberar()
    if (input.value) input.value.value = ''
  }
})

onBeforeUnmount(liberar)
</script>

<template>
  <div class="campo">
    <label :for="id">
      {{ etiqueta }} <span v-if="obligatoria" class="requerido">*</span>
    </label>
    <div class="imagen-input" :class="{ 'imagen-input--error': error }">
      <div class="imagen-input__preview">
        <img v-if="imagenMostrada" :src="imagenMostrada" alt="Vista previa" />
        <span v-else class="imagen-input__vacio">Sin imagen</span>
      </div>
      <div class="imagen-input__acciones">
        <input
          :id="id"
          ref="input"
          type="file"
          accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
          @change="alSeleccionar"
        />
        <small class="ayuda">JPG, PNG o WEBP · máximo {{ MAX_IMAGEN_MB }} MB</small>
        <small v-if="actual && !vistaPrevia" class="ayuda">Si no eliges otra imagen se conserva la actual.</small>
        <button v-if="vistaPrevia" type="button" class="btn btn--texto" @click="quitar">Quitar imagen seleccionada</button>
      </div>
    </div>
    <p v-if="error" class="campo__error">{{ error }}</p>
  </div>
</template>
