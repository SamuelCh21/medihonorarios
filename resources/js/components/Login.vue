<script setup>
import { ref } from 'vue'
import axios from 'axios'
import Icono from './Icono.vue'

const emit = defineEmits(['login'])

const email = ref('')
const password = ref('')
const mensaje = ref('')

async function entrar() {
  try {
    await axios.post('/auth/login', { email: email.value, password: password.value })
    emit('login')
  } catch (e) {
    mensaje.value = 'Datos incorrectos'
  }
}
</script>

<template>
  <div class="fondo-login">
    <form class="tarjeta login" @submit.prevent="entrar">
      <div class="marca">
        <div class="logo"><Icono nombre="cruz" /></div>
        <strong>MediHonorarios</strong>
      </div>
      <p class="nota">Inicia sesión para continuar</p>

      <div class="campo">
        <label>Correo</label>
        <div class="con-icono">
          <Icono nombre="correo" />
          <input v-model="email" placeholder="tucorreo@clinica.com" />
        </div>
      </div>
      <div class="campo">
        <label>Contraseña</label>
        <div class="con-icono">
          <Icono nombre="candado" />
          <input v-model="password" type="password" placeholder="••••••" />
        </div>
      </div>

      <button type="submit" class="boton-ancho">Entrar</button>
      <p class="error">{{ mensaje }}</p>
    </form>
  </div>
</template>
