<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import { mensajeError, erroresPorCampo } from '../../errores'
import { avisar } from '../../avisos'
import Icono from '../Icono.vue'
import Campo from '../Campo.vue'

// los parámetros son una sola fila: solo se ven y se editan
const form = ref({ margen_ahorro: '', llamados_minimos_mes: '', meses_analisis: '' })
const error = ref('')
const errores = ref({})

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
  errores.value = {}
  try {
    await axios.put('/api/parametros', form.value)
    avisar('Parámetros guardados. El análisis de contrataciones ya usa los nuevos valores.')
  } catch (e) {
    errores.value = erroresPorCampo(e)
    error.value = Object.keys(errores.value).length ? '' : mensajeError(e)
  }
}

onMounted(cargar)
</script>

<template>
  <div class="tarjeta">
    <div class="tarjeta-cab">
      <div class="icono-cab"><Icono nombre="deslizadores" /></div>
      <h3>Parámetros del análisis de contrataciones</h3>
    </div>
    <p class="nota">Estos tres valores deciden cuándo se recomienda pasar a un médico externo a planta.</p>
    <form @submit.prevent="guardar">
      <div class="form-grid">
        <Campo etiqueta="Ahorro mínimo para recomendar contratar" :error="errores.margen_ahorro">
          <div class="sufijo"><input v-model="form.margen_ahorro" type="number" step="0.01" /><span>%</span></div>
        </Campo>
        <Campo etiqueta="Llamados mínimos al mes (viene seguido)" :error="errores.llamados_minimos_mes">
          <div class="sufijo"><input v-model="form.llamados_minimos_mes" type="number" step="1" /><span>llamados</span></div>
        </Campo>
        <Campo etiqueta="Meses hacia atrás que se analizan" :error="errores.meses_analisis">
          <div class="sufijo"><input v-model="form.meses_analisis" type="number" step="1" /><span>meses</span></div>
        </Campo>
      </div>
      <div class="acciones-form">
        <button type="submit"><Icono nombre="check" />Guardar parámetros</button>
      </div>
    </form>
    <p class="error">{{ error }}</p>
  </div>
</template>
