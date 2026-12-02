<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import { mensajeError, erroresPorCampo } from '../../errores'
import { confirmar, avisar } from '../../avisos'
import Icono from '../Icono.vue'
import Campo from '../Campo.vue'

const reglas = ref([])
const editandoId = ref(null)
const form = ref({ rentas_minimas: '', porcentaje: '' })
const error = ref('')
const errores = ref({})

async function cargar() {
  const res = await axios.get('/api/reglas-descuento')
  reglas.value = res.data
}

function limpiar() {
  editandoId.value = null
  form.value = { rentas_minimas: '', porcentaje: '' }
  error.value = ''
  errores.value = {}
}

async function guardar() {
  try {
    if (editandoId.value) {
      await axios.put('/api/reglas-descuento/' + editandoId.value, form.value)
    } else {
      await axios.post('/api/reglas-descuento', form.value)
    }
    avisar(editandoId.value ? 'Cambios guardados' : 'Descuento guardado')
    limpiar()
    cargar()
  } catch (e) {
    errores.value = erroresPorCampo(e)
    error.value = Object.keys(errores.value).length ? '' : mensajeError(e)
  }
}

function editar(r) {
  editandoId.value = r.id
  form.value = { rentas_minimas: r.rentas_minimas, porcentaje: r.porcentaje }
  error.value = ''
  errores.value = {}
}

async function eliminar(r) {
  if (!(await confirmar('¿Eliminar el descuento de ' + r.rentas_minimas + ' rentas?'))) return
  error.value = ''
  try {
    await axios.delete('/api/reglas-descuento/' + r.id)
    avisar('Descuento eliminado')
    cargar()
  } catch (e) {
    error.value = mensajeError(e)
  }
}

onMounted(cargar)
</script>

<template>
  <div class="tarjeta">
    <div class="tarjeta-cab">
      <div class="icono-cab"><Icono :nombre="editandoId ? 'lapiz' : 'mas'" /></div>
      <h3>{{ editandoId ? 'Editar descuento' : 'Nuevo descuento' }}</h3>
    </div>
    <form @submit.prevent="guardar">
      <div class="form-grid">
        <Campo etiqueta="Si rentó en los últimos 30 días al menos" :error="errores.rentas_minimas">
          <div class="sufijo"><input v-model="form.rentas_minimas" type="number" step="1" placeholder="0" /><span>rentas</span></div>
        </Campo>
        <Campo etiqueta="Su próxima renta tiene" :error="errores.porcentaje">
          <div class="sufijo"><input v-model="form.porcentaje" type="number" step="0.01" placeholder="0" /><span>% de descuento</span></div>
        </Campo>
      </div>
      <div class="acciones-form">
        <button type="submit"><Icono nombre="check" />{{ editandoId ? 'Actualizar' : 'Guardar descuento' }}</button>
        <button v-if="editandoId" type="button" class="secundario" @click="limpiar">Cancelar</button>
      </div>
    </form>
    <p class="error">{{ error }}</p>
  </div>

  <div class="tarjeta">
    <div class="tarjeta-cab">
      <div class="icono-cab"><Icono nombre="regalo" /></div>
      <h3>Reglas de descuento por fidelidad</h3>
    </div>
    <p class="nota">Si un médico ya rentó al menos esa cantidad de veces en los últimos 30 días, su siguiente renta tiene el descuento. Sin reglas, no hay descuentos.</p>
    <div class="tabla-scroll">
      <table>
        <thead>
          <tr><th>Rentas en 30 días</th><th>Descuento</th><th></th></tr>
        </thead>
        <tbody>
          <tr v-for="r in reglas" :key="r.id">
            <td>{{ r.rentas_minimas }} o más</td>
            <td><span class="etiqueta punto verde">{{ r.porcentaje }}%</span></td>
            <td class="acciones-fila">
              <button class="btn-icono" title="Editar" @click="editar(r)"><Icono nombre="lapiz" /></button>
              <button class="btn-icono peligro" title="Eliminar" @click="eliminar(r)"><Icono nombre="basura" /></button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
