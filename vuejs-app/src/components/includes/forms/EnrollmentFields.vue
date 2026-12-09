<template>
  <div>
    <LoadingState v-if="loading" text="Loading classes..." />
    <div v-else class="row g-3">
      <div class="col-md-4">
        <label :for="`${uid}Course`" class="form-label">{{ $t("Course") }} <span class="text-danger">*</span></label>
        <select :id="`${uid}Course`" v-model="model.course_id" class="form-select" :class="{ 'is-invalid': !!errors.course_id }"
          @change="model.class_id = null">
          <option :value="null" disabled>{{ $t("-- Select course --") }}</option>
          <option v-for="c in activeCourses" :key="c.id" :value="c.id">{{ c.course_name }}</option>
        </select>
        <div class="invalid-feedback">{{ $t(errors.course_id) }}</div>
      </div>
      <div class="col-md-8">
        <label :for="`${uid}Class`" class="form-label">{{ $t("Class") }} <span class="text-danger">*</span></label>
        <select :id="`${uid}Class`" v-model="model.class_id" class="form-select" :disabled="!model.course_id"
          :class="{ 'is-invalid': !!errors.class_id }">
          <option :value="null" disabled>{{ $t(model.course_id ? (classOptions.length ? "-- Select class --" : "No open class for this course") : "Select a course first") }}</option>
          <option v-for="c in classOptions" :key="c.id" :value="c.id" :disabled="c.is_full && !canOverride">
            {{ c.class_name }} · {{ daysLabel(c.days) }} {{ c.study_time || "" }} · {{ c.enrolled_count }}/{{ c.effective_capacity }}{{ c.is_full ? ` ${$t("FULL")}` : "" }}{{ c.branch_id !== branchId ? ` · ${c.branch?.branch_name}` : "" }}
          </option>
        </select>
        <div class="invalid-feedback">{{ $t(errors.class_id) }}</div>
        <div v-if="canCrossBranch" class="form-check mt-1">
          <input :id="`${uid}Cross`" v-model="model.allow_cross_branch" class="form-check-input" type="checkbox" @change="model.class_id = null" />
          <label class="form-check-label small" :for="`${uid}Cross`">{{ $t("Allow classes of another branch") }}</label>
        </div>
      </div>

      <!-- No class to choose: explain what to do instead of only "Please select a class" -->
      <div v-if="model.course_id && classOptions.length === 0" class="col-12">
        <div class="alert alert-warning mb-0">
          <div class="fw-semibold mb-1">
            <i class="bi bi-exclamation-triangle me-1"></i>
            <template v-if="otherBranchCount > 0 && !model.allow_cross_branch">
              មិនទាន់មានថ្នាក់ {{ selectedCourseName }} បើកនៅសាខានេះទេ ({{ otherBranchCount }} ថ្នាក់នៅសាខាផ្សេង)។
              <div class="small fw-normal">{{ $t("No open {course} class in this student's branch ({n} in other branches).", { course: selectedCourseName, n: otherBranchCount }) }}</div>
            </template>
            <template v-else>
              មិនទាន់មានថ្នាក់ {{ selectedCourseName }} ដែលកំពុងបើកនៅឡើយទេ។
              <div class="small fw-normal">{{ $t("No open {course} class exists yet. A class sets the room, teacher, study time, fee and maximum students.", { course: selectedCourseName }) }}</div>
            </template>
          </div>
          <div class="d-flex flex-wrap gap-2 mt-2">
            <router-link v-if="userStore.can('classes.manage')" target="_blank" class="btn btn-sm btn-success"
              :to="{ name: 'classes.create', query: { course_id: model.course_id, branch_id: branchId || undefined } }">
              <i class="bi bi-plus-lg me-1"></i>បង្កើតថ្នាក់ / Create a {{ selectedCourseName }} class
            </router-link>
            <span v-else class="small">{{ $t("Ask an administrator to create a class.") }}</span>
            <button type="button" class="btn btn-sm btn-outline-secondary" :disabled="refreshing" @click="reloadClasses">
              <span v-if="refreshing" class="spinner-border spinner-border-sm me-1"></span><i v-else class="bi bi-arrow-clockwise me-1"></i>{{ $t("Refresh list") }}
            </button>
          </div>
          <div class="small mt-2">
            {{ $t("The class page opens in a new tab; when you come back here the list refreshes by itself. To register the student without a class, turn off") }} <strong>{{ $t("\"Enroll in a class now\"") }}</strong>.
          </div>
        </div>
      </div>

      <template v-if="selectedClass">
        <div class="col-12">
          <div class="border rounded p-2 small bg-body-tertiary d-flex flex-wrap gap-3">
            <span><i class="bi bi-building me-1"></i>{{ selectedClass.branch?.branch_name }}</span>
            <span><i class="bi bi-door-open me-1"></i>{{ $t(selectedClass.classroom?.classroom_name || "No room") }}</span>
            <span><i class="bi bi-person-video3 me-1"></i>{{ $t(selectedClass.teacher?.full_name || "No teacher") }}</span>
            <span><i class="bi bi-calendar-range me-1"></i>{{ formatDate(selectedClass.start_date) }} → {{ formatDate(selectedClass.end_date) }}</span>
            <span class="flex-grow-1" style="max-width: 220px"><CapacityBar :enrolled="selectedClass.enrolled_count" :capacity="selectedClass.effective_capacity" /></span>
          </div>
        </div>

        <div v-if="selectedClass.fee_unit === 'month'" class="col-md-3">
          <label :for="`${uid}Qty`" class="form-label">{{ $t("Months") }} <span class="text-danger">*</span></label>
          <input :id="`${uid}Qty`" v-model.number="model.quantity" type="number" min="1" max="60" class="form-control"
            :class="{ 'is-invalid': !!errors.quantity }" />
          <div class="invalid-feedback">{{ $t(errors.quantity) }}</div>
        </div>
        <div class="col-md-3">
          <label :for="`${uid}DiscType`" class="form-label">{{ $t("Discount") }}</label>
          <select :id="`${uid}DiscType`" v-model="model.discount_type" class="form-select">
            <option v-for="d in DISCOUNT_TYPES" :key="d.value" :value="d.value">{{ $t(d.label) }}</option>
          </select>
        </div>
        <div v-if="model.discount_type !== 'none'" class="col-md-3">
          <label :for="`${uid}DiscValue`" class="form-label">{{ $t(model.discount_type === "percent" ? "Percent" : "Amount ($)") }}</label>
          <input :id="`${uid}DiscValue`" v-model.number="model.discount_value" type="number" min="0" step="0.01"
            :max="model.discount_type === 'percent' ? 100 : subtotal" class="form-control" :class="{ 'is-invalid': !!errors.discount_value }" />
          <div class="invalid-feedback">{{ $t(errors.discount_value) }}</div>
        </div>
        <div class="col-md-3 ms-auto">
          <span class="form-label d-block">{{ $t("Total fee") }}</span>
          <div class="fs-5 fw-bold">{{ formatMoney(totalFee) }}</div>
          <div class="small text-secondary">
            {{ formatMoney(selectedClass.fee) }} × {{ quantity }}<template v-if="discount > 0"> − {{ formatMoney(discount) }}</template>
          </div>
        </div>

        <div v-if="selectedClass.is_full" class="col-12">
          <div class="alert alert-warning mb-0 py-2">
            <strong>{{ $t("This class is FULL") }}</strong> ({{ selectedClass.enrolled_count }}/{{ selectedClass.effective_capacity }}).
            <template v-if="canOverride">
              <div class="form-check mt-2">
                <input :id="`${uid}Override`" v-model="model.override_capacity" class="form-check-input" type="checkbox" />
                <label class="form-check-label" :for="`${uid}Override`">{{ $t("Approved override: enroll anyway") }}</label>
              </div>
              <input v-if="model.override_capacity" v-model.trim="model.override_reason" class="form-control form-control-sm mt-2"
                maxlength="255" :placeholder="$t('Reason / who approved (required)')" :class="{ 'is-invalid': !!errors.override_reason }" />
              <div class="invalid-feedback">{{ $t(errors.override_reason) }}</div>
            </template>
            <template v-else> {{ $t("Ask an administrator to increase the capacity.") }}</template>
          </div>
        </div>

        <div class="col-12">
          <label :for="`${uid}Note`" class="form-label">{{ $t("Note") }}</label>
          <input :id="`${uid}Note`" v-model.trim="model.note" class="form-control" maxlength="1000" />
        </div>
      </template>
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, useId } from "vue";
import CapacityBar from "@/components/includes/controls/CapacityBar.vue";
import LoadingState from "@/components/includes/controls/LoadingState.vue";
import { apiGetCourseOptions } from "@/functions/api/course";
import { apiGetClassOptions } from "@/functions/api/schoolClass";
import { daysLabel, formatDate, formatMoney } from "@/functions/format";
import { DISCOUNT_TYPES } from "@/functions/status";
import { ErrorModal } from "@/functions/swal";
import { useUserStore } from "@/stores/user";

const props = defineProps({
  // The student's branch: classes of this branch are offered first
  branchId: { type: Number, default: null },
  errors: { type: Object, default: () => ({}) },
});

/**
 * { course_id, class_id, quantity, discount_type, discount_value, override_capacity, override_reason, allow_cross_branch, note }
 */
const model = defineModel({ type: Object, required: true });

const uid = `enr${useId()}`.replace(/[^a-zA-Z0-9]/g, "");
const userStore = useUserStore();
const canOverride = computed(() => userStore.can("enrollments.override_capacity"));
const canCrossBranch = computed(() => userStore.can("enrollments.cross_branch"));

const courses = ref([]);
const classes = ref([]);
const loading = ref(true);

onMounted(async () => {
  try {
    const [c, k] = await Promise.all([apiGetCourseOptions(), apiGetClassOptions()]);
    courses.value = c.data.courses;
    classes.value = k.data.classes;
    // Pre-selected class (e.g. "Register & enroll" from a class page)
    const preset = classes.value.find((x) => x.id === model.value.class_id);
    if (preset) {
      model.value.course_id = preset.course_id;
      if (preset.branch_id !== props.branchId) model.value.allow_cross_branch = true;
    }
  } catch (error) {
    ErrorModal(error);
  } finally {
    loading.value = false;
  }
});

const activeCourses = computed(() => courses.value.filter((c) => c.status === "active"));
const classOptions = computed(() =>
  classes.value.filter((c) => c.course_id === model.value.course_id && (model.value.allow_cross_branch || !props.branchId || c.branch_id === props.branchId))
);
const selectedClass = computed(() => classes.value.find((c) => c.id === model.value.class_id) || null);
const otherBranchCount = computed(() =>
  classes.value.filter((c) => c.course_id === model.value.course_id && props.branchId && c.branch_id !== props.branchId).length
);

const selectedCourseName = computed(() => courses.value.find((c) => c.id === model.value.course_id)?.course_name || "");

// After creating a class in another tab
const refreshing = ref(false);
async function reloadClasses() {
  if (refreshing.value) return;
  refreshing.value = true;
  try {
    classes.value = (await apiGetClassOptions()).data.classes;
  } catch (error) {
    ErrorModal(error);
  } finally {
    refreshing.value = false;
  }
}

// Coming back to this tab (e.g. after "Create a class"): refresh seats and new classes automatically
function onWindowFocus() {
  if (!loading.value) reloadClasses();
}
onMounted(() => window.addEventListener("focus", onWindowFocus));
onBeforeUnmount(() => window.removeEventListener("focus", onWindowFocus));

const quantity = computed(() => (selectedClass.value?.fee_unit === "month" ? Number(model.value.quantity) || 1 : 1));
const cents = (n) => Math.round((Number(n) || 0) * 100);
const subtotal = computed(() => (cents(selectedClass.value?.fee) * quantity.value) / 100);
const discount = computed(() => {
  const v = Number(model.value.discount_value) || 0;
  if (model.value.discount_type === "percent") return Math.round(cents(subtotal.value) * v / 100) / 100;
  if (model.value.discount_type === "amount") return v;
  return 0;
});
const totalFee = computed(() => Math.max(0, (cents(subtotal.value) - cents(discount.value)) / 100));

/** Client-side checks; returns an object of field errors (empty when valid). */
function validate() {
  const e = {};
  if (!model.value.course_id) e.course_id = "Please select a course.";
  if (!model.value.class_id) e.class_id = "Please select a class.";
  if (selectedClass.value?.fee_unit === "month" && !(model.value.quantity >= 1 && model.value.quantity <= 60)) e.quantity = "Enter 1 to 60 months.";
  if (model.value.discount_type === "percent" && !(model.value.discount_value >= 0 && model.value.discount_value <= 100)) e.discount_value = "Enter 0 to 100%.";
  if (model.value.discount_type === "amount" && !(model.value.discount_value >= 0 && model.value.discount_value <= subtotal.value)) e.discount_value = "The discount cannot exceed the fee.";
  if (selectedClass.value?.is_full) {
    if (!model.value.override_capacity) e.class_id = "This class is FULL.";
    else if ((model.value.override_reason || "").length < 5) e.override_reason = "Enter the reason for the override (at least 5 characters).";
  }
  return e;
}

/** Payload for the API (only the fields it accepts). */
function payload() {
  const m = model.value;
  return {
    course_id: m.course_id,
    class_id: m.class_id,
    quantity: selectedClass.value?.fee_unit === "month" ? m.quantity : 1,
    discount_type: m.discount_type,
    discount_value: m.discount_type === "none" ? 0 : Number(m.discount_value) || 0,
    override_capacity: !!(selectedClass.value?.is_full && m.override_capacity),
    override_reason: m.override_reason || null,
    allow_cross_branch: !!m.allow_cross_branch,
    note: m.note || null,
  };
}

defineExpose({ validate, payload, selectedClass });
</script>
