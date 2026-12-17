<template>
  <main class="app-main">
    <PageHeader :title="$t('Roles & Permissions')" subtitle="Give each user a role. A role decides what the user can see and do."
      :breadcrumbs="[{ label: 'Administration' }, { label: 'Roles' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <!-- Tabs: users list (assign roles) / permission matrix -->
        <ul class="nav nav-tabs mb-3" role="tablist">
          <li v-if="canManageUsers" class="nav-item" role="presentation">
            <button type="button" class="nav-link" :class="{ active: tab === 'users' }" role="tab"
              :aria-selected="tab === 'users'" @click="setTab('users')">
              <i class="bi bi-people me-1"></i>{{ $t("Users & Roles") }}
            </button>
          </li>
          <li class="nav-item" role="presentation">
            <button type="button" class="nav-link" :class="{ active: tab === 'matrix' }" role="tab"
              :aria-selected="tab === 'matrix'" @click="setTab('matrix')">
              <i class="bi bi-grid-3x3-gap me-1"></i>{{ $t("Permission Matrix") }}
            </button>
          </li>
        </ul>

        <!-- ============ Users & Roles ============ -->
        <template v-if="tab === 'users' && canManageUsers">
          <!-- Role summary: click a role to show only its users -->
          <div class="role-chips mb-3">
            <button type="button" class="role-chip" :class="{ active: filters.role_id === '' }" @click="filters.role_id = ''">
              <span class="chip-name">{{ $t("All roles") }}</span>
              <span class="chip-count">{{ totalUsers }}</span>
            </button>
            <button v-for="r in roles" :key="r.id" type="button" class="role-chip" :class="{ active: filters.role_id === r.id }"
              :title="r.description" @click="filters.role_id = r.id">
              <span class="chip-dot" :class="`bg-${roleColor(r.slug)}`"></span>
              <span class="chip-name">{{ $t(r.name) }}</span>
              <span class="chip-count">{{ r.users_count }}</span>
            </button>
          </div>

          <CustomTablePaginated :title="$t('Users')" :columns="columns" :items="items" :loading="listLoading"
            empty-text="No users found." search-placeholder="Name or username..."
            v-model:current-page="currentPage" v-model:page-size="pageSize" v-model:last-page="lastPage"
            v-model:total="total" v-model:keyword="keyword" @search="onSearch">
            <template #tools>
              <select v-model="filters.status" class="form-select" style="width: auto" :aria-label="$t('Filter by status')">
                <option value="">{{ $t("All statuses") }}</option>
                <option v-for="s in USER_STATUSES" :key="s.value" :value="s.value">{{ $t(s.label) }}</option>
              </select>
            </template>

            <template #cell-no="{ index }">{{ rowNumber(index) }}</template>
            <template #cell-user="{ item }">
              <div class="d-flex align-items-center gap-2">
                <UserAvatar :name="item.name" :src="item.avatar" :size="36" :variant="roleColor(item.role?.slug)" />
                <div class="lh-sm">
                  <div class="fw-semibold">
                    {{ item.name }}
                    <span v-if="isSelf(item)" class="badge text-bg-light border ms-1">{{ $t("you") }}</span>
                  </div>
                  <div class="small text-secondary">@{{ item.username }}</div>
                </div>
              </div>
            </template>
            <template #cell-role="{ item }">
              <span class="badge" :class="`text-bg-${roleColor(item.role?.slug)}`">
                <i class="bi bi-shield-check me-1"></i>{{ $t(item.role?.name || "No role") }}
              </span>
            </template>
            <template #cell-branch="{ item }">
              <span v-if="item.branch">{{ item.branch.branch_name }}</span>
              <span v-else class="text-secondary">{{ $t("All branches") }}</span>
            </template>
            <template #cell-status="{ item }"><StatusBadge type="user" :status="item.status" /></template>
            <template #cell-actions="{ item }">
              <button type="button" class="btn btn-sm btn-primary text-nowrap" :disabled="!canEditRole(item)"
                :title="editRoleTitle(item)" @click="openRoleModal(item)">
                <i class="bi bi-pencil-square me-1"></i>{{ $t("Edit Role") }}
              </button>
            </template>
          </CustomTablePaginated>
        </template>

        <!-- ============ Permission matrix ============ -->
        <template v-else>
          <LoadingState v-if="loading" />
          <div v-else class="card">
            <div class="card-header d-flex align-items-center">
              <h3 class="card-title me-auto">{{ $t("Permission matrix") }}</h3>
              <span v-if="!canEdit" class="small text-secondary">{{ $t("Read only") }}</span>
            </div>
            <div class="card-body table-responsive p-0">
              <table class="table table-sm table-hover align-middle mb-0 matrix">
                <thead class="sticky-top bg-body">
                  <tr>
                    <th>{{ $t("Permission") }}</th>
                    <th v-for="r in roles" :key="r.id" class="text-center">
                      {{ $t(r.name) }}
                      <div class="small fw-normal text-secondary">{{ $t("{n} user(s)", { n: r.users_count }) }}</div>
                    </th>
                  </tr>
                </thead>
                <tbody>
                  <template v-for="group in groups" :key="group.name">
                    <tr class="table-light"><td :colspan="roles.length + 1" class="fw-bold small text-uppercase">{{ $t(group.name) }}</td></tr>
                    <tr v-for="p in group.permissions" :key="p.slug">
                      <td>
                        {{ $t(p.name) }}
                        <div class="small text-secondary"><code>{{ p.slug }}</code></div>
                      </td>
                      <td v-for="r in roles" :key="r.id" class="text-center">
                        <input class="form-check-input" type="checkbox" :aria-label="`${r.name}: ${p.name}`"
                          :checked="r.is_director || draft[r.id]?.has(p.slug)"
                          :disabled="r.is_director || !canEdit" @change="toggle(r, p.slug, $event.target.checked)" />
                      </td>
                    </tr>
                  </template>
                </tbody>
              </table>
            </div>
            <div v-if="canEdit" class="card-footer d-flex flex-wrap gap-2 justify-content-end">
              <span class="me-auto small text-secondary align-self-center">
                {{ $t("The Director always has every permission and sees every branch. Every other user works in the branch set on their account.") }}
              </span>
              <button v-for="r in changedRoles" :key="r.id" type="button" class="btn btn-sm btn-primary" :disabled="saving" @click="save(r)">
                {{ $t("Save {role}", { role: $t(r.name) }) }}
              </button>
            </div>
          </div>
        </template>
      </div>
    </div>

    <!-- Edit role modal -->
    <div ref="modalEl" class="modal fade" tabindex="-1" aria-labelledby="roleModalTitle" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form class="modal-content" novalidate @submit.prevent="saveRole">
          <div class="modal-header">
            <h5 id="roleModalTitle" class="modal-title"><i class="bi bi-shield-lock me-2 text-primary"></i>{{ $t("Edit Role") }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" :aria-label="$t('Close')"></button>
          </div>
          <div class="modal-body">
            <div v-if="editing" class="d-flex align-items-center gap-3 mb-3 p-3 rounded-3 bg-body-tertiary">
              <UserAvatar :name="editing.name" :src="editing.avatar" :size="48" :variant="roleColor(selectedRole?.slug)" />
              <div>
                <div class="fw-bold">{{ editing.name }}</div>
                <div class="small text-secondary">@{{ editing.username }} · {{ $t("current role:") }} <strong>{{ $t(editing.role?.name || "none") }}</strong></div>
              </div>
            </div>

            <label class="form-label">{{ $t("Choose a role") }} <span class="text-danger">*</span></label>
            <div class="form-text mt-0 mb-2">{{ $t("A user has one role: ticking a role unticks the previous one.") }}</div>
            <!-- Checkbox look, single choice (users have exactly one role) -->
            <div class="role-options" role="group" :aria-label="$t('Role')">
              <label v-for="r in roles" :key="r.id" class="role-option"
                :class="{ selected: roleForm.role_id === r.id, disabled: roleDisabled(r) }">
                <input class="form-check-input role-check" type="checkbox" :checked="roleForm.role_id === r.id"
                  :disabled="roleDisabled(r)" @change="pickRole(r, $event)" />
                <span class="role-option-body">
                  <span class="d-flex align-items-center gap-2">
                    <span class="chip-dot" :class="`bg-${roleColor(r.slug)}`"></span>
                    <span class="fw-semibold">{{ $t(r.name) }}</span>
                    <span v-if="editing?.role?.id === r.id" class="badge text-bg-light border">{{ $t("current") }}</span>
                  </span>
                  <span v-if="r.description" class="small text-secondary d-block mt-1">{{ $t(r.description) }}</span>
                </span>
              </label>
            </div>
            <div v-if="errors.role_id" class="text-danger small mt-1">{{ $t(errors.role_id) }}</div>

            <div class="row g-3 mt-1">
              <div v-if="!selectedRole?.is_director" class="col-md-6">
                <label for="roleBranch" class="form-label">
                  {{ $t("Branch") }} <span v-if="selectedRole && !selectedRole.is_director" class="text-danger">*</span>
                </label>
                <select id="roleBranch" v-model="roleForm.branch_id" class="form-select" :class="{ 'is-invalid': !!errors.branch_id }">
                  <option :value="null">{{ $t("All branches") }}</option>
                  <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.branch_name }}</option>
                </select>
                <div class="invalid-feedback">{{ $t(errors.branch_id) }}</div>
                <div class="form-text">{{ $t("Limits the user to one branch's students, classes and payments.") }}</div>
              </div>
              <div v-if="selectedRole?.slug === 'teacher'" class="col-md-6">
                <label for="roleTeacher" class="form-label">{{ $t("Teacher record") }} <span class="text-danger">*</span></label>
                <select id="roleTeacher" v-model="roleForm.teacher_id" class="form-select" :class="{ 'is-invalid': !!errors.teacher_id }">
                  <option :value="null" disabled>{{ $t("-- Select teacher --") }}</option>
                  <option v-for="t in teachers" :key="t.id" :value="t.id">{{ t.full_name }} ({{ t.teacher_code }})</option>
                </select>
                <div class="invalid-feedback">{{ $t(errors.teacher_id) }}</div>
                <div class="form-text">{{ $t("The teacher sees only their own classes.") }}</div>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ $t("Cancel") }}</button>
            <button type="submit" class="btn btn-primary" :disabled="submitting || !roleChanged">
              <span v-if="submitting" class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>
              <i v-else class="bi bi-check2 me-1"></i>{{ $t(submitting ? "Saving..." : "Save Role") }}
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
import { useRoute, useRouter } from "vue-router";
import { Modal } from "bootstrap";
import CustomTablePaginated from "@/components/includes/controls/CustomTablePaginated.vue";
import LoadingState from "@/components/includes/controls/LoadingState.vue";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import StatusBadge from "@/components/includes/controls/StatusBadge.vue";
import UserAvatar from "@/components/includes/controls/UserAvatar.vue";
import { apiGetRoles, apiUpdateRolePermissions } from "@/functions/api/admin";
import { apiGetBranchOptions } from "@/functions/api/branch";
import { apiGetTeacherOptions } from "@/functions/api/teacher";
import { apiGetUsers, apiUpdateUser } from "@/functions/api/user";
import { usePaginatedList } from "@/functions/paginatedList";
import { applyValidationErrors, clearErrors, ROLE_BADGES, USER_STATUSES } from "@/functions/status";
import { ErrorModal, ToastMessage } from "@/functions/swal";
import { useUserStore } from "@/stores/user";

const route = useRoute();
const router = useRouter();
const userStore = useUserStore();
const canEdit = computed(() => userStore.can("roles.manage"));
// The users list (and role assignment) uses the users API, which needs users.manage
const canManageUsers = computed(() => userStore.can("users.manage"));

// Active tab is kept in the URL (?tab=matrix) so refresh / back keep it
const tab = computed(() => (route.query.tab === "matrix" || !canManageUsers.value ? "matrix" : "users"));
function setTab(name) {
  router.replace({ query: { ...route.query, tab: name === "users" ? undefined : name } });
}

const roleColor = (slug) => ROLE_BADGES[slug] || "secondary";


/* ---------------- Roles + permission matrix ---------------- */
const roles = ref([]);
const permissions = ref([]);
const loading = ref(true);
const saving = ref(false);
// role id -> Set of permission slugs being edited
const draft = reactive({});
const original = reactive({});

const totalUsers = computed(() => roles.value.reduce((sum, r) => sum + (r.users_count || 0), 0));

const groups = computed(() => {
  const map = new Map();
  permissions.value.forEach((p) => {
    if (!map.has(p.group_name)) map.set(p.group_name, []);
    map.get(p.group_name).push(p);
  });
  return [...map].map(([name, list]) => ({ name, permissions: list }));
});

const changedRoles = computed(() =>
  roles.value.filter((r) => !r.is_director && draft[r.id] && [...draft[r.id]].sort().join() !== [...original[r.id]].sort().join())
);

// keepDrafts: refresh user counts without discarding unsaved matrix changes
async function loadRoles({ keepDrafts = false } = {}) {
  const { data } = await apiGetRoles();
  roles.value = data.roles;
  permissions.value = data.permissions;
  data.roles.forEach((r) => {
    if (!keepDrafts || !draft[r.id]) draft[r.id] = new Set(r.permissions);
    if (!keepDrafts || !original[r.id]) original[r.id] = new Set(r.permissions);
  });
}

function toggle(role, slug, checked) {
  const next = new Set(draft[role.id]);
  checked ? next.add(slug) : next.delete(slug);
  draft[role.id] = next;
}

async function save(role) {
  saving.value = true;
  try {
    const { data } = await apiUpdateRolePermissions(role.id, [...draft[role.id]]);
    original[role.id] = new Set(draft[role.id]);
    ToastMessage("success", data.message);
  } catch (error) {
    ErrorModal(error);
  } finally {
    saving.value = false;
  }
}

/* ---------------- Users list ---------------- */
const columns = [
  { key: "no", label: "No.", class: "text-center" },
  { key: "user", label: "User" },
  { key: "role", label: "Role" },
  { key: "branch", label: "Branch" },
  { key: "status", label: "Status", class: "text-center" },
  { key: "actions", label: "", class: "text-end text-nowrap" },
];

const filters = reactive({ role_id: "", status: "" });
const {
  items, currentPage, pageSize, total, lastPage, keyword, loading: listLoading, load: loadUsers, onSearch, rowNumber,
} = usePaginatedList(apiGetUsers, "users", filters);

const isSelf = (user) => user.id === userStore.user?.id;
// Only the Director may change the Director account; nobody changes their own role
const canEditRole = (user) => !isSelf(user) && !(user.role?.slug === "director" && !userStore.isDirector);
function editRoleTitle(user) {
  if (isSelf(user)) return t("You cannot change your own role");
  if (!canEditRole(user)) return t("Only the Director can change the Director account.");
  return t("Edit role of {name}", { name: user.name });
}

/* ---------------- Edit role modal ---------------- */
const branches = ref([]);
const teachers = ref([]);
const editing = ref(null);
const submitting = ref(false);
const roleForm = reactive({ role_id: null, branch_id: null, teacher_id: null });
const errors = reactive({ role_id: "", branch_id: "", teacher_id: "" });

const selectedRole = computed(() => roles.value.find((r) => r.id === roleForm.role_id));
const roleDisabled = (r) => r.is_director && !userStore.isDirector;

// Ticking a role selects it (and unticks the others); unticking the chosen role is ignored,
// because a user must always have one role
function pickRole(role, event) {
  if (event.target.checked) {
    roleForm.role_id = role.id;
  } else {
    event.target.checked = true;
  }
}
const roleChanged = computed(() =>
  !!editing.value &&
  (roleForm.role_id !== (editing.value.role?.id ?? editing.value.role_id ?? null) ||
    (roleForm.branch_id ?? null) !== (editing.value.branch_id ?? null) ||
    (roleForm.teacher_id ?? null) !== (editing.value.teacher_id ?? null))
);

const modalEl = ref(null);
let modal = null;

function openRoleModal(user) {
  editing.value = user;
  Object.assign(roleForm, {
    role_id: user.role?.id ?? user.role_id ?? null,
    branch_id: user.branch_id ?? null,
    teacher_id: user.teacher_id ?? null,
  });
  clearErrors(errors);
  modal.show();
}

function validate() {
  clearErrors(errors);
  if (!roleForm.role_id) errors.role_id = "Please choose a role.";
  if (selectedRole.value && !selectedRole.value.is_director && !roleForm.branch_id) errors.branch_id = "Every role except the Director must be assigned to a branch.";
  if (selectedRole.value?.slug === "teacher" && !roleForm.teacher_id) errors.teacher_id = "Select the teacher record.";
  return !Object.values(errors).some(Boolean);
}

async function saveRole() {
  if (submitting.value || !validate()) return;
  submitting.value = true;
  const user = editing.value;
  // The update endpoint takes the whole user: keep name, username and status, leave the password unchanged
  const payload = {
    name: user.name,
    username: user.username,
    password: null,
    status: user.status,
    role_id: roleForm.role_id,
    branch_id: selectedRole.value?.is_director ? null : roleForm.branch_id,
    teacher_id: selectedRole.value?.slug === "teacher" ? roleForm.teacher_id : null,
  };
  try {
    const { data } = await apiUpdateUser(user.id, payload);
    modal.hide();
    ToastMessage("success", t("{name} is now {role}.", { name: user.name, role: t(data.user.role?.name || "-") }));
    await Promise.all([loadUsers(), loadRoles({ keepDrafts: true })]);
  } catch (error) {
    const matched = error.response?.status === 422 && applyValidationErrors(errors, error.response.data);
    if (!matched) ErrorModal(error);
  } finally {
    submitting.value = false;
  }
}

/* ---------------- Start ---------------- */
onMounted(async () => {
  modal = new Modal(modalEl.value);
  if (canManageUsers.value) loadUsers();
  try {
    await loadRoles();
  } catch (error) {
    ErrorModal(error);
  } finally {
    loading.value = false;
  }
  if (canManageUsers.value) {
    const [b, t] = await Promise.allSettled([apiGetBranchOptions(), apiGetTeacherOptions()]);
    if (b.status === "fulfilled") branches.value = b.value.data.branches;
    if (t.status === "fulfilled") teachers.value = t.value.data.teachers;
  }
});
onBeforeUnmount(() => modal?.dispose());
</script>

<style scoped>
.matrix th:first-child,
.matrix td:first-child {
  min-width: 240px;
}

/* Role summary chips */
.role-chips {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.role-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.45rem 0.6rem 0.45rem 0.85rem;
  border: 1px solid var(--seals-border);
  border-radius: 999px;
  background: #fff;
  color: #374151;
  font-weight: 600;
  font-size: 0.9rem;
  transition: border-color 0.15s ease, background-color 0.15s ease;
}

.role-chip:hover {
  border-color: rgba(var(--seals-primary-rgb), 0.5);
}

.role-chip.active {
  background: var(--seals-primary-soft);
  border-color: var(--seals-primary);
  color: var(--seals-primary-dark);
}

.chip-dot {
  width: 0.6rem;
  height: 0.6rem;
  border-radius: 50%;
  flex: 0 0 auto;
}

.chip-count {
  min-width: 1.6rem;
  padding: 0.05rem 0.45rem;
  border-radius: 999px;
  background: #eef1f6;
  color: #475569;
  font-size: 0.8rem;
  text-align: center;
}

.role-chip.active .chip-count {
  background: var(--seals-primary);
  color: #fff;
}



/* Role choices in the modal */
.role-options {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
  gap: 0.6rem;
}

.role-option {
  display: flex;
  gap: 0.65rem;
  align-items: flex-start;
  padding: 0.75rem 0.85rem;
  border: 1px solid var(--seals-border);
  border-radius: 0.65rem;
  cursor: pointer;
  transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
}

.role-option:hover {
  border-color: rgba(var(--seals-primary-rgb), 0.5);
}

.role-option.selected {
  border-color: var(--seals-primary);
  background: var(--seals-primary-soft);
  box-shadow: 0 0 0 1px var(--seals-primary);
}

.role-option.disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.role-option .form-check-input {
  margin-top: 0.2rem;
  flex: 0 0 auto;
}

/* Larger square checkbox */
.role-check {
  width: 1.25rem;
  height: 1.25rem;
  margin-top: 0.1rem !important;
  border-width: 2px;
  border-radius: 0.3rem;
  cursor: pointer;
}

.role-option-body {
  min-width: 0;
}
</style>
