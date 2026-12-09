<template>
  <main class="app-main">
    <PageHeader :title="$t('School Settings')" :breadcrumbs="[{ label: 'Administration' }, { label: 'Settings' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <LoadingState v-if="loading" />
        <form v-else class="card card-primary card-outline" novalidate @submit.prevent="save">
          <div class="card-header"><h3 class="card-title">{{ $t("School information printed on invoices") }}</h3></div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-md-6">
                <label for="sName" class="form-label">{{ $t("School name") }} <span class="text-danger">*</span></label>
                <input id="sName" v-model.trim="form.school_name" class="form-control" maxlength="150" :class="{ 'is-invalid': !!errors.school_name }" />
                <div class="invalid-feedback">{{ $t(errors.school_name) }}</div>
              </div>
              <div class="col-md-6">
                <label for="sNameKh" class="form-label">{{ $t("School name (Khmer)") }}</label>
                <input id="sNameKh" v-model.trim="form.school_name_kh" class="form-control" maxlength="150" />
              </div>
              <div class="col-md-4">
                <label for="sPhone" class="form-label">{{ $t("Phone") }}</label>
                <input id="sPhone" v-model.trim="form.school_phone" class="form-control" maxlength="50" />
              </div>
              <div class="col-md-4">
                <label for="sEmail" class="form-label">{{ $t("Email") }}</label>
                <input id="sEmail" v-model.trim="form.school_email" type="email" class="form-control" maxlength="150" :class="{ 'is-invalid': !!errors.school_email }" />
                <div class="invalid-feedback">{{ $t(errors.school_email) }}</div>
              </div>
              <div class="col-md-4">
                <label for="sRate" class="form-label">{{ $t("Exchange rate") }} <span class="text-danger">*</span></label>
                <div class="input-group has-validation">
                  <span class="input-group-text">$1 =</span>
                  <input id="sRate" v-model.number="form.exchange_rate" type="number" min="1" step="1" class="form-control" :class="{ 'is-invalid': !!errors.exchange_rate }" />
                  <span class="input-group-text">៛</span>
                  <div class="invalid-feedback">{{ $t(errors.exchange_rate) }}</div>
                </div>
                <div class="form-text">{{ $t("Each invoice keeps the rate of the day it was issued.") }}</div>
              </div>
              <div class="col-12">
                <label for="sAddress" class="form-label">{{ $t("Address") }}</label>
                <input id="sAddress" v-model.trim="form.school_address" class="form-control" maxlength="500" />
                <div class="form-text">{{ $t("Invoices show the branch address and phone first; these are the fallback.") }}</div>
              </div>
              <div class="col-md-6">
                <label for="sNote" class="form-label">{{ $t("Invoice note (Khmer)") }}</label>
                <input id="sNote" v-model.trim="form.invoice_note" class="form-control" maxlength="500" />
              </div>
              <div class="col-md-6">
                <label for="sNoteEn" class="form-label">{{ $t("Invoice note (English)") }}</label>
                <input id="sNoteEn" v-model.trim="form.invoice_note_en" class="form-control" maxlength="500" />
              </div>
              <div class="col-md-6">
                <label for="sLogo" class="form-label">{{ $t("Logo (PNG / JPEG / WEBP, max 300 KB)") }}</label>
                <input id="sLogo" type="file" accept="image/png,image/jpeg,image/webp" class="form-control" :class="{ 'is-invalid': !!errors.school_logo }"
                  @change="pickLogo" />
                <div class="invalid-feedback">{{ $t(errors.school_logo) }}</div>
              </div>
              <div class="col-md-6 d-flex align-items-end gap-3">
                <img v-if="form.school_logo" :src="form.school_logo" :alt="$t('Logo preview')" class="border rounded p-1" style="max-height: 80px; max-width: 200px" />
                <button v-if="form.school_logo" type="button" class="btn btn-sm btn-outline-danger" @click="form.school_logo = null">{{ $t("Remove logo") }}</button>
              </div>
            </div>
          </div>
          <div class="card-footer text-end">
            <button type="submit" class="btn btn-primary" :disabled="saving">
              <span v-if="saving" class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>
              <i v-else class="bi bi-save me-1"></i>{{ $t("Save settings") }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </main>
</template>

<script setup>
import { onMounted, reactive, ref } from "vue";
import LoadingState from "@/components/includes/controls/LoadingState.vue";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import { apiGetSettings, apiUpdateSettings } from "@/functions/api/admin";
import { applyValidationErrors, clearErrors } from "@/functions/status";
import { ErrorModal, ToastMessage } from "@/functions/swal";

const KEYS = ["school_name", "school_name_kh", "school_phone", "school_email", "school_address", "school_logo", "exchange_rate", "invoice_note", "invoice_note_en"];
const form = reactive(Object.fromEntries(KEYS.map((k) => [k, null])));
const errors = reactive({ school_name: "", school_email: "", exchange_rate: "", school_logo: "" });
const loading = ref(true);
const saving = ref(false);

onMounted(async () => {
  try {
    const { data } = await apiGetSettings();
    Object.assign(form, data.settings, { exchange_rate: Number(data.settings.exchange_rate) || null });
  } catch (error) {
    ErrorModal(error);
  } finally {
    loading.value = false;
  }
});

function pickLogo(event) {
  errors.school_logo = "";
  const file = event.target.files?.[0];
  if (!file) return;
  if (!["image/png", "image/jpeg", "image/webp"].includes(file.type)) {
    errors.school_logo = "The logo must be a PNG, JPEG or WEBP image.";
    return;
  }
  if (file.size > 300 * 1024) {
    errors.school_logo = "The logo must be smaller than 300 KB.";
    return;
  }
  const reader = new FileReader();
  reader.onload = () => (form.school_logo = reader.result);
  reader.readAsDataURL(file);
}

async function save() {
  clearErrors(errors);
  if (!form.school_name) errors.school_name = "The school name is required.";
  if (!(Number(form.exchange_rate) >= 1)) errors.exchange_rate = "Enter the number of riel per US dollar.";
  if (Object.values(errors).some(Boolean)) return;

  saving.value = true;
  try {
    const payload = Object.fromEntries(KEYS.map((k) => [k, form[k] === "" ? null : form[k]]));
    const { data } = await apiUpdateSettings(payload);
    ToastMessage("success", data.message);
  } catch (error) {
    const matched = error.response?.status === 422 && applyValidationErrors(errors, error.response.data);
    if (!matched) ErrorModal(error);
  } finally {
    saving.value = false;
  }
}
</script>
