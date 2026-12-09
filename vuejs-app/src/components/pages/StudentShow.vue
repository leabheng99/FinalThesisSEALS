<template>
  <main class="app-main">
    <PageHeader :title="$t('Student Details')" :breadcrumbs="[{ label: 'Students', to: { name: 'students' } }, { label: student?.full_name || '...' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <LoadingState v-if="loading" />

        <template v-else-if="student">
          <div class="row">
            <!-- Profile -->
            <div class="col-xl-4">
              <div class="card card-primary card-outline mb-4">
                <div class="card-body text-center pb-2">
                  <i class="bi bi-person-circle display-4 text-secondary"></i>
                  <h4 class="mb-0 mt-2">{{ student.full_name }}</h4>
                  <div v-if="student.latin_name" class="text-secondary">{{ student.latin_name }}</div>
                  <div class="mt-2">
                    <span class="badge text-bg-dark me-1">{{ student.student_code }}</span>
                    <StatusBadge type="student" :status="student.status" />
                  </div>
                </div>
                <table class="table table-sm detail-table mb-0">
                  <tbody>
                    <tr><th>{{ $t("Branch") }}</th><td>{{ student.branch?.branch_name }}</td></tr>
                    <tr><th>{{ $t("Gender") }}</th><td class="text-capitalize">{{ student.gender }}</td></tr>
                    <tr><th>{{ $t("Date of Birth") }}</th><td>{{ formatDate(student.date_of_birth) }}</td></tr>
                    <tr><th>{{ $t("Phone") }}</th><td>{{ student.phone || "-" }}</td></tr>
                    <tr><th>{{ $t("Address") }}</th><td>{{ student.address || "-" }}</td></tr>
                    <tr><th>{{ $t("Guardian") }}</th><td>{{ student.guardian_name || "-" }}<span v-if="student.guardian_relationship" class="text-secondary"> ({{ student.guardian_relationship }})</span></td></tr>
                    <tr><th>{{ $t("Guardian Phone") }}</th><td>{{ student.guardian_phone || "-" }}</td></tr>
                    <tr><th>{{ $t("Registered") }}</th><td>{{ formatDate(student.registration_date) }}</td></tr>
                    <tr v-if="student.note"><th>{{ $t("Note") }}</th><td style="white-space: pre-line">{{ student.note }}</td></tr>
                  </tbody>
                </table>
                <div class="card-footer d-flex flex-wrap gap-2">
                  <router-link :to="{ name: 'students' }" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>{{ $t("Back") }}</router-link>
                  <template v-if="userStore.can('students.manage')">
                    <router-link :to="{ name: 'students.edit', params: { id } }" class="btn btn-sm btn-secondary"><i class="bi bi-pencil me-1"></i>{{ $t("Edit") }}</router-link>
                    <button v-if="student.enrollments.length === 0" type="button" class="btn btn-sm btn-outline-danger" @click="removeStudent">
                      <i class="bi bi-trash"></i>
                    </button>
                  </template>
                </div>
              </div>

              <div v-if="canSeeMoney" class="card mb-4">
                <div class="card-body">
                  <div class="d-flex justify-content-between"><span>{{ $t("Total fees") }}</span><strong>{{ formatMoney(totals.fee) }}</strong></div>
                  <div class="d-flex justify-content-between"><span>{{ $t("Paid") }}</span><strong class="text-success">{{ formatMoney(totals.paid) }}</strong></div>
                  <div class="d-flex justify-content-between border-top mt-2 pt-2">
                    <span>{{ $t("Outstanding") }}</span><strong :class="totals.balance > 0 ? 'text-danger' : ''">{{ formatMoney(totals.balance) }}</strong>
                  </div>
                </div>
              </div>
            </div>

            <div class="col-xl-8">
              <!-- Enrollments -->
              <div class="card mb-4">
                <div class="card-header d-flex align-items-center">
                  <h3 class="card-title me-auto"><i class="bi bi-journal-bookmark me-1"></i>{{ $t("Enrollments") }}</h3>
                  <button v-if="userStore.can('enrollments.manage') && student.status === 'active'" type="button" class="btn btn-sm btn-success"
                    @click="enrollModal.open(student)">
                    <i class="bi bi-plus-lg me-1"></i>{{ $t("Enroll in class") }}
                  </button>
                </div>
                <div class="card-body table-responsive p-0">
                  <table class="table table-hover table-data mb-0">
                    <thead>
                      <tr>
                        <th>{{ $t("Class") }}</th>
                        <th>{{ $t("Dates") }}</th>
                        <th class="text-center">{{ $t("Status") }}</th>
                        <template v-if="canSeeMoney">
                          <th class="text-end">{{ $t("Fee") }}</th>
                          <th class="text-end">{{ $t("Paid") }}</th>
                          <th class="text-end">{{ $t("Balance") }}</th>
                          <th class="text-center">{{ $t("Payment") }}</th>
                        </template>
                        <th class="text-center">{{ $t("Actions") }}</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="e in student.enrollments" :key="e.id">
                        <td>
                          <router-link v-if="userStore.can('classes.view')" :to="{ name: 'classes.show', params: { id: e.class_id } }" class="fw-semibold">
                            {{ e.class?.class_name }}
                          </router-link>
                          <span v-else class="fw-semibold">{{ e.class?.class_name }}</span>
                          <div class="small text-secondary">
                            {{ e.class?.course?.course_name }}<template v-if="e.class?.level"> – {{ e.class.level.level_name }}</template>
                            · {{ e.class?.branch?.branch_name }} · {{ daysLabel(e.class?.days) }} {{ $t(e.class?.study_time || "") }}
                          </div>
                          <div v-if="e.capacity_override" class="small text-warning"><i class="bi bi-exclamation-triangle me-1"></i>{{ $t("Capacity override: {reason}", { reason: e.override_reason }) }}</div>
                        </td>
                        <td class="small text-nowrap">{{ formatDate(e.start_date) }}<br />{{ formatDate(e.end_date) }}</td>
                        <td class="text-center"><StatusBadge type="enrollment" :status="e.status" /></td>
                        <template v-if="canSeeMoney">
                          <td class="text-end">
                            {{ formatMoney(e.total_fee) }}
                            <div v-if="e.discount_amount > 0" class="small text-secondary">{{ $t("−{amount} disc.", { amount: formatMoney(e.discount_amount) }) }}</div>
                          </td>
                          <td class="text-end">{{ formatMoney(e.amount_paid) }}</td>
                          <td class="text-end fw-semibold" :class="e.balance > 0 ? 'text-danger' : ''">{{ formatMoney(e.balance) }}</td>
                          <td class="text-center"><StatusBadge type="payment" :status="e.payment_status" /></td>
                        </template>
                        <td class="text-center text-nowrap">
                          <button v-if="userStore.can('payments.create') && e.balance > 0 && e.status !== 'cancelled'" type="button"
                            class="btn btn-sm btn-success me-1" :title="$t('Receive payment')" @click="paymentModal.open(e, 'payment')">
                            <i class="bi bi-cash-coin"></i> {{ $t("Pay") }}
                          </button>
                          <div v-if="hasMoreActions(e)" class="btn-group btn-group-sm">
                            <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' :aria-label="$t('More actions')">
                              <i class="bi bi-three-dots"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                              <li v-if="userStore.can('payments.refund') && e.amount_paid > 0">
                                <button class="dropdown-item" type="button" @click="paymentModal.open(e, 'refund')">
                                  <i class="bi bi-arrow-counterclockwise me-1"></i>{{ $t("Refund") }}
                                </button>
                              </li>
                              <template v-if="userStore.can('enrollments.manage')">
                                <li><h6 class="dropdown-header">{{ $t("Change status") }}</h6></li>
                                <li v-for="s in ENROLLMENT_STATUSES" :key="s.value">
                                  <button class="dropdown-item" type="button" :disabled="s.value === e.status" @click="changeEnrollmentStatus(e, s.value)">
                                    {{ $t(s.label) }}
                                  </button>
                                </li>
                              </template>
                            </ul>
                          </div>
                        </td>
                      </tr>
                      <tr v-if="student.enrollments.length === 0">
                        <td colspan="8" class="text-center text-secondary py-4">{{ $t("Not enrolled in any class yet.") }}</td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>

              <!-- Payment history -->
              <div v-if="canSeeMoney" class="card mb-4">
                <div class="card-header"><h3 class="card-title"><i class="bi bi-receipt me-1"></i>{{ $t("Payment History & Invoices") }}</h3></div>
                <div class="card-body table-responsive p-0">
                  <table class="table table-sm table-hover table-data mb-0">
                    <thead>
                      <tr>
                        <th>{{ $t("Date") }}</th>
                        <th>{{ $t("Invoice") }}</th>
                        <th>{{ $t("Type") }}</th>
                        <th>{{ $t("Method") }}</th>
                        <th class="text-end">{{ $t("Amount") }}</th>
                        <th class="text-end">{{ $t("Balance after") }}</th>
                        <th>{{ $t("Received by") }}</th>
                        <th class="text-center">{{ $t("Status") }}</th>
                        <th class="text-center"></th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="p in payments" :key="p.id" :class="{ 'text-decoration-line-through text-secondary': p.status === 'voided' }">
                        <td class="text-nowrap">{{ formatDate(p.payment_date) }}</td>
                        <td>{{ $t(p.invoice?.invoice_number || "-") }}</td>
                        <td><span class="badge" :class="p.type === 'refund' ? 'text-bg-warning' : 'text-bg-light border'">{{ p.type }}</span></td>
                        <td>{{ $t(labelOf(PAYMENT_METHODS, p.method)).split(" (")[0] }}<div v-if="p.reference_no" class="small text-secondary">{{ p.reference_no }}</div></td>
                        <td class="text-end">{{ $t(p.type === "refund" ? "−" : "") }}{{ formatMoney(p.amount) }}</td>
                        <td class="text-end">{{ formatMoney(p.balance_after) }}</td>
                        <td>{{ p.received_by?.name }}</td>
                        <td class="text-center">
                          <StatusBadge type="transaction" :status="p.status" />
                          <div v-if="p.void_reason" class="small text-secondary" style="text-decoration: none">{{ p.void_reason }}</div>
                        </td>
                        <td class="text-center text-nowrap">
                          <router-link v-if="p.invoice" :to="{ name: 'invoices.print', params: { id: p.invoice.id } }" target="_blank"
                            class="btn btn-sm btn-outline-primary me-1" :title="$t('Print invoice')">
                            <i class="bi bi-printer"></i>
                          </router-link>
                          <button v-if="userStore.can('payments.void') && p.status === 'completed'" type="button"
                            class="btn btn-sm btn-outline-danger" :title="$t('Void (correct a mistake)')" @click="voidPayment(p)">
                            <i class="bi bi-x-octagon"></i>
                          </button>
                        </td>
                      </tr>
                      <tr v-if="payments.length === 0">
                        <td colspan="9" class="text-center text-secondary py-4">{{ $t("No payments yet.") }}</td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </template>
      </div>
    </div>

    <EnrollModal ref="enrollModal" @saved="reload" />
    <PaymentModal ref="paymentModal" @saved="onPaymentSaved" />
  </main>
</template>

<script setup>
import { computed, onMounted, ref } from "vue";
import { useRouter } from "vue-router";
import Swal from "sweetalert2";
import { t } from "@/i18n";
import LoadingState from "@/components/includes/controls/LoadingState.vue";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import StatusBadge from "@/components/includes/controls/StatusBadge.vue";
import EnrollModal from "@/components/includes/modals/EnrollModal.vue";
import PaymentModal from "@/components/includes/modals/PaymentModal.vue";
import { apiUpdateEnrollmentStatus } from "@/functions/api/enrollment";
import { apiVoidPayment } from "@/functions/api/payment";
import { apiDeleteStudent, apiReadStudent } from "@/functions/api/student";
import { daysLabel, formatDate, formatMoney } from "@/functions/format";
import { ENROLLMENT_STATUSES, labelOf, PAYMENT_METHODS } from "@/functions/status";
import { ConfirmModal, ErrorModal, MessageModal, ToastMessage } from "@/functions/swal";
import { useUserStore } from "@/stores/user";

const props = defineProps({ id: { type: [String, Number], required: true } });
const router = useRouter();
const userStore = useUserStore();

const student = ref(null);
const payments = ref([]);
const loading = ref(true);
const enrollModal = ref(null);
const paymentModal = ref(null);

const canSeeMoney = computed(() => userStore.can("payments.view"));
const totals = computed(() => {
  const rows = (student.value?.enrollments || []).filter((e) => e.status !== "cancelled");
  const sum = (key) => rows.reduce((n, e) => n + Math.round((Number(e[key]) || 0) * 100), 0) / 100;
  return { fee: sum("total_fee"), paid: sum("amount_paid"), balance: sum("balance") };
});

function hasMoreActions(e) {
  return (userStore.can("payments.refund") && e.amount_paid > 0) || userStore.can("enrollments.manage");
}

async function reload() {
  const { data } = await apiReadStudent(props.id);
  student.value = data.student;
  payments.value = data.payments;
}

onMounted(async () => {
  try {
    await reload();
  } catch (error) {
    if (error.response?.status !== 401) {
      await ErrorModal(error);
      router.replace({ name: "students" });
    }
  } finally {
    loading.value = false;
  }
});

async function onPaymentSaved(payment, mode) {
  await reload();
  if (mode === "payment" && payment.invoice) {
    const result = await MessageModal({
      icon: "success",
      title: "Payment received",
      text: t("Invoice {p1} was issued.", { p1: payment.invoice.invoice_number }),
      showCancelButton: true,
      confirmButtonText: "Print invoice",
      cancelButtonText: "Close",
    });
    if (result.isConfirmed) {
      const url = router.resolve({ name: "invoices.print", params: { id: payment.invoice.id }, query: { print: 1 } }).href;
      window.open(url, "_blank");
    }
  }
}

async function changeEnrollmentStatus(enrollment, status) {
  const confirmed = await ConfirmModal({
    title: t("Mark enrollment as {status}?", { status: t(status) }),
    text: status === "active" ? "Re-activating takes a seat in the class again." : "The student will no longer count towards the class capacity.",
    confirmButtonText: "Yes, change",
    danger: status === "cancelled",
  });
  if (!confirmed) return;
  try {
    const { data } = await apiUpdateEnrollmentStatus(enrollment.id, { status });
    ToastMessage("success", data.message);
    await reload();
  } catch (error) {
    ErrorModal(error);
  }
}

async function voidPayment(payment) {
  const { value: reason, isConfirmed } = await Swal.fire({
    icon: "warning",
    title: t("Void {type} of {amount}?", { type: t(payment.type), amount: formatMoney(payment.amount) }),
    text: t("Use this only to correct a mistake. The record and its invoice stay in history, marked VOID."),
    input: "text",
    inputPlaceholder: t("Reason (required)"),
    inputAttributes: { maxlength: 255 },
    showCancelButton: true,
    confirmButtonText: t("Void"),
    cancelButtonText: t("Cancel"),
    confirmButtonColor: "#dc3545",
    inputValidator: (v) => (!v || v.trim().length < 5 ? t("Enter a reason (at least 5 characters).") : undefined),
  });
  if (!isConfirmed) return;
  try {
    const { data } = await apiVoidPayment(payment.id, reason.trim());
    ToastMessage("success", data.message);
    await reload();
  } catch (error) {
    ErrorModal(error);
  }
}

async function removeStudent() {
  if (!(await ConfirmModal({ title: "Delete student?", text: t("Delete {name}? This cannot be undone.", { name: student.value.full_name }) }))) return;
  try {
    const { data } = await apiDeleteStudent(props.id);
    ToastMessage("success", data.message);
    router.replace({ name: "students" });
  } catch (error) {
    ErrorModal(error);
  }
}
</script>
