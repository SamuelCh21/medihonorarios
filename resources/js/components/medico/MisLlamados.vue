<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import { mensajeError } from '../../errores'
import { dinero } from '../../formato'
import Icono from '../Icono.vue'

// el médico ve las veces que el hospital lo llamó y cuánto le toca de honorario en cada una
const datos = ref(null)
const error = ref('')

async function cargar() {
  try {
    const res = await axios.get('/api/mi/llamados')
    datos.value = res.data
  } catch (e) {
    error.value = mensajeError(e)
  }
}

onMounted(cargar)
</script>

<template>
  <p class="error">{{ error }}</p>

  <template v-if="datos">
    <div class="kpis">
      <div class="kpi">
        <div class="icono-cab"><Icono nombre="telefono" /></div>
        <div><small>Llamados este mes</small><strong>{{ datos.resumen.llamados_mes }}</strong><span>{{ datos.resumen.llamados_total }} en total</span></div>
      </div>
      <div class="kpi">
        <div class="icono-cab positivo"><Icono nombre="dolar" /></div>
        <div><small>Tus honorarios este mes</small><strong>{{ dinero(datos.resumen.honorario_mes) }}</strong><span>{{ dinero(datos.resumen.honorario_total) }} en total</span></div>
      </div>
      <div class="kpi">
        <div class="icono-cab neutro"><Icono nombre="usuario" /></div>
        <div><small>Tu vinculación</small><strong>{{ datos.medico.tipo_vinculacion === 'planta' ? 'De planta' : 'Externo' }}</strong><span>{{ datos.medico.especialidad }}</span></div>
      </div>
    </div>

    <div class="tarjeta">
      <div class="tarjeta-cab">
        <div class="icono-cab"><Icono nombre="telefono" /></div>
        <h3>Mis llamados</h3>
      </div>
      <p class="nota">Cada vez que el hospital te llamó. Tu honorario sale de las reglas de los médicos {{ datos.medico.tipo_vinculacion === 'planta' ? 'de planta' : 'externos' }}.</p>
      <div class="tabla-scroll">
        <table>
          <thead>
            <tr><th>Fecha</th><th>Servicio</th><th>El hospital cobró</th><th>Tu honorario</th></tr>
          </thead>
          <tbody>
            <tr v-for="a in datos.llamados" :key="a.id">
              <td>{{ a.fecha_atencion }}</td>
              <td>{{ a.servicio }}</td>
              <td>{{ dinero(a.monto_cobrado) }}</td>
              <td><strong>{{ dinero(a.honorario) }}</strong></td>
            </tr>
          </tbody>
        </table>
      </div>
      <p v-if="datos.llamados.length === 0" class="nota">Todavía no tienes llamados.</p>
    </div>
  </template>
</template>
