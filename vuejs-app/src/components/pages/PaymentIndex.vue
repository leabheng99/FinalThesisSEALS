<template>
  <main class="app-main">
    <PageHeader :title="$t('Payments & Invoices')" :breadcrumbs="[{ label: 'Finance' }, { label: 'Payments' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <div class="alert alert-light border small">
          <i class="bi bi-info-circle me-1"></i>{{ $t("To receive a payment, open the student (") }}<router-link :to="{ name: 'students' }">{{ $t("Students") }}</router-link>{{ $t(") and press") }} <strong>{{ $t("Pay") }}</strong> {{ $t("on the enrollment. Invoices are issued automatically and can never be edited; a mistake is corrected by") }} <strong>{{ $t("voiding") }}</strong> {{ $t("the payment.") }}
        </div>

        <CustomTablePaginated :title="$t('Transactions')" :columns="columns" :items="items" :loading="loading"
          empty-text="No payments found." search-placeholder="Invoice, student or reference..."
          v-model:current-page="currentPage" v-model:page-size="pageSize" v-model:last-page="lastPage"
          v-model:total="total" v-model:keyword="keyword" @search="onSearch">
          <template #tools>
            <input v-model="filters.date_from" type="date" class="form-control" style="width: auto" :aria-label="$t('From date')" />
            <input v-model="filters.date_to" type="date" class="form-control" style="width: auto" :aria-label="$t('To date')" />
            <select v-if="!userStore.branchScope" v-model="filters.branch_id" class="form-select" style="width: auto" :aria-label="$t('Branch')">
              <option value="">{{ $t("All branches") }}</option>
              <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.branch_name }}</option>
            </select>
            <select v-model="filters.type" class="form-select" style="width: auto" :aria-label="$t('Type')">
              <option value="">{{ $t("Payments & refunds") }}</option>
              <option value="payment">{{ $t("Payments") }}</option>
              <option value="refund">{{ $t("Refunds") }}</option>
            </select>
            <select v-model="filters.method" class="form-select" style="width: auto" :aria-label="$t('Method')">
              <option value="">{{ $t("All methods") }}</option>
              <option v-for="m in PAYMENT_METHODS" :key="m.value" :value="m.value">{{ $t(m.label.split(" (")[0]) }}</option>
            </select>
            <select v-model="filters.status" class="form-select" style="width: auto" :aria-label="$t('Status')">
              <option value="">{{ $t("Any status") }}</option>
              <option v-for="s in TRANSACTION_STATUSES" :key="s.value" :value="s.value">{{ $t(s.label) }}</option>
            </select>
          </template>

          <template #cell-payment_date="{ item }"><span class="text-nowrap">{{ formatDate(item.payment_date) }}</span></template>
          <template #cell-invoice="{ item }">
            <router-link v-if="item.invoice" :to="{ name: 'invoices.print', params: { id: item.invoice.id } }" target="_blank">
              {{ item.invoice.invoice_number }}
            </router-link>
            <span v-else class="text-secondary">-</span>
          </template>
          <template #cell-student="{ item }">
            <router-link :to="{ name: 'students.show', params: { id: item.enrollment?.student?.id } }">{{ item.enrollment?.student?.full_name }}</router-link>
            <div class="small text-secondary">{{ item.enrollment?.student?.student_code }}</div>
          </template>
          <template #cell-class="{ item }">
            {{ item.enrollment?.class?.class_name }}
            <div class="small text-secondary">{{ item.enrollment?.class?.branch?.branch_name }}</div>
          </template>
          <template #cell-type="{ item }">
            <span class="badge" :class="item.type === 'refund' ? 'text-bg-warning' : 'text-bg-light border'">{{ item.type }}</span>
          </template>
          <template #cell-method="{ item }">{{ $t(labelOf(PAYMENT_METHODS, item.method).split(" (")[0]) }}</template>
          <template #cell-amount="{ item }">
            <span :class="{ 'text-decoration-line-through text-secondary': item.status === 'voided' }">
              {{ $t(item.type === "refund" ? "−" : "") }}{{ formatMoney(item.amount) }}
            </span>
          </template>
          <template #cell-received_by="{ item }">{{ item.received_by?.name }}</template>
          <template #cell-status="{ item }"><StatusBadge type="transaction" :status="item.status" /></template>
          <template #cell-actions="{ item }">
            <div class="btn-group btn-group-sm">
              <router-link v-if="item.invoice" :to="{ name: 'invoices.print', params: { id: item.invoice.id } }" target="_blank"
                class="btn btn-outline-primary" :title="$t('Print invoice')"><i class="bi bi-printer"></i></router-link>
              <button v-if="userStore.can('payments.void') && item.status === 'completed'" type="button" class="btn btn-outline-danger"
                :title="$t('Void')" @click="voidPayment(item)"><i class="bi bi-x-octagon"></i></button>
            </div>
          </template>
        </CustomTablePaginated>
      </div>
    </div>
  </main>
</template>

<script setup>
import { onMounted, reactive, ref } from "vue";
import Swal from "sweetalert2";
import { t } from "@/i18n";
import CustomTablePaginated from "@/components/includes/controls/CustomTablePaginated.vue";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import StatusBadge from "@/components/includes/controls/StatusBadge.vue";
import { apiGetBranchOptions } from "@/functions/api/branch";
import { apiGetPayments, apiVoidPayment } from "@/functions/api/payment";
import { formatDate, formatMoney } from "@/functions/format";
import { usePaginatedList } from "@/functions/paginatedList";
import { labelOf, PAYMENT_METHODS, TRANSACTION_STATUSES } from "@/functions/status";
import { ErrorModal, ToastMessage } from "@/functions/swal";
import { useUserStore } from "@/stores/user";

const userStore = useUserStore();

const columns = [
  { key: "payment_date", label: "Date" },
  { key: "invoice", label: "Invoice" },
  { key: "student", label: "Student" },
  { key: "class", label: "Class" },
  { key: "type", label: "Type", class: "text-center" },
  { key: "method", label: "Method" },
  { key: "amount", label: "Amount", class: "text-end" },
  { key: "received_by", label: "Received by" },
  { key: "status", label: "Status", class: "text-center" },
  { key: "actions", label: "", class: "text-center text-nowrap" },
];

const filters = reactive({ date_from: "", date_to: "", branch_id: "", type: "", method: "", status: "" });
const { items, currentPage, pageSize, total, lastPage, keyword, loading, load, onSearch } =
  usePaginatedList(apiGetPayments, "payments", filters);

const branches = ref([]);
onMounted(async () => {
  load();
  try {
    branches.value = (await apiGetBranchOptions()).data.branches;
  } catch {
    /* filter list only */
  }
});

async function voidPayment(payment) {
  const { value: reason, isConfirmed } = await Swal.fire({
    icon: "warning",
    title: t("Void {type} of {amount}?", { type: t(payment.type), amount: formatMoney(payment.amount) }),
    text: t("The record and its invoice stay in history, marked VOID, and the student's balance is restored."),
    input: "text",
    inputPlaceholder: t("Reason (required)"),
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
    await load();
  } catch (error) {
    ErrorModal(error);
  }
}
</script>
