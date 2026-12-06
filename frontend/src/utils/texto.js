/**
 * El backend sanitiza los textos con htmlspecialchars() antes de guardarlos.
 * Para mostrarlos (y editarlos) sin entidades visibles, se decodifican aquí.
 * Vue vuelve a escapar el texto al renderizarlo, por lo que sigue siendo seguro.
 */
export function decodificarHtml(valor) {
  if (valor === null || valor === undefined) {
    return ''
  }

  return String(valor)
    .replace(/&lt;/g, '<')
    .replace(/&gt;/g, '>')
    .replace(/&quot;/g, '"')
    .replace(/&#0*39;/g, "'")
    .replace(/&#x0*27;/gi, "'")
    .replace(/&amp;/g, '&')
}

const CAMPOS_CONTACTO = [
  'nombre',
  'apellido',
  'telefono',
  'email',
  'direccion',
  'notas',
]

/**
 * Normaliza un texto para búsquedas: minúsculas, sin acentos y sin signos
 * ni espacios. Así "Raúl Vázquez", "raul vazquez" y "RAULVAZQUEZ" coinciden,
 * y los teléfonos se pueden buscar con o sin espacios/guiones.
 */
export function normalizarTexto(valor) {
  if (valor === null || valor === undefined) {
    return ''
  }

  return String(valor)
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .replace(/[^\p{L}\p{N}]+/gu, '')
}

/**
 * Devuelve una copia del contacto con los textos decodificados.
 */
export function decodificarContacto(contacto) {
  if (!contacto) {
    return contacto
  }

  const copia = { ...contacto }

  for (const campo of CAMPOS_CONTACTO) {
    if (copia[campo] !== null && copia[campo] !== undefined) {
      copia[campo] = decodificarHtml(copia[campo])
    }
  }

  return copia
}
