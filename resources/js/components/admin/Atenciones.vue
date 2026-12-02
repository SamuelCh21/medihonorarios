<script setup>
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import { mensajeError, erroresPorCampo } from '../../errores'
import { confirmar, avisar } from '../../avisos'
import { dinero, iniciales } from '../../formato'
import Icono from '../Icono.vue'
import Campo from '../Campo.vue'
import SelectBuscador from '../SelectBuscador.vue'

const atenciones = ref([])
const especialidades = ref([])
const medicos = ref([]) // solo los médicos de la especialidad escogida
const especialidadId = ref('') // solo sirve para filtrar, no se guarda en la atención
const editandoId = ref(null)
const form = ref({ medico_id: '', fecha_atencion: '', servicio: '', monto_cobrado: '' })
const error = ref('')
const errores = ref({})

// opciones de los dropdowns con buscador
const opcionesEspecialidades = computed(() => especialidades.value.map((e) => ({ valor: e.id, texto: e.nombre })))
const opcionesMedicos = computed(() => medicos.value.map((m) => ({ valor: m.id, texto: m.nombre, detalle: m.tipo_vinculacion })))

async function cargar() {
  const [a, e] = await Promise.all([axios.get('/api/atenciones'), axios.get('/api/especialidades')])
  atenciones.value = a.data
  especialidades.value = e.data
}

// dropdown dependiente: los médicos se cargan según la especialidad
async function cargarMedicos() {
  if (!especialidadId.value) {
    medicos.value = []
    return
  }
  const res = await axios.get('/api/medicos', { params: { especialidad_id: especialidadId.value } })
  medicos.value = res.data
}

// al cambiar la especialidad se borra el médico escogido y se cargan los nuevos
async function cambiarEspecialidad(id) {
  especialidadId.value = id
  form.value.medico_id = ''
  await cargarMedicos()
}

function limpiar() {
  editandoId.value = null
  especialidadId.value = ''
  medicos.value = []
  form.value = { medico_id: '', fecha_atencion: '', servicio: '', monto_cobrado: '' }
  error.value = ''
  errores.value = {}
}

async function guardar() {
  try {
    if (editandoId.value) {
      await axios.put('/api/atenciones/' + editandoId.value, form.value)
    } else {
      await axios.post('/api/atenciones', form.value)
    }
    avisar(editandoId.value ? 'Cambios guardados' : 'Llamado registrado')
    limpiar()
    cargar()
  } catch (e) {
    errores.value = erroresPorCampo(e)
    error.value = Object.keys(errores.value).length ? '' : mensajeError(e)
  }
}

async function editar(a) {
  editandoId.value = a.id
  especialidadId.value = a.medico.especialidad_id
  await cargarMedicos() // primero llenamos los médicos y después escogemos el de la atención
  form.value = {
    medico_id: a.medico_id,
    fecha_atencion: a.fecha_atencion,
    servicio: a.servicio,
    monto_cobrado: a.monto_cobrado,
  }
  error.value = ''
  errores.value = {}
}

async function eliminar(a) {
  if (!(await confirmar('¿Eliminar este llamado?'))) return
  error.value = ''
  try {
    await axios.delete('/api/atenciones/' + a.id)
    avisar('Llamado eliminado')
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
      <h3>{{ editandoId ? 'Editar llamado' : 'Nuevo llamado del hospital' }}</h3>
    </div>
    <form @submit.prevent="guardar">
      <div class="form-grid">
        <Campo etiqueta="1. Especialidad">
          <SelectBuscador
            :model-value="especialidadId"
            :opciones="opcionesEspecialidades"
            placeholder="Busca la especialidad"
            @update:model-value="cambiarEspecialidad"
          />
        </Campo>
        <Campo etiqueta="2. Médico" :error="errores.medico_id">
          <SelectBuscador
            v-model="form.medico_id"
            :opciones="opcionesMedicos"
            :disabled="!especialidadId"
            :placeholder="especialidadId ? 'Busca el médico' : 'Primero escoge la especialidad'"
          />
        </Campo>
        <Campo etiqueta="Fecha" :error="errores.fecha_atencion">
          <input v-model="form.fecha_atencion" type="date" />
        </Campo>
        <Campo etiqueta="Servicio" :error="errores.servicio">
          <input v-model="form.servicio" placeholder="Ej: Consulta general" />
        </Campo>
        <Campo etiqueta="Monto cobrado" :error="errores.monto_cobrado">
          <div class="prefijo"><span>$</span><input v-model="form.monto_cobrado" type="number" step="0.01" placeholder="0.00" /></div>
        </Campo>
      </div>
      <div class="acciones-form">
        <button type="submit"><Icono nombre="check" />{{ editandoId ? 'Actualizar' : 'Registrar llamado' }}</button>
        <button v-if="editandoId" type="button" class="secundario" @click="limpiar">Cancelar</button>
      </div>
    </form>
    <p class="error">{{ error }}</p>
  </div>

  <div class="tarjeta">
    <div class="tarjeta-cab">
      <div class="icono-cab"><Icono nombre="telefono" /></div>
      <h3>Llamados del hospital</h3>
    </div>
    <p class="nota">Veces que el hospital llamó a un médico. Aquí nosotros le pagamos honorarios según las reglas de su tipo.</p>
    <div class="tabla-scroll">
      <table>
        <thead>
          <tr><th>Fecha</th><th>Médico</th><th>Servicio</th><th>Monto</th><th></th></tr>
        </thead>
        <tbody>
          <tr v-for="a in atenciones" :key="a.id">
            <td>{{ a.fecha_atencion }}</td>
            <td>
              <div class="persona">
                <span class="avatar">{{ iniciales(a.medico.nombre) }}</span>
                <div>{{ a.medico.nombre }}<small>{{ a.medico.especialidad.nombre }}</small></div>
              </div>
            </td>
            <td>{{ a.servicio }}</td>
            <td>{{ dinero(a.monto_cobrado) }}</td>
            <td class="acciones-fila">
              <button class="btn-icono" title="Editar" @click="editar(a)"><Icono nombre="lapiz" /></button>
              <button class="btn-icono peligro" title="Eliminar" @click="eliminar(a)"><Icono nombre="basura" /></button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
