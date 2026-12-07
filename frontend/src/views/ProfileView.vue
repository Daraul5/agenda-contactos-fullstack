<script setup>
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue'
import { getErrorMessage } from '../config/api'
import { actualizarPerfil, obtenerPerfil } from '../services/authService'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()

const form = reactive({
  nombre_de_usuario: '',
  password: '',
  confirmar: '',
})

const inputFoto = ref(null)
const archivoFoto = ref(null)
const preview = ref('')
const fotoActual = ref('')
const fotoRota = ref(false)

const cargando = ref(true)
const guardando = ref(false)
const error = ref('')
const exito = ref('')
const errorCarga = ref('')

const TIPOS_PERMITIDOS = ['image/jpeg', 'image/png', 'image/webp']
const EXTENSIONES_PERMITIDAS = ['jpg', 'jpeg', 'png', 'webp']
const TAMANO_MAXIMO = 5 * 1024 * 1024

const fotoVisible = computed(() => {
  if (preview.value) return preview.value
  if (fotoActual.value && !fotoRota.value) return fotoActual.value
  return ''
})

const iniciales = computed(() => {
  const nombre = form.nombre_de_usuario.trim() || '?'
  return nombre.slice(0, 2).toUpperCase()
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

async function cargar() {
  cargando.value = true
  errorCarga.value = ''

  try {
    const respuesta = await obtenerPerfil()
    const usuario = respuesta.data || {}

    form.nombre_de_usuario = usuario.nombre_de_usuario || ''
    fotoActual.value = usuario.foto || ''
    auth.updateUser(usuario)
  } catch (e) {
    errorCarga.value = getErrorMessage(e)
  } finally {
    cargando.value = false
  }
}

async function guardar() {
  error.value = ''
  exito.value = ''

  const nombre = form.nombre_de_usuario.trim()

  if (nombre.length < 3 || nombre.length > 50) {
    error.value = 'El nombre de usuario debe tener entre 3 y 50 caracteres.'
    return
  }

  if (!/^[\p{L}\p{N}._-]+$/u.test(nombre)) {
    error.value =
      'El nombre de usuario solo puede contener letras, números, puntos, guiones y guiones bajos.'
    return
  }

  if (form.password && form.password.length < 6) {
    error.value = 'La nueva contraseña debe tener al menos 6 caracteres.'
    return
  }

  if (form.password !== form.confirmar) {
    error.value = 'Las contraseñas no coinciden.'
    return
  }

  const datos = new FormData()
  datos.append('nombre_de_usuario', nombre)

  if (form.password) {
    datos.append('password', form.password)
  }

  if (archivoFoto.value) {
    datos.append('foto', archivoFoto.value)
  }

  guardando.value = true

  try {
    const respuesta = await actualizarPerfil(datos)
    exito.value = respuesta.message || 'Perfil actualizado correctamente'

    form.password = ''
    form.confirmar = ''
    quitarFoto()

    try {
      const perfil = await obtenerPerfil()
      const usuario = perfil.data || {}
      fotoActual.value = usuario.foto || ''
      auth.updateUser(usuario)
    } catch {
      // El perfil ya se guardó; si falla la recarga se mantiene la sesión actual.
    }

    window.scrollTo({ top: 0, behavior: 'smooth' })
  } catch (e) {
    error.value = getErrorMessage(e)
  } finally {
    guardando.value = false
  }
}

onMounted(cargar)
</script>

<template>
  <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:py-10">
    <!-- Encabezado superior -->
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

    <!-- Cargando -->
    <div v-if="cargando" class="animate-pulse space-y-6">
      <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="h-32 bg-slate-200" />
        <div class="px-6 pb-6">
          <div class="-mt-14 flex items-end justify-between">
            <div class="h-28 w-28 rounded-full border-4 border-white bg-slate-300" />
            <div class="h-10 w-32 rounded-xl bg-slate-200" />
          </div>
          <div class="mt-4 h-6 w-1/3 rounded-lg bg-slate-200" />
          <div class="mt-2 h-4 w-1/4 rounded bg-slate-100" />
        </div>
      </div>
      <div class="space-y-4 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
        <div v-for="n in 3" :key="n" class="space-y-2">
          <div class="h-3 w-28 rounded bg-slate-200" />
          <div class="h-11 rounded-xl bg-slate-100" />
        </div>
      </div>
    </div>

    <!-- Error de carga -->
    <div v-else-if="errorCarga" class="rounded-2xl border border-rose-200 bg-rose-50/70 p-6 text-center shadow-sm">
      <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-100 text-rose-600">
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
        </svg>
      </div>
      <h2 class="mt-3 text-base font-semibold text-slate-900">No se pudo cargar el perfil</h2>
      <p class="mt-1 text-sm text-slate-600">{{ errorCarga }}</p>
      <div class="mt-5 flex justify-center gap-3">
        <button type="button" class="btn btn-primary" @click="cargar">
          Reintentar
        </button>
        <RouterLink :to="{ name: 'contactos' }" class="btn btn-secondary">
          Volver a contactos
        </RouterLink>
      </div>
    </div>

    <!-- Contenido del perfil -->
    <div v-else class="space-y-6">
      <!-- Tarjeta Principal con Banner -->
      <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="h-32 bg-gradient-to-r from-indigo-600 via-indigo-500 to-sky-500 sm:h-36" />

        <div class="px-6 pb-6 sm:px-8">
          <div class="-mt-14 flex flex-col gap-4 sm:-mt-16 sm:flex-row sm:items-end sm:justify-between">
            <!-- Foto de perfil con botón de cambio -->
            <div class="relative inline-block">
              <img
                v-if="fotoVisible"
                :src="fotoVisible"
                alt="Foto de perfil"
                class="h-28 w-28 rounded-full border-4 border-white bg-white object-cover shadow-md ring-1 ring-slate-200 sm:h-32 sm:w-32"
                @error="fotoRota = true"
              />
              <span
                v-else
                class="grid h-28 w-28 place-items-center rounded-full border-4 border-white bg-gradient-to-br from-indigo-100 to-sky-100 text-3xl font-bold tracking-tight text-indigo-700 shadow-md sm:h-32 sm:w-32 sm:text-4xl"
              >
                {{ iniciales }}
              </span>

              <button
                v-if="preview"
                type="button"
                class="absolute right-0 top-0 grid h-7 w-7 place-items-center rounded-full bg-slate-900 text-white shadow-md transition hover:bg-slate-700"
                aria-label="Quitar foto seleccionada"
                @click="quitarFoto"
              >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
              </button>
            </div>

            <!-- Botón para subir o cambiar foto -->
            <div class="flex items-center gap-2">
              <input
                ref="inputFoto"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                class="sr-only"
                @change="seleccionarFoto"
              />
              <button
                type="button"
                class="btn btn-secondary inline-flex items-center gap-2 rounded-xl text-xs font-semibold shadow-xs"
                @click="inputFoto?.click()"
              >
                <svg class="h-4 w-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" />
                </svg>
                <span>{{ preview ? 'Cambiar imagen' : 'Actualizar foto' }}</span>
              </button>
            </div>
          </div>

          <!-- Nombre y badge -->
          <div class="mt-4 flex flex-col gap-1">
            <div class="flex items-center gap-2">
              <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" />
                Cuenta activa
              </span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
              {{ form.nombre_de_usuario || 'Mi cuenta' }}
            </h1>
            <p class="text-xs text-slate-400">
              Administra tus datos de inicio de sesión y avatar personal.
            </p>
          </div>
        </div>
      </section>

      <!-- Formulario de configuración -->
      <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-6 py-4">
          <h2 class="text-sm font-semibold text-slate-900">Datos de la cuenta</h2>
          <p class="text-xs text-slate-500">Actualiza tu nombre de usuario o establece una nueva contraseña.</p>
        </div>

        <div class="p-6">
          <div class="space-y-3">
            <div v-if="exito" class="alert alert-success rounded-xl" role="status">
              <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
              </svg>
              <span>{{ exito }}</span>
            </div>

            <div v-if="error" class="alert alert-error rounded-xl" role="alert">
              <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
              </svg>
              <span>{{ error }}</span>
            </div>
          </div>

          <form class="mt-6 space-y-5" @submit.prevent="guardar">
            <div>
              <label for="perfil-usuario" class="label text-xs font-semibold uppercase tracking-wide text-slate-600">
                Nombre de usuario <span class="text-rose-500">*</span>
              </label>
              <input
                id="perfil-usuario"
                v-model="form.nombre_de_usuario"
                type="text"
                class="input mt-1.5 rounded-xl"
                autocomplete="username"
                minlength="3"
                maxlength="50"
                required
              />
              <p class="mt-1 text-[11px] text-slate-400">
                Entre 3 y 50 caracteres (letras, números, puntos, guiones y guiones bajos).
              </p>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-slate-50/60 p-5">
              <div class="flex items-center gap-2">
                <svg class="h-4 w-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                </svg>
                <h3 class="text-sm font-semibold text-slate-800">Cambiar contraseña</h3>
              </div>
              <p class="mt-1 text-xs text-slate-500">
                Déjalo en blanco si no deseas cambiar tu contraseña actual.
              </p>

              <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                  <label for="perfil-password" class="label text-xs font-medium text-slate-600">
                    Nueva contraseña
                  </label>
                  <input
                    id="perfil-password"
                    v-model="form.password"
                    type="password"
                    class="input mt-1 rounded-xl"
                    autocomplete="new-password"
                    placeholder="Mínimo 6 caracteres"
                  />
                </div>

                <div>
                  <label for="perfil-confirmar" class="label text-xs font-medium text-slate-600">
                    Confirmar contraseña
                  </label>
                  <input
                    id="perfil-confirmar"
                    v-model="form.confirmar"
                    type="password"
                    class="input mt-1 rounded-xl"
                    autocomplete="new-password"
                    placeholder="Repite la contraseña"
                  />
                </div>
              </div>
            </div>

            <div class="flex justify-end border-t border-slate-100 pt-5">
              <button
                type="submit"
                class="btn btn-primary inline-flex items-center gap-2 rounded-xl px-5 py-2.5 shadow-md shadow-indigo-600/20"
                :disabled="guardando"
              >
                <svg v-if="guardando" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z" />
                </svg>
                {{ guardando ? 'Guardando…' : 'Guardar cambios' }}
              </button>
            </div>
          </form>
        </div>
      </section>
    </div>
  </div>
</template>
