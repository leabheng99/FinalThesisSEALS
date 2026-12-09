<template>
  <div ref="modalEl" class="modal fade" tabindex="-1" aria-labelledby="paymentModalTitle" aria-hidden="true">
    <div class="modal-dialog">
      <form class="modal-content" novalidate @submit.prevent="save">
        <div class="modal-header" :class="mode === 'refund' ? 'text-bg-warning' : 'text-bg-success'">
          <h5 id="paymentModalTitle" class="modal-title">
            <i class="bi me-1" :class="mode === 'refund' ? 'bi-arrow-counterclockwise' : 'bi-cash-coin'"></i>
            {{ $t(mode === "refund" ? "Record Refund" : "Receive Payment") }}
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" :aria-label="$t('Close')"></button>
        </div>
        <div v-if="enrollment" class="modal-body">
          <div class="border rounded p-2 mb-3 small bg-body-tertiary">
            <div class="fw-semibold">{{ enrollment.class?.class_name }}</div>
            <div class="d-flex justify-content-between"><span>{{ $t("Total fee") }}</span><span>{{ formatMoney(enrollment.total_fee) }}</span></div>
            <div class="d-flex justify-content-between"><span>{{ $t("Paid so far") }}</span><span>{{ formatMoney(enrollment.amount_paid) }}</span></div>
            <div class="d-flex justify-content-between fw-bold">
              <span>{{ $t("Outstanding balance") }}</span><span :class="enrollment.balance > 0 ? 'text-danger' : 'text-success'">{{ formatMoney(enrollment.balance) }}</span>
            </div>
          </div>

          <div class="row g-3">
            <div class="col-6">
              <label for="payAmount" class="form-label">{{ $t("Amount (USD)") }} <span class="text-danger">*</span></label>
              <div class="input-group has-validation">
                <span class="input-group-text">$</span>
                <input id="payAmount" v-model.number="form.amount" type="number" min="0.01" step="0.01" :max="maxAmount"
                  class="form-control" :class="{ 'is-invalid': !!errors.amount }" />
                <div class="invalid-feedback">{{ $t(errors.amount) }}</div>
              </div>
              <div class="form-text">
                {{ $t("Max {amount}", { amount: formatMoney(maxAmount) }) }}
                <template v-if="mode === 'payment' && form.amount > 0 && form.amount < maxAmount"> {{ $t("· remaining after: {amount}", { amount: formatMoney(maxAmount - form.amount) }) }}</template>
              </div>
            </div>
            <div class="col-6">
              <label for="payDate" class="form-label">{{ $t("Date") }} <span class="text-danger">*</span></label>
              <input id="payDate" v-model="form.payment_date" type="date" class="form-control" :max="today()"
                :class="{ 'is-invalid': !!errors.payment_date }" />
              <div class="invalid-feedback">{{ $t(errors.payment_date) }}</div>
            </div>
            <div class="col-12">
              <label for="payMethod" class="form-label">{{ $t("Method") }} <span class="text-danger">*</span></label>
              <select id="payMethod" v-model="form.method" class="form-select" :class="{ 'is-invalid': !!errors.method }">
                <option v-for="m in PAYMENT_METHODS" :key="m.value" :value="m.value">{{ $t(m.label) }}</option>
              </select>
              <div class="invalid-feedback">{{ $t(errors.method) }}</div>
            </div>
            <div v-if="form.method !== 'cash'" class="col-12">
              <label for="payRef" class="form-label">
                {{ $t("Transaction reference") }} <span v-if="referenceRequired" class="text-danger">*</span>
              </label>
              <input id="payRef" v-model.trim="form.reference_no" class="form-control" maxlength="100"
                :class="{ 'is-invalid': !!errors.reference_no }" />
              <div class="invalid-feedback">{{ $t(errors.reference_no) }}</div>
            </div>
            <div v-if="mode === 'refund'" class="col-12">
              <label for="payReason" class="form-label">{{ $t("Reason") }} <span class="text-danger">*</span></label>
              <input id="payReason" v-model.trim="form.reason" class="form-control" maxlength="255" :class="{ 'is-invalid': !!errors.reason }" />
              <div class="invalid-feedback">{{ $t(errors.reason) }}</div>
            </div>
            <div class="col-12">
              <label for="payNote" class="form-label">{{ $t("Note") }}</label>
              <input id="payNote" v-model.trim="form.note" class="form-control" maxlength="1000" />
            </div>
          </div>
          <p v-if="mode === 'payment'" class="form-text mb-0 mt-3">
            <i class="bi bi-receipt me-1"></i>{{ $t("An invoice is issued automatically and can be printed right away.") }}
          </p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ $t("Cancel") }}</button>
          <button type="submit" class="btn" :class="mode === 'refund' ? 'btn-warning' : 'btn-success'" :disabled="submitting">
            <span v-if="submitting" class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>
            {{ $t(mode === "refund" ? "Record refund" : "Receive payment") }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from "vue";
import { Modal } from "bootstrap";
import { apiCreatePayment, apiCreateRefund } from "@/functions/api/payment";
import { formatMoney, newIdempotencyKey, today } from "@/functions/format";
import { applyValidationErrors, clearErrors, PAYMENT_METHODS } from "@/functions/status";
import { ErrorModal, ToastMessage } from "@/functions/swal";

const emit = defineEmits(["saved"]);

const modalEl = ref(null);
let modal = null;
onMounted(() => (modal = new Modal(modalEl.value)));
onBeforeUnmount(() => modal?.dispose());

const mode = ref("payment");
const enrollment = ref(null);
const submitting = ref(false);
// One key per opened form: a double click or network retry sends the same key and is not paid twice
let idempotencyKey = "";

const form = reactive({ amount: null, payment_date: today(), method: "cash", reference_no: "", reason: "", note: "" });
const errors = reactive({ amount: "", payment_date: "", method: "", reference_no: "", reason: "" });

const maxAmount = computed(() => Number(mode.value === "refund" ? enrollment.value?.amount_paid : enrollment.value?.balance) || 0);
const referenceRequired = computed(() => mode.value === "payment" && ["bank_transfer", "mobile_banking"].includes(form.method));

function open(target, kind = "payment") {
  enrollment.value = target;
  mode.value = kind;
  idempotencyKey = newIdempotencyKey();
  Object.assign(form, { amount: kind === "payment" ? Number(target.balance) || null : null, payment_date: today(), method: "cash", reference_no: "", reason: "", note: "" });
  clearErrors(errors);
  modal.show();
}

function validate() {
  clearErrors(errors);
  const cents = Math.round((Number(form.amount) || 0) * 100);
  if (!(cents > 0)) errors.amount = "The amount must be greater than zero.";
  else if (Math.abs(cents - (Number(form.amount) || 0) * 100) > 0.0001) errors.amount = "Use at most 2 decimals.";
  else if (cents > Math.round(maxAmount.value * 100)) {
    errors.amount = mode.value === "refund" ? "The refund cannot exceed the amount paid." : "The amount cannot exceed the outstanding balance.";
  }
  if (!form.payment_date) errors.payment_date = "The date is required.";
  else if (form.payment_date > today()) errors.payment_date = "The date cannot be in the future.";
  if (referenceRequired.value && !form.reference_no) errors.reference_no = "Enter the transaction reference.";
  if (mode.value === "refund" && form.reason.length < 5) errors.reason = "Enter the reason (at least 5 characters).";
  return !Object.values(errors).some(Boolean);
}

async function save() {
  if (submitting.value || !validate()) return;
  submitting.value = true;
  const payload = {
    amount: Number(form.amount),
    payment_date: form.payment_date,
    method: form.method,
    reference_no: form.method === "cash" ? null : form.reference_no || null,
    note: form.note || null,
    idempotency_key: idempotencyKey,
  };
  try {
    const { data } = mode.value === "refund"
      ? await apiCreateRefund(enrollment.value.id, { ...payload, reason: form.reason })
      : await apiCreatePayment(enrollment.value.id, payload);
    modal.hide();
    ToastMessage("success", data.message);
    emit("saved", data.payment, mode.value);
  } catch (error) {
    const matched = error.response?.status === 422 && applyValidationErrors(errors, error.response.data);
    if (!matched) ErrorModal(error);
  } finally {
    submitting.value = false;
  }
}

defineExpose({ open });
</script>
