<script setup>
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import { mensajeError } from '../../errores'
import { dinero, iniciales } from '../../formato'
import Icono from '../Icono.vue'

// médicos que vienen por su cuenta a rentar recursos y el descuento que se ganaron
const medicos = ref([])
const reglas = ref([])
const error = ref('')

// el nivel más alto (ej: 15 rentas) es el final de la barra de progreso
const maximo = computed(() => Math.max(1, ...reglas.value.map((r) => r.rentas_minimas)))
const conDescuento = computed(() => medicos.value.filter((m) => m.descuento_proxima > 0).length)
const ahorroTotal = computed(() => medicos.value.reduce((total, m) => total + Number(m.ahorro_30_dias), 0))
const rentasTotal = computed(() => medicos.value.reduce((total, m) => total + m.rentas_30_dias, 0))

// posición (en %) de una cantidad de rentas dentro de la barra
function posicion(rentas) {
  return (Math.min(rentas, maximo.value) / maximo.value) * 100 + '%'
}

async function cargar() {
  try {
    const [f, r] = await Promise.all([axios.get('/api/fidelidad'), axios.get('/api/reglas-descuento')])
    medicos.value = f.data
    reglas.value = r.data
  } catch (e) {
    error.value = mensajeError(e)
  }
}

onMounted(cargar)
</script>

<template>
  <div class="kpis">
    <div class="kpi">
      <div class="icono-cab positivo"><Icono nombre="estrella" /></div>
      <div><small>Médicos con descuento</small><strong>{{ conDescuento }}</strong><span>de {{ medicos.length }} que rentaron</span></div>
    </div>
    <div class="kpi">
      <div class="icono-cab"><Icono nombre="quirofano" /></div>
      <div><small>Rentas en 30 días</small><strong>{{ rentasTotal }}</strong><span>entre todos los médicos</span></div>
    </div>
    <div class="kpi">
      <div class="icono-cab neutro"><Icono nombre="regalo" /></div>
      <div><small>Descuentos dados</small><strong>{{ dinero(ahorroTotal) }}</strong><span>lo que se ahorraron los médicos</span></div>
    </div>
  </div>

  <div class="tarjeta">
    <div class="tarjeta-cab">
      <div class="icono-cab"><Icono nombre="estrella" /></div>
      <h3>Fidelidad: médicos que rentan seguido</h3>
    </div>
    <p class="nota">
      Se cuentan las rentas de los últimos 30 días. Mientras más rente un médico, más descuento tiene en su próxima renta, sin que tenga que pedirlo:
      <span v-for="r in reglas" :key="r.id" class="etiqueta">{{ r.rentas_minimas }}+ rentas = {{ r.porcentaje }}%</span>
    </p>
    <p class="error">{{ error }}</p>

    <div class="tabla-scroll">
      <table>
        <thead>
          <tr>
            <th>Médico</th><th>Rentas (30 días)</th><th style="width: 32%">Progreso</th>
            <th>Próxima renta</th><th>Pagó (30 días)</th><th>Se ahorró</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="m in medicos" :key="m.medico_id">
            <td>
              <div class="persona">
                <span class="avatar">{{ iniciales(m.nombre) }}</span>
                <div>{{ m.nombre }}<small>{{ m.especialidad }}</small></div>
              </div>
            </td>
            <td>{{ m.rentas_30_dias }}</td>
            <td>
              <!-- barra con una marca blanca en cada nivel de descuento -->
              <div class="progreso">
                <div class="relleno" :style="{ width: posicion(m.rentas_30_dias) }"></div>
                <div v-for="r in reglas" :key="r.id" class="marca" :style="{ left: posicion(r.rentas_minimas) }"></div>
              </div>
              <div class="niveles">
                <span v-for="r in reglas" :key="r.id" :style="{ left: posicion(r.rentas_minimas) }">{{ r.porcentaje }}%</span>
              </div>
              <small class="nota">
                <template v-if="m.siguiente_nivel">le faltan {{ m.siguiente_nivel.faltan }} para {{ m.siguiente_nivel.porcentaje }}%</template>
                <template v-else>nivel máximo</template>
              </small>
            </td>
            <td>
              <span v-if="m.descuento_proxima > 0" class="etiqueta punto verde">{{ m.descuento_proxima }}%</span>
              <span v-else class="nota">sin descuento</span>
            </td>
            <td>{{ dinero(m.pagado_30_dias) }}</td>
            <td>{{ dinero(m.ahorro_30_dias) }}</td>
          </tr>
        </tbody>
      </table>
    </div>
    <p v-if="medicos.length === 0" class="nota">Ningún médico rentó recursos en los últimos 30 días.</p>
  </div>
</template>
