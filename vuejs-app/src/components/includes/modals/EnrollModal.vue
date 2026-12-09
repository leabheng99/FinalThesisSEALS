<template>
  <div ref="modalEl" class="modal fade" tabindex="-1" aria-labelledby="enrollModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <form class="modal-content" novalidate @submit.prevent="save">
        <div class="modal-header">
          <h5 id="enrollModalTitle" class="modal-title"><i class="bi bi-journal-plus me-1"></i>{{ $t("Enroll {name}", { name: student?.full_name }) }}</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" :aria-label="$t('Close')"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3 mb-3">
            <div class="col-md-4">
              <label for="enrDate" class="form-label">{{ $t("Enrollment date") }} <span class="text-danger">*</span></label>
              <input id="enrDate" v-model="enrollmentDate" type="date" class="form-control" :class="{ 'is-invalid': !!errors.enrollment_date }" />
              <div class="invalid-feedback">{{ $t(errors.enrollment_date) }}</div>
            </div>
          </div>
          <EnrollmentFields v-if="visible" ref="fieldsRef" v-model="model" :branch-id="student?.branch_id" :errors="errors" />
          <div v-if="errors.student_id" class="alert alert-danger mt-3 mb-0">{{ $t(errors.student_id) }}</div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ $t("Cancel") }}</button>
          <button type="submit" class="btn btn-primary" :disabled="submitting">
            <span v-if="submitting" class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>{{ $t("Enroll") }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, reactive, ref } from "vue";
import { Modal } from "bootstrap";
import EnrollmentFields from "@/components/includes/forms/EnrollmentFields.vue";
import { apiCreateEnrollment } from "@/functions/api/enrollment";
import { today } from "@/functions/format";
import { applyValidationErrors, clearErrors } from "@/functions/status";
import { ErrorModal, ToastMessage } from "@/functions/swal";

const emit = defineEmits(["saved"]);

const modalEl = ref(null);
const fieldsRef = ref(null);
let modal = null;
onMounted(() => {
  modal = new Modal(modalEl.value);
  // Re-create the fields each time so class seat counts are fresh
  modalEl.value.addEventListener("hidden.bs.modal", () => (visible.value = false));
});
onBeforeUnmount(() => modal?.dispose());

const visible = ref(false);
const student = ref(null);
const submitting = ref(false);
const enrollmentDate = ref(today());
const EMPTY = {
  course_id: null, class_id: null, quantity: 1, discount_type: "none", discount_value: 0,
  override_capacity: false, override_reason: "", allow_cross_branch: false, note: "",
};
const model = ref({ ...EMPTY });
const errors = reactive({ enrollment_date: "", student_id: "", course_id: "", class_id: "", quantity: "", discount_value: "", override_reason: "" });

function open(target) {
  student.value = target;
  model.value = { ...EMPTY };
  enrollmentDate.value = today();
  clearErrors(errors);
  visible.value = true;
  modal.show();
}

async function save() {
  if (submitting.value || !fieldsRef.value) return;
  clearErrors(errors);
  const clientErrors = fieldsRef.value.validate();
  if (!enrollmentDate.value) clientErrors.enrollment_date = "The enrollment date is required.";
  if (Object.keys(clientErrors).length) {
    Object.assign(errors, clientErrors);
    return;
  }
  submitting.value = true;
  try {
    const { data } = await apiCreateEnrollment({ ...fieldsRef.value.payload(), student_id: student.value.id, enrollment_date: enrollmentDate.value });
    modal.hide();
    ToastMessage("success", data.message);
    emit("saved", data.enrollment);
  } catch (error) {
    const matched = error.response?.status === 422 && applyValidationErrors(errors, error.response.data);
    if (!matched) ErrorModal(error);
  } finally {
    submitting.value = false;
  }
}

defineExpose({ open });
</script>
