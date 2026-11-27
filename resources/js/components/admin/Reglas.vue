<script setup>
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import { mensajeError } from '../../errores'
import { dinero } from '../../formato'

const reglas = ref([])
const editandoId = ref(null)
const form = ref({ tipo_vinculacion: 'externo', umbral: '', porcentaje: '' })
const error = ref('')

// las reglas se muestran en dos tablas, una por tipo
const externos = computed(() => reglas.value.filter((r) => r.tipo_vinculacion === 'externo'))
const planta = computed(() => reglas.value.filter((r) => r.tipo_vinculacion === 'planta'))

async function cargar() {
  const res = await axios.get('/api/reglas-honorarios')
  reglas.value = res.data
}

function limpiar() {
  editandoId.value = null
  form.value = { tipo_vinculacion: 'externo', umbral: '', porcentaje: '' }
  error.value = ''
}

async function guardar() {
  try {
    if (editandoId.value) {
      await axios.put('/api/reglas-honorarios/' + editandoId.value, form.value)
    } else {
      await axios.post('/api/reglas-honorarios', form.value)
    }
    limpiar()
    cargar()
  } catch (e) {
    error.value = mensajeError(e)
  }
}

function editar(r) {
  editandoId.value = r.id
  form.value = { tipo_vinculacion: r.tipo_vinculacion, umbral: r.umbral, porcentaje: r.porcentaje }
  error.value = ''
}

async function eliminar(r) {
  if (!confirm('¿Eliminar la regla de ' + dinero(r.umbral) + ' (' + r.tipo_vinculacion + ')?')) return
  error.value = ''
  try {
    await axios.delete('/api/reglas-honorarios/' + r.id)
    cargar()
  } catch (e) {
    error.value = mensajeError(e)
  }
}

onMounted(cargar)
</script>

<template>
  <div class="tarjeta">
    <h3>{{ editandoId ? 'Editar regla' : 'Nueva regla' }}</h3>
    <form class="formulario" @submit.prevent="guardar">
      <select v-model="form.tipo_vinculacion">
        <option value="externo">Para externos</option>
        <option value="planta">Para planta</option>
      </select>
      <input v-model="form.umbral" type="number" step="0.01" placeholder="Umbral ($)" />
      <input v-model="form.porcentaje" type="number" step="0.01" placeholder="Porcentaje del médico (%)" />
      <button type="submit">{{ editandoId ? 'Actualizar' : 'Guardar' }}</button>
      <button v-if="editandoId" type="button" class="secundario" @click="limpiar">Cancelar</button>
    </form>
    <p class="error">{{ error }}</p>
  </div>

  <div class="tarjeta">
    <h3>Reglas de honorarios</h3>
    <p class="nota">
      El porcentaje es lo que se lleva el médico de cada llamado. El de planta recibe menos porque ya tiene sueldo.
      Cada tipo siempre debe tener su regla de $0.
    </p>
    <div class="dos-columnas">
      <div v-for="grupo in [{ titulo: 'Externos', lista: externos }, { titulo: 'Planta', lista: planta }]" :key="grupo.titulo">
        <h4>{{ grupo.titulo }}</h4>
        <table>
          <thead>
            <tr><th>Desde</th><th>Médico recibe</th><th></th></tr>
          </thead>
          <tbody>
            <tr v-for="r in grupo.lista" :key="r.id">
              <td>{{ dinero(r.umbral) }}</td>
              <td>{{ r.porcentaje }}%</td>
              <td>
                <button class="pequeno" @click="editar(r)">Editar</button>
                <button class="pequeno rojo" @click="eliminar(r)">Eliminar</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>
