<script setup>
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { getErrorMessage } from '../config/api'
import {
  actualizarContacto,
  crearContacto,
  obtenerContacto,
} from '../services/contactService'
import { decodificarContacto } from '../utils/texto'

const route = useRoute()
const router = useRouter()

const esEdicion = computed(() => route.name === 'contacto-editar')
const contactoId = computed(() => route.params.id)

const form = reactive({
  nombre: '',
  apellido: '',
  telefono: '',
  email: '',
  direccion: '',
  notas: '',
})

const inputFoto = ref(null)
const archivoFoto = ref(null)
const preview = ref('')
const fotoActual = ref('')
const fotoActualRota = ref(false)
const arrastrandoFoto = ref(false)

const cargando = ref(false)
const guardando = ref(false)
const error = ref('')
const errorCarga = ref('')

const TIPOS_PERMITIDOS = ['image/jpeg', 'image/png', 'image/webp']
const EXTENSIONES_PERMITIDAS = ['jpg', 'jpeg', 'png', 'webp']
const TAMANO_MAXIMO = 5 * 1024 * 1024

const destinoCancelar = computed(() =>
  esEdicion.value
    ? { name: 'contacto-detalle', params: { id: contactoId.value } }
    : { name: 'contactos' },
)

const fotoVisible = computed(() => {
  if (preview.value) return preview.value
  if (fotoActual.value && !fotoActualRota.value) return fotoActual.value
  return ''
})

function liberarPreview() {
  if (preview.value) {
    URL.revokeObjectURL(preview.value)
    preview.value = ''
  }
}

onUnmounted(liberarPreview)

function validarImagen(archivo) {
  const extension = archivo.name.split('.').pop()?.toLowerCase()

  if (
    !TIPOS_PERMITIDOS.includes(archivo.type) &&
    !EXTENSIONES_PERMITIDAS.includes(extension)
  ) {
    return 'Formato no permitido. Usa una imagen JPG, PNG o WEBP.'
  }

  if (archivo.size > TAMANO_MAXIMO) {
    return 'La imagen no puede superar los 5 MB.'
  }

  return ''
}

function procesarArchivo(archivo) {
  error.value = ''

  if (!archivo) {
    quitarFoto()
    return
  }

  const problema = validarImagen(archivo)
  if (problema) {
    error.value = problema
    if (inputFoto.value) {
      inputFoto.value.value = ''
    }
    return
  }

  liberarPreview()
  fotoActualRota.value = false
  archivoFoto.value = archivo
  preview.value = URL.createObjectURL(archivo)
}

function seleccionarFoto(evento) {
  const archivo = evento.target.files?.[0]
  procesarArchivo(archivo)
}

function alSoltarFoto(evento) {
  arrastrandoFoto.value = false
  const archivo = evento.dataTransfer?.files?.[0]
  if (archivo) {
    procesarArchivo(archivo)
  }
}

function quitarFoto() {
  archivoFoto.value = null
  liberarPreview()

  if (inputFoto.value) {
    inputFoto.value.value = ''
  }
}

async function cargarContacto() {
  if (!esEdicion.value) return

  cargando.value = true
  errorCarga.value = ''

  try {
    const respuesta = await obtenerContacto(contactoId.value)
    const contacto = decodificarContacto(respuesta.data) || {}

    form.nombre = contacto.nombre || ''
    form.apellido = contacto.apellido || ''
    form.telefono = contacto.telefono || ''
    form.email = contacto.email || ''
    form.direccion = contacto.direccion || ''
    form.notas = contacto.notas || ''
    fotoActual.value = contacto.foto || ''
  } catch (e) {
    errorCarga.value = getErrorMessage(e)
  } finally {
    cargando.value = false
  }
}

async function enviar() {
  error.value = ''

  if (!form.nombre.trim() || !form.telefono.trim()) {
    error.value = 'El nombre y el teléfono son obligatorios.'
    window.scrollTo({ top: 0, behavior: 'smooth' })
    return
  }

  if (!esEdicion.value && !archivoFoto.value) {
    error.value = 'Debes seleccionar una foto para el nuevo contacto.'
    window.scrollTo({ top: 0, behavior: 'smooth' })
    return
  }

  const datos = new FormData()

  if (esEdicion.value) {
    datos.append('id', contactoId.value)
  }

  datos.append('nombre', form.nombre.trim())
  datos.append('apellido', form.apellido.trim())
  datos.append('telefono', form.telefono.trim())
  datos.append('email', form.email.trim())
  datos.append('direccion', form.direccion.trim())
  datos.append('notas', form.notas.trim())

  if (archivoFoto.value) {
    datos.append('foto', archivoFoto.value)
  }

  guardando.value = true

  try {
    const respuesta = esEdicion.value
      ? await actualizarContacto(datos)
      : await crearContacto(datos)

    await router.push({
      name: 'contactos',
      query: {
        msg:
          respuesta.message ||
          (esEdicion.value
            ? 'Contacto actualizado correctamente'
            : 'Contacto creado correctamente'),
      },
    })
  } catch (e) {
    error.value = getErrorMessage(e)
    window.scrollTo({ top: 0, behavior: 'smooth' })
  } finally {
    guardando.value = false
  }
}

onMounted(cargarContacto)
</script>

<template>
  <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:py-10">
    <!-- Navegación superior -->
    <div class="mb-6 flex items-center justify-between">
      <RouterLink
        :to="{ name: 'contactos' }"
        class="group inline-flex items-center gap-2 rounded-lg px-2.5 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
      >
        <svg
          class="h-4 w-4 transition-transform group-hover:-translate-x-0.5"
          fill="none"
          viewBox="0 0 24 24"
          stroke-width="2"
          stroke="currentColor"
          aria-hidden="true"
        >
          <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
        </svg>
        Volver a contactos
      </RouterLink>
    </div>

    <!-- Encabezado -->
    <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <span class="inline-flex items-center rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700">
          {{ esEdicion ? 'Modo edición' : 'Nuevo registro' }}
        </span>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
          {{ esEdicion ? 'Editar contacto' : 'Nuevo contacto' }}
        </h1>
        <p class="mt-1 text-sm text-slate-500">
          {{
            esEdicion
              ? 'Actualiza los datos del contacto. La foto es opcional.'
              : 'Completa la ficha del contacto. La foto es obligatoria para guardarlo.'
          }}
        </p>
      </div>
    </div>

    <!-- Estado: Cargando (modo edición) -->
    <div v-if="cargando" class="mt-8 grid gap-6 lg:grid-cols-[320px_1fr]">
      <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm animate-pulse">
        <div class="h-56 rounded-xl bg-slate-200" />
        <div class="mt-4 h-9 rounded-xl bg-slate-100" />
      </div>
      <div class="space-y-5 overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm animate-pulse">
        <div v-for="n in 5" :key="n" class="space-y-2">
          <div class="h-3 w-24 rounded bg-slate-200" />
          <div class="h-10 rounded-xl bg-slate-100" />
        </div>
      </div>
    </div>

    <!-- Estado: Error al cargar -->
    <div v-else-if="errorCarga" class="mt-8 rounded-2xl border border-rose-200 bg-rose-50/70 p-6 text-center shadow-sm">
      <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-100 text-rose-600">
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
        </svg>
      </div>
      <h2 class="mt-3 text-base font-semibold text-slate-900">No se pudo cargar el contacto</h2>
      <p class="mt-1 text-sm text-slate-600">{{ errorCarga }}</p>
      <div class="mt-5 flex justify-center gap-3">
        <button type="button" class="btn btn-primary" @click="cargarContacto">
          Reintentar
        </button>
        <RouterLink :to="{ name: 'contactos' }" class="btn btn-secondary">
          Volver a contactos
        </RouterLink>
      </div>
    </div>

    <!-- Formulario principal -->
    <form v-else class="mt-8 grid items-start gap-6 lg:grid-cols-[320px_1fr]" @submit.prevent="enviar">
      <!-- Columna izquierda: Foto del contacto -->
      <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between">
          <h2 class="text-sm font-semibold text-slate-900">Foto del contacto</h2>
          <span
            v-if="!esEdicion"
            class="rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700"
          >
            Obligatoria
          </span>
          <span
            v-else
            class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600"
          >
            Opcional
          </span>
        </div>

        <p class="mt-1 text-xs text-slate-500">
          {{
            esEdicion
              ? 'Sube una imagen nueva solo si deseas reemplazar la actual.'
              : 'Formatos JPG, PNG o WEBP · Máximo 5 MB.'
          }}
        </p>

        <!-- Zona de previsualización / drag & drop -->
        <div
          class="mt-4 overflow-hidden rounded-xl border-2 border-dashed transition"
          :class="
            arrastrandoFoto
              ? 'border-indigo-500 bg-indigo-50/60'
              : 'border-slate-200 bg-slate-50/70 hover:border-slate-300'
          "
          @dragover.prevent="arrastrandoFoto = true"
          @dragleave.prevent="arrastrandoFoto = false"
          @drop.prevent="alSoltarFoto"
        >
          <div v-if="fotoVisible" class="relative">
            <img
              :src="fotoVisible"
              alt="Foto del contacto"
              class="h-56 w-full object-cover"
              @error="fotoActualRota = true"
            />
            <span
              v-if="archivoFoto"
              class="absolute bottom-2.5 left-2.5 rounded-lg bg-slate-900/75 px-2.5 py-1 text-[11px] font-medium text-white backdrop-blur-xs"
            >
              Nueva imagen lista
            </span>
          </div>

          <button
            v-else
            type="button"
            class="flex h-56 w-full flex-col items-center justify-center px-4 text-center text-slate-400 transition hover:text-slate-600"
            @click="inputFoto?.click()"
          >
            <span class="grid h-12 w-12 place-items-center rounded-2xl bg-white text-indigo-500 shadow-xs ring-1 ring-slate-200/80">
              <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" />
              </svg>
            </span>
            <p class="mt-3 text-xs font-semibold text-slate-700">
              Haz clic o arrastra una foto aquí
            </p>
            <p class="mt-1 text-[11px] text-slate-400">
              JPG, PNG o WEBP (hasta 5 MB)
            </p>
          </button>
        </div>

        <!-- Nombre del archivo seleccionado -->
        <p
          v-if="archivoFoto"
          class="mt-2.5 truncate rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-700"
          :title="archivoFoto.name"
        >
          {{ archivoFoto.name }}
        </p>

        <input
          ref="inputFoto"
          type="file"
          accept="image/jpeg,image/png,image/webp"
          class="sr-only"
          @change="seleccionarFoto"
        />

        <!-- Controles de imagen -->
        <div class="mt-4 flex gap-2">
          <button
            type="button"
            class="btn btn-secondary flex-1 justify-center px-3 py-2 text-xs font-semibold"
            @click="inputFoto?.click()"
          >
            {{ fotoVisible ? 'Cambiar foto' : 'Elegir foto' }}
          </button>
          <button
            v-if="archivoFoto"
            type="button"
            class="btn btn-ghost px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 hover:text-rose-700"
            @click="quitarFoto"
          >
            Quitar
          </button>
        </div>

        <p v-if="!esEdicion && !archivoFoto" class="mt-3 text-xs font-medium text-amber-600">
          Selecciona una foto para poder crear el contacto.
        </p>
      </section>

      <!-- Columna derecha: Datos del contacto -->
      <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-6 py-4">
          <h2 class="text-sm font-semibold text-slate-900">Información general</h2>
          <p class="text-xs text-slate-500">Los campos marcados con <span class="text-rose-500">*</span> son obligatorios.</p>
        </div>

        <div class="p-6">
          <!-- Alerta de error -->
          <div v-if="error" class="alert alert-error mb-6 flex items-start gap-2.5 rounded-xl text-sm" role="alert">
            <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <span>{{ error }}</span>
          </div>

          <div class="grid gap-5 sm:grid-cols-2">
            <div>
              <label for="nombre" class="label text-xs font-semibold uppercase tracking-wide text-slate-600">
                Nombre <span class="text-rose-500">*</span>
              </label>
              <input
                id="nombre"
                v-model="form.nombre"
                type="text"
                class="input mt-1.5 rounded-xl"
                placeholder="María"
                maxlength="100"
                required
              />
            </div>

            <div>
              <label for="apellido" class="label text-xs font-semibold uppercase tracking-wide text-slate-600">
                Apellido
              </label>
              <input
                id="apellido"
                v-model="form.apellido"
                type="text"
                class="input mt-1.5 rounded-xl"
                placeholder="García"
                maxlength="100"
              />
            </div>

            <div>
              <label for="telefono" class="label text-xs font-semibold uppercase tracking-wide text-slate-600">
                Teléfono <span class="text-rose-500">*</span>
              </label>
              <input
                id="telefono"
                v-model="form.telefono"
                type="tel"
                class="input mt-1.5 rounded-xl"
                placeholder="+52 961 123 4567"
                maxlength="20"
                required
              />
            </div>

            <div>
              <label for="email" class="label text-xs font-semibold uppercase tracking-wide text-slate-600">
                Correo electrónico
              </label>
              <input
                id="email"
                v-model="form.email"
                type="email"
                class="input mt-1.5 rounded-xl"
                placeholder="maria@ejemplo.com"
                maxlength="120"
              />
            </div>

            <div class="sm:col-span-2">
              <label for="direccion" class="label text-xs font-semibold uppercase tracking-wide text-slate-600">
                Dirección
              </label>
              <input
                id="direccion"
                v-model="form.direccion"
                type="text"
                class="input mt-1.5 rounded-xl"
                placeholder="Calle, número, colonia o ciudad"
                maxlength="255"
              />
            </div>

            <div class="sm:col-span-2">
              <div class="flex items-center justify-between">
                <label for="notas" class="label text-xs font-semibold uppercase tracking-wide text-slate-600">
                  Notas
                </label>
                <span class="text-[11px] text-slate-400">
                  {{ form.notas.length }} caracteres
                </span>
              </div>
              <textarea
                id="notas"
                v-model="form.notas"
                rows="4"
                class="input mt-1.5 rounded-xl resize-y"
                placeholder="Información adicional, cumpleaños, preferencias o recordatorios…"
              />
            </div>
          </div>

          <!-- Acciones del formulario -->
          <div class="mt-7 flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-end">
            <RouterLink :to="destinoCancelar" class="btn btn-secondary justify-center rounded-xl">
              Cancelar
            </RouterLink>
            <button
              type="submit"
              class="btn btn-primary inline-flex items-center justify-center gap-2 rounded-xl shadow-xs"
              :disabled="guardando"
            >
              <svg v-if="guardando" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z" />
              </svg>
              {{ guardando ? 'Guardando…' : esEdicion ? 'Guardar cambios' : 'Crear contacto' }}
            </button>
          </div>
        </div>
      </section>
    </form>
  </div>
</template>
