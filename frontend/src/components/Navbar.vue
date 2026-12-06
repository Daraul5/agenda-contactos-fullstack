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
    class="sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur"
  >
    <nav
      class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6"
    >
      <RouterLink :to="{ name: 'contactos' }" class="flex items-center gap-2.5">
        <span
          class="grid h-9 w-9 place-items-center rounded-xl bg-indigo-600 text-white shadow-sm"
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
        <span class="text-base font-bold tracking-tight text-slate-900">
          Agenda<span class="text-indigo-600">.</span>
        </span>
      </RouterLink>

      <div class="hidden items-center gap-1 md:flex">
        <RouterLink
          v-for="enlace in enlaces"
          :key="enlace.name"
          :to="{ name: enlace.name }"
          class="rounded-lg px-3 py-2 text-sm font-medium transition"
          :class="
            esActivo(enlace)
              ? 'bg-indigo-50 text-indigo-700'
              : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
          "
        >
          {{ enlace.label }}
        </RouterLink>
      </div>

      <div class="hidden items-center gap-2 md:flex">
        <RouterLink
          :to="{ name: 'perfil' }"
          class="flex items-center gap-2 rounded-full border border-slate-200 bg-white py-1 pl-1 pr-3 transition hover:border-slate-300 hover:bg-slate-50"
        >
          <img
            v-if="auth.usuario?.foto && !fotoRota"
            :src="auth.usuario.foto"
            alt="Foto de perfil"
            class="h-8 w-8 rounded-full object-cover"
            @error="fotoRota = true"
          />
          <span
            v-else
            class="grid h-8 w-8 place-items-center rounded-full bg-indigo-100 text-xs font-bold text-indigo-700"
          >
            {{ iniciales }}
          </span>
          <span class="max-w-[10rem] truncate text-sm font-medium text-slate-700">
            {{ auth.usuario?.nombre_de_usuario }}
          </span>
        </RouterLink>

        <button
          type="button"
          class="btn btn-ghost px-3 py-2 text-sm"
          :disabled="cerrandoSesion"
          @click="salir"
        >
          {{ cerrandoSesion ? 'Saliendo…' : 'Salir' }}
        </button>
      </div>

      <button
        type="button"
        class="grid h-10 w-10 place-items-center rounded-lg text-slate-600 transition hover:bg-slate-100 md:hidden"
        :aria-expanded="menuAbierto"
        aria-label="Abrir menú de navegación"
        @click="menuAbierto = !menuAbierto"
      >
        <svg
          v-if="!menuAbierto"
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
            d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"
          />
        </svg>
        <svg
          v-else
          class="h-6 w-6"
          fill="none"
          viewBox="0 0 24 24"
          stroke-width="1.8"
          stroke="currentColor"
          aria-hidden="true"
        >
          <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
        </svg>
      </button>
    </nav>

    <div v-if="menuAbierto" class="border-t border-slate-200 bg-white md:hidden">
      <div class="space-y-1 px-4 py-3">
        <RouterLink
          v-for="enlace in enlaces"
          :key="enlace.name"
          :to="{ name: enlace.name }"
          class="block rounded-lg px-3 py-2.5 text-sm font-medium"
          :class="
            esActivo(enlace)
              ? 'bg-indigo-50 text-indigo-700'
              : 'text-slate-600 hover:bg-slate-100'
          "
        >
          {{ enlace.label }}
        </RouterLink>

        <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3">
          <div class="flex min-w-0 items-center gap-2">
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
            <span class="truncate text-sm font-medium text-slate-700">
              {{ auth.usuario?.nombre_de_usuario }}
            </span>
          </div>

          <button
            type="button"
            class="btn btn-ghost px-3 py-2 text-sm text-rose-600 hover:bg-rose-50 hover:text-rose-700"
            :disabled="cerrandoSesion"
            @click="salir"
          >
            Salir
          </button>
        </div>
      </div>
    </div>
  </header>
</template>
