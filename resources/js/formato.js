// muestra un número como dinero: 1234.5 -> "$1,234.50" y -50 -> "-$50.00"
export function dinero(valor) {
  const numero = Number(valor)
  const texto = Math.abs(numero).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
  return (numero < 0 ? '-$' : '$') + texto
}

// "Lucía Andrade" -> "LA" (para los círculos con iniciales)
export function iniciales(texto) {
  return String(texto).split(' ').map((p) => p[0]).slice(0, 2).join('').toUpperCase()
}

// para buscar sin importar tildes ni mayúsculas: "Parámetros" -> "parametros"
export function normalizar(texto) {
  return String(texto).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '')
}
