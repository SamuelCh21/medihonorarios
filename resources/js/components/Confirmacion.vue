<script setup>
import { confirmacion, responder } from '../avisos.js'
</script>

<template>
  <!-- clic en el fondo oscuro = cancelar -->
  <div v-if="confirmacion.abierta" class="fondo-modal" @click.self="responder(false)">
    <div class="modal">
      <h3>{{ confirmacion.titulo }}</h3>
      <p class="nota">{{ confirmacion.texto }}</p>
      <div class="acciones">
        <button class="secundario" @click="responder(false)">Cancelar</button>
        <button :class="{ rojo: confirmacion.peligro }" @click="responder(true)">{{ confirmacion.boton }}</button>
      </div>
    </div>
  </div>
</template>
