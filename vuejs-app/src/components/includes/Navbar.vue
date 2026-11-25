<template>
  <nav class="app-header navbar navbar-expand bg-body">
    <div class="container-fluid">
      <ul class="navbar-nav">
        <li class="nav-item">
          <a class="nav-link" href="#" role="button" aria-label="Toggle sidebar" @click.prevent="toggleSidebar">
            <i class="bi bi-list"></i>
          </a>
        </li>
        <li class="nav-item d-none d-md-block">
          <router-link :to="{ name: 'dashboard' }" class="nav-link">Home</router-link>
        </li>
      </ul>

      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
          <a class="nav-link" href="#" role="button" aria-label="Toggle fullscreen" @click.prevent="toggleFullscreen">
            <i class="bi" :class="isFullscreen ? 'bi-fullscreen-exit' : 'bi-arrows-fullscreen'"></i>
          </a>
        </li>
        <li class="nav-item dropdown user-menu">
          <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="bi bi-person-circle me-1"></i>
            <span class="d-none d-md-inline">{{ userStore.user?.name }}</span>
          </a>
          <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
            <li class="user-header text-bg-primary">
              <i class="bi bi-person-circle display-4"></i>
              <p>
                {{ userStore.user?.name }}
                <small>@{{ userStore.user?.username }}</small>
                <small>{{ userStore.roleName }}{{ userStore.user?.branch ? ` · ${userStore.user.branch.branch_name}` : "" }}</small>
              </p>
            </li>
            <li class="user-footer d-flex justify-content-between">
              <router-link :to="{ name: 'profile' }" class="btn btn-default btn-flat">Profile</router-link>
              <button type="button" class="btn btn-default btn-flat" @click="signOut">Sign out</button>
            </li>
          </ul>
        </li>
      </ul>
    </div>
  </nav>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref } from "vue";
import { useSignOut } from "@/functions/signOut";
import { useUserStore } from "@/stores/user";

const userStore = useUserStore();
const signOut = useSignOut();
const isFullscreen = ref(false);

const LG_BREAKPOINT = 992;

// Desktop: collapse the sidebar; mobile: slide it in/out (AdminLTE 4 body classes)
function toggleSidebar() {
  const body = document.body.classList;
  if (window.innerWidth >= LG_BREAKPOINT) {
    const collapsed = body.toggle("sidebar-collapse");
    try {
      localStorage.setItem("sidebar-collapsed", collapsed ? "1" : "0");
    } catch {
      /* storage unavailable */
    }
  } else {
    body.toggle("sidebar-open");
  }
}

function toggleFullscreen() {
  if (document.fullscreenElement) {
    document.exitFullscreen?.();
  } else {
    document.documentElement.requestFullscreen?.();
  }
}

function syncFullscreen() {
  isFullscreen.value = !!document.fullscreenElement;
}

onMounted(() => document.addEventListener("fullscreenchange", syncFullscreen));
onBeforeUnmount(() => document.removeEventListener("fullscreenchange", syncFullscreen));
</script>
