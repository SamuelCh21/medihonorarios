<script setup>
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import { mensajeError, erroresPorCampo } from '../../errores'
import { confirmar, avisar } from '../../avisos'
import { dinero } from '../../formato'
import Icono from '../Icono.vue'
import Campo from '../Campo.vue'

const reglas = ref([])
const editandoId = ref(null)
const form = ref({ tipo_vinculacion: 'externo', umbral: '', porcentaje: '' })
const error = ref('')
const errores = ref({})
const pestana = ref('externo') // qué tabla se ve: externos o planta

// solo las reglas del tipo de la pestaña abierta
const visibles = computed(() => reglas.value.filter((r) => r.tipo_vinculacion === pestana.value))

async function cargar() {
  const res = await axios.get('/api/reglas-honorarios')
  reglas.value = res.data
}

// al cambiar de pestaña, la regla nueva se crea para ese tipo
function cambiarPestana(tipo) {
  pestana.value = tipo
  if (!editandoId.value) form.value.tipo_vinculacion = tipo
}

function limpiar() {
  editandoId.value = null
  form.value = { tipo_vinculacion: pestana.value, umbral: '', porcentaje: '' }
  error.value = ''
  errores.value = {}
}

async function guardar() {
  try {
    if (editandoId.value) {
      await axios.put('/api/reglas-honorarios/' + editandoId.value, form.value)
    } else {
      await axios.post('/api/reglas-honorarios', form.value)
    }
    avisar(editandoId.value ? 'Cambios guardados' : 'Regla guardada')
    pestana.value = form.value.tipo_vinculacion // mostrar la tabla donde quedó la regla
    limpiar()
    cargar()
  } catch (e) {
    errores.value = erroresPorCampo(e)
    error.value = Object.keys(errores.value).length ? '' : mensajeError(e)
  }
}

function editar(r) {
  editandoId.value = r.id
  form.value = { tipo_vinculacion: r.tipo_vinculacion, umbral: r.umbral, porcentaje: r.porcentaje }
  error.value = ''
  errores.value = {}
}

async function eliminar(r) {
  if (!(await confirmar('¿Eliminar la regla de ' + dinero(r.umbral) + ' (' + r.tipo_vinculacion + ')?'))) return
  error.value = ''
  try {
    await axios.delete('/api/reglas-honorarios/' + r.id)
    avisar('Regla eliminada')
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
      <h3>{{ editandoId ? 'Editar regla' : 'Nueva regla' }}</h3>
    </div>
    <form @submit.prevent="guardar">
      <div class="form-grid">
        <Campo etiqueta="Para" :error="errores.tipo_vinculacion">
          <div class="segmentado">
            <button type="button" :class="{ activo: form.tipo_vinculacion === 'externo' }" @click="form.tipo_vinculacion = 'externo'">Externos</button>
            <button type="button" :class="{ activo: form.tipo_vinculacion === 'planta' }" @click="form.tipo_vinculacion = 'planta'">Planta</button>
          </div>
        </Campo>
        <Campo etiqueta="Desde un monto de" :error="errores.umbral">
          <div class="prefijo"><span>$</span><input v-model="form.umbral" type="number" step="0.01" placeholder="0.00" /></div>
        </Campo>
        <Campo etiqueta="El médico recibe" :error="errores.porcentaje">
          <div class="sufijo"><input v-model="form.porcentaje" type="number" step="0.01" placeholder="0" /><span>%</span></div>
        </Campo>
      </div>
      <div class="acciones-form">
        <button type="submit"><Icono nombre="check" />{{ editandoId ? 'Actualizar' : 'Guardar regla' }}</button>
        <button v-if="editandoId" type="button" class="secundario" @click="limpiar">Cancelar</button>
      </div>
    </form>
    <p class="error">{{ error }}</p>
  </div>

  <div class="tarjeta">
    <div class="tarjeta-cab">
      <div class="icono-cab"><Icono nombre="porcentaje" /></div>
      <h3>Reglas de honorarios</h3>
    </div>
    <p class="nota">
      El porcentaje es lo que se lleva el médico de cada llamado. El de planta recibe menos porque ya tiene sueldo.
      Cada tipo siempre debe tener su regla de $0.
    </p>

    <div class="pestanas">
      <button :class="{ activo: pestana === 'externo' }" @click="cambiarPestana('externo')">Externos</button>
      <button :class="{ activo: pestana === 'planta' }" @click="cambiarPestana('planta')">Planta</button>
    </div>

    <div class="tabla-scroll">
      <table>
        <thead>
          <tr><th>Desde</th><th>Médico recibe</th><th></th></tr>
        </thead>
        <tbody>
          <tr v-for="r in visibles" :key="r.id">
            <td>{{ dinero(r.umbral) }}</td>
            <td>{{ r.porcentaje }}%</td>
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
