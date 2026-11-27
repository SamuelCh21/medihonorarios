// muestra un número como dinero: 1234.5 -> "$1,234.50" y -50 -> "-$50.00"
export function dinero(valor) {
  const numero = Number(valor)
  const texto = Math.abs(numero).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
  return (numero < 0 ? '-$' : '$') + texto
}
