<script setup>
import { reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import AlertMessage from '@/components/AlertMessage.vue'

const auth = useAuthStore()
const ui = useUiStore()
const route = useRoute()
const router = useRouter()

const form = reactive({
  nombre_de_usuario: typeof route.query.usuario === 'string' ? route.query.usuario : '',
  password: ''
})
const errores = reactive({ nombre_de_usuario: '', password: '' })
const errorApi = ref('')
const enviando = ref(false)
const verPassword = ref(false)

function validar() {
  errores.nombre_de_usuario = form.nombre_de_usuario.trim() ? '' : 'Ingresa tu nombre de usuario.'
  errores.password = form.password ? '' : 'Ingresa tu contraseña.'
  return !errores.nombre_de_usuario && !errores.password
}

async function iniciarSesion() {
  errorApi.value = ''
  if (!validar()) return
  enviando.value = true
  try {
    const respuesta = await auth.login(form.nombre_de_usuario.trim(), form.password)
    ui.mostrar('exito', respuesta.message || 'Inicio de sesión exitoso')
    const destino = typeof route.query.redirect === 'string' && route.query.redirect.startsWith('/')
      ? route.query.redirect
      : '/contactos'
    router.push(destino)
  } catch (error) {
    errorApi.value = error.message
  } finally {
    enviando.value = false
  }
}
</script>

<template>
  <section class="auth">
    <div class="auth__tarjeta tarjeta">
      <div class="auth__encabezado">
        <span class="auth__logo" aria-hidden="true">☎</span>
        <h1>Iniciar sesión</h1>
        <p class="texto-suave">Accede a tu agenda de contactos</p>
      </div>

      <AlertMessage tipo="error" :mensaje="errorApi" @cerrar="errorApi = ''" />

      <form novalidate @submit.prevent="iniciarSesion">
        <div class="campo">
          <label for="usuario">Nombre de usuario <span class="requerido">*</span></label>
          <input
            id="usuario"
            v-model="form.nombre_de_usuario"
            type="text"
            autocomplete="username"
            :class="{ 'input--error': errores.nombre_de_usuario }"
          />
          <p v-if="errores.nombre_de_usuario" class="campo__error">{{ errores.nombre_de_usuario }}</p>
        </div>

        <div class="campo">
          <label for="password">Contraseña <span class="requerido">*</span></label>
          <div class="input-password">
            <input
              id="password"
              v-model="form.password"
              :type="verPassword ? 'text' : 'password'"
              autocomplete="current-password"
              :class="{ 'input--error': errores.password }"
            />
            <button type="button" class="btn btn--texto" @click="verPassword = !verPassword">
              {{ verPassword ? 'Ocultar' : 'Ver' }}
            </button>
          </div>
          <p v-if="errores.password" class="campo__error">{{ errores.password }}</p>
        </div>

        <button type="submit" class="btn btn--primario btn--bloque" :disabled="enviando">
          {{ enviando ? 'Ingresando…' : 'Iniciar sesión' }}
        </button>
      </form>

      <p class="auth__pie">
        ¿No tienes cuenta? <RouterLink :to="{ name: 'registro' }">Regístrate</RouterLink>
      </p>
    </div>
  </section>
</template>
