<script setup>
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import { mensajeError, erroresPorCampo } from '../../errores'
import { confirmar, avisar } from '../../avisos'
import { iniciales } from '../../formato'
import Icono from '../Icono.vue'
import Campo from '../Campo.vue'
import SelectBuscador from '../SelectBuscador.vue'

const medicos = ref([])
const especialidades = ref([])
const usuariosMedico = ref([]) // solo los usuarios con rol médico
const editandoId = ref(null)
const form = ref({ nombre: '', cedula: '', especialidad_id: '', tipo_vinculacion: 'externo', user_id: '' })
const error = ref('') // errores generales (ej: no se puede eliminar)
const errores = ref({}) // errores de cada campo: { cedula: '...' }

// opciones de los dropdowns con buscador
const opcionesEspecialidades = computed(() => especialidades.value.map((e) => ({ valor: e.id, texto: e.nombre })))
const opcionesUsuarios = computed(() => [
  { valor: '', texto: 'Sin usuario', detalle: 'el médico no entra al sistema' },
  ...usuariosMedico.value.map((u) => ({ valor: u.id, texto: u.name, detalle: u.email })),
])

async function cargar() {
  const [m, e, u] = await Promise.all([
    axios.get('/api/medicos'),
    axios.get('/api/especialidades'),
    axios.get('/api/usuarios'),
  ])
  medicos.value = m.data
  especialidades.value = e.data
  usuariosMedico.value = u.data.filter((x) => x.role === 'medico')
}

function limpiar() {
  editandoId.value = null
  form.value = { nombre: '', cedula: '', especialidad_id: '', tipo_vinculacion: 'externo', user_id: '' }
  error.value = ''
  errores.value = {}
}

async function guardar() {
  // si no se escogió usuario mandamos null
  const datos = { ...form.value, user_id: form.value.user_id || null }
  try {
    if (editandoId.value) {
      await axios.put('/api/medicos/' + editandoId.value, datos)
    } else {
      await axios.post('/api/medicos', datos)
    }
    avisar(editandoId.value ? 'Cambios guardados' : 'Médico guardado')
    limpiar()
    cargar()
  } catch (e) {
    errores.value = erroresPorCampo(e)
    error.value = Object.keys(errores.value).length ? '' : mensajeError(e)
  }
}

function editar(m) {
  editandoId.value = m.id
  form.value = {
    nombre: m.nombre,
    cedula: m.cedula,
    especialidad_id: m.especialidad_id,
    tipo_vinculacion: m.tipo_vinculacion,
    user_id: m.user_id || '',
  }
  error.value = ''
  errores.value = {}
}

async function eliminar(m) {
  if (!(await confirmar('¿Eliminar a ' + m.nombre + '?'))) return
  error.value = ''
  try {
    await axios.delete('/api/medicos/' + m.id)
    avisar('Médico eliminado')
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
      <h3>{{ editandoId ? 'Editar médico' : 'Nuevo médico' }}</h3>
    </div>
    <form @submit.prevent="guardar">
      <div class="form-grid">
        <Campo etiqueta="Nombre" :error="errores.nombre">
          <input v-model="form.nombre" placeholder="Ej: Lucía Andrade" />
        </Campo>
        <Campo etiqueta="Cédula" :error="errores.cedula">
          <input v-model="form.cedula" placeholder="10 dígitos" maxlength="10" />
        </Campo>
        <Campo etiqueta="Especialidad" :error="errores.especialidad_id">
          <SelectBuscador v-model="form.especialidad_id" :opciones="opcionesEspecialidades" placeholder="Busca la especialidad" />
        </Campo>
        <Campo etiqueta="Vinculación" :error="errores.tipo_vinculacion">
          <div class="segmentado">
            <button type="button" :class="{ activo: form.tipo_vinculacion === 'externo' }" @click="form.tipo_vinculacion = 'externo'">Externo</button>
            <button type="button" :class="{ activo: form.tipo_vinculacion === 'planta' }" @click="form.tipo_vinculacion = 'planta'">Planta</button>
          </div>
        </Campo>
        <Campo etiqueta="Usuario para entrar al sistema" :error="errores.user_id">
          <SelectBuscador v-model="form.user_id" :opciones="opcionesUsuarios" placeholder="Busca un usuario médico" />
        </Campo>
      </div>
      <div class="acciones-form">
        <button type="submit"><Icono nombre="check" />{{ editandoId ? 'Actualizar' : 'Guardar médico' }}</button>
        <button v-if="editandoId" type="button" class="secundario" @click="limpiar">Cancelar</button>
      </div>
    </form>
    <p class="error">{{ error }}</p>
  </div>

  <div class="tarjeta">
    <div class="tarjeta-cab">
      <div class="icono-cab"><Icono nombre="usuario" /></div>
      <h3>Médicos</h3>
    </div>
    <div class="tabla-scroll">
      <table>
        <thead>
          <tr><th>Médico</th><th>Especialidad</th><th>Vinculación</th><th>Usuario</th><th></th></tr>
        </thead>
        <tbody>
          <tr v-for="m in medicos" :key="m.id">
            <td>
              <div class="persona">
                <span class="avatar">{{ iniciales(m.nombre) }}</span>
                <div>{{ m.nombre }}<small>{{ m.cedula }}</small></div>
              </div>
            </td>
            <td>{{ m.especialidad.nombre }}</td>
            <td>
              <span :class="['etiqueta', 'punto', m.tipo_vinculacion === 'planta' ? 'verde' : '']">{{ m.tipo_vinculacion }}</span>
            </td>
            <td>{{ m.user ? m.user.email : '-' }}</td>
            <td class="acciones-fila">
              <button class="btn-icono" title="Editar" @click="editar(m)"><Icono nombre="lapiz" /></button>
              <button class="btn-icono peligro" title="Eliminar" @click="eliminar(m)"><Icono nombre="basura" /></button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
