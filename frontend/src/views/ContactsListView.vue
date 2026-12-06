<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { getErrorMessage } from '../config/api'
import { eliminarContacto, listarContactos } from '../services/contactService'
import { decodificarContacto, normalizarTexto } from '../utils/texto'

const route = useRoute()
const router = useRouter()

const contactos = ref([])
const cargando = ref(true)
const error = ref('')
const busqueda = ref('')
const fotosRotas = ref({})

const contactoAEliminar = ref(null)
const eliminando = ref(false)
const errorEliminacion = ref('')

const toast = ref('')
let temporizadorToast = null

const contactosFiltrados = computed(() => {
  const terminos = busqueda.value
    .trim()
    .split(/\s+/)
    .map(normalizarTexto)
    .filter(Boolean)

  if (terminos.length === 0) {
    return contactos.value
  }

  return contactos.value.filter((contacto) => {
    const contenido = normalizarTexto(
      [
        contacto.nombre,
        contacto.apellido,
        contacto.telefono,
        contacto.email,
        contacto.direccion,
        contacto.notas,
      ]
        .filter(Boolean)
        .join(' '),
    )

    return terminos.every((termino) => contenido.includes(termino))
  })
})

function iniciales(contacto) {
  const nombre = (contacto.nombre || '').trim()
  const apellido = (contacto.apellido || '').trim()
  const texto = `${nombre.charAt(0)}${apellido.charAt(0)}` || nombre.slice(0, 2)
  return texto.toUpperCase() || '?'
}

function marcarFotoRota(id) {
  fotosRotas.value = { ...fotosRotas.value, [id]: true }
}

function mostrarToast(mensaje) {
  toast.value = mensaje
  clearTimeout(temporizadorToast)
  temporizadorToast = setTimeout(() => {
    toast.value = ''
  }, 4000)
}

async function cargar() {
  cargando.value = true
  error.value = ''

  try {
    const respuesta = await listarContactos()
    contactos.value = Array.isArray(respuesta.data)
      ? respuesta.data.map(decodificarContacto)
      : []
  } catch (e) {
    error.value = getErrorMessage(e)
  } finally {
    cargando.value = false
  }
}

function confirmarEliminar(contacto) {
  errorEliminacion.value = ''
  contactoAEliminar.value = contacto
}

function cerrarModal() {
  if (eliminando.value) return
  contactoAEliminar.value = null
  errorEliminacion.value = ''
}

async function confirmarEliminacion() {
  if (!contactoAEliminar.value || eliminando.value) return

  eliminando.value = true
  errorEliminacion.value = ''

  try {
    const respuesta = await eliminarContacto(contactoAEliminar.value.id)
    const id = contactoAEliminar.value.id
    contactos.value = contactos.value.filter((contacto) => contacto.id !== id)
    contactoAEliminar.value = null
    mostrarToast(respuesta.message || 'Contacto eliminado correctamente')
  } catch (e) {
    errorEliminacion.value = getErrorMessage(e)
  } finally {
    eliminando.value = false
  }
}

onMounted(async () => {
  const mensaje = route.query.msg

  if (typeof mensaje === 'string' && mensaje) {
    mostrarToast(mensaje)
    router.replace({ name: 'contactos' })
  }

  await cargar()
})

onBeforeUnmount(() => {
  clearTimeout(temporizadorToast)
})
</script>

<template>
  <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:py-10">
    <!-- Encabezado -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-sm font-semibold text-indigo-600">Tu agenda</p>
        <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">
          Contactos
        </h1>
        <p class="mt-1 text-sm text-slate-500">
          {{ contactos.length }}
          {{ contactos.length === 1 ? 'contacto guardado' : 'contactos guardados' }}
        </p>
      </div>

      <RouterLink :to="{ name: 'contacto-nuevo' }" class="btn btn-primary">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
        </svg>
        Nuevo contacto
      </RouterLink>
    </div>

    <!-- Buscador -->
    <div class="mt-6">
      <div class="relative max-w-xl">
        <svg
          class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400"
          fill="none"
          viewBox="0 0 24 24"
          stroke-width="1.8"
          stroke="currentColor"
          aria-hidden="true"
        >
          <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
        </svg>
        <input
          v-model="busqueda"
          type="search"
          class="input pl-11 pr-10"
          placeholder="Buscar por nombre, teléfono, correo o dirección…"
          aria-label="Buscar contactos"
        />
        <button
          v-if="busqueda"
          type="button"
          class="absolute inset-y-0 right-0 grid w-10 place-items-center text-slate-400 transition hover:text-slate-600"
          aria-label="Limpiar búsqueda"
          @click="busqueda = ''"
        >
          <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
          </svg>
        </button>
      </div>
    </div>

    <!-- Estado de error -->
    <div v-if="error" class="alert alert-error mt-6" role="alert">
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

    <!-- Cargando -->
    <div v-if="cargando" class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
      <div v-for="n in 6" :key="n" class="card animate-pulse p-5">
        <div class="flex items-center gap-3">
          <div class="h-14 w-14 rounded-full bg-slate-200" />
          <div class="flex-1 space-y-2">
            <div class="h-3.5 w-3/4 rounded bg-slate-200" />
            <div class="h-3 w-1/2 rounded bg-slate-200" />
            <div class="h-3 w-2/3 rounded bg-slate-200" />
          </div>
        </div>
        <div class="mt-5 h-8 rounded-lg bg-slate-100" />
      </div>
    </div>

    <!-- Lista -->
    <div
      v-else-if="contactosFiltrados.length > 0"
      class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-3"
    >
      <article
        v-for="contacto in contactosFiltrados"
        :key="contacto.id"
        class="card flex flex-col overflow-hidden transition duration-200 hover:-translate-y-0.5 hover:shadow-md"
      >
        <div class="flex items-start gap-3.5 p-5">
          <img
            v-if="contacto.foto && !fotosRotas[contacto.id]"
            :src="contacto.foto"
            :alt="`Foto de ${contacto.nombre}`"
            class="h-14 w-14 shrink-0 rounded-full object-cover ring-2 ring-slate-100"
            @error="marcarFotoRota(contacto.id)"
          />
          <span
            v-else
            class="grid h-14 w-14 shrink-0 place-items-center rounded-full bg-indigo-100 text-base font-bold text-indigo-700"
          >
            {{ iniciales(contacto) }}
          </span>

          <div class="min-w-0 flex-1">
            <h2 class="truncate font-semibold text-slate-900">
              {{ contacto.nombre }} {{ contacto.apellido || '' }}
            </h2>
            <p class="mt-1 flex items-center gap-1.5 text-sm text-slate-600">
              <svg class="h-3.5 w-3.5 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" />
              </svg>
              <span class="truncate">{{ contacto.telefono }}</span>
            </p>
            <p v-if="contacto.email" class="mt-0.5 flex items-center gap-1.5 text-sm text-slate-500">
              <svg class="h-3.5 w-3.5 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
              </svg>
              <span class="truncate">{{ contacto.email }}</span>
            </p>
          </div>
        </div>

        <div class="mt-auto flex items-center gap-2 border-t border-slate-100 bg-slate-50/70 px-4 py-3">
          <RouterLink
            :to="{ name: 'contacto-detalle', params: { id: contacto.id } }"
            class="btn btn-secondary flex-1 px-3 py-2 text-xs"
          >
            Ver detalle
          </RouterLink>
          <RouterLink
            :to="{ name: 'contacto-editar', params: { id: contacto.id } }"
            class="btn btn-secondary px-3 py-2 text-xs"
          >
            Editar
          </RouterLink>
          <button
            type="button"
            class="btn btn-ghost px-2.5 py-2 text-rose-600 hover:bg-rose-50 hover:text-rose-700"
            :aria-label="`Eliminar a ${contacto.nombre}`"
            @click="confirmarEliminar(contacto)"
          >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
            </svg>
          </button>
        </div>
      </article>
    </div>

    <!-- Sin resultados de búsqueda -->
    <div
      v-else-if="contactos.length > 0"
      class="card mt-8 flex flex-col items-center px-6 py-16 text-center"
    >
      <span class="grid h-14 w-14 place-items-center rounded-full bg-slate-100 text-slate-400">
        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
        </svg>
      </span>
      <h2 class="mt-4 text-lg font-semibold text-slate-900">Sin resultados</h2>
      <p class="mt-1 max-w-sm text-sm text-slate-500">
        No encontramos contactos que coincidan con «{{ busqueda }}».
      </p>
      <button type="button" class="btn btn-secondary mt-5" @click="busqueda = ''">
        Limpiar búsqueda
      </button>
    </div>

    <!-- Agenda vacía -->
    <div v-else class="card mt-8 flex flex-col items-center px-6 py-16 text-center">
      <span class="grid h-16 w-16 place-items-center rounded-2xl bg-indigo-50 text-indigo-500">
        <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z" />
        </svg>
      </span>
      <h2 class="mt-4 text-lg font-semibold text-slate-900">
        Tu agenda está vacía
      </h2>
      <p class="mt-1 max-w-sm text-sm text-slate-500">
        Agrega tu primer contacto para empezar a guardar teléfonos, correos y
        notas en un solo lugar.
      </p>
      <RouterLink :to="{ name: 'contacto-nuevo' }" class="btn btn-primary mt-5">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
        </svg>
        Crear primer contacto
      </RouterLink>
    </div>

    <!-- Modal de eliminación -->
    <Teleport to="body">
      <Transition name="fade">
        <div
          v-if="contactoAEliminar"
          class="fixed inset-0 z-50 flex items-center justify-center p-4"
          role="dialog"
          aria-modal="true"
          aria-labelledby="titulo-eliminar"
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
                <h2 id="titulo-eliminar" class="text-lg font-semibold text-slate-900">
                  Eliminar contacto
                </h2>
                <p class="mt-1.5 text-sm leading-relaxed text-slate-500">
                  ¿Seguro que deseas eliminar a
                  <strong class="font-semibold text-slate-700">
                    {{ contactoAEliminar.nombre }} {{ contactoAEliminar.apellido || '' }}
                  </strong>?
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
              <button type="button" class="btn btn-danger" :disabled="eliminando" @click="confirmarEliminacion">
                {{ eliminando ? 'Eliminando…' : 'Sí, eliminar' }}
              </button>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>

    <!-- Toast -->
    <Transition name="fade">
      <div
        v-if="toast"
        class="fixed bottom-5 left-1/2 z-50 flex -translate-x-1/2 items-center gap-2.5 rounded-xl bg-slate-900 px-4 py-3 text-sm font-medium text-white shadow-lg"
        role="status"
      >
        <svg class="h-4 w-4 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
        </svg>
        {{ toast }}
      </div>
    </Transition>
  </div>
</template>
