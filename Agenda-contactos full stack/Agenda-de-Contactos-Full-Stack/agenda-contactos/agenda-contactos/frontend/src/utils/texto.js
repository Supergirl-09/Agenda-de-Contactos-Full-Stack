/**
 * El Back-End guarda los textos escapados con htmlspecialchars()
 * (p. ej. "O&#039;Neil"). Aquí se decodifican para mostrarlos y editarlos
 * correctamente. Vue sigue escapando al renderizar con {{ }}, así que es seguro.
 */
export function decodificarHtml(valor) {
  if (valor === null || valor === undefined) return ''
  const texto = String(valor)
  if (!/&(#\d+|#x[0-9a-f]+|[a-z]+);/i.test(texto)) return texto
  const area = document.createElement('textarea')
  area.innerHTML = texto
  return area.value
}

export function nombreCompleto(contacto) {
  if (!contacto) return ''
  return [contacto.nombre, contacto.apellido].filter(Boolean).map(decodificarHtml).join(' ')
}

export function iniciales(texto) {
  return String(texto || '?')
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map((p) => p[0]?.toUpperCase() || '')
    .join('') || '?'
}
