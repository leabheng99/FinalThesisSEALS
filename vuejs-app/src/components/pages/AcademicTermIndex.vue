<template>
  <main class="app-main">
    <PageHeader :title="$t('Academic Terms')" :breadcrumbs="[{ label: 'School Management' }, { label: 'Academic Terms' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <CustomTablePaginated :title="$t('Academic Terms')" :columns="columns" :items="items" :loading="loading"
          empty-text="No academic terms yet. Classes need a term — add one first." search-placeholder="Code or name..."
          v-model:current-page="currentPage" v-model:page-size="pageSize" v-model:last-page="lastPage"
          v-model:total="total" v-model:keyword="keyword" @search="onSearch">
          <template #tools>
            <select v-model="filters.status" class="form-select" style="width: auto" :aria-label="$t('Filter by status')">
              <option value="">{{ $t("All statuses") }}</option>
              <option v-for="s in ACTIVE_STATUSES" :key="s.value" :value="s.value">{{ $t(s.label) }}</option>
            </select>
            <button v-if="canManage" type="button" class="btn btn-success text-nowrap" @click="openModal()">
              <i class="bi bi-plus-lg me-1"></i>{{ $t("Add Term") }}
            </button>
          </template>

          <template #cell-no="{ index }">{{ rowNumber(index) }}</template>
          <template #cell-start_date="{ item }">{{ formatDate(item.start_date) }}</template>
          <template #cell-end_date="{ item }">{{ formatDate(item.end_date) }}</template>
          <template #cell-classes_count="{ item }">
            <router-link v-if="userStore.can('classes.view')" :to="{ name: 'classes', query: { academic_term_id: item.id } }"
              class="badge text-bg-info text-decoration-none">{{ item.classes_count }}</router-link>
            <span v-else class="badge text-bg-info">{{ item.classes_count }}</span>
          </template>
          <template #cell-status="{ item }"><StatusBadge type="term" :status="item.status" /></template>
          <template #cell-actions="{ item }">
            <div v-if="canManage" class="btn-group btn-group-sm" role="group" :aria-label="`Actions for ${item.term_name}`">
              <button type="button" class="btn btn-outline-secondary" :title="$t('Edit')" @click="openModal(item)"><i class="bi bi-pencil"></i></button>
              <button type="button" class="btn btn-outline-danger" :title="$t('Delete')" :disabled="item.classes_count > 0" @click="remove(item)">
                <i class="bi bi-trash"></i>
              </button>
            </div>
            <span v-else>-</span>
          </template>
        </CustomTablePaginated>
      </div>
    </div>

    <div ref="modalEl" class="modal fade" tabindex="-1" aria-labelledby="termModalTitle" aria-hidden="true">
      <div class="modal-dialog">
        <form class="modal-content" novalidate @submit.prevent="save">
          <div class="modal-header">
            <h5 id="termModalTitle" class="modal-title">{{ $t(form.id ? "Edit Term" : "Add Term") }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" :aria-label="$t('Close')"></button>
          </div>
          <div class="modal-body">
            <div class="row g-3">
              <div class="col-5">
                <label for="termCode" class="form-label">{{ $t("Code") }} <span class="text-danger">*</span></label>
                <input id="termCode" v-model.trim="form.term_code" class="form-control" maxlength="30" :placeholder="$t('e.g. 2026-T4')"
                  :class="{ 'is-invalid': !!errors.term_code }" />
                <div class="invalid-feedback">{{ $t(errors.term_code) }}</div>
              </div>
              <div class="col-7">
                <label for="termName" class="form-label">{{ $t("Name") }} <span class="text-danger">*</span></label>
                <input id="termName" v-model.trim="form.term_name" class="form-control" maxlength="100" :placeholder="$t('e.g. Oct – Dec 2026')"
                  :class="{ 'is-invalid': !!errors.term_name }" />
                <div class="invalid-feedback">{{ $t(errors.term_name) }}</div>
              </div>
              <div class="col-6">
                <label for="termStart" class="form-label">{{ $t("Start date") }} <span class="text-danger">*</span></label>
                <input id="termStart" v-model="form.start_date" type="date" class="form-control" :class="{ 'is-invalid': !!errors.start_date }" />
                <div class="invalid-feedback">{{ $t(errors.start_date) }}</div>
              </div>
              <div class="col-6">
                <label for="termEnd" class="form-label">{{ $t("End date") }} <span class="text-danger">*</span></label>
                <input id="termEnd" v-model="form.end_date" type="date" class="form-control" :min="form.start_date"
                  :class="{ 'is-invalid': !!errors.end_date }" />
                <div class="invalid-feedback">{{ $t(errors.end_date) }}</div>
              </div>
              <div class="col-6">
                <label for="termStatus" class="form-label">{{ $t("Status") }} <span class="text-danger">*</span></label>
                <select id="termStatus" v-model="form.status" class="form-select">
                  <option v-for="s in ACTIVE_STATUSES" :key="s.value" :value="s.value">{{ $t(s.label) }}</option>
                </select>
                <div class="form-text">{{ $t("Inactive terms do not accept new enrollments.") }}</div>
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
  </main>
</template>

<script setup>
import { t } from "@/i18n";
import { computed, onBeforeUnmount, onMounted, reactive, ref } from "vue";
import { Modal } from "bootstrap";
import CustomTablePaginated from "@/components/includes/controls/CustomTablePaginated.vue";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import StatusBadge from "@/components/includes/controls/StatusBadge.vue";
import { apiCreateTerm, apiDeleteTerm, apiGetTerms, apiUpdateTerm } from "@/functions/api/term";
import { formatDate } from "@/functions/format";
import { usePaginatedList } from "@/functions/paginatedList";
import { ACTIVE_STATUSES, applyValidationErrors, clearErrors } from "@/functions/status";
import { ConfirmModal, ErrorModal, ToastMessage } from "@/functions/swal";
import { useUserStore } from "@/stores/user";

const userStore = useUserStore();
const canManage = computed(() => userStore.can("terms.manage"));

const columns = [
  { key: "no", label: "No.", class: "text-center" },
  { key: "term_code", label: "Code" },
  { key: "term_name", label: "Name" },
  { key: "start_date", label: "Start" },
  { key: "end_date", label: "End" },
  { key: "classes_count", label: "Classes", class: "text-center" },
  { key: "status", label: "Status", class: "text-center" },
  { key: "actions", label: "Actions", class: "text-center text-nowrap" },
];

const filters = reactive({ status: "" });
const { items, currentPage, pageSize, total, lastPage, keyword, loading, load, onSearch, rowNumber } =
  usePaginatedList(apiGetTerms, "terms", filters);

const submitting = ref(false);
const EMPTY = { id: null, term_code: "", term_name: "", start_date: "", end_date: "", status: "active" };
const form = reactive({ ...EMPTY });
const errors = reactive({ term_code: "", term_name: "", start_date: "", end_date: "" });

const modalEl = ref(null);
let modal = null;
onMounted(() => {
  modal = new Modal(modalEl.value);
  load();
});
onBeforeUnmount(() => modal?.dispose());

function openModal(term = null) {
  Object.assign(form, EMPTY, term || {});
  clearErrors(errors);
  modal.show();
}

async function save() {
  if (submitting.value) return;
  clearErrors(errors);
  if (!form.term_code) errors.term_code = "The code field is required.";
  if (!form.term_name) errors.term_name = "The name field is required.";
  if (!form.start_date) errors.start_date = "The start date is required.";
  if (!form.end_date) errors.end_date = "The end date is required.";
  else if (form.start_date && form.end_date < form.start_date) errors.end_date = "The end date must be on or after the start date.";
  if (Object.values(errors).some(Boolean)) return;

  submitting.value = true;
  const payload = { term_code: form.term_code, term_name: form.term_name, start_date: form.start_date, end_date: form.end_date, status: form.status };
  try {
    const { data } = form.id ? await apiUpdateTerm(form.id, payload) : await apiCreateTerm(payload);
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

async function remove(term) {
  if (!(await ConfirmModal({ title: "Delete term?", text: t("Delete \"{name}\"?", { name: term.term_name }) }))) return;
  try {
    const { data } = await apiDeleteTerm(term.id);
    ToastMessage("success", data.message);
    await load();
  } catch (error) {
    ErrorModal(error);
  }
}
</script>
