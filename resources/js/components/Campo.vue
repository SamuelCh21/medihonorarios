<script setup>
// un campo de formulario: etiqueta arriba, el input en medio (slot) y el error del servidor abajo
//   <Campo etiqueta="Cédula" :error="errores.cedula"><input v-model="form.cedula" /></Campo>
defineProps({ etiqueta: String, error: String })
</script>

<template>
  <div :class="['campo', { 'con-error': error }]">
    <label>{{ etiqueta }}</label>
    <slot />
    <span v-if="error" class="mensaje-error">{{ error }}</span>
  </div>
</template>
