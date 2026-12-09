<template>
  <main class="app-main">
    <PageHeader :title="$t('Classroom Management')" :breadcrumbs="[{ label: 'School Management' }, { label: 'Classrooms' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <CustomTablePaginated :title="$t('Classrooms')" :columns="columns" :items="items" :loading="loading"
          empty-text="No classrooms found." search-placeholder="Code, name, building..."
          v-model:current-page="currentPage" v-model:page-size="pageSize" v-model:last-page="lastPage"
          v-model:total="total" v-model:keyword="keyword" @search="onSearch">
          <template #tools>
            <select v-model="filters.branch_id" class="form-select" style="width: auto; max-width: 240px"
              :aria-label="$t('Filter by branch')">
              <option value="">{{ $t("All branches") }}</option>
              <option v-for="b in branchOptions" :key="b.id" :value="b.id">{{ b.branch_code }} - {{ b.branch_name }}</option>
            </select>
            <select v-model="filters.status" class="form-select" style="width: auto" :aria-label="$t('Filter by status')">
              <option value="">{{ $t("All statuses") }}</option>
              <option v-for="s in CLASSROOM_STATUSES" :key="s.value" :value="s.value">{{ $t(s.label) }}</option>
            </select>
            <router-link v-if="userStore.can('classrooms.manage')" :to="{ name: 'classrooms.create' }" class="btn btn-success text-nowrap">
              <i class="bi bi-plus-lg me-1"></i>{{ $t("Add Classroom") }}
            </router-link>
          </template>

          <template #cell-no="{ index }">{{ rowNumber(index) }}</template>
          <template #cell-classroom_name="{ item }">
            <router-link :to="{ name: 'classrooms.show', params: { id: item.id } }">{{ item.classroom_name }}</router-link>
          </template>
          <template #cell-branch_name="{ item }">
            <router-link v-if="item.branch" :to="{ name: 'branches.show', params: { id: item.branch.id } }">
              {{ item.branch.branch_name }}
            </router-link>
          </template>
          <template #cell-capacity="{ item }">{{ item.capacity }}</template>
          <template #cell-sessions="{ item }">
            <router-link :to="{ name: 'schedules', query: { classroom_id: item.id } }" :title="$t('View teachers & hours')"
              class="badge text-decoration-none" :class="item.schedules_count ? 'text-bg-primary' : 'text-bg-light border'">
              {{ item.schedules_count }}
            </router-link>
          </template>
          <template #cell-status="{ item }">
            <StatusBadge type="classroom" :status="item.status" />
            <div v-if="item.status === 'available' && !item.is_available" class="small text-secondary">{{ $t("branch inactive") }}</div>
          </template>
          <template #cell-actions="{ item }">
            <div class="btn-group btn-group-sm" role="group" :aria-label="`Actions for ${item.classroom_name}`">
              <router-link :to="{ name: 'classrooms.show', params: { id: item.id } }" class="btn btn-outline-info" :title="$t('View')">
                <i class="bi bi-eye"></i>
              </router-link>
              <template v-if="userStore.can('classrooms.manage')">
                <router-link :to="{ name: 'classrooms.edit', params: { id: item.id } }" class="btn btn-outline-secondary" :title="$t('Edit')">
                  <i class="bi bi-pencil"></i>
                </router-link>
                <button type="button" class="btn btn-outline-danger" :title="$t('Delete')" :disabled="busyId === item.id"
                  @click="removeClassroom(item)">
                  <i class="bi bi-trash"></i>
                </button>
              </template>
            </div>
          </template>
        </CustomTablePaginated>
      </div>
    </div>
  </main>
</template>

<script setup>
import { t } from "@/i18n";
import { onMounted, reactive, ref } from "vue";
import { useRoute } from "vue-router";
import CustomTablePaginated from "@/components/includes/controls/CustomTablePaginated.vue";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import StatusBadge from "@/components/includes/controls/StatusBadge.vue";
import { apiGetBranchOptions } from "@/functions/api/branch";
import { apiDeleteClassroom, apiGetClassrooms } from "@/functions/api/classroom";
import { usePaginatedList } from "@/functions/paginatedList";
import { CLASSROOM_STATUSES } from "@/functions/status";
import { ConfirmModal, ErrorModal, ToastMessage } from "@/functions/swal";
import { useUserStore } from "@/stores/user";

const route = useRoute();
const userStore = useUserStore();

const columns = [
  { key: "no", label: "No.", class: "text-center" },
  { key: "classroom_code", label: "Classroom Code" },
  { key: "classroom_name", label: "Classroom Name" },
  { key: "branch_name", label: "Branch Name" },
  { key: "building", label: "Building" },
  { key: "floor", label: "Floor" },
  { key: "capacity", label: "Capacity", class: "text-center" },
  { key: "sessions", label: "Sessions", class: "text-center" },
  { key: "status", label: "Status", class: "text-center" },
  { key: "actions", label: "Actions", class: "text-center text-nowrap" },
];

// Deep links: /classrooms?branch_id=3&status=available
const validStatus = CLASSROOM_STATUSES.some((s) => s.value === route.query.status) ? route.query.status : "";
const filters = reactive({
  branch_id: /^\d+$/.test(route.query.branch_id || "") ? Number(route.query.branch_id) : "",
  status: validStatus,
});
const branchOptions = ref([]);
const busyId = ref(null);

const { items, currentPage, pageSize, total, lastPage, keyword, loading, load, onSearch, rowNumber } =
  usePaginatedList(apiGetClassrooms, "classrooms", filters);

onMounted(async () => {
  load();
  try {
    const { data } = await apiGetBranchOptions();
    branchOptions.value = data.branches;
  } catch (error) {
    if (error.response?.status !== 401) ErrorModal(error);
  }
});

async function removeClassroom(classroom) {
  const confirmed = await ConfirmModal({
    title: "Delete classroom?",
    text: t("Are you sure you want to delete \"{name}\" ({p1})? This action cannot be undone.", { name: classroom.classroom_name, p1: classroom.classroom_code }),
  });
  if (!confirmed) return;

  busyId.value = classroom.id;
  try {
    const { data } = await apiDeleteClassroom(classroom.id);
    ToastMessage("success", data.message);
    await load();
  } catch (error) {
    ErrorModal(error);
  } finally {
    busyId.value = null;
  }
}
</script>
