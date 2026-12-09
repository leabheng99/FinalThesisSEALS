<template>
  <form class="card card-primary card-outline mb-4" novalidate @submit.prevent="onSubmit">
    <div class="card-body">
      <h6 class="text-secondary text-uppercase small fw-bold mb-3">{{ $t("Student information") }}</h6>
      <div class="row g-3 mb-4">
        <div class="col-md-4">
          <label for="stBranch" class="form-label">{{ $t("Branch") }} <span class="text-danger">*</span></label>
          <select id="stBranch" v-model="form.branch_id" class="form-select" :disabled="!!userStore.branchScope"
            :class="{ 'is-invalid': !!errors.branch_id }">
            <option :value="null" disabled>{{ $t(branchesLoading ? "Loading..." : "-- Select branch --") }}</option>
            <option v-for="b in branches" :key="b.id" :value="b.id" :disabled="b.status !== 'active' && b.id !== initial.branch_id">
              {{ b.branch_code }} - {{ b.branch_name }}{{ $t(b.status !== "active" ? " (inactive)" : "") }}
            </option>
          </select>
          <div class="invalid-feedback">{{ $t(errors.branch_id) }}</div>
        </div>
        <div class="col-md-4">
          <label for="stName" class="form-label">{{ $t("Full Name (Khmer / as on ID)") }} <span class="text-danger">*</span></label>
          <input id="stName" v-model.trim="form.full_name" class="form-control" maxlength="150" :class="{ 'is-invalid': !!errors.full_name }" />
          <div class="invalid-feedback">{{ $t(errors.full_name) }}</div>
        </div>
        <div class="col-md-4">
          <label for="stLatin" class="form-label">{{ $t("Name in Latin letters") }}</label>
          <input id="stLatin" v-model.trim="form.latin_name" class="form-control" maxlength="150" :placeholder="$t('e.g. SOK DARA')"
            :class="{ 'is-invalid': !!errors.latin_name }" />
          <div class="invalid-feedback">{{ $t(errors.latin_name) }}</div>
        </div>
        <div class="col-md-2">
          <label for="stGender" class="form-label">{{ $t("Gender") }} <span class="text-danger">*</span></label>
          <select id="stGender" v-model="form.gender" class="form-select" :class="{ 'is-invalid': !!errors.gender }">
            <option :value="null" disabled>--</option>
            <option v-for="g in GENDERS" :key="g.value" :value="g.value">{{ $t(g.label) }}</option>
          </select>
          <div class="invalid-feedback">{{ $t(errors.gender) }}</div>
        </div>
        <div class="col-md-3">
          <label for="stDob" class="form-label">{{ $t("Date of Birth") }}</label>
          <input id="stDob" v-model="form.date_of_birth" type="date" class="form-control" :max="today()" :class="{ 'is-invalid': !!errors.date_of_birth }" />
          <div class="invalid-feedback">{{ $t(errors.date_of_birth) }}</div>
        </div>
        <div class="col-md-3">
          <label for="stPhone" class="form-label">{{ $t("Phone") }}</label>
          <input id="stPhone" v-model.trim="form.phone" type="tel" class="form-control" maxlength="20" :placeholder="$t('e.g. 012 345 678')"
            :class="{ 'is-invalid': !!errors.phone }" />
          <div class="invalid-feedback">{{ $t(errors.phone) }}</div>
        </div>
        <div class="col-md-4">
          <label for="stReg" class="form-label">{{ $t("Registration Date") }} <span class="text-danger">*</span></label>
          <input id="stReg" v-model="form.registration_date" type="date" class="form-control" :max="today()"
            :class="{ 'is-invalid': !!errors.registration_date }" />
          <div class="invalid-feedback">{{ $t(errors.registration_date) }}</div>
        </div>
        <div class="col-md-8">
          <label for="stAddress" class="form-label">{{ $t("Address") }}</label>
          <input id="stAddress" v-model.trim="form.address" class="form-control" maxlength="1000" :class="{ 'is-invalid': !!errors.address }" />
          <div class="invalid-feedback">{{ $t(errors.address) }}</div>
        </div>
        <div v-if="initial.id" class="col-md-4">
          <label for="stStatus" class="form-label">{{ $t("Status") }} <span class="text-danger">*</span></label>
          <select id="stStatus" v-model="form.status" class="form-select" :class="{ 'is-invalid': !!errors.status }">
            <option v-for="s in STUDENT_STATUSES" :key="s.value" :value="s.value">{{ $t(s.label) }}</option>
          </select>
          <div class="invalid-feedback">{{ $t(errors.status) }}</div>
        </div>
      </div>

      <h6 class="text-secondary text-uppercase small fw-bold mb-3">{{ $t("Parent / guardian") }}</h6>
      <div class="row g-3 mb-2">
        <div class="col-md-4">
          <label for="stGName" class="form-label">{{ $t("Guardian Name") }}</label>
          <input id="stGName" v-model.trim="form.guardian_name" class="form-control" maxlength="150" :class="{ 'is-invalid': !!errors.guardian_name }" />
          <div class="invalid-feedback">{{ $t(errors.guardian_name) }}</div>
        </div>
        <div class="col-md-4">
          <label for="stGRel" class="form-label">{{ $t("Relationship") }}</label>
          <input id="stGRel" v-model.trim="form.guardian_relationship" class="form-control" maxlength="50" list="relationships"
            :placeholder="$t('e.g. Mother')" :class="{ 'is-invalid': !!errors.guardian_relationship }" />
          <datalist id="relationships"><option value="Father" /><option value="Mother" /><option value="Guardian" /><option value="Sibling" /></datalist>
          <div class="invalid-feedback">{{ $t(errors.guardian_relationship) }}</div>
        </div>
        <div class="col-md-4">
          <label for="stGPhone" class="form-label">{{ $t("Guardian Phone") }}</label>
          <input id="stGPhone" v-model.trim="form.guardian_phone" type="tel" class="form-control" maxlength="20"
            :class="{ 'is-invalid': !!errors.guardian_phone }" />
          <div class="invalid-feedback">{{ $t(errors.guardian_phone) }}</div>
        </div>
        <div class="col-12">
          <div class="form-text">{{ $t("At least one phone number (student or guardian) is required.") }}</div>
        </div>
        <div class="col-12">
          <label for="stNote" class="form-label">{{ $t("Note") }}</label>
          <textarea id="stNote" v-model.trim="form.note" rows="2" class="form-control" maxlength="2000"></textarea>
        </div>
      </div>

      <!-- Optional extra section (e.g. "Enroll now" on registration) -->
      <slot :branchId="form.branch_id"></slot>
    </div>
    <div class="card-footer d-flex justify-content-between">
      <router-link :to="cancelTo" class="btn btn-outline-secondary">{{ $t("Cancel") }}</router-link>
      <button type="submit" class="btn btn-primary" :disabled="submitting">
        <span v-if="submitting" class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>
        <i v-else class="bi bi-save me-1"></i>{{ $t(submitting ? "Saving..." : submitLabel) }}
      </button>
    </div>
  </form>
</template>

<script setup>
import { onMounted, reactive, ref } from "vue";
import { apiGetBranchOptions } from "@/functions/api/branch";
import { today } from "@/functions/format";
import { GENDERS, STUDENT_STATUSES } from "@/functions/status";
import { ErrorModal } from "@/functions/swal";
import { useUserStore } from "@/stores/user";

const props = defineProps({
  initial: { type: Object, default: () => ({}) },
  submitting: { type: Boolean, default: false },
  submitLabel: { type: String, default: "Save" },
  cancelTo: { type: [String, Object], default: () => ({ name: "students" }) },
});
const emit = defineEmits(["submit"]);
const userStore = useUserStore();

const FIELDS = [
  "branch_id", "full_name", "latin_name", "gender", "date_of_birth", "phone", "address",
  "guardian_name", "guardian_relationship", "guardian_phone", "registration_date", "status", "note",
];
const errors = reactive(Object.fromEntries(FIELDS.map((f) => [f, ""])));
const form = reactive({
  branch_id: userStore.branchScope, full_name: "", latin_name: "", gender: null, date_of_birth: "", phone: "", address: "",
  guardian_name: "", guardian_relationship: "", guardian_phone: "", registration_date: today(), status: "active", note: "",
});
FIELDS.forEach((key) => {
  if (props.initial[key] !== undefined && props.initial[key] !== null) form[key] = props.initial[key];
});

const branches = ref([]);
const branchesLoading = ref(true);
onMounted(async () => {
  try {
    const { data } = await apiGetBranchOptions();
    branches.value = data.branches;
    if (!form.branch_id) {
      const active = branches.value.filter((b) => b.status === "active");
      if (active.length === 1) form.branch_id = active[0].id;
    }
  } catch (error) {
    ErrorModal(error);
  } finally {
    branchesLoading.value = false;
  }
});

const PHONE = /^\+?\d{8,15}$/;
const normalisePhone = (p) => (p ? (p.trim().startsWith("+") ? "+" : "") + p.replace(/\D/g, "") : "");

function validate() {
  FIELDS.forEach((k) => (errors[k] = ""));
  if (!form.branch_id) errors.branch_id = "Please select a branch.";
  if (!form.full_name || form.full_name.length < 2) errors.full_name = "The full name field is required.";
  if (!form.gender) errors.gender = "Please select a gender.";
  if (form.date_of_birth && form.date_of_birth >= today()) errors.date_of_birth = "The date of birth must be in the past.";
  if (!form.registration_date) errors.registration_date = "The registration date is required.";
  else if (form.registration_date > today()) errors.registration_date = "The registration date cannot be in the future.";
  if (form.phone && (!/^[0-9+\-\s().]+$/.test(form.phone) || !PHONE.test(normalisePhone(form.phone)))) errors.phone = "Enter a valid phone number, e.g. 012 345 678.";
  if (form.guardian_phone && (!/^[0-9+\-\s().]+$/.test(form.guardian_phone) || !PHONE.test(normalisePhone(form.guardian_phone)))) errors.guardian_phone = "Enter a valid phone number.";
  if (!form.phone && !form.guardian_phone) errors.phone = "Enter the student phone or the guardian phone.";
  if (form.guardian_phone && !form.guardian_name) errors.guardian_name = "Enter the guardian name.";
  return !Object.values(errors).some(Boolean);
}

function onSubmit() {
  if (props.submitting || !validate()) return;
  const payload = Object.fromEntries(FIELDS.map((k) => [k, form[k] === "" ? null : form[k]]));
  if (!props.initial.id) delete payload.status;
  emit("submit", payload);
}

defineExpose({ errors, validate });
</script>
