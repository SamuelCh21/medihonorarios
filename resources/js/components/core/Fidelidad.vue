<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import { mensajeError } from '../../errores'
import { dinero } from '../../formato'

// médicos que vienen por su cuenta a rentar recursos y el descuento que se ganaron
const medicos = ref([])
const reglas = ref([])
const error = ref('')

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
  <div class="tarjeta">
    <h3>Fidelidad: médicos que rentan seguido</h3>
    <p class="nota">
      Se cuentan las rentas de los últimos 30 días. Mientras más rente un médico, más descuento tiene en su próxima renta, sin que tenga que pedirlo:
      <span v-for="r in reglas" :key="r.id" class="etiqueta">{{ r.rentas_minimas }}+ rentas = {{ r.porcentaje }}%</span>
    </p>
    <p class="error">{{ error }}</p>
    <table>
      <thead>
        <tr>
          <th>Médico</th><th>Especialidad</th><th>Rentas (30 días)</th><th>Descuento próxima renta</th>
          <th>Siguiente nivel</th><th>Pagó (30 días)</th><th>Se ahorró</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="m in medicos" :key="m.medico_id">
          <td>{{ m.nombre }}</td>
          <td>{{ m.especialidad }}</td>
          <td>{{ m.rentas_30_dias }}</td>
          <td>
            <span v-if="m.descuento_proxima > 0" class="etiqueta verde">{{ m.descuento_proxima }}%</span>
            <span v-else>-</span>
          </td>
          <td>
            <template v-if="m.siguiente_nivel">
              le faltan {{ m.siguiente_nivel.faltan }} para {{ m.siguiente_nivel.porcentaje }}%
            </template>
            <template v-else>nivel máximo</template>
          </td>
          <td>{{ dinero(m.pagado_30_dias) }}</td>
          <td>{{ dinero(m.ahorro_30_dias) }}</td>
        </tr>
      </tbody>
    </table>
    <p v-if="medicos.length === 0" class="nota">Ningún médico rentó recursos en los últimos 30 días.</p>
  </div>
</template>
