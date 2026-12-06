// Validaciones del lado del cliente (el Back-End vuelve a validar todo).

export const TIPOS_IMAGEN = ['image/jpeg', 'image/png', 'image/webp']
export const EXTENSIONES_IMAGEN = ['jpg', 'jpeg', 'png', 'webp']
export const MAX_IMAGEN_MB = 2

export function validarImagen(archivo, { obligatoria = false } = {}) {
  if (!archivo) return obligatoria ? 'La foto es obligatoria.' : ''
  const extension = archivo.name.split('.').pop().toLowerCase()
  if (!TIPOS_IMAGEN.includes(archivo.type) || !EXTENSIONES_IMAGEN.includes(extension)) {
    return 'Formato no permitido. Solo se aceptan imágenes JPG, PNG o WEBP.'
  }
  if (archivo.size > MAX_IMAGEN_MB * 1024 * 1024) {
    return `La imagen no debe superar ${MAX_IMAGEN_MB} MB.`
  }
  return ''
}

export function validarNombreUsuario(valor) {
  const v = valor.trim()
  if (!v) return 'El nombre de usuario es obligatorio.'
  if (v.length < 3 || v.length > 50) return 'Debe tener entre 3 y 50 caracteres.'
  if (!/^[\p{L}\p{N}_.\-@ ]+$/u.test(v)) return 'Solo letras, números, espacios y los caracteres _ . - @'
  return ''
}

export function validarPassword(valor, { opcional = false } = {}) {
  if (!valor) return opcional ? '' : 'La contraseña es obligatoria.'
  if (valor.length < 6) return 'La contraseña debe tener al menos 6 caracteres.'
  if (valor.length > 72) return 'La contraseña no puede tener más de 72 caracteres.'
  return ''
}

export function validarConfirmacion(password, confirmacion) {
  return password !== confirmacion ? 'Las contraseñas no coinciden.' : ''
}

export function validarRequerido(valor, campo, max = 100) {
  const v = String(valor ?? '').trim()
  if (!v) return `${campo} es obligatorio.`
  if (v.length > max) return `${campo} no puede tener más de ${max} caracteres.`
  return ''
}

export function validarLongitud(valor, campo, max) {
  return String(valor ?? '').trim().length > max ? `${campo} no puede tener más de ${max} caracteres.` : ''
}

export function validarTelefono(valor) {
  const v = String(valor ?? '').trim()
  if (!v) return 'El teléfono es obligatorio.'
  if (!/^[0-9+()\-\s]{7,20}$/.test(v)) return 'Entre 7 y 20 caracteres: solo números, espacios, +, - y paréntesis.'
  return ''
}

export function validarEmail(valor) {
  const v = String(valor ?? '').trim()
  if (!v) return ''
  if (v.length > 120) return 'El correo no puede tener más de 120 caracteres.'
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) return 'El correo electrónico no tiene un formato válido.'
  return ''
}
