/**
 * Carga de configuración y cliente HTTP de la API.
 *
 * La URL del backend se lee siempre de ./config.json para que el frontend
 * pueda apuntar a cualquier backend sin recompilar (requisito de
 * interoperabilidad entre equipos).
 */

const CONFIG_URL = './config.json'

let configPromise = null

/**
 * Carga (y cachea durante la sesión) el contenido de config.json.
 * @returns {Promise<{ API_URL: string }>}
 */
export function loadConfig() {
  if (!configPromise) {
    configPromise = fetch(CONFIG_URL, { cache: 'no-store' })
      .then((respuesta) => {
        if (!respuesta.ok) {
          throw new Error(`No se pudo cargar config.json (HTTP ${respuesta.status})`)
        }
        return respuesta.json()
      })
      .then((config) => {
        if (!config || typeof config.API_URL !== 'string' || config.API_URL.trim() === '') {
          throw new Error('config.json no contiene un API_URL válido')
        }

        return {
          ...config,
          API_URL: config.API_URL.trim().replace(/\/+$/, ''),
        }
      })
      .catch((error) => {
        // Permite reintentar si la primera carga falló.
        configPromise = null
        throw error
      })
  }

  return configPromise
}

export async function getApiUrl() {
  const config = await loadConfig()
  return config.API_URL
}

export class ApiError extends Error {
  constructor(message, status = 0, payload = null) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.payload = payload
  }
}

/**
 * Realiza una petición a la API y normaliza la respuesta.
 *
 * @param {string} path Ruta relativa, por ejemplo "/auth/login.php"
 * @param {object} opciones
 * @param {string} [opciones.method]
 * @param {object|FormData|null} [opciones.body]
 * @param {string|null} [opciones.token]
 * @param {boolean} [opciones.isFormData]
 * @returns {Promise<object>}
 */
export async function apiRequest(
  path,
  { method = 'GET', body = null, token = null, isFormData = false } = {},
) {
  const baseUrl = await getApiUrl()

  const headers = { Accept: 'application/json' }

  if (token) {
    headers.Authorization = `Bearer ${token}`
  }

  let cuerpo = body

  if (body !== null && body !== undefined && !isFormData) {
    headers['Content-Type'] = 'application/json'
    cuerpo = JSON.stringify(body)
  }

  let respuesta

  try {
    respuesta = await fetch(`${baseUrl}${path}`, {
      method,
      headers,
      body: cuerpo,
    })
  } catch {
    throw new ApiError(
      'No se pudo conectar con el servidor. Revisa tu conexión y la URL de la API.',
      0,
    )
  }

  const texto = await respuesta.text()
  let datos = null

  if (texto) {
    try {
      datos = JSON.parse(texto)
    } catch {
      datos = null
    }
  }

  if (!respuesta.ok) {
    throw new ApiError(
      datos?.message || `Error del servidor (HTTP ${respuesta.status})`,
      respuesta.status,
      datos,
    )
  }

  if (datos === null) {
    throw new ApiError('El servidor devolvió una respuesta inválida', respuesta.status)
  }

  if (datos.success === false) {
    throw new ApiError(
      datos.message || 'La operación no se pudo completar',
      respuesta.status,
      datos,
    )
  }

  return datos
}

/**
 * Devuelve un mensaje legible para cualquier error.
 */
export function getErrorMessage(error) {
  if (error instanceof ApiError) {
    return error.message
  }

  if (error instanceof Error && error.message) {
    return error.message
  }

  return 'Ocurrió un error inesperado. Inténtalo de nuevo.'
}
