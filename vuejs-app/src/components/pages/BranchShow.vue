<template>
  <main class="app-main">
    <PageHeader title="Branch Details"
      :breadcrumbs="[{ label: 'Branches', to: { name: 'branches' } }, { label: branch?.branch_name || '...' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <LoadingState v-if="loading" />

        <template v-else-if="branch">
          <!-- Statistics -->
          <div class="row">
            <div class="col-md-4 col-sm-6">
              <div class="info-box">
                <span class="info-box-icon text-bg-info shadow-sm"><i class="bi bi-door-open"></i></span>
                <div class="info-box-content">
                  <span class="info-box-text">Total Classrooms</span>
                  <span class="info-box-number">{{ branch.classrooms_count }}</span>
                </div>
              </div>
            </div>
            <div class="col-md-4 col-sm-6">
              <div class="info-box">
                <span class="info-box-icon text-bg-success shadow-sm"><i class="bi bi-check2-circle"></i></span>
                <div class="info-box-content">
                  <span class="info-box-text">Available Classrooms</span>
                  <span class="info-box-number">{{ availableCount }}</span>
                </div>
              </div>
            </div>
            <div class="col-md-4 col-sm-12">
              <div class="info-box">
                <span class="info-box-icon text-bg-primary shadow-sm"><i class="bi bi-people"></i></span>
                <div class="info-box-content">
                  <span class="info-box-text">Total Capacity</span>
                  <span class="info-box-number">{{ formatNumber(branch.total_capacity) }} seats</span>
                </div>
              </div>
            </div>
          </div>

          <div class="row">
            <!-- Branch information -->
            <div class="col-lg-5">
              <div class="card card-primary card-outline mb-4">
                <div class="card-header d-flex align-items-center">
                  <h3 class="card-title me-auto"><i class="bi bi-building me-1"></i>{{ branch.branch_name }}</h3>
                  <StatusBadge type="branch" :status="branch.status" />
                </div>
                <div class="card-body p-0">
                  <table class="table detail-table mb-0">
                    <tbody>
                      <tr><th>Branch Code</th><td>{{ branch.branch_code }}</td></tr>
                      <tr><th>Branch Manager</th><td>{{ branch.manager_name || "-" }}</td></tr>
                      <tr><th>Students / Open Classes</th><td>{{ branch.students_count ?? 0 }} / {{ branch.open_classes_count ?? 0 }}</td></tr>
                      <tr><th>Phone</th><td>{{ branch.phone }}</td></tr>
                      <tr><th>Email</th><td>{{ branch.email || "-" }}</td></tr>
                      <tr><th>City</th><td>{{ branch.city || "-" }}</td></tr>
                      <tr><th>Address</th><td style="white-space: pre-line">{{ branch.address }}</td></tr>
                      <tr><th>Description</th><td style="white-space: pre-line">{{ branch.description || "-" }}</td></tr>
                      <tr><th>Created</th><td>{{ formatDateTime(branch.created_at) }}</td></tr>
                      <tr><th>Updated</th><td>{{ formatDateTime(branch.updated_at) }}</td></tr>
                    </tbody>
                  </table>
                </div>
                <div class="card-footer d-flex flex-wrap gap-2">
                  <router-link :to="{ name: 'branches' }" class="btn btn-outline-secondary me-auto">
                    <i class="bi bi-arrow-left me-1"></i>Back
                  </router-link>
                  <template v-if="userStore.can('branches.manage')">
                    <button type="button" class="btn" :disabled="busy"
                      :class="branch.status === 'active' ? 'btn-warning' : 'btn-success'" @click="toggleStatus">
                      <i class="bi me-1" :class="branch.status === 'active' ? 'bi-slash-circle' : 'bi-check-circle'"></i>
                      {{ branch.status === "active" ? "Deactivate" : "Activate" }}
                    </button>
                    <router-link :to="{ name: 'branches.edit', params: { id } }" class="btn btn-secondary">
                      <i class="bi bi-pencil me-1"></i>Edit
                    </router-link>
                    <button type="button" class="btn btn-danger" :disabled="busy" @click="removeBranch">
                      <i class="bi bi-trash me-1"></i>Delete
                    </button>
                  </template>
                </div>
              </div>
            </div>

            <!-- Classrooms of this branch -->
            <div class="col-lg-7">
              <div class="card mb-4">
                <div class="card-header d-flex align-items-center">
                  <h3 class="card-title me-auto">Classrooms</h3>
                  <template v-if="userStore.can('classrooms.manage')">
                    <router-link v-if="branch.status === 'active'"
                      :to="{ name: 'classrooms.create', query: { branch_id: branch.id } }" class="btn btn-sm btn-success">
                      <i class="bi bi-plus-lg me-1"></i>Add Classroom
                    </router-link>
                    <span v-else class="text-secondary small">Inactive branch: cannot add classrooms</span>
                  </template>
                </div>
                <div class="card-body table-responsive p-0">
                  <table class="table table-hover table-data mb-0">
                    <thead>
                      <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Building / Floor</th>
                        <th class="text-center">Capacity</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Available</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="c in branch.classrooms" :key="c.id">
                        <td>{{ c.classroom_code }}</td>
                        <td>
                          <router-link :to="{ name: 'classrooms.show', params: { id: c.id } }">{{ c.classroom_name }}</router-link>
                        </td>
                        <td>{{ c.building || "-" }} / {{ c.floor || "-" }}</td>
                        <td class="text-center">{{ c.capacity }}</td>
                        <td class="text-center"><StatusBadge type="classroom" :status="c.status" /></td>
                        <td class="text-center">
                          <i class="bi" :class="c.is_available ? 'bi-check-circle-fill text-success' : 'bi-x-circle text-secondary'"
                            :title="c.is_available ? 'Available' : 'Not available'"></i>
                        </td>
                      </tr>
                      <tr v-if="branch.classrooms.length === 0">
                        <td colspan="6" class="text-center text-secondary py-4">
                          <i class="bi bi-inbox fs-2 d-block mb-1"></i>This branch has no classrooms yet.
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </template>
      </div>
    </div>
  </main>
</template>

<script setup>
import { computed, onMounted, ref, watch } from "vue";
import { useRouter } from "vue-router";
import LoadingState from "@/components/includes/controls/LoadingState.vue";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import StatusBadge from "@/components/includes/controls/StatusBadge.vue";
import { apiDeleteBranch, apiReadBranch, apiUpdateBranchStatus } from "@/functions/api/branch";
import { formatDateTime, formatNumber } from "@/functions/format";
import { ConfirmModal, ErrorModal, MessageModal, ToastMessage } from "@/functions/swal";
import { useUserStore } from "@/stores/user";

const props = defineProps({ id: { type: [String, Number], required: true } });

const router = useRouter();
const userStore = useUserStore();
const branch = ref(null);
const loading = ref(true);
const busy = ref(false);

// Classrooms of an inactive branch are never available
const availableCount = computed(() => branch.value?.classrooms.filter((c) => c.is_available).length ?? 0);

async function fetchBranch(showSpinner = true) {
  if (showSpinner) loading.value = true;
  try {
    const { data } = await apiReadBranch(props.id);
    branch.value = data.branch;
  } catch (error) {
    if (error.response?.status !== 401) {
      await ErrorModal(error);
      router.replace({ name: "branches" });
    }
  } finally {
    loading.value = false;
  }
}

onMounted(() => fetchBranch());
watch(() => props.id, () => fetchBranch());

async function toggleStatus() {
  if (busy.value) return;
  const next = branch.value.status === "active" ? "inactive" : "active";
  if (next === "inactive") {
    const confirmed = await ConfirmModal({
      title: "Deactivate branch?",
      text: "It will not be able to receive new classrooms, and its classrooms will not be available.",
      confirmButtonText: "Yes, deactivate",
    });
    if (!confirmed) return;
  }
  busy.value = true;
  try {
    const { data } = await apiUpdateBranchStatus(props.id, next);
    ToastMessage("success", data.message);
    await fetchBranch(false);
  } catch (error) {
    ErrorModal(error);
  } finally {
    busy.value = false;
  }
}

async function removeBranch() {
  if (branch.value.classrooms_count > 0) {
    return MessageModal({
      icon: "warning",
      title: "Cannot delete",
      text: `This branch still has ${branch.value.classrooms_count} classroom(s). Delete or move them first.`,
    });
  }
  const confirmed = await ConfirmModal({
    title: "Delete branch?",
    text: `Are you sure you want to delete "${branch.value.branch_name}"? This action cannot be undone.`,
  });
  if (!confirmed) return;

  busy.value = true;
  try {
    const { data } = await apiDeleteBranch(props.id);
    ToastMessage("success", data.message);
    router.push({ name: "branches" });
  } catch (error) {
    ErrorModal(error);
  } finally {
    busy.value = false;
  }
}
</script>
