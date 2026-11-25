<template>
  <form class="card card-primary card-outline mb-4" novalidate @submit.prevent="onSubmit">
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-4">
          <label for="branchCode" class="form-label">Branch Code <span class="text-danger">*</span></label>
          <input id="branchCode" v-model.trim="form.branch_code" type="text" class="form-control" maxlength="50"
            placeholder="e.g. BR-001" :class="{ 'is-invalid': !!errors.branch_code }" />
          <div class="invalid-feedback">{{ errors.branch_code }}</div>
        </div>
        <div class="col-md-8">
          <label for="branchName" class="form-label">Branch Name <span class="text-danger">*</span></label>
          <input id="branchName" v-model.trim="form.branch_name" type="text" class="form-control" maxlength="150"
            :class="{ 'is-invalid': !!errors.branch_name }" />
          <div class="invalid-feedback">{{ errors.branch_name }}</div>
        </div>
        <div class="col-md-4">
          <label for="branchManager" class="form-label">Branch Manager</label>
          <input id="branchManager" v-model.trim="form.manager_name" type="text" class="form-control" maxlength="150"
            :class="{ 'is-invalid': !!errors.manager_name }" />
          <div class="invalid-feedback">{{ errors.manager_name }}</div>
        </div>
        <div class="col-md-4">
          <label for="branchPhone" class="form-label">Phone <span class="text-danger">*</span></label>
          <input id="branchPhone" v-model.trim="form.phone" type="tel" class="form-control" maxlength="30"
            placeholder="e.g. 012 345 678" :class="{ 'is-invalid': !!errors.phone }" />
          <div class="invalid-feedback">{{ errors.phone }}</div>
        </div>
        <div class="col-md-4">
          <label for="branchEmail" class="form-label">Email</label>
          <input id="branchEmail" v-model.trim="form.email" type="email" class="form-control" maxlength="150"
            :class="{ 'is-invalid': !!errors.email }" />
          <div class="invalid-feedback">{{ errors.email }}</div>
        </div>
        <div class="col-md-4">
          <label for="branchCity" class="form-label">City</label>
          <input id="branchCity" v-model.trim="form.city" type="text" class="form-control" maxlength="100"
            :class="{ 'is-invalid': !!errors.city }" />
          <div class="invalid-feedback">{{ errors.city }}</div>
        </div>
        <div class="col-12">
          <label for="branchAddress" class="form-label">Address <span class="text-danger">*</span></label>
          <textarea id="branchAddress" v-model.trim="form.address" rows="2" class="form-control" maxlength="1000"
            :class="{ 'is-invalid': !!errors.address }"></textarea>
          <div class="invalid-feedback">{{ errors.address }}</div>
        </div>
        <div class="col-12">
          <label for="branchDescription" class="form-label">Description</label>
          <textarea id="branchDescription" v-model.trim="form.description" rows="3" class="form-control"
            maxlength="2000" :class="{ 'is-invalid': !!errors.description }"></textarea>
          <div class="invalid-feedback">{{ errors.description }}</div>
        </div>
        <div class="col-md-4">
          <label for="branchStatus" class="form-label">Status <span class="text-danger">*</span></label>
          <select id="branchStatus" v-model="form.status" class="form-select" :class="{ 'is-invalid': !!errors.status }">
            <option v-for="s in BRANCH_STATUSES" :key="s.value" :value="s.value">{{ s.label }}</option>
          </select>
          <div class="invalid-feedback">{{ errors.status }}</div>
        </div>
      </div>
    </div>
    <div class="card-footer d-flex justify-content-between">
      <router-link :to="cancelTo" class="btn btn-outline-secondary">Cancel</router-link>
      <button type="submit" class="btn btn-primary" :disabled="submitting">
        <span v-if="submitting" class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>
        <i v-else class="bi bi-save me-1"></i>{{ submitting ? "Saving..." : submitLabel }}
      </button>
    </div>
  </form>
</template>

<script setup>
import { reactive } from "vue";
import { BRANCH_STATUSES } from "@/functions/status";

const props = defineProps({
  initial: { type: Object, default: () => ({}) },
  submitting: { type: Boolean, default: false },
  submitLabel: { type: String, default: "Save" },
  cancelTo: { type: [String, Object], default: () => ({ name: "branches" }) },
});

const emit = defineEmits(["submit"]);

// Field errors (client-side checks + server 422 messages via defineExpose)
const errors = reactive({
  branch_code: "", branch_name: "", manager_name: "", phone: "", email: "", address: "", city: "", description: "", status: "",
});
const FIELDS = Object.keys(errors);

const form = reactive({
  branch_code: "", branch_name: "", manager_name: "", phone: "", email: "", address: "", city: "", description: "", status: "active",
});
FIELDS.forEach((key) => {
  if (props.initial[key] !== undefined && props.initial[key] !== null) form[key] = props.initial[key];
});

function validate() {
  Object.keys(errors).forEach((k) => (errors[k] = ""));
  if (!form.branch_code) errors.branch_code = "The branch code field is required.";
  if (!form.branch_name) errors.branch_name = "The branch name field is required.";
  if (!form.phone) errors.phone = "The phone field is required.";
  else if (!/^[0-9+\-\s()]+$/.test(form.phone)) errors.phone = "The phone number may only contain digits, spaces, +, -, ( and ).";
  if (form.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email)) errors.email = "Please enter a valid email address.";
  if (!form.address) errors.address = "The address field is required.";
  if (!form.status) errors.status = "The status field is required.";
  return !Object.values(errors).some(Boolean);
}

function onSubmit() {
  if (props.submitting || !validate()) return;
  // Empty optional fields are sent as null
  emit("submit", Object.fromEntries(FIELDS.map((k) => [k, form[k] === "" ? null : form[k]])));
}

defineExpose({ errors });
</script>
