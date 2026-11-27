<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import Login from './components/Login.vue'
import Contrataciones from './components/core/Contrataciones.vue'
import Fidelidad from './components/core/Fidelidad.vue'
import Atenciones from './components/admin/Atenciones.vue'
import UsosRecurso from './components/admin/UsosRecurso.vue'
import Usuarios from './components/admin/Usuarios.vue'
import Medicos from './components/admin/Medicos.vue'
import Especialidades from './components/admin/Especialidades.vue'
import Reglas from './components/admin/Reglas.vue'
import ReglasDescuento from './components/admin/ReglasDescuento.vue'
import Recursos from './components/admin/Recursos.vue'
import Parametros from './components/admin/Parametros.vue'

const logueado = ref(false)
const role = ref('')
const nombre = ref('')
const cargando = ref(true)

// pestañas del administrador, agrupadas: decisiones (el core), registro del día a día y configuración
const grupos = [
  {
    titulo: 'Decisiones',
    pestanas: [
      { id: 'contrataciones', texto: 'Contrataciones', componente: Contrataciones },
      { id: 'fidelidad', texto: 'Fidelidad', componente: Fidelidad },
    ],
  },
  {
    titulo: 'Registro',
    pestanas: [
      { id: 'llamados', texto: 'Llamados del hospital', componente: Atenciones },
      { id: 'solicitudes', texto: 'Solicitudes de médicos', componente: UsosRecurso },
    ],
  },
  {
    titulo: 'Configuración',
    pestanas: [
      { id: 'medicos', texto: 'Médicos', componente: Medicos },
      { id: 'especialidades', texto: 'Especialidades', componente: Especialidades },
      { id: 'reglas', texto: 'Reglas de honorarios', componente: Reglas },
      { id: 'reglas-descuento', texto: 'Reglas de descuento', componente: ReglasDescuento },
      { id: 'recursos', texto: 'Recursos', componente: Recursos },
      { id: 'parametros', texto: 'Parámetros', componente: Parametros },
      { id: 'usuarios', texto: 'Usuarios', componente: Usuarios },
    ],
  },
]
const pestana = ref(grupos[0].pestanas[0])

async function revisarSesion() {
  const res = await axios.get('/auth/me')
  logueado.value = res.data.logueado
  role.value = res.data.role
  nombre.value = res.data.nombre
  cargando.value = false
}

async function salir() {
  await axios.post('/auth/logout')
  logueado.value = false
  role.value = ''
  nombre.value = ''
  pestana.value = grupos[0].pestanas[0]
}

onMounted(revisarSesion)
</script>

<template>
  <p v-if="cargando">Cargando...</p>
  <Login v-else-if="!logueado" @login="revisarSesion" />
  <div v-else class="contenedor">
    <div class="tarjeta encabezado">
      <h3>MediHonorarios - {{ nombre }} ({{ role }})</h3>
      <button class="rojo" @click="salir">Salir</button>
    </div>

    <!-- panel del administrador -->
    <template v-if="role === 'admin'">
      <div class="menu">
        <div v-for="g in grupos" :key="g.titulo" class="grupo-menu">
          <span class="titulo-grupo">{{ g.titulo }}</span>
          <button v-for="p in g.pestanas" :key="p.id" :class="{ activo: pestana.id === p.id }" @click="pestana = p">
            {{ p.texto }}
          </button>
        </div>
      </div>
      <component :is="pestana.componente" :key="pestana.id" />
    </template>

    <!-- gerencia y médico: sus pantallas vienen después -->
    <div v-else class="tarjeta">
      <p>Tus pantallas estarán disponibles pronto.</p>
    </div>
  </div>
</template>
