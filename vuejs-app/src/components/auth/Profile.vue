<template>
  <main class="app-main">
    <PageHeader title="Profile" :breadcrumbs="[{ label: 'Account' }, { label: 'Profile' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <div class="row">
          <!-- Account information -->
          <div class="col-lg-6">
            <form class="card card-primary card-outline mb-4" novalidate @submit.prevent="saveProfile">
              <div class="card-header">
                <h3 class="card-title">Account Information</h3>
              </div>
              <div class="card-body">
                <div class="mb-3">
                  <label for="profileName" class="form-label">Name <span class="text-danger">*</span></label>
                  <input id="profileName" v-model.trim="profile.name" type="text" class="form-control" maxlength="100"
                    :class="{ 'is-invalid': !!profileErrors.name }" />
                  <div class="invalid-feedback">{{ profileErrors.name }}</div>
                </div>
                <div class="mb-3">
                  <label for="profileUsername" class="form-label">Username <span class="text-danger">*</span></label>
                  <input id="profileUsername" v-model.trim="profile.username" type="text" class="form-control" maxlength="50"
                    autocomplete="username" autocapitalize="none" spellcheck="false" :class="{ 'is-invalid': !!profileErrors.username }" />
                  <div class="invalid-feedback">{{ profileErrors.username }}</div>
                  <div class="form-text">Used to sign in.</div>
                </div>
                <div class="d-flex gap-2">
                  <span class="text-secondary">Role:</span>
                  <span class="badge text-bg-primary">{{ userStore.roleName }}</span>
                  <span v-if="userStore.user?.branch" class="badge text-bg-light border">{{ userStore.user.branch.branch_name }}</span>
                </div>
              </div>
              <div class="card-footer text-end">
                <button type="submit" class="btn btn-primary" :disabled="savingProfile">
                  <span v-if="savingProfile" class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>
                  <i v-else class="bi bi-save me-1"></i>Save
                </button>
              </div>
            </form>
          </div>

          <!-- Change password -->
          <div class="col-lg-6">
            <form class="card card-warning card-outline mb-4" novalidate @submit.prevent="savePassword">
              <div class="card-header">
                <h3 class="card-title">Change Password</h3>
              </div>
              <div class="card-body">
                <div class="mb-3">
                  <label for="currentPassword" class="form-label">Current Password <span class="text-danger">*</span></label>
                  <input id="currentPassword" v-model="password.current_password" type="password" class="form-control"
                    autocomplete="current-password" :class="{ 'is-invalid': !!passwordErrors.current_password }" />
                  <div class="invalid-feedback">{{ passwordErrors.current_password }}</div>
                </div>
                <div class="mb-3">
                  <label for="newPassword" class="form-label">New Password <span class="text-danger">*</span></label>
                  <input id="newPassword" v-model="password.new_password" type="password" class="form-control"
                    autocomplete="new-password" :class="{ 'is-invalid': !!passwordErrors.new_password }" />
                  <div class="invalid-feedback">{{ passwordErrors.new_password }}</div>
                  <div class="form-text">At least 8 characters, including letters and numbers.</div>
                </div>
                <div class="mb-3">
                  <label for="confirmPassword" class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                  <input id="confirmPassword" v-model="password.new_password_confirmation" type="password"
                    class="form-control" autocomplete="new-password"
                    :class="{ 'is-invalid': !!passwordErrors.new_password_confirmation }" />
                  <div class="invalid-feedback">{{ passwordErrors.new_password_confirmation }}</div>
                </div>
                <p class="text-secondary small mb-0">Changing your password signs you out on all other devices.</p>
              </div>
              <div class="card-footer text-end">
                <button type="submit" class="btn btn-warning" :disabled="savingPassword">
                  <span v-if="savingPassword" class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>
                  <i v-else class="bi bi-key me-1"></i>Change Password
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </main>
</template>

<script setup>
import { reactive, ref } from "vue";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import { apiChangePassword, apiUpdateProfile } from "@/functions/api/auth";
import { applyValidationErrors, clearErrors } from "@/functions/status";
import { ErrorModal, ToastMessage } from "@/functions/swal";
import { useUserStore } from "@/stores/user";

const userStore = useUserStore();

const profile = reactive({ name: userStore.user?.name || "", username: userStore.user?.username || "" });
const profileErrors = reactive({ name: "", username: "" });
const savingProfile = ref(false);

const password = reactive({ current_password: "", new_password: "", new_password_confirmation: "" });
const passwordErrors = reactive({ current_password: "", new_password: "", new_password_confirmation: "" });
const savingPassword = ref(false);

async function saveProfile() {
  if (savingProfile.value) return;
  clearErrors(profileErrors);
  if (!profile.name) profileErrors.name = "The name field is required.";
  if (!profile.username) profileErrors.username = "The username field is required.";
  else if (!/^[A-Za-z0-9._-]{3,50}$/.test(profile.username)) profileErrors.username = "3–50 letters, numbers, dots, dashes or underscores (no spaces).";
  if (profileErrors.name || profileErrors.username) return;

  savingProfile.value = true;
  try {
    const { data } = await apiUpdateProfile({ ...profile });
    userStore.setUser(data.user);
    ToastMessage("success", data.message);
  } catch (error) {
    if (error.response?.status === 422) applyValidationErrors(profileErrors, error.response.data);
    else ErrorModal(error);
  } finally {
    savingProfile.value = false;
  }
}

async function savePassword() {
  if (savingPassword.value) return;
  clearErrors(passwordErrors);
  if (!password.current_password) passwordErrors.current_password = "The current password field is required.";
  if (!password.new_password) passwordErrors.new_password = "The new password field is required.";
  else if (password.new_password !== password.new_password_confirmation)
    passwordErrors.new_password_confirmation = "The password confirmation does not match.";
  if (Object.values(passwordErrors).some(Boolean)) return;

  savingPassword.value = true;
  try {
    const { data } = await apiChangePassword({ ...password });
    Object.assign(password, { current_password: "", new_password: "", new_password_confirmation: "" });
    ToastMessage("success", data.message);
  } catch (error) {
    if (error.response?.status === 422) applyValidationErrors(passwordErrors, error.response.data);
    else ErrorModal(error);
  } finally {
    savingPassword.value = false;
  }
}
</script>
