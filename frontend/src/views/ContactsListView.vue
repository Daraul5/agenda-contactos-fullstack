<script setup>
import { computed, onBeforeUnmount, onMounted, onUnmounted, ref } from 'vue'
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

const vistaCuadricula = ref(true)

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

function manejarTecla(e) {
  if (e.key === 'Escape' && contactoAEliminar.value) {
    cerrarModal()
  }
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
  window.addEventListener('keydown', manejarTecla)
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

onUnmounted(() => {
  window.removeEventListener('keydown', manejarTecla)
})
</script>

<template>
  <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:py-10">
    <!-- Encabezado con estadísticas y botón de nuevo contacto -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <div class="flex items-center gap-2">
          <span class="inline-flex items-center rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700">
            Directorio personal
          </span>
          <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">
            {{ contactos.length }} {{ contactos.length === 1 ? 'contacto' : 'contactos' }}
          </span>
        </div>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
          Agenda de Contactos
        </h1>
        <p class="mt-1 text-sm text-slate-500">
          Gestiona, busca y mantén al día la información de tus personas importantes.
        </p>
      </div>

      <RouterLink
        :to="{ name: 'contacto-nuevo' }"
        class="btn btn-primary inline-flex items-center gap-2 rounded-xl shadow-md shadow-indigo-600/20"
      >
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
        </svg>
        <span>Nuevo contacto</span>
      </RouterLink>
    </div>

    <!-- Barra de búsqueda y controles -->
    <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div class="relative max-w-xl flex-1">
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
          class="input rounded-2xl pl-11 pr-10 shadow-xs"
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

      <!-- Selector de vista: Cuadrícula / Lista -->
      <div v-if="contactos.length > 0" class="flex items-center self-end sm:self-auto">
        <div class="inline-flex rounded-xl border border-slate-200/80 bg-white p-1 shadow-xs">
          <button
            type="button"
            class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition"
            :class="vistaCuadricula ? 'bg-indigo-50 text-indigo-700' : 'text-slate-500 hover:text-slate-900'"
            @click="vistaCuadricula = true"
            aria-label="Vista de tarjetas"
          >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
            </svg>
            Tarjetas
          </button>
          <button
            type="button"
            class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition"
            :class="!vistaCuadricula ? 'bg-indigo-50 text-indigo-700' : 'text-slate-500 hover:text-slate-900'"
            @click="vistaCuadricula = false"
            aria-label="Vista compacta"
          >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
            </svg>
            Lista
          </button>
        </div>
      </div>
    </div>

    <!-- Estado de error -->
    <div v-if="error" class="mt-6 rounded-2xl border border-rose-200 bg-rose-50/70 p-6 text-center shadow-sm" role="alert">
      <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-100 text-rose-600">
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
        </svg>
      </div>
      <h2 class="mt-3 text-base font-semibold text-slate-900">Error al cargar contactos</h2>
      <p class="mt-1 text-sm text-slate-600">{{ error }}</p>
      <button type="button" class="btn btn-primary mt-4" @click="cargar">
        Reintentar
      </button>
    </div>

    <!-- Estado: Cargando (Skeletons modernos) -->
    <div v-else-if="cargando" class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
      <div v-for="n in 6" :key="n" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs animate-pulse">
        <div class="flex items-start gap-4">
          <div class="h-16 w-16 shrink-0 rounded-2xl bg-slate-200" />
          <div class="flex-1 space-y-2">
            <div class="h-4 w-3/4 rounded-md bg-slate-200" />
            <div class="h-3 w-1/2 rounded bg-slate-100" />
            <div class="h-3 w-2/3 rounded bg-slate-100" />
          </div>
        </div>
        <div class="mt-5 flex gap-2 border-t border-slate-100 pt-3">
          <div class="h-8 flex-1 rounded-xl bg-slate-100" />
          <div class="h-8 w-16 rounded-xl bg-slate-100" />
        </div>
      </div>
    </div>

    <!-- Vista de Cuadrícula / Tarjetas -->
    <div
      v-else-if="contactosFiltrados.length > 0 && vistaCuadricula"
      class="mt-8 grid gap-5 sm:grid-cols-2 xl:grid-cols-3"
    >
      <article
        v-for="contacto in contactosFiltrados"
        :key="contacto.id"
        class="group relative flex flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xs transition duration-200 hover:-translate-y-1 hover:border-slate-300 hover:shadow-md"
      >
        <!-- Cuerpo de la tarjeta -->
        <div class="flex items-start gap-4 p-5">
          <!-- Avatar con hover zoom -->
          <RouterLink
            :to="{ name: 'contacto-detalle', params: { id: contacto.id } }"
            class="relative shrink-0 overflow-hidden rounded-2xl ring-2 ring-slate-100"
          >
            <img
              v-if="contacto.foto && !fotosRotas[contacto.id]"
              :src="contacto.foto"
              :alt="`Foto de ${contacto.nombre}`"
              class="h-16 w-16 object-cover transition-transform duration-300 group-hover:scale-105"
              @error="marcarFotoRota(contacto.id)"
            />
            <div
              v-else
              class="grid h-16 w-16 place-items-center bg-gradient-to-br from-indigo-100 to-sky-100 text-lg font-bold text-indigo-700"
            >
              {{ iniciales(contacto) }}
            </div>
          </RouterLink>

          <!-- Datos principales -->
          <div class="min-w-0 flex-1">
            <RouterLink
              :to="{ name: 'contacto-detalle', params: { id: contacto.id } }"
              class="block truncate text-base font-bold text-slate-900 transition hover:text-indigo-600"
            >
              {{ contacto.nombre }} {{ contacto.apellido || '' }}
            </RouterLink>

            <!-- Teléfono con enlace directo -->
            <p class="mt-1 flex items-center gap-1.5 text-xs font-semibold text-slate-700">
              <svg class="h-3.5 w-3.5 shrink-0 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" />
              </svg>
              <a :href="`tel:${contacto.telefono}`" class="truncate hover:underline">
                {{ contacto.telefono }}
              </a>
            </p>

            <!-- Correo con enlace directo -->
            <p v-if="contacto.email" class="mt-0.5 flex items-center gap-1.5 text-xs text-slate-500">
              <svg class="h-3.5 w-3.5 shrink-0 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
              </svg>
              <a :href="`mailto:${contacto.email}`" class="truncate hover:text-indigo-600">
                {{ contacto.email }}
              </a>
            </p>
          </div>
        </div>

        <!-- Acciones en barra inferior -->
        <div class="mt-auto flex items-center justify-between border-t border-slate-100 bg-slate-50/60 px-4 py-2.5">
          <RouterLink
            :to="{ name: 'contacto-detalle', params: { id: contacto.id } }"
            class="text-xs font-semibold text-indigo-600 transition hover:text-indigo-800"
          >
            Ver ficha completa →
          </RouterLink>

          <div class="flex items-center gap-1">
            <RouterLink
              :to="{ name: 'contacto-editar', params: { id: contacto.id } }"
              class="rounded-lg p-1.5 text-slate-400 transition hover:bg-white hover:text-slate-700 hover:shadow-xs"
              title="Editar contacto"
            >
              <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
              </svg>
            </RouterLink>
            <button
              type="button"
              class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
              title="Eliminar contacto"
              @click="confirmarEliminar(contacto)"
            >
              <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
              </svg>
            </button>
          </div>
        </div>
      </article>
    </div>

    <!-- Vista de Lista / Tabla compacta -->
    <div
      v-else-if="contactosFiltrados.length > 0 && !vistaCuadricula"
      class="mt-8 overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xs"
    >
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-700">
          <thead class="border-b border-slate-100 bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
            <tr>
              <th scope="col" class="py-3.5 pl-6 pr-3">Contacto</th>
              <th scope="col" class="px-3 py-3.5">Teléfono</th>
              <th scope="col" class="hidden px-3 py-3.5 md:table-cell">Correo</th>
              <th scope="col" class="hidden px-3 py-3.5 lg:table-cell">Dirección</th>
              <th scope="col" class="relative py-3.5 pl-3 pr-6 text-right">Acciones</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr
              v-for="contacto in contactosFiltrados"
              :key="contacto.id"
              class="transition hover:bg-slate-50/60"
            >
              <td class="whitespace-nowrap py-3 pl-6 pr-3">
                <RouterLink
                  :to="{ name: 'contacto-detalle', params: { id: contacto.id } }"
                  class="flex items-center gap-3 font-semibold text-slate-900 hover:text-indigo-600"
                >
                  <img
                    v-if="contacto.foto && !fotosRotas[contacto.id]"
                    :src="contacto.foto"
                    :alt="`Foto de ${contacto.nombre}`"
                    class="h-10 w-10 shrink-0 rounded-xl object-cover ring-1 ring-slate-200"
                    @error="marcarFotoRota(contacto.id)"
                  />
                  <span
                    v-else
                    class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-indigo-100 text-xs font-bold text-indigo-700"
                  >
                    {{ iniciales(contacto) }}
                  </span>
                  <span>{{ contacto.nombre }} {{ contacto.apellido || '' }}</span>
                </RouterLink>
              </td>
              <td class="whitespace-nowrap px-3 py-3 font-medium text-slate-600">
                <a :href="`tel:${contacto.telefono}`" class="hover:text-indigo-600">
                  {{ contacto.telefono }}
                </a>
              </td>
              <td class="hidden whitespace-nowrap px-3 py-3 text-slate-500 md:table-cell">
                <a v-if="contacto.email" :href="`mailto:${contacto.email}`" class="hover:text-indigo-600">
                  {{ contacto.email }}
                </a>
                <span v-else class="text-slate-400">—</span>
              </td>
              <td class="hidden max-w-xs truncate px-3 py-3 text-slate-500 lg:table-cell">
                {{ contacto.direccion || '—' }}
              </td>
              <td class="whitespace-nowrap py-3 pl-3 pr-6 text-right text-xs">
                <div class="flex items-center justify-end gap-1.5">
                  <RouterLink
                    :to="{ name: 'contacto-detalle', params: { id: contacto.id } }"
                    class="rounded-lg p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-900"
                    title="Ver"
                  >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                      <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </svg>
                  </RouterLink>
                  <RouterLink
                    :to="{ name: 'contacto-editar', params: { id: contacto.id } }"
                    class="rounded-lg p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-900"
                    title="Editar"
                  >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                    </svg>
                  </RouterLink>
                  <button
                    type="button"
                    class="rounded-lg p-1 text-rose-500 hover:bg-rose-50 hover:text-rose-700"
                    title="Eliminar"
                    @click="confirmarEliminar(contacto)"
                  >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                    </svg>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Sin resultados de búsqueda -->
    <div
      v-else-if="contactos.length > 0"
      class="mt-8 flex flex-col items-center rounded-2xl border border-slate-200/80 bg-white px-6 py-16 text-center shadow-xs"
    >
      <span class="grid h-16 w-16 place-items-center rounded-2xl bg-slate-100 text-slate-400">
        <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
        </svg>
      </span>
      <h2 class="mt-4 text-base font-bold text-slate-900">No encontramos coincidencias</h2>
      <p class="mt-1 max-w-sm text-sm text-slate-500">
        No hay contactos que coincidan con «{{ busqueda }}». Prueba buscando por otro nombre, teléfono o correo.
      </p>
      <button type="button" class="btn btn-secondary mt-5 rounded-xl" @click="busqueda = ''">
        Limpiar búsqueda
      </button>
    </div>

    <!-- Agenda vacía -->
    <div v-else class="mt-8 flex flex-col items-center rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center shadow-xs">
      <span class="grid h-16 w-16 place-items-center rounded-2xl bg-gradient-to-tr from-indigo-500 to-sky-400 text-white shadow-md shadow-indigo-500/20">
        <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z" />
        </svg>
      </span>
      <h2 class="mt-4 text-lg font-bold text-slate-900">
        Tu agenda todavía está vacía
      </h2>
      <p class="mt-1 max-w-sm text-sm text-slate-500">
        Comienza creando tu primer contacto para tener sus teléfonos, fotos y notas al alcance.
      </p>
      <RouterLink :to="{ name: 'contacto-nuevo' }" class="btn btn-primary mt-6 rounded-xl shadow-md shadow-indigo-600/20">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
        </svg>
        Crear primer contacto
      </RouterLink>
    </div>

    <!-- Modal de confirmación de eliminación -->
    <Teleport to="body">
      <Transition name="fade">
        <div
          v-if="contactoAEliminar"
          class="fixed inset-0 z-50 flex items-center justify-center p-4"
          role="dialog"
          aria-modal="true"
          aria-labelledby="titulo-eliminar"
        >
          <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs transition-opacity" @click="cerrarModal" />

          <div class="relative w-full max-w-md overflow-hidden rounded-2xl bg-white p-6 shadow-2xl ring-1 ring-slate-900/5">
            <div class="flex items-start gap-4">
              <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-rose-100 text-rose-600">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                </svg>
              </span>
              <div class="flex-1">
                <h2 id="titulo-eliminar" class="text-base font-semibold text-slate-900">
                  Eliminar contacto
                </h2>
                <p class="mt-1.5 text-sm leading-relaxed text-slate-500">
                  ¿Estás seguro de que deseas eliminar a
                  <strong class="font-semibold text-slate-800">
                    {{ contactoAEliminar.nombre }} {{ contactoAEliminar.apellido || '' }}
                  </strong>?
                  Esta acción es permanente y no se puede deshacer.
                </p>
              </div>
            </div>

            <div v-if="errorEliminacion" class="alert alert-error mt-4 text-sm">
              <span>{{ errorEliminacion }}</span>
            </div>

            <div class="mt-6 flex justify-end gap-2.5">
              <button type="button" class="btn btn-secondary rounded-xl" :disabled="eliminando" @click="cerrarModal">
                Cancelar
              </button>
              <button type="button" class="btn btn-danger rounded-xl" :disabled="eliminando" @click="confirmarEliminacion">
                {{ eliminando ? 'Eliminando…' : 'Sí, eliminar' }}
              </button>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>

    <!-- Toast con notificación flotante -->
    <Transition name="fade">
      <div
        v-if="toast"
        class="fixed bottom-5 left-1/2 z-50 flex -translate-x-1/2 items-center gap-2.5 rounded-2xl bg-slate-900/90 px-4 py-3 text-sm font-medium text-white shadow-xl backdrop-blur-md"
        role="status"
      >
        <span class="grid h-5 w-5 place-items-center rounded-full bg-emerald-500/20 text-emerald-400">
          <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
          </svg>
        </span>
        {{ toast }}
      </div>
    </Transition>
  </div>
</template>
