<script setup>
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import { mensajeError } from '../../errores'
import { dinero, iniciales } from '../../formato'
import { confirmar, avisar } from '../../avisos'
import Icono from '../Icono.vue'
import GraficosContratacion from './GraficosContratacion.vue'

// CORE: el servidor analiza a los médicos externos y dice si conviene pasarlos a planta.
// Esta pantalla solo muestra lo que el servidor calculó (no calcula nada).
// La gerencia la usa con soloLectura: ve las recomendaciones pero no puede pasar a nadie a planta.
defineProps({ soloLectura: Boolean })

const analisis = ref(null)
const error = ref('')
const filtro = ref('todos')
const abiertos = ref({}) // filas con el detalle abierto: { medico_id: true }

const recomendados = computed(() => analisis.value.medicos.filter((m) => m.decision === 'contratar'))
const ahorroTotal = computed(() => recomendados.value.reduce((total, m) => total + m.ahorro, 0))
const filtrados = computed(() =>
  analisis.value.medicos.filter((m) => filtro.value === 'todos' || m.decision === filtro.value),
)

// texto y color de cada decisión
const decisiones = {
  contratar: { texto: 'Contratar', color: 'verde' },
  no_conviene: { texto: 'No conviene', color: '' },
  viene_poco: { texto: 'Viene poco', color: '' },
  falta_sueldo: { texto: 'Falta el sueldo', color: 'roja' },
}

const filtros = [
  { valor: 'todos', texto: 'Todos' },
  { valor: 'contratar', texto: 'Contratar' },
  { valor: 'no_conviene', texto: 'No conviene' },
  { valor: 'viene_poco', texto: 'Viene poco' },
]

async function cargar() {
  error.value = ''
  try {
    const res = await axios.get('/api/contrataciones')
    analisis.value = res.data
  } catch (e) {
    error.value = mensajeError(e)
  }
}

function alternar(m) {
  abiertos.value[m.medico_id] = !abiertos.value[m.medico_id]
}

// ancho de las barras externo vs planta: la más cara ocupa el 100%
function ancho(valor, m) {
  return (valor / Math.max(m.costo_externo, m.costo_planta, 1)) * 100 + '%'
}

// el médico aceptó la oferta: pasa a ser de planta
async function contratar(m) {
  const acepto = await confirmar(
    `¿${m.nombre} aceptó la oferta?`,
    'Pasará a ser médico de planta y desde ahora se le aplican las reglas de planta.',
    'Pasar a planta',
    false,
  )
  if (!acepto) return
  error.value = ''
  try {
    const res = await axios.post(`/api/contrataciones/${m.medico_id}/contratar`)
    avisar(res.data.mensaje)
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
    <!-- resumen arriba -->
    <div class="kpis">
      <div class="kpi">
        <div class="icono-cab"><Icono nombre="usuario" /></div>
        <div>
          <small>Recomendados</small><strong>{{ recomendados.length }}</strong>
          <span>de {{ analisis.medicos.length }} médicos externos</span>
        </div>
      </div>
      <div class="kpi">
        <div class="icono-cab alerta"><Icono nombre="alerta" /></div>
        <div>
          <small>Prioridad alta</small><strong>{{ recomendados.filter((m) => m.prioridad === 'alta').length }}</strong>
          <span>especialidad sin planta</span>
        </div>
      </div>
      <div class="kpi">
        <div class="icono-cab positivo"><Icono nombre="dolar" /></div>
        <div>
          <small>Ahorro al mes si se contratan</small><strong>{{ dinero(ahorroTotal) }}</strong>
          <span>suma de los recomendados</span>
        </div>
      </div>
      <div class="kpi">
        <div class="icono-cab neutro"><Icono nombre="deslizadores" /></div>
        <div>
          <small>Criterios</small>
          <strong class="chico">≥ {{ analisis.parametros.llamados_minimos_mes }} llamados · ≥ {{ analisis.parametros.margen_ahorro }}%</strong>
          <span>últimos {{ analisis.parametros.meses_analisis }} meses (desde el {{ analisis.desde }})</span>
        </div>
      </div>
    </div>

    <!-- tabla con detalle -->
    <div class="tarjeta">
      <div class="tarjeta-cab">
        <div class="icono-cab"><Icono nombre="balanza" /></div>
        <h3>¿A qué médico externo conviene contratar de planta?</h3>
        <div class="segmentado">
          <button v-for="f in filtros" :key="f.valor" :class="{ activo: filtro === f.valor }" @click="filtro = f.valor">
            {{ f.texto }}
          </button>
        </div>
      </div>
      <p class="nota">
        Se comparan los honorarios que le pagamos como externo (promedio mensual) contra lo que costaría de planta:
        sueldo de su especialidad + honorarios de planta. Haz clic en un médico para ver por qué se tomó la decisión.
        <template v-if="soloLectura">Pasar a un médico a planta lo hace el administrador.</template>
      </p>

      <div class="tabla-scroll">
        <table>
          <thead>
            <tr>
              <th></th><th>Médico</th><th>Llamados al mes</th><th>Le pagamos (externo)</th>
              <th>Costaría de planta</th><th>Ahorro al mes</th><th>Decisión</th><th v-if="!soloLectura"></th>
            </tr>
          </thead>
          <tbody>
            <template v-for="m in filtrados" :key="m.medico_id">
              <tr class="fila" @click="alternar(m)">
                <td><span :class="['flechita', { abierta: abiertos[m.medico_id] }]">›</span></td>
                <td>
                  <div class="persona">
                    <span class="avatar">{{ iniciales(m.nombre) }}</span>
                    <div>
                      {{ m.nombre }}
                      <small>{{ m.especialidad }}<template v-if="m.especialidad_sin_planta"> · sin planta</template></small>
                    </div>
                  </div>
                </td>
                <td>{{ m.llamados_mes }}</td>
                <td>{{ dinero(m.costo_externo) }}</td>
                <td>{{ dinero(m.costo_planta) }}</td>
                <td :class="m.ahorro > 0 ? 'positivo' : 'negativo'">
                  {{ dinero(m.ahorro) }}
                  <div class="nota">{{ m.ahorro_porcentaje }}%</div>
                </td>
                <td>
                  <span :class="['etiqueta', 'punto', decisiones[m.decision].color]">{{ decisiones[m.decision].texto }}</span>
                  <span v-if="m.prioridad === 'alta'" class="etiqueta punto naranja">Prioridad alta</span>
                </td>
                <td v-if="!soloLectura">
                  <button v-if="m.decision === 'contratar'" class="pequeno" @click.stop="contratar(m)">Pasar a planta</button>
                </td>
              </tr>

              <!-- detalle: barras y la explicación de la decisión -->
              <tr v-if="abiertos[m.medico_id]" class="detalle">
                <td :colspan="soloLectura ? 7 : 8">
                  <div class="fila-barra">
                    <span>Externo</span>
                    <div class="pista"><div :style="{ width: ancho(m.costo_externo, m), background: 'var(--barra-externo)' }"></div></div>
                    <b>{{ dinero(m.costo_externo) }}</b>
                  </div>
                  <div class="fila-barra">
                    <span>Planta</span>
                    <div class="pista"><div :style="{ width: ancho(m.costo_planta, m), background: 'var(--primario)' }"></div></div>
                    <b>{{ dinero(m.costo_planta) }}</b>
                  </div>

                  <div class="razon">
                    <template v-if="m.decision === 'falta_sueldo'">
                      La especialidad <b>{{ m.especialidad }}</b> no tiene sueldo de planta. Ponlo en Especialidades para poder comparar.
                    </template>
                    <template v-else-if="m.decision === 'viene_poco'">
                      Lo llamamos <b>{{ m.llamados_mes }} veces al mes</b> y el mínimo es {{ analisis.parametros.llamados_minimos_mes }}:
                      todavía no viene tan seguido como para ofrecerle planta.
                    </template>
                    <template v-else>
                      Le pagamos <b>{{ dinero(m.costo_externo) }}</b> al mes como externo. De planta costaría
                      <b>{{ dinero(m.costo_planta) }}</b> ({{ dinero(m.sueldo_planta) }} de sueldo +
                      {{ dinero(m.costo_planta - m.sueldo_planta) }} de honorarios de planta).
                      <template v-if="m.decision === 'no_conviene'">
                        El ahorro es de {{ m.ahorro_porcentaje }}% y el mínimo es {{ analisis.parametros.margen_ahorro }}%: <b>no conviene</b>.
                      </template>
                      <template v-else>
                        Ahorramos <b>{{ dinero(m.ahorro) }} ({{ m.ahorro_porcentaje }}%)</b>, más del {{ analisis.parametros.margen_ahorro }}% mínimo,
                        y viene {{ m.llamados_mes }} veces al mes: <b>conviene contratar</b>.
                        <template v-if="m.especialidad_sin_planta">
                          Además no hay ningún médico de planta en {{ m.especialidad }}, por eso la prioridad es alta.
                        </template>
                      </template>
                    </template>
                  </div>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
      <p v-if="filtrados.length === 0" class="nota">No hay médicos en este filtro.</p>
    </div>

    <GraficosContratacion v-if="analisis.medicos.length" :medicos="analisis.medicos" :parametros="analisis.parametros" />
  </template>
</template>
