<script setup>
import { computed, reactive, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { getErrorMessage } from '../config/api'
import { iniciarSesion } from '../services/authService'
import { useAuthStore } from '../stores/auth'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

const form = reactive({
  nombre_de_usuario: '',
  password: '',
})

const cargando = ref(false)
const error = ref('')
const mostrarPassword = ref(false)

const mensajeExito = computed(() =>
  route.query.registered === '1'
    ? 'Cuenta creada correctamente. Ya puedes iniciar sesión.'
    : '',
)

const sesionExpirada = computed(() => route.query.expired === '1')

async function enviar() {
  error.value = ''

  const nombre = form.nombre_de_usuario.trim()

  if (!nombre || !form.password) {
    error.value = 'Escribe tu nombre de usuario y tu contraseña.'
    return
  }

  cargando.value = true

  try {
    const respuesta = await iniciarSesion({
      nombre_de_usuario: nombre,
      password: form.password,
    })

    auth.setAuth(respuesta.token, respuesta.usuario)

    const destino = route.query.redirect
    if (typeof destino === 'string' && destino.startsWith('/')) {
      await router.push(destino)
    } else {
      await router.push({ name: 'contactos' })
    }
  } catch (e) {
    error.value = getErrorMessage(e)
  } finally {
    cargando.value = false
  }
}
</script>

<template>
  <div class="grid min-h-screen lg:grid-cols-2">
    <!-- Panel de marca decorativo (Desktop) -->
    <aside
      class="relative hidden overflow-hidden bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 p-12 text-white lg:flex lg:flex-col lg:justify-between"
    >
      <!-- Efectos de luz de fondo -->
      <div
        class="pointer-events-none absolute -left-20 -top-20 h-96 w-96 rounded-full bg-indigo-500/20 blur-3xl"
      />
      <div
        class="pointer-events-none absolute -bottom-24 -right-20 h-96 w-96 rounded-full bg-violet-600/25 blur-3xl"
      />

      <div class="relative flex items-center gap-3">
        <span class="grid h-11 w-11 place-items-center rounded-2xl bg-gradient-to-tr from-indigo-500 to-sky-400 text-white shadow-lg shadow-indigo-500/30">
          <svg
            class="h-6 w-6"
            fill="none"
            viewBox="0 0 24 24"
            stroke-width="1.8"
            stroke="currentColor"
            aria-hidden="true"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"
            />
          </svg>
        </span>
        <span class="text-xl font-bold tracking-tight">Agenda<span class="text-indigo-400">.</span></span>
      </div>

      <div class="relative max-w-md">
        <span class="inline-flex items-center gap-2 rounded-full border border-indigo-400/30 bg-indigo-500/10 px-3 py-1 text-xs font-semibold text-indigo-300">
          <span class="h-1.5 w-1.5 rounded-full bg-indigo-400" />
          Full Stack · Vue 3 + PHP
        </span>

        <h2 class="mt-4 text-4xl font-extrabold leading-tight tracking-tight sm:text-5xl">
          Todas tus personas importantes,
          <span class="bg-gradient-to-r from-indigo-300 via-sky-300 to-indigo-200 bg-clip-text text-transparent">
            en un solo lugar.
          </span>
        </h2>
        <p class="mt-5 text-base leading-relaxed text-slate-300">
          Accede a tu libreta personal con fotografías, números telefónicos, direcciones y notas protegidas.
        </p>

        <div class="mt-8 space-y-3">
          <div class="flex items-center gap-3 rounded-2xl border border-white/10 bg-white/5 p-3.5 backdrop-blur-xs">
            <span class="grid h-8 w-8 place-items-center rounded-xl bg-indigo-500/20 text-indigo-300">
              <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
              </svg>
            </span>
            <span class="text-sm font-medium text-slate-200">Contactos privados y aislados por usuario</span>
          </div>

          <div class="flex items-center gap-3 rounded-2xl border border-white/10 bg-white/5 p-3.5 backdrop-blur-xs">
            <span class="grid h-8 w-8 place-items-center rounded-xl bg-indigo-500/20 text-indigo-300">
              <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
              </svg>
            </span>
            <span class="text-sm font-medium text-slate-200">Búsqueda multicampo al instante</span>
          </div>
        </div>
      </div>

      <div class="relative flex items-center justify-between text-xs text-slate-400">
        <span>Seguridad con Token Bearer & Passwords hasheados</span>
        <span class="rounded bg-white/10 px-2 py-0.5 font-mono text-[11px]">v1.0</span>
      </div>
    </aside>

    <!-- Sección del Formulario -->
    <section class="flex items-center justify-center bg-slate-50/50 px-4 py-12 sm:px-8">
      <div class="w-full max-w-md">
        <!-- Logo en móvil -->
        <div class="mb-8 flex items-center gap-3 lg:hidden">
          <span class="grid h-10 w-10 place-items-center rounded-xl bg-gradient-to-tr from-indigo-600 to-sky-500 text-white shadow-md">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
            </svg>
          </span>
          <span class="font-bold tracking-tight text-slate-900">Agenda de Contactos</span>
        </div>

        <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white p-8 shadow-sm">
          <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
            Iniciar sesión
          </h1>
          <p class="mt-2 text-sm text-slate-500">
            Ingresa tus credenciales para acceder a tu agenda.
          </p>

          <div class="mt-6 space-y-3">
            <div v-if="mensajeExito" class="alert alert-success rounded-xl">
              <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
              </svg>
              <span>{{ mensajeExito }}</span>
            </div>

            <div v-if="sesionExpirada" class="alert alert-info rounded-xl">
              <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
              </svg>
              <span>Tu sesión expiró. Vuelve a iniciar sesión.</span>
            </div>

            <div v-if="error" class="alert alert-error rounded-xl" role="alert">
              <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
              </svg>
              <span>{{ error }}</span>
            </div>
          </div>

          <form class="mt-6 space-y-4" @submit.prevent="enviar">
            <div>
              <label for="nombre_de_usuario" class="label text-xs font-semibold uppercase tracking-wide text-slate-600">
                Nombre de usuario
              </label>
              <input
                id="nombre_de_usuario"
                v-model="form.nombre_de_usuario"
                type="text"
                class="input mt-1.5 rounded-xl"
                autocomplete="username"
                placeholder="tu_usuario"
                maxlength="50"
                required
              />
            </div>

            <div>
              <label for="password" class="label text-xs font-semibold uppercase tracking-wide text-slate-600">
                Contraseña
              </label>
              <div class="relative mt-1.5">
                <input
                  id="password"
                  v-model="form.password"
                  :type="mostrarPassword ? 'text' : 'password'"
                  class="input rounded-xl pr-12"
                  autocomplete="current-password"
                  placeholder="••••••••"
                  required
                />
                <button
                  type="button"
                  class="absolute inset-y-0 right-0 grid w-11 place-items-center text-slate-400 transition hover:text-slate-600"
                  :aria-label="mostrarPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                  @click="mostrarPassword = !mostrarPassword"
                >
                  <svg v-if="!mostrarPassword" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                  </svg>
                  <svg v-else class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                  </svg>
                </button>
              </div>
            </div>

            <button
              type="submit"
              class="btn btn-primary mt-2 w-full rounded-xl py-3 shadow-md shadow-indigo-600/20"
              :disabled="cargando"
            >
              <svg v-if="cargando" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z" />
              </svg>
              {{ cargando ? 'Ingresando…' : 'Iniciar sesión' }}
            </button>
          </form>

          <p class="mt-6 text-center text-sm text-slate-500">
            ¿No tienes una cuenta?
            <RouterLink :to="{ name: 'registro' }" class="font-semibold text-indigo-600 transition hover:text-indigo-700">
              Regístrate gratis
            </RouterLink>
          </p>
        </div>
      </div>
    </section>
  </div>
</template>
