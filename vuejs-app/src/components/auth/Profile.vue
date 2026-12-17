<template>
  <main class="app-main">
    <PageHeader :title="$t('Profile')" :breadcrumbs="[{ label: 'Account' }, { label: 'Profile' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <div class="row">
          <!-- Profile photo + summary --->
          <div class="col-xl-4 col-lg-5">
            <div class="card mb-4 profile-card">
              <div class="profile-cover"></div>
              <div class="card-body text-center pt-0">
                <div class="photo-wrap" :class="{ dragging }" @dragover.prevent="dragging = true"
                  @dragleave.prevent="dragging = false" @drop.prevent="onDrop">
                  <UserAvatar :name="userStore.user?.name" :src="userStore.user?.avatar" :size="128" class="profile-photo" />
                  <button type="button" class="photo-button" :title="$t('Change photo')" :aria-label="$t('Change profile photo')"
                    :disabled="savingPhoto" @click="pickPhoto">
                    <span v-if="savingPhoto" class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                    <i v-else class="bi bi-camera-fill"></i>
                  </button>
                  <input ref="photoInput" type="file" class="d-none" :accept="AVATAR_TYPES.join(',')" @change="onPhotoPicked" />
                </div>

                <h4 class="mt-3 mb-0 fw-bold">{{ userStore.user?.name }}</h4>
                <div class="text-secondary">@{{ userStore.user?.username }}</div>
                <div class="d-flex flex-wrap justify-content-center gap-1 mt-2">
                  <span class="badge text-bg-primary"><i class="bi bi-shield-check me-1"></i>{{ $t(userStore.roleName) }}</span>
                  <span v-if="userStore.user?.branch" class="badge text-bg-light border">
                    <i class="bi bi-building me-1"></i>{{ userStore.user.branch.branch_name }}
                  </span>
                </div>

                <div class="d-flex justify-content-center gap-2 mt-3">
                  <button type="button" class="btn btn-sm btn-primary" :disabled="savingPhoto" @click="pickPhoto">
                    <i class="bi bi-upload me-1"></i>{{ $t(userStore.user?.avatar ? "Change Photo" : "Upload Photo") }}
                  </button>
                  <button v-if="userStore.user?.avatar" type="button" class="btn btn-sm btn-outline-danger" :disabled="savingPhoto"
                    @click="removePhoto">
                    <i class="bi bi-trash me-1"></i>{{ $t("Remove") }}
                  </button>
                </div>
                <p class="form-text mb-0 mt-2">{{ $t("PNG, JPEG or WEBP. You can also drag a photo onto the picture.") }}</p>
              </div>
              <ul class="list-group list-group-flush small">
                <li class="list-group-item d-flex justify-content-between">
                  <span class="text-secondary">{{ $t("Status") }}</span><StatusBadge type="user" :status="userStore.user?.status" />
                </li>
                <li v-if="userStore.user?.created_at" class="list-group-item d-flex justify-content-between">
                  <span class="text-secondary">{{ $t("Member since") }}</span><span>{{ formatDate(userStore.user.created_at) }}</span>
                </li>
              </ul>
            </div>
          </div>

          <div class="col-xl-8 col-lg-7">
          <div class="row">
          <!-- Account information -->
          <div class="col-xl-6">
            <form class="card card-primary card-outline mb-4" novalidate @submit.prevent="saveProfile">
              <div class="card-header">
                <h3 class="card-title">{{ $t("Account Information") }}</h3>
              </div>
              <div class="card-body">
                <div class="mb-3">
                  <label for="profileName" class="form-label">{{ $t("Name") }} <span class="text-danger">*</span></label>
                  <input id="profileName" v-model.trim="profile.name" type="text" class="form-control" maxlength="100"
                    :class="{ 'is-invalid': !!profileErrors.name }" />
                  <div class="invalid-feedback">{{ $t(profileErrors.name) }}</div>
                </div>
                <div class="mb-3">
                  <label for="profileUsername" class="form-label">{{ $t("Username") }} <span class="text-danger">*</span></label>
                  <input id="profileUsername" v-model.trim="profile.username" type="text" class="form-control" maxlength="50"
                    autocomplete="username" autocapitalize="none" spellcheck="false" :class="{ 'is-invalid': !!profileErrors.username }" />
                  <div class="invalid-feedback">{{ $t(profileErrors.username) }}</div>
                  <div class="form-text">{{ $t("Used to sign in.") }}</div>
                </div>
                <div class="d-flex gap-2">
                  <span class="text-secondary">{{ $t("Role:") }}</span>
                  <span class="badge text-bg-primary">{{ $t(userStore.roleName) }}</span>
                  <span v-if="userStore.user?.branch" class="badge text-bg-light border">{{ userStore.user.branch.branch_name }}</span>
                </div>
              </div>
              <div class="card-footer text-end">
                <button type="submit" class="btn btn-primary" :disabled="savingProfile">
                  <span v-if="savingProfile" class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>
                  <i v-else class="bi bi-save me-1"></i>{{ $t("Save") }}
                </button>
              </div>
            </form>
          </div>

          <!-- Change password -->
          <div class="col-xl-6">
            <form class="card card-warning card-outline mb-4" novalidate @submit.prevent="savePassword">
              <div class="card-header">
                <h3 class="card-title">{{ $t("Change Password") }}</h3>
              </div>
              <div class="card-body">
                <div class="mb-3">
                  <label for="currentPassword" class="form-label">{{ $t("Current Password") }} <span class="text-danger">*</span></label>
                  <input id="currentPassword" v-model="password.current_password" type="password" class="form-control"
                    autocomplete="current-password" :class="{ 'is-invalid': !!passwordErrors.current_password }" />
                  <div class="invalid-feedback">{{ $t(passwordErrors.current_password) }}</div>
                </div>
                <div class="mb-3">
                  <label for="newPassword" class="form-label">{{ $t("New Password") }} <span class="text-danger">*</span></label>
                  <input id="newPassword" v-model="password.new_password" type="password" class="form-control"
                    autocomplete="new-password" :class="{ 'is-invalid': !!passwordErrors.new_password }" />
                  <div class="invalid-feedback">{{ $t(passwordErrors.new_password) }}</div>
                  <div class="form-text">{{ $t("At least 8 characters, including letters and numbers.") }}</div>
                </div>
                <div class="mb-3">
                  <label for="confirmPassword" class="form-label">{{ $t("Confirm New Password") }} <span class="text-danger">*</span></label>
                  <input id="confirmPassword" v-model="password.new_password_confirmation" type="password"
                    class="form-control" autocomplete="new-password"
                    :class="{ 'is-invalid': !!passwordErrors.new_password_confirmation }" />
                  <div class="invalid-feedback">{{ $t(passwordErrors.new_password_confirmation) }}</div>
                </div>
                <p class="text-secondary small mb-0">{{ $t("Changing your password signs you out on all other devices.") }}</p>
              </div>
              <div class="card-footer text-end">
                <button type="submit" class="btn btn-warning" :disabled="savingPassword">
                  <span v-if="savingPassword" class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>
                  <i v-else class="bi bi-key me-1"></i>{{ $t("Change Password") }}
                </button>
              </div>
            </form>
          </div>
          </div>
          </div>
        </div>
      </div>
    </div>
  </main>
</template>

<script setup>
import { reactive, ref } from "vue";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import StatusBadge from "@/components/includes/controls/StatusBadge.vue";
import UserAvatar from "@/components/includes/controls/UserAvatar.vue";
import { apiChangePassword, apiDeleteAvatar, apiUpdateAvatar, apiUpdateProfile } from "@/functions/api/auth";
import { formatDate } from "@/functions/format";
import { AVATAR_TYPES, fileToAvatarDataUrl } from "@/functions/image";
import { applyValidationErrors, clearErrors } from "@/functions/status";
import { ConfirmModal, ErrorModal, MessageModal, ToastMessage } from "@/functions/swal";
import { useUserStore } from "@/stores/user";

const userStore = useUserStore();

/* ---------------- Profile photo ---------------- */
const photoInput = ref(null);
const savingPhoto = ref(false);
const dragging = ref(false);

function pickPhoto() {
  photoInput.value?.click();
}

function onPhotoPicked(event) {
  const file = event.target.files?.[0];
  event.target.value = ""; // picking the same file again still triggers change
  if (file) uploadPhoto(file);
}

function onDrop(event) {
  dragging.value = false;
  const file = event.dataTransfer?.files?.[0];
  if (file) uploadPhoto(file);
}

async function uploadPhoto(file) {
  if (savingPhoto.value) return;
  savingPhoto.value = true;
  try {
    // Resized in the browser to a 256x256 JPEG before upload
    const dataUrl = await fileToAvatarDataUrl(file);
    const { data } = await apiUpdateAvatar(dataUrl);
    userStore.setUser(data.user);
    ToastMessage("success", data.message);
  } catch (error) {
    if (error.response) ErrorModal(error);
    else MessageModal({ icon: "warning", title: "Photo not uploaded", text: error.message });
  } finally {
    savingPhoto.value = false;
  }
}

async function removePhoto() {
  const confirmed = await ConfirmModal({ title: "Remove profile photo?", text: "Your initials will be shown instead.", confirmButtonText: "Yes, remove" });
  if (!confirmed) return;
  savingPhoto.value = true;
  try {
    const { data } = await apiDeleteAvatar();
    userStore.setUser(data.user);
    ToastMessage("success", data.message);
  } catch (error) {
    ErrorModal(error);
  } finally {
    savingPhoto.value = false;
  }
}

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

<style scoped>
.profile-card {
  overflow: hidden;
}

.profile-cover {
  height: 96px;
  background:
    radial-gradient(circle at 85% -30%, rgba(255, 255, 255, 0.2), transparent 50%),
    linear-gradient(120deg, #2160c4 0%, #163f86 60%, #0d2147 100%);
}

.photo-wrap {
  position: relative;
  display: inline-block;
  margin-top: -64px;
  border-radius: 50%;
  padding: 5px;
  background: #fff;
  box-shadow: 0 6px 18px rgba(16, 24, 40, 0.15);
  transition: box-shadow 0.15s ease;
}

.photo-wrap.dragging {
  box-shadow: 0 0 0 4px rgba(var(--seals-primary-rgb), 0.45);
}

.photo-button {
  position: absolute;
  right: 4px;
  bottom: 4px;
  width: 2.4rem;
  height: 2.4rem;
  border-radius: 50%;
  border: 3px solid #fff;
  background: var(--seals-primary);
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
  transition: background-color 0.15s ease, transform 0.15s ease;
}

.photo-button:hover:not(:disabled) {
  background: var(--seals-primary-dark);
  transform: scale(1.06);
}
</style>
