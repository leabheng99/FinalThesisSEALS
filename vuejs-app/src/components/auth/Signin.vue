<template>
  <div class="login-wrap">
    <div class="login-lang">
      <LanguageSwitcher />
    </div>

    <div class="login-box">
      <div class="card card-outline card-primary login-card">
        <!-- School logo: Khmer and English names, as on the letterhead -->
        <div class="card-header text-center">
          <img :src="logoUrl" :alt="$t('Southeast Asia Language School')" class="login-logo" />
        </div>

        <div class="card-body">
          <p class="login-box-msg">{{ $t("Sign in to start your session") }}</p>

          <div v-if="sessionMessage" class="alert alert-warning login-alert" role="alert">
            <i class="bi bi-info-circle me-1"></i>{{ sessionMessage }}
          </div>

          <form novalidate @submit.prevent="submit">
            <div class="mb-3">
              <label for="loginUsername" class="visually-hidden">{{ $t("Username") }}</label>
              <div class="input-group has-validation">
                <input id="loginUsername" ref="usernameInput" v-model.trim="form.username" type="text"
                  class="form-control" :placeholder="$t('Username')" autocomplete="username"
                  autocapitalize="none" spellcheck="false" :class="{ 'is-invalid': !!errors.username }"
                  :aria-invalid="!!errors.username" aria-describedby="loginUsernameError" :disabled="submitting" />
                <span class="input-group-text" aria-hidden="true"><i class="bi bi-person-fill"></i></span>
                <div id="loginUsernameError" class="invalid-feedback" role="alert">{{ $t(errors.username) }}</div>
              </div>
            </div>

            <div class="mb-1">
              <label for="loginPassword" class="visually-hidden">{{ $t("Password") }}</label>
              <div class="input-group has-validation">
                <input id="loginPassword" v-model="form.password" :type="showPassword ? 'text' : 'password'"
                  class="form-control" :placeholder="$t('Password')" autocomplete="current-password"
                  :class="{ 'is-invalid': !!errors.password }" :aria-invalid="!!errors.password"
                  aria-describedby="loginPasswordError loginCapsLock" :disabled="submitting"
                  @keydown="checkCapsLock" @keyup="checkCapsLock" @blur="capsLockOn = false" />
                <!-- The lock doubles as the show / hide password button -->
                <button type="button" class="input-group-text toggle-password"
                  :title="$t(showPassword ? 'Hide password' : 'Show password')"
                  :aria-label="$t(showPassword ? 'Hide password' : 'Show password')" :aria-pressed="showPassword"
                  @click="showPassword = !showPassword">
                  <i class="bi" :class="showPassword ? 'bi-unlock-fill' : 'bi-lock-fill'"></i>
                </button>
                <div id="loginPasswordError" class="invalid-feedback" role="alert">{{ $t(errors.password) }}</div>
              </div>
            </div>
            <div id="loginCapsLock" class="caps-warning" aria-live="polite">
              <template v-if="capsLockOn"><i class="bi bi-capslock-fill me-1"></i>{{ $t("Caps Lock is on") }}</template>
            </div>

            <div class="d-flex align-items-center justify-content-between gap-3">
              <a href="#" class="text-decoration-none" @click.prevent="forgotPassword">{{ $t("Forgot password?") }}</a>
              <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold" :disabled="submitting">
                <span v-if="submitting" class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
                {{ $t(submitting ? "Signing in..." : "Sign In") }}
              </button>
            </div>
          </form>

          <hr class="my-3" />

          <p class="copyright">
            <strong>&copy; {{ year }} <span class="text-primary">{{ $t("Southeast Asia Language School") }}</span></strong><br />
            {{ $t("All rights reserved.") }}
          </p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { t } from "@/i18n";
import { computed, onMounted, reactive, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import logoUrl from "@/assets/images/Logo(1).png";
import LanguageSwitcher from "@/components/includes/controls/LanguageSwitcher.vue";
import { useUserStore } from "@/stores/user";
import { applyValidationErrors, clearErrors } from "@/functions/status";
import { CloseModal, ErrorModal, LoadingModal, MessageModal, ToastMessage, waitForLoading } from "@/functions/swal";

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
  LoadingModal();
  try {
    const data = await userStore.signIn({ ...form });
    form.password = "";
    // Let the loading popup spin a moment; the welcome toast then replaces it
    await waitForLoading();
    ToastMessage("success", t("Welcome, {name}!", { name: data.user.name }));
    router.replace(safeRedirect());
  } catch (error) {
    await CloseModal();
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
/* AdminLTE classic login: one compact card with a blue top border on a light grey page */
.login-wrap {
  position: relative;
  min-height: 100vh;
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 4rem 1rem 2rem;
  background: #eef1f5;
}

.login-lang {
  position: absolute;
  top: 1rem;
  right: 1rem;
}

.login-box {
  width: 100%;
  max-width: 410px;
}

.login-card {
  border: 0;
  border-top: 3px solid var(--seals-primary, #2160c4);
  border-radius: 0.5rem;
  box-shadow: 0 1px 2px rgba(16, 24, 40, 0.06), 0 10px 28px rgba(16, 24, 40, 0.08);
}

.login-card .card-header {
  background: #fff;
  padding: 1.15rem 1.5rem;
  border-bottom: 1px solid #eef0f3;
}

.login-logo {
  max-width: 100%;
  max-height: 60px;
  object-fit: contain;
}

.login-card .card-body {
  padding: 1.5rem 1.75rem 1.25rem;
}

.login-box-msg {
  text-align: center;
  font-size: 1rem;
  color: var(--bs-secondary-color);
  margin-bottom: 1.1rem;
}

.login-alert {
  padding: 0.45rem 0.75rem;
  margin-bottom: 0.85rem;
  font-size: 0.85rem;
}

.form-control {
  font-size: 1rem;
  padding: 0.6rem 0.9rem;
}

.input-group-text {
  min-width: 2.85rem;
  justify-content: center;
  background-color: #f3f5f8;
  color: #6b7280;
  font-size: 0.95rem;
}

.form-control:focus + .input-group-text {
  border-color: #86a8e0;
  color: var(--seals-primary, #2160c4);
}

.toggle-password {
  cursor: pointer;
}

.toggle-password:hover,
.toggle-password:focus-visible {
  color: var(--seals-primary, #2160c4);
}

.caps-warning {
  min-height: 1.25rem;
  margin-bottom: 0.4rem;
  font-size: 0.8rem;
  font-weight: 600;
  color: #b45309;
}

.copyright {
  margin: 0;
  text-align: center;
  font-size: 0.85rem;
  color: var(--bs-secondary-color);
}
</style>
