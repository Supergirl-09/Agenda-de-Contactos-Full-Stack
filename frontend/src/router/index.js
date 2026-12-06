import { createRouter, createWebHashHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import LoginView from '@/views/LoginView.vue'
import ContactosView from '@/views/ContactosView.vue'

const routes = [
  { path: '/', redirect: '/contactos' },
  { path: '/login', name: 'login', component: LoginView, meta: { invitado: true, titulo: 'Iniciar sesión' } },
  {
    path: '/registro',
    name: 'registro',
    component: () => import('@/views/RegistroView.vue'),
    meta: { invitado: true, titulo: 'Registro' }
  },
  { path: '/contactos', name: 'contactos', component: ContactosView, meta: { requiereAuth: true, titulo: 'Mis contactos' } },
  {
    path: '/contactos/nuevo',
    name: 'contacto-nuevo',
    component: () => import('@/views/ContactoFormView.vue'),
    meta: { requiereAuth: true, titulo: 'Nuevo contacto' }
  },
  {
    path: '/contactos/:id',
    name: 'contacto-detalle',
    component: () => import('@/views/ContactoDetalleView.vue'),
    props: true,
    meta: { requiereAuth: true, titulo: 'Detalle de contacto' }
  },
  {
    path: '/contactos/:id/editar',
    name: 'contacto-editar',
    component: () => import('@/views/ContactoFormView.vue'),
    props: true,
    meta: { requiereAuth: true, titulo: 'Editar contacto' }
  },
  {
    path: '/perfil',
    name: 'perfil',
    component: () => import('@/views/PerfilView.vue'),
    meta: { requiereAuth: true, titulo: 'Mi perfil' }
  },
  {
    path: '/:pathMatch(.*)*',
    name: 'no-encontrado',
    component: () => import('@/views/NotFoundView.vue'),
    meta: { titulo: 'Página no encontrada' }
  }
]

const router = createRouter({
  // Hash history (#/ruta): funciona en GitHub Pages sin configurar el servidor
  history: createWebHashHistory(),
  routes,
  scrollBehavior: () => ({ top: 0 })
})

// Protección de rutas: sin token no se puede entrar a las vistas privadas
router.beforeEach((to) => {
  const auth = useAuthStore()
  if (to.meta.requiereAuth && !auth.estaAutenticado) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }
  if (to.meta.invitado && auth.estaAutenticado) {
    return { name: 'contactos' }
  }
})

router.afterEach((to) => {
  document.title = to.meta.titulo ? `${to.meta.titulo} · Agenda de Contactos` : 'Agenda de Contactos'
})

export default router
