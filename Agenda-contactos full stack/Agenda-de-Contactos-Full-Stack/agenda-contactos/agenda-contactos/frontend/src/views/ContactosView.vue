<script setup>
import { ref, computed, onMounted } from 'vue'
import { useContactosStore } from '@/stores/contactos'
import { useUiStore } from '@/stores/ui'
import AlertMessage from '@/components/AlertMessage.vue'
import AvatarImg from '@/components/AvatarImg.vue'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import { decodificarHtml, nombreCompleto } from '@/utils/texto'

const contactos = useContactosStore()
const ui = useUiStore()

const busqueda = ref('')
const errorApi = ref('')
const porEliminar = ref(null)
const eliminando = ref(false)

async function cargar() {
  errorApi.value = ''
  try {
    await contactos.listar()
  } catch (error) {
    errorApi.value = error.message
  }
}
onMounted(cargar)

const filtrados = computed(() => {
  const q = busqueda.value.trim().toLowerCase()
  if (!q) return contactos.lista
  return contactos.lista.filter((c) =>
    [nombreCompleto(c), c.telefono, decodificarHtml(c.email)].join(' ').toLowerCase().includes(q)
  )
})

async function confirmarEliminacion() {
  eliminando.value = true
  try {
    const respuesta = await contactos.eliminar(porEliminar.value.id)
    ui.mostrar('exito', respuesta.message || 'Contacto eliminado correctamente')
    porEliminar.value = null
  } catch (error) {
    ui.mostrar('error', error.message)
  } finally {
    eliminando.value = false
  }
}
</script>

<template>
  <section>
    <div class="encabezado-pagina">
      <div>
        <h1>Mis contactos</h1>
        <p class="texto-suave">{{ contactos.lista.length }} contacto(s) registrados</p>
      </div>
      <RouterLink :to="{ name: 'contacto-nuevo' }" class="btn btn--primario">+ Nuevo contacto</RouterLink>
    </div>

    <AlertMessage tipo="error" :mensaje="errorApi" @cerrar="errorApi = ''" />

    <div v-if="contactos.lista.length" class="buscador">
      <input v-model="busqueda" type="search" placeholder="Buscar por nombre, teléfono o correo…" aria-label="Buscar contacto" />
    </div>

    <p v-if="contactos.cargando && !contactos.lista.length" class="cargando">Cargando contactos…</p>

    <div v-else-if="!contactos.lista.length && !errorApi" class="vacio tarjeta">
      <p class="vacio__icono" aria-hidden="true">📇</p>
      <h2>Aún no tienes contactos</h2>
      <p class="texto-suave">Agrega tu primer contacto para comenzar.</p>
      <RouterLink :to="{ name: 'contacto-nuevo' }" class="btn btn--primario">Agregar contacto</RouterLink>
    </div>

    <p v-else-if="contactos.lista.length && !filtrados.length" class="texto-suave">
      No hay contactos que coincidan con “{{ busqueda }}”.
    </p>

    <ul v-else class="rejilla">
      <li v-for="contacto in filtrados" :key="contacto.id" class="tarjeta contacto-tarjeta">
        <RouterLink :to="{ name: 'contacto-detalle', params: { id: contacto.id } }" class="contacto-tarjeta__principal">
          <AvatarImg :src="contacto.foto" :nombre="nombreCompleto(contacto)" :tamano="64" />
          <div class="contacto-tarjeta__datos">
            <h2>{{ nombreCompleto(contacto) }}</h2>
            <p>📞 {{ decodificarHtml(contacto.telefono) }}</p>
            <p v-if="contacto.email" class="texto-suave recortar">✉ {{ decodificarHtml(contacto.email) }}</p>
          </div>
        </RouterLink>
        <div class="contacto-tarjeta__acciones">
          <RouterLink :to="{ name: 'contacto-detalle', params: { id: contacto.id } }" class="btn btn--texto">Ver</RouterLink>
          <RouterLink :to="{ name: 'contacto-editar', params: { id: contacto.id } }" class="btn btn--texto">Editar</RouterLink>
          <button type="button" class="btn btn--texto btn--texto-peligro" @click="porEliminar = contacto">Eliminar</button>
        </div>
      </li>
    </ul>

    <ConfirmDialog
      v-if="porEliminar"
      titulo="Eliminar contacto"
      :mensaje="`¿Seguro que deseas eliminar a ${nombreCompleto(porEliminar)}? Esta acción no se puede deshacer.`"
      :procesando="eliminando"
      @confirmar="confirmarEliminacion"
      @cancelar="porEliminar = null"
    />
  </section>
</template>
