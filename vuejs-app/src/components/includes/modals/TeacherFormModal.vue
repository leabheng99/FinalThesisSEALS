<template>
  <div ref="modalEl" class="modal fade" tabindex="-1" aria-labelledby="teacherModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <form class="modal-content" novalidate @submit.prevent="save">
        <div class="modal-header">
          <h5 id="teacherModalTitle" class="modal-title">{{ $t(form.id ? "Edit Teacher" : "Add Teacher") }}</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" :aria-label="$t('Close')"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-4">
              <label for="teacherCode" class="form-label">{{ $t("Teacher Code") }} <span class="text-danger">*</span></label>
              <input id="teacherCode" v-model.trim="form.teacher_code" type="text" class="form-control" maxlength="30"
                :placeholder="$t('e.g. T001')" :class="{ 'is-invalid': !!errors.teacher_code }" />
              <div class="invalid-feedback">{{ $t(errors.teacher_code) }}</div>
            </div>
            <div class="col-md-8">
              <label for="teacherName" class="form-label">{{ $t("Full Name") }} <span class="text-danger">*</span></label>
              <input id="teacherName" v-model.trim="form.full_name" type="text" class="form-control" maxlength="150"
                :class="{ 'is-invalid': !!errors.full_name }" />
              <div class="invalid-feedback">{{ $t(errors.full_name) }}</div>
            </div>
            <div class="col-md-4">
              <label for="teacherGender" class="form-label">{{ $t("Gender") }} <span class="text-danger">*</span></label>
              <select id="teacherGender" v-model="form.gender" class="form-select" :class="{ 'is-invalid': !!errors.gender }">
                <option v-for="g in GENDERS" :key="g.value" :value="g.value">{{ $t(g.label) }}</option>
              </select>
              <div class="invalid-feedback">{{ $t(errors.gender) }}</div>
            </div>
            <div class="col-md-4">
              <label for="teacherPhone" class="form-label">{{ $t("Phone") }} <span class="text-danger">*</span></label>
              <input id="teacherPhone" v-model.trim="form.phone" type="tel" class="form-control" maxlength="30"
                :class="{ 'is-invalid': !!errors.phone }" />
              <div class="invalid-feedback">{{ $t(errors.phone) }}</div>
            </div>
            <div class="col-md-4">
              <label for="teacherEmail" class="form-label">{{ $t("Email") }}</label>
              <input id="teacherEmail" v-model.trim="form.email" type="email" class="form-control" maxlength="150"
                :class="{ 'is-invalid': !!errors.email }" />
              <div class="invalid-feedback">{{ $t(errors.email) }}</div>
            </div>
            <div class="col-12">
              <label for="teacherAddress" class="form-label">{{ $t("Address") }}</label>
              <input id="teacherAddress" v-model.trim="form.address" type="text" class="form-control" maxlength="1000"
                :class="{ 'is-invalid': !!errors.address }" />
              <div class="invalid-feedback">{{ $t(errors.address) }}</div>
            </div>
            <div class="col-12">
              <label for="teacherNote" class="form-label">{{ $t("Note") }}</label>
              <textarea id="teacherNote" v-model.trim="form.note" rows="2" class="form-control" maxlength="2000"
                :placeholder="$t('e.g. qualifications, subjects')" :class="{ 'is-invalid': !!errors.note }"></textarea>
              <div class="invalid-feedback">{{ $t(errors.note) }}</div>
            </div>
            <div class="col-md-4">
              <label for="teacherStatus" class="form-label">{{ $t("Status") }} <span class="text-danger">*</span></label>
              <select id="teacherStatus" v-model="form.status" class="form-select" :class="{ 'is-invalid': !!errors.status }">
                <option v-for="s in ACTIVE_STATUSES" :key="s.value" :value="s.value">{{ $t(s.label) }}</option>
              </select>
              <div class="invalid-feedback">{{ $t(errors.status) }}</div>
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
</template>

<script setup>
import { onBeforeUnmount, onMounted, reactive, ref } from "vue";
import { Modal } from "bootstrap";
import { apiCreateTeacher, apiUpdateTeacher } from "@/functions/api/teacher";
import { ACTIVE_STATUSES, applyValidationErrors, clearErrors, GENDERS } from "@/functions/status";
import { ErrorModal, ToastMessage } from "@/functions/swal";

const emit = defineEmits(["saved"]);

const FIELDS = ["teacher_code", "full_name", "gender", "phone", "email", "address", "note", "status"];
const EMPTY_FORM = { id: null, teacher_code: "", full_name: "", gender: "male", phone: "", email: "", address: "", note: "", status: "active" };
const form = reactive({ ...EMPTY_FORM });
const errors = reactive(Object.fromEntries(FIELDS.map((f) => [f, ""])));
const submitting = ref(false);

const modalEl = ref(null);
let modal = null;
onMounted(() => (modal = new Modal(modalEl.value)));
onBeforeUnmount(() => modal?.dispose());

function open(teacher = null) {
  Object.assign(form, EMPTY_FORM);
  if (teacher) {
    form.id = teacher.id;
    FIELDS.forEach((f) => (form[f] = teacher[f] ?? ""));
  }
  clearErrors(errors);
  modal.show();
}

function validate() {
  clearErrors(errors);
  if (!form.teacher_code) errors.teacher_code = "The teacher code field is required.";
  if (!form.full_name) errors.full_name = "The full name field is required.";
  if (!form.phone) errors.phone = "The phone field is required.";
  else if (!/^[0-9+\-\s()]+$/.test(form.phone)) errors.phone = "The phone number may only contain digits, spaces, +, -, ( and ).";
  if (form.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email)) errors.email = "Please enter a valid email address.";
  return !Object.values(errors).some(Boolean);
}

async function save() {
  if (submitting.value || !validate()) return;
  submitting.value = true;
  const payload = Object.fromEntries(FIELDS.map((f) => [f, form[f] === "" ? null : form[f]]));
  try {
    const { data } = form.id ? await apiUpdateTeacher(form.id, payload) : await apiCreateTeacher(payload);
    modal.hide();
    ToastMessage("success", data.message);
    emit("saved", data.teacher);
  } catch (error) {
    const matched = error.response?.status === 422 && applyValidationErrors(errors, error.response.data);
    if (!matched) ErrorModal(error);
  } finally {
    submitting.value = false;
  }
}

defineExpose({ open });
</script>
