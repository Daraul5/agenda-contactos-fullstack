import { apiRequest } from '../config/api'
import { useAuthStore } from '../stores/auth'
import { manejarErrorAutenticacion } from './authService'

async function peticionAutenticada(ejecutar) {
  const auth = useAuthStore()

  try {
    return await ejecutar(auth.token)
  } catch (error) {
    return manejarErrorAutenticacion(error)
  }
}

export function listarContactos() {
  return peticionAutenticada((token) =>
    apiRequest('/contactos/listar.php', { token }),
  )
}

export function obtenerContacto(id) {
  return peticionAutenticada((token) =>
    apiRequest(`/contactos/detalle.php?id=${encodeURIComponent(id)}`, { token }),
  )
}

export function crearContacto(formData) {
  return peticionAutenticada((token) =>
    apiRequest('/contactos/crear.php', {
      method: 'POST',
      body: formData,
      isFormData: true,
      token,
    }),
  )
}

export function actualizarContacto(formData) {
  return peticionAutenticada((token) =>
    apiRequest('/contactos/actualizar.php', {
      method: 'POST',
      body: formData,
      isFormData: true,
      token,
    }),
  )
}

export function eliminarContacto(id) {
  return peticionAutenticada((token) =>
    apiRequest('/contactos/eliminar.php', {
      method: 'POST',
      body: { id },
      token,
    }),
  )
}
