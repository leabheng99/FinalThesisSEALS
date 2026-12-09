<template>
  <aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
    <div class="sidebar-brand">
      <router-link :to="{ name: 'dashboard' }" class="brand-link seals-brand" :title="$t('Southeast Asia Language School')">
        <img :src="logoUrl" :alt="$t('Southeast Asia Language School logo')" class="brand-image seals-logo" />
        <span class="brand-text seals-text">
          <!-- The name runs out of the S to the right, then back to the S -->
          <span class="seals-track"><span class="seals-name">{{ $t("SEALS") }}</span></span>
          <span class="seals-sub">{{ $t("Southeast Asia Language School") }}</span>
        </span>
      </router-link>
    </div>

    <div class="sidebar-wrapper">
      <nav class="mt-2">
        <ul class="nav sidebar-menu flex-column" role="navigation" :aria-label="$t('Main navigation')">
          <li class="nav-item">
            <router-link :to="{ name: 'dashboard' }" class="nav-link" active-class="active">
              <i class="nav-icon bi bi-speedometer2"></i>
              <p>{{ $t("Dashboard") }}</p>
            </router-link>
          </li>

          <!-- Students & classes -->
          <template v-if="userStore.can(['students.view', 'classes.view'])">
            <li class="nav-header">{{ $t("STUDENTS") }}</li>
            <li v-if="userStore.can('students.manage')" class="nav-item">
              <router-link :to="{ name: 'students.create' }" class="nav-link" :class="{ active: route.name === 'students.create' }">
                <i class="nav-icon bi bi-person-plus"></i>
                <p>{{ $t("Register Student") }}</p>
              </router-link>
            </li>
            <li v-if="userStore.can('students.view')" class="nav-item">
              <router-link :to="{ name: 'students' }" class="nav-link"
                :class="{ active: isSection('/students') && route.name !== 'students.create' }">
                <i class="nav-icon bi bi-people"></i>
                <p>{{ $t("Students") }}</p>
              </router-link>
            </li>
            <li v-if="userStore.can('classes.view')" class="nav-item">
              <router-link :to="{ name: 'classes' }" class="nav-link" :class="{ active: isSection('/classes') }">
                <i class="nav-icon bi bi-easel"></i>
                <p>{{ $t("Classes & Student Lists") }}</p>
              </router-link>
            </li>
          </template>

          <!-- Finance -->
          <template v-if="userStore.can(['payments.view', 'reports.students', 'reports.financial'])">
            <li class="nav-header">{{ $t("FINANCE & REPORTS") }}</li>
            <li v-if="userStore.can('payments.view')" class="nav-item">
              <router-link :to="{ name: 'payments' }" class="nav-link" :class="{ active: isSection('/payments') }">
                <i class="nav-icon bi bi-cash-coin"></i>
                <p>{{ $t("Payments & Invoices") }}</p>
              </router-link>
            </li>
            <li v-if="userStore.can(['reports.students', 'reports.financial'])" class="nav-item">
              <router-link :to="{ name: 'reports' }" class="nav-link" :class="{ active: isSection('/reports') }">
                <i class="nav-icon bi bi-bar-chart-line"></i>
                <p>{{ $t("Reports") }}</p>
              </router-link>
            </li>
          </template>

          <!-- School structure (tree menu) -->
          <li class="nav-header">{{ $t("SCHOOL") }}</li>
          <li class="nav-item" :class="{ 'menu-open': schoolMenuOpen }">
            <a href="#" class="nav-link" :class="{ active: inSchoolSection }" @click.prevent="schoolMenuOpen = !schoolMenuOpen"
              :aria-expanded="schoolMenuOpen">
              <i class="nav-icon bi bi-mortarboard"></i>
              <p>
                {{ $t("School Management") }}
                <i class="nav-arrow bi bi-chevron-right"></i>
              </p>
            </a>
            <ul v-show="schoolMenuOpen" class="nav nav-treeview">
              <li v-for="item in SCHOOL_MENU" :key="item.name" class="nav-item">
                <router-link :to="{ name: item.name }" class="nav-link" :class="{ active: isSection(item.path) }">
                  <i class="nav-icon bi" :class="item.icon"></i>
                  <p>{{ $t(item.label) }}</p>
                </router-link>
              </li>
            </ul>
          </li>

          <template v-if="adminMenu.length">
            <li class="nav-header">{{ $t("ADMINISTRATION") }}</li>
            <li v-for="item in adminMenu" :key="item.name" class="nav-item">
              <router-link :to="{ name: item.name }" class="nav-link" :class="{ active: isSection(item.path) }">
                <i class="nav-icon bi" :class="item.icon"></i>
                <p>{{ $t(item.label) }}</p>
              </router-link>
            </li>
          </template>

          <li class="nav-header">{{ $t("ACCOUNT") }}</li>
          <li class="nav-item">
            <router-link :to="{ name: 'profile' }" class="nav-link" active-class="active">
              <i class="nav-icon bi bi-person-badge"></i>
              <p>{{ $t("Profile") }}</p>
            </router-link>
          </li>
          <li class="nav-item">
            <a href="#" class="nav-link" @click.prevent="signOut">
              <i class="nav-icon bi bi-box-arrow-right text-danger"></i>
              <p>{{ $t("Logout") }}</p>
            </a>
          </li>
        </ul>
      </nav>
    </div>
  </aside>
</template>

<script setup>
import { computed, ref, watch } from "vue";
import { useRoute } from "vue-router";
import logoUrl from "@/assets/images/Final Logo.png";
import { useSignOut } from "@/functions/signOut";
import { useUserStore } from "@/stores/user";

const route = useRoute();
const userStore = useUserStore();
const signOut = useSignOut();

const SCHOOL_MENU = [
  { name: "branches", path: "/branches", icon: "bi-building", label: "Branch Management" },
  { name: "classrooms", path: "/classrooms", icon: "bi-door-open", label: "Classroom Management" },
  { name: "courses", path: "/courses", icon: "bi-journal-bookmark", label: "Courses & Levels" },
  { name: "terms", path: "/terms", icon: "bi-calendar-range", label: "Academic Terms" },
  { name: "teachers", path: "/teachers", icon: "bi-person-video3", label: "Teacher Management" },
  { name: "schedules", path: "/schedules", icon: "bi-calendar-week", label: "Teaching Schedule" },
];

const ADMIN_MENU = [
  { name: "users", path: "/users", icon: "bi-person-gear", label: "User Management", permission: "users.manage" },
  { name: "roles", path: "/roles", icon: "bi-shield-lock", label: "Roles & Permissions", permission: ["roles.manage", "users.manage"] },
  { name: "settings", path: "/settings", icon: "bi-gear", label: "School Settings", permission: "settings.manage" },
  { name: "audit-logs", path: "/audit-logs", icon: "bi-journal-text", label: "Audit Log", permission: "audit_logs.view" },
];

const adminMenu = computed(() => ADMIN_MENU.filter((item) => userStore.can(item.permission)));

// Sub-pages (create/show/edit) keep their parent menu item highlighted
function isSection(prefix) {
  return route.path === prefix || route.path.startsWith(`${prefix}/`);
}

const inSchoolSection = computed(() => SCHOOL_MENU.some((item) => isSection(item.path)));
const schoolMenuOpen = ref(inSchoolSection.value);

// Re-open the tree when navigating into the section
watch(inSchoolSection, (inside) => {
  if (inside) schoolMenuOpen.value = true;
});
</script>

<style scoped>
/* Brand: round school logo + name, left-aligned with the menu */
.seals-brand {
  display: flex !important;
  align-items: center;
  gap: 0.65rem;
  justify-content: flex-start !important;
  padding: 0.5rem 1rem !important;
  text-decoration: none;
}

.seals-logo {
  float: none !important;
  margin: 0 !important;
  width: 40px;
  height: 40px;
  max-height: none !important;
  flex: 0 0 40px;
  object-fit: contain;
  background: #fff;
  border-radius: 50%;
  padding: 2px;
  opacity: 1 !important;
  box-shadow: 0 0 0 2px rgba(13, 110, 253, 0.55), 0 2px 6px rgba(0, 0, 0, 0.35);
  transition: transform 0.2s ease;
}

.seals-brand:hover .seals-logo {
  transform: scale(1.06);
}

.seals-text {
  display: inline-flex !important;
  flex-direction: column;
  line-height: 1.1;
  min-width: 0;
  margin-left: 0 !important;
}

.seals-name {
  color: #fff;
  font-weight: 700;
  font-size: 1.2rem;
  letter-spacing: 0.18em;
}

/* The name runs out of the S: S -> SE -> SEA -> SEAL -> SEALS, then back to S, continuously */
.seals-track {
  display: block;
}

.seals-name {
  display: inline-block;
  /* S stays visible; the rest is uncovered smoothly to the right, then covered back to the S */
  animation: seals-run 2.8s cubic-bezier(0.45, 0, 0.55, 1) infinite alternate;
  will-change: clip-path;
}

@keyframes seals-run {
  from {
    clip-path: inset(0 78% 0 0);
  }
  to {
    clip-path: inset(0 0 0 0);
  }
}

/* Pause while the mouse is on the logo; no motion for users who ask for less */
.seals-brand:hover .seals-name {
  animation-play-state: paused;
}

@media (prefers-reduced-motion: reduce) {
  .seals-name {
    animation: none;
  }
}

.seals-sub {
  color: rgba(255, 255, 255, 0.6);
  font-size: 0.62rem;
  letter-spacing: 0.02em;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

</style>

<style>
/* Collapsed (mini) sidebar: only the logo, centred; hovering expands it again.
   Not scoped: these depend on <body> classes, which a scoped selector cannot reach. */
body.sidebar-mini.sidebar-collapse .app-sidebar:not(:hover) .seals-brand {
  gap: 0;
  justify-content: center !important;
  padding-left: 0 !important;
  padding-right: 0 !important;
}

body.sidebar-mini.sidebar-collapse .app-sidebar:not(:hover) .seals-logo {
  width: 36px;
  height: 36px;
  flex-basis: 36px;
}
</style>
