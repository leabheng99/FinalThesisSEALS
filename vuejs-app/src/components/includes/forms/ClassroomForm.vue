<template>
  <form class="card card-primary card-outline mb-4" novalidate @submit.prevent="onSubmit">
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-6">
          <label for="classroomBranch" class="form-label">{{ $t("Branch") }} <span class="text-danger">*</span></label>
          <select id="classroomBranch" v-model="form.branch_id" class="form-select"
            :class="{ 'is-invalid': !!errors.branch_id }" :disabled="branchesLoading">
            <option :value="null" disabled>{{ $t(branchesLoading ? "Loading branches..." : "-- Select branch --") }}</option>
            <option v-for="b in branches" :key="b.id" :value="b.id" :disabled="isBranchDisabled(b)">
              {{ b.branch_code }} - {{ b.branch_name }}{{ $t(b.status !== "active" ? " (inactive)" : "") }}
            </option>
          </select>
          <div class="invalid-feedback">{{ $t(errors.branch_id) }}</div>
          <div v-if="!branchesLoading && branches.length === 0" class="form-text text-warning">
            {{ $t("No branches found. Please") }} <router-link :to="{ name: 'branches.create' }">{{ $t("create a branch") }}</router-link> {{ $t("first.") }}
          </div>
          <div v-else class="form-text">{{ $t("Inactive branches cannot receive new classrooms.") }}</div>
        </div>
        <div class="col-md-6">
          <label for="classroomCode" class="form-label">{{ $t("Classroom Code") }} <span class="text-danger">*</span></label>
          <input id="classroomCode" v-model.trim="form.classroom_code" type="text" class="form-control" maxlength="50"
            :placeholder="$t('e.g. R101')" :class="{ 'is-invalid': !!errors.classroom_code }" />
          <div class="invalid-feedback">{{ $t(errors.classroom_code) }}</div>
          <div class="form-text">{{ $t("Must be unique within the selected branch.") }}</div>
        </div>
        <div class="col-md-6">
          <label for="classroomName" class="form-label">{{ $t("Classroom Name") }} <span class="text-danger">*</span></label>
          <input id="classroomName" v-model.trim="form.classroom_name" type="text" class="form-control" maxlength="150"
            :class="{ 'is-invalid': !!errors.classroom_name }" />
          <div class="invalid-feedback">{{ $t(errors.classroom_name) }}</div>
        </div>
        <div class="col-md-6">
          <label for="classroomCapacity" class="form-label">{{ $t("Capacity") }} <span class="text-danger">*</span></label>
          <div class="input-group has-validation">
            <input id="classroomCapacity" v-model.number="form.capacity" type="number" min="1" max="10000" step="1"
              class="form-control" :class="{ 'is-invalid': !!errors.capacity }" />
            <span class="input-group-text">{{ $t("seats") }}</span>
            <div class="invalid-feedback">{{ $t(errors.capacity) }}</div>
          </div>
        </div>
        <div class="col-md-6">
          <label for="classroomBuilding" class="form-label">{{ $t("Building") }}</label>
          <input id="classroomBuilding" v-model.trim="form.building" type="text" class="form-control" maxlength="100"
            :class="{ 'is-invalid': !!errors.building }" />
          <div class="invalid-feedback">{{ $t(errors.building) }}</div>
        </div>
        <div class="col-md-6">
          <label for="classroomFloor" class="form-label">{{ $t("Floor") }}</label>
          <input id="classroomFloor" v-model.trim="form.floor" type="text" class="form-control" maxlength="50"
            :class="{ 'is-invalid': !!errors.floor }" />
          <div class="invalid-feedback">{{ $t(errors.floor) }}</div>
        </div>
        <div class="col-12">
          <label for="classroomDescription" class="form-label">{{ $t("Description") }}</label>
          <textarea id="classroomDescription" v-model.trim="form.description" rows="3" class="form-control"
            maxlength="2000" :class="{ 'is-invalid': !!errors.description }"></textarea>
          <div class="invalid-feedback">{{ $t(errors.description) }}</div>
        </div>
        <div class="col-md-6">
          <label for="classroomStatus" class="form-label">{{ $t("Status") }} <span class="text-danger">*</span></label>
          <select id="classroomStatus" v-model="form.status" class="form-select" :class="{ 'is-invalid': !!errors.status }">
            <option v-for="s in CLASSROOM_STATUSES" :key="s.value" :value="s.value">{{ $t(s.label) }}</option>
          </select>
          <div class="invalid-feedback">{{ $t(errors.status) }}</div>
        </div>
      </div>
    </div>
    <div class="card-footer d-flex justify-content-between">
      <router-link :to="cancelTo" class="btn btn-outline-secondary">{{ $t("Cancel") }}</router-link>
      <button type="submit" class="btn btn-primary" :disabled="submitting || branchesLoading">
        <span v-if="submitting" class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>
        <i v-else class="bi bi-save me-1"></i>{{ $t(submitting ? "Saving..." : submitLabel) }}
      </button>
    </div>
  </form>
</template>

<script setup>
import { onMounted, reactive, ref } from "vue";
import { apiGetBranchOptions } from "@/functions/api/branch";
import { CLASSROOM_STATUSES } from "@/functions/status";
import { ErrorModal } from "@/functions/swal";

const props = defineProps({
  initial: { type: Object, default: () => ({}) },
  submitting: { type: Boolean, default: false },
  submitLabel: { type: String, default: "Save" },
  cancelTo: { type: [String, Object], default: () => ({ name: "classrooms" }) },
});

const emit = defineEmits(["submit"]);

const errors = reactive({
  branch_id: "", classroom_code: "", classroom_name: "", building: "", floor: "", capacity: "", description: "", status: "",
});
const FIELDS = Object.keys(errors);

const form = reactive({
  branch_id: null, classroom_code: "", classroom_name: "", building: "", floor: "", capacity: null, description: "", status: "available",
});
FIELDS.forEach((key) => {
  if (props.initial[key] !== undefined && props.initial[key] !== null) form[key] = props.initial[key];
});

// When editing, the classroom's current branch stays selectable even if it is now inactive
const originalBranchId = props.initial.id ? props.initial.branch_id : null;

// Real branch records from the API (no hardcoded data)
const branches = ref([]);
const branchesLoading = ref(true);

onMounted(async () => {
  try {
    const { data } = await apiGetBranchOptions();
    branches.value = data.branches;
  } catch (error) {
    ErrorModal(error);
  } finally {
    branchesLoading.value = false;
  }
});

function isBranchDisabled(branch) {
  return branch.status !== "active" && branch.id !== originalBranchId;
}

function validate() {
  Object.keys(errors).forEach((k) => (errors[k] = ""));
  if (!form.branch_id) errors.branch_id = "Please select a branch.";
  if (!form.classroom_code) errors.classroom_code = "The classroom code field is required.";
  if (!form.classroom_name) errors.classroom_name = "The classroom name field is required.";
  if (!Number.isInteger(form.capacity) || form.capacity < 1) errors.capacity = "The capacity must be greater than zero.";
  if (!form.status) errors.status = "The status field is required.";
  return !Object.values(errors).some(Boolean);
}

function onSubmit() {
  if (props.submitting || !validate()) return;
  emit("submit", Object.fromEntries(FIELDS.map((k) => [k, form[k] === "" ? null : form[k]])));
}

defineExpose({ errors });
</script>
