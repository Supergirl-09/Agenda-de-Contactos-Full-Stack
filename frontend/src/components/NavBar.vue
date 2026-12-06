<script setup>
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useContactosStore } from '@/stores/contactos'
import { useUiStore } from '@/stores/ui'
import AvatarImg from '@/components/AvatarImg.vue'
import { decodificarHtml } from '@/utils/texto'

const auth = useAuthStore()
const contactos = useContactosStore()
const ui = useUiStore()
const router = useRouter()

const menuAbierto = ref(false)
const saliendo = ref(false)
const nombre = computed(() => decodificarHtml(auth.usuario?.nombre_de_usuario || 'Usuario'))

async function cerrarSesion() {
  saliendo.value = true
  await auth.logout()
  contactos.reiniciar()
  saliendo.value = false
  menuAbierto.value = false
  ui.mostrar('info', 'Sesión cerrada correctamente.')
  router.push({ name: 'login' })
}
</script>

<template>
  <header class="navbar">
    <div class="navbar__contenido">
      <RouterLink :to="{ name: 'contactos' }" class="navbar__marca" @click="menuAbierto = false">
        <span class="navbar__logo" aria-hidden="true">☎</span> Agenda
      </RouterLink>

      <button
        type="button"
        class="navbar__hamburguesa"
        :aria-expanded="menuAbierto"
        aria-label="Abrir menú"
        @click="menuAbierto = !menuAbierto"
      >
        <span></span><span></span><span></span>
      </button>

      <nav class="navbar__menu" :class="{ 'navbar__menu--abierto': menuAbierto }" @click="menuAbierto = false">
        <RouterLink :to="{ name: 'contactos' }" class="navbar__link">Contactos</RouterLink>
        <RouterLink :to="{ name: 'contacto-nuevo' }" class="navbar__link">Nuevo contacto</RouterLink>
        <RouterLink :to="{ name: 'perfil' }" class="navbar__link navbar__perfil">
          <AvatarImg :src="auth.usuario?.foto || ''" :nombre="nombre" :tamano="30" />
          <span>{{ nombre }}</span>
        </RouterLink>
        <button type="button" class="btn btn--salir" :disabled="saliendo" @click.stop="cerrarSesion">
          {{ saliendo ? 'Saliendo…' : 'Cerrar sesión' }}
        </button>
      </nav>
    </div>
  </header>
</template>
