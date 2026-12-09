<template>
  <main class="app-main">
    <PageHeader :title="$t('Teacher Management')" :breadcrumbs="[{ label: 'School Management' }, { label: 'Teachers' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <CustomTablePaginated :title="$t('Teachers')" :columns="columns" :items="items" :loading="loading"
          empty-text="No teachers found." search-placeholder="Code, name, phone..."
          v-model:current-page="currentPage" v-model:page-size="pageSize" v-model:last-page="lastPage"
          v-model:total="total" v-model:keyword="keyword" @search="onSearch">
          <template #tools>
            <select v-model="filters.status" class="form-select" style="width: auto" :aria-label="$t('Filter by status')">
              <option value="">{{ $t("All statuses") }}</option>
              <option v-for="s in ACTIVE_STATUSES" :key="s.value" :value="s.value">{{ $t(s.label) }}</option>
            </select>
            <button v-if="userStore.can('teachers.manage')" type="button" class="btn btn-success text-nowrap" @click="openModal()">
              <i class="bi bi-plus-lg me-1"></i>{{ $t("Add Teacher") }}
            </button>
          </template>

          <template #cell-no="{ index }">{{ rowNumber(index) }}</template>
          <template #cell-full_name="{ item }">
            <router-link :to="{ name: 'teachers.show', params: { id: item.id } }">{{ item.full_name }}</router-link>
          </template>
          <template #cell-gender="{ item }">{{ genderLabel(item.gender) }}</template>
          <template #cell-email="{ item }">{{ item.email || "-" }}</template>
          <template #cell-schedules_count="{ item }"><span class="badge text-bg-primary">{{ item.schedules_count }}</span></template>
          <template #cell-status="{ item }"><StatusBadge type="teacher" :status="item.status" /></template>
          <template #cell-actions="{ item }">
            <div class="btn-group btn-group-sm" role="group" :aria-label="`Actions for ${item.full_name}`">
              <router-link :to="{ name: 'teachers.show', params: { id: item.id } }" class="btn btn-outline-info" :title="$t('View timetable')">
                <i class="bi bi-eye"></i>
              </router-link>
              <template v-if="userStore.can('teachers.manage')">
                <button type="button" class="btn btn-outline-secondary" :title="$t('Edit')" @click="openModal(item)">
                  <i class="bi bi-pencil"></i>
                </button>
                <button type="button" class="btn" :disabled="busyId === item.id"
                  :class="item.status === 'active' ? 'btn-outline-warning' : 'btn-outline-success'"
                  :title="$t(item.status === 'active' ? 'Deactivate' : 'Activate')" @click="toggleStatus(item)">
                  <i class="bi" :class="item.status === 'active' ? 'bi-slash-circle' : 'bi-check-circle'"></i>
                </button>
                <button type="button" class="btn btn-outline-danger" :title="$t('Delete')" :disabled="busyId === item.id"
                  @click="removeTeacher(item)">
                  <i class="bi bi-trash"></i>
                </button>
              </template>
            </div>
          </template>
        </CustomTablePaginated>
      </div>
    </div>

    <TeacherFormModal ref="formModal" @saved="load" />
  </main>
</template>

<script setup>
import { t } from "@/i18n";
import { onMounted, reactive, ref } from "vue";
import CustomTablePaginated from "@/components/includes/controls/CustomTablePaginated.vue";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import StatusBadge from "@/components/includes/controls/StatusBadge.vue";
import TeacherFormModal from "@/components/includes/modals/TeacherFormModal.vue";
import { apiDeleteTeacher, apiGetTeachers, apiUpdateTeacherStatus } from "@/functions/api/teacher";
import { usePaginatedList } from "@/functions/paginatedList";
import { ACTIVE_STATUSES, GENDERS } from "@/functions/status";
import { ConfirmModal, ErrorModal, ToastMessage } from "@/functions/swal";
import { useUserStore } from "@/stores/user";

const userStore = useUserStore();

const columns = [
  { key: "no", label: "No.", class: "text-center" },
  { key: "teacher_code", label: "Code" },
  { key: "full_name", label: "Full Name" },
  { key: "gender", label: "Gender" },
  { key: "phone", label: "Phone" },
  { key: "email", label: "Email" },
  { key: "schedules_count", label: "Active Sessions", class: "text-center" },
  { key: "status", label: "Status", class: "text-center" },
  { key: "actions", label: "Actions", class: "text-center text-nowrap" },
];

const filters = reactive({ status: "" });
const { items, currentPage, pageSize, total, lastPage, keyword, loading, load, onSearch, rowNumber } =
  usePaginatedList(apiGetTeachers, "teachers", filters);

const busyId = ref(null);
const formModal = ref(null);

onMounted(load);

const genderLabel = (value) => GENDERS.find((g) => g.value === value)?.label || value;

function openModal(teacher = null) {
  formModal.value.open(teacher);
}

async function toggleStatus(teacher) {
  const next = teacher.status === "active" ? "inactive" : "active";
  if (next === "inactive") {
    const confirmed = await ConfirmModal({
      title: "Deactivate teacher?",
      text: t("{name} can no longer be assigned to new teaching sessions. Existing sessions are kept.", { name: teacher.full_name }),
      confirmButtonText: "Yes, deactivate",
    });
    if (!confirmed) return;
  }
  busyId.value = teacher.id;
  try {
    const { data } = await apiUpdateTeacherStatus(teacher.id, next);
    ToastMessage("success", data.message);
    await load();
  } catch (error) {
    ErrorModal(error);
  } finally {
    busyId.value = null;
  }
}

async function removeTeacher(teacher) {
  const confirmed = await ConfirmModal({
    title: "Delete teacher?",
    text: t("Are you sure you want to delete {name}? This action cannot be undone.", { name: teacher.full_name }),
  });
  if (!confirmed) return;

  busyId.value = teacher.id;
  try {
    const { data } = await apiDeleteTeacher(teacher.id);
    ToastMessage("success", data.message);
    await load();
  } catch (error) {
    ErrorModal(error); // 409 explains which sessions still use this teacher
  } finally {
    busyId.value = null;
  }
}
</script>
