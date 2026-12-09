<template>
  <main class="app-main">
    <PageHeader :title="$t('Reports')" :breadcrumbs="[{ label: 'Finance & Reports' }, { label: 'Reports' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <!-- Report selector -->
        <ul class="nav nav-tabs mb-3 d-print-none" role="tablist">
          <li v-for="t in availableTabs" :key="t.key" class="nav-item" role="presentation">
            <button class="nav-link" :class="{ active: tab === t.key }" type="button" role="tab" @click="switchTab(t.key)">
              <i class="bi me-1" :class="t.icon"></i>{{ $t(t.label) }}
            </button>
          </li>
        </ul>

        <!-- Filters -->
        <div class="card mb-3 d-print-none">
          <div class="card-body">
            <div class="row g-2 align-items-end">
              <div v-if="current.dates" class="col-6 col-md-2">
                <label class="form-label small mb-1" for="fFrom">{{ $t("{label} from", { label: $t(current.dateLabel) }) }}</label>
                <input id="fFrom" v-model="filters.date_from" type="date" class="form-control form-control-sm" />
              </div>
              <div v-if="current.dates" class="col-6 col-md-2">
                <label class="form-label small mb-1" for="fTo">{{ $t("to") }}</label>
                <input id="fTo" v-model="filters.date_to" type="date" class="form-control form-control-sm" :min="filters.date_from" />
              </div>
              <div v-if="!userStore.branchScope" class="col-6 col-md-2">
                <label class="form-label small mb-1" for="fBranch">{{ $t("Branch") }}</label>
                <select id="fBranch" v-model="filters.branch_id" class="form-select form-select-sm">
                  <option value="">{{ $t("All") }}</option>
                  <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.branch_name }}</option>
                </select>
              </div>
              <div class="col-6 col-md-2">
                <label class="form-label small mb-1" for="fCourse">{{ $t("Course") }}</label>
                <select id="fCourse" v-model="filters.course_id" class="form-select form-select-sm">
                  <option value="">{{ $t("All") }}</option>
                  <option v-for="c in courses" :key="c.id" :value="c.id">{{ c.course_name }}</option>
                </select>
              </div>
              <div class="col-6 col-md-2">
                <label class="form-label small mb-1" for="fRoom">{{ $t("Classroom") }}</label>
                <select id="fRoom" v-model="filters.classroom_id" class="form-select form-select-sm">
                  <option value="">{{ $t("All") }}</option>
                  <option v-for="r in filteredRooms" :key="r.id" :value="r.id">{{ r.classroom_code }} – {{ r.classroom_name }}</option>
                </select>
              </div>
              <div class="col-6 col-md-2">
                <label class="form-label small mb-1" for="fTerm">{{ $t("Term") }}</label>
                <select id="fTerm" v-model="filters.academic_term_id" class="form-select form-select-sm">
                  <option value="">{{ $t("All") }}</option>
                  <option v-for="t in terms" :key="t.id" :value="t.id">{{ t.term_name }}</option>
                </select>
              </div>
              <div v-if="tab === 'students'" class="col-6 col-md-2">
                <label class="form-label small mb-1" for="fStatus">{{ $t("Enrollment status") }}</label>
                <select id="fStatus" v-model="filters.status" class="form-select form-select-sm">
                  <option value="">{{ $t("All") }}</option>
                  <option v-for="s in ENROLLMENT_STATUSES" :key="s.value" :value="s.value">{{ $t(s.label) }}</option>
                </select>
              </div>
              <div v-if="tab === 'capacity'" class="col-6 col-md-2">
                <label class="form-label small mb-1" for="fClassStatus">{{ $t("Class status") }}</label>
                <select id="fClassStatus" v-model="filters.class_status" class="form-select form-select-sm">
                  <option value="">{{ $t("All") }}</option>
                  <option v-for="s in CLASS_STATUSES" :key="s.value" :value="s.value">{{ $t(s.label) }}</option>
                </select>
              </div>
              <div v-if="tab === 'balances' || tab === 'students'" class="col-6 col-md-2">
                <label class="form-label small mb-1" for="fPay">{{ $t("Payment status") }}</label>
                <select id="fPay" v-model="filters.payment_status" class="form-select form-select-sm">
                  <option value="">{{ $t("All") }}</option>
                  <option v-for="s in PAYMENT_STATUSES" :key="s.value" :value="s.value">{{ $t(s.label) }}</option>
                </select>
              </div>
              <div v-if="tab === 'payments'" class="col-6 col-md-2">
                <label class="form-label small mb-1" for="fGroup">{{ $t("Group by") }}</label>
                <select id="fGroup" v-model="filters.group" class="form-select form-select-sm">
                  <option value="day">{{ $t("Day (daily report)") }}</option>
                  <option value="month">{{ $t("Month (monthly report)") }}</option>
                  <option value="year">{{ $t("Year (annual report)") }}</option>
                </select>
              </div>
              <div v-if="tab === 'payments' || tab === 'refunds'" class="col-6 col-md-2">
                <label class="form-label small mb-1" for="fMethod">{{ $t("Method") }}</label>
                <select id="fMethod" v-model="filters.method" class="form-select form-select-sm">
                  <option value="">{{ $t("All") }}</option>
                  <option v-for="m in PAYMENT_METHODS" :key="m.value" :value="m.value">{{ $t(m.label.split(" (")[0]) }}</option>
                </select>
              </div>
              <div class="col-12 col-md-3">
                <label class="form-label small mb-1" for="fKeyword">{{ $t("Search") }}</label>
                <form class="input-group input-group-sm" @submit.prevent="reload(1)">
                  <input id="fKeyword" v-model.trim="filters.keyword" type="search" class="form-control" :placeholder="$t('Name, ID, invoice...')" />
                  <button class="btn btn-outline-secondary" type="submit" :aria-label="$t('Search')"><i class="bi bi-search"></i></button>
                </form>
              </div>
              <div class="col-12 col-md d-flex gap-2 justify-content-md-end">
                <button type="button" class="btn btn-sm btn-link" @click="resetFilters">{{ $t("Reset") }}</button>
                <button type="button" class="btn btn-sm btn-outline-success" :disabled="exporting" @click="exportExcel">
                  <span v-if="exporting" class="spinner-border spinner-border-sm me-1"></span><i v-else class="bi bi-file-earmark-excel me-1"></i>{{ $t("Excel") }}
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary" :disabled="printing" @click="printReport">
                  <i class="bi bi-printer me-1"></i>{{ $t("Print / PDF") }}
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Paper header -->
        <div class="print-only mb-2">
          <h4 class="mb-0">{{ $t("{label} report", { label: $t(current.label) }) }}</h4>
          <div class="small">{{ filterSummary }}</div>
        </div>

        <!-- Summary -->
        <div v-if="summary" class="row g-3 mb-3">
          <template v-if="tab === 'students'">
            <SummaryBox label="Registered students" :value="formatNumber(summary.registered_students)" color="primary" />
            <SummaryBox label="Enrolled students" :value="formatNumber(summary.enrolled_students)" color="success" />
            <SummaryBox label="Enrollments" :value="formatNumber(summary.enrollments)" color="info" />
            <SummaryBox label="Active students" :value="formatNumber(summary.registered_by_status?.active || 0)" color="secondary" />
          </template>
          <template v-else-if="tab === 'capacity'">
            <SummaryBox label="Classes" :value="formatNumber(summary.classes)" color="primary" />
            <SummaryBox label="FULL classes" :value="formatNumber(summary.full_classes)" color="danger" />
            <SummaryBox label="Seats / enrolled" :value="`${formatNumber(summary.total_capacity)} / ${formatNumber(summary.total_enrolled)}`" color="info" />
            <SummaryBox label="Utilization" :value="`${summary.utilization}%`" color="success" />
          </template>
          <template v-else-if="tab === 'payments' || tab === 'refunds'">
            <SummaryBox label="Collected" :value="formatMoney(summary.totals?.collected)" color="success" />
            <SummaryBox label="Refunded" :value="formatMoney(summary.totals?.refunded)" color="warning" />
            <SummaryBox label="Net income" :value="formatMoney(summary.totals?.net)" color="primary" />
            <SummaryBox label="Transactions" :value="formatNumber(summary.totals?.transactions)" color="secondary" />
          </template>
          <template v-else-if="tab === 'balances'">
            <SummaryBox label="Total fees" :value="formatMoney(summary.totals?.total_fee)" color="primary" />
            <SummaryBox label="Paid" :value="formatMoney(summary.totals?.amount_paid)" color="success" />
            <SummaryBox label="Outstanding" :value="formatMoney(summary.totals?.balance)" color="danger" />
            <SummaryBox label="Enrollments" :value="formatNumber(summary.totals?.enrollments)" color="secondary" />
          </template>
        </div>

        <!-- Breakdowns -->
        <div v-if="summary && breakdowns.length" class="row g-3 mb-3">
          <div v-for="b in breakdowns" :key="b.title" class="col-md-6 col-xl-3">
            <div class="card h-100">
              <div class="card-header py-2"><h3 class="card-title small fw-bold">{{ b.title }}</h3></div>
              <ul class="list-group list-group-flush small">
                <li v-for="r in b.rows" :key="r.key" class="list-group-item d-flex justify-content-between py-1">
                  <span class="text-truncate me-2">{{ $t(r.label) }}</span><strong class="text-nowrap">{{ r.value }}</strong>
                </li>
                <li v-if="!b.rows.length" class="list-group-item text-secondary py-1">{{ $t("No data") }}</li>
              </ul>
            </div>
          </div>
        </div>

        <!-- Period table (daily / monthly / annual) -->
        <div v-if="tab === 'payments' && summary?.periods?.length" class="card mb-3">
          <div class="card-header py-2"><h3 class="card-title small fw-bold">{{ $t("By {group}", { group: $t(filters.group) }) }}</h3></div>
          <div class="card-body table-responsive p-0">
            <table class="table table-sm table-striped mb-0">
              <thead><tr><th>{{ $t("Period") }}</th><th class="text-end">{{ $t("Transactions") }}</th><th class="text-end">{{ $t("Collected") }}</th><th class="text-end">{{ $t("Refunded") }}</th><th class="text-end">{{ $t("Net") }}</th></tr></thead>
              <tbody>
                <tr v-for="p in summary.periods" :key="p.period">
                  <td>{{ periodLabel(p.period) }}</td>
                  <td class="text-end">{{ p.transactions }}</td>
                  <td class="text-end">{{ formatMoney(p.collected) }}</td>
                  <td class="text-end">{{ formatMoney(p.refunded) }}</td>
                  <td class="text-end fw-semibold">{{ formatMoney(p.net) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Detail rows -->
        <div class="card position-relative">
          <div class="card-body table-responsive p-0">
            <table class="table table-sm table-hover table-striped table-data mb-0">
              <thead>
                <tr>
                  <th class="text-center">{{ $t("No.") }}</th>
                  <th v-for="c in current.columns" :key="c.label" :class="[c.align, { sortable: c.sort }]"
                    @click="c.sort && sortBy(c.sort)">
                    {{ $t(c.label) }}
                    <i v-if="c.sort && sort.column === c.sort" class="bi" :class="sort.direction === 'asc' ? 'bi-caret-up-fill' : 'bi-caret-down-fill'"></i>
                  </th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(row, i) in rows" :key="row.id ?? i">
                  <td class="text-center">{{ (meta.current_page - 1) * meta.per_page + i + 1 }}</td>
                  <td v-for="c in current.columns" :key="c.label" :class="c.align">
                    <StatusBadge v-if="c.badge" :type="c.badge" :status="row[c.key]" />
                    <router-link v-else-if="c.link && c.link(row)" :to="c.link(row)">{{ display(c, row) }}</router-link>
                    <template v-else>{{ display(c, row) }}</template>
                  </td>
                </tr>
                <tr v-if="!loading && rows.length === 0">
                  <td :colspan="current.columns.length + 1" class="text-center text-secondary py-5">{{ $t("No records match the filters.") }}</td>
                </tr>
              </tbody>
            </table>
          </div>
          <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2 d-print-none">
            <div class="small text-secondary d-flex align-items-center gap-2">
              <select v-model.number="perPage" class="form-select form-select-sm" style="width: auto" :aria-label="$t('Rows per page')" @change="reload(1)">
                <option v-for="n in [10, 25, 50, 100]" :key="n" :value="n">{{ n }}</option>
              </select>
              {{ $t("{n} record(s)", { n: meta.total }) }}
            </div>
            <div class="btn-group btn-group-sm">
              <button class="btn btn-outline-secondary" :disabled="meta.current_page <= 1" @click="reload(meta.current_page - 1)"><i class="bi bi-chevron-left"></i></button>
              <span class="btn btn-outline-secondary disabled">{{ meta.current_page }} / {{ meta.last_page }}</span>
              <button class="btn btn-outline-secondary" :disabled="meta.current_page >= meta.last_page" @click="reload(meta.current_page + 1)"><i class="bi bi-chevron-right"></i></button>
            </div>
          </div>
          <div v-if="loading" class="card-loading-overlay">
            <div class="spinner-border text-primary" role="status"><span class="visually-hidden">{{ $t("Loading...") }}</span></div>
          </div>
        </div>
      </div>
    </div>
  </main>
</template>

<script setup>
import { computed, defineComponent, h, nextTick, onMounted, reactive, ref, watch } from "vue";
import { useRoute, useRouter } from "vue-router";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import StatusBadge from "@/components/includes/controls/StatusBadge.vue";
import { apiGetBranchOptions } from "@/functions/api/branch";
import { apiGetClassroomOptions } from "@/functions/api/classroom";
import { apiGetCourseOptions } from "@/functions/api/course";
import { apiBalanceReport, apiClassCapacityReport, apiPaymentReport, apiStudentReport } from "@/functions/api/report";
import { apiGetTermOptions } from "@/functions/api/term";
import { exportXlsx } from "@/functions/exportXlsx";
import { firstDayOfMonth, formatDate, formatMoney, formatNumber, today } from "@/functions/format";
import { formatMonthYear } from "@/i18n";
import {
  CLASS_STATUSES, ENROLLMENT_STATUSES, getStatusMeta, labelOf, PAYMENT_METHODS, PAYMENT_STATUSES,
} from "@/functions/status";
import { ErrorModal } from "@/functions/swal";
import { useUserStore } from "@/stores/user";

// Small coloured figure box
const SummaryBox = defineComponent({
  props: { label: String, value: [String, Number], color: String },
  setup: (p) => () => h("div", { class: "col-6 col-lg-3" }, [
    h("div", { class: `info-box mb-0 border-start border-4 border-${p.color}` }, [
      h("div", { class: "info-box-content" }, [
        h("span", { class: "info-box-text" }, p.label),
        h("span", { class: "info-box-number fs-5" }, p.value),
      ]),
    ]),
  ]),
});

const route = useRoute();
const router = useRouter();
const userStore = useUserStore();

const studentLink = (r) => (r.student_id && userStore.can("students.view") ? { name: "students.show", params: { id: r.student_id } } : null);
const money = { type: "money", align: "text-end" };

const TABS = [
  {
    key: "students", label: "Students", icon: "bi-people", permission: "reports.students", api: apiStudentReport,
    dates: true, dateLabel: "Enrolled", defaultSort: "enrollment_date",
    columns: [
      { key: "student_code", label: "Student ID", sort: "student_code" },
      { key: "full_name", label: "Name", sort: "full_name", link: studentLink },
      { key: "gender", label: "Gender" },
      { key: "phone", label: "Phone", value: (r) => r.phone || r.guardian_phone },
      { key: "branch_name", label: "Branch", sort: "branch_name" },
      { key: "course_name", label: "Course", sort: "course_name", value: (r) => r.course_name + (r.level_name ? ` – ${r.level_name}` : "") },
      { key: "class_name", label: "Class", sort: "class_name" },
      { key: "classroom_name", label: "Classroom", sort: "classroom_name" },
      { key: "enrollment_date", label: "Enrolled", sort: "enrollment_date", type: "date" },
      { key: "status", label: "Status", badge: "enrollment", text: ENROLLMENT_STATUSES },
      { key: "balance", label: "Balance", sort: "balance", ...money, finance: true },
      { key: "payment_status", label: "Payment", badge: "payment", text: PAYMENT_STATUSES, finance: true },
    ],
    breakdowns: (s) => [
      { title: "Students by branch", rows: s.by_branch.map((r) => ({ key: r.id, label: r.label, value: r.students })) },
      { title: "Students by course", rows: s.by_course.map((r) => ({ key: r.id, label: r.label, value: r.students })) },
      { title: "Students by classroom", rows: s.by_classroom.map((r) => ({ key: r.id ?? "none", label: r.label, value: r.students })) },
      { title: "Enrollments by status", rows: s.by_status.map((r) => ({ key: r.id, label: getStatusMeta("enrollment", r.label).label, value: r.enrollments })) },
    ],
  },
  {
    key: "capacity", label: "Class Capacity", icon: "bi-easel", permission: "reports.students", api: apiClassCapacityReport,
    dates: false, defaultSort: "start_date",
    columns: [
      { key: "class_code", label: "Code" },
      { key: "class_name", label: "Class", sort: "class_name", link: (r) => (userStore.can("classes.view") ? { name: "classes.show", params: { id: r.id } } : null) },
      { key: "branch_name", label: "Branch", sort: "branch_name" },
      { key: "course_name", label: "Course", sort: "course_name" },
      { key: "classroom_name", label: "Classroom" },
      { key: "teacher_name", label: "Teacher" },
      { key: "capacity", label: "Capacity", type: "number", align: "text-end" },
      { key: "enrolled", label: "Enrolled", sort: "enrolled", type: "number", align: "text-end" },
      { key: "available", label: "Available", sort: "available", type: "number", align: "text-end" },
      { key: "is_full", label: "Full?", value: (r) => (r.is_full ? "FULL" : ""), align: "text-center" },
      { key: "status", label: "Status", badge: "class", text: CLASS_STATUSES },
    ],
  },
  {
    key: "payments", label: "Payments", icon: "bi-cash-stack", permission: "reports.financial", api: apiPaymentReport,
    dates: true, dateLabel: "Paid", defaultSort: "payment_date", monthByDefault: true,
    columns: [
      { key: "payment_date", label: "Date", sort: "payment_date", type: "date" },
      { key: "type", label: "Type", value: (r) => (r.type === "refund" ? "Refund" : "Payment") },
      { key: "invoice_number", label: "Invoice", sort: "invoice_number", link: (r) => (r.invoice_id ? { name: "invoices.print", params: { id: r.invoice_id } } : null) },
      { key: "full_name", label: "Student", sort: "full_name", link: studentLink },
      { key: "branch_name", label: "Branch", sort: "branch_name" },
      { key: "course_name", label: "Course" },
      { key: "class_name", label: "Class" },
      { key: "method", label: "Method", sort: "method", value: (r) => labelOf(PAYMENT_METHODS, r.method).split(" (")[0] },
      { key: "amount", label: "Amount", sort: "amount", ...money },
      { key: "balance_after", label: "Balance after", ...money },
      { key: "received_by", label: "Received by" },
    ],
    breakdowns: (s) => [
      { title: "Net by branch", rows: s.by_branch.map((r) => ({ key: r.id, label: r.label, value: formatMoney(r.net) })) },
      { title: "Net by course", rows: s.by_course.map((r) => ({ key: r.id, label: r.label, value: formatMoney(r.net) })) },
      { title: "Net by method", rows: s.by_method.map((r) => ({ key: r.id, label: labelOf(PAYMENT_METHODS, r.label).split(" (")[0], value: formatMoney(r.net) })) },
    ],
  },
  {
    key: "balances", label: "Outstanding & Paid", icon: "bi-hourglass-split", permission: "reports.financial", api: apiBalanceReport,
    dates: true, dateLabel: "Enrolled", defaultSort: "balance",
    columns: [
      { key: "student_code", label: "Student ID" },
      { key: "full_name", label: "Student", sort: "full_name", link: studentLink },
      { key: "phone", label: "Phone", value: (r) => r.phone || r.guardian_phone },
      { key: "branch_name", label: "Branch", sort: "branch_name" },
      { key: "course_name", label: "Course", sort: "course_name" },
      { key: "class_name", label: "Class" },
      { key: "enrollment_date", label: "Enrolled", sort: "enrollment_date", type: "date" },
      { key: "total_fee", label: "Fee", sort: "total_fee", ...money },
      { key: "amount_paid", label: "Paid", ...money },
      { key: "balance", label: "Balance", sort: "balance", ...money },
      { key: "payment_status", label: "Payment", badge: "payment", text: PAYMENT_STATUSES },
    ],
    breakdowns: (s) => [
      { title: "By payment status", rows: s.by_payment_status.map((r) => ({ key: r.status, label: getStatusMeta("payment", r.status).label, value: `${r.enrollments} · ${formatMoney(r.balance)}` })) },
    ],
  },
  {
    key: "refunds", label: "Refunds", icon: "bi-arrow-counterclockwise", permission: "reports.financial", api: apiPaymentReport,
    dates: true, dateLabel: "Refunded", defaultSort: "payment_date", fixed: { type: "refund" }, monthByDefault: true,
    columns: [
      { key: "payment_date", label: "Date", sort: "payment_date", type: "date" },
      { key: "full_name", label: "Student", sort: "full_name", link: studentLink },
      { key: "branch_name", label: "Branch", sort: "branch_name" },
      { key: "class_name", label: "Class" },
      { key: "method", label: "Method", value: (r) => labelOf(PAYMENT_METHODS, r.method).split(" (")[0] },
      { key: "amount", label: "Amount", sort: "amount", ...money },
      { key: "reason", label: "Reason" },
      { key: "received_by", label: "Recorded by" },
    ],
  },
];

const availableTabs = computed(() => TABS.filter((t) => userStore.can(t.permission)));
const tab = ref(availableTabs.value.some((t) => t.key === route.query.tab) ? route.query.tab : availableTabs.value[0]?.key);
const current = computed(() => {
  const t = TABS.find((x) => x.key === tab.value) || TABS[0];
  // Students report hides money columns from users without payments.view (the API omits them too)
  return { ...t, columns: t.columns.filter((c) => !c.finance || userStore.can("payments.view")) };
});

const EMPTY_FILTERS = {
  date_from: "", date_to: "", branch_id: "", course_id: "", classroom_id: "", academic_term_id: "",
  status: "", class_status: "", payment_status: "", group: "day", method: "", keyword: "",
};
const filters = reactive({ ...EMPTY_FILTERS });
const sort = reactive({ column: current.value.defaultSort, direction: "desc" });
const perPage = ref(25);

const rows = ref([]);
const summary = ref(null);
const meta = ref({ current_page: 1, last_page: 1, per_page: 25, total: 0 });
const loading = ref(false);
const exporting = ref(false);
const printing = ref(false);

const branches = ref([]);
const courses = ref([]);
const classrooms = ref([]);
const terms = ref([]);
const filteredRooms = computed(() => classrooms.value.filter((r) => !filters.branch_id || r.branch?.id === Number(filters.branch_id)));

const breakdowns = computed(() => (summary.value && current.value.breakdowns ? current.value.breakdowns(summary.value) : []));

function params(extra = {}) {
  const p = { ...filters, ...current.value.fixed, sort: sort.column, direction: sort.direction, per_page: perPage.value, ...extra };
  if (!current.value.dates) {
    delete p.date_from;
    delete p.date_to;
  }
  return Object.fromEntries(Object.entries(p).filter(([, v]) => v !== "" && v !== null && v !== undefined));
}

let requestId = 0;
async function reload(page = 1) {
  if (!tab.value) return;
  const id = ++requestId;
  loading.value = true;
  try {
    const { data } = await current.value.api(params({ page }));
    if (id !== requestId) return;
    rows.value = data.rows;
    summary.value = data.summary;
    meta.value = data.meta;
  } catch (error) {
    if (id === requestId && error.response?.status !== 401) ErrorModal(error);
  } finally {
    if (id === requestId) loading.value = false;
  }
}

function applyDefaultDates() {
  if (current.value.monthByDefault && !filters.date_from && !filters.date_to) {
    filters.date_from = firstDayOfMonth();
    filters.date_to = today();
  }
}

function switchTab(key) {
  tab.value = key;
  applyDefaultDates();
  sort.column = current.value.defaultSort;
  sort.direction = "desc";
  rows.value = [];
  summary.value = null;
  router.replace({ query: { ...route.query, tab: key } });
  reload(1);
}

function sortBy(column) {
  sort.direction = sort.column === column && sort.direction === "desc" ? "asc" : "desc";
  sort.column = column;
  reload(1);
}

function resetFilters() {
  Object.assign(filters, EMPTY_FILTERS);
  applyDefaultDates();
}

// Any filter change (except the keyword, which is applied with Enter/Search) reloads page 1
watch(() => ({ ...filters, keyword: undefined }), () => reload(1), { deep: true });

function display(column, row) {
  const value = column.value ? column.value(row) : row[column.key];
  if (value === null || value === undefined || value === "") return "-";
  if (column.type === "money") return formatMoney(value);
  if (column.type === "date") return formatDate(value);
  if (column.type === "number") return formatNumber(value);
  return value;
}

function periodLabel(period) {
  if (filters.group === "day") return formatDate(period);
  if (filters.group === "month") return formatMonthYear(new Date(`${period}-01T00:00:00`));
  return period;
}

const filterSummary = computed(() => {
  const parts = [];
  if (current.value.dates && (filters.date_from || filters.date_to)) parts.push(`${formatDate(filters.date_from)} → ${formatDate(filters.date_to)}`);
  const pick = (list, id, key) => list.find((x) => x.id === Number(id))?.[key];
  if (filters.branch_id) parts.push(`Branch: ${pick(branches.value, filters.branch_id, "branch_name")}`);
  if (filters.course_id) parts.push(`Course: ${pick(courses.value, filters.course_id, "course_name")}`);
  if (filters.classroom_id) parts.push(`Classroom: ${pick(classrooms.value, filters.classroom_id, "classroom_name")}`);
  if (filters.academic_term_id) parts.push(`Term: ${pick(terms.value, filters.academic_term_id, "term_name")}`);
  return parts.join(" · ") || "All records";
});

async function fetchAll() {
  const { data } = await current.value.api(params({ all: 1 }));
  return data.rows;
}

async function exportExcel() {
  exporting.value = true;
  try {
    const all = await fetchAll();
    const columns = [
      { label: "No.", value: (_, i) => i + 1, type: "number", width: 6 },
      ...current.value.columns.map((c) => ({
        label: c.label,
        type: c.type === "money" || c.type === "number" ? "number" : undefined,
        value: (r) => (c.text ? labelOf(c.text, r[c.key]) : c.value ? c.value(r) : r[c.key]),
        width: c.key === "full_name" || c.key === "class_name" ? 26 : undefined,
      })),
    ];
    exportXlsx(`${current.value.key}-report-${today()}`, current.value.label, columns, all, {
      title: `${current.value.label} report — ${filterSummary.value}`,
    });
    if (all.length >= 5000) ErrorModal({ message: "Only the first 5,000 rows were exported. Narrow the filters to export the rest." });
  } catch (error) {
    ErrorModal(error);
  } finally {
    exporting.value = false;
  }
}

// Print every matching row (not only the current page), then restore the page
async function printReport() {
  printing.value = true;
  const saved = { rows: rows.value, meta: meta.value };
  try {
    const all = await fetchAll();
    rows.value = all;
    meta.value = { current_page: 1, last_page: 1, per_page: all.length, total: all.length };
    await nextTick();
    window.print();
  } catch (error) {
    ErrorModal(error);
  } finally {
    rows.value = saved.rows;
    meta.value = saved.meta;
    printing.value = false;
  }
}

onMounted(async () => {
  applyDefaultDates();
  reload(1);
  const [b, c, r, t] = await Promise.allSettled([apiGetBranchOptions(), apiGetCourseOptions(), apiGetClassroomOptions(), apiGetTermOptions()]);
  if (b.status === "fulfilled") branches.value = b.value.data.branches;
  if (c.status === "fulfilled") courses.value = c.value.data.courses;
  if (r.status === "fulfilled") classrooms.value = r.value.data.classrooms;
  if (t.status === "fulfilled") terms.value = t.value.data.terms;
});
</script>

<style scoped>
th.sortable {
  cursor: pointer;
  user-select: none;
}
</style>
