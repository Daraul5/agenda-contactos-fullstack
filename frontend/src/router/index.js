import { createRouter, createWebHashHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'

import LoginView from '../views/LoginView.vue'
import RegisterView from '../views/RegisterView.vue'
import ContactsListView from '../views/ContactsListView.vue'
import ContactFormView from '../views/ContactFormView.vue'
import ContactDetailView from '../views/ContactDetailView.vue'
import ProfileView from '../views/ProfileView.vue'

const routes = [
  {
    path: '/',
    redirect: { name: 'contactos' },
  },
  {
    path: '/login',
    name: 'login',
    component: LoginView,
    meta: { guestOnly: true, titulo: 'Iniciar sesión' },
  },
  {
    path: '/registro',
    name: 'registro',
    component: RegisterView,
    meta: { guestOnly: true, titulo: 'Crear cuenta' },
  },
  {
    path: '/contactos',
    name: 'contactos',
    component: ContactsListView,
    meta: { requiresAuth: true, titulo: 'Contactos' },
  },
  {
    path: '/contactos/nuevo',
    name: 'contacto-nuevo',
    component: ContactFormView,
    meta: { requiresAuth: true, titulo: 'Nuevo contacto' },
  },
  {
    path: '/contactos/editar/:id',
    name: 'contacto-editar',
    component: ContactFormView,
    meta: { requiresAuth: true, titulo: 'Editar contacto' },
  },
  {
    path: '/contactos/:id',
    name: 'contacto-detalle',
    component: ContactDetailView,
    meta: { requiresAuth: true, titulo: 'Detalle del contacto' },
  },
  {
    path: '/perfil',
    name: 'perfil',
    component: ProfileView,
    meta: { requiresAuth: true, titulo: 'Mi perfil' },
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: { name: 'contactos' },
  },
]

const router = createRouter({
  // Hash history: funciona en GitHub Pages y en cualquier subdirectorio
  // sin necesidad de configurar rewrites del servidor.
  history: createWebHashHistory(),
  routes,
  scrollBehavior: () => ({ top: 0 }),
})

router.beforeEach((to) => {
  const auth = useAuthStore()

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return {
      name: 'login',
      query: { redirect: to.fullPath },
    }
  }

  if (to.meta.guestOnly && auth.isAuthenticated) {
    return { name: 'contactos' }
  }

  return true
})

router.afterEach((to) => {
  document.title = to.meta.titulo
    ? `${to.meta.titulo} · Agenda de Contactos`
    : 'Agenda de Contactos'
})

export default router
