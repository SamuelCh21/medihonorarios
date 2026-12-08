<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import { mensajeError, erroresPorCampo } from '../../errores'
import { confirmar, avisar } from '../../avisos'
import { dinero } from '../../formato'
import Icono from '../Icono.vue'
import Campo from '../Campo.vue'

const recursos = ref([])
const editandoId = ref(null)
const form = ref({ nombre: '', tarifa_hora: '', descripcion: '' })
const error = ref('')
const errores = ref({})

async function cargar() {
  const res = await axios.get('/api/recursos')
  recursos.value = res.data
}

function limpiar() {
  editandoId.value = null
  form.value = { nombre: '', tarifa_hora: '', descripcion: '' }
  error.value = ''
  errores.value = {}
}

async function guardar() {
  try {
    if (editandoId.value) {
      await axios.put('/api/recursos/' + editandoId.value, form.value)
    } else {
      await axios.post('/api/recursos', form.value)
    }
    avisar(editandoId.value ? 'Cambios guardados' : 'Recurso guardado')
    limpiar()
    cargar()
  } catch (e) {
    errores.value = erroresPorCampo(e)
    error.value = Object.keys(errores.value).length ? '' : mensajeError(e)
  }
}

function editar(r) {
  editandoId.value = r.id
  form.value = { nombre: r.nombre, tarifa_hora: r.tarifa_hora, descripcion: r.descripcion }
  error.value = ''
  errores.value = {}
}

async function eliminar(r) {
  if (!(await confirmar('¿Eliminar el recurso ' + r.nombre + '?'))) return
  error.value = ''
  try {
    await axios.delete('/api/recursos/' + r.id)
    avisar('Recurso eliminado')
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
      <h3>{{ editandoId ? 'Editar recurso' : 'Nuevo recurso' }}</h3>
    </div>
    <form @submit.prevent="guardar">
      <div class="form-grid">
        <Campo etiqueta="Nombre" :error="errores.nombre">
          <input v-model="form.nombre" placeholder="Ej: Quirófano" />
        </Campo>
        <Campo etiqueta="Tarifa por hora" :error="errores.tarifa_hora">
          <div class="prefijo"><span>$</span><input v-model="form.tarifa_hora" type="number" step="0.01" placeholder="0.00" /></div>
        </Campo>
        <Campo etiqueta="Descripción" :error="errores.descripcion">
          <input v-model="form.descripcion" placeholder="Ej: Sala de operaciones" />
        </Campo>
      </div>
      <div class="acciones-form">
        <button type="submit"><Icono nombre="check" />{{ editandoId ? 'Actualizar' : 'Guardar recurso' }}</button>
        <button v-if="editandoId" type="button" class="secundario" @click="limpiar">Cancelar</button>
      </div>
    </form>
    <p class="error">{{ error }}</p>
  </div>

  <div class="tarjeta">
    <div class="tarjeta-cab">
      <div class="icono-cab"><Icono nombre="quirofano" /></div>
      <h3>Recursos de la clínica</h3>
    </div>
    <div class="tabla-scroll">
      <table>
        <thead>
          <tr><th>Nombre</th><th>Tarifa por hora</th><th>Descripción</th><th></th></tr>
        </thead>
        <tbody>
          <tr v-for="r in recursos" :key="r.id">
            <td>{{ r.nombre }}</td>
            <td>{{ dinero(r.tarifa_hora) }}</td>
            <td>{{ r.descripcion }}</td>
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
