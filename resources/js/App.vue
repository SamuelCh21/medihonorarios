<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import axios from 'axios'
import Login from './components/Login.vue'
import Icono from './components/Icono.vue'
import Confirmacion from './components/Confirmacion.vue'
import AvisoFlotante from './components/AvisoFlotante.vue'
import { normalizar } from './formato'
import Contrataciones from './components/core/Contrataciones.vue'
import Fidelidad from './components/core/Fidelidad.vue'
import Estadisticas from './components/core/Estadisticas.vue'
import MisLlamados from './components/medico/MisLlamados.vue'
import MisRentas from './components/medico/MisRentas.vue'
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

// pantallas de arriba del menú. El médico tiene las suyas (solo ve sus datos);
// admin y gerencia ven el core, y a la gerencia Contrataciones le llega con soloLectura
const core = computed(() => role.value === 'medico' ? [
  { id: 'mis-llamados', texto: 'Mis llamados', icono: 'telefono', componente: MisLlamados },
  { id: 'mis-rentas', texto: 'Mis rentas', icono: 'quirofano', componente: MisRentas },
] : [
  {
    id: 'contrataciones',
    texto: 'Contrataciones',
    icono: 'balanza',
    componente: Contrataciones,
    props: { soloLectura: role.value === 'gerencia' },
  },
  { id: 'fidelidad', texto: 'Fidelidad', icono: 'estrella', componente: Fidelidad },
  { id: 'estadisticas', texto: 'Estadísticas', icono: 'barras', componente: Estadisticas },
])

// pantallas de administración: van dentro de submenús que se abren y cierran
const submenus = ref([
  {
    texto: 'Registro',
    icono: 'carpeta',
    abierto: true,
    pestanas: [
      { id: 'llamados', texto: 'Llamados del hospital', icono: 'telefono', componente: Atenciones },
      { id: 'solicitudes', texto: 'Solicitudes de médicos', icono: 'caja', componente: UsosRecurso },
    ],
  },
  {
    texto: 'Configuración',
    icono: 'ajustes',
    abierto: false,
    pestanas: [
      { id: 'medicos', texto: 'Médicos', icono: 'usuario', componente: Medicos },
      { id: 'especialidades', texto: 'Especialidades', icono: 'etiqueta', componente: Especialidades },
      { id: 'reglas', texto: 'Reglas de honorarios', icono: 'porcentaje', componente: Reglas },
      { id: 'reglas-descuento', texto: 'Reglas de descuento', icono: 'regalo', componente: ReglasDescuento },
      { id: 'recursos', texto: 'Recursos', icono: 'quirofano', componente: Recursos },
      { id: 'parametros', texto: 'Parámetros', icono: 'deslizadores', componente: Parametros },
      { id: 'usuarios', texto: 'Usuarios', icono: 'usuarios', componente: Usuarios },
    ],
  },
])

const pestana = ref(core.value[0])
const busqueda = ref('')
const colapsado = ref(false)
const menuPerfil = ref(false)

// el buscador del menú: solo deja las pantallas cuyo nombre contiene lo escrito
function coincide(p) {
  return normalizar(p.texto).includes(normalizar(busqueda.value))
}

// ocultar/mostrar el menú; se borra la búsqueda para que al achicarlo se vean todos los íconos
function alternarMenu() {
  colapsado.value = !colapsado.value
  busqueda.value = ''
}

// "Carlos Mena" -> "CM" para el círculo del perfil
function iniciales(texto) {
  return texto.split(' ').map((p) => p[0]).slice(0, 2).join('').toUpperCase()
}

// cierra el menú del perfil si se hace clic en cualquier otro lado
function cerrarPerfil(e) {
  if (!e.target.closest('.perfil')) menuPerfil.value = false
}

async function revisarSesion() {
  const res = await axios.get('/auth/me')
  logueado.value = res.data.logueado
  role.value = res.data.role
  nombre.value = res.data.nombre
  pestana.value = core.value[0] // ya con el rol, para que Contrataciones sepa si es solo lectura
  cargando.value = false
}

async function salir() {
  await axios.post('/auth/logout')
  logueado.value = false
  role.value = ''
  nombre.value = ''
  menuPerfil.value = false
}

onMounted(() => {
  revisarSesion()
  document.addEventListener('click', cerrarPerfil)
})
onBeforeUnmount(() => document.removeEventListener('click', cerrarPerfil))
</script>

<template>
  <p v-if="cargando" class="contenido">Cargando...</p>
  <Login v-else-if="!logueado" @login="revisarSesion" />

  <div v-else :class="['app', { colapsado }]">
    <!-- menú lateral: admin ve todo; gerencia solo el core; médico solo sus pantallas -->
    <nav class="lateral">
      <div class="marca">
        <div class="logo"><Icono nombre="cruz" /></div>
        <strong>MediHonorarios</strong>
        <button class="boton-colapsar" :title="colapsado ? 'Mostrar menú' : 'Ocultar menú'" @click="alternarMenu">
          <Icono :nombre="colapsado ? 'derecha' : 'izquierda'" />
        </button>
      </div>

      <label class="buscador">
        <Icono nombre="lupa" />
        <input v-model="busqueda" placeholder="Buscar pantalla..." />
      </label>

      <div class="seccion">{{ role === 'medico' ? 'Mi panel' : 'Core' }}</div>
      <template v-for="p in core" :key="p.id">
        <div v-if="coincide(p)" :class="['item', { activo: pestana.id === p.id }]" :title="p.texto" @click="pestana = p">
          <Icono :nombre="p.icono" /><span class="texto">{{ p.texto }}</span>
        </div>
      </template>

      <div v-if="role === 'admin'" class="seccion">Administración</div>
      <div v-for="s in role === 'admin' ? submenus : []" :key="s.texto">
        <div class="item" :title="s.texto" @click="s.abierto = !s.abierto">
          <Icono :nombre="s.icono" /><span class="texto">{{ s.texto }}</span>
          <span :class="['flecha', { abierta: s.abierto || busqueda }]"><Icono nombre="derecha" /></span>
        </div>
        <!-- al buscar, los submenús se abren solos para mostrar lo que coincide -->
        <div v-if="s.abierto || busqueda" class="submenu">
          <template v-for="p in s.pestanas" :key="p.id">
            <div v-if="coincide(p)" :class="['item', { activo: pestana.id === p.id }]" :title="p.texto" @click="pestana = p">
              <Icono :nombre="p.icono" /><span class="texto">{{ p.texto }}</span>
            </div>
          </template>
        </div>
      </div>
    </nav>

    <div class="principal">
      <header class="encabezado">
        <h2>{{ pestana.texto }}</h2>
        <div class="perfil">
          <button class="perfil-boton" @click="menuPerfil = !menuPerfil">
            <span class="avatar">{{ iniciales(nombre) }}</span>
            <span>{{ nombre }}<small>{{ role }}</small></span>
            <Icono nombre="abajo" />
          </button>
          <div v-if="menuPerfil" class="menu-perfil">
            <button @click="salir"><Icono nombre="salir" />Salir</button>
          </div>
        </div>
      </header>

      <main class="contenido">
        <!-- v-bind pasa las props de la pantalla (ej: soloLectura para la gerencia) -->
        <component :is="pestana.componente" :key="pestana.id" v-bind="pestana.props || {}" />
      </main>
    </div>
  </div>

  <!-- se dibujan una sola vez y las usan todas las pantallas (ver avisos.js) -->
  <Confirmacion />
  <AvisoFlotante />
</template>
