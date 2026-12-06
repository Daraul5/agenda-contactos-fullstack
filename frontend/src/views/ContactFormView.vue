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

function seleccionarFoto(evento) {
  error.value = ''
  const archivo = evento.target.files?.[0]

  if (!archivo) {
    quitarFoto()
    return
  }

  const problema = validarImagen(archivo)
  if (problema) {
    error.value = problema
    evento.target.value = ''
    return
  }

  liberarPreview()
  archivoFoto.value = archivo
  preview.value = URL.createObjectURL(archivo)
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
    return
  }

  if (!esEdicion.value && !archivoFoto.value) {
    error.value = 'Debes seleccionar una foto para el nuevo contacto.'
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
    <RouterLink
      :to="{ name: 'contactos' }"
      class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-slate-800"
    >
      <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
      </svg>
      Volver a contactos
    </RouterLink>

    <div class="mt-4">
      <h1 class="text-3xl font-bold tracking-tight text-slate-900">
        {{ esEdicion ? 'Editar contacto' : 'Nuevo contacto' }}
      </h1>
      <p class="mt-1 text-sm text-slate-500">
        {{
          esEdicion
            ? 'Actualiza los datos del contacto. La foto es opcional.'
            : 'Completa la ficha. La foto es obligatoria para crear el contacto.'
        }}
      </p>
    </div>

    <!-- Cargando (modo edición) -->
    <div v-if="cargando" class="mt-8 grid gap-6 lg:grid-cols-[300px_1fr]">
      <div class="card animate-pulse p-5">
        <div class="h-52 rounded-xl bg-slate-200" />
        <div class="mt-4 h-9 rounded-lg bg-slate-100" />
      </div>
      <div class="card animate-pulse space-y-5 p-6">
        <div v-for="n in 5" :key="n" class="space-y-2">
          <div class="h-3 w-24 rounded bg-slate-200" />
          <div class="h-10 rounded-lg bg-slate-100" />
        </div>
      </div>
    </div>

    <!-- Error al cargar -->
    <div v-else-if="errorCarga" class="mt-8">
      <div class="alert alert-error" role="alert">
        <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
        </svg>
        <span>{{ errorCarga }}</span>
      </div>
      <RouterLink :to="{ name: 'contactos' }" class="btn btn-secondary mt-5">
        Volver a contactos
      </RouterLink>
    </div>

    <!-- Formulario -->
    <form v-else class="mt-8 grid items-start gap-6 lg:grid-cols-[300px_1fr]" @submit.prevent="enviar">
      <!-- Foto -->
      <section class="card p-5">
        <h2 class="text-sm font-semibold text-slate-900">Foto del contacto</h2>
        <p class="mt-1 text-xs text-slate-500">
          {{ esEdicion ? 'Selecciona una nueva imagen solo si deseas cambiarla.' : 'JPG, PNG o WEBP · máx. 5 MB' }}
        </p>

        <div class="mt-4 overflow-hidden rounded-xl bg-slate-100">
          <img
            v-if="fotoVisible"
            :src="fotoVisible"
            alt="Foto del contacto"
            class="h-52 w-full object-cover"
            @error="fotoActualRota = true"
          />
          <div v-else class="grid h-52 place-items-center text-slate-400">
            <div class="text-center">
              <svg class="mx-auto h-10 w-10" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" />
              </svg>
              <p class="mt-2 text-xs font-medium">Sin imagen</p>
            </div>
          </div>
        </div>

        <input
          ref="inputFoto"
          type="file"
          accept="image/jpeg,image/png,image/webp"
          class="sr-only"
          @change="seleccionarFoto"
        />

        <div class="mt-4 flex gap-2">
          <button type="button" class="btn btn-secondary flex-1 px-3 py-2 text-xs" @click="inputFoto?.click()">
            {{ esEdicion ? 'Cambiar foto' : 'Elegir foto' }}
          </button>
          <button
            v-if="archivoFoto"
            type="button"
            class="btn btn-ghost px-3 py-2 text-xs text-rose-600 hover:bg-rose-50 hover:text-rose-700"
            @click="quitarFoto"
          >
            Quitar
          </button>
        </div>

        <p v-if="!esEdicion && !archivoFoto" class="mt-3 text-xs font-medium text-amber-600">
          La foto es obligatoria.
        </p>
      </section>

      <!-- Datos -->
      <section class="card p-6">
        <div v-if="error" class="alert alert-error mb-6" role="alert">
          <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
          </svg>
          <span>{{ error }}</span>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
          <div>
            <label for="nombre" class="label">Nombre <span class="text-rose-500">*</span></label>
            <input
              id="nombre"
              v-model="form.nombre"
              type="text"
              class="input"
              placeholder="María"
              maxlength="100"
              required
            />
          </div>

          <div>
            <label for="apellido" class="label">Apellido</label>
            <input
              id="apellido"
              v-model="form.apellido"
              type="text"
              class="input"
              placeholder="García"
              maxlength="100"
            />
          </div>

          <div>
            <label for="telefono" class="label">Teléfono <span class="text-rose-500">*</span></label>
            <input
              id="telefono"
              v-model="form.telefono"
              type="tel"
              class="input"
              placeholder="+52 555 123 4567"
              maxlength="20"
              required
            />
          </div>

          <div>
            <label for="email" class="label">Correo electrónico</label>
            <input
              id="email"
              v-model="form.email"
              type="email"
              class="input"
              placeholder="maria@ejemplo.com"
              maxlength="120"
            />
          </div>

          <div class="sm:col-span-2">
            <label for="direccion" class="label">Dirección</label>
            <input
              id="direccion"
              v-model="form.direccion"
              type="text"
              class="input"
              placeholder="Calle, número, ciudad"
              maxlength="255"
            />
          </div>

          <div class="sm:col-span-2">
            <label for="notas" class="label">Notas</label>
            <textarea
              id="notas"
              v-model="form.notas"
              rows="5"
              class="input resize-y"
              placeholder="Información adicional, cumpleaños, preferencias…"
            />
          </div>
        </div>

        <div class="mt-6 flex flex-col-reverse gap-3 border-t border-slate-100 pt-6 sm:flex-row sm:justify-end">
          <RouterLink :to="destinoCancelar" class="btn btn-secondary">
            Cancelar
          </RouterLink>
          <button type="submit" class="btn btn-primary" :disabled="guardando">
            <svg v-if="guardando" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z" />
            </svg>
            {{ guardando ? 'Guardando…' : esEdicion ? 'Guardar cambios' : 'Crear contacto' }}
          </button>
        </div>
      </section>
    </form>
  </div>
</template>
