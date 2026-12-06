<script setup>
import { onMounted, onBeforeUnmount, ref } from 'vue'

// Ventana de confirmación antes de una acción destructiva (eliminar)
defineProps({
  titulo: { type: String, default: '¿Estás seguro?' },
  mensaje: { type: String, default: '' },
  textoConfirmar: { type: String, default: 'Eliminar' },
  procesando: { type: Boolean, default: false }
})
const emit = defineEmits(['confirmar', 'cancelar'])
const botonCancelar = ref(null)

function alPresionarTecla(e) {
  if (e.key === 'Escape') emit('cancelar')
}
onMounted(() => {
  document.addEventListener('keydown', alPresionarTecla)
  botonCancelar.value?.focus()
})
onBeforeUnmount(() => document.removeEventListener('keydown', alPresionarTecla))
</script>

<template>
  <Teleport to="body">
    <div class="modal-fondo" @click.self="emit('cancelar')">
      <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-titulo">
        <h2 id="modal-titulo">{{ titulo }}</h2>
        <p>{{ mensaje }}</p>
        <div class="modal__acciones">
          <button ref="botonCancelar" type="button" class="btn btn--secundario" :disabled="procesando" @click="emit('cancelar')">
            Cancelar
          </button>
          <button type="button" class="btn btn--peligro" :disabled="procesando" @click="emit('confirmar')">
            {{ procesando ? 'Eliminando…' : textoConfirmar }}
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>
