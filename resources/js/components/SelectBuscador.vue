<script setup>
import { ref, computed } from 'vue'
import Icono from './Icono.vue'
import { normalizar } from '../formato'

// dropdown con buscador. Se usa con v-model, igual que un <select>:
//   <SelectBuscador v-model="form.medico_id" :opciones="[{ valor: 1, texto: 'Lucía Andrade', detalle: 'Cardiología' }]" />
const props = defineProps({
  modelValue: [Number, String],
  opciones: { type: Array, default: () => [] },
  placeholder: { type: String, default: 'Escribe para buscar...' },
  disabled: Boolean,
})
const emit = defineEmits(['update:modelValue'])

const abierto = ref(false)
const busqueda = ref('')

// la opción escogida ahora (para mostrar su nombre en la caja)
const elegida = computed(() => props.opciones.find((o) => o.valor === props.modelValue))

// solo las opciones cuyo texto o detalle contienen lo que se escribió
const filtradas = computed(() =>
  props.opciones.filter((o) => normalizar(o.texto + ' ' + (o.detalle || '')).includes(normalizar(busqueda.value))),
)

function abrir() {
  if (props.disabled) return
  busqueda.value = ''
  abierto.value = true
}

function elegir(o) {
  emit('update:modelValue', o.valor)
  abierto.value = false
}

// "Lucía Andrade" -> "LA"
function iniciales(texto) {
  return texto.split(' ').map((p) => p[0]).slice(0, 2).join('').toUpperCase()
}
</script>

<template>
  <div class="combo">
    <div class="con-icono">
      <Icono nombre="lupa" />
      <!-- cerrado muestra lo escogido; abierto muestra lo que se va escribiendo -->
      <input
        :value="abierto ? busqueda : elegida ? elegida.texto : ''"
        :placeholder="elegida ? elegida.texto : placeholder"
        :disabled="disabled"
        @focus="abrir"
        @click="abrir"
        @input="busqueda = $event.target.value"
        @blur="abierto = false"
      />
    </div>
    <!-- mousedown.prevent: así el input no pierde el foco antes de escoger -->
    <div v-if="abierto" class="combo-panel">
      <div
        v-for="o in filtradas"
        :key="o.valor"
        :class="['combo-op', { elegida: o.valor === modelValue }]"
        @mousedown.prevent="elegir(o)"
      >
        <span class="avatar">{{ iniciales(o.texto) }}</span>
        <span>{{ o.texto }}<small v-if="o.detalle">{{ o.detalle }}</small></span>
      </div>
      <div v-if="filtradas.length === 0" class="combo-op nota">Sin resultados</div>
    </div>
  </div>
</template>
