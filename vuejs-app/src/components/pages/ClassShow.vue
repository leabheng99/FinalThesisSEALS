<template>
  <main class="app-main">
    <PageHeader :title="$t('Class Details')" :breadcrumbs="[{ label: 'Classes', to: { name: 'classes' } }, { label: cls?.class_name || '...' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <LoadingState v-if="loading" />

        <template v-else-if="cls">
          <!-- Header printed on paper only -->
          <div class="print-only mb-3">
            <h4 class="mb-0">{{ settings.school_name }}</h4>
            <div>{{ cls.branch?.branch_name }} — {{ $t("Student list") }}</div>
          </div>

          <div class="row">
            <div class="col-lg-4">
              <div class="card card-primary card-outline mb-4">
                <div class="card-header d-flex align-items-center">
                  <h3 class="card-title me-auto">{{ cls.class_name }}</h3>
                  <StatusBadge type="class" :status="cls.status" />
                </div>
                <div class="card-body p-0">
                  <table class="table table-sm detail-table mb-0">
                    <tbody>
                      <tr><th>{{ $t("Class Code") }}</th><td>{{ cls.class_code }}</td></tr>
                      <tr><th>{{ $t("Branch") }}</th><td>{{ cls.branch?.branch_name }}</td></tr>
                      <tr><th>{{ $t("Course") }}</th><td>{{ cls.course?.course_name }}<template v-if="cls.level"> – {{ cls.level.level_name }}</template></td></tr>
                      <tr><th>{{ $t("Term") }}</th><td>{{ cls.term?.term_name }}</td></tr>
                      <tr><th>{{ $t("Classroom") }}</th><td>{{ cls.classroom ? `${cls.classroom.classroom_code} – ${cls.classroom.classroom_name}` : "-" }}</td></tr>
                      <tr><th>{{ $t("Teacher") }}</th><td>{{ cls.teacher?.full_name || "-" }}</td></tr>
                      <tr><th>{{ $t("Study Time") }}</th><td>{{ daysLabel(cls.days) }} {{ cls.study_time || "" }}</td></tr>
                      <tr><th>{{ $t("Dates") }}</th><td>{{ formatDate(cls.start_date) }} → {{ formatDate(cls.end_date) }}</td></tr>
                      <tr><th>{{ $t("Fee") }}</th><td>{{ formatMoney(cls.fee) }} / {{ cls.fee_unit }}</td></tr>
                      <tr v-if="cls.note"><th>{{ $t("Note") }}</th><td>{{ cls.note }}</td></tr>
                    </tbody>
                  </table>
                </div>
                <div class="card-footer d-flex flex-wrap gap-2 d-print-none">
                  <router-link :to="{ name: 'classes' }" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i>{{ $t("Back") }}
                  </router-link>
                  <template v-if="userStore.can('classes.manage')">
                    <router-link :to="{ name: 'classes.edit', params: { id } }" class="btn btn-secondary btn-sm">
                      <i class="bi bi-pencil me-1"></i>{{ $t("Edit") }}
                    </router-link>
                    <div class="dropdown">
                      <button class="btn btn-sm btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' :disabled="busy">{{ $t("Status") }}</button>
                      <ul class="dropdown-menu">
                        <li v-for="s in CLASS_STATUSES" :key="s.value">
                          <button class="dropdown-item" type="button" :disabled="s.value === cls.status" @click="changeStatus(s.value)">{{ $t(s.label) }}</button>
                        </li>
                      </ul>
                    </div>
                    <button v-if="students.length === 0" type="button" class="btn btn-sm btn-outline-danger" :disabled="busy" @click="remove">
                      <i class="bi bi-trash"></i>
                    </button>
                  </template>
                </div>
              </div>

              <div class="card mb-4">
                <div class="card-header"><h3 class="card-title">{{ $t("Capacity") }}</h3></div>
                <div class="card-body">
                  <div class="row text-center mb-3">
                    <div class="col"><div class="fs-3 fw-bold">{{ cls.effective_capacity }}</div><div class="small text-secondary">{{ $t("Maximum") }}</div></div>
                    <div class="col"><div class="fs-3 fw-bold">{{ cls.enrolled_count }}</div><div class="small text-secondary">{{ $t("Enrolled") }}</div></div>
                    <div class="col"><div class="fs-3 fw-bold" :class="cls.is_full ? 'text-danger' : 'text-success'">{{ cls.available_seats }}</div><div class="small text-secondary">{{ $t("Available") }}</div></div>
                  </div>
                  <CapacityBar :enrolled="cls.enrolled_count" :capacity="cls.effective_capacity" />
                  <div v-if="cls.is_full" class="alert alert-danger mt-3 mb-0 py-2">
                    <strong>{{ $t("FULL.") }}</strong> {{ $t("New enrollments are blocked until the capacity is increased or an authorized administrator uses an approved override.") }}
                  </div>
                  <div v-if="cls.classroom && cls.capacity > cls.classroom.capacity" class="small text-warning mt-2">
                    {{ $t("Limited by the classroom capacity ({n}).", { n: cls.classroom.capacity }) }}
                  </div>
                </div>
              </div>
            </div>

            <div class="col-lg-8">
              <div class="card mb-4">
                <div class="card-header d-flex flex-wrap gap-2 align-items-center">
                  <h3 class="card-title me-auto">
                    {{ $t("Student List") }} <span class="text-secondary small">({{ visibleStudents.length }})</span>
                  </h3>
                  <div class="form-check form-switch d-print-none">
                    <input id="showInactive" v-model="showInactive" class="form-check-input" type="checkbox" />
                    <label class="form-check-label small" for="showInactive">{{ $t("Include withdrawn / completed") }}</label>
                  </div>
                  <div class="btn-group btn-group-sm d-print-none">
                    <button type="button" class="btn btn-outline-success" :disabled="!visibleStudents.length" @click="exportExcel">
                      <i class="bi bi-file-earmark-excel me-1"></i>{{ $t("Excel") }}
                    </button>
                    <button type="button" class="btn btn-outline-secondary" @click="printList">
                      <i class="bi bi-printer me-1"></i>{{ $t("Print / PDF") }}
                    </button>
                  </div>
                  <router-link v-if="canRegister" :to="{ name: 'students.create', query: { class_id: cls.id } }"
                    class="btn btn-sm btn-success d-print-none">
                    <i class="bi bi-person-plus me-1"></i>{{ $t("Register & enroll") }}
                  </router-link>
                </div>
                <div class="card-body table-responsive p-0">
                  <table class="table table-striped table-hover table-data mb-0">
                    <thead>
                      <tr>
                        <th class="text-center">{{ $t("No.") }}</th>
                        <th>{{ $t("Student ID") }}</th>
                        <th>{{ $t("Name") }}</th>
                        <th class="text-center">{{ $t("Gender") }}</th>
                        <th>{{ $t("Phone") }}</th>
                        <th>{{ $t("Enrolled") }}</th>
                        <th class="text-center">{{ $t("Status") }}</th>
                        <th v-if="showFinance" class="text-end">{{ $t("Balance") }}</th>
                        <th v-if="showFinance" class="text-center">{{ $t("Payment") }}</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="(row, i) in visibleStudents" :key="row.id">
                        <td class="text-center">{{ i + 1 }}</td>
                        <td>{{ row.student?.student_code }}</td>
                        <td>
                          <router-link v-if="userStore.can('students.view')" :to="{ name: 'students.show', params: { id: row.student_id } }">
                            {{ row.student?.full_name }}
                          </router-link>
                          <template v-else>{{ row.student?.full_name }}</template>
                          <div v-if="row.student?.latin_name" class="small text-secondary">{{ row.student.latin_name }}</div>
                        </td>
                        <td class="text-center text-capitalize">{{ row.student?.gender }}</td>
                        <td>{{ $t(row.student?.phone || row.student?.guardian_phone || "-") }}</td>
                        <td class="text-nowrap">{{ formatDate(row.enrollment_date) }}</td>
                        <td class="text-center"><StatusBadge type="enrollment" :status="row.status" /></td>
                        <td v-if="showFinance" class="text-end">{{ formatMoney(row.balance) }}</td>
                        <td v-if="showFinance" class="text-center"><StatusBadge type="payment" :status="row.payment_status" /></td>
                      </tr>
                      <tr v-if="visibleStudents.length === 0">
                        <td :colspan="showFinance ? 9 : 7" class="text-center text-secondary py-5">
                          <i class="bi bi-inbox fs-1 d-block mb-2"></i>{{ $t("No students enrolled yet.") }}
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
                <div class="card-footer small text-secondary">
                  {{ $t("Printed {date}", { date: formatDateTime(new Date()) }) }} · {{ cls.enrolled_count }} / {{ cls.effective_capacity }} {{ $t("students") }}
                  <span v-if="cls.is_full" class="badge text-bg-danger ms-1">{{ $t("FULL") }}</span>
                </div>
              </div>
            </div>
          </div>
        </template>
      </div>
    </div>
  </main>
</template>

<script setup>
import { t } from "@/i18n";
import { computed, onMounted, ref } from "vue";
import { useRouter } from "vue-router";
import CapacityBar from "@/components/includes/controls/CapacityBar.vue";
import LoadingState from "@/components/includes/controls/LoadingState.vue";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import StatusBadge from "@/components/includes/controls/StatusBadge.vue";
import { apiGetSettings } from "@/functions/api/admin";
import { apiDeleteClass, apiReadClass, apiUpdateClassStatus } from "@/functions/api/schoolClass";
import { exportXlsx } from "@/functions/exportXlsx";
import { daysLabel, formatDate, formatDateTime, formatMoney } from "@/functions/format";
import { CLASS_STATUSES, labelOf, ENROLLMENT_STATUSES, PAYMENT_STATUSES } from "@/functions/status";
import { ConfirmModal, ErrorModal, ToastMessage } from "@/functions/swal";
import { useUserStore } from "@/stores/user";

const props = defineProps({ id: { type: [String, Number], required: true } });
const router = useRouter();
const userStore = useUserStore();

const cls = ref(null);
const students = ref([]);
const settings = ref({});
const loading = ref(true);
const busy = ref(false);
const showInactive = ref(false);

const showFinance = computed(() => userStore.can("payments.view"));
const canRegister = computed(() => userStore.can("students.manage") && userStore.can("enrollments.manage") && cls.value?.status === "open");
const visibleStudents = computed(() => students.value.filter((s) => showInactive.value || s.status === "active"));

async function load() {
  const { data } = await apiReadClass(props.id);
  cls.value = data.class;
  students.value = data.students;
}

onMounted(async () => {
  try {
    await load();
    apiGetSettings().then(({ data }) => (settings.value = data.settings)).catch(() => {});
  } catch (error) {
    if (error.response?.status !== 401) {
      await ErrorModal(error);
      router.replace({ name: "classes" });
    }
  } finally {
    loading.value = false;
  }
});

async function changeStatus(status) {
  const confirmed = await ConfirmModal({
    title: "Change class status?",
    text: status === "open" ? "Re-opening checks the classroom and teacher are still free." : `The class will be marked "${status}" and stop accepting enrollments.`,
    confirmButtonText: "Yes, change",
    danger: status !== "open",
  });
  if (!confirmed) return;
  busy.value = true;
  try {
    const { data } = await apiUpdateClassStatus(props.id, status);
    cls.value = data.class;
    ToastMessage("success", data.message);
  } catch (error) {
    ErrorModal(error);
  } finally {
    busy.value = false;
  }
}

async function remove() {
  if (!(await ConfirmModal({ title: "Delete class?", text: t("Delete \"{name}\"? This cannot be undone.", { name: cls.value.class_name }) }))) return;
  busy.value = true;
  try {
    const { data } = await apiDeleteClass(props.id);
    ToastMessage("success", data.message);
    router.replace({ name: "classes" });
  } catch (error) {
    ErrorModal(error);
  } finally {
    busy.value = false;
  }
}

function exportExcel() {
  const c = cls.value;
  const columns = [
    { label: "No.", value: (_, i) => i + 1, type: "number", width: 6 },
    { label: "Student ID", value: (r) => r.student?.student_code, width: 14 },
    { label: "Name", value: (r) => r.student?.full_name, width: 28 },
    { label: "Latin Name", value: (r) => r.student?.latin_name, width: 24 },
    { label: "Gender", value: (r) => r.student?.gender },
    { label: "Date of Birth", value: (r) => r.student?.date_of_birth, width: 14 },
    { label: "Phone", value: (r) => r.student?.phone || r.student?.guardian_phone, width: 14 },
    { label: "Guardian", value: (r) => r.student?.guardian_name, width: 20 },
    { label: "Enrolled", value: (r) => r.enrollment_date, width: 12 },
    { label: "Status", value: (r) => labelOf(ENROLLMENT_STATUSES, r.status) },
  ];
  if (showFinance.value) {
    columns.push(
      { label: "Total Fee", key: "total_fee", type: "number" },
      { label: "Paid", key: "amount_paid", type: "number" },
      { label: "Balance", key: "balance", type: "number" },
      { label: "Payment", value: (r) => labelOf(PAYMENT_STATUSES, r.payment_status), width: 16 },
    );
  }
  exportXlsx(`student-list-${c.class_code}`, c.class_code, columns, visibleStudents.value, {
    title: `${c.class_name} (${c.class_code}) – ${c.branch?.branch_name} – ${c.enrolled_count}/${c.effective_capacity} students`,
  });
}

// The browser print dialog also offers "Save as PDF" (renders Khmer script correctly)
function printList() {
  window.print();
}
</script>
