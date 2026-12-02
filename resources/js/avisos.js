import { reactive } from 'vue'

// ===== ventana de confirmación (reemplaza al confirm() gris del navegador) =====
// App.vue dibuja la ventana una sola vez y cualquier pantalla la usa así:
//   if (!(await confirmar('¿Eliminar a Carlos?'))) return
export const confirmacion = reactive({
  abierta: false,
  titulo: '',
  texto: '',
  boton: '',
  peligro: true, // true = botón rojo (eliminar), false = botón normal
  responder: null, // función que "contesta" la promesa con true o false
})

export function confirmar(titulo, texto = 'Esta acción no se puede deshacer.', boton = 'Eliminar', peligro = true) {
  return new Promise((resolve) => {
    confirmacion.titulo = titulo
    confirmacion.texto = texto
    confirmacion.boton = boton
    confirmacion.peligro = peligro
    confirmacion.responder = resolve
    confirmacion.abierta = true
  })
}

// lo llaman los botones de la ventana: true = confirmó, false = canceló
export function responder(respuesta) {
  confirmacion.abierta = false
  confirmacion.responder(respuesta)
}

// ===== aviso flotante (abajo a la derecha, se va solo a los 3 segundos) =====
export const aviso = reactive({ visible: false, texto: '' })
let temporizador = null

export function avisar(texto) {
  aviso.texto = texto
  aviso.visible = true
  clearTimeout(temporizador)
  temporizador = setTimeout(() => (aviso.visible = false), 3000)
}
