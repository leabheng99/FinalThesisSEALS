// Bootstrap 5 JS (ES module, registers the data-bs-* API for dropdowns/modals)
import 'bootstrap';
import './main.css';

import { createApp, watch } from 'vue';
import { createPinia } from 'pinia';
import piniaPluginPersistedstate from 'pinia-plugin-persistedstate';
import App from './App.vue';
import router from './router';
import { useUserStore } from '@/stores/user';
import { setupHttpAuth } from '@/functions/api/http';
import i18n, { locale, t } from '@/i18n';

const app = createApp(App);

const pinia = createPinia();
pinia.use(piniaPluginPersistedstate);
app.use(pinia);
app.use(i18n);

const userStore = useUserStore();

// Attach the Sanctum token to API calls and handle expired/revoked sessions in one place
setupHttpAuth({
  getToken: () => userStore.token,
  onUnauthorized: () => {
    userStore.reset();
    const current = router.currentRoute.value;
    if (current.meta.requiresAuth) {
      router.replace({ name: 'auth.signin', query: { redirect: current.fullPath } });
    }
  },
});

router.beforeEach(async (to) => {
  // Validate a stored token once per page load (also refreshes role/status)
  if (userStore.token && !userStore.verified) {
    await userStore.verify();
  }

  if (to.meta.requiresAuth && !userStore.isAuthenticated) {
    return { name: 'auth.signin', query: to.fullPath !== '/dashboard' ? { redirect: to.fullPath } : {} };
  }
  if (to.meta.guestOnly && userStore.isAuthenticated) {
    return { name: 'dashboard' };
  }
  if (to.meta.permission && !userStore.can(to.meta.permission)) {
    return { name: 'dashboard' };
  }
});

// Browser tab title, in the chosen language (also refreshed when the language changes)
function updateTitle(to = router.currentRoute.value) {
  const appName = t(import.meta.env.VITE_APP_NAME || "School Management System");
  document.title = to.meta.title ? `${t(to.meta.title)} | ${appName}` : appName;
}
router.afterEach((to) => updateTitle(to));
watch(locale, () => updateTitle());

app.use(router);
app.mount('#app');
