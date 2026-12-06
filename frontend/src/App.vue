<script setup>
import { RouterView } from 'vue-router'
import Navbar from './components/Navbar.vue'
import { useAuthStore } from './stores/auth'

const auth = useAuthStore()
</script>

<template>
  <div class="flex min-h-screen flex-col">
    <Navbar v-if="auth.isAuthenticated" />

    <main class="flex-1">
      <RouterView v-slot="{ Component, route }">
        <Transition name="fade" mode="out-in">
          <component :is="Component" :key="route.path" />
        </Transition>
      </RouterView>
    </main>

    <footer
      v-if="auth.isAuthenticated"
      class="border-t border-slate-200 bg-white/70 py-4 text-center text-xs text-slate-500"
    >
      Agenda de Contactos · Vue 3 + PHP + MySQL
    </footer>
  </div>
</template>

<style>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.15s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
