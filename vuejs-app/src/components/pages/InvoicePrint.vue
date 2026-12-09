<template>
  <div class="invoice-page" :class="`format-${format}`">
    <!-- Toolbar (never printed) -->
    <div class="toolbar d-print-none">
      <div class="container d-flex flex-wrap align-items-center gap-2 py-2">
        <button type="button" class="btn btn-sm btn-outline-secondary" @click="goBack"><i class="bi bi-arrow-left me-1"></i>{{ $t("Back") }}</button>
        <div class="btn-group btn-group-sm ms-auto" role="group" :aria-label="$t('Paper size')">
          <template v-for="f in FORMATS" :key="f.value">
            <input :id="`fmt-${f.value}`" v-model="format" type="radio" class="btn-check" :value="f.value" />
            <label class="btn btn-outline-primary" :for="`fmt-${f.value}`">{{ $t(f.label) }}</label>
          </template>
        </div>
        <button type="button" class="btn btn-sm btn-primary" :disabled="!invoice" @click="print">
          <i class="bi bi-printer me-1"></i>{{ $t("Print / Save PDF") }}
        </button>
      </div>
    </div>

    <LoadingState v-if="loading" />
    <div v-else-if="error" class="container py-5 text-center text-danger">{{ error }}</div>

    <!-- Layout follows the school's paper receipt -->
    <article v-else-if="invoice" class="invoice">
      <div v-if="invoice.status === 'void'" class="void-stamp" :aria-label="$t('Void invoice')">{{ $t("VOID") }}</div>
      <div v-if="!consistent" class="alert alert-danger d-print-none small">{{ $t("Warning: this invoice's totals do not match its payment.") }}</div>

      <header class="head">
        <img v-if="logo" :src="logo" :alt="$t('School logo')" class="logo" />
        <div class="school">{{ s.school.name }}</div>
        <div v-if="s.school.name_kh" class="school-kh">{{ s.school.name_kh }}</div>
        <div class="title">INVOICE / វិក្កយបត្រ</div>
      </header>

      <section class="info">
        <div class="left">
          <div class="kh-label">ឈ្មោះអតិថិជន</div>
          <div class="student">{{ s.student.name }}</div>
          <div v-if="s.student.latin_name" class="small-text">{{ s.student.latin_name }}</div>
          <div class="kh-label mt">លេខទូរសព្ទ៖ <span class="val">{{ s.student.phone || "" }}</span></div>
          <div class="kh-label mt">អាសយដ្ឋាន៖ <span class="val">{{ s.student.address || "" }}</span></div>
        </div>
        <div class="right">
          <div class="inv-no">{{ invoice.invoice_number }}</div>
          <div class="kh-label">កាលបរិច្ឆេទ៖ <span class="val">{{ formatDate(invoice.issue_date) }}</span></div>
          <div class="kh-label mt">ថ្ងៃខែឆ្នាំចុះឈ្មោះ៖</div>
          <div class="en">Enroll Date : {{ formatDate(s.enrollment.enrollment_date) }}</div>
          <div class="kh-label mt">ម៉ោងសិក្សា៖</div>
          <div class="en small-text">Study time : {{ studyTime }}</div>
          <div class="kh-label mt">កាលបរិច្ឆេទចូល៖</div>
          <div class="en">Start date : {{ formatDate(s.enrollment.start_date) }}</div>
          <div class="kh-label mt">កាលបរិច្ឆេទបញ្ចប់៖</div>
          <div class="en">End date : {{ formatDate(s.enrollment.end_date) }}</div>
        </div>
      </section>

      <table class="items">
        <thead>
          <tr>
            <th class="w-desc">បរិយាយ</th>
            <th>បរិមាណ</th>
            <th>តម្លៃឯកតា</th>
            <th>សរុប</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="item in invoice.items" :key="item.id">
            <td>{{ itemDescription(item) }}</td>
            <td class="center nowrap">{{ item.quantity }} {{ unitLabel(item) }}</td>
            <td class="center nowrap">{{ money(item.unit_price) }}</td>
            <td class="center nowrap">{{ money(item.amount) }}</td>
          </tr>
        </tbody>
      </table>

      <section class="totals">
        <div><span class="kh">សរុប</span> ៖ {{ money(invoice.subtotal) }}</div>
        <div><span class="kh">បញ្ចុះតម្លៃ</span> ៖ {{ discountText }}</div>
        <div class="strong"><span class="kh">សរុបទឹកប្រាក់</span>/Total ៖ {{ money(invoice.total) }}</div>
        <div><span class="kh">សរុបជារៀល</span> ($1 ={{ formatNumber(invoice.exchange_rate) }}៛) ៖ {{ formatKhr(invoice.total, invoice.exchange_rate) }}</div>

        <!-- Only when this is an instalment (part payment or a later payment) -->
        <template v-if="isInstalment">
          <div class="sep"></div>
          <div><span class="kh">ប្រាក់ត្រូវបង់</span>/Previous balance ៖ {{ money(invoice.previous_balance) }}</div>
          <div class="strong"><span class="kh">ប្រាក់បានបង់</span>/Paid ៖ {{ money(invoice.amount_paid) }}</div>
          <div class="strong"><span class="kh">ប្រាក់នៅខ្វះ</span>/Balance ៖ {{ money(invoice.balance_due) }}</div>
        </template>
        <div class="method">{{ methodLabel }}<template v-if="s.payment.reference_no"> · {{ s.payment.reference_no }}</template></div>
      </section>

      <section class="signatures">
        <div class="sig">
          <div class="space"></div>
          <div class="name">{{ s.payment.received_by }}</div>
        </div>
        <div class="sig">
          <div class="space"></div>
          <div class="name">{{ s.student.name }}</div>
        </div>
      </section>
      <div class="sig-labels">
        <div>
          <div class="kh-italic">ហត្ថលេខា និងឈ្មោះអ្នកលក់</div>
          <div class="en-italic">{{ $t("Seller's Signature Name") }}</div>
        </div>
        <div>
          <div class="kh-italic">ហត្ថលេខា និងឈ្មោះសិស្ស</div>
          <div class="en-italic">{{ $t("Student's Signature Name") }}</div>
        </div>
      </div>

      <footer class="foot">
        <div class="kh-italic note">សម្គាល់៖ {{ s.school.note || "ការបង់ប្រាក់មិនអាចដកវិញបានទេ។" }}</div>
        <div class="small-text">Note: {{ s.school.note_en || "Payments are not returnable." }}</div>
      </footer>
    </article>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { useRoute, useRouter } from "vue-router";
import LoadingState from "@/components/includes/controls/LoadingState.vue";
import { apiReadInvoice } from "@/functions/api/invoice";
import { formatDate, formatKhr, formatNumber } from "@/functions/format";
import { labelOf, PAYMENT_METHODS } from "@/functions/status";

const props = defineProps({ id: { type: [String, Number], required: true } });
const route = useRoute();
const router = useRouter();

const FORMATS = [
  { value: "receipt", label: "Receipt 80mm", page: "@page { size: 80mm auto; margin: 3mm; }" },
  { value: "a5", label: "A5", page: "@page { size: A5 portrait; margin: 8mm; }" },
  { value: "a4", label: "A4", page: "@page { size: A4 portrait; margin: 12mm; }" },
];

const invoice = ref(null);
const logo = ref(null);
const consistent = ref(true);
const loading = ref(true);
const error = ref("");

// Remember the last paper size used on this computer (default: 80 mm receipt)
const FORMAT_KEY = "invoice-format";
const format = ref((() => {
  try {
    const saved = localStorage.getItem(FORMAT_KEY);
    return FORMATS.some((f) => f.value === saved) ? saved : "receipt";
  } catch {
    return "receipt";
  }
})());

const s = computed(() => invoice.value?.snapshot || {});

// "5:30-7:30pm" style, like the paper receipt
const studyTime = computed(() => {
  const t = s.value.class?.study_time;
  if (!t) return "-";
  const [from, to] = t.split("–");
  const fmt = (hm) => {
    const [h, m] = hm.split(":").map(Number);
    return `${((h + 11) % 12) + 1}:${String(m).padStart(2, "0")}`;
  };
  const suffix = Number(to.split(":")[0]) >= 12 ? "pm" : "am";
  return `${fmt(from)}-${fmt(to)}${suffix}`;
});

const discountText = computed(() => {
  const e = s.value.enrollment || {};
  if (e.discount_type === "percent") return `${Number(e.discount_value)} %`;
  if (Number(invoice.value?.discount_amount) > 0) return money(invoice.value.discount_amount);
  return "0 %";
});

// Instalment: something was owed before this payment besides the full total, or something is still owed after it
const isInstalment = computed(() =>
  invoice.value && (Number(invoice.value.balance_due) > 0 || Number(invoice.value.previous_balance) !== Number(invoice.value.total))
);

const methodLabel = computed(() => labelOf(PAYMENT_METHODS, s.value.payment?.method).split(" (")[0]);

function money(value) {
  return `$ ${(Number(value) || 0).toFixed(2)}`;
}

function itemDescription(item) {
  // "Computer – Advance Excel (class name)": print course and class on separate lines like the paper receipt
  return item.description.replace(" – ", " ").replace(/ \((.*)\)$/, "\n$1");
}

function unitLabel(item) {
  if (item.unit_label === "month") return "ខែ";
  if (item.unit_label === "course") return "វគ្គ";
  return item.unit_label || "";
}

// @page size cannot be bound with Vue: keep one <style> element in <head> in sync with the format
const pageStyle = document.createElement("style");
function applyPageSize() {
  pageStyle.textContent = FORMATS.find((f) => f.value === format.value)?.page || FORMATS[0].page;
  try {
    localStorage.setItem(FORMAT_KEY, format.value);
  } catch {
    /* storage unavailable: nothing to remember */
  }
}
watch(format, applyPageSize);

onMounted(async () => {
  document.head.appendChild(pageStyle);
  applyPageSize();
  try {
    const { data } = await apiReadInvoice(props.id);
    invoice.value = data.invoice;
    logo.value = data.school_logo;
    consistent.value = data.is_consistent;
    document.title = `Invoice ${data.invoice.invoice_number}`;
    // Opened right after a payment with ?print=1: show the print dialog straight away
    if (route.query.print === "1") setTimeout(print, 400);
  } catch (e) {
    error.value = e.response?.data?.message || "The invoice could not be loaded.";
  } finally {
    loading.value = false;
  }
});
onBeforeUnmount(() => pageStyle.remove());

function print() {
  window.print();
}

function goBack() {
  if (window.history.length > 1) router.back();
  else router.push({ name: "payments" });
}
</script>

<style scoped>
.invoice-page {
  min-height: 100vh;
  background: #e9ecef;
  padding-bottom: 2rem;
  color: #000;
  font-family: "Khmer OS Battambang", "Battambang", "Noto Sans Khmer", "Khmer UI", Arial, sans-serif;
}

.toolbar {
  background: #fff;
  border-bottom: 1px solid #dee2e6;
  margin-bottom: 1.5rem;
}

.invoice {
  position: relative;
  background: #fff;
  margin: 0 auto;
  box-shadow: 0 0.25rem 1rem rgba(0, 0, 0, 0.12);
  overflow: hidden;
  line-height: 1.45;
}

.format-receipt .invoice {
  width: 80mm;
  padding: 4mm 3mm;
  font-size: 11px;
}

.format-a5 .invoice {
  width: 148mm;
  padding: 8mm;
  font-size: 13px;
}

.format-a4 .invoice {
  width: 190mm;
  padding: 12mm;
  font-size: 15px;
}

.invoice {
  max-width: 100%;
}

/* Header */
.head {
  text-align: center;
  margin-bottom: 0.9em;
}

.logo {
  max-height: 4.5em;
  max-width: 50%;
  object-fit: contain;
  display: block;
  margin: 0 auto 0.2em;
}

.school {
  font-family: Arial, "Helvetica Neue", sans-serif;
  font-size: 1.65em;
  font-weight: 700;
  letter-spacing: 0.02em;
  text-transform: uppercase;
}

.school-kh {
  font-family: "Moul", "Khmer OS Muol Light", serif;
  font-size: 1.05em;
}

.title {
  font-size: 1.45em;
  font-family: Arial, "Khmer OS Battambang", "Noto Sans Khmer", sans-serif;
}

/* Customer / dates */
.info {
  display: grid;
  grid-template-columns: 1fr 1.15fr;
  gap: 0.4em 0.8em;
  margin-bottom: 1em;
}

.kh-label {
  color: #222;
}

.mt {
  margin-top: 0.45em;
}

.student {
  font-weight: 700;
  font-size: 1.15em;
}

.inv-no {
  font-family: "Times New Roman", serif;
  font-weight: 700;
  font-size: 1.05em;
}

.en {
  font-family: Arial, sans-serif;
  font-weight: 600;
}

.small-text {
  font-size: 0.85em;
}

.val {
  font-family: Arial, "Khmer OS Battambang", "Noto Sans Khmer", sans-serif;
}

/* Lines */
.items {
  width: 100%;
  border-collapse: collapse;
  margin-bottom: 0.5em;
}

.items th,
.items td {
  border: 2px solid #000;
  padding: 0.25em 0.35em;
  vertical-align: top;
}

.items th {
  font-weight: 400;
  text-align: center;
}

.items td {
  font-family: Arial, "Khmer OS Battambang", "Noto Sans Khmer", sans-serif;
  height: 4.5em;
  white-space: pre-line;
}

.items .w-desc {
  width: 36%;
}

.center {
  text-align: center;
}

.nowrap {
  white-space: nowrap !important;
}

/* Totals (right-aligned, like the receipt) */
.totals {
  text-align: right;
  font-family: Arial, "Khmer OS Battambang", "Noto Sans Khmer", sans-serif;
}

.totals > div {
  margin-bottom: 0.35em;
}

.totals .strong {
  font-weight: 700;
}

.totals .sep {
  border-top: 1px dashed #999;
  margin: 0.4em 0 0.5em auto;
  width: 70%;
}

.totals .method {
  font-size: 0.85em;
  color: #333;
}

/* Signatures */
.signatures {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1em;
  margin-top: 0.8em;
}

.sig {
  text-align: center;
}

.sig .space {
  height: 5em;
}

.sig .name {
  font-weight: 700;
  font-size: 1.1em;
  min-height: 1.4em;
}

.sig-labels {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1em;
  border-top: 1px solid #000;
  padding-top: 0.3em;
  text-align: center;
}

.kh-italic {
  font-style: italic;
  font-weight: 700;
}

.en-italic {
  font-family: Arial, sans-serif;
  font-style: italic;
  font-size: 0.82em;
}

.foot {
  text-align: center;
  margin-top: 1.4em;
}

.foot .note {
  font-size: 1.1em;
}

.void-stamp {
  position: absolute;
  top: 40%;
  left: 50%;
  transform: translate(-50%, -50%) rotate(-25deg);
  font-size: 4.5em;
  font-weight: 800;
  color: rgba(220, 53, 69, 0.3);
  border: 0.12em solid rgba(220, 53, 69, 0.3);
  padding: 0 0.4em;
  pointer-events: none;
  z-index: 2;
}

@media print {
  .invoice-page {
    background: #fff;
    padding: 0;
    min-height: 0;
  }

  .invoice {
    box-shadow: none;
    margin: 0;
    width: 100% !important;
    padding: 0 !important;
  }
}
</style>
