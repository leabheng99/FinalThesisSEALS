<template>
  <main class="app-main">
    <PageHeader :title="$t('Courses & Levels')" :breadcrumbs="[{ label: 'School Management' }, { label: 'Courses' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <CustomTablePaginated :title="$t('Courses')" :columns="columns" :items="items" :loading="loading"
          empty-text="No courses found." search-placeholder="Code or name..."
          v-model:current-page="currentPage" v-model:page-size="pageSize" v-model:last-page="lastPage"
          v-model:total="total" v-model:keyword="keyword" @search="onSearch">
          <template #tools>
            <select v-model="filters.status" class="form-select" style="width: auto" :aria-label="$t('Filter by status')">
              <option value="">{{ $t("All statuses") }}</option>
              <option v-for="s in ACTIVE_STATUSES" :key="s.value" :value="s.value">{{ $t(s.label) }}</option>
            </select>
            <button v-if="canManage" type="button" class="btn btn-success text-nowrap" @click="openModal()">
              <i class="bi bi-plus-lg me-1"></i>{{ $t("Add Course") }}
            </button>
          </template>

          <template #cell-no="{ index }">{{ rowNumber(index) }}</template>
          <template #cell-course_name="{ item }">
            <router-link v-if="userStore.can('classes.view')" :to="{ name: 'classes', query: { course_id: item.id } }" :title="$t('View this course\'s classes')">
              {{ item.course_name }}
            </router-link>
            <template v-else>{{ item.course_name }}</template>
          </template>
          <template #cell-category="{ item }"><StatusBadge type="category" :status="item.category" /></template>
          <template #cell-fee="{ item }">{{ formatMoney(item.fee) }}</template>
          <template #cell-duration_months="{ item }">{{ $t(item.duration_months ? `${item.duration_months} month(s)` : "-") }}</template>
          <template #cell-levels_count="{ item }">
            <button type="button" class="btn btn-sm btn-outline-primary" @click="openLevels(item)">
              {{ item.levels_count }} <i class="bi bi-list-ol ms-1"></i>
            </button>
          </template>
          <template #cell-classes_count="{ item }"><span class="badge text-bg-info">{{ item.classes_count }}</span></template>
          <template #cell-status="{ item }"><StatusBadge type="course" :status="item.status" /></template>
          <template #cell-actions="{ item }">
            <div class="btn-group btn-group-sm" role="group" :aria-label="`Actions for ${item.course_name}`">
              <router-link :to="{ name: 'schedules', query: { course_id: item.id } }" class="btn btn-outline-info" :title="$t('View schedule')">
                <i class="bi bi-calendar-week"></i>
              </router-link>
              <template v-if="canManage">
                <button type="button" class="btn btn-outline-secondary" :title="$t('Edit')" @click="openModal(item)">
                  <i class="bi bi-pencil"></i>
                </button>
                <button type="button" class="btn" :disabled="busyId === item.id"
                  :class="item.status === 'active' ? 'btn-outline-warning' : 'btn-outline-success'"
                  :title="$t(item.status === 'active' ? 'Deactivate' : 'Activate')" @click="toggleStatus(item)">
                  <i class="bi" :class="item.status === 'active' ? 'bi-slash-circle' : 'bi-check-circle'"></i>
                </button>
                <button type="button" class="btn btn-outline-danger" :title="$t('Delete')" :disabled="busyId === item.id"
                  @click="removeCourse(item)">
                  <i class="bi bi-trash"></i>
                </button>
              </template>
            </div>
          </template>
        </CustomTablePaginated>
      </div>
    </div>

    <!-- Create / edit course -->
    <div ref="modalEl" class="modal fade" tabindex="-1" aria-labelledby="courseModalTitle" aria-hidden="true">
      <div class="modal-dialog">
        <form class="modal-content" novalidate @submit.prevent="save">
          <div class="modal-header">
            <h5 id="courseModalTitle" class="modal-title">{{ $t(form.id ? "Edit Course" : "Add Course") }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" :aria-label="$t('Close')"></button>
          </div>
          <div class="modal-body">
            <div class="row g-3">
              <div class="col-4">
                <label for="courseCode" class="form-label">{{ $t("Code") }} <span class="text-danger">*</span></label>
                <input id="courseCode" v-model.trim="form.course_code" type="text" class="form-control" maxlength="30"
                  :placeholder="$t('e.g. ENG')" :class="{ 'is-invalid': !!errors.course_code }" />
                <div class="invalid-feedback">{{ $t(errors.course_code) }}</div>
              </div>
              <div class="col-8">
                <label for="courseName" class="form-label">{{ $t("Course Name") }} <span class="text-danger">*</span></label>
                <input id="courseName" v-model.trim="form.course_name" type="text" class="form-control" maxlength="150"
                  :class="{ 'is-invalid': !!errors.course_name }" />
                <div class="invalid-feedback">{{ $t(errors.course_name) }}</div>
              </div>
              <div class="col-6">
                <label for="courseCategory" class="form-label">{{ $t("Category") }} <span class="text-danger">*</span></label>
                <select id="courseCategory" v-model="form.category" class="form-select" :class="{ 'is-invalid': !!errors.category }">
                  <option v-for="c in COURSE_CATEGORIES" :key="c.value" :value="c.value">{{ $t(c.label) }}</option>
                </select>
                <div class="invalid-feedback">{{ $t(errors.category) }}</div>
              </div>
              <div class="col-6">
                <label for="courseStatus" class="form-label">{{ $t("Status") }} <span class="text-danger">*</span></label>
                <select id="courseStatus" v-model="form.status" class="form-select" :class="{ 'is-invalid': !!errors.status }">
                  <option v-for="s in ACTIVE_STATUSES" :key="s.value" :value="s.value">{{ $t(s.label) }}</option>
                </select>
                <div class="invalid-feedback">{{ $t(errors.status) }}</div>
              </div>
              <div class="col-6">
                <label for="courseFee" class="form-label">{{ $t("Standard Fee (USD)") }}</label>
                <div class="input-group has-validation">
                  <span class="input-group-text">$</span>
                  <input id="courseFee" v-model.number="form.fee" type="number" min="0" step="0.01" class="form-control"
                    :class="{ 'is-invalid': !!errors.fee }" />
                  <div class="invalid-feedback">{{ $t(errors.fee) }}</div>
                </div>
              </div>
              <div class="col-6">
                <label for="courseDuration" class="form-label">{{ $t("Duration") }}</label>
                <div class="input-group has-validation">
                  <input id="courseDuration" v-model.number="form.duration_months" type="number" min="1" max="120" step="1"
                    class="form-control" :class="{ 'is-invalid': !!errors.duration_months }" />
                  <span class="input-group-text">{{ $t("months") }}</span>
                  <div class="invalid-feedback">{{ $t(errors.duration_months) }}</div>
                </div>
              </div>
              <div class="col-12">
                <label for="courseDescription" class="form-label">{{ $t("Description") }}</label>
                <textarea id="courseDescription" v-model.trim="form.description" rows="3" class="form-control"
                  maxlength="2000" :class="{ 'is-invalid': !!errors.description }"></textarea>
                <div class="invalid-feedback">{{ $t(errors.description) }}</div>
              </div>
            </div>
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

    <!-- Levels of one course -->
    <div ref="levelsEl" class="modal fade" tabindex="-1" aria-labelledby="levelsModalTitle" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h5 id="levelsModalTitle" class="modal-title">{{ $t("Levels") }} — {{ levelCourse?.course_name }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" :aria-label="$t('Close')"></button>
          </div>
          <div class="modal-body">
            <LoadingState v-if="levelsLoading" />
            <div v-else class="table-responsive">
              <table class="table table-sm table-data align-middle">
                <thead>
                  <tr>
                    <th class="text-center">{{ $t("Order") }}</th>
                    <th>{{ $t("Level") }}</th>
                    <th class="text-end">{{ $t("Fee") }}</th>
                    <th class="text-center">{{ $t("Months") }}</th>
                    <th class="text-center">{{ $t("Classes") }}</th>
                    <th class="text-center">{{ $t("Status") }}</th>
                    <th v-if="canManage" class="text-center">{{ $t("Actions") }}</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="l in levels" :key="l.id">
                    <td class="text-center">{{ l.sort_order }}</td>
                    <td>{{ l.level_name }}</td>
                    <td class="text-end">{{ $t(l.fee === null ? "course fee" : formatMoney(l.fee)) }}</td>
                    <td class="text-center">{{ l.duration_months || "-" }}</td>
                    <td class="text-center">{{ l.classes_count }}</td>
                    <td class="text-center"><StatusBadge type="level" :status="l.status" /></td>
                    <td v-if="canManage" class="text-center text-nowrap">
                      <button type="button" class="btn btn-sm btn-outline-secondary me-1" :title="$t('Edit')" @click="editLevel(l)"><i class="bi bi-pencil"></i></button>
                      <button type="button" class="btn btn-sm btn-outline-danger" :title="$t('Delete')" @click="removeLevel(l)"><i class="bi bi-trash"></i></button>
                    </td>
                  </tr>
                  <tr v-if="levels.length === 0">
                    <td :colspan="canManage ? 7 : 6" class="text-center text-secondary py-3">{{ $t("No levels yet. Classes can still be created without a level.") }}</td>
                  </tr>
                </tbody>
              </table>
            </div>

            <form v-if="canManage" class="border rounded p-3 bg-body-tertiary" novalidate @submit.prevent="saveLevel">
              <h6 class="mb-3">{{ $t(levelForm.id ? "Edit level" : "Add level") }}</h6>
              <div class="row g-2">
                <div class="col-md-4">
                  <label for="levelName" class="form-label small">{{ $t("Level name") }} <span class="text-danger">*</span></label>
                  <input id="levelName" v-model.trim="levelForm.level_name" class="form-control form-control-sm" maxlength="100"
                    :placeholder="$t('e.g. Level 1')" :class="{ 'is-invalid': !!levelErrors.level_name }" />
                  <div class="invalid-feedback">{{ $t(levelErrors.level_name) }}</div>
                </div>
                <div class="col-md-2">
                  <label for="levelOrder" class="form-label small">{{ $t("Order") }}</label>
                  <input id="levelOrder" v-model.number="levelForm.sort_order" type="number" min="0" class="form-control form-control-sm" />
                </div>
                <div class="col-md-2">
                  <label for="levelFee" class="form-label small">{{ $t("Fee ($)") }}</label>
                  <input id="levelFee" v-model="levelForm.fee" type="number" min="0" step="0.01" class="form-control form-control-sm"
                    :placeholder="$t('course')" :class="{ 'is-invalid': !!levelErrors.fee }" />
                  <div class="invalid-feedback">{{ $t(levelErrors.fee) }}</div>
                </div>
                <div class="col-md-2">
                  <label for="levelMonths" class="form-label small">{{ $t("Months") }}</label>
                  <input id="levelMonths" v-model="levelForm.duration_months" type="number" min="1" class="form-control form-control-sm"
                    :class="{ 'is-invalid': !!levelErrors.duration_months }" />
                  <div class="invalid-feedback">{{ $t(levelErrors.duration_months) }}</div>
                </div>
                <div class="col-md-2">
                  <label for="levelStatus" class="form-label small">{{ $t("Status") }}</label>
                  <select id="levelStatus" v-model="levelForm.status" class="form-select form-select-sm">
                    <option v-for="s in ACTIVE_STATUSES" :key="s.value" :value="s.value">{{ $t(s.label) }}</option>
                  </select>
                </div>
              </div>
              <div class="mt-3 d-flex gap-2 justify-content-end">
                <button v-if="levelForm.id" type="button" class="btn btn-sm btn-outline-secondary" @click="resetLevelForm">{{ $t("Cancel edit") }}</button>
                <button type="submit" class="btn btn-sm btn-primary" :disabled="levelSaving">
                  <span v-if="levelSaving" class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>
                  {{ $t(levelForm.id ? "Update level" : "Add level") }}
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </main>
</template>

<script setup>
import { t } from "@/i18n";
import { computed, onBeforeUnmount, onMounted, reactive, ref } from "vue";
import { Modal } from "bootstrap";
import CustomTablePaginated from "@/components/includes/controls/CustomTablePaginated.vue";
import LoadingState from "@/components/includes/controls/LoadingState.vue";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import StatusBadge from "@/components/includes/controls/StatusBadge.vue";
import {
  apiCreateCourse, apiCreateCourseLevel, apiDeleteCourse, apiDeleteCourseLevel, apiGetCourseLevels, apiGetCourses,
  apiUpdateCourse, apiUpdateCourseLevel, apiUpdateCourseStatus,
} from "@/functions/api/course";
import { formatMoney } from "@/functions/format";
import { usePaginatedList } from "@/functions/paginatedList";
import { ACTIVE_STATUSES, applyValidationErrors, clearErrors, COURSE_CATEGORIES } from "@/functions/status";
import { ConfirmModal, ErrorModal, MessageModal, ToastMessage } from "@/functions/swal";
import { useUserStore } from "@/stores/user";

const userStore = useUserStore();
const canManage = computed(() => userStore.can("courses.manage"));

const columns = [
  { key: "no", label: "No.", class: "text-center" },
  { key: "course_code", label: "Code" },
  { key: "course_name", label: "Course Name" },
  { key: "category", label: "Category", class: "text-center" },
  { key: "fee", label: "Std. Fee", class: "text-end" },
  { key: "duration_months", label: "Duration" },
  { key: "levels_count", label: "Levels", class: "text-center" },
  { key: "classes_count", label: "Classes", class: "text-center" },
  { key: "status", label: "Status", class: "text-center" },
  { key: "actions", label: "Actions", class: "text-center text-nowrap" },
];

const filters = reactive({ status: "" });
const { items, currentPage, pageSize, total, lastPage, keyword, loading, load, onSearch, rowNumber } =
  usePaginatedList(apiGetCourses, "courses", filters);

const busyId = ref(null);
const submitting = ref(false);
const EMPTY_FORM = { id: null, course_code: "", course_name: "", category: "language", fee: 0, duration_months: null, description: "", status: "active" };
const form = reactive({ ...EMPTY_FORM });
const errors = reactive({ course_code: "", course_name: "", category: "", fee: "", duration_months: "", description: "", status: "" });

const modalEl = ref(null);
const levelsEl = ref(null);
let modal = null;
let levelsModal = null;
onMounted(() => {
  modal = new Modal(modalEl.value);
  levelsModal = new Modal(levelsEl.value);
  load();
});
onBeforeUnmount(() => {
  modal?.dispose();
  levelsModal?.dispose();
});

function openModal(course = null) {
  Object.assign(form, EMPTY_FORM, course ? { ...course, description: course.description || "" } : {});
  clearErrors(errors);
  modal.show();
}

async function save() {
  if (submitting.value) return;
  clearErrors(errors);
  if (!form.course_code) errors.course_code = "The code field is required.";
  if (!form.course_name) errors.course_name = "The course name field is required.";
  if (form.fee === "" || form.fee === null || Number(form.fee) < 0) errors.fee = "The fee must be zero or more.";
  if (Object.values(errors).some(Boolean)) return;

  submitting.value = true;
  const payload = {
    course_code: form.course_code, course_name: form.course_name, category: form.category, fee: Number(form.fee),
    duration_months: form.duration_months || null, description: form.description || null, status: form.status,
  };
  try {
    const { data } = form.id ? await apiUpdateCourse(form.id, payload) : await apiCreateCourse(payload);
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

async function toggleStatus(course) {
  const next = course.status === "active" ? "inactive" : "active";
  if (next === "inactive") {
    const confirmed = await ConfirmModal({
      title: "Deactivate course?",
      text: t("\"{name}\" can no longer be used for new classes or teaching sessions. Existing ones are kept.", { name: course.course_name }),
      confirmButtonText: "Yes, deactivate",
    });
    if (!confirmed) return;
  }
  busyId.value = course.id;
  try {
    const { data } = await apiUpdateCourseStatus(course.id, next);
    items.value = items.value.map((c) => (c.id === course.id ? data.course : c));
    ToastMessage("success", data.message);
  } catch (error) {
    ErrorModal(error);
  } finally {
    busyId.value = null;
  }
}

async function removeCourse(course) {
  if (course.classes_count > 0 || course.schedules_count > 0) {
    return MessageModal({
      icon: "warning",
      title: "Cannot delete",
      text: t("\"{name}\" is used by {count} class(es) and {count1} teaching session(s). Deactivate the course instead.", { name: course.course_name, count: course.classes_count, count1: course.schedules_count }),
    });
  }
  const confirmed = await ConfirmModal({
    title: "Delete course?",
    text: t("Are you sure you want to delete \"{name}\"? This action cannot be undone.", { name: course.course_name }),
  });
  if (!confirmed) return;

  busyId.value = course.id;
  try {
    const { data } = await apiDeleteCourse(course.id);
    ToastMessage("success", data.message);
    await load();
  } catch (error) {
    ErrorModal(error);
  } finally {
    busyId.value = null;
  }
}

/* ------------------------------------------------------------ Levels */

const levelCourse = ref(null);
const levels = ref([]);
const levelsLoading = ref(false);
const levelSaving = ref(false);
const EMPTY_LEVEL = { id: null, level_name: "", sort_order: 0, fee: "", duration_months: "", status: "active" };
const levelForm = reactive({ ...EMPTY_LEVEL });
const levelErrors = reactive({ level_name: "", fee: "", duration_months: "" });

function resetLevelForm() {
  Object.assign(levelForm, EMPTY_LEVEL, { sort_order: levels.value.length + 1 });
  clearErrors(levelErrors);
}

async function loadLevels() {
  levelsLoading.value = true;
  try {
    const { data } = await apiGetCourseLevels(levelCourse.value.id);
    levels.value = data.levels;
  } catch (error) {
    ErrorModal(error);
  } finally {
    levelsLoading.value = false;
  }
}

async function openLevels(course) {
  levelCourse.value = course;
  levels.value = [];
  levelsModal.show();
  await loadLevels();
  resetLevelForm();
}

function editLevel(level) {
  Object.assign(levelForm, { ...level, fee: level.fee ?? "", duration_months: level.duration_months ?? "" });
  clearErrors(levelErrors);
}

async function saveLevel() {
  clearErrors(levelErrors);
  if (!levelForm.level_name) {
    levelErrors.level_name = "The level name field is required.";
    return;
  }
  levelSaving.value = true;
  const payload = {
    level_name: levelForm.level_name,
    sort_order: Number(levelForm.sort_order) || 0,
    fee: levelForm.fee === "" ? null : Number(levelForm.fee),
    duration_months: levelForm.duration_months === "" ? null : Number(levelForm.duration_months),
    status: levelForm.status,
  };
  try {
    const { data } = levelForm.id
      ? await apiUpdateCourseLevel(levelCourse.value.id, levelForm.id, payload)
      : await apiCreateCourseLevel(levelCourse.value.id, payload);
    ToastMessage("success", data.message);
    await loadLevels();
    resetLevelForm();
    load();
  } catch (error) {
    const matched = error.response?.status === 422 && applyValidationErrors(levelErrors, error.response.data);
    if (!matched) ErrorModal(error);
  } finally {
    levelSaving.value = false;
  }
}

async function removeLevel(level) {
  const confirmed = await ConfirmModal({ title: "Delete level?", text: t("Delete \"{name}\"?", { name: level.level_name }) });
  if (!confirmed) return;
  try {
    const { data } = await apiDeleteCourseLevel(levelCourse.value.id, level.id);
    ToastMessage("success", data.message);
    await loadLevels();
    load();
  } catch (error) {
    ErrorModal(error);
  }
}
</script>
