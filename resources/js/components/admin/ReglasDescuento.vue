<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import { mensajeError } from '../../errores'

const reglas = ref([])
const editandoId = ref(null)
const form = ref({ rentas_minimas: '', porcentaje: '' })
const error = ref('')

async function cargar() {
  const res = await axios.get('/api/reglas-descuento')
  reglas.value = res.data
}

function limpiar() {
  editandoId.value = null
  form.value = { rentas_minimas: '', porcentaje: '' }
  error.value = ''
}

async function guardar() {
  try {
    if (editandoId.value) {
      await axios.put('/api/reglas-descuento/' + editandoId.value, form.value)
    } else {
      await axios.post('/api/reglas-descuento', form.value)
    }
    limpiar()
    cargar()
  } catch (e) {
    error.value = mensajeError(e)
  }
}

function editar(r) {
  editandoId.value = r.id
  form.value = { rentas_minimas: r.rentas_minimas, porcentaje: r.porcentaje }
  error.value = ''
}

async function eliminar(r) {
  if (!confirm('¿Eliminar el descuento de ' + r.rentas_minimas + ' rentas?')) return
  error.value = ''
  try {
    await axios.delete('/api/reglas-descuento/' + r.id)
    cargar()
  } catch (e) {
    error.value = mensajeError(e)
  }
}

onMounted(cargar)
</script>

<template>
  <div class="tarjeta">
    <h3>{{ editandoId ? 'Editar descuento' : 'Nuevo descuento' }}</h3>
    <form class="formulario" @submit.prevent="guardar">
      <input v-model="form.rentas_minimas" type="number" step="1" placeholder="Rentas en los últimos 30 días" />
      <input v-model="form.porcentaje" type="number" step="0.01" placeholder="Descuento (%)" />
      <button type="submit">{{ editandoId ? 'Actualizar' : 'Guardar' }}</button>
      <button v-if="editandoId" type="button" class="secundario" @click="limpiar">Cancelar</button>
    </form>
    <p class="error">{{ error }}</p>
  </div>

  <div class="tarjeta">
    <h3>Reglas de descuento por fidelidad</h3>
    <p class="nota">Si un médico ya rentó al menos esa cantidad de veces en los últimos 30 días, su siguiente renta tiene el descuento. Sin reglas, no hay descuentos.</p>
    <table>
      <thead>
        <tr><th>Rentas en 30 días</th><th>Descuento</th><th></th></tr>
      </thead>
      <tbody>
        <tr v-for="r in reglas" :key="r.id">
          <td>{{ r.rentas_minimas }} o más</td>
          <td>{{ r.porcentaje }}%</td>
          <td>
            <button class="pequeno" @click="editar(r)">Editar</button>
            <button class="pequeno rojo" @click="eliminar(r)">Eliminar</button>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
