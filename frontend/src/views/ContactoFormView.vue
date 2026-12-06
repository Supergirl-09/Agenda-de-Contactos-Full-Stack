<script setup>
import { reactive, ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useContactosStore } from '@/stores/contactos'
import { useUiStore } from '@/stores/ui'
import AlertMessage from '@/components/AlertMessage.vue'
import ImageInput from '@/components/ImageInput.vue'
import { decodificarHtml } from '@/utils/texto'
import {
  validarRequerido,
  validarLongitud,
  validarTelefono,
  validarEmail,
  validarImagen
} from '@/utils/validaciones'

// Si llega "id" es edición; si no, es creación
const props = defineProps({ id: { type: [String, Number], default: null } })

const contactos = useContactosStore()
const ui = useUiStore()
const router = useRouter()

const esEdicion = computed(() => props.id !== null && props.id !== undefined)

const form = reactive({ nombre: '', apellido: '', telefono: '', email: '', direccion: '', notas: '' })
const foto = ref(null)
const fotoActual = ref('')
const errores = reactive({ nombre: '', apellido: '', telefono: '', email: '', direccion: '', notas: '', foto: '' })

const cargando = ref(false)
const errorCarga = ref('')
const errorApi = ref('')
const enviando = ref(false)

// Al editar: cargar los datos previos del contacto en el formulario
onMounted(async () => {
  if (!esEdicion.value) return
  cargando.value = true
  try {
    const c = await contactos.obtener(props.id)
    for (const campo of Object.keys(form)) form[campo] = decodificarHtml(c[campo])
    fotoActual.value = c.foto || ''
  } catch (error) {
    errorCarga.value = error.message
  } finally {
    cargando.value = false
  }
})

function validar() {
  errores.nombre = validarRequerido(form.nombre, 'El nombre', 100)
  errores.apellido = validarLongitud(form.apellido, 'El apellido', 100)
  errores.telefono = validarTelefono(form.telefono)
  errores.email = validarEmail(form.email)
  errores.direccion = validarLongitud(form.direccion, 'La dirección', 255)
  errores.notas = validarLongitud(form.notas, 'Las notas', 2000)
  // La foto es obligatoria al crear; al editar es opcional (se conserva la anterior)
  errores.foto = validarImagen(foto.value, { obligatoria: !esEdicion.value })
  return Object.values(errores).every((e) => !e)
}

async function guardar() {
  errorApi.value = ''
  if (!validar()) {
    errorApi.value = 'Revisa los campos marcados en rojo.'
    return
  }

  const datos = new FormData()
  if (esEdicion.value) datos.append('id', props.id)
  for (const [campo, valor] of Object.entries(form)) datos.append(campo, valor.trim())
  if (foto.value) datos.append('foto', foto.value)

  enviando.value = true
  try {
    const respuesta = esEdicion.value ? await contactos.actualizar(datos) : await contactos.crear(datos)
    ui.mostrar('exito', respuesta.message || (esEdicion.value ? 'Contacto actualizado' : 'Contacto creado'))
    const id = esEdicion.value ? props.id : respuesta.data?.id
    router.push(id ? { name: 'contacto-detalle', params: { id } } : { name: 'contactos' })
  } catch (error) {
    errorApi.value = error.message
  } finally {
    enviando.value = false
  }
}
</script>

<template>
  <section>
    <RouterLink
      :to="esEdicion ? { name: 'contacto-detalle', params: { id } } : { name: 'contactos' }"
      class="volver"
    >← Volver</RouterLink>

    <div class="encabezado-pagina">
      <h1>{{ esEdicion ? 'Editar contacto' : 'Nuevo contacto' }}</h1>
    </div>

    <p v-if="cargando" class="cargando">Cargando datos del contacto…</p>

    <div v-else-if="errorCarga" class="vacio tarjeta">
      <AlertMessage tipo="error" :mensaje="errorCarga" :cerrable="false" />
      <RouterLink :to="{ name: 'contactos' }" class="btn btn--primario">Ir a mis contactos</RouterLink>
    </div>

    <form v-else class="tarjeta formulario" novalidate @submit.prevent="guardar">
      <AlertMessage tipo="error" :mensaje="errorApi" @cerrar="errorApi = ''" />

      <div class="fila">
        <div class="campo">
          <label for="nombre">Nombre <span class="requerido">*</span></label>
          <input id="nombre" v-model="form.nombre" type="text" maxlength="100" :class="{ 'input--error': errores.nombre }" />
          <p v-if="errores.nombre" class="campo__error">{{ errores.nombre }}</p>
        </div>
        <div class="campo">
          <label for="apellido">Apellido</label>
          <input id="apellido" v-model="form.apellido" type="text" maxlength="100" :class="{ 'input--error': errores.apellido }" />
          <p v-if="errores.apellido" class="campo__error">{{ errores.apellido }}</p>
        </div>
      </div>

      <div class="fila">
        <div class="campo">
          <label for="telefono">Teléfono <span class="requerido">*</span></label>
          <input
            id="telefono"
            v-model="form.telefono"
            type="tel"
            maxlength="20"
            placeholder="9611234567"
            :class="{ 'input--error': errores.telefono }"
          />
          <p v-if="errores.telefono" class="campo__error">{{ errores.telefono }}</p>
        </div>
        <div class="campo">
          <label for="email">Correo electrónico</label>
          <input
            id="email"
            v-model="form.email"
            type="email"
            maxlength="120"
            placeholder="correo@ejemplo.com"
            :class="{ 'input--error': errores.email }"
          />
          <p v-if="errores.email" class="campo__error">{{ errores.email }}</p>
        </div>
      </div>

      <div class="campo">
        <label for="direccion">Dirección</label>
        <input id="direccion" v-model="form.direccion" type="text" maxlength="255" :class="{ 'input--error': errores.direccion }" />
        <p v-if="errores.direccion" class="campo__error">{{ errores.direccion }}</p>
      </div>

      <div class="campo">
        <label for="notas">Notas</label>
        <textarea id="notas" v-model="form.notas" rows="3" maxlength="2000" :class="{ 'input--error': errores.notas }"></textarea>
        <p v-if="errores.notas" class="campo__error">{{ errores.notas }}</p>
      </div>

      <ImageInput
        v-model="foto"
        v-model:error="errores.foto"
        etiqueta="Foto del contacto"
        :obligatoria="!esEdicion"
        :actual="fotoActual"
      />

      <div class="formulario__acciones">
        <RouterLink
          :to="esEdicion ? { name: 'contacto-detalle', params: { id } } : { name: 'contactos' }"
          class="btn btn--secundario"
        >Cancelar</RouterLink>
        <button type="submit" class="btn btn--primario" :disabled="enviando">
          {{ enviando ? 'Guardando…' : esEdicion ? 'Guardar cambios' : 'Crear contacto' }}
        </button>
      </div>
    </form>
  </section>
</template>
