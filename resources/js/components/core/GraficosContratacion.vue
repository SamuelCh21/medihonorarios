<script setup>
import { ref, onMounted, onBeforeUnmount, watch } from 'vue'
import Chart from 'chart.js/auto'
import { dinero } from '../../formato'
import Icono from '../Icono.vue'

// los 3 gráficos de contrataciones. Reciben los mismos datos que la tabla (ya calculados por el servidor)
const props = defineProps({ medicos: Array, parametros: Object })

const lienzoCostos = ref(null)
const lienzoAhorro = ref(null)
const lienzoMapa = ref(null)
let graficos = []

// lee un color de las variables de app.css, así los gráficos usan la misma paleta
function color(nombre) {
  return getComputedStyle(document.documentElement).getPropertyValue(nombre).trim()
}

// si un ahorro es muy negativo (ej: -940%) aplasta a los demás; lo mostramos en -100%
function porcentajeVisible(m) {
  return Math.max(m.ahorro_porcentaje, -100)
}

function dibujar() {
  graficos.forEach((g) => g.destroy())
  graficos = []

  const medicos = props.medicos
  const margen = Number(props.parametros.margen_ahorro)
  const llamadosMinimos = Number(props.parametros.llamados_minimos_mes)
  const rejilla = { color: color('--borde') }
  const nombres = medicos.map((m) => m.nombre.split(' ')[0])
  const maxPorcentaje = Math.max(margen + 10, ...medicos.map((m) => m.ahorro_porcentaje + 5))
  const maxLlamados = Math.max(llamadosMinimos * 2, ...medicos.map((m) => m.llamados_mes + 2))

  Chart.defaults.font.family = 'Arial, sans-serif'
  Chart.defaults.color = color('--texto-suave')

  // 1. barras agrupadas: lo que le pagamos como externo vs lo que costaría de planta
  graficos.push(
    new Chart(lienzoCostos.value, {
      type: 'bar',
      data: {
        labels: medicos.map((m) => m.nombre),
        datasets: [
          { label: 'Le pagamos como externo', data: medicos.map((m) => m.costo_externo), backgroundColor: color('--barra-externo'), borderRadius: 6 },
          { label: 'Costaría de planta', data: medicos.map((m) => m.costo_planta), backgroundColor: color('--primario'), borderRadius: 6 },
        ],
      },
      options: {
        maintainAspectRatio: false,
        plugins: {
          legend: { position: 'bottom' },
          tooltip: { callbacks: { label: (c) => `${c.dataset.label}: ${dinero(c.raw)}` } },
        },
        scales: {
          y: { grid: rejilla, ticks: { callback: (v) => dinero(v) } },
          x: { grid: { display: false } },
        },
      },
    }),
  )

  // 2. ahorro % de cada médico con una línea en el margen mínimo
  graficos.push(
    new Chart(lienzoAhorro.value, {
      data: {
        labels: nombres,
        datasets: [
          {
            type: 'bar',
            label: 'Ahorro %',
            data: medicos.map(porcentajeVisible),
            backgroundColor: medicos.map((m) => (m.ahorro_porcentaje >= margen ? color('--positivo') : color('--barra-externo'))),
            borderRadius: 6,
          },
          {
            type: 'line',
            label: `Margen mínimo (${margen}%)`,
            data: medicos.map(() => margen),
            borderColor: color('--alerta'),
            borderDash: [6, 4],
            borderWidth: 2,
            pointRadius: 0,
          },
        ],
      },
      options: {
        maintainAspectRatio: false,
        plugins: {
          legend: { position: 'bottom' },
          tooltip: {
            callbacks: {
              label: (c) =>
                c.datasetIndex === 0
                  ? `Ahorro: ${medicos[c.dataIndex].ahorro_porcentaje}% (${dinero(medicos[c.dataIndex].ahorro)} al mes)`
                  : c.dataset.label,
            },
          },
        },
        scales: {
          y: { min: -100, max: maxPorcentaje, grid: rejilla, ticks: { callback: (v) => v + '%' } },
          x: { grid: { display: false } },
        },
      },
    }),
  )

  // 3. mapa de la decisión: llamados al mes (x) vs ahorro % (y).
  //    Los puntos arriba a la derecha de las dos líneas son los que se recomiendan.
  graficos.push(
    new Chart(lienzoMapa.value, {
      type: 'scatter',
      data: {
        datasets: [
          {
            label: 'Médicos',
            data: medicos.map((m) => ({ x: m.llamados_mes, y: porcentajeVisible(m) })),
            backgroundColor: medicos.map((m) => (m.decision === 'contratar' ? color('--positivo') : color('--neutro'))),
            pointRadius: 9,
            pointHoverRadius: 11,
          },
          {
            label: `Mínimo de llamados (${llamadosMinimos})`,
            data: [{ x: llamadosMinimos, y: -100 }, { x: llamadosMinimos, y: maxPorcentaje }],
            showLine: true,
            borderColor: color('--alerta'),
            borderDash: [6, 4],
            borderWidth: 2,
            pointRadius: 0,
          },
          {
            label: `Margen mínimo (${margen}%)`,
            data: [{ x: 0, y: margen }, { x: maxLlamados, y: margen }],
            showLine: true,
            borderColor: color('--alerta'),
            borderDash: [2, 4],
            borderWidth: 2,
            pointRadius: 0,
          },
        ],
      },
      options: {
        maintainAspectRatio: false,
        plugins: {
          // en la leyenda solo las dos líneas (los puntos se explican con el tooltip)
          legend: { position: 'bottom', labels: { filter: (l) => l.datasetIndex > 0 } },
          tooltip: {
            callbacks: {
              label: (c) => {
                if (c.datasetIndex > 0) return c.dataset.label
                const m = medicos[c.dataIndex]
                return `${m.nombre}: ${m.llamados_mes} llamados/mes, ahorro ${m.ahorro_porcentaje}%`
              },
            },
          },
        },
        scales: {
          x: { min: 0, max: maxLlamados, title: { display: true, text: 'Llamados al mes' }, grid: rejilla },
          y: { min: -100, max: maxPorcentaje, title: { display: true, text: 'Ahorro %' }, grid: rejilla, ticks: { callback: (v) => v + '%' } },
        },
      },
    }),
  )
}

onMounted(dibujar)
// si cambian los datos (por ejemplo, después de "Pasar a planta") se vuelven a dibujar
watch(() => props.medicos, dibujar)
onBeforeUnmount(() => graficos.forEach((g) => g.destroy()))
</script>

<template>
  <div class="graficos">
    <div class="tarjeta ancho">
      <div class="tarjeta-cab"><div class="icono-cab"><Icono nombre="barras" /></div><h3>Externo vs planta: costo mensual por médico</h3></div>
      <p class="nota">Si la barra de planta es más baja que la de externo, tenerlo de planta nos sale más barato.</p>
      <div class="lienzo"><canvas ref="lienzoCostos"></canvas></div>
    </div>
    <div class="tarjeta">
      <div class="tarjeta-cab"><div class="icono-cab"><Icono nombre="dolar" /></div><h3>Ahorro por médico</h3></div>
      <p class="nota">La línea punteada es el margen mínimo. Solo los que la pasan pueden recomendarse.</p>
      <div class="lienzo"><canvas ref="lienzoAhorro"></canvas></div>
    </div>
    <div class="tarjeta">
      <div class="tarjeta-cab"><div class="icono-cab"><Icono nombre="mapa" /></div><h3>Mapa de la decisión</h3></div>
      <p class="nota">Los médicos arriba a la derecha de las dos líneas (vienen seguido y ahorran) son los recomendados.</p>
      <div class="lienzo"><canvas ref="lienzoMapa"></canvas></div>
    </div>
  </div>
  <p class="nota">* En los gráficos de ahorro, los valores menores a -100% se muestran en -100%. El valor real está en la tabla.</p>
</template>
