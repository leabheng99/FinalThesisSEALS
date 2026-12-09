<template>
  <main class="app-main">
    <PageHeader :title="$t('Teaching Schedule')" :breadcrumbs="[{ label: 'School Management' }, { label: 'Teaching Schedule' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <!-- Filters shared by both views -->
        <div class="card mb-3">
          <div class="card-body py-2">
            <div class="d-flex flex-wrap gap-2 align-items-center">
              <div class="btn-group" role="group" :aria-label="$t('View')">
                <button type="button" class="btn" :class="view === 'timetable' ? 'btn-primary' : 'btn-outline-primary'"
                  @click="view = 'timetable'">
                  <i class="bi bi-calendar-week me-1"></i>{{ $t("Weekly Timetable") }}
                </button>
                <button type="button" class="btn" :class="view === 'list' ? 'btn-primary' : 'btn-outline-primary'"
                  @click="view = 'list'">
                  <i class="bi bi-list-ul me-1"></i>{{ $t("List") }}
                </button>
              </div>
              <select v-model="filters.branch_id" class="form-select" style="width: auto; max-width: 200px" :aria-label="$t('Filter by branch')">
                <option value="">{{ $t("All branches") }}</option>
                <option v-for="b in options.branches" :key="b.id" :value="b.id">{{ b.branch_name }}</option>
              </select>
              <select v-model="filters.classroom_id" class="form-select" style="width: auto; max-width: 200px" :aria-label="$t('Filter by classroom')">
                <option value="">{{ $t("All classrooms") }}</option>
                <option v-for="c in visibleClassrooms" :key="c.id" :value="c.id">{{ c.classroom_code }} - {{ c.classroom_name }}</option>
              </select>
              <select v-model="filters.teacher_id" class="form-select" style="width: auto; max-width: 200px" :aria-label="$t('Filter by teacher')">
                <option value="">{{ $t("All teachers") }}</option>
                <option v-for="t in options.teachers" :key="t.id" :value="t.id">{{ t.full_name }}</option>
              </select>
              <select v-model="filters.course_id" class="form-select" style="width: auto; max-width: 200px" :aria-label="$t('Filter by course')">
                <option value="">{{ $t("All courses") }}</option>
                <option v-for="c in options.courses" :key="c.id" :value="c.id">{{ c.course_name }}</option>
              </select>
              <button v-if="hasFilters" type="button" class="btn btn-link btn-sm" @click="clearFilters">{{ $t("Clear filters") }}</button>
              <router-link v-if="userStore.can('schedules.manage')" :to="{ name: 'schedules.create', query: createQuery }"
                class="btn btn-success ms-auto text-nowrap">
                <i class="bi bi-plus-lg me-1"></i>{{ $t("Add Session") }}
              </router-link>
            </div>
          </div>
        </div>

        <!-- Weekly timetable -->
        <div v-if="view === 'timetable'" class="card position-relative mb-4">
          <div class="card-header">
            <h3 class="card-title">{{ $t("Weekly Timetable") }} <small class="text-secondary">{{ $t("(active sessions)") }}</small></h3>
          </div>
          <div class="card-body">
            <p v-if="!timetableLoading && timetable.length === 0" class="text-secondary text-center py-4 mb-0">
              <i class="bi bi-calendar-x fs-2 d-block mb-1"></i>{{ $t("No active sessions match these filters.") }}
            </p>
            <WeeklyTimetable v-else :schedules="timetable" :linkable="userStore.can('schedules.manage')" />
          </div>
          <div v-if="timetableLoading" class="card-loading-overlay">
            <div class="spinner-border text-primary" role="status"><span class="visually-hidden">{{ $t("Loading...") }}</span></div>
          </div>
        </div>

        <!-- List -->
        <CustomTablePaginated v-else :title="$t('Teaching Sessions')" :columns="columns" :items="items" :loading="loading"
          empty-text="No teaching sessions found." search-placeholder="Teacher, course, room..."
          v-model:current-page="currentPage" v-model:page-size="pageSize" v-model:last-page="lastPage"
          v-model:total="total" v-model:keyword="keyword" @search="onSearch">
          <template #tools>
            <select v-model="filters.day" class="form-select" style="width: auto" :aria-label="$t('Filter by day')">
              <option value="">{{ $t("Any day") }}</option>
              <option v-for="d in WEEKDAYS" :key="d.value" :value="d.value">{{ $t(d.label) }}</option>
            </select>
            <select v-model="filters.status" class="form-select" style="width: auto" :aria-label="$t('Filter by status')">
              <option value="">{{ $t("All statuses") }}</option>
              <option v-for="s in ACTIVE_STATUSES" :key="s.value" :value="s.value">{{ $t(s.label) }}</option>
            </select>
          </template>

          <template #cell-no="{ index }">{{ rowNumber(index) }}</template>
          <template #cell-course="{ item }">{{ item.course?.course_name }}</template>
          <template #cell-teacher="{ item }">
            <router-link v-if="item.teacher" :to="{ name: 'teachers.show', params: { id: item.teacher.id } }">{{ item.teacher.full_name }}</router-link>
          </template>
          <template #cell-classroom="{ item }">
            <router-link v-if="item.classroom" :to="{ name: 'classrooms.show', params: { id: item.classroom.id } }">
              {{ item.classroom.classroom_code }}
            </router-link>
          </template>
          <template #cell-branch="{ item }">{{ $t(item.classroom?.branch?.branch_name || "-") }}</template>
          <template #cell-days="{ item }"><span class="text-nowrap">{{ item.days_label }}</span></template>
          <template #cell-time="{ item }"><span class="text-nowrap fw-semibold">{{ item.start_time }}–{{ item.end_time }}</span></template>
          <template #cell-status="{ item }"><StatusBadge type="schedule" :status="item.status" /></template>
          <template #cell-actions="{ item }">
            <div v-if="userStore.can('schedules.manage')" class="btn-group btn-group-sm" role="group" :aria-label="$t('Session actions')">
              <router-link :to="{ name: 'schedules.edit', params: { id: item.id } }" class="btn btn-outline-secondary" :title="$t('Edit')">
                <i class="bi bi-pencil"></i>
              </router-link>
              <button type="button" class="btn" :disabled="busyId === item.id"
                :class="item.status === 'active' ? 'btn-outline-warning' : 'btn-outline-success'"
                :title="$t(item.status === 'active' ? 'Deactivate' : 'Activate')" @click="toggleStatus(item)">
                <i class="bi" :class="item.status === 'active' ? 'bi-pause-circle' : 'bi-play-circle'"></i>
              </button>
              <button type="button" class="btn btn-outline-danger" :title="$t('Delete')" :disabled="busyId === item.id"
                @click="removeSession(item)">
                <i class="bi bi-trash"></i>
              </button>
            </div>
            <span v-else class="text-secondary">-</span>
          </template>
        </CustomTablePaginated>
      </div>
    </div>
  </main>
</template>

<script setup>
import { t } from "@/i18n";
import { computed, onMounted, reactive, ref, watch } from "vue";
import { useRoute } from "vue-router";
import CustomTablePaginated from "@/components/includes/controls/CustomTablePaginated.vue";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import StatusBadge from "@/components/includes/controls/StatusBadge.vue";
import WeeklyTimetable from "@/components/includes/controls/WeeklyTimetable.vue";
import { apiGetBranchOptions } from "@/functions/api/branch";
import { apiGetClassroomOptions } from "@/functions/api/classroom";
import { apiGetCourseOptions } from "@/functions/api/course";
import { apiDeleteSchedule, apiGetSchedules, apiGetTimetable, apiUpdateScheduleStatus } from "@/functions/api/schedule";
import { apiGetTeacherOptions } from "@/functions/api/teacher";
import { usePaginatedList } from "@/functions/paginatedList";
import { ACTIVE_STATUSES, WEEKDAYS } from "@/functions/status";
import { ConfirmModal, ErrorModal, ToastMessage } from "@/functions/swal";
import { useUserStore } from "@/stores/user";

const route = useRoute();
const userStore = useUserStore();

const columns = [
  { key: "no", label: "No.", class: "text-center" },
  { key: "course", label: "Course" },
  { key: "teacher", label: "Teacher" },
  { key: "classroom", label: "Classroom" },
  { key: "branch", label: "Branch" },
  { key: "days", label: "Days" },
  { key: "time", label: "Time" },
  { key: "status", label: "Status", class: "text-center" },
  { key: "actions", label: "Actions", class: "text-center text-nowrap" },
];

// Deep links: /schedules?course_id=1, ?teacher_id=, ?classroom_id=, ?branch_id=
const idFromQuery = (key) => (/^\d+$/.test(route.query[key] || "") ? Number(route.query[key]) : "");
// Timetable filters (shared); day/status only apply to the list view
const filters = reactive({
  branch_id: idFromQuery("branch_id"),
  classroom_id: idFromQuery("classroom_id"),
  teacher_id: idFromQuery("teacher_id"),
  course_id: idFromQuery("course_id"),
  day: "",
  status: "",
});

const view = ref(route.query.view === "list" ? "list" : "timetable");
const options = reactive({ branches: [], classrooms: [], teachers: [], courses: [] });
const busyId = ref(null);

const { items, currentPage, pageSize, total, lastPage, keyword, loading, load, onSearch, rowNumber } =
  usePaginatedList(apiGetSchedules, "schedules", filters);

const visibleClassrooms = computed(() =>
  filters.branch_id ? options.classrooms.filter((c) => c.branch?.id === filters.branch_id) : options.classrooms
);
const hasFilters = computed(() => ["branch_id", "classroom_id", "teacher_id", "course_id"].some((k) => filters[k] !== ""));

// Pre-fill "Add Session" with the teacher / classroom / course currently filtered on
const createQuery = computed(() =>
  Object.fromEntries(["teacher_id", "classroom_id", "course_id"].filter((k) => filters[k] !== "").map((k) => [k, filters[k]]))
);

function clearFilters() {
  Object.assign(filters, { branch_id: "", classroom_id: "", teacher_id: "", course_id: "" });
}

// Changing branch clears a classroom that belongs to another branch
watch(() => filters.branch_id, () => {
  if (filters.classroom_id && !visibleClassrooms.value.some((c) => c.id === filters.classroom_id)) filters.classroom_id = "";
});

// ---- Timetable view ----
const timetable = ref([]);
const timetableLoading = ref(false);
let timetableRequest = 0;

async function loadTimetable() {
  const id = ++timetableRequest;
  timetableLoading.value = true;
  try {
    const params = Object.fromEntries(
      ["branch_id", "classroom_id", "teacher_id", "course_id"].filter((k) => filters[k] !== "").map((k) => [k, filters[k]])
    );
    const { data } = await apiGetTimetable(params);
    if (id === timetableRequest) timetable.value = data.schedules;
  } catch (error) {
    if (id === timetableRequest && error.response?.status !== 401) ErrorModal(error);
  } finally {
    if (id === timetableRequest) timetableLoading.value = false;
  }
}

watch(
  () => [filters.branch_id, filters.classroom_id, filters.teacher_id, filters.course_id, view.value],
  () => (view.value === "timetable" ? loadTimetable() : null)
);

onMounted(async () => {
  view.value === "timetable" ? loadTimetable() : null;
  load();
  try {
    const [b, c, t, co] = await Promise.all([apiGetBranchOptions(), apiGetClassroomOptions(), apiGetTeacherOptions(), apiGetCourseOptions()]);
    options.branches = b.data.branches;
    options.classrooms = c.data.classrooms;
    options.teachers = t.data.teachers;
    options.courses = co.data.courses;
  } catch (error) {
    if (error.response?.status !== 401) ErrorModal(error);
  }
});

// ---- List actions ----
async function toggleStatus(session) {
  const next = session.status === "active" ? "inactive" : "active";
  busyId.value = session.id;
  try {
    const { data } = await apiUpdateScheduleStatus(session.id, next);
    items.value = items.value.map((s) => (s.id === session.id ? data.schedule : s));
    ToastMessage("success", data.message);
  } catch (error) {
    ErrorModal(error); // re-activating may fail with a double-booking message
  } finally {
    busyId.value = null;
  }
}

async function removeSession(session) {
  const confirmed = await ConfirmModal({
    title: "Delete teaching session?",
    text: t("{p1} with {p2} ({p3} {p4}–{p5}) will be removed.", { p1: session.course?.course_name, p2: session.teacher?.full_name, p3: session.days_label, p4: session.start_time, p5: session.end_time }),
  });
  if (!confirmed) return;

  busyId.value = session.id;
  try {
    const { data } = await apiDeleteSchedule(session.id);
    ToastMessage("success", data.message);
    await load();
  } catch (error) {
    ErrorModal(error);
  } finally {
    busyId.value = null;
  }
}
</script>
