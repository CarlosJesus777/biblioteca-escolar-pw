<template>
  <div class="min-vh-100 d-flex align-items-center justify-content-center bg-light p-3">
    <div class="card card-clean shadow-sm" style="max-width: 420px; width: 100%">
      <div class="card-body p-4">
        <div class="text-center mb-4">
          <i class="bi bi-book-half text-primary fs-1"></i>
          <h4 class="fw-bold mt-2 mb-1">Biblioteca Escolar</h4>
          <p class="text-muted small mb-0">Acceso para personal autorizado</p>
        </div>

        <form novalidate @submit.prevent="onSubmit">
          <div class="mb-3">
            <label for="usuario" class="form-label">Usuario o correo</label>
            <input
              id="usuario"
              v-model.trim="form.usuario"
              type="text"
              class="form-control"
              :class="{ 'is-invalid': errores.usuario }"
              placeholder="Ej. lmartinez"
              autocomplete="username"
              :disabled="cargando"
              @blur="validarCampo('usuario')"
            />
            <div v-if="errores.usuario" class="invalid-feedback d-block">{{ errores.usuario }}</div>
          </div>
          <div class="mb-3">
            <label for="contrasena" class="form-label">Contraseña</label>
            <input
              id="contrasena"
              v-model="form.contrasena"
              type="password"
              class="form-control"
              :class="{ 'is-invalid': errores.contrasena }"
              placeholder="••••••••"
              autocomplete="current-password"
              :disabled="cargando"
              @blur="validarCampo('contrasena')"
            />
            <div v-if="errores.contrasena" class="invalid-feedback d-block">{{ errores.contrasena }}</div>
          </div>
          <button type="submit" class="btn btn-primary w-100" :disabled="cargando">
            <span v-if="cargando" class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
            {{ cargando ? 'Validando...' : 'Iniciar sesión' }}
          </button>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { apiPost } from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { alertaError, toastExito } from '@/utils/alerts'

const router = useRouter()
const auth = useAuthStore()
const cargando = ref(false)
const form = reactive({ usuario: '', contrasena: '' })
const errores = reactive({ usuario: '', contrasena: '' })

function validarCampo(campo) {
  if (campo === 'usuario') {
    errores.usuario = form.usuario ? '' : 'Ingresa tu usuario o correo electrónico.'
  }
  if (campo === 'contrasena') {
    errores.contrasena = form.contrasena.trim() ? '' : 'Ingresa tu contraseña.'
  }
}

function formularioValido() {
  validarCampo('usuario')
  validarCampo('contrasena')
  return !errores.usuario && !errores.contrasena
}

function aplicarErroresServidor(err) {
  errores.usuario = ''
  errores.contrasena = ''
  const detalle = err?.errores
  if (detalle && typeof detalle === 'object') {
    if (detalle.usuario) errores.usuario = String(detalle.usuario)
    if (detalle.contrasena) errores.contrasena = String(detalle.contrasena)
  }
}

async function onSubmit() {
  if (!formularioValido()) {
    await alertaError('Revisa los campos marcados antes de continuar.', 'Datos incompletos')
    return
  }

  cargando.value = true
  try {
    const res = await apiPost('/auth/login', {
      usuario: form.usuario,
      contrasena: form.contrasena,
    })
    auth.establecerEmpleado(res.datos)
    toastExito(res.mensaje || 'Bienvenido al sistema')
    await router.push({ name: 'dashboard' })
  } catch (err) {
    aplicarErroresServidor(err)
    await alertaError(err?.message || 'No se pudo iniciar sesión. Intenta de nuevo.')
  } finally {
    cargando.value = false
  }
}
</script>
