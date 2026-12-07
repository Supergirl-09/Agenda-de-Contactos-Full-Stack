import { createRouter, createWebHashHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import LoginView from '@/views/LoginView.vue'
import ContactosView from '@/views/ContactosView.vue'

// Lista de rutas de la aplicación.
// meta.invitado: solo para usuarios SIN sesión (login y registro).
// meta.requiereAuth: solo para usuarios CON sesión (token válido).
// Las vistas con "() => import(...)" se cargan solo cuando se visitan (carga diferida).
const routes = [
  // La raíz redirige al listado de contactos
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
    // :id es un parámetro dinámico; props: true lo pasa a la vista como prop
    path: '/contactos/:id',
    name: 'contacto-detalle',
    component: () => import('@/views/ContactoDetalleView.vue'),
    props: true,
    meta: { requiereAuth: true, titulo: 'Detalle de contacto' }
  },
  {
    // Se reutiliza el mismo formulario de "nuevo" para editar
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
    // Cualquier ruta que no exista muestra la página 404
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
  // Al cambiar de vista, la página regresa al inicio
  scrollBehavior: () => ({ top: 0 })
})

// Protección de rutas: se ejecuta antes de cada navegación.
// Sin token no se puede entrar a las vistas privadas.
router.beforeEach((to) => {
  const auth = useAuthStore()
  if (to.meta.requiereAuth && !auth.estaAutenticado) {
    // Se guarda a dónde quería ir para regresarlo después del login
    return { name: 'login', query: { redirect: to.fullPath } }
  }
  if (to.meta.invitado && auth.estaAutenticado) {
    // Si ya inició sesión, no tiene caso mostrar login o registro
    return { name: 'contactos' }
  }
})

// Cambia el título de la pestaña del navegador según la vista
router.afterEach((to) => {
  document.title = to.meta.titulo ? `${to.meta.titulo} · Agenda de Contactos` : 'Agenda de Contactos'
})

export default router