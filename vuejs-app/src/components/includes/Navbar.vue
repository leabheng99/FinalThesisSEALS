<template>
  <nav class="app-header navbar navbar-expand bg-body">
    <div class="container-fluid">
      <ul class="navbar-nav">
        <li class="nav-item">
          <a class="nav-link icon-btn" href="#" role="button" :title="$t('Show / hide menu')" :aria-label="$t('Toggle sidebar')"
            @click.prevent="toggleSidebar">
            <i class="bi bi-list fs-5"></i>
          </a>
        </li>
        <li class="nav-item d-none d-md-flex align-items-center">
          <span class="today-label"><i class="bi bi-calendar3 me-2"></i>{{ todayLabel }}</span>
        </li>
      </ul>

      <ul class="navbar-nav ms-auto align-items-center gap-1">
        <!-- Language: Khmer / English -->
        <li class="nav-item me-1">
          <LanguageSwitcher :show-label="false" class="d-sm-none" />
          <LanguageSwitcher class="d-none d-sm-block" />
        </li>
        <li class="nav-item d-none d-sm-block">
          <a class="nav-link icon-btn" href="#" role="button" :title="$t(isFullscreen ? 'Exit full screen' : 'Full screen')"
            :aria-label="$t('Toggle fullscreen')" @click.prevent="toggleFullscreen">
            <i class="bi" :class="isFullscreen ? 'bi-fullscreen-exit' : 'bi-arrows-fullscreen'"></i>
          </a>
        </li>
        <li class="nav-item dropdown">
          <a href="#" class="nav-link user-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown"
            aria-expanded="false" :aria-label="$t('Account menu')">
            <UserAvatar :name="userStore.user?.name" :src="userStore.user?.avatar" :size="36" />
            <span class="d-none d-md-flex flex-column lh-sm text-start">
              <span class="user-name">{{ userStore.user?.name }}</span>
              <span class="user-role">{{ $t(userStore.roleName) }}</span>
            </span>
            <i class="bi bi-chevron-down small text-secondary d-none d-md-inline"></i>
          </a>
          <div class="dropdown-menu dropdown-menu-end account-menu p-0">
            <div class="account-head">
              <UserAvatar :name="userStore.user?.name" :src="userStore.user?.avatar" :size="52" />
              <div class="min-w-0">
                <div class="fw-bold text-truncate">{{ userStore.user?.name }}</div>
                <div class="small text-secondary text-truncate">@{{ userStore.user?.username }}</div>
                <span class="badge text-bg-primary mt-1">{{ $t(userStore.roleName) }}</span>
                <div v-if="userStore.user?.branch" class="small text-secondary mt-1">
                  <i class="bi bi-building me-1"></i>{{ userStore.user.branch.branch_name }}
                </div>
              </div>
            </div>
            <div class="p-2">
              <router-link :to="{ name: 'profile' }" class="dropdown-item rounded">
                <i class="bi bi-person-badge me-2"></i>{{ $t("My Profile") }}
              </router-link>
              <button type="button" class="dropdown-item rounded text-danger" @click="signOut">
                <i class="bi bi-box-arrow-right me-2"></i>{{ $t("Sign out") }}
              </button>
            </div>
          </div>
        </li>
      </ul>
    </div>
  </nav>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from "vue";
import LanguageSwitcher from "@/components/includes/controls/LanguageSwitcher.vue";
import { formatLongDate } from "@/i18n";
import UserAvatar from "@/components/includes/controls/UserAvatar.vue";
import { useSignOut } from "@/functions/signOut";
import { useUserStore } from "@/stores/user";

const userStore = useUserStore();
const signOut = useSignOut();
const isFullscreen = ref(false);

// Date in the chosen language (reads locale, so it updates on switch)
const todayLabel = computed(() => formatLongDate());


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

<style scoped>
.icon-btn {
  width: 2.4rem;
  height: 2.4rem;
  display: inline-flex !important;
  align-items: center;
  justify-content: center;
  border-radius: 0.6rem;
  color: #475569 !important;
  padding: 0 !important;
}

.icon-btn:hover {
  background: #f1f4f9;
  color: var(--seals-primary) !important;
}

.today-label {
  color: #64748b;
  font-size: 0.9rem;
  padding-left: 0.5rem;
}

.user-toggle {
  border-radius: 0.75rem;
  padding: 0.3rem 0.6rem !important;
}

.user-toggle:hover {
  background: #f1f4f9;
}



.user-name {
  font-weight: 700;
  font-size: 0.9rem;
  color: #111827;
}

.user-role {
  font-size: 0.75rem;
  color: #64748b;
}

.account-menu {
  min-width: 270px;
  overflow: hidden;
}

.account-head {
  display: flex;
  gap: 0.85rem;
  align-items: flex-start;
  padding: 1rem;
  background: linear-gradient(135deg, var(--seals-primary-soft), #fff);
  border-bottom: 1px solid var(--seals-border);
}

.min-w-0 {
  min-width: 0;
}

.dropdown-item {
  padding: 0.55rem 0.75rem;
  font-weight: 500;
}
</style>
