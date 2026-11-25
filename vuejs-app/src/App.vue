<template>
  <!-- Authenticated layout: AdminLTE 4 app wrapper with named router views -->
  <div v-if="route.meta.layout === 'admin'" class="app-wrapper">
    <router-view name="navbar" />
    <router-view name="left_sidebar" />
    <router-view />
    <router-view name="footer" />
    <div class="sidebar-overlay" @click="closeMobileSidebar"></div>
  </div>
  <!-- Guest layout (login) -->
  <router-view v-else />
</template>

<script setup>
import { watch } from "vue";
import { useRoute } from "vue-router";

const route = useRoute();

// sidebar-mini: a collapsed sidebar keeps the logo and menu icons (AdminLTE 4)
const ADMIN_BODY = ["layout-fixed", "sidebar-expand-lg", "sidebar-mini", "bg-body-tertiary"];
const COLLAPSE_KEY = "sidebar-collapsed";
const LOGIN_BODY = ["login-page", "bg-body-secondary"];

// AdminLTE styles depend on <body> classes, which differ between the login page and the app
// (watch the route name too: layout is undefined both before and after the first navigation to "/")
watch(
  () => [route.name, route.meta.layout],
  ([name, layout]) => {
    const body = document.body.classList;
    body.remove(...ADMIN_BODY, ...LOGIN_BODY, "sidebar-collapse");
    if (layout === "admin") {
      body.add(...ADMIN_BODY);
      // Restore the menu state chosen last time on this computer (desktop only)
      try {
        if (localStorage.getItem(COLLAPSE_KEY) === "1" && window.innerWidth >= 992) body.add("sidebar-collapse");
      } catch {
        /* storage unavailable */
      }
    } else if (name && layout !== "print") {
      body.add(...LOGIN_BODY);
    }
  },
  { immediate: true }
);

// Close the mobile sidebar after navigating
watch(() => route.fullPath, closeMobileSidebar);

function closeMobileSidebar() {
  document.body.classList.remove("sidebar-open");
}
</script>
