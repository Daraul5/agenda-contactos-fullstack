import { apiRequest } from '../config/api'
import { useAuthStore } from '../stores/auth'
import router from '../router'

/**
 * Si la API responde 401 se limpia la sesión y se redirige al login.
 * Cualquier otro error se vuelve a lanzar para que la vista lo muestre.
 */
export function manejarErrorAutenticacion(error) {
  if (error?.status === 401) {
    const auth = useAuthStore()
    auth.clearAuth()

    if (router.currentRoute.value.name !== 'login') {
      router.push({ name: 'login', query: { expired: '1' } })
    }
  }

  throw error
}

export async function registrar(formData) {
  return apiRequest('/auth/registrar.php', {
    method: 'POST',
    body: formData,
    isFormData: true,
  })
}

export async function iniciarSesion(credenciales) {
  return apiRequest('/auth/login.php', {
    method: 'POST',
    body: credenciales,
  })
}

export async function obtenerPerfil() {
  const auth = useAuthStore()

  try {
    return await apiRequest('/auth/perfil.php', { token: auth.token })
  } catch (error) {
    return manejarErrorAutenticacion(error)
  }
}

export async function actualizarPerfil(formData) {
  const auth = useAuthStore()

  try {
    return await apiRequest('/auth/editar.php', {
      method: 'POST',
      body: formData,
      isFormData: true,
      token: auth.token,
    })
  } catch (error) {
    return manejarErrorAutenticacion(error)
  }
}

export async function cerrarSesion() {
  const auth = useAuthStore()

  try {
    await apiRequest('/auth/logout.php', {
      method: 'POST',
      body: {},
      token: auth.token,
    })
  } catch {
    // Aunque el servidor falle, la sesión local debe cerrarse igualmente.
  } finally {
    auth.clearAuth()
  }
}
