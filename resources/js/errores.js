// saca el primer mensaje de error que mande Laravel (validación 422 o mensaje simple 409/403)
export function mensajeError(e) {
  const datos = e.response?.data
  if (datos?.errors) {
    return Object.values(datos.errors)[0][0]
  }
  return datos?.message || datos?.error || 'Ocurrió un error'
}

// separa los errores de validación (422) por campo, para mostrar cada uno debajo de su input:
//   { errors: { cedula: ['La cédula no es válida.'] } }  ->  { cedula: 'La cédula no es válida.' }
export function erroresPorCampo(e) {
  const lista = e.response?.data?.errors || {}
  const resultado = {}
  for (const campo in lista) {
    resultado[campo] = lista[campo][0]
  }
  return resultado
}
