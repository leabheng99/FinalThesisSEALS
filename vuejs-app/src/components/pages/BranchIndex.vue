<template>
  <main class="app-main">
    <PageHeader title="Branch Management" :breadcrumbs="[{ label: 'School Management' }, { label: 'Branches' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <CustomTablePaginated title="Branches" :columns="columns" :items="items" :loading="loading"
          empty-text="No branches found." search-placeholder="Code, name, phone..."
          v-model:current-page="currentPage" v-model:page-size="pageSize" v-model:last-page="lastPage"
          v-model:total="total" v-model:keyword="keyword" @search="onSearch">
          <template #tools>
            <select v-model="filters.status" class="form-select" style="width: auto" aria-label="Filter by status">
              <option value="">All statuses</option>
              <option v-for="s in BRANCH_STATUSES" :key="s.value" :value="s.value">{{ s.label }}</option>
            </select>
            <router-link v-if="userStore.can('branches.manage')" :to="{ name: 'branches.create' }" class="btn btn-success text-nowrap">
              <i class="bi bi-plus-lg me-1"></i>Add Branch
            </router-link>
          </template>

          <template #cell-no="{ index }">{{ rowNumber(index) }}</template>
          <template #cell-branch_name="{ item }">
            <router-link :to="{ name: 'branches.show', params: { id: item.id } }">{{ item.branch_name }}</router-link>
          </template>
          <template #cell-address="{ item }">
            <span class="text-truncate-cell" :title="item.address">{{ item.address }}</span>
          </template>
          <template #cell-classrooms_count="{ item }">
            <span class="badge text-bg-info">{{ item.classrooms_count }}</span>
          </template>
          <template #cell-status="{ item }">
            <StatusBadge type="branch" :status="item.status" />
          </template>
          <template #cell-actions="{ item }">
            <div class="btn-group btn-group-sm" role="group" :aria-label="`Actions for ${item.branch_name}`">
              <router-link :to="{ name: 'branches.show', params: { id: item.id } }" class="btn btn-outline-info" title="View">
                <i class="bi bi-eye"></i>
              </router-link>
              <template v-if="userStore.can('branches.manage')">
                <router-link :to="{ name: 'branches.edit', params: { id: item.id } }" class="btn btn-outline-secondary" title="Edit">
                  <i class="bi bi-pencil"></i>
                </router-link>
                <button type="button" class="btn" :disabled="busyId === item.id"
                  :class="item.status === 'active' ? 'btn-outline-warning' : 'btn-outline-success'"
                  :title="item.status === 'active' ? 'Deactivate' : 'Activate'" @click="toggleStatus(item)">
                  <i class="bi" :class="item.status === 'active' ? 'bi-slash-circle' : 'bi-check-circle'"></i>
                </button>
                <button type="button" class="btn btn-outline-danger" title="Delete" :disabled="busyId === item.id"
                  @click="removeBranch(item)">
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
import { onMounted, reactive, ref } from "vue";
import CustomTablePaginated from "@/components/includes/controls/CustomTablePaginated.vue";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import StatusBadge from "@/components/includes/controls/StatusBadge.vue";
import { apiDeleteBranch, apiGetBranches, apiUpdateBranchStatus } from "@/functions/api/branch";
import { usePaginatedList } from "@/functions/paginatedList";
import { BRANCH_STATUSES } from "@/functions/status";
import { ConfirmModal, ErrorModal, MessageModal, ToastMessage } from "@/functions/swal";
import { useUserStore } from "@/stores/user";

const userStore = useUserStore();

const columns = [
  { key: "no", label: "No.", class: "text-center" },
  { key: "branch_code", label: "Branch Code" },
  { key: "branch_name", label: "Branch Name" },
  { key: "phone", label: "Phone" },
  { key: "email", label: "Email" },
  { key: "address", label: "Address" },
  { key: "classrooms_count", label: "Total Classrooms", class: "text-center" },
  { key: "status", label: "Status", class: "text-center" },
  { key: "actions", label: "Actions", class: "text-center text-nowrap" },
];

const filters = reactive({ status: "" });
const { items, currentPage, pageSize, total, lastPage, keyword, loading, load, onSearch, rowNumber } =
  usePaginatedList(apiGetBranches, "branches", filters);

const busyId = ref(null);

onMounted(load);

async function toggleStatus(branch) {
  const next = branch.status === "active" ? "inactive" : "active";
  if (next === "inactive") {
    const confirmed = await ConfirmModal({
      title: "Deactivate branch?",
      text: `"${branch.branch_name}" will not be able to receive new classrooms, and its classrooms will not be available.`,
      confirmButtonText: "Yes, deactivate",
    });
    if (!confirmed) return;
  }
  busyId.value = branch.id;
  try {
    const { data } = await apiUpdateBranchStatus(branch.id, next);
    items.value = items.value.map((b) => (b.id === branch.id ? data.branch : b));
    ToastMessage("success", data.message);
  } catch (error) {
    ErrorModal(error);
  } finally {
    busyId.value = null;
  }
}

async function removeBranch(branch) {
  if (branch.classrooms_count > 0) {
    return MessageModal({
      icon: "warning",
      title: "Cannot delete",
      text: `"${branch.branch_name}" still has ${branch.classrooms_count} classroom(s). Delete or move them first.`,
    });
  }
  const confirmed = await ConfirmModal({
    title: "Delete branch?",
    text: `Are you sure you want to delete "${branch.branch_name}"? This action cannot be undone.`,
  });
  if (!confirmed) return;

  busyId.value = branch.id;
  try {
    const { data } = await apiDeleteBranch(branch.id);
    ToastMessage("success", data.message);
    await load();
  } catch (error) {
    ErrorModal(error);
  } finally {
    busyId.value = null;
  }
}
</script>
