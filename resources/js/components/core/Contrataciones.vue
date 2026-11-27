<script setup>
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import { mensajeError } from '../../errores'
import { dinero } from '../../formato'

// CORE: el servidor analiza a los médicos externos y dice si conviene pasarlos a planta
const analisis = ref(null)
const error = ref('')
const exito = ref('')

const recomendados = computed(() => analisis.value.medicos.filter((m) => m.decision === 'contratar'))
const ahorroTotal = computed(() => recomendados.value.reduce((total, m) => total + m.ahorro, 0))

// texto y color de cada decisión
const decisiones = {
  contratar: { texto: 'Contratar', color: 'verde' },
  no_conviene: { texto: 'No conviene', color: '' },
  viene_poco: { texto: 'Viene poco', color: '' },
  falta_sueldo: { texto: 'Falta el sueldo de su especialidad', color: 'roja' },
}

async function cargar() {
  error.value = ''
  try {
    const res = await axios.get('/api/contrataciones')
    analisis.value = res.data
  } catch (e) {
    error.value = mensajeError(e)
  }
}

// el médico aceptó la oferta: pasa a ser de planta
async function contratar(m) {
  if (!confirm(`¿${m.nombre} aceptó la oferta? Pasará a ser médico de planta.`)) return
  error.value = ''
  try {
    const res = await axios.post(`/api/contrataciones/${m.medico_id}/contratar`)
    exito.value = res.data.mensaje
    cargar()
  } catch (e) {
    error.value = mensajeError(e)
  }
}

onMounted(cargar)
</script>

<template>
  <p class="error">{{ error }}</p>

  <template v-if="analisis">
    <div class="tarjeta">
      <h3>¿A qué médico externo conviene contratar de planta?</h3>
      <p class="nota">
        Se analizan los llamados desde el {{ analisis.desde }} ({{ analisis.parametros.meses_analisis }} meses) y se pasan a promedio mensual.
        Se recomienda contratar si lo llamamos al menos {{ analisis.parametros.llamados_minimos_mes }} veces al mes
        y si tenerlo de planta (sueldo de su especialidad + honorarios de planta) nos ahorra al menos el {{ analisis.parametros.margen_ahorro }}%.
        Si en su especialidad no hay nadie de planta, la prioridad es alta.
      </p>
      <div class="resumen">
        <div>Recomendados <strong>{{ recomendados.length }}</strong></div>
        <div>Prioridad alta <strong>{{ recomendados.filter((m) => m.prioridad === 'alta').length }}</strong></div>
        <div>Ahorro al mes si se contratan <strong>{{ dinero(ahorroTotal) }}</strong></div>
      </div>
      <p class="exito">{{ exito }}</p>
    </div>

    <div class="tarjeta">
      <table>
        <thead>
          <tr>
            <th>Médico</th><th>Especialidad</th><th>Llamados al mes</th><th>Le pagamos (externo)</th>
            <th>Costaría de planta</th><th>Ahorro al mes</th><th>Decisión</th><th></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="m in analisis.medicos" :key="m.medico_id">
            <td>{{ m.nombre }}</td>
            <td>
              {{ m.especialidad }}
              <span v-if="m.especialidad_sin_planta" class="etiqueta naranja">sin planta</span>
            </td>
            <td>{{ m.llamados_mes }}</td>
            <td>{{ dinero(m.costo_externo) }}</td>
            <td>
              {{ dinero(m.costo_planta) }}
              <div class="nota">sueldo {{ dinero(m.sueldo_planta) }}</div>
            </td>
            <td>
              {{ dinero(m.ahorro) }}
              <div class="nota">{{ m.ahorro_porcentaje }}%</div>
            </td>
            <td>
              <span :class="['etiqueta', decisiones[m.decision].color]">{{ decisiones[m.decision].texto }}</span>
              <div v-if="m.prioridad" class="nota">prioridad {{ m.prioridad }}</div>
            </td>
            <td>
              <button v-if="m.decision === 'contratar'" class="pequeno" @click="contratar(m)">Pasar a planta</button>
            </td>
          </tr>
        </tbody>
      </table>
      <p v-if="analisis.medicos.length === 0" class="nota">No hay médicos externos para analizar.</p>
    </div>
  </template>
</template>
