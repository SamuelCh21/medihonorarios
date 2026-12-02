<script setup>
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import { mensajeError, erroresPorCampo } from '../../errores'
import { dinero, iniciales } from '../../formato'
import { confirmar, avisar } from '../../avisos'
import Icono from '../Icono.vue'
import Campo from '../Campo.vue'
import SelectBuscador from '../SelectBuscador.vue'

// solicitudes: los médicos externos vienen por su cuenta a rentar un recurso y nos pagan
const usos = ref([])
const medicos = ref([]) // solo externos, a los de planta no se les cobra
const recursos = ref([])
const editandoId = ref(null)
const form = ref({ medico_id: '', recurso_id: '', fecha_uso: '', horas: '' })
const error = ref('')
const errores = ref({})

// opciones para los dropdowns con buscador: { valor, texto, detalle }
const opcionesMedicos = computed(() =>
  medicos.value.map((m) => ({ valor: m.id, texto: m.nombre, detalle: m.especialidad?.nombre })),
)
const opcionesRecursos = computed(() =>
  recursos.value.map((r) => ({ valor: r.id, texto: r.nombre, detalle: dinero(r.tarifa_hora) + ' por hora' })),
)

async function cargar() {
  const [u, m, r] = await Promise.all([
    axios.get('/api/usos-recurso'),
    axios.get('/api/medicos', { params: { tipo_vinculacion: 'externo' } }),
    axios.get('/api/recursos'),
  ])
  usos.value = u.data
  medicos.value = m.data
  recursos.value = r.data
}

function limpiar() {
  editandoId.value = null
  form.value = { medico_id: '', recurso_id: '', fecha_uso: '', horas: '' }
  error.value = ''
  errores.value = {}
}

async function guardar() {
  try {
    let res
    if (editandoId.value) {
      res = await axios.put('/api/usos-recurso/' + editandoId.value, form.value)
    } else {
      res = await axios.post('/api/usos-recurso', form.value)
    }
    // el servidor calcula el precio con el descuento por fidelidad; lo mostramos para que se vea
    const s = res.data
    avisar(s.descuento > 0
      ? `${s.medico.nombre} tiene ${s.descuento}% de descuento por fidelidad: paga ${dinero(s.precio_final)} en vez de ${dinero(s.precio_base)}.`
      : `Solicitud registrada: ${s.medico.nombre} paga ${dinero(s.precio_final)}.`)
    limpiar()
    cargar()
  } catch (e) {
    errores.value = erroresPorCampo(e)
    error.value = Object.keys(errores.value).length ? '' : mensajeError(e)
  }
}

function editar(u) {
  editandoId.value = u.id
  form.value = { medico_id: u.medico_id, recurso_id: u.recurso_id, fecha_uso: u.fecha_uso, horas: u.horas }
  error.value = ''
  errores.value = {}
}

async function eliminar(u) {
  if (!(await confirmar('¿Eliminar esta solicitud?'))) return
  error.value = ''
  try {
    await axios.delete('/api/usos-recurso/' + u.id)
    avisar('Solicitud eliminada')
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
      <h3>{{ editandoId ? 'Editar solicitud' : 'Nueva solicitud de un médico' }}</h3>
    </div>
    <p class="nota">El médico viene por su cuenta y renta un recurso. Si renta seguido, el descuento se aplica solo.</p>
    <form @submit.prevent="guardar">
      <div class="form-grid">
        <Campo etiqueta="Médico (externo)" :error="errores.medico_id">
          <SelectBuscador v-model="form.medico_id" :opciones="opcionesMedicos" placeholder="Busca el médico" />
        </Campo>
        <Campo etiqueta="Recurso" :error="errores.recurso_id">
          <SelectBuscador v-model="form.recurso_id" :opciones="opcionesRecursos" placeholder="Busca el recurso" />
        </Campo>
        <Campo etiqueta="Fecha" :error="errores.fecha_uso">
          <input v-model="form.fecha_uso" type="date" />
        </Campo>
        <Campo etiqueta="Horas de uso" :error="errores.horas">
          <div class="sufijo"><input v-model="form.horas" type="number" step="0.25" placeholder="0" /><span>h</span></div>
        </Campo>
      </div>
      <div class="acciones-form">
        <button type="submit"><Icono nombre="check" />{{ editandoId ? 'Actualizar' : 'Registrar solicitud' }}</button>
        <button v-if="editandoId" type="button" class="secundario" @click="limpiar">Cancelar</button>
      </div>
    </form>
    <p class="error">{{ error }}</p>
  </div>

  <div class="tarjeta">
    <div class="tarjeta-cab">
      <div class="icono-cab"><Icono nombre="caja" /></div>
      <h3>Solicitudes de médicos</h3>
    </div>
    <div class="tabla-scroll">
      <table>
        <thead>
          <tr><th>Fecha</th><th>Médico</th><th>Recurso</th><th>Horas</th><th>Precio</th><th>Descuento</th><th>Paga</th><th></th></tr>
        </thead>
        <tbody>
          <tr v-for="u in usos" :key="u.id">
            <td>{{ u.fecha_uso }}</td>
            <td>
              <div class="persona">
                <span class="avatar">{{ iniciales(u.medico.nombre) }}</span>
                <div>{{ u.medico.nombre }}</div>
              </div>
            </td>
            <td>{{ u.recurso.nombre }}</td>
            <td>{{ u.horas }}</td>
            <td>{{ dinero(u.precio_base) }}</td>
            <td>
              <span v-if="u.descuento > 0" class="etiqueta punto verde">{{ u.descuento }}%</span>
              <span v-else class="nota">-</span>
            </td>
            <td><strong>{{ dinero(u.precio_final) }}</strong></td>
            <td class="acciones-fila">
              <button class="btn-icono" title="Editar" @click="editar(u)"><Icono nombre="lapiz" /></button>
              <button class="btn-icono peligro" title="Eliminar" @click="eliminar(u)"><Icono nombre="basura" /></button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
