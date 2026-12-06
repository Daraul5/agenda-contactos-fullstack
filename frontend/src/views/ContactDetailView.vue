<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { getErrorMessage } from '../config/api'
import { eliminarContacto, obtenerContacto } from '../services/contactService'
import { decodificarContacto } from '../utils/texto'

const route = useRoute()
const router = useRouter()

const contacto = ref(null)
const cargando = ref(true)
const error = ref('')
const fotoRota = ref(false)

const mostrarModal = ref(false)
const eliminando = ref(false)
const errorEliminacion = ref('')

const nombreCompleto = computed(() => {
  if (!contacto.value) return ''
  return [contacto.value.nombre, contacto.value.apellido].filter(Boolean).join(' ')
})

const iniciales = computed(() => {
  if (!contacto.value) return '?'
  const nombre = (contacto.value.nombre || '').trim()
  const apellido = (contacto.value.apellido || '').trim()
  return `${nombre.charAt(0)}${apellido.charAt(0)}`.toUpperCase() || nombre.slice(0, 2).toUpperCase()
})

async function cargar() {
  cargando.value = true
  error.value = ''
  fotoRota.value = false

  try {
    const respuesta = await obtenerContacto(route.params.id)
    contacto.value = decodificarContacto(respuesta.data) || null
  } catch (e) {
    error.value = getErrorMessage(e)
  } finally {
    cargando.value = false
  }
}

function abrirModal() {
  errorEliminacion.value = ''
  mostrarModal.value = true
}

function cerrarModal() {
  if (eliminando.value) return
  mostrarModal.value = false
  errorEliminacion.value = ''
}

async function eliminar() {
  if (!contacto.value || eliminando.value) return

  eliminando.value = true
  errorEliminacion.value = ''

  try {
    const respuesta = await eliminarContacto(contacto.value.id)
    await router.push({
      name: 'contactos',
      query: { msg: respuesta.message || 'Contacto eliminado correctamente' },
    })
  } catch (e) {
    errorEliminacion.value = getErrorMessage(e)
  } finally {
    eliminando.value = false
  }
}

onMounted(cargar)
</script>

<template>
  <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:py-10">
    <RouterLink
      :to="{ name: 'contactos' }"
      class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-slate-800"
    >
      <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
      </svg>
      Volver a contactos
    </RouterLink>

    <!-- Cargando -->
    <div v-if="cargando" class="mt-6 grid animate-pulse gap-6 lg:grid-cols-[340px_1fr]">
      <div class="card p-5">
        <div class="h-80 rounded-xl bg-slate-200" />
      </div>
      <div class="card space-y-5 p-6">
        <div class="h-8 w-1/2 rounded bg-slate-200" />
        <div v-for="n in 4" :key="n" class="h-14 rounded-lg bg-slate-100" />
      </div>
    </div>

    <!-- Error -->
    <div v-else-if="error" class="mt-8">
      <div class="alert alert-error" role="alert">
        <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
        </svg>
        <div class="flex-1">
          <p>{{ error }}</p>
          <button type="button" class="mt-2 font-semibold underline" @click="cargar">
            Reintentar
          </button>
        </div>
      </div>
      <RouterLink :to="{ name: 'contactos' }" class="btn btn-secondary mt-5">
        Volver a contactos
      </RouterLink>
    </div>

    <!-- Ficha -->
    <template v-else-if="contacto">
      <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <p class="text-sm font-semibold text-indigo-600">Ficha del contacto</p>
          <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">
            {{ nombreCompleto }}
          </h1>
        </div>

        <div class="flex flex-wrap gap-2">
          <RouterLink
            :to="{ name: 'contacto-editar', params: { id: contacto.id } }"
            class="btn btn-secondary"
          >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
            </svg>
            Editar
          </RouterLink>
          <button type="button" class="btn btn-danger" @click="abrirModal">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
            </svg>
            Eliminar
          </button>
        </div>
      </div>

      <div class="mt-6 grid items-start gap-6 lg:grid-cols-[340px_1fr]">
        <!-- Foto -->
        <div class="card overflow-hidden">
          <img
            v-if="contacto.foto && !fotoRota"
            :src="contacto.foto"
            :alt="`Foto de ${nombreCompleto}`"
            class="h-80 w-full object-cover lg:h-[420px]"
            @error="fotoRota = true"
          />
          <div
            v-else
            class="grid h-80 w-full place-items-center bg-indigo-50 text-4xl font-bold text-indigo-500 lg:h-[420px]"
          >
            {{ iniciales }}
          </div>
        </div>

        <!-- Datos -->
        <div class="card overflow-hidden">
          <dl class="divide-y divide-slate-100">
            <div class="flex items-start gap-3.5 px-6 py-4">
              <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-indigo-50 text-indigo-600">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" />
                </svg>
              </span>
              <div class="min-w-0">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Teléfono</dt>
                <dd class="mt-0.5 text-base font-medium text-slate-900">
                  <a :href="`tel:${contacto.telefono}`" class="hover:text-indigo-600">{{ contacto.telefono }}</a>
                </dd>
              </div>
            </div>

            <div class="flex items-start gap-3.5 px-6 py-4">
              <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-indigo-50 text-indigo-600">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                </svg>
              </span>
              <div class="min-w-0">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Correo electrónico</dt>
                <dd class="mt-0.5 truncate text-base text-slate-900">
                  <a v-if="contacto.email" :href="`mailto:${contacto.email}`" class="hover:text-indigo-600">
                    {{ contacto.email }}
                  </a>
                  <span v-else class="text-slate-400">No especificado</span>
                </dd>
              </div>
            </div>

            <div class="flex items-start gap-3.5 px-6 py-4">
              <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-indigo-50 text-indigo-600">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                </svg>
              </span>
              <div class="min-w-0">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Dirección</dt>
                <dd class="mt-0.5 text-base text-slate-900">
                  {{ contacto.direccion || 'No especificada' }}
                </dd>
              </div>
            </div>

            <div class="flex items-start gap-3.5 px-6 py-4">
              <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-indigo-50 text-indigo-600">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                </svg>
              </span>
              <div class="min-w-0 flex-1">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Notas</dt>
                <dd class="mt-0.5 whitespace-pre-line text-base leading-relaxed text-slate-900">
                  {{ contacto.notas || 'Sin notas' }}
                </dd>
              </div>
            </div>
          </dl>
        </div>
      </div>
    </template>

    <!-- Modal de eliminación -->
    <Teleport to="body">
      <Transition name="fade">
        <div
          v-if="mostrarModal"
          class="fixed inset-0 z-50 flex items-center justify-center p-4"
          role="dialog"
          aria-modal="true"
          aria-labelledby="titulo-eliminar-detalle"
        >
          <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" @click="cerrarModal" />

          <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
            <div class="flex items-start gap-3">
              <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-rose-100 text-rose-600">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                </svg>
              </span>
              <div>
                <h2 id="titulo-eliminar-detalle" class="text-lg font-semibold text-slate-900">
                  Eliminar contacto
                </h2>
                <p class="mt-1.5 text-sm leading-relaxed text-slate-500">
                  ¿Seguro que deseas eliminar a
                  <strong class="font-semibold text-slate-700">{{ nombreCompleto }}</strong>?
                  Esta acción no se puede deshacer.
                </p>
              </div>
            </div>

            <div v-if="errorEliminacion" class="alert alert-error mt-4">
              <span>{{ errorEliminacion }}</span>
            </div>

            <div class="mt-6 flex justify-end gap-2">
              <button type="button" class="btn btn-secondary" :disabled="eliminando" @click="cerrarModal">
                Cancelar
              </button>
              <button type="button" class="btn btn-danger" :disabled="eliminando" @click="eliminar">
                {{ eliminando ? 'Eliminando…' : 'Sí, eliminar' }}
              </button>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>
