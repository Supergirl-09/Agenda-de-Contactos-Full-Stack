<script setup>
import { useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import NavBar from '@/components/NavBar.vue'
import AlertMessage from '@/components/AlertMessage.vue'

const auth = useAuthStore()
const ui = useUiStore()
const route = useRoute()
</script>

<template>
  <NavBar v-if="auth.estaAutenticado" />

  <main class="contenedor">
    <!-- :key fuerza a recrear la vista al cambiar entre "nuevo" y "editar" -->
    <RouterView :key="route.fullPath" />
  </main>

  <div class="toast-zona" aria-live="polite">
    <Transition name="toast">
      <AlertMessage
        v-if="ui.mensaje"
        :tipo="ui.mensaje.tipo"
        :mensaje="ui.mensaje.texto"
        class="toast"
        @cerrar="ui.cerrar()"
      />
    </Transition>
  </div>

  <footer class="pie">Agenda de Contactos · Proyecto Final de Programación Web</footer>
</template>
