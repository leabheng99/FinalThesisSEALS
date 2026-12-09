<template>
  <form class="card card-primary card-outline mb-4" novalidate @submit.prevent="onSubmit">
    <LoadingState v-if="optionsLoading" text="Loading branches, courses and terms..." />
    <div v-else class="card-body">
      <div v-if="terms.length === 0" class="alert alert-warning">
        {{ $t("No academic term exists yet.") }} <router-link :to="{ name: 'terms' }">{{ $t("Create an academic term") }}</router-link> {{ $t("first.") }}
      </div>

      <h6 class="text-secondary text-uppercase small fw-bold mb-3">{{ $t("Course & branch") }}</h6>
      <div class="row g-3 mb-4">
        <div class="col-md-4">
          <label for="classBranch" class="form-label">{{ $t("Branch") }} <span class="text-danger">*</span></label>
          <select id="classBranch" v-model="form.branch_id" class="form-select" :disabled="!!userStore.branchScope || hasEnrollments"
            :class="{ 'is-invalid': !!errors.branch_id }">
            <option :value="null" disabled>{{ $t("-- Select branch --") }}</option>
            <option v-for="b in branches" :key="b.id" :value="b.id" :disabled="b.status !== 'active' && b.id !== initial.branch_id">
              {{ b.branch_code }} - {{ b.branch_name }}{{ $t(b.status !== "active" ? " (inactive)" : "") }}
            </option>
          </select>
          <div class="invalid-feedback">{{ $t(errors.branch_id) }}</div>
        </div>
        <div class="col-md-4">
          <label for="classCourse" class="form-label">{{ $t("Course") }} <span class="text-danger">*</span></label>
          <select id="classCourse" v-model="form.course_id" class="form-select" :disabled="hasEnrollments"
            :class="{ 'is-invalid': !!errors.course_id }" @change="onCourseChange">
            <option :value="null" disabled>{{ $t("-- Select course --") }}</option>
            <option v-for="c in courses" :key="c.id" :value="c.id" :disabled="c.status !== 'active' && c.id !== initial.course_id">
              {{ c.course_name }}{{ $t(c.status !== "active" ? " (inactive)" : "") }}
            </option>
          </select>
          <div class="invalid-feedback">{{ $t(errors.course_id) }}</div>
        </div>
        <div class="col-md-4">
          <label for="classLevel" class="form-label">{{ $t("Level") }}</label>
          <select id="classLevel" v-model="form.course_level_id" class="form-select" :disabled="!selectedCourse"
            :class="{ 'is-invalid': !!errors.course_level_id }" @change="applyDefaultFee">
            <option :value="null">{{ $t(levels.length ? "-- No specific level --" : "No levels for this course") }}</option>
            <option v-for="l in levels" :key="l.id" :value="l.id" :disabled="l.status !== 'active' && l.id !== initial.course_level_id">
              {{ l.level_name }}{{ $t(l.status !== "active" ? " (inactive)" : "") }}
            </option>
          </select>
          <div class="invalid-feedback">{{ $t(errors.course_level_id) }}</div>
        </div>
        <div class="col-md-4">
          <label for="classTerm" class="form-label">{{ $t("Academic Term") }} <span class="text-danger">*</span></label>
          <select id="classTerm" v-model="form.academic_term_id" class="form-select" :class="{ 'is-invalid': !!errors.academic_term_id }"
            @change="applyTermDates">
            <option :value="null" disabled>{{ $t("-- Select term --") }}</option>
            <option v-for="t in terms" :key="t.id" :value="t.id" :disabled="t.status !== 'active' && t.id !== initial.academic_term_id">
              {{ t.term_name }} ({{ formatDate(t.start_date) }} → {{ formatDate(t.end_date) }})
            </option>
          </select>
          <div class="invalid-feedback">{{ $t(errors.academic_term_id) }}</div>
        </div>
        <div class="col-md-4">
          <label for="classCode" class="form-label">{{ $t("Class Code") }} <span class="text-danger">*</span></label>
          <input id="classCode" v-model.trim="form.class_code" class="form-control" maxlength="50" :placeholder="$t('e.g. ENG1-EV-A')"
            :class="{ 'is-invalid': !!errors.class_code }" />
          <div class="invalid-feedback">{{ $t(errors.class_code) }}</div>
          <div class="form-text">{{ $t("Unique within the branch.") }}</div>
        </div>
        <div class="col-md-4">
          <label for="className" class="form-label">{{ $t("Class Name") }} <span class="text-danger">*</span></label>
          <input id="className" v-model.trim="form.class_name" class="form-control" maxlength="150" :placeholder="$t('e.g. English Level 1 – Evening')"
            :class="{ 'is-invalid': !!errors.class_name }" />
          <div class="invalid-feedback">{{ $t(errors.class_name) }}</div>
        </div>
      </div>

      <h6 class="text-secondary text-uppercase small fw-bold mb-3">{{ $t("Room, teacher & capacity") }}</h6>
      <div class="row g-3 mb-4">
        <div class="col-md-4">
          <label for="classRoom" class="form-label">{{ $t("Classroom") }}</label>
          <select id="classRoom" v-model="form.classroom_id" class="form-select" :disabled="!form.branch_id"
            :class="{ 'is-invalid': !!errors.classroom_id }">
            <option :value="null">{{ $t("-- No classroom yet --") }}</option>
            <option v-for="r in branchClassrooms" :key="r.id" :value="r.id" :disabled="!r.can_host_sessions && r.id !== initial.classroom_id">
              {{ r.classroom_code }} - {{ r.classroom_name }} ({{ r.capacity }} {{ $t("seats") }}){{ $t(r.can_host_sessions ? "" : ` – ${r.status}`) }}
            </option>
          </select>
          <div class="invalid-feedback">{{ $t(errors.classroom_id) }}</div>
          <div class="form-text">{{ $t("Only classrooms of the selected branch are listed.") }}</div>
        </div>
        <div class="col-md-4">
          <label for="classTeacher" class="form-label">{{ $t("Teacher") }}</label>
          <select id="classTeacher" v-model="form.teacher_id" class="form-select" :class="{ 'is-invalid': !!errors.teacher_id }">
            <option :value="null">{{ $t("-- Not assigned --") }}</option>
            <option v-for="t in teachers" :key="t.id" :value="t.id" :disabled="t.status !== 'active' && t.id !== initial.teacher_id">
              {{ t.full_name }} ({{ t.teacher_code }}){{ $t(t.status !== "active" ? " – inactive" : "") }}
            </option>
          </select>
          <div class="invalid-feedback">{{ $t(errors.teacher_id) }}</div>
        </div>
        <div class="col-md-4">
          <label for="classCapacity" class="form-label">{{ $t("Maximum Students") }} <span class="text-danger">*</span></label>
          <div class="input-group has-validation">
            <input id="classCapacity" v-model.number="form.capacity" type="number" min="1" :max="selectedRoom?.capacity || 1000"
              class="form-control" :class="{ 'is-invalid': !!errors.capacity }" />
            <span class="input-group-text">{{ $t("students") }}</span>
            <div class="invalid-feedback">{{ $t(errors.capacity) }}</div>
          </div>
          <div class="form-text">
            <template v-if="selectedRoom">{{ $t("Room holds {n}.", { n: selectedRoom.capacity }) }}</template>
            <template v-if="initial.enrolled_count"> {{ $t("{n} already enrolled.", { n: initial.enrolled_count }) }}</template>
          </div>
        </div>
      </div>

      <h6 class="text-secondary text-uppercase small fw-bold mb-3">{{ $t("Fee, dates & study time") }}</h6>
      <div class="row g-3">
        <div class="col-md-3">
          <label for="classFee" class="form-label">{{ $t("Fee (USD)") }} <span class="text-danger">*</span></label>
          <div class="input-group has-validation">
            <span class="input-group-text">$</span>
            <input id="classFee" v-model.number="form.fee" type="number" min="0" step="0.01" class="form-control"
              :class="{ 'is-invalid': !!errors.fee }" />
            <div class="invalid-feedback">{{ $t(errors.fee) }}</div>
          </div>
        </div>
        <div class="col-md-3">
          <label for="classFeeUnit" class="form-label">{{ $t("Charged") }} <span class="text-danger">*</span></label>
          <select id="classFeeUnit" v-model="form.fee_unit" class="form-select" :class="{ 'is-invalid': !!errors.fee_unit }">
            <option v-for="u in FEE_UNITS" :key="u.value" :value="u.value">{{ $t(u.label) }}</option>
          </select>
          <div class="invalid-feedback">{{ $t(errors.fee_unit) }}</div>
        </div>
        <div class="col-md-3">
          <label for="classStart" class="form-label">{{ $t("Start date") }} <span class="text-danger">*</span></label>
          <input id="classStart" v-model="form.start_date" type="date" class="form-control" :min="selectedTerm?.start_date"
            :max="selectedTerm?.end_date" :class="{ 'is-invalid': !!errors.start_date }" />
          <div class="invalid-feedback">{{ $t(errors.start_date) }}</div>
        </div>
        <div class="col-md-3">
          <label for="classEnd" class="form-label">{{ $t("End date") }} <span class="text-danger">*</span></label>
          <input id="classEnd" v-model="form.end_date" type="date" class="form-control" :min="form.start_date"
            :max="selectedTerm?.end_date" :class="{ 'is-invalid': !!errors.end_date }" />
          <div class="invalid-feedback">{{ $t(errors.end_date) }}</div>
        </div>
        <div class="col-md-6">
          <span class="form-label d-block">{{ $t("Study days") }}</span>
          <div class="d-flex flex-wrap gap-1" role="group" :aria-label="$t('Study days')">
            <template v-for="d in WEEKDAYS" :key="d.value">
              <input :id="`day${d.value}`" v-model="form.days" type="checkbox" class="btn-check" :value="d.value" autocomplete="off" />
              <label class="btn btn-sm btn-outline-primary" :for="`day${d.value}`">{{ d.short }}</label>
            </template>
          </div>
          <div v-if="errors.days" class="invalid-feedback d-block">{{ $t(errors.days) }}</div>
        </div>
        <div class="col-md-3">
          <label for="classStartTime" class="form-label">{{ $t("Start time") }}</label>
          <input id="classStartTime" v-model="form.start_time" type="time" class="form-control" :class="{ 'is-invalid': !!errors.start_time }" />
          <div class="invalid-feedback">{{ $t(errors.start_time) }}</div>
        </div>
        <div class="col-md-3">
          <label for="classEndTime" class="form-label">{{ $t("End time") }}</label>
          <input id="classEndTime" v-model="form.end_time" type="time" class="form-control" :class="{ 'is-invalid': !!errors.end_time }" />
          <div class="invalid-feedback">{{ $t(errors.end_time) }}</div>
        </div>
        <div class="col-md-9">
          <label for="classNote" class="form-label">{{ $t("Note") }}</label>
          <input id="classNote" v-model.trim="form.note" class="form-control" maxlength="2000" />
        </div>
        <div class="col-md-3">
          <label for="classStatus" class="form-label">{{ $t("Status") }} <span class="text-danger">*</span></label>
          <select id="classStatus" v-model="form.status" class="form-select" :class="{ 'is-invalid': !!errors.status }">
            <option v-for="s in CLASS_STATUSES" :key="s.value" :value="s.value">{{ $t(s.label) }}</option>
          </select>
          <div class="invalid-feedback">{{ $t(errors.status) }}</div>
        </div>
      </div>
    </div>
    <div class="card-footer d-flex justify-content-between">
      <router-link :to="cancelTo" class="btn btn-outline-secondary">{{ $t("Cancel") }}</router-link>
      <button type="submit" class="btn btn-primary" :disabled="submitting || optionsLoading">
        <span v-if="submitting" class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>
        <i v-else class="bi bi-save me-1"></i>{{ $t(submitting ? "Saving..." : submitLabel) }}
      </button>
    </div>
  </form>
</template>

<script setup>
import { t } from "@/i18n";
import { computed, onMounted, reactive, ref } from "vue";
import LoadingState from "@/components/includes/controls/LoadingState.vue";
import { apiGetBranchOptions } from "@/functions/api/branch";
import { apiGetClassroomOptions } from "@/functions/api/classroom";
import { apiGetCourseOptions } from "@/functions/api/course";
import { apiGetTeacherOptions } from "@/functions/api/teacher";
import { apiGetTermOptions } from "@/functions/api/term";
import { formatDate } from "@/functions/format";
import { CLASS_STATUSES, FEE_UNITS, WEEKDAYS } from "@/functions/status";
import { ErrorModal } from "@/functions/swal";
import { useUserStore } from "@/stores/user";

const props = defineProps({
  initial: { type: Object, default: () => ({}) },
  submitting: { type: Boolean, default: false },
  submitLabel: { type: String, default: "Save" },
  cancelTo: { type: [String, Object], default: () => ({ name: "classes" }) },
});
const emit = defineEmits(["submit"]);
const userStore = useUserStore();

const FIELDS = [
  "branch_id", "course_id", "course_level_id", "academic_term_id", "classroom_id", "teacher_id", "class_code", "class_name",
  "capacity", "fee", "fee_unit", "start_date", "end_date", "days", "start_time", "end_time", "note", "status",
];
const errors = reactive(Object.fromEntries(FIELDS.map((f) => [f, ""])));
const form = reactive({
  branch_id: userStore.branchScope, course_id: null, course_level_id: null, academic_term_id: null, classroom_id: null,
  teacher_id: null, class_code: "", class_name: "", capacity: 25, fee: null, fee_unit: "month", start_date: "", end_date: "",
  days: [], start_time: "", end_time: "", note: "", status: "open",
});
FIELDS.forEach((key) => {
  if (props.initial[key] !== undefined && props.initial[key] !== null) form[key] = props.initial[key];
});
form.days = [...(form.days || [])];

const hasEnrollments = computed(() => (props.initial.enrolled_count || 0) > 0);

const branches = ref([]);
const courses = ref([]);
const terms = ref([]);
const classrooms = ref([]);
const teachers = ref([]);
const optionsLoading = ref(true);

onMounted(async () => {
  try {
    const [b, c, t, r, te] = await Promise.all([
      apiGetBranchOptions(), apiGetCourseOptions(), apiGetTermOptions(), apiGetClassroomOptions(), apiGetTeacherOptions(),
    ]);
    branches.value = b.data.branches;
    courses.value = c.data.courses;
    terms.value = t.data.terms;
    classrooms.value = r.data.classrooms;
    teachers.value = te.data.teachers;
    // Course pre-selected from a link (?course_id=): suggest its standard fee
    if (form.course_id && (form.fee === null || form.fee === "")) applyDefaultFee();
    if (!form.academic_term_id) {
      const current = terms.value.find((term) => term.status === "active");
      if (current) {
        form.academic_term_id = current.id;
        applyTermDates();
      }
    }
  } catch (error) {
    ErrorModal(error);
  } finally {
    optionsLoading.value = false;
  }
});

const selectedCourse = computed(() => courses.value.find((c) => c.id === form.course_id));
const levels = computed(() => selectedCourse.value?.levels || []);
const selectedTerm = computed(() => terms.value.find((t) => t.id === form.academic_term_id));
const branchClassrooms = computed(() => classrooms.value.filter((r) => r.branch?.id === form.branch_id));
const selectedRoom = computed(() => classrooms.value.find((r) => r.id === form.classroom_id));

function onCourseChange() {
  form.course_level_id = null;
  applyDefaultFee();
}

// Suggest the level fee (or the course standard fee) when choosing a course / level
function applyDefaultFee() {
  const level = levels.value.find((l) => l.id === form.course_level_id);
  const fee = level?.fee ?? selectedCourse.value?.fee;
  if (fee !== undefined && fee !== null && (form.fee === null || form.fee === "" || !props.initial.id)) form.fee = fee;
}

function applyTermDates() {
  if (!selectedTerm.value) return;
  if (!form.start_date || form.start_date < selectedTerm.value.start_date) form.start_date = selectedTerm.value.start_date;
  if (!form.end_date || form.end_date > selectedTerm.value.end_date) form.end_date = selectedTerm.value.end_date;
}

function validate() {
  FIELDS.forEach((k) => (errors[k] = ""));
  if (!form.branch_id) errors.branch_id = "Please select a branch.";
  if (!form.course_id) errors.course_id = "Please select a course.";
  if (!form.academic_term_id) errors.academic_term_id = "Please select an academic term.";
  if (!form.class_code) errors.class_code = "The class code field is required.";
  if (!form.class_name) errors.class_name = "The class name field is required.";
  if (!Number.isInteger(form.capacity) || form.capacity < 1) errors.capacity = "The capacity must be greater than zero.";
  else if (selectedRoom.value && form.capacity > selectedRoom.value.capacity) errors.capacity = t("The room holds only {n} students.", { n: selectedRoom.value.capacity });
  else if (form.capacity < (props.initial.enrolled_count || 0)) errors.capacity = t("{n} students are already enrolled.", { n: props.initial.enrolled_count });
  if (form.fee === null || form.fee === "" || Number(form.fee) < 0) errors.fee = "The fee must be zero or more.";
  if (!form.start_date) errors.start_date = "The start date is required.";
  if (!form.end_date) errors.end_date = "The end date is required.";
  else if (form.end_date < form.start_date) errors.end_date = "The end date must be on or after the start date.";
  if (selectedTerm.value && (form.start_date < selectedTerm.value.start_date || form.end_date > selectedTerm.value.end_date)) {
    errors.start_date = "Class dates must be within the academic term.";
  }
  if ((form.start_time && !form.end_time) || (!form.start_time && form.end_time)) errors.end_time = "Enter both start and end time.";
  else if (form.start_time && form.end_time <= form.start_time) errors.end_time = "The end time must be after the start time.";
  if (form.start_time && form.days.length === 0) errors.days = "Select the study days.";
  return !Object.values(errors).some(Boolean);
}

function onSubmit() {
  if (props.submitting || !validate()) return;
  const payload = Object.fromEntries(FIELDS.map((k) => [k, form[k] === "" ? null : form[k]]));
  payload.fee = Number(form.fee);
  payload.days = form.days.length ? [...form.days].sort((a, b) => a - b) : null;
  payload.start_time = form.start_time ? form.start_time.slice(0, 5) : null;
  payload.end_time = form.end_time ? form.end_time.slice(0, 5) : null;
  emit("submit", payload);
}

defineExpose({ errors });
</script>
