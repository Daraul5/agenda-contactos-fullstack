<script setup>
import { computed, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { cerrarSesion } from '../services/authService'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const menuAbierto = ref(false)
const cerrandoSesion = ref(false)
const fotoRota = ref(false)

watch(
  () => auth.usuario?.foto,
  () => {
    fotoRota.value = false
  },
)

watch(
  () => route.fullPath,
  () => {
    menuAbierto.value = false
  },
)

const iniciales = computed(() => {
  const nombre = auth.usuario?.nombre_de_usuario?.trim() || '?'
  return nombre.slice(0, 2).toUpperCase()
})

const enlaces = [
  { name: 'contactos', label: 'Contactos' },
  { name: 'contacto-nuevo', label: 'Nuevo contacto' },
  { name: 'perfil', label: 'Mi perfil' },
]

function esActivo(enlace) {
  if (enlace.name === 'contactos') {
    return ['contactos', 'contacto-detalle', 'contacto-editar'].includes(route.name)
  }
  return route.name === enlace.name
}

async function salir() {
  if (cerrandoSesion.value) return

  cerrandoSesion.value = true
  await cerrarSesion()
  menuAbierto.value = false
  cerrandoSesion.value = false
  router.push({ name: 'login' })
}
</script>

<template>
  <header
    class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/80 backdrop-blur-md transition-all"
  >
    <nav
      class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6"
    >
      <!-- Logo de la marca -->
      <RouterLink
        :to="{ name: 'contactos' }"
        class="group flex items-center gap-2.5 transition"
      >
        <span
          class="grid h-10 w-10 place-items-center rounded-xl bg-gradient-to-tr from-indigo-600 via-indigo-500 to-sky-500 text-white shadow-md shadow-indigo-500/20 transition-transform group-hover:scale-105"
        >
          <svg
            class="h-5 w-5"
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
        <div class="leading-none">
          <span class="text-base font-bold tracking-tight text-slate-900">
            Agenda<span class="text-indigo-600">.</span>
          </span>
          <span class="block text-[10px] font-medium tracking-wide text-slate-400 uppercase">
            Contactos
          </span>
        </div>
      </RouterLink>

      <!-- Navegación de escritorio -->
      <div class="hidden items-center gap-1.5 rounded-full border border-slate-200/80 bg-slate-50/60 p-1 md:flex">
        <RouterLink
          v-for="enlace in enlaces"
          :key="enlace.name"
          :to="{ name: enlace.name }"
          class="rounded-full px-4 py-1.5 text-xs font-semibold transition"
          :class="
            esActivo(enlace)
              ? 'bg-white text-indigo-700 shadow-xs'
              : 'text-slate-600 hover:text-slate-900'
          "
        >
          {{ enlace.label }}
        </RouterLink>
      </div>

      <!-- Perfil y acciones -->
      <div class="hidden items-center gap-3 md:flex">
        <RouterLink
          :to="{ name: 'perfil' }"
          class="group flex items-center gap-2.5 rounded-full border border-slate-200/90 bg-white py-1 pl-1 pr-3.5 shadow-xs transition hover:border-slate-300 hover:bg-slate-50"
        >
          <div class="relative">
            <img
              v-if="auth.usuario?.foto && !fotoRota"
              :src="auth.usuario.foto"
              alt="Foto de perfil"
              class="h-8 w-8 rounded-full object-cover ring-2 ring-indigo-50"
              @error="fotoRota = true"
            />
            <span
              v-else
              class="grid h-8 w-8 place-items-center rounded-full bg-gradient-to-br from-indigo-100 to-sky-100 text-xs font-bold text-indigo-700 ring-2 ring-indigo-50"
            >
              {{ iniciales }}
            </span>
            <span class="absolute -bottom-0.5 -right-0.5 h-2.5 w-2.5 rounded-full border-2 border-white bg-emerald-500" />
          </div>
          <span class="max-w-[10rem] truncate text-xs font-semibold text-slate-700 group-hover:text-slate-900">
            {{ auth.usuario?.nombre_de_usuario }}
          </span>
        </RouterLink>

        <button
          type="button"
          class="group inline-flex items-center gap-1.5 rounded-xl px-3 py-2 text-xs font-medium text-slate-500 transition hover:bg-rose-50 hover:text-rose-600"
          :disabled="cerrandoSesion"
          @click="salir"
        >
          <svg class="h-4 w-4 transition-transform group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M12 9l-3 3m0 0 3 3m-3-3h12.75" />
          </svg>
          {{ cerrandoSesion ? 'Saliendo…' : 'Salir' }}
        </button>
      </div>

      <!-- Botón móvil hamburguesa -->
      <button
        type="button"
        class="grid h-10 w-10 place-items-center rounded-xl border border-slate-200/80 text-slate-600 transition hover:bg-slate-100 md:hidden"
        :aria-expanded="menuAbierto"
        aria-label="Abrir menú de navegación"
        @click="menuAbierto = !menuAbierto"
      >
        <svg
          v-if="!menuAbierto"
          class="h-5 w-5"
          fill="none"
          viewBox="0 0 24 24"
          stroke-width="2"
          stroke="currentColor"
          aria-hidden="true"
        >
          <path
            stroke-linecap="round"
            stroke-linejoin="round"
            d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"
          />
        </svg>
        <svg
          v-else
          class="h-5 w-5"
          fill="none"
          viewBox="0 0 24 24"
          stroke-width="2"
          stroke="currentColor"
          aria-hidden="true"
        >
          <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
        </svg>
      </button>
    </nav>

    <!-- Menú móvil desplegable -->
    <Transition
      enter-active-class="transition duration-150 ease-out"
      enter-from-class="transform opacity-0 -translate-y-2"
      enter-to-class="transform opacity-100 translate-y-0"
      leave-active-class="transition duration-100 ease-in"
      leave-from-class="transform opacity-100 translate-y-0"
      leave-to-class="transform opacity-0 -translate-y-2"
    >
      <div v-if="menuAbierto" class="border-t border-slate-200 bg-white shadow-lg md:hidden">
        <div class="space-y-1 px-4 py-3">
          <RouterLink
            v-for="enlace in enlaces"
            :key="enlace.name"
            :to="{ name: enlace.name }"
            class="block rounded-xl px-3.5 py-2.5 text-sm font-medium transition"
            :class="
              esActivo(enlace)
                ? 'bg-indigo-50 font-semibold text-indigo-700'
                : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
            "
          >
            {{ enlace.label }}
          </RouterLink>

          <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3">
            <RouterLink :to="{ name: 'perfil' }" class="flex min-w-0 items-center gap-2.5">
              <div class="relative">
                <img
                  v-if="auth.usuario?.foto && !fotoRota"
                  :src="auth.usuario.foto"
                  alt="Foto de perfil"
                  class="h-9 w-9 rounded-full object-cover"
                  @error="fotoRota = true"
                />
                <span
                  v-else
                  class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-indigo-100 text-xs font-bold text-indigo-700"
                >
                  {{ iniciales }}
                </span>
                <span class="absolute -bottom-0.5 -right-0.5 h-2 w-2 rounded-full border border-white bg-emerald-500" />
              </div>
              <div class="min-w-0">
                <span class="block truncate text-sm font-semibold text-slate-800">
                  {{ auth.usuario?.nombre_de_usuario }}
                </span>
                <span class="block text-xs text-slate-400">Ver perfil</span>
              </div>
            </RouterLink>

            <button
              type="button"
              class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium text-rose-600 transition hover:bg-rose-50 hover:text-rose-700"
              :disabled="cerrandoSesion"
              @click="salir"
            >
              <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M12 9l-3 3m0 0 3 3m-3-3h12.75" />
              </svg>
              {{ cerrandoSesion ? 'Saliendo…' : 'Salir' }}
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </header>
</template>
