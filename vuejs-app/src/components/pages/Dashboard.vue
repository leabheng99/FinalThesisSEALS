<template>
  <main class="app-main">
    <PageHeader :title="$t('Dashboard')" :breadcrumbs="[{ label: 'Dashboard' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <LoadingState v-if="loading" />

        <template v-else-if="summary">
          <!-- Students / classes / money (depending on the user's permissions) -->
          <div v-if="summary.students || summary.classes || summary.finance" class="row g-3 mb-4">
            <div v-if="summary.students" class="col-xl-3 col-sm-6">
              <router-link :to="{ name: 'students' }" class="stat-card tone-blue">
                <span class="stat-icon"><i class="bi bi-people"></i></span>
                <span class="stat-body">
                  <span class="stat-label">{{ $t("Active Students") }}</span>
                  <span class="stat-value">{{ formatNumber(summary.students.active) }}</span>
                  <span class="stat-note"><i class="bi bi-arrow-up-short"></i>{{ $t("{n} new this month", { n: summary.students.registered_this_month }) }}</span>
                </span>
              </router-link>
            </div>
            <div v-if="summary.classes" class="col-xl-3 col-sm-6">
              <router-link :to="{ name: 'classes', query: { status: 'open' } }" class="stat-card tone-green">
                <span class="stat-icon"><i class="bi bi-easel"></i></span>
                <span class="stat-body">
                  <span class="stat-label">{{ $t("Seats Taken") }}</span>
                  <span class="stat-value">{{ formatNumber(summary.classes.enrolled) }}<small> / {{ formatNumber(summary.classes.seats) }}</small></span>
                  <span class="stat-note">{{ $t("in {n} open class(es)", { n: summary.classes.open }) }}</span>
                </span>
              </router-link>
            </div>
            <div v-if="summary.classes" class="col-xl-3 col-sm-6">
              <router-link :to="{ name: 'classes', query: { status: 'open' } }" class="stat-card tone-red">
                <span class="stat-icon"><i class="bi bi-exclamation-octagon"></i></span>
                <span class="stat-body">
                  <span class="stat-label">{{ $t("Full Classes") }}</span>
                  <span class="stat-value">{{ formatNumber(summary.classes.full) }}</span>
                  <span class="stat-note">{{ $t("Check capacity") }}</span>
                </span>
              </router-link>
            </div>
            <div v-if="summary.finance" class="col-xl-3 col-sm-6">
              <router-link :to="{ name: 'payments' }" class="stat-card tone-amber">
                <span class="stat-icon"><i class="bi bi-cash-coin"></i></span>
                <span class="stat-body">
                  <span class="stat-label">{{ $t("Collected Today") }}</span>
                  <span class="stat-value">{{ formatMoney(summary.finance.today) }}</span>
                  <span class="stat-note">{{ $t("{amount} this month", { amount: formatMoney(summary.finance.this_month) }) }}</span>
                </span>
              </router-link>
            </div>
          </div>

          <!-- School structure -->
          <div class="row g-3 mb-4">
            <div class="col-xl-3 col-6">
              <div class="mini-stat">
                <span class="mini-icon tone-blue"><i class="bi bi-building"></i></span>
                <div>
                  <div class="mini-label">{{ $t("Branches") }}</div>
                  <div class="mini-value">{{ summary.branches.total }} <small>{{ $t("({n} active)", { n: summary.branches.active }) }}</small></div>
                </div>
              </div>
            </div>
            <div class="col-xl-3 col-6">
              <div class="mini-stat">
                <span class="mini-icon tone-green"><i class="bi bi-door-open"></i></span>
                <div>
                  <div class="mini-label">{{ $t("Classrooms") }}</div>
                  <div class="mini-value">{{ summary.classrooms.total }} <small>{{ $t("({n} available)", { n: summary.classrooms.available }) }}</small></div>
                </div>
              </div>
            </div>
            <div class="col-xl-3 col-6">
              <div class="mini-stat">
                <span class="mini-icon tone-cyan"><i class="bi bi-person-video3"></i></span>
                <div>
                  <div class="mini-label">{{ $t("Teachers") }}</div>
                  <div class="mini-value">{{ summary.teachers.active }} <small>{{ $t("active") }}</small></div>
                </div>
              </div>
            </div>
            <div class="col-xl-3 col-6">
              <div class="mini-stat">
                <span class="mini-icon tone-slate"><i class="bi bi-grid-3x3-gap"></i></span>
                <div>
                  <div class="mini-label">{{ $t("Room Seats") }}</div>
                  <div class="mini-value">{{ formatNumber(summary.classrooms.total_capacity) }}</div>
                </div>
              </div>
            </div>
          </div>

          <!-- Charts: the last 6 months and where students are enrolled -->
          <div v-if="summary.finance?.by_month || summary.students?.by_month" class="row g-3 mb-4">
            <div v-if="summary.finance?.by_month" class="col-xl-4 col-lg-6">
              <div class="card chart-card h-100">
                <div class="card-header">
                  <h3 class="card-title"><i class="bi bi-cash-stack me-2 text-primary"></i>{{ $t("Payments Collected") }}</h3>
                  <div class="chart-sub">{{ $t("Last 6 months") }} · {{ $t("Total") }} <strong>{{ formatMoney(sumOf(summary.finance.by_month)) }}</strong></div>
                </div>
                <div class="card-body">
                  <BarChart :items="monthItems(summary.finance.by_month)" :format="formatMoney" :format-axis="formatMoneyAxis"
                    :aria-label="$t('Payments Collected')" />
                </div>
                <div v-if="summary.finance.outstanding > 0" class="card-footer chart-foot">
                  <i class="bi bi-hourglass-split me-1"></i>
                  {{ $t("{amount} outstanding on {n} enrollment(s).", { amount: formatMoney(summary.finance.outstanding), n: summary.finance.outstanding_count }) }}
                  <router-link v-if="userStore.can('reports.financial')" :to="{ name: 'reports', query: { tab: 'balances' } }" class="ms-1">{{ $t("View balances") }}</router-link>
                </div>
              </div>
            </div>

            <div v-if="summary.students?.by_month" class="col-xl-4 col-lg-6">
              <div class="card chart-card h-100">
                <div class="card-header">
                  <h3 class="card-title"><i class="bi bi-person-plus me-2 text-primary"></i>{{ $t("New Students") }}</h3>
                  <div class="chart-sub">{{ $t("Last 6 months") }} · {{ $t("Total") }} <strong>{{ formatNumber(sumOf(summary.students.by_month)) }}</strong></div>
                </div>
                <div class="card-body">
                  <BarChart :items="monthItems(summary.students.by_month)" :format="formatNumber" :format-axis="formatNumber" integer
                    :aria-label="$t('New Students')" />
                </div>
              </div>
            </div>

            <div v-if="summary.students?.by_course" class="col-xl-4">
              <div class="card chart-card h-100">
                <div class="card-header">
                  <h3 class="card-title"><i class="bi bi-journal-bookmark me-2 text-primary"></i>{{ $t("Active Enrollments by Course") }}</h3>
                  <div class="chart-sub">{{ $t("Total") }} <strong>{{ formatNumber(sumOf(summary.students.by_course)) }}</strong></div>
                </div>
                <div class="card-body">
                  <ul v-if="summary.students.by_course.length" class="hbar-list">
                    <li v-for="c in summary.students.by_course" :key="c.id">
                      <div class="hbar-head">
                        <span class="hbar-name">{{ c.course_name }}</span>
                        <span class="hbar-value">{{ formatNumber(c.total) }}</span>
                      </div>
                      <div class="hbar-track"><div class="hbar-fill" :style="{ width: `${(c.total / courseMax) * 100}%` }"></div></div>
                    </li>
                  </ul>
                  <p v-else class="text-secondary text-center py-5 mb-0">{{ $t("No active enrollments yet.") }}</p>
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
import { computed, onMounted, ref } from "vue";
import { formatMonthShort } from "@/i18n";
import BarChart from "@/components/includes/controls/BarChart.vue";
import LoadingState from "@/components/includes/controls/LoadingState.vue";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import { apiGetDashboardSummary } from "@/functions/api/dashboard";
import { formatMoney, formatNumber } from "@/functions/format";
import { ErrorModal } from "@/functions/swal";
import { useUserStore } from "@/stores/user";

const userStore = useUserStore();
const summary = ref(null);
const loading = ref(true);

// Chart helpers: [{ month: "2026-12", total }] -> [{ label: "Dec", value }]
const monthItems = (rows) => rows.map((r) => ({ label: formatMonthShort(new Date(`${r.month}-01T00:00:00`)), value: r.total }));
const sumOf = (rows) => rows.reduce((sum, r) => sum + Number(r.total || 0), 0);
const courseMax = computed(() => Math.max(1, ...(summary.value?.students?.by_course || []).map((c) => c.total)));
// Axis: "$15", or "$1.2k" from a thousand up
const formatMoneyAxis = (v) => (v >= 1000 ? `$${+(v / 1000).toFixed(1)}k` : `$${+v.toFixed(2)}`);

onMounted(async () => {
  try {
    const { data } = await apiGetDashboardSummary();
    summary.value = data.summary;
  } catch (error) {
    if (error.response?.status !== 401) ErrorModal(error);
  } finally {
    loading.value = false;
  }
});
</script>

<style scoped>
/* Main stat cards (whole card is a link) */
.stat-card {
  display: flex;
  align-items: center;
  gap: 1rem;
  height: 100%;
  padding: 1.15rem 1.25rem;
  background: #fff;
  border: 1px solid var(--seals-border);
  border-radius: var(--seals-radius);
  box-shadow: var(--seals-shadow);
  color: inherit;
  text-decoration: none;
  transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
}

.stat-card:hover {
  transform: translateY(-2px);
  box-shadow: var(--seals-shadow-lg);
  border-color: transparent;
}

.stat-icon {
  width: 3.25rem;
  height: 3.25rem;
  flex: 0 0 3.25rem;
  border-radius: 0.85rem;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.5rem;
}

.stat-body {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.stat-label {
  font-size: 0.8rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: #64748b;
}

.stat-value {
  font-size: 1.65rem;
  font-weight: 700;
  color: #111827;
  line-height: 1.25;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.stat-value small {
  font-size: 0.95rem;
  color: #94a3b8;
  font-weight: 600;
}

.stat-note {
  font-size: 0.82rem;
  color: #64748b;
}

/* Smaller structure tiles */
.mini-stat {
  display: flex;
  align-items: center;
  gap: 0.85rem;
  height: 100%;
  padding: 0.9rem 1rem;
  background: #fff;
  border: 1px solid var(--seals-border);
  border-radius: var(--seals-radius);
}

.mini-icon {
  width: 2.6rem;
  height: 2.6rem;
  flex: 0 0 2.6rem;
  border-radius: 0.7rem;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.15rem;
}

.mini-label {
  font-size: 0.8rem;
  color: #64748b;
  font-weight: 600;
}

.mini-value {
  font-size: 1.1rem;
  font-weight: 700;
  color: #111827;
}

.mini-value small {
  font-size: 0.8rem;
  font-weight: 500;
  color: #94a3b8;
}

/* Icon colour tones */
.tone-blue .stat-icon, .mini-icon.tone-blue { background: #e8f0fc; color: #2160c4; }
.tone-green .stat-icon, .mini-icon.tone-green { background: #e7f6ee; color: #15803d; }
.tone-red .stat-icon { background: #fdecec; color: #dc2626; }
.tone-amber .stat-icon { background: #fef4e2; color: #b45309; }
.mini-icon.tone-cyan { background: #e4f6fa; color: #0e7490; }
.mini-icon.tone-slate { background: #eef1f6; color: #475569; }

/* Chart cards */
.chart-card .card-header {
  display: block;
}

.chart-card .card-title {
  float: none;
  margin: 0;
}

.chart-sub {
  margin-top: 0.2rem;
  font-size: 0.82rem;
  color: #64748b;
}

.chart-sub strong {
  color: #111827;
}

.chart-foot {
  background: #fffbeb;
  color: #92400e;
  font-size: 0.82rem;
}

/* Horizontal bars: one row per course */
.hbar-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 0.9rem;
}

.hbar-head {
  display: flex;
  justify-content: space-between;
  gap: 0.5rem;
  font-size: 0.88rem;
  margin-bottom: 0.3rem;
}

.hbar-name {
  color: #374151;
  font-weight: 600;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.hbar-value {
  font-weight: 700;
  color: #111827;
}

.hbar-track {
  height: 10px;
  border-radius: 4px;
  background: #eef1f6;
  overflow: hidden;
}

.hbar-fill {
  height: 100%;
  min-width: 4px;
  border-radius: 4px;
  background: var(--seals-primary, #2160c4);
}

@media (prefers-reduced-motion: reduce) {
  .stat-card {
    transition: none;
  }
}
</style>
