<template>
  <div class="login-wrap">
    <div class="login-shell">
      <!-- Brand panel (wide screens only) -->
      <section class="login-brand d-none d-lg-flex" aria-hidden="true">
        <div class="brand-inner">
          <div class="brand-logo-badge"><img :src="roundLogoUrl" alt="" /></div>
          <h1 class="brand-title">សាលាភាសាអាស៊ីអាគ្នេយ៍</h1>
          <!-- Khmer name above, English name below: both always shown -->
          <p class="brand-subtitle">Southeast Asia Language School</p>
          <ul class="brand-points">
            <li><i class="bi bi-people"></i>{{ $t("Students, classes & enrollment") }}</li>
            <li><i class="bi bi-cash-coin"></i>{{ $t("Payments & invoices") }}</li>
            <li><i class="bi bi-bar-chart-line"></i>{{ $t("Reports in one place") }}</li>
          </ul>
        </div>
      </section>

      <!-- Sign-in form -->
      <section class="login-panel">
        <div class="login-lang">
          <LanguageSwitcher />
        </div>
        <div class="login-logo d-lg-none">
          <img :src="logoUrl" :alt="$t('Southeast Asia Language School')" />
        </div>

        <h2 class="login-title">{{ $t("Welcome back") }}</h2>
        <p class="login-msg">{{ $t("Sign in to start your session") }}</p>

        <div v-if="sessionMessage" class="alert alert-warning py-2 small" role="alert">
          <i class="bi bi-info-circle me-1"></i>{{ sessionMessage }}
        </div>

        <form novalidate @submit.prevent="submit">
          <div class="mb-3">
            <label for="loginUsername" class="form-label">{{ $t("Username") }}</label>
            <div class="field">
              <i class="bi bi-person field-icon" aria-hidden="true"></i>
              <input id="loginUsername" ref="usernameInput" v-model.trim="form.username" type="text"
                class="form-control form-control-lg" :placeholder="$t('Enter your username')" autocomplete="username"
                autocapitalize="none" spellcheck="false" :class="{ 'is-invalid': !!errors.username }"
                :aria-invalid="!!errors.username" aria-describedby="loginUsernameError" :disabled="submitting" />
              <div id="loginUsernameError" class="invalid-feedback" role="alert">{{ $t(errors.username) }}</div>
            </div>
          </div>

          <div class="mb-1">
            <label for="loginPassword" class="form-label">{{ $t("Password") }}</label>
            <div class="field">
              <i class="bi bi-lock field-icon" aria-hidden="true"></i>
              <input id="loginPassword" v-model="form.password" :type="showPassword ? 'text' : 'password'"
                class="form-control form-control-lg with-toggle" :placeholder="$t('Enter your password')"
                autocomplete="current-password" :class="{ 'is-invalid': !!errors.password }"
                :aria-invalid="!!errors.password" aria-describedby="loginPasswordError loginCapsLock"
                :disabled="submitting" @keydown="checkCapsLock" @keyup="checkCapsLock" @blur="capsLockOn = false" />
              <button type="button" class="toggle-password" :title="$t(showPassword ? 'Hide password' : 'Show password')"
                :aria-label="$t(showPassword ? 'Hide password' : 'Show password')" :aria-pressed="showPassword"
                @click="showPassword = !showPassword">
                <i class="bi" :class="showPassword ? 'bi-eye-slash' : 'bi-eye'"></i>
              </button>
              <div id="loginPasswordError" class="invalid-feedback" role="alert">{{ $t(errors.password) }}</div>
            </div>
            <div id="loginCapsLock" class="caps-warning" aria-live="polite">
              <template v-if="capsLockOn"><i class="bi bi-capslock-fill me-1"></i>{{ $t("Caps Lock is on") }}</template>
            </div>
          </div>

          <div class="d-flex justify-content-end mb-3">
            <a href="#" class="small fw-semibold" @click.prevent="forgotPassword">{{ $t("Forgot password?") }}</a>
          </div>

          <button type="submit" class="btn btn-primary btn-lg w-100" :disabled="submitting">
            <span v-if="submitting" class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
            <i v-else class="bi bi-box-arrow-in-right me-2" aria-hidden="true"></i>
            {{ $t(submitting ? "Signing in..." : "Sign In") }}
          </button>
        </form>

        <p class="copyright">
          &copy; {{ year }} <span class="text-primary fw-semibold">{{ $t("Southeast Asia Language School") }}</span>{{ $t(". All rights reserved.") }}
        </p>
      </section>
    </div>
  </div>
</template>

<script setup>
import { t } from "@/i18n";
import { computed, onMounted, reactive, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import logoUrl from "@/assets/images/Logo(1).png";
import roundLogoUrl from "@/assets/images/Final Logo.png";
import LanguageSwitcher from "@/components/includes/controls/LanguageSwitcher.vue";
import { useUserStore } from "@/stores/user";
import { applyValidationErrors, clearErrors } from "@/functions/status";
import { ErrorModal, MessageModal, ToastMessage } from "@/functions/swal";

const route = useRoute();
const router = useRouter();
const userStore = useUserStore();

const form = reactive({ username: "", password: "" });
const errors = reactive({ username: "", password: "" });
const submitting = ref(false);
const showPassword = ref(false);
const capsLockOn = ref(false);
const usernameInput = ref(null);
const year = new Date().getFullYear();

const sessionMessage = computed(() =>
  route.query.redirect ? t("Please sign in to continue.") : ""
);

onMounted(() => usernameInput.value?.focus());

// Many wrong-password attempts come from Caps Lock: warn while the password is being typed
function checkCapsLock(event) {
  capsLockOn.value = !!event.getModifierState?.("CapsLock");
}

function validate() {
  clearErrors(errors);
  if (!form.username) errors.username = "The username field is required.";
  if (!form.password) errors.password = "The password field is required.";
  return !errors.username && !errors.password;
}

// Passwords are reset by an administrator (User Management); there is no e-mail reset
function forgotPassword() {
  MessageModal({
    icon: "info",
    title: "Forgot password?",
    html: "សូមទាក់ទងអ្នកគ្រប់គ្រងប្រព័ន្ធ ដើម្បីកំណត់ពាក្យសម្ងាត់ថ្មី។<br><small>Please contact your administrator to reset your password.</small>",
  });
}

// Only follow internal redirects (never "//evil.com" or absolute URLs)
function safeRedirect() {
  const target = route.query.redirect;
  return typeof target === "string" && target.startsWith("/") && !target.startsWith("//") ? target : "/dashboard";
}

async function submit() {
  if (submitting.value || !validate()) return;
  submitting.value = true;
  try {
    const data = await userStore.signIn({ ...form });
    form.password = "";
    ToastMessage("success", t("Welcome, {name}!", { name: data.user.name }));
    router.replace(safeRedirect());
  } catch (error) {
    const status = error.response?.status;
    if (status === 422) {
      applyValidationErrors(errors, error.response.data);
    } else if (status === 429) {
      errors.username = "Too many sign-in attempts. Please wait a minute and try again.";
    } else {
      ErrorModal(error);
    }
  } finally {
    submitting.value = false;
  }
}
</script>

<style scoped>
.login-wrap {
  min-height: 100vh;
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1.5rem 1rem;
  background:
    radial-gradient(circle at 15% 20%, rgba(33, 96, 196, 0.18), transparent 45%),
    radial-gradient(circle at 85% 80%, rgba(220, 38, 38, 0.08), transparent 40%),
    #eef2f8;
}

.login-shell {
  width: 100%;
  max-width: 940px;
  display: flex;
  background: #fff;
  border-radius: 1.25rem;
  overflow: hidden;
  box-shadow: 0 24px 60px rgba(16, 24, 40, 0.16);
}

/* Left: school brand */
.login-brand {
  flex: 1 1 50%;
  align-items: center;
  justify-content: center;
  padding: 3rem 2.5rem;
  color: #fff;
  background:
    radial-gradient(circle at 20% 15%, rgba(255, 255, 255, 0.14), transparent 40%),
    linear-gradient(150deg, #2160c4 0%, #163f86 55%, #0d2147 100%);
}

.brand-inner {
  max-width: 340px;
  text-align: center;
}

.brand-logo-badge {
  width: 112px;
  height: 112px;
  margin: 0 auto 1.5rem;
  border-radius: 50%;
  background: #fff;
  padding: 6px;
  box-shadow: 0 0 0 6px rgba(255, 255, 255, 0.15), 0 12px 30px rgba(0, 0, 0, 0.25);
}

.brand-logo-badge img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.brand-title {
  font-family: "Moul", "Noto Sans Khmer", serif;
  font-size: 1.3rem;
  font-weight: 400;
  line-height: 1.9;
  margin-bottom: 0.25rem;
}

.brand-subtitle {
  font-size: 1rem;
  letter-spacing: 0.04em;
  opacity: 0.85;
  margin-bottom: 2rem;
}

.brand-points {
  list-style: none;
  padding: 0;
  margin: 0;
  text-align: left;
  display: inline-flex;
  flex-direction: column;
  gap: 0.75rem;
}

.brand-points li {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  font-size: 0.95rem;
  opacity: 0.92;
}

.brand-points i {
  width: 2rem;
  height: 2rem;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 0.5rem;
  background: rgba(255, 255, 255, 0.14);
}

/* Right: form */
.login-panel {
  flex: 1 1 50%;
  position: relative;
  padding: 3rem 2.75rem 2rem;
  display: flex;
  flex-direction: column;
  justify-content: center;
}

.login-lang {
  position: absolute;
  top: 1rem;
  right: 1rem;
}

.login-logo {
  text-align: center;
  margin-bottom: 1.5rem;
}

.login-logo img {
  max-width: 100%;
  max-height: 72px;
  object-fit: contain;
}

.login-title {
  font-size: 1.6rem;
  font-weight: 700;
  color: #111827;
  margin-bottom: 0.25rem;
}

.login-msg {
  color: var(--bs-secondary-color);
  margin-bottom: 1.75rem;
}

.field {
  position: relative;
}

/* Icons sit inside the input, aligned to the first line (the error text below does not move them) */
.field-icon {
  position: absolute;
  left: 0.95rem;
  top: 0;
  height: calc(1.5em + 1rem + 2px);
  display: flex;
  align-items: center;
  color: #94a3b8;
  font-size: 1.1rem;
  pointer-events: none;
  z-index: 3;
}

.field .form-control {
  padding-left: 2.75rem;
  font-size: 1rem;
  background-color: #f8fafc;
}

.field .form-control:focus {
  background-color: #fff;
}

.field .form-control.with-toggle {
  padding-right: 3rem;
}

/* Keep room for the eye button when Bootstrap adds its invalid icon */
.field .form-control.with-toggle.is-invalid {
  padding-right: 4.75rem;
  background-position: right 3rem center;
}

.toggle-password {
  position: absolute;
  right: 0.35rem;
  top: 0;
  height: calc(1.5em + 1rem + 2px);
  width: 2.5rem;
  border: 0;
  background: transparent;
  color: #64748b;
  font-size: 1.1rem;
  border-radius: 0.5rem;
  z-index: 3;
}

.toggle-password:hover {
  color: var(--seals-primary);
}

.caps-warning {
  min-height: 1.5rem;
  font-size: 0.85rem;
  font-weight: 600;
  color: #b45309;
  padding-top: 0.3rem;
}

.copyright {
  margin: 2rem 0 0;
  text-align: center;
  font-size: 0.8rem;
  color: var(--bs-secondary-color);
}

@media (max-width: 991.98px) {
  .login-shell {
    max-width: 440px;
  }

  .login-panel {
    padding: 2.25rem 1.75rem 1.5rem;
  }

  .login-title,
  .login-msg {
    text-align: center;
  }
}
</style>
