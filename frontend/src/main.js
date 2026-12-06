import { createApp } from 'vue'
import { createPinia } from 'pinia'
import App from './App.vue'
import router from './router'
import { useAuthStore } from './stores/auth'
import { useUiStore } from './stores/ui'
import { setSesionExpiradaHandler } from './services/http'
import './style.css'

const app = createApp(App)
const pinia = createPinia()

app.use(pinia)
app.use(router)

// Si el API indica que el token es inválido o expiró: cerrar sesión y volver al login
setSesionExpiradaHandler(() => {
  const auth = useAuthStore(pinia)
  if (!auth.estaAutenticado) return
  auth.limpiarSesion()
  useUiStore(pinia).mostrar('error', 'Tu sesión expiró. Inicia sesión nuevamente.')
  router.push({ name: 'login' })
})

app.mount('#app')
