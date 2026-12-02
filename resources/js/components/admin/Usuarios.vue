<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import { mensajeError, erroresPorCampo } from '../../errores'
import { confirmar, avisar } from '../../avisos'
import { iniciales } from '../../formato'
import Icono from '../Icono.vue'
import Campo from '../Campo.vue'

const usuarios = ref([])
const editandoId = ref(null)
const form = ref({ name: '', email: '', password: '', role: 'medico' })
const error = ref('')
const errores = ref({})

const roles = [
  { valor: 'admin', texto: 'Administrador' },
  { valor: 'gerencia', texto: 'Gerencia' },
  { valor: 'medico', texto: 'Médico' },
]

async function cargar() {
  const res = await axios.get('/api/usuarios')
  usuarios.value = res.data
}

function limpiar() {
  editandoId.value = null
  form.value = { name: '', email: '', password: '', role: 'medico' }
  error.value = ''
  errores.value = {}
}

async function guardar() {
  try {
    if (editandoId.value) {
      await axios.put('/api/usuarios/' + editandoId.value, form.value)
    } else {
      await axios.post('/api/usuarios', form.value)
    }
    avisar(editandoId.value ? 'Cambios guardados' : 'Usuario guardado')
    limpiar()
    cargar()
  } catch (e) {
    errores.value = erroresPorCampo(e)
    error.value = Object.keys(errores.value).length ? '' : mensajeError(e)
  }
}

function editar(u) {
  editandoId.value = u.id
  // la contraseña se deja vacía: si no se escribe nada, se mantiene la anterior
  form.value = { name: u.name, email: u.email, password: '', role: u.role }
  error.value = ''
  errores.value = {}
}

async function eliminar(u) {
  if (!(await confirmar('¿Eliminar a ' + u.name + '?'))) return
  error.value = ''
  try {
    await axios.delete('/api/usuarios/' + u.id)
    avisar('Usuario eliminado')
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
      <h3>{{ editandoId ? 'Editar usuario' : 'Nuevo usuario' }}</h3>
    </div>
    <form @submit.prevent="guardar">
      <div class="form-grid">
        <Campo etiqueta="Nombre" :error="errores.name">
          <input v-model="form.name" placeholder="Ej: Carlos Mena" />
        </Campo>
        <Campo etiqueta="Correo" :error="errores.email">
          <div class="con-icono"><Icono nombre="correo" /><input v-model="form.email" placeholder="correo@clinica.com" /></div>
        </Campo>
        <Campo :etiqueta="editandoId ? 'Contraseña (vacía = no cambiar)' : 'Contraseña'" :error="errores.password">
          <div class="con-icono"><Icono nombre="candado" /><input v-model="form.password" type="password" placeholder="••••" /></div>
        </Campo>
        <Campo etiqueta="Rol" :error="errores.role">
          <div class="segmentado">
            <button v-for="r in roles" :key="r.valor" type="button" :class="{ activo: form.role === r.valor }" @click="form.role = r.valor">
              {{ r.texto }}
            </button>
          </div>
        </Campo>
      </div>
      <div class="acciones-form">
        <button type="submit"><Icono nombre="check" />{{ editandoId ? 'Actualizar' : 'Guardar usuario' }}</button>
        <button v-if="editandoId" type="button" class="secundario" @click="limpiar">Cancelar</button>
      </div>
    </form>
    <p class="error">{{ error }}</p>
  </div>

  <div class="tarjeta">
    <div class="tarjeta-cab">
      <div class="icono-cab"><Icono nombre="usuarios" /></div>
      <h3>Usuarios</h3>
    </div>
    <div class="tabla-scroll">
      <table>
        <thead>
          <tr><th>Usuario</th><th>Rol</th><th></th></tr>
        </thead>
        <tbody>
          <tr v-for="u in usuarios" :key="u.id">
            <td>
              <div class="persona">
                <span class="avatar">{{ iniciales(u.name) }}</span>
                <div>{{ u.name }}<small>{{ u.email }}</small></div>
              </div>
            </td>
            <td><span class="etiqueta">{{ roles.find((r) => r.valor === u.role)?.texto || u.role }}</span></td>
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
