<template>
  <main class="app-main">
    <PageHeader title="Roles & Permissions" :breadcrumbs="[{ label: 'Administration' }, { label: 'Roles' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <LoadingState v-if="loading" />
        <div v-else class="card">
          <div class="card-header d-flex align-items-center">
            <h3 class="card-title me-auto">Permission matrix</h3>
            <span v-if="!canEdit" class="small text-secondary">Read only</span>
          </div>
          <div class="card-body table-responsive p-0">
            <table class="table table-sm table-hover align-middle mb-0 matrix">
              <thead class="sticky-top bg-body">
                <tr>
                  <th>Permission</th>
                  <th v-for="r in roles" :key="r.id" class="text-center">
                    {{ r.name }}
                    <div class="small fw-normal text-secondary">{{ r.users_count }} user(s)</div>
                  </th>
                </tr>
              </thead>
              <tbody>
                <template v-for="group in groups" :key="group.name">
                  <tr class="table-light"><td :colspan="roles.length + 1" class="fw-bold small text-uppercase">{{ group.name }}</td></tr>
                  <tr v-for="p in group.permissions" :key="p.slug">
                    <td>
                      {{ p.name }}
                      <div class="small text-secondary"><code>{{ p.slug }}</code></div>
                    </td>
                    <td v-for="r in roles" :key="r.id" class="text-center">
                      <input class="form-check-input" type="checkbox" :aria-label="`${r.name}: ${p.name}`"
                        :checked="r.is_super_admin || draft[r.id]?.has(p.slug)"
                        :disabled="r.is_super_admin || !canEdit" @change="toggle(r, p.slug, $event.target.checked)" />
                    </td>
                  </tr>
                </template>
              </tbody>
            </table>
          </div>
          <div v-if="canEdit" class="card-footer d-flex flex-wrap gap-2 justify-content-end">
            <span class="me-auto small text-secondary align-self-center">
              Super Admin always has every permission. Branch scope (which branch a user sees) is set on the user.
            </span>
            <button v-for="r in changedRoles" :key="r.id" type="button" class="btn btn-sm btn-primary" :disabled="saving" @click="save(r)">
              Save {{ r.name }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </main>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from "vue";
import LoadingState from "@/components/includes/controls/LoadingState.vue";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import { apiGetRoles, apiUpdateRolePermissions } from "@/functions/api/admin";
import { ErrorModal, ToastMessage } from "@/functions/swal";
import { useUserStore } from "@/stores/user";

const userStore = useUserStore();
const canEdit = computed(() => userStore.can("roles.manage"));

const roles = ref([]);
const permissions = ref([]);
const loading = ref(true);
const saving = ref(false);
// role id -> Set of permission slugs being edited
const draft = reactive({});
const original = reactive({});

const groups = computed(() => {
  const map = new Map();
  permissions.value.forEach((p) => {
    if (!map.has(p.group_name)) map.set(p.group_name, []);
    map.get(p.group_name).push(p);
  });
  return [...map].map(([name, list]) => ({ name, permissions: list }));
});

const changedRoles = computed(() =>
  roles.value.filter((r) => !r.is_super_admin && draft[r.id] && [...draft[r.id]].sort().join() !== [...original[r.id]].sort().join())
);

async function load() {
  const { data } = await apiGetRoles();
  roles.value = data.roles;
  permissions.value = data.permissions;
  data.roles.forEach((r) => {
    draft[r.id] = new Set(r.permissions);
    original[r.id] = new Set(r.permissions);
  });
}

onMounted(async () => {
  try {
    await load();
  } catch (error) {
    ErrorModal(error);
  } finally {
    loading.value = false;
  }
});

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
</script>

<style scoped>
.matrix th:first-child,
.matrix td:first-child {
  min-width: 240px;
}
</style>
