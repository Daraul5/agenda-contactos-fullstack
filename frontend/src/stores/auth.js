import { defineStore } from 'pinia'

const TOKEN_KEY = 'agenda_contactos_token'
const USUARIO_KEY = 'agenda_contactos_usuario'

function leerToken() {
  try {
    return localStorage.getItem(TOKEN_KEY) || null
  } catch {
    return null
  }
}

function leerUsuario() {
  try {
    const crudo = localStorage.getItem(USUARIO_KEY)
    return crudo ? JSON.parse(crudo) : null
  } catch {
    return null
  }
}

function guardar(token, usuario) {
  try {
    if (token) {
      localStorage.setItem(TOKEN_KEY, token)
    } else {
      localStorage.removeItem(TOKEN_KEY)
    }

    if (usuario) {
      localStorage.setItem(USUARIO_KEY, JSON.stringify(usuario))
    } else {
      localStorage.removeItem(USUARIO_KEY)
    }
  } catch {
    // localStorage puede estar bloqueado (modo privado); la sesión sigue en memoria.
  }
}

export const useAuthStore = defineStore('auth', {
  state: () => ({
    token: leerToken(),
    usuario: leerUsuario(),
  }),

  getters: {
    isAuthenticated: (state) => Boolean(state.token),
    nombreUsuario: (state) => state.usuario?.nombre_de_usuario || '',
    fotoUsuario: (state) => state.usuario?.foto || null,
  },

  actions: {
    setAuth(token, usuario) {
      this.token = token || null
      this.usuario = usuario || null
      guardar(this.token, this.usuario)
    },

    updateUser(usuario) {
      this.usuario = { ...(this.usuario || {}), ...(usuario || {}) }
      guardar(this.token, this.usuario)
    },

    clearAuth() {
      this.token = null
      this.usuario = null
      guardar(null, null)
    },
  },
})
