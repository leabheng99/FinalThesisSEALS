<template>
  <div class="login-wrap">
    <div class="login-card card">
      <!-- School logo (banner) -->
      <div class="login-logo">
        <img :src="logoUrl" alt="Southeast Asia Language School" />
      </div>

      <div class="card-body px-4 pb-3">
        <p class="text-center mb-4 login-msg">Sign in to start your session</p>

        <div v-if="sessionMessage" class="alert alert-warning py-2 small" role="alert">
          {{ sessionMessage }}
        </div>

        <form novalidate @submit.prevent="submit">
          <div class="input-group has-validation">
            <input id="loginUsername" v-model.trim="form.username" type="text" class="form-control" placeholder="Username"
              autocomplete="username" autocapitalize="none" spellcheck="false" aria-label="Username"
              :class="{ 'is-invalid': !!errors.username }" :disabled="submitting" />
            <span class="input-group-text"><i class="bi bi-person-fill"></i></span>
            <div class="invalid-feedback" role="alert">{{ errors.username }}</div>
          </div>

          <div class="input-group has-validation mt-3">
            <input id="loginPassword" v-model="form.password" :type="showPassword ? 'text' : 'password'" class="form-control"
              placeholder="Password" autocomplete="current-password" aria-label="Password"
              :class="{ 'is-invalid': !!errors.password }" :disabled="submitting" />
            <button type="button" class="input-group-text" :title="showPassword ? 'Hide password' : 'Show password'"
              :aria-label="showPassword ? 'Hide password' : 'Show password'" @click="showPassword = !showPassword">
              <i class="bi" :class="showPassword ? 'bi-unlock-fill' : 'bi-lock-fill'"></i>
            </button>
            <div class="invalid-feedback" role="alert">{{ errors.password }}</div>
          </div>

          <div class="d-flex align-items-center justify-content-between mt-3">
            <a href="#" class="small" @click.prevent="forgotPassword">Forgot password?</a>
            <button type="submit" class="btn btn-primary px-4" :disabled="submitting">
              <span v-if="submitting" class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>
              {{ submitting ? "Signing in..." : "Sign In" }}
            </button>
          </div>
        </form>

        <hr class="mt-4 mb-3" />
        <p class="text-center small mb-0 copyright">
          <strong>Copyright © {{ year }} <span class="text-primary">Southeast Asia Language School</span>.</strong><br />
          All rights reserved.
        </p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, reactive, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import logoUrl from "@/assets/images/Logo(1).png";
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
const year = new Date().getFullYear();

const sessionMessage = computed(() =>
  route.query.redirect ? "Please sign in to continue." : ""
);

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
    ToastMessage("success", `Welcome, ${data.user.name}!`);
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
  padding: 1rem;
  background: #e9ecef;
}

.login-card {
  width: 100%;
  max-width: 410px;
  border: 0;
  border-top: 3px solid var(--bs-primary);
  border-radius: 0.375rem;
  box-shadow: 0 0 1px rgba(0, 0, 0, 0.125), 0 1px 3px rgba(0, 0, 0, 0.2);
  background: #fff;
}

.login-logo {
  padding: 1rem 1.25rem;
  border-bottom: 1px solid #dee2e6;
  text-align: center;
}

.login-logo img {
  max-width: 100%;
  max-height: 72px;
  object-fit: contain;
}

.login-msg {
  color: #212529;
}

.input-group-text {
  background: #e9ecef;
  color: #495057;
  min-width: 2.6rem;
  justify-content: center;
}

button.input-group-text {
  border: var(--bs-border-width) solid var(--bs-border-color);
}

.copyright {
  color: #212529;
}
</style>
