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
    <!-- Panel de marca -->
    <aside
      class="relative hidden overflow-hidden bg-slate-950 p-12 text-white lg:flex lg:flex-col lg:justify-between"
    >
      <div
        class="pointer-events-none absolute -left-24 -top-24 h-80 w-80 rounded-full bg-indigo-600/30 blur-3xl"
      />
      <div
        class="pointer-events-none absolute -bottom-32 -right-20 h-96 w-96 rounded-full bg-violet-600/20 blur-3xl"
      />

      <div class="relative flex items-center gap-3">
        <span class="grid h-11 w-11 place-items-center rounded-2xl bg-indigo-600 shadow-lg">
          <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
          </svg>
        </span>
        <span class="text-lg font-bold tracking-tight">Agenda de Contactos</span>
      </div>

      <div class="relative max-w-md">
        <h2 class="text-4xl font-bold leading-tight tracking-tight">
          Crea tu cuenta y empieza a
          <span class="text-indigo-400">organizar tu mundo.</span>
        </h2>
        <p class="mt-5 text-base leading-relaxed text-slate-400">
          Cada cuenta tiene su propia agenda privada. Nadie más puede ver tus
          contactos, fotos ni notas.
        </p>

        <div class="mt-8 rounded-2xl border border-white/10 bg-white/5 p-5">
          <p class="text-sm font-medium text-white">Tu privacidad primero</p>
          <p class="mt-1.5 text-sm leading-relaxed text-slate-400">
            Las contraseñas se almacenan con hash y las peticiones se validan con
            un token de sesión.
          </p>
        </div>
      </div>

      <p class="relative text-xs text-slate-500">
        Vue 3 · PHP · MySQL — Proyecto Full Stack
      </p>
    </aside>

    <!-- Formulario -->
    <section class="flex items-center justify-center px-4 py-12 sm:px-8">
      <div class="w-full max-w-md">
        <div class="mb-8 flex items-center gap-3 lg:hidden">
          <span class="grid h-10 w-10 place-items-center rounded-xl bg-indigo-600 text-white shadow-sm">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
            </svg>
          </span>
          <span class="font-bold tracking-tight text-slate-900">Agenda de Contactos</span>
        </div>

        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Crear cuenta</h1>
        <p class="mt-2 text-sm text-slate-500">
          Completa los datos. La foto de perfil es opcional.
        </p>

        <div v-if="error" class="alert alert-error mt-6" role="alert">
          <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
          </svg>
          <span>{{ error }}</span>
        </div>

        <form class="mt-6 space-y-5" @submit.prevent="enviar">
          <div>
            <label for="nombre_de_usuario" class="label">Nombre de usuario</label>
            <input
              id="nombre_de_usuario"
              v-model="form.nombre_de_usuario"
              type="text"
              class="input"
              autocomplete="username"
              placeholder="tu_usuario"
              minlength="3"
              maxlength="50"
              required
            />
            <p class="mt-1.5 text-xs text-slate-500">
              Entre 3 y 50 caracteres. Letras, números, punto, guion y guion bajo.
            </p>
          </div>

          <div>
            <label for="password" class="label">Contraseña</label>
            <input
              id="password"
              v-model="form.password"
              type="password"
              class="input"
              autocomplete="new-password"
              placeholder="Mínimo 6 caracteres"
              minlength="6"
              required
            />
          </div>

          <div>
            <label for="confirmar" class="label">Confirmar contraseña</label>
            <input
              id="confirmar"
              v-model="form.confirmar"
              type="password"
              class="input"
              autocomplete="new-password"
              placeholder="Repite la contraseña"
              minlength="6"
              required
            />
          </div>

          <!-- Foto opcional -->
          <div>
            <span class="label">Foto de perfil <span class="font-normal text-slate-400">(opcional)</span></span>

            <div class="flex items-center gap-4">
              <div class="relative">
                <img
                  v-if="preview"
                  :src="preview"
                  alt="Vista previa de la foto"
                  class="h-16 w-16 rounded-full object-cover ring-2 ring-indigo-100"
                />
                <span
                  v-else
                  class="grid h-16 w-16 place-items-center rounded-full bg-slate-100 text-slate-400"
                >
                  <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" />
                  </svg>
                </span>

                <button
                  v-if="preview"
                  type="button"
                  class="absolute -right-1 -top-1 grid h-6 w-6 place-items-center rounded-full bg-slate-900 text-white shadow transition hover:bg-slate-700"
                  aria-label="Quitar foto"
                  @click="quitarFoto"
                >
                  <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                  </svg>
                </button>
              </div>

              <div>
                <input
                  ref="inputFoto"
                  type="file"
                  accept="image/jpeg,image/png,image/webp"
                  class="sr-only"
                  @change="seleccionarFoto"
                />
                <button type="button" class="btn btn-secondary px-3 py-2 text-xs" @click="inputFoto?.click()">
                  Elegir imagen
                </button>
                <p class="mt-1.5 text-xs text-slate-500">JPG, PNG o WEBP · máx. 5 MB</p>
              </div>
            </div>
          </div>

          <button type="submit" class="btn btn-primary w-full py-3" :disabled="cargando">
            <svg v-if="cargando" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z" />
            </svg>
            {{ cargando ? 'Creando cuenta…' : 'Crear cuenta' }}
          </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-500">
          ¿Ya tienes una cuenta?
          <RouterLink :to="{ name: 'login' }" class="font-semibold text-indigo-600 hover:text-indigo-700">
            Inicia sesión
          </RouterLink>
        </p>
      </div>
    </section>
  </div>
</template>
