<script setup>
import { onUnmounted, reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { getErrorMessage } from '../config/api'
import { registrar } from '../services/authService'

const router = useRouter()

const form = reactive({
  nombre_de_usuario: '',
  password: '',
  confirmar: '',
})

const inputFoto = ref(null)
const archivoFoto = ref(null)
const preview = ref('')
const error = ref('')
const cargando = ref(false)

const TIPOS_PERMITIDOS = ['image/jpeg', 'image/png', 'image/webp']
const EXTENSIONES_PERMITIDAS = ['jpg', 'jpeg', 'png', 'webp']
const TAMANO_MAXIMO = 5 * 1024 * 1024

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

async function enviar() {
  error.value = ''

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

  if (form.password.length < 6) {
    error.value = 'La contraseña debe tener al menos 6 caracteres.'
    return
  }

  if (form.password !== form.confirmar) {
    error.value = 'Las contraseñas no coinciden.'
    return
  }

  const datos = new FormData()
  datos.append('nombre_de_usuario', nombre)
  datos.append('password', form.password)

  if (archivoFoto.value) {
    datos.append('foto', archivoFoto.value)
  }

  cargando.value = true

  try {
    await registrar(datos)
    await router.push({ name: 'login', query: { registered: '1' } })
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
      <!-- Luces ambientales -->
      <div
        class="pointer-events-none absolute -left-20 -top-20 h-96 w-96 rounded-full bg-indigo-500/20 blur-3xl"
      />
      <div
        class="pointer-events-none absolute -bottom-24 -right-20 h-96 w-96 rounded-full bg-violet-600/25 blur-3xl"
      />

      <div class="relative flex items-center gap-3">
        <span class="grid h-11 w-11 place-items-center rounded-2xl bg-gradient-to-tr from-indigo-500 to-sky-400 text-white shadow-lg shadow-indigo-500/30">
          <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
          </svg>
        </span>
        <span class="text-xl font-bold tracking-tight">Agenda<span class="text-indigo-400">.</span></span>
      </div>

      <div class="relative max-w-md">
        <span class="inline-flex items-center gap-2 rounded-full border border-indigo-400/30 bg-indigo-500/10 px-3 py-1 text-xs font-semibold text-indigo-300">
          <span class="h-1.5 w-1.5 rounded-full bg-emerald-400" />
          Registro Rápido y Gratuito
        </span>

        <h2 class="mt-4 text-4xl font-extrabold leading-tight tracking-tight sm:text-5xl">
          Crea tu cuenta y empieza a
          <span class="bg-gradient-to-r from-indigo-300 via-sky-300 to-indigo-200 bg-clip-text text-transparent">
            organizar tu mundo.
          </span>
        </h2>
        <p class="mt-5 text-base leading-relaxed text-slate-300">
          Cada cuenta dispone de su propia base privada. Nadie más puede visualizar o modificar tus fichas ni notas.
        </p>

        <div class="mt-8 rounded-2xl border border-white/10 bg-white/5 p-5 backdrop-blur-xs">
          <div class="flex items-center gap-3">
            <span class="grid h-8 w-8 place-items-center rounded-xl bg-emerald-500/20 text-emerald-300">
              <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
              </svg>
            </span>
            <p class="text-sm font-semibold text-white">Privacidad y seguridad garantizada</p>
          </div>
          <p class="mt-2 text-xs leading-relaxed text-slate-300">
            Contraseñas cifradas mediante algoritmos robustos (password_hash) y autenticación protegida vía Bearer token de 256 bits.
          </p>
        </div>
      </div>

      <p class="relative text-xs text-slate-400">
        Vue 3 · PHP · MySQL — Proyecto Full Stack
      </p>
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
            Crear cuenta
          </h1>
          <p class="mt-2 text-sm text-slate-500">
            Regístrate para comenzar a usar tu agenda.
          </p>

          <div v-if="error" class="alert alert-error mt-6 rounded-xl" role="alert">
            <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <span>{{ error }}</span>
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
                minlength="3"
                maxlength="50"
                required
              />
              <p class="mt-1 text-[11px] text-slate-400">
                Entre 3 y 50 caracteres (letras, números, puntos y guiones).
              </p>
            </div>

            <div>
              <label for="password" class="label text-xs font-semibold uppercase tracking-wide text-slate-600">
                Contraseña
              </label>
              <input
                id="password"
                v-model="form.password"
                type="password"
                class="input mt-1.5 rounded-xl"
                autocomplete="new-password"
                placeholder="Mínimo 6 caracteres"
                minlength="6"
                required
              />
            </div>

            <div>
              <label for="confirmar" class="label text-xs font-semibold uppercase tracking-wide text-slate-600">
                Confirmar contraseña
              </label>
              <input
                id="confirmar"
                v-model="form.confirmar"
                type="password"
                class="input mt-1.5 rounded-xl"
                autocomplete="new-password"
                placeholder="Repite la contraseña"
                minlength="6"
                required
              />
            </div>

            <!-- Foto opcional -->
            <div class="rounded-2xl border border-slate-200/80 bg-slate-50/60 p-4">
              <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-600">
                  Foto de perfil
                </span>
                <span class="rounded-full bg-slate-200/60 px-2 py-0.5 text-[10px] font-medium text-slate-600">
                  Opcional
                </span>
              </div>

              <div class="mt-3 flex items-center gap-4">
                <div class="relative">
                  <img
                    v-if="preview"
                    :src="preview"
                    alt="Vista previa de la foto"
                    class="h-16 w-16 rounded-2xl object-cover ring-2 ring-indigo-500/20"
                  />
                  <span
                    v-else
                    class="grid h-16 w-16 place-items-center rounded-2xl bg-white text-slate-400 shadow-xs ring-1 ring-slate-200"
                  >
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
                      <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" />
                    </svg>
                  </span>

                  <button
                    v-if="preview"
                    type="button"
                    class="absolute -right-1 -top-1 grid h-5 w-5 place-items-center rounded-full bg-slate-900 text-white shadow transition hover:bg-slate-700"
                    aria-label="Quitar foto"
                    @click="quitarFoto"
                  >
                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                  </button>
                </div>

                <div class="flex-1">
                  <input
                    ref="inputFoto"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    class="sr-only"
                    @change="seleccionarFoto"
                  />
                  <button
                    type="button"
                    class="btn btn-secondary rounded-xl px-3 py-1.5 text-xs font-semibold shadow-xs"
                    @click="inputFoto?.click()"
                  >
                    {{ preview ? 'Cambiar imagen' : 'Seleccionar imagen' }}
                  </button>
                  <p class="mt-1 text-[11px] text-slate-400">JPG, PNG o WEBP (máx. 5 MB)</p>
                </div>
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
              {{ cargando ? 'Creando cuenta…' : 'Crear cuenta' }}
            </button>
          </form>

          <p class="mt-6 text-center text-sm text-slate-500">
            ¿Ya tienes una cuenta?
            <RouterLink :to="{ name: 'login' }" class="font-semibold text-indigo-600 transition hover:text-indigo-700">
              Inicia sesión
            </RouterLink>
          </p>
        </div>
      </div>
    </section>
  </div>
</template>
