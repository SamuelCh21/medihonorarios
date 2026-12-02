<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import { mensajeError, erroresPorCampo } from '../../errores'
import { confirmar, avisar } from '../../avisos'
import { dinero } from '../../formato'
import Icono from '../Icono.vue'
import Campo from '../Campo.vue'

const especialidades = ref([])
const editandoId = ref(null)
const form = ref({ nombre: '', sueldo_planta: '' })
const error = ref('')
const errores = ref({})

async function cargar() {
  const res = await axios.get('/api/especialidades')
  especialidades.value = res.data
}

function limpiar() {
  editandoId.value = null
  form.value = { nombre: '', sueldo_planta: '' }
  error.value = ''
  errores.value = {}
}

async function guardar() {
  try {
    if (editandoId.value) {
      await axios.put('/api/especialidades/' + editandoId.value, form.value)
    } else {
      await axios.post('/api/especialidades', form.value)
    }
    avisar(editandoId.value ? 'Cambios guardados' : 'Especialidad guardada')
    limpiar()
    cargar()
  } catch (e) {
    errores.value = erroresPorCampo(e)
    error.value = Object.keys(errores.value).length ? '' : mensajeError(e)
  }
}

function editar(esp) {
  editandoId.value = esp.id
  form.value = { nombre: esp.nombre, sueldo_planta: esp.sueldo_planta }
  error.value = ''
  errores.value = {}
}

async function eliminar(esp) {
  if (!(await confirmar('¿Eliminar la especialidad ' + esp.nombre + '?'))) return
  error.value = ''
  try {
    await axios.delete('/api/especialidades/' + esp.id)
    avisar('Especialidad eliminada')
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
      <h3>{{ editandoId ? 'Editar especialidad' : 'Nueva especialidad' }}</h3>
    </div>
    <form @submit.prevent="guardar">
      <div class="form-grid">
        <Campo etiqueta="Nombre" :error="errores.nombre">
          <input v-model="form.nombre" placeholder="Ej: Cardiología" />
        </Campo>
        <Campo etiqueta="Sueldo mensual de planta" :error="errores.sueldo_planta">
          <div class="prefijo"><span>$</span><input v-model="form.sueldo_planta" type="number" step="0.01" placeholder="0.00" /></div>
        </Campo>
      </div>
      <div class="acciones-form">
        <button type="submit"><Icono nombre="check" />{{ editandoId ? 'Actualizar' : 'Guardar especialidad' }}</button>
        <button v-if="editandoId" type="button" class="secundario" @click="limpiar">Cancelar</button>
      </div>
    </form>
    <p class="error">{{ error }}</p>
  </div>

  <div class="tarjeta">
    <div class="tarjeta-cab">
      <div class="icono-cab"><Icono nombre="etiqueta" /></div>
      <h3>Especialidades</h3>
    </div>
    <p class="nota">El sueldo de planta es lo que costaría al mes un médico de planta de esa especialidad. Se usa para decidir contrataciones.</p>
    <div class="tabla-scroll">
      <table>
        <thead>
          <tr><th>Nombre</th><th>Sueldo de planta</th><th>Médicos de planta</th><th></th></tr>
        </thead>
        <tbody>
          <tr v-for="esp in especialidades" :key="esp.id">
            <td>{{ esp.nombre }}</td>
            <td>{{ dinero(esp.sueldo_planta) }}</td>
            <td>
              <span v-if="esp.medicos_planta === 0" class="etiqueta punto naranja">ninguno</span>
              <span v-else class="etiqueta punto verde">{{ esp.medicos_planta }}</span>
            </td>
            <td class="acciones-fila">
              <button class="btn-icono" title="Editar" @click="editar(esp)"><Icono nombre="lapiz" /></button>
              <button class="btn-icono peligro" title="Eliminar" @click="eliminar(esp)"><Icono nombre="basura" /></button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
