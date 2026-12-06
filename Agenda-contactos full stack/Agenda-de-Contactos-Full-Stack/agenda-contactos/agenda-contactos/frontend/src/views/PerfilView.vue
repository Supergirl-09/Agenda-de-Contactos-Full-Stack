<script setup>
import { reactive, ref, computed, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import AlertMessage from '@/components/AlertMessage.vue'
import AvatarImg from '@/components/AvatarImg.vue'
import ImageInput from '@/components/ImageInput.vue'
import { decodificarHtml } from '@/utils/texto'
import { validarNombreUsuario, validarPassword, validarConfirmacion, validarImagen } from '@/utils/validaciones'

const auth = useAuthStore()
const ui = useUiStore()

const cargando = ref(true)
const errorCarga = ref('')
const errorApi = ref('')
const enviando = ref(false)

const form = reactive({ nombre_de_usuario: '', password: '', confirmar: '' })
const foto = ref(null)
const errores = reactive({ nombre_de_usuario: '', password: '', confirmar: '', foto: '' })

const nombre = computed(() => decodificarHtml(auth.usuario?.nombre_de_usuario || ''))
const fechaRegistro = computed(() => {
  const f = auth.usuario?.fecha_registro
  if (!f) return ''
  const fecha = new Date(String(f).replace(' ', 'T'))
  return isNaN(fecha) ? f : fecha.toLocaleDateString('es-MX', { year: 'numeric', month: 'long', day: 'numeric' })
})

function rellenarFormulario() {
  form.nombre_de_usuario = nombre.value
  form.password = ''
  form.confirmar = ''
  foto.value = null
}

onMounted(async () => {
  try {
    await auth.cargarPerfil()
  } catch (error) {
    errorCarga.value = error.message
  } finally {
    rellenarFormulario()
    cargando.value = false
  }
})

function validar() {
  errores.nombre_de_usuario = validarNombreUsuario(form.nombre_de_usuario)
  errores.password = validarPassword(form.password, { opcional: true })
  errores.confirmar = form.password ? validarConfirmacion(form.password, form.confirmar) : ''
  errores.foto = foto.value ? validarImagen(foto.value) : ''
  return Object.values(errores).every((e) => !e)
}

async function guardar() {
  errorApi.value = ''
  if (!validar()) return

  const datos = new FormData()
  datos.append('nombre_de_usuario', form.nombre_de_usuario.trim())
  if (form.password) datos.append('password', form.password)
  if (foto.value) datos.append('foto', foto.value)

  enviando.value = true
  try {
    const respuesta = await auth.editarPerfil(datos)
    ui.mostrar('exito', respuesta.message || 'Perfil actualizado correctamente')
    rellenarFormulario()
  } catch (error) {
    errorApi.value = error.message
  } finally {
    enviando.value = false
  }
}
</script>

<template>
  <section>
    <div class="encabezado-pagina">
      <h1>Mi perfil</h1>
    </div>

    <p v-if="cargando" class="cargando">Cargando perfil…</p>

    <div v-else class="perfil">
      <aside class="tarjeta perfil__resumen">
        <AvatarImg :src="auth.usuario?.foto || ''" :nombre="nombre" :tamano="120" />
        <h2>{{ nombre }}</h2>
        <p v-if="fechaRegistro" class="texto-suave">Miembro desde {{ fechaRegistro }}</p>
        <AlertMessage tipo="error" :mensaje="errorCarga" @cerrar="errorCarga = ''" />
      </aside>

      <div class="tarjeta">
        <h2 class="tarjeta__titulo">Editar datos</h2>
        <AlertMessage tipo="error" :mensaje="errorApi" @cerrar="errorApi = ''" />

        <form novalidate @submit.prevent="guardar">
          <div class="campo">
            <label for="usuario">Nombre de usuario <span class="requerido">*</span></label>
            <input
              id="usuario"
              v-model="form.nombre_de_usuario"
              type="text"
              maxlength="50"
              :class="{ 'input--error': errores.nombre_de_usuario }"
            />
            <p v-if="errores.nombre_de_usuario" class="campo__error">{{ errores.nombre_de_usuario }}</p>
          </div>

          <div class="fila">
            <div class="campo">
              <label for="password">Nueva contraseña</label>
              <input
                id="password"
                v-model="form.password"
                type="password"
                autocomplete="new-password"
                placeholder="Déjala vacía para no cambiarla"
                :class="{ 'input--error': errores.password }"
              />
              <p v-if="errores.password" class="campo__error">{{ errores.password }}</p>
            </div>
            <div class="campo">
              <label for="confirmar">Confirmar contraseña</label>
              <input
                id="confirmar"
                v-model="form.confirmar"
                type="password"
                autocomplete="new-password"
                :disabled="!form.password"
                :class="{ 'input--error': errores.confirmar }"
              />
              <p v-if="errores.confirmar" class="campo__error">{{ errores.confirmar }}</p>
            </div>
          </div>

          <ImageInput
            v-model="foto"
            v-model:error="errores.foto"
            etiqueta="Foto de perfil (opcional)"
            :actual="auth.usuario?.foto || ''"
          />

          <button type="submit" class="btn btn--primario" :disabled="enviando">
            {{ enviando ? 'Guardando…' : 'Guardar cambios' }}
          </button>
        </form>
      </div>
    </div>
  </section>
</template>
