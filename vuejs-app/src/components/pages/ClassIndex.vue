<template>
  <main class="app-main">
    <PageHeader :title="$t('Classes & Student Lists')" :breadcrumbs="[{ label: 'Students' }, { label: 'Classes' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <CustomTablePaginated :title="$t('Classes')" :columns="columns" :items="items" :loading="loading"
          empty-text="No classes found." search-placeholder="Class code or name..."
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
            <select v-model="filters.academic_term_id" class="form-select" style="width: auto" :aria-label="$t('Term')">
              <option value="">{{ $t("All terms") }}</option>
              <option v-for="t in terms" :key="t.id" :value="t.id">{{ t.term_name }}</option>
            </select>
            <select v-model="filters.status" class="form-select" style="width: auto" :aria-label="$t('Status')">
              <option value="">{{ $t("All statuses") }}</option>
              <option v-for="s in CLASS_STATUSES" :key="s.value" :value="s.value">{{ $t(s.label) }}</option>
            </select>
            <select v-model="filters.availability" class="form-select" style="width: auto" :aria-label="$t('Seats')">
              <option value="">{{ $t("Any seats") }}</option>
              <option value="available">{{ $t("Seats available") }}</option>
              <option value="full">{{ $t("FULL") }}</option>
            </select>
            <router-link v-if="userStore.can('classes.manage')" :to="{ name: 'classes.create' }" class="btn btn-success text-nowrap">
              <i class="bi bi-plus-lg me-1"></i>{{ $t("Add Class") }}
            </router-link>
          </template>

          <template #cell-no="{ index }">{{ rowNumber(index) }}</template>
          <template #cell-class_name="{ item }">
            <router-link :to="{ name: 'classes.show', params: { id: item.id } }" class="fw-semibold">{{ item.class_name }}</router-link>
            <div class="small text-secondary">{{ item.class_code }} · {{ item.course?.course_name }}<template v-if="item.level"> – {{ item.level.level_name }}</template></div>
          </template>
          <template #cell-branch="{ item }">{{ item.branch?.branch_name }}</template>
          <template #cell-classroom="{ item }">{{ $t(item.classroom?.classroom_name || "-") }}</template>
          <template #cell-time="{ item }">
            <div>{{ daysLabel(item.days) }}</div>
            <div class="small text-secondary">{{ item.study_time || "-" }}</div>
          </template>
          <template #cell-dates="{ item }">
            <span class="text-nowrap">{{ formatDate(item.start_date) }}</span> → <span class="text-nowrap">{{ formatDate(item.end_date) }}</span>
          </template>
          <template #cell-fee="{ item }">{{ formatMoney(item.fee) }}<span class="small text-secondary">/{{ item.fee_unit }}</span></template>
          <template #cell-capacity="{ item }"><CapacityBar :enrolled="item.enrolled_count" :capacity="item.effective_capacity" /></template>
          <template #cell-status="{ item }"><StatusBadge type="class" :status="item.status" /></template>
          <template #cell-actions="{ item }">
            <div class="btn-group btn-group-sm">
              <router-link :to="{ name: 'classes.show', params: { id: item.id } }" class="btn btn-outline-primary" :title="$t('Student list')">
                <i class="bi bi-list-ul"></i>
              </router-link>
              <router-link v-if="userStore.can('classes.manage')" :to="{ name: 'classes.edit', params: { id: item.id } }"
                class="btn btn-outline-secondary" :title="$t('Edit')">
                <i class="bi bi-pencil"></i>
              </router-link>
            </div>
          </template>
        </CustomTablePaginated>
      </div>
    </div>
  </main>
</template>

<script setup>
import { onMounted, reactive, ref } from "vue";
import { useRoute } from "vue-router";
import CapacityBar from "@/components/includes/controls/CapacityBar.vue";
import CustomTablePaginated from "@/components/includes/controls/CustomTablePaginated.vue";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import StatusBadge from "@/components/includes/controls/StatusBadge.vue";
import { apiGetBranchOptions } from "@/functions/api/branch";
import { apiGetCourseOptions } from "@/functions/api/course";
import { apiGetClasses } from "@/functions/api/schoolClass";
import { apiGetTermOptions } from "@/functions/api/term";
import { daysLabel, formatDate, formatMoney } from "@/functions/format";
import { usePaginatedList } from "@/functions/paginatedList";
import { CLASS_STATUSES } from "@/functions/status";
import { useUserStore } from "@/stores/user";

const route = useRoute();
const userStore = useUserStore();

const columns = [
  { key: "no", label: "No.", class: "text-center" },
  { key: "class_name", label: "Class" },
  { key: "branch", label: "Branch" },
  { key: "classroom", label: "Room" },
  { key: "time", label: "Days / Time" },
  { key: "dates", label: "Dates" },
  { key: "fee", label: "Fee", class: "text-end" },
  { key: "capacity", label: "Students" },
  { key: "status", label: "Status", class: "text-center" },
  { key: "actions", label: "", class: "text-center text-nowrap" },
];

const q = (key) => (/^\d+$/.test(route.query[key] || "") ? Number(route.query[key]) : "");
const filters = reactive({
  branch_id: q("branch_id"), course_id: q("course_id"), academic_term_id: q("academic_term_id"),
  status: route.query.status || "", availability: "",
});
const { items, currentPage, pageSize, total, lastPage, keyword, loading, load, onSearch, rowNumber } =
  usePaginatedList(apiGetClasses, "classes", filters);

const branches = ref([]);
const courses = ref([]);
const terms = ref([]);

onMounted(async () => {
  load();
  const [b, c, t] = await Promise.allSettled([apiGetBranchOptions(), apiGetCourseOptions(), apiGetTermOptions()]);
  if (b.status === "fulfilled") branches.value = b.value.data.branches;
  if (c.status === "fulfilled") courses.value = c.value.data.courses;
  if (t.status === "fulfilled") terms.value = t.value.data.terms;
});
</script>
