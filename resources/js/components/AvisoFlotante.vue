<script setup>
import { aviso } from '../avisos.js'
import Icono from './Icono.vue'
</script>

<template>
  <div :class="['aviso-flotante', { visible: aviso.visible }]">
    <Icono nombre="check" />
    <span>{{ aviso.texto }}</span>
  </div>
</template>
