<script setup>
import { ref, nextTick, onMounted, onBeforeUnmount } from 'vue'
import axios from 'axios'
import Chart from 'chart.js/auto'
import { mensajeError } from '../../errores'
import { dinero, iniciales } from '../../formato'
import Icono from '../Icono.vue'

// estadísticas para admin y gerencia. El servidor hace todas las cuentas; aquí solo se muestran
const datos = ref(null)
const meses = ref(3)
const error = ref('')
const lienzoMeses = ref(null)
let grafico = null

// las 4 listas de "top 5"
const rankings = [
  { clave: 'llamados', titulo: 'Médicos con más llamados', icono: 'telefono', formato: (v) => v + ' llamados' },
  { clave: 'honorarios', titulo: 'Médicos que más cobran en honorarios', icono: 'dolar', formato: (v) => dinero(v) },
  { clave: 'rentas', titulo: 'Médicos que más rentan', icono: 'quirofano', formato: (v) => v + ' rentas' },
  { clave: 'especialidades', titulo: 'Especialidades más llamadas', icono: 'etiqueta', formato: (v) => v + ' llamados' },
]

function color(nombre) {
  return getComputedStyle(document.documentElement).getPropertyValue(nombre).trim()
}

// "2026-11" -> "nov 2026"
function nombreMes(mes) {
  return new Date(mes + '-01T00:00:00').toLocaleDateString('es', { month: 'short', year: 'numeric' })
}

// ancho de la barrita de cada fila del ranking: el primero ocupa el 100%
function ancho(lista, valor) {
  return (valor / Math.max(lista[0]?.valor || 1, 1)) * 100 + '%'
}

async function cargar() {
  error.value = ''
  try {
    const res = await axios.get('/api/estadisticas', { params: { meses: meses.value } })
    datos.value = res.data
    await nextTick() // esperar a que el <canvas> exista antes de dibujar
    dibujar()
  } catch (e) {
    error.value = mensajeError(e)
  }
}

function cambiarMeses(valor) {
  meses.value = valor
  cargar()
}

// barras apiladas de honorarios (externo + planta) y una línea con lo que entra por rentas
function dibujar() {
  if (grafico) grafico.destroy()
  const porMes = datos.value.por_mes
  Chart.defaults.font.family = 'Arial, sans-serif'
  Chart.defaults.color = color('--texto-suave')

  grafico = new Chart(lienzoMeses.value, {
    data: {
      labels: porMes.map((m) => nombreMes(m.mes)),
      datasets: [
        { type: 'bar', label: 'Honorarios a externos', data: porMes.map((m) => m.honorarios_externo), backgroundColor: color('--barra-externo'), borderRadius: 4, stack: 'pagos' },
        { type: 'bar', label: 'Honorarios a planta', data: porMes.map((m) => m.honorarios_planta), backgroundColor: color('--primario'), borderRadius: 4, stack: 'pagos' },
        { type: 'line', label: 'Ingresos por rentas', data: porMes.map((m) => m.ingresos_rentas), borderColor: color('--positivo'), backgroundColor: color('--positivo'), tension: 0.3 },
      ],
    },
    options: {
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'bottom' },
        tooltip: { callbacks: { label: (c) => `${c.dataset.label}: ${dinero(c.raw)}` } },
      },
      scales: {
        x: { stacked: true, grid: { display: false } },
        y: { stacked: true, grid: { color: color('--borde') }, ticks: { callback: (v) => dinero(v) } },
      },
    },
  })
}

onMounted(cargar)
onBeforeUnmount(() => grafico && grafico.destroy())
</script>

<template>
  <p class="error">{{ error }}</p>

  <template v-if="datos">
    <div class="tarjeta-cab barra-periodo">
      <p class="nota">Desde el {{ datos.desde }}. Los honorarios se calculan con las reglas de cada tipo de médico.</p>
      <div class="segmentado">
        <button v-for="m in [3, 6, 12]" :key="m" :class="{ activo: meses === m }" @click="cambiarMeses(m)">{{ m }} meses</button>
      </div>
    </div>

    <div class="kpis">
      <div class="kpi">
        <div class="icono-cab"><Icono nombre="telefono" /></div>
        <div><small>Llamados</small><strong>{{ datos.resumen.llamados }}</strong><span>facturado {{ dinero(datos.resumen.facturado) }}</span></div>
      </div>
      <div class="kpi">
        <div class="icono-cab alerta"><Icono nombre="dolar" /></div>
        <div><small>Pagamos en honorarios</small><strong>{{ dinero(datos.resumen.honorarios) }}</strong><span>a médicos externos y de planta</span></div>
      </div>
      <div class="kpi">
        <div class="icono-cab positivo"><Icono nombre="quirofano" /></div>
        <div><small>Ganamos por rentas</small><strong>{{ dinero(datos.resumen.ingresos_rentas) }}</strong><span>{{ datos.resumen.rentas }} rentas</span></div>
      </div>
      <div class="kpi">
        <div class="icono-cab neutro"><Icono nombre="regalo" /></div>
        <div><small>Descuentos por fidelidad</small><strong>{{ dinero(datos.resumen.descuentos) }}</strong><span>lo que dejamos de cobrar</span></div>
      </div>
    </div>

    <div class="tarjeta">
      <div class="tarjeta-cab"><div class="icono-cab"><Icono nombre="barras" /></div><h3>Mes a mes</h3></div>
      <p class="nota">Las barras son lo que pagamos en honorarios (externos + planta); la línea es lo que entra por rentar recursos.</p>
      <div class="lienzo"><canvas ref="lienzoMeses"></canvas></div>
    </div>

    <div class="rankings">
      <div v-for="r in rankings" :key="r.clave" class="tarjeta">
        <div class="tarjeta-cab"><div class="icono-cab"><Icono :nombre="r.icono" /></div><h3>{{ r.titulo }}</h3></div>
        <div v-for="(fila, i) in datos.rankings[r.clave]" :key="fila.nombre" class="fila-ranking">
          <span class="puesto">{{ i + 1 }}</span>
          <span class="avatar">{{ iniciales(fila.nombre) }}</span>
          <div class="ranking-texto">
            <div class="ranking-linea">
              <span>{{ fila.nombre }}<small v-if="fila.detalle"> · {{ fila.detalle }}</small></span>
              <b>{{ r.formato(fila.valor) }}</b>
            </div>
            <div class="pista"><div :style="{ width: ancho(datos.rankings[r.clave], fila.valor), background: 'var(--primario)' }"></div></div>
          </div>
        </div>
        <p v-if="datos.rankings[r.clave].length === 0" class="nota">Sin datos en este periodo.</p>
      </div>
    </div>
  </template>
</template>
