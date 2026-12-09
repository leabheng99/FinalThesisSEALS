<template>
  <form class="card card-primary card-outline mb-4" novalidate @submit.prevent="onSubmit">
    <div class="card-body">
      <LoadingState v-if="optionsLoading" text="Loading courses, teachers and classrooms..." />

      <div v-else class="row g-3">
        <div class="col-md-4">
          <label for="scheduleCourse" class="form-label">{{ $t("Course") }} <span class="text-danger">*</span></label>
          <select id="scheduleCourse" v-model="form.course_id" class="form-select" :class="{ 'is-invalid': !!errors.course_id }">
            <option :value="null" disabled>{{ $t("-- Select course --") }}</option>
            <option v-for="c in courses" :key="c.id" :value="c.id" :disabled="c.status !== 'active' && c.id !== original.course_id">
              {{ c.course_name }} ({{ c.course_code }}){{ $t(c.status !== "active" ? " — inactive" : "") }}
            </option>
          </select>
          <div class="invalid-feedback">{{ $t(errors.course_id) }}</div>
        </div>

        <div class="col-md-4">
          <label for="scheduleTeacher" class="form-label">{{ $t("Teacher") }} <span class="text-danger">*</span></label>
          <select id="scheduleTeacher" v-model="form.teacher_id" class="form-select" :class="{ 'is-invalid': !!errors.teacher_id }">
            <option :value="null" disabled>{{ $t("-- Select teacher --") }}</option>
            <option v-for="t in teachers" :key="t.id" :value="t.id" :disabled="t.status !== 'active' && t.id !== original.teacher_id">
              {{ t.full_name }} ({{ t.teacher_code }}){{ $t(t.status !== "active" ? " — inactive" : "") }}
            </option>
          </select>
          <div class="invalid-feedback">{{ $t(errors.teacher_id) }}</div>
          <div v-if="teachers.length === 0" class="form-text text-warning">
            {{ $t("No teachers yet. Add one in") }} <router-link :to="{ name: 'teachers' }">{{ $t("Teacher Management") }}</router-link>.
          </div>
        </div>

        <div class="col-md-4">
          <label for="scheduleClassroom" class="form-label">{{ $t("Classroom") }} <span class="text-danger">*</span></label>
          <select id="scheduleClassroom" v-model="form.classroom_id" class="form-select" :class="{ 'is-invalid': !!errors.classroom_id }">
            <option :value="null" disabled>{{ $t("-- Select classroom --") }}</option>
            <optgroup v-for="group in classroomGroups" :key="group.label" :label="group.label">
              <option v-for="c in group.rooms" :key="c.id" :value="c.id" :disabled="!c.can_host_sessions && c.id !== original.classroom_id">
                {{ c.classroom_code }} - {{ c.classroom_name }} ({{ c.capacity }} {{ $t("seats") }}){{ $t(c.can_host_sessions ? "" : ` — ${c.status}`) }}
              </option>
            </optgroup>
          </select>
          <div class="invalid-feedback">{{ $t(errors.classroom_id) }}</div>
          <div class="form-text">{{ $t("Inactive/maintenance rooms and rooms of inactive branches cannot be booked.") }}</div>
        </div>

        <div class="col-12">
          <label class="form-label d-block">{{ $t("Teaching Days") }} <span class="text-danger">*</span></label>
          <div class="d-flex flex-wrap gap-2 align-items-center">
            <div class="btn-group flex-wrap" role="group" :aria-label="$t('Teaching days')">
              <template v-for="d in WEEKDAYS" :key="d.value">
                <input :id="`day-${d.value}`" v-model="form.days" type="checkbox" class="btn-check" :value="d.value" autocomplete="off" />
                <label class="btn btn-outline-primary" :for="`day-${d.value}`">{{ d.short }}</label>
              </template>
            </div>
            <div class="btn-group btn-group-sm" role="group" :aria-label="$t('Quick select')">
              <button type="button" class="btn btn-outline-secondary" @click="form.days = [1, 2, 3, 4, 5]">{{ $t("Mon–Fri") }}</button>
              <button type="button" class="btn btn-outline-secondary" @click="form.days = [6, 7]">{{ $t("Sat–Sun") }}</button>
              <button type="button" class="btn btn-outline-secondary" @click="form.days = [1, 2, 3, 4, 5, 6, 7]">{{ $t("Every day") }}</button>
            </div>
          </div>
          <div v-if="errors.days" class="invalid-feedback d-block">{{ $t(errors.days) }}</div>
        </div>

        <div class="col-md-3 col-sm-6">
          <label for="scheduleStart" class="form-label">{{ $t("Start Time (24h)") }} <span class="text-danger">*</span></label>
          <TimeSelect id="scheduleStart" v-model="form.start_time" label="Start time" :invalid="!!errors.start_time">
            <div class="invalid-feedback">{{ $t(errors.start_time) }}</div>
          </TimeSelect>
        </div>
        <div class="col-md-3 col-sm-6">
          <label for="scheduleEnd" class="form-label">{{ $t("End Time (24h)") }} <span class="text-danger">*</span></label>
          <TimeSelect id="scheduleEnd" v-model="form.end_time" label="End time" :invalid="!!errors.end_time">
            <div class="invalid-feedback">{{ $t(errors.end_time) }}</div>
          </TimeSelect>
        </div>
        <div class="col-md-3 col-6">
          <label class="form-label">{{ $t("Duration") }}</label>
          <div class="form-control-plaintext fw-semibold">
            {{ durationLabel }}
            <small v-if="form.start_time && form.end_time" class="d-block text-secondary fw-normal">
              {{ to12h(form.start_time) }} → {{ to12h(form.end_time) }}
            </small>
          </div>
        </div>
        <div class="col-md-3 col-6">
          <label for="scheduleStatus" class="form-label">{{ $t("Status") }} <span class="text-danger">*</span></label>
          <select id="scheduleStatus" v-model="form.status" class="form-select" :class="{ 'is-invalid': !!errors.status }">
            <option v-for="s in ACTIVE_STATUSES" :key="s.value" :value="s.value">{{ $t(s.label) }}</option>
          </select>
          <div class="invalid-feedback">{{ $t(errors.status) }}</div>
        </div>

        <div class="col-12">
          <label for="scheduleNote" class="form-label">{{ $t("Note") }}</label>
          <textarea id="scheduleNote" v-model.trim="form.note" rows="2" class="form-control" maxlength="1000"
            :placeholder="$t('e.g. Level 2 evening class')" :class="{ 'is-invalid': !!errors.note }"></textarea>
          <div class="invalid-feedback">{{ $t(errors.note) }}</div>
        </div>
      </div>
    </div>
    <div class="card-footer d-flex flex-wrap gap-2">
      <router-link :to="cancelTo" class="btn btn-outline-secondary me-auto">{{ $t("Cancel") }}</router-link>
      <slot name="extra-actions"></slot>
      <button type="submit" class="btn btn-primary" :disabled="submitting || optionsLoading">
        <span v-if="submitting" class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>
        <i v-else class="bi bi-save me-1"></i>{{ $t(submitting ? "Saving..." : submitLabel) }}
      </button>
    </div>
  </form>
</template>

<script setup>
import { t } from "@/i18n";
import { computed, onMounted, reactive, ref, watch } from "vue";
import LoadingState from "@/components/includes/controls/LoadingState.vue";
import TimeSelect from "@/components/includes/controls/TimeSelect.vue";
import { apiGetClassroomOptions } from "@/functions/api/classroom";
import { apiGetCourseOptions } from "@/functions/api/course";
import { apiGetTeacherOptions } from "@/functions/api/teacher";
import { sessionMinutes } from "@/functions/format";
import { ACTIVE_STATUSES, WEEKDAYS } from "@/functions/status";
import { ErrorModal } from "@/functions/swal";

const props = defineProps({
  initial: { type: Object, default: () => ({}) },
  submitting: { type: Boolean, default: false },
  submitLabel: { type: String, default: "Save" },
  cancelTo: { type: [String, Object], default: () => ({ name: "schedules" }) },
});

const emit = defineEmits(["submit"]);

const errors = reactive({
  course_id: "", teacher_id: "", classroom_id: "", days: "", start_time: "", end_time: "", note: "", status: "",
});
const FIELDS = Object.keys(errors);

const form = reactive({
  course_id: null, teacher_id: null, classroom_id: null, days: [], start_time: "", end_time: "", note: "", status: "active",
});
FIELDS.forEach((key) => {
  const value = props.initial[key];
  if (value !== undefined && value !== null) form[key] = Array.isArray(value) ? [...value] : value;
});

// When editing, the current course/teacher/classroom stay selectable even if they became inactive
const original = props.initial.id
  ? { course_id: props.initial.course_id, teacher_id: props.initial.teacher_id, classroom_id: props.initial.classroom_id }
  : {};

const courses = ref([]);
const teachers = ref([]);
const classrooms = ref([]);
const optionsLoading = ref(true);

onMounted(async () => {
  try {
    const [c, t, r] = await Promise.all([apiGetCourseOptions(), apiGetTeacherOptions(), apiGetClassroomOptions()]);
    courses.value = c.data.courses;
    teachers.value = t.data.teachers;
    classrooms.value = r.data.classrooms;
  } catch (error) {
    ErrorModal(error);
  } finally {
    optionsLoading.value = false;
  }
});

// Classrooms grouped by branch for the <optgroup> dropdown
const classroomGroups = computed(() => {
  const groups = new Map();
  for (const room of classrooms.value) {
    const label = room.branch ? `${room.branch.branch_name}${room.branch.status !== "active" ? " (inactive)" : ""}` : "No branch";
    if (!groups.has(label)) groups.set(label, []);
    groups.get(label).push(room);
  }
  return [...groups].map(([label, rooms]) => ({ label, rooms }));
});

// Clear stale time errors as soon as the user changes either time
watch(
  () => [form.start_time, form.end_time],
  () => {
    errors.start_time = "";
    errors.end_time = "";
  }
);

// "20:01" -> "8:01 PM"
function to12h(time) {
  const [h, m] = time.split(":").map(Number);
  return `${h % 12 === 0 ? 12 : h % 12}:${String(m).padStart(2, "0")} ${h < 12 ? "AM" : "PM"}`;
}

const durationLabel = computed(() => {
  if (!form.start_time || !form.end_time) return "-";
  const minutes = sessionMinutes(form);
  if (minutes <= 0) return "-";
  return `${Math.floor(minutes / 60)}h ${String(minutes % 60).padStart(2, "0")}m`;
});

function validate() {
  Object.keys(errors).forEach((k) => (errors[k] = ""));
  if (!form.course_id) errors.course_id = "Please select a course.";
  if (!form.teacher_id) errors.teacher_id = "Please select a teacher.";
  if (!form.classroom_id) errors.classroom_id = "Please select a classroom.";
  if (form.days.length === 0) errors.days = "Please select at least one teaching day.";
  if (!form.start_time) errors.start_time = "The start time field is required.";
  if (!form.end_time) errors.end_time = "The end time field is required.";
  else if (form.start_time && form.end_time <= form.start_time)
    errors.end_time = t("The end time must be later than the start time ({start}). {end} is earlier — check the hour (e.g. 12 = noon, 20 = 8 PM).", {
      start: to12h(form.start_time),
      end: to12h(form.end_time),
    });
  return !Object.values(errors).some(Boolean);
}

function onSubmit() {
  if (props.submitting || !validate()) return;
  const payload = Object.fromEntries(FIELDS.map((k) => [k, form[k] === "" ? null : form[k]]));
  payload.days = [...form.days].sort((a, b) => a - b);
  emit("submit", payload);
}

defineExpose({ errors });
</script>
