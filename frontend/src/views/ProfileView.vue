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
    <div>
      <p class="text-sm font-semibold text-indigo-600">Tu cuenta</p>
      <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">Mi perfil</h1>
      <p class="mt-1 text-sm text-slate-500">
        Actualiza tu nombre de usuario, contraseña y foto de perfil.
      </p>
    </div>

    <!-- Cargando -->
    <div v-if="cargando" class="mt-8 grid animate-pulse gap-6 lg:grid-cols-[280px_1fr]">
      <div class="card flex flex-col items-center p-6">
        <div class="h-28 w-28 rounded-full bg-slate-200" />
        <div class="mt-4 h-4 w-32 rounded bg-slate-200" />
        <div class="mt-6 h-9 w-full rounded-lg bg-slate-100" />
      </div>
      <div class="card space-y-5 p-6">
        <div v-for="n in 3" :key="n" class="space-y-2">
          <div class="h-3 w-24 rounded bg-slate-200" />
          <div class="h-10 rounded-lg bg-slate-100" />
        </div>
      </div>
    </div>

    <!-- Error de carga -->
    <div v-else-if="errorCarga" class="mt-8">
      <div class="alert alert-error" role="alert">
        <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
        </svg>
        <div class="flex-1">
          <p>{{ errorCarga }}</p>
          <button type="button" class="mt-2 font-semibold underline" @click="cargar">
            Reintentar
          </button>
        </div>
      </div>
    </div>

    <!-- Contenido -->
    <div v-else class="mt-8 grid items-start gap-6 lg:grid-cols-[280px_1fr]">
      <!-- Tarjeta de identidad -->
      <section class="card flex flex-col items-center p-6 text-center">
        <div class="relative">
          <img
            v-if="fotoVisible"
            :src="fotoVisible"
            alt="Foto de perfil"
            class="h-28 w-28 rounded-full object-cover ring-4 ring-indigo-50"
            @error="fotoRota = true"
          />
          <span
            v-else
            class="grid h-28 w-28 place-items-center rounded-full bg-indigo-100 text-3xl font-bold text-indigo-600 ring-4 ring-indigo-50"
          >
            {{ iniciales }}
          </span>

          <button
            v-if="preview"
            type="button"
            class="absolute -right-1 -top-1 grid h-7 w-7 place-items-center rounded-full bg-slate-900 text-white shadow transition hover:bg-slate-700"
            aria-label="Quitar foto seleccionada"
            @click="quitarFoto"
          >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
            </svg>
          </button>
        </div>

        <p class="mt-4 truncate text-base font-semibold text-slate-900">
          {{ form.nombre_de_usuario || 'Usuario' }}
        </p>
        <p class="mt-0.5 text-xs text-slate-400">Cuenta personal</p>

        <input
          ref="inputFoto"
          type="file"
          accept="image/jpeg,image/png,image/webp"
          class="sr-only"
          @change="seleccionarFoto"
        />

        <button type="button" class="btn btn-secondary mt-5 w-full px-3 py-2 text-xs" @click="inputFoto?.click()">
          <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" />
          </svg>
          Cambiar foto
        </button>
        <p class="mt-2 text-xs text-slate-400">JPG, PNG o WEBP · máx. 5 MB</p>
      </section>

      <!-- Formulario -->
      <section class="card p-6">
        <div class="space-y-3">
          <div v-if="exito" class="alert alert-success" role="status">
            <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <span>{{ exito }}</span>
          </div>

          <div v-if="error" class="alert alert-error" role="alert">
            <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <span>{{ error }}</span>
          </div>
        </div>

        <form class="mt-6 space-y-5" @submit.prevent="guardar">
          <div>
            <label for="perfil-usuario" class="label">Nombre de usuario</label>
            <input
              id="perfil-usuario"
              v-model="form.nombre_de_usuario"
              type="text"
              class="input"
              autocomplete="username"
              minlength="3"
              maxlength="50"
              required
            />
          </div>

          <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
            <p class="text-sm font-medium text-slate-700">Cambiar contraseña</p>
            <p class="mt-0.5 text-xs text-slate-500">
              Déjalo en blanco si no deseas cambiarla.
            </p>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
              <div>
                <label for="perfil-password" class="label">Nueva contraseña</label>
                <input
                  id="perfil-password"
                  v-model="form.password"
                  type="password"
                  class="input"
                  autocomplete="new-password"
                  placeholder="Mínimo 6 caracteres"
                />
              </div>

              <div>
                <label for="perfil-confirmar" class="label">Confirmar contraseña</label>
                <input
                  id="perfil-confirmar"
                  v-model="form.confirmar"
                  type="password"
                  class="input"
                  autocomplete="new-password"
                  placeholder="Repite la contraseña"
                />
              </div>
            </div>
          </div>

          <div class="flex justify-end border-t border-slate-100 pt-5">
            <button type="submit" class="btn btn-primary" :disabled="guardando">
              <svg v-if="guardando" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z" />
              </svg>
              {{ guardando ? 'Guardando…' : 'Guardar cambios' }}
            </button>
          </div>
        </form>
      </section>
    </div>
  </div>
</template>
