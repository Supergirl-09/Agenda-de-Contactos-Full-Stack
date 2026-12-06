<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import AlertMessage from '@/components/AlertMessage.vue'
import ImageInput from '@/components/ImageInput.vue'
import { validarNombreUsuario, validarPassword, validarConfirmacion, validarImagen } from '@/utils/validaciones'

const auth = useAuthStore()
const ui = useUiStore()
const router = useRouter()

const form = reactive({ nombre_de_usuario: '', password: '', confirmar: '' })
const foto = ref(null)
const errores = reactive({ nombre_de_usuario: '', password: '', confirmar: '', foto: '' })
const errorApi = ref('')
const enviando = ref(false)

function validar() {
  errores.nombre_de_usuario = validarNombreUsuario(form.nombre_de_usuario)
  errores.password = validarPassword(form.password)
  errores.confirmar = validarConfirmacion(form.password, form.confirmar)
  errores.foto = foto.value ? validarImagen(foto.value) : ''
  return Object.values(errores).every((e) => !e)
}

async function registrarse() {
  errorApi.value = ''
  if (!validar()) return

  // multipart/form-data: el navegador genera el Content-Type con su boundary
  const datos = new FormData()
  datos.append('nombre_de_usuario', form.nombre_de_usuario.trim())
  datos.append('password', form.password)
  if (foto.value) datos.append('foto', foto.value)

  enviando.value = true
  try {
    const respuesta = await auth.registrar(datos)
    ui.mostrar('exito', `${respuesta.message || 'Usuario registrado correctamente'}. Ahora inicia sesión.`)
    router.push({ name: 'login', query: { usuario: form.nombre_de_usuario.trim() } })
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
        <h1>Crear cuenta</h1>
        <p class="texto-suave">Regístrate para administrar tus contactos</p>
      </div>

      <AlertMessage tipo="error" :mensaje="errorApi" @cerrar="errorApi = ''" />

      <form novalidate @submit.prevent="registrarse">
        <div class="campo">
          <label for="usuario">Nombre de usuario <span class="requerido">*</span></label>
          <input
            id="usuario"
            v-model="form.nombre_de_usuario"
            type="text"
            maxlength="50"
            autocomplete="username"
            :class="{ 'input--error': errores.nombre_de_usuario }"
          />
          <p v-if="errores.nombre_de_usuario" class="campo__error">{{ errores.nombre_de_usuario }}</p>
        </div>

        <div class="campo">
          <label for="password">Contraseña <span class="requerido">*</span></label>
          <input
            id="password"
            v-model="form.password"
            type="password"
            autocomplete="new-password"
            :class="{ 'input--error': errores.password }"
          />
          <p v-if="errores.password" class="campo__error">{{ errores.password }}</p>
        </div>

        <div class="campo">
          <label for="confirmar">Confirmar contraseña <span class="requerido">*</span></label>
          <input
            id="confirmar"
            v-model="form.confirmar"
            type="password"
            autocomplete="new-password"
            :class="{ 'input--error': errores.confirmar }"
          />
          <p v-if="errores.confirmar" class="campo__error">{{ errores.confirmar }}</p>
        </div>

        <ImageInput v-model="foto" v-model:error="errores.foto" etiqueta="Foto de perfil (opcional)" />

        <button type="submit" class="btn btn--primario btn--bloque" :disabled="enviando">
          {{ enviando ? 'Registrando…' : 'Registrarme' }}
        </button>
      </form>

      <p class="auth__pie">
        ¿Ya tienes cuenta? <RouterLink :to="{ name: 'login' }">Inicia sesión</RouterLink>
      </p>
    </div>
  </section>
</template>
