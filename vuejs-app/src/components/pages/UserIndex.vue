<template>
  <main class="app-main">
    <PageHeader :title="$t('User Management')" :breadcrumbs="[{ label: 'Administration' }, { label: 'Users' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <CustomTablePaginated :title="$t('Users')" :columns="columns" :items="items" :loading="loading"
          empty-text="No users found." search-placeholder="Name or username..."
          v-model:current-page="currentPage" v-model:page-size="pageSize" v-model:last-page="lastPage"
          v-model:total="total" v-model:keyword="keyword" @search="onSearch">
          <template #tools>
            <select v-model="filters.role_id" class="form-select" style="width: auto" :aria-label="$t('Filter by role')">
              <option value="">{{ $t("All roles") }}</option>
              <option v-for="r in roles" :key="r.id" :value="r.id">{{ $t(r.name) }}</option>
            </select>
            <select v-model="filters.branch_id" class="form-select" style="width: auto" :aria-label="$t('Filter by branch')">
              <option value="">{{ $t("All branches") }}</option>
              <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.branch_name }}</option>
            </select>
            <select v-model="filters.status" class="form-select" style="width: auto" :aria-label="$t('Filter by status')">
              <option value="">{{ $t("All statuses") }}</option>
              <option v-for="s in USER_STATUSES" :key="s.value" :value="s.value">{{ $t(s.label) }}</option>
            </select>
            <button type="button" class="btn btn-success text-nowrap" @click="openModal()">
              <i class="bi bi-plus-lg me-1"></i>{{ $t("Add User") }}
            </button>
          </template>

          <template #cell-no="{ index }">{{ rowNumber(index) }}</template>
          <template #cell-name="{ item }">
            <div class="d-flex align-items-center gap-2">
              <UserAvatar :name="item.name" :src="item.avatar" :size="32" :variant="ROLE_BADGES[item.role?.slug] || 'secondary'" />
              <span>{{ item.name }}</span>
              <span v-if="item.id === userStore.user?.id" class="badge text-bg-light border">{{ $t("you") }}</span>
            </div>
          </template>
          <template #cell-role="{ item }">
            <span class="badge" :class="`text-bg-${ROLE_BADGES[item.role?.slug] || 'secondary'}`">{{ $t(item.role?.name || "-") }}</span>
          </template>
          <template #cell-branch="{ item }">
            <span v-if="item.branch">{{ item.branch.branch_name }}</span>
            <span v-else-if="item.role?.slug === 'director'">{{ $t("All branches") }}</span>
            <span v-else class="badge text-bg-warning">{{ $t("Not assigned") }}</span>
          </template>
          <template #cell-teacher="{ item }">{{ $t(item.teacher?.full_name || "-") }}</template>
          <template #cell-status="{ item }"><StatusBadge type="user" :status="item.status" /></template>
          <template #cell-created_at="{ item }">{{ formatDateTime(item.created_at) }}</template>
          <template #cell-actions="{ item }">
            <div class="btn-group btn-group-sm" role="group" :aria-label="`Actions for ${item.name}`">
              <button type="button" class="btn btn-outline-secondary" :title="$t('Edit')" :disabled="lockedDirector(item)" @click="openModal(item)">
                <i class="bi bi-pencil"></i>
              </button>
              <button type="button" class="btn" :disabled="isSelf(item) || lockedDirector(item) || busyId === item.id"
                :class="item.status === 'ENABLED' ? 'btn-outline-warning' : 'btn-outline-success'"
                :title="$t(item.status === 'ENABLED' ? 'Disable' : 'Enable')" @click="toggleStatus(item)">
                <i class="bi" :class="item.status === 'ENABLED' ? 'bi-slash-circle' : 'bi-check-circle'"></i>
              </button>
              <button type="button" class="btn btn-outline-danger" :title="$t('Delete')"
                :disabled="isSelf(item) || lockedDirector(item) || busyId === item.id" @click="removeUser(item)">
                <i class="bi bi-trash"></i>
              </button>
            </div>
          </template>
        </CustomTablePaginated>
      </div>
    </div>

    <!-- Create / edit modal -->
    <div ref="modalEl" class="modal fade" tabindex="-1" aria-labelledby="userModalTitle" aria-hidden="true">
      <div class="modal-dialog">
        <form class="modal-content" novalidate @submit.prevent="save">
          <div class="modal-header">
            <h5 id="userModalTitle" class="modal-title">{{ $t(form.id ? "Edit User" : "Add User") }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" :aria-label="$t('Close')"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label for="userName" class="form-label">{{ $t("Name") }} <span class="text-danger">*</span></label>
              <input id="userName" v-model.trim="form.name" type="text" class="form-control" maxlength="100"
                :class="{ 'is-invalid': !!errors.name }" />
              <div class="invalid-feedback">{{ $t(errors.name) }}</div>
            </div>
            <div class="mb-3">
              <label for="userUsername" class="form-label">{{ $t("Username") }} <span class="text-danger">*</span></label>
              <input id="userUsername" v-model.trim="form.username" type="text" class="form-control" maxlength="50"
                autocomplete="off" autocapitalize="none" spellcheck="false" :class="{ 'is-invalid': !!errors.username }" />
              <div class="invalid-feedback">{{ $t(errors.username) }}</div>
              <div class="form-text">{{ $t("Used to sign in. Letters, numbers, dot, dash or underscore — no spaces.") }}</div>
            </div>
            <div class="mb-3">
              <label for="userPassword" class="form-label">
                {{ $t("Password") }} <span v-if="!form.id" class="text-danger">*</span>
              </label>
              <input id="userPassword" v-model="form.password" type="password" class="form-control"
                autocomplete="new-password" :class="{ 'is-invalid': !!errors.password }" />
              <div class="invalid-feedback">{{ $t(errors.password) }}</div>
              <div class="form-text">
                {{ $t("At least 8 characters with letters and numbers.") }}<template v-if="form.id"> {{ $t("Leave blank to keep the current password.") }}</template>
              </div>
            </div>
            <div class="row g-3">
              <div class="col-6">
                <label for="userRole" class="form-label">{{ $t("Role") }} <span class="text-danger">*</span></label>
                <select id="userRole" v-model="form.role_id" class="form-select" :disabled="editingSelf"
                  :class="{ 'is-invalid': !!errors.role_id }">
                  <option :value="null" disabled>{{ $t("-- Select role --") }}</option>
                  <option v-for="r in roles" :key="r.id" :value="r.id" :disabled="r.is_director && !userStore.isDirector">{{ $t(r.name) }}</option>
                </select>
                <div class="invalid-feedback">{{ $t(errors.role_id) }}</div>
                <div v-if="selectedRole" class="form-text">{{ $t(selectedRole.description) }}</div>
              </div>
              <div class="col-6">
                <label for="userStatus" class="form-label">{{ $t("Status") }} <span class="text-danger">*</span></label>
                <select id="userStatus" v-model="form.status" class="form-select" :disabled="editingSelf"
                  :class="{ 'is-invalid': !!errors.status }">
                  <option v-for="s in USER_STATUSES" :key="s.value" :value="s.value">{{ $t(s.label) }}</option>
                </select>
                <div class="invalid-feedback">{{ $t(errors.status) }}</div>
              </div>
              <div v-if="!selectedRole?.is_director" class="col-6">
                <label for="userBranch" class="form-label">
                  {{ $t("Branch") }} <span v-if="selectedRole && !selectedRole.is_director" class="text-danger">*</span>
                </label>
                <select id="userBranch" v-model="form.branch_id" class="form-select" :class="{ 'is-invalid': !!errors.branch_id }">
                  <option :value="null">{{ $t("All branches") }}</option>
                  <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.branch_name }}</option>
                </select>
                <div class="invalid-feedback">{{ $t(errors.branch_id) }}</div>
                <div class="form-text">{{ $t("Limits the user to one branch's students, classes and payments.") }}</div>
              </div>
              <div v-if="selectedRole?.slug === 'teacher'" class="col-6">
                <label for="userTeacher" class="form-label">{{ $t("Teacher record") }} <span class="text-danger">*</span></label>
                <select id="userTeacher" v-model="form.teacher_id" class="form-select" :class="{ 'is-invalid': !!errors.teacher_id }">
                  <option :value="null" disabled>{{ $t("-- Select teacher --") }}</option>
                  <option v-for="t in teachers" :key="t.id" :value="t.id">{{ t.full_name }} ({{ t.teacher_code }})</option>
                </select>
                <div class="invalid-feedback">{{ $t(errors.teacher_id) }}</div>
                <div class="form-text">{{ $t("The teacher sees only their own classes.") }}</div>
              </div>
            </div>
            <p v-if="editingSelf" class="form-text mb-0 mt-2">{{ $t("You cannot change your own role or status.") }}</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ $t("Cancel") }}</button>
            <button type="submit" class="btn btn-primary" :disabled="submitting">
              <span v-if="submitting" class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>
              {{ $t(submitting ? "Saving..." : "Save") }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </main>
</template>

<script setup>
import { t } from "@/i18n";
import { computed, onBeforeUnmount, onMounted, reactive, ref } from "vue";
import { Modal } from "bootstrap";
import CustomTablePaginated from "@/components/includes/controls/CustomTablePaginated.vue";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import StatusBadge from "@/components/includes/controls/StatusBadge.vue";
import UserAvatar from "@/components/includes/controls/UserAvatar.vue";
import { apiGetRoles } from "@/functions/api/admin";
import { apiGetBranchOptions } from "@/functions/api/branch";
import { apiGetTeacherOptions } from "@/functions/api/teacher";
import { apiCreateUser, apiDeleteUser, apiGetUsers, apiUpdateUser, apiUpdateUserStatus } from "@/functions/api/user";
import { formatDateTime } from "@/functions/format";
import { usePaginatedList } from "@/functions/paginatedList";
import { applyValidationErrors, clearErrors, ROLE_BADGES, USER_STATUSES } from "@/functions/status";
import { ConfirmModal, ErrorModal, ToastMessage } from "@/functions/swal";
import { useUserStore } from "@/stores/user";

const userStore = useUserStore();

const columns = [
  { key: "no", label: "No.", class: "text-center" },
  { key: "name", label: "Name" },
  { key: "username", label: "Username" },
  { key: "role", label: "Role", class: "text-center" },
  { key: "branch", label: "Branch" },
  { key: "teacher", label: "Teacher" },
  { key: "status", label: "Status", class: "text-center" },
  { key: "created_at", label: "Created" },
  { key: "actions", label: "Actions", class: "text-center text-nowrap" },
];

const filters = reactive({ role_id: "", branch_id: "", status: "" });
const { items, currentPage, pageSize, total, lastPage, keyword, loading, load, onSearch, rowNumber } =
  usePaginatedList(apiGetUsers, "users", filters);

const roles = ref([]);
const branches = ref([]);
const teachers = ref([]);
const busyId = ref(null);
const submitting = ref(false);

const EMPTY_FORM = { id: null, name: "", username: "", password: "", role_id: null, branch_id: null, teacher_id: null, status: "ENABLED" };
const form = reactive({ ...EMPTY_FORM });
const errors = reactive({ name: "", username: "", password: "", role_id: "", branch_id: "", teacher_id: "", status: "" });

const selectedRole = computed(() => roles.value.find((r) => r.id === form.role_id));
const isSelf = (user) => user.id === userStore.user?.id;
const editingSelf = computed(() => !!form.id && form.id === userStore.user?.id);
// Only the Director may change the Director account
const lockedDirector = (user) => user.role?.slug === "director" && !userStore.isDirector;

const modalEl = ref(null);
let modal = null;

onMounted(async () => {
  modal = new Modal(modalEl.value);
  load();
  const [r, b, t] = await Promise.allSettled([apiGetRoles(), apiGetBranchOptions(), apiGetTeacherOptions()]);
  if (r.status === "fulfilled") roles.value = r.value.data.roles;
  if (b.status === "fulfilled") branches.value = b.value.data.branches;
  if (t.status === "fulfilled") teachers.value = t.value.data.teachers;
});
onBeforeUnmount(() => modal?.dispose());

function openModal(user = null) {
  const staff = roles.value.find((r) => r.slug === "staff");
  Object.assign(form, EMPTY_FORM, { role_id: staff?.id ?? null }, user ? { ...user, password: "" } : {});
  clearErrors(errors);
  modal.show();
}

function validate() {
  clearErrors(errors);
  if (!form.name) errors.name = "The name field is required.";
  if (!form.username) errors.username = "The username field is required.";
  else if (!/^[A-Za-z0-9._-]{3,50}$/.test(form.username)) errors.username = "3–50 letters, numbers, dots, dashes or underscores (no spaces).";
  if (!form.id && !form.password) errors.password = "The password field is required.";
  if (!form.role_id) errors.role_id = "Please select a role.";
  if (selectedRole.value && !selectedRole.value.is_director && !form.branch_id) errors.branch_id = "Every role except the Director must be assigned to a branch.";
  if (selectedRole.value?.slug === "teacher" && !form.teacher_id) errors.teacher_id = "Select the teacher record.";
  return !Object.values(errors).some(Boolean);
}

async function save() {
  if (submitting.value || !validate()) return;
  submitting.value = true;
  const payload = {
    name: form.name, username: form.username, password: form.password || null, role_id: form.role_id, status: form.status,
    branch_id: selectedRole.value?.is_director ? null : form.branch_id,
    teacher_id: selectedRole.value?.slug === "teacher" ? form.teacher_id : null,
  };
  try {
    const { data } = form.id ? await apiUpdateUser(form.id, payload) : await apiCreateUser(payload);
    if (isSelf(data.user)) userStore.setUser(data.user);
    modal.hide();
    ToastMessage("success", data.message);
    await load();
  } catch (error) {
    const matched = error.response?.status === 422 && applyValidationErrors(errors, error.response.data);
    if (!matched) ErrorModal(error);
  } finally {
    submitting.value = false;
  }
}

async function toggleStatus(user) {
  const next = user.status === "ENABLED" ? "DISABLED" : "ENABLED";
  if (next === "DISABLED") {
    const confirmed = await ConfirmModal({
      title: "Disable user?",
      text: t("{name} will be signed out and will not be able to sign in.", { name: user.name }),
      confirmButtonText: "Yes, disable",
    });
    if (!confirmed) return;
  }
  busyId.value = user.id;
  try {
    const { data } = await apiUpdateUserStatus(user.id, next);
    items.value = items.value.map((u) => (u.id === user.id ? data.user : u));
    ToastMessage("success", data.message);
  } catch (error) {
    ErrorModal(error);
  } finally {
    busyId.value = null;
  }
}

async function removeUser(user) {
  const confirmed = await ConfirmModal({
    title: "Delete user?",
    text: t("Are you sure you want to delete {name} (@{username})? Users who received payments cannot be deleted — disable them instead.", { name: user.name, username: user.username }),
  });
  if (!confirmed) return;

  busyId.value = user.id;
  try {
    const { data } = await apiDeleteUser(user.id);
    ToastMessage("success", data.message);
    await load();
  } catch (error) {
    ErrorModal(error);
  } finally {
    busyId.value = null;
  }
}
</script>
