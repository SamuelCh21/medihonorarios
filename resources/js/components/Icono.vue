<script setup>
import { iconos } from '../iconos.js'

// uso: <Icono nombre="lupa" />
defineProps({ nombre: String })
</script>

<template>
  <svg class="ic" viewBox="0 0 24 24" v-html="iconos[nombre]"></svg>
</template>
