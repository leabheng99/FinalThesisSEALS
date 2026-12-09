<template>
  <main class="app-main">
    <PageHeader :title="$t('Students')" :breadcrumbs="[{ label: 'Students' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <CustomTablePaginated :title="$t('Students')" :columns="columns" :items="items" :loading="loading"
          empty-text="No students found." search-placeholder="ID, name or phone..."
          v-model:current-page="currentPage" v-model:page-size="pageSize" v-model:last-page="lastPage"
          v-model:total="total" v-model:keyword="keyword" @search="onSearch">
          <template #tools>
            <select v-if="!userStore.branchScope" v-model="filters.branch_id" class="form-select" style="width: auto" :aria-label="$t('Branch')">
              <option value="">{{ $t("All branches") }}</option>
              <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.branch_name }}</option>
            </select>
            <select v-model="filters.course_id" class="form-select" style="width: auto" :aria-label="$t('Course')">
              <option value="">{{ $t("All courses") }}</option>
              <option v-for="c in courses" :key="c.id" :value="c.id">{{ c.course_name }}</option>
            </select>
            <select v-model="filters.status" class="form-select" style="width: auto" :aria-label="$t('Status')">
              <option value="">{{ $t("All statuses") }}</option>
              <option v-for="s in STUDENT_STATUSES" :key="s.value" :value="s.value">{{ $t(s.label) }}</option>
            </select>
            <router-link v-if="userStore.can('students.manage')" :to="{ name: 'students.create' }" class="btn btn-success text-nowrap">
              <i class="bi bi-person-plus me-1"></i>{{ $t("Register") }}
            </router-link>
          </template>

          <template #cell-no="{ index }">{{ rowNumber(index) }}</template>
          <template #cell-full_name="{ item }">
            <router-link :to="{ name: 'students.show', params: { id: item.id } }" class="fw-semibold">{{ item.full_name }}</router-link>
            <div v-if="item.latin_name" class="small text-secondary">{{ item.latin_name }}</div>
          </template>
          <template #cell-gender="{ item }"><span class="text-capitalize">{{ item.gender }}</span></template>
          <template #cell-phone="{ item }">{{ item.phone || item.guardian_phone || "-" }}</template>
          <template #cell-branch="{ item }">{{ item.branch?.branch_name }}</template>
          <template #cell-registration_date="{ item }">{{ formatDate(item.registration_date) }}</template>
          <template #cell-active_enrollments_count="{ item }"><span class="badge text-bg-primary">{{ item.active_enrollments_count }}</span></template>
          <template #cell-balance_total="{ item }">
            <span :class="item.balance_total > 0 ? 'text-danger fw-semibold' : 'text-secondary'">{{ formatMoney(item.balance_total) }}</span>
          </template>
          <template #cell-status="{ item }"><StatusBadge type="student" :status="item.status" /></template>
          <template #cell-actions="{ item }">
            <div class="btn-group btn-group-sm">
              <router-link :to="{ name: 'students.show', params: { id: item.id } }" class="btn btn-outline-primary" :title="$t('Open')"><i class="bi bi-eye"></i></router-link>
              <router-link v-if="userStore.can('students.manage')" :to="{ name: 'students.edit', params: { id: item.id } }"
                class="btn btn-outline-secondary" :title="$t('Edit')"><i class="bi bi-pencil"></i></router-link>
            </div>
          </template>
        </CustomTablePaginated>
      </div>
    </div>
  </main>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from "vue";
import CustomTablePaginated from "@/components/includes/controls/CustomTablePaginated.vue";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import StatusBadge from "@/components/includes/controls/StatusBadge.vue";
import { apiGetBranchOptions } from "@/functions/api/branch";
import { apiGetCourseOptions } from "@/functions/api/course";
import { apiGetStudents } from "@/functions/api/student";
import { formatDate, formatMoney } from "@/functions/format";
import { usePaginatedList } from "@/functions/paginatedList";
import { STUDENT_STATUSES } from "@/functions/status";
import { useUserStore } from "@/stores/user";

const userStore = useUserStore();

const columns = computed(() => [
  { key: "no", label: "No.", class: "text-center" },
  { key: "student_code", label: "Student ID" },
  { key: "full_name", label: "Name" },
  { key: "gender", label: "Gender" },
  { key: "phone", label: "Phone" },
  { key: "branch", label: "Branch" },
  { key: "registration_date", label: "Registered" },
  { key: "active_enrollments_count", label: "Classes", class: "text-center" },
  ...(userStore.can("payments.view") ? [{ key: "balance_total", label: "Balance", class: "text-end" }] : []),
  { key: "status", label: "Status", class: "text-center" },
  { key: "actions", label: "", class: "text-center text-nowrap" },
]);

const filters = reactive({ branch_id: "", course_id: "", status: "" });
const { items, currentPage, pageSize, total, lastPage, keyword, loading, load, onSearch, rowNumber } =
  usePaginatedList(apiGetStudents, "students", filters);

const branches = ref([]);
const courses = ref([]);
onMounted(async () => {
  load();
  const [b, c] = await Promise.allSettled([apiGetBranchOptions(), apiGetCourseOptions()]);
  if (b.status === "fulfilled") branches.value = b.value.data.branches;
  if (c.status === "fulfilled") courses.value = c.value.data.courses;
});
</script>
