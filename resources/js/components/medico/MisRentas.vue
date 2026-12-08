<script setup>
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import { mensajeError, erroresPorCampo } from '../../errores'
import { dinero } from '../../formato'
import { avisar } from '../../avisos'
import Icono from '../Icono.vue'
import Campo from '../Campo.vue'
import SelectBuscador from '../SelectBuscador.vue'

// el médico ve su nivel de fidelidad, sus rentas, y puede pedir una renta nueva
const datos = ref(null)
const form = ref({ recurso_id: '', fecha_uso: hoy(), horas: '' })
const error = ref('')
const errores = ref({})

function hoy() {
  return new Date().toLocaleDateString('en-CA') // "2026-12-06", el formato del input date
}

const esPlanta = computed(() => datos.value?.medico.tipo_vinculacion === 'planta')
const niveles = computed(() => datos.value?.fidelidad.niveles || [])

// el nivel más alto (ej: 15 rentas) es el final de la barra, igual que en la pantalla de Fidelidad
const maximo = computed(() => Math.max(1, ...niveles.value.map((n) => n.rentas_minimas)))
function posicion(rentas) {
  return (Math.min(rentas, maximo.value) / maximo.value) * 100 + '%'
}

const opcionesRecursos = computed(() =>
  (datos.value?.recursos || []).map((r) => ({ valor: r.id, texto: r.nombre, detalle: dinero(r.tarifa_hora) + ' por hora' })),
)

// solo para orientar al médico; el precio de verdad lo calcula el servidor al guardar
const estimado = computed(() => {
  const recurso = datos.value?.recursos.find((r) => r.id === form.value.recurso_id)
  if (!recurso || !form.value.horas) return null
  const base = recurso.tarifa_hora * form.value.horas
  return { base, final: base * (1 - datos.value.fidelidad.descuento_proxima / 100) }
})

async function cargar() {
  try {
    const res = await axios.get('/api/mi/rentas')
    datos.value = res.data
  } catch (e) {
    error.value = mensajeError(e)
  }
}

async function pedir() {
  error.value = ''
  errores.value = {}
  try {
    const res = await axios.post('/api/mi/rentas', form.value)
    const r = res.data
    avisar(r.descuento > 0
      ? `Renta pedida con ${r.descuento}% de descuento: pagas ${dinero(r.precio_final)} en vez de ${dinero(r.precio_base)}.`
      : `Renta pedida: pagas ${dinero(r.precio_final)}.`)
    form.value = { recurso_id: '', fecha_uso: hoy(), horas: '' }
    cargar()
  } catch (e) {
    errores.value = erroresPorCampo(e)
    error.value = Object.keys(errores.value).length ? '' : mensajeError(e)
  }
}

onMounted(cargar)
</script>

<template>
  <p v-if="!datos" class="error">{{ error }}</p>

  <template v-if="datos">
    <!-- a los de planta no se les cobra: no tienen rentas ni fidelidad -->
    <div v-if="esPlanta" class="tarjeta">
      <p>Eres médico de planta: el uso de quirófanos y demás recursos no se te cobra, así que no necesitas pedir rentas.</p>
    </div>

    <template v-else>
      <div class="tarjeta">
        <div class="tarjeta-cab">
          <div class="icono-cab positivo"><Icono nombre="estrella" /></div>
          <h3>Mi fidelidad</h3>
        </div>
        <p class="nota">
          Contamos tus rentas de los últimos 30 días. Mientras más rentes, más descuento tienes en la próxima:
          <span v-for="n in niveles" :key="n.rentas_minimas" class="etiqueta">{{ n.rentas_minimas }}+ rentas = {{ n.porcentaje }}%</span>
        </p>
        <div class="kpis">
          <div class="kpi">
            <div class="icono-cab"><Icono nombre="quirofano" /></div>
            <div><small>Rentas en 30 días</small><strong>{{ datos.fidelidad.rentas_30_dias }}</strong></div>
          </div>
          <div class="kpi">
            <div class="icono-cab positivo"><Icono nombre="regalo" /></div>
            <div><small>Descuento en tu próxima renta</small><strong>{{ datos.fidelidad.descuento_proxima }}%</strong></div>
          </div>
        </div>
        <div class="progreso">
          <div class="relleno" :style="{ width: posicion(datos.fidelidad.rentas_30_dias) }"></div>
          <div v-for="n in niveles" :key="n.rentas_minimas" class="marca" :style="{ left: posicion(n.rentas_minimas) }"></div>
        </div>
        <div class="niveles">
          <span v-for="n in niveles" :key="n.rentas_minimas" :style="{ left: posicion(n.rentas_minimas) }">{{ n.porcentaje }}%</span>
        </div>
        <small class="nota">
          <template v-if="datos.fidelidad.siguiente_nivel">Te faltan {{ datos.fidelidad.siguiente_nivel.faltan }} rentas para tener {{ datos.fidelidad.siguiente_nivel.porcentaje }}%.</template>
          <template v-else>Estás en el nivel máximo.</template>
        </small>
      </div>

      <div class="tarjeta">
        <div class="tarjeta-cab">
          <div class="icono-cab"><Icono nombre="mas" /></div>
          <h3>Pedir una renta</h3>
        </div>
        <form @submit.prevent="pedir">
          <div class="form-grid">
            <Campo etiqueta="Recurso" :error="errores.recurso_id">
              <SelectBuscador v-model="form.recurso_id" :opciones="opcionesRecursos" placeholder="Busca el recurso" />
            </Campo>
            <Campo etiqueta="Fecha" :error="errores.fecha_uso">
              <input v-model="form.fecha_uso" type="date" :min="hoy()" />
            </Campo>
            <Campo etiqueta="Horas de uso" :error="errores.horas">
              <div class="sufijo"><input v-model="form.horas" type="number" step="0.25" placeholder="0" /><span>h</span></div>
            </Campo>
          </div>
          <p v-if="estimado" class="nota">
            Pagarías aprox. <strong>{{ dinero(estimado.final) }}</strong>
            <template v-if="estimado.final < estimado.base"> en vez de {{ dinero(estimado.base) }}</template>
            (el precio exacto se calcula al guardar).
          </p>
          <div class="acciones-form">
            <button type="submit"><Icono nombre="check" />Pedir renta</button>
          </div>
        </form>
        <p class="error">{{ error }}</p>
      </div>

      <div class="tarjeta">
        <div class="tarjeta-cab">
          <div class="icono-cab"><Icono nombre="caja" /></div>
          <h3>Mis rentas</h3>
        </div>
        <div class="tabla-scroll">
          <table>
            <thead>
              <tr><th>Fecha</th><th>Recurso</th><th>Horas</th><th>Precio</th><th>Descuento</th><th>Pagas</th></tr>
            </thead>
            <tbody>
              <tr v-for="r in datos.rentas" :key="r.id">
                <td>{{ r.fecha_uso }}</td>
                <td>{{ r.recurso.nombre }}</td>
                <td>{{ r.horas }}</td>
                <td>{{ dinero(r.precio_base) }}</td>
                <td>
                  <span v-if="r.descuento > 0" class="etiqueta punto verde">{{ r.descuento }}%</span>
                  <span v-else class="nota">-</span>
                </td>
                <td><strong>{{ dinero(r.precio_final) }}</strong></td>
              </tr>
            </tbody>
          </table>
        </div>
        <p v-if="datos.rentas.length === 0" class="nota">Todavía no has rentado recursos.</p>
      </div>
    </template>
  </template>
</template>
