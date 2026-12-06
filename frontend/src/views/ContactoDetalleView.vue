<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useContactosStore } from '@/stores/contactos'
import { useUiStore } from '@/stores/ui'
import AlertMessage from '@/components/AlertMessage.vue'
import AvatarImg from '@/components/AvatarImg.vue'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import { decodificarHtml, nombreCompleto } from '@/utils/texto'

const props = defineProps({ id: { type: [String, Number], required: true } })

const contactos = useContactosStore()
const ui = useUiStore()
const router = useRouter()

const contacto = ref(null)
const cargando = ref(true)
const errorApi = ref('')
const confirmando = ref(false)
const eliminando = ref(false)

const nombre = computed(() => nombreCompleto(contacto.value))

onMounted(async () => {
  try {
    contacto.value = await contactos.obtener(props.id)
  } catch (error) {
    errorApi.value = error.message
  } finally {
    cargando.value = false
  }
})

async function eliminar() {
  eliminando.value = true
  try {
    const respuesta = await contactos.eliminar(props.id)
    ui.mostrar('exito', respuesta.message || 'Contacto eliminado correctamente')
    router.push({ name: 'contactos' })
  } catch (error) {
    ui.mostrar('error', error.message)
    confirmando.value = false
  } finally {
    eliminando.value = false
  }
}
</script>

<template>
  <section>
    <RouterLink :to="{ name: 'contactos' }" class="volver">← Volver a contactos</RouterLink>

    <p v-if="cargando" class="cargando">Cargando contacto…</p>

    <div v-else-if="errorApi" class="vacio tarjeta">
      <AlertMessage tipo="error" :mensaje="errorApi" :cerrable="false" />
      <RouterLink :to="{ name: 'contactos' }" class="btn btn--primario">Ir a mis contactos</RouterLink>
    </div>

    <article v-else-if="contacto" class="tarjeta detalle">
      <div class="detalle__cabecera">
        <AvatarImg :src="contacto.foto" :nombre="nombre" :tamano="140" />
        <div>
          <h1>{{ nombre }}</h1>
          <p class="texto-suave">Contacto #{{ contacto.id }}</p>
        </div>
      </div>

      <dl class="detalle__datos">
        <div>
          <dt>Teléfono</dt>
          <dd><a :href="`tel:${decodificarHtml(contacto.telefono)}`">{{ decodificarHtml(contacto.telefono) }}</a></dd>
        </div>
        <div>
          <dt>Correo electrónico</dt>
          <dd>
            <a v-if="contacto.email" :href="`mailto:${decodificarHtml(contacto.email)}`">{{ decodificarHtml(contacto.email) }}</a>
            <span v-else class="texto-suave">Sin correo</span>
          </dd>
        </div>
        <div>
          <dt>Dirección</dt>
          <dd>{{ decodificarHtml(contacto.direccion) || '—' }}</dd>
        </div>
        <div class="detalle__notas">
          <dt>Notas</dt>
          <dd>{{ decodificarHtml(contacto.notas) || '—' }}</dd>
        </div>
      </dl>

      <div class="detalle__acciones">
        <RouterLink :to="{ name: 'contacto-editar', params: { id: contacto.id } }" class="btn btn--primario">Editar</RouterLink>
        <button type="button" class="btn btn--peligro" @click="confirmando = true">Eliminar</button>
      </div>
    </article>

    <ConfirmDialog
      v-if="confirmando"
      titulo="Eliminar contacto"
      :mensaje="`¿Seguro que deseas eliminar a ${nombre}? Esta acción no se puede deshacer.`"
      :procesando="eliminando"
      @confirmar="eliminar"
      @cancelar="confirmando = false"
    />
  </section>
</template>
