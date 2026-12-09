<template>
  <main class="app-main">
    <PageHeader :title="$t('Dashboard')" :breadcrumbs="[{ label: 'Dashboard' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <LoadingState v-if="loading" />

        <template v-else-if="summary">
          <!-- Greeting + the most used actions -->
          <section class="hero mb-4">
            <div class="hero-text">
              <h2 class="hero-title">{{ greeting }}, {{ userStore.user?.name }}</h2>
              <p class="hero-sub mb-0">
                <span class="badge hero-badge me-1">{{ $t(userStore.roleName) }}</span>
                <template v-if="userStore.user?.branch"><i class="bi bi-building ms-1 me-1"></i>{{ userStore.user.branch.branch_name }}</template>
                <template v-if="summary.users"><span class="mx-2 opacity-50">|</span>{{ $t("{a} of {b} user account(s) enabled", { a: summary.users.enabled, b: summary.users.total }) }}</template>
              </p>
            </div>
            <div class="hero-actions">
              <router-link v-if="userStore.can('students.manage')" :to="{ name: 'students.create' }" class="btn btn-light">
                <i class="bi bi-person-plus me-1"></i>{{ $t("Register Student") }}
              </router-link>
              <router-link v-if="userStore.can('classes.manage')" :to="{ name: 'classes.create' }" class="btn btn-outline-light">
                <i class="bi bi-plus-lg me-1"></i>{{ $t("Add Class") }}
              </router-link>
              <router-link v-if="userStore.can('payments.view')" :to="{ name: 'payments' }" class="btn btn-outline-light">
                <i class="bi bi-cash-coin me-1"></i>{{ $t("Payments") }}
              </router-link>
              <router-link v-if="userStore.can(['reports.students', 'reports.financial'])" :to="{ name: 'reports' }" class="btn btn-outline-light">
                <i class="bi bi-bar-chart-line me-1"></i>{{ $t("Reports") }}
              </router-link>
            </div>
          </section>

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

          <div v-if="summary.finance && summary.finance.outstanding > 0" class="alert alert-warning d-flex flex-wrap align-items-center gap-2 mb-4">
            <i class="bi bi-hourglass-split fs-4"></i>
            <div class="me-auto">
              {{ $t("{amount} outstanding on {n} enrollment(s).", { amount: formatMoney(summary.finance.outstanding), n: summary.finance.outstanding_count }) }}
            </div>
            <router-link v-if="userStore.can('reports.financial')" :to="{ name: 'reports', query: { tab: 'balances' } }" class="btn btn-sm btn-warning">
              {{ $t("View balances") }} <i class="bi bi-arrow-right ms-1"></i>
            </router-link>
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

          <div class="row">
            <!-- Today's sessions: who teaches what, where, when -->
            <div class="col-lg-8">
              <div class="card mb-4">
                <div class="card-header d-flex flex-wrap align-items-center gap-2">
                  <h3 class="card-title me-auto"><i class="bi bi-calendar-day me-2 text-primary"></i>{{ $t("Today's Teaching Sessions") }} <span class="text-secondary fw-normal">· {{ todayLabel }}</span></h3>
                  <router-link :to="{ name: 'schedules' }" class="btn btn-sm btn-outline-primary">{{ $t("Full timetable") }} <i class="bi bi-arrow-right ms-1"></i></router-link>
                </div>
                <div class="card-body p-0">
                  <ScheduleTable :schedules="summary.today" empty-text="No teaching sessions scheduled today." />
                </div>
              </div>
            </div>
            <div class="col-lg-4">
              <div class="card mb-4">
                <div class="card-header"><h3 class="card-title"><i class="bi bi-journal-bookmark me-2 text-primary"></i>{{ $t("Courses") }}</h3></div>
                <ul class="list-group list-group-flush">
                  <li v-for="c in summary.courses" :key="c.id" class="list-group-item d-flex align-items-center gap-1 py-3">
                    <router-link v-if="userStore.can('classes.view')" :to="{ name: 'classes', query: { course_id: c.id } }" class="me-auto fw-semibold text-decoration-none">{{ c.course_name }}</router-link>
                    <span v-else class="me-auto fw-semibold">{{ c.course_name }}</span>
                    <StatusBadge v-if="c.status !== 'active'" type="course" :status="c.status" class="me-1" />
                    <span class="badge text-bg-success" :title="$t('{n} open class(es)', { n: c.open_classes_count })">{{ $t("{n} classes", { n: c.open_classes_count }) }}</span>
                    <span class="badge text-bg-primary" :title="$t('{n} active session(s)', { n: c.schedules_count })">{{ $t("{n} sessions", { n: c.schedules_count }) }}</span>
                  </li>
                  <li v-if="!summary.courses?.length" class="list-group-item text-secondary text-center py-4">{{ $t("No courses yet.") }}</li>
                </ul>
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
import { formatWeekday, t } from "@/i18n";
import LoadingState from "@/components/includes/controls/LoadingState.vue";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import ScheduleTable from "@/components/includes/controls/ScheduleTable.vue";
import StatusBadge from "@/components/includes/controls/StatusBadge.vue";
import { apiGetDashboardSummary } from "@/functions/api/dashboard";
import { formatMoney, formatNumber } from "@/functions/format";
import { ErrorModal } from "@/functions/swal";
import { useUserStore } from "@/stores/user";

const userStore = useUserStore();
const summary = ref(null);
const loading = ref(true);
const todayLabel = computed(() => formatWeekday());

const hour = new Date().getHours();
const greeting = computed(() => t(hour < 12 ? "Good morning" : hour < 18 ? "Good afternoon" : "Good evening"));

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
/* Greeting banner */
.hero {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 1.5rem 1.75rem;
  border-radius: var(--seals-radius);
  color: #fff;
  background:
    radial-gradient(circle at 90% -20%, rgba(255, 255, 255, 0.18), transparent 45%),
    linear-gradient(120deg, #2160c4 0%, #163f86 60%, #0d2147 100%);
  box-shadow: 0 10px 30px rgba(33, 96, 196, 0.25);
}

.hero-title {
  font-size: 1.45rem;
  font-weight: 700;
  margin-bottom: 0.35rem;
}

.hero-sub {
  color: rgba(255, 255, 255, 0.85);
  font-size: 0.92rem;
}

.hero-badge {
  background: rgba(255, 255, 255, 0.18);
  color: #fff;
}

.hero-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.hero-actions .btn-light {
  color: var(--seals-primary);
}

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

@media (prefers-reduced-motion: reduce) {
  .stat-card {
    transition: none;
  }
}
</style>
