<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import { mensajeError } from '../../errores'

// los parámetros son una sola fila: solo se ven y se editan
const form = ref({ margen_ahorro: '', llamados_minimos_mes: '', meses_analisis: '' })
const error = ref('')
const exito = ref('')

async function cargar() {
  const res = await axios.get('/api/parametros')
  form.value = {
    margen_ahorro: res.data.margen_ahorro,
    llamados_minimos_mes: res.data.llamados_minimos_mes,
    meses_analisis: res.data.meses_analisis,
  }
}

async function guardar() {
  error.value = ''
  exito.value = ''
  try {
    await axios.put('/api/parametros', form.value)
    exito.value = 'Parámetros guardados. El análisis de contrataciones ya usa los nuevos valores.'
  } catch (e) {
    error.value = mensajeError(e)
  }
}

onMounted(cargar)
</script>

<template>
  <div class="tarjeta">
    <h3>Parámetros del análisis de contrataciones</h3>
    <form @submit.prevent="guardar">
      <p>
        <label>Ahorro mínimo para recomendar contratar (%)</label><br />
        <input v-model="form.margen_ahorro" type="number" step="0.01" />
      </p>
      <p>
        <label>Llamados mínimos al mes (para saber que viene seguido)</label><br />
        <input v-model="form.llamados_minimos_mes" type="number" step="1" />
      </p>
      <p>
        <label>Meses hacia atrás que se analizan</label><br />
        <input v-model="form.meses_analisis" type="number" step="1" />
      </p>
      <button type="submit">Guardar</button>
    </form>
    <p class="error">{{ error }}</p>
    <p class="exito">{{ exito }}</p>
  </div>
</template>
