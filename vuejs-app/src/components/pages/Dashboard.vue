<template>
  <main class="app-main">
    <PageHeader title="Dashboard" :breadcrumbs="[{ label: 'Dashboard' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <LoadingState v-if="loading" />

        <template v-else-if="summary">
          <!-- Students / classes / money (depending on the user's permissions) -->
          <div v-if="summary.students || summary.classes || summary.finance" class="row">
            <div v-if="summary.students" class="col-lg-3 col-6">
              <div class="small-box text-bg-primary">
                <div class="inner">
                  <h3>{{ formatNumber(summary.students.active) }}</h3>
                  <p>Active Students ({{ summary.students.registered_this_month }} new this month)</p>
                </div>
                <i class="small-box-icon bi bi-people" aria-hidden="true"></i>
                <router-link :to="{ name: 'students' }" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
                  Students <i class="bi bi-link-45deg"></i>
                </router-link>
              </div>
            </div>
            <div v-if="summary.classes" class="col-lg-3 col-6">
              <div class="small-box text-bg-success">
                <div class="inner">
                  <h3>{{ formatNumber(summary.classes.enrolled) }}<sup class="fs-5"> / {{ formatNumber(summary.classes.seats) }}</sup></h3>
                  <p>Seats taken in {{ summary.classes.open }} open class(es)</p>
                </div>
                <i class="small-box-icon bi bi-easel" aria-hidden="true"></i>
                <router-link :to="{ name: 'classes', query: { status: 'open' } }" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
                  Classes <i class="bi bi-link-45deg"></i>
                </router-link>
              </div>
            </div>
            <div v-if="summary.classes" class="col-lg-3 col-6">
              <div class="small-box text-bg-danger">
                <div class="inner">
                  <h3>{{ formatNumber(summary.classes.full) }}</h3>
                  <p>FULL classes</p>
                </div>
                <i class="small-box-icon bi bi-exclamation-octagon" aria-hidden="true"></i>
                <router-link :to="{ name: 'classes', query: { status: 'open' } }" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
                  Check capacity <i class="bi bi-link-45deg"></i>
                </router-link>
              </div>
            </div>
            <div v-if="summary.finance" class="col-lg-3 col-6">
              <div class="small-box text-bg-warning">
                <div class="inner">
                  <h3>{{ formatMoney(summary.finance.today) }}</h3>
                  <p>Collected today · {{ formatMoney(summary.finance.this_month) }} this month</p>
                </div>
                <i class="small-box-icon bi bi-cash-coin" aria-hidden="true"></i>
                <router-link :to="{ name: 'payments' }" class="small-box-footer link-dark link-underline-opacity-0 link-underline-opacity-50-hover">
                  Payments <i class="bi bi-link-45deg"></i>
                </router-link>
              </div>
            </div>
          </div>

          <div v-if="summary.finance && summary.finance.outstanding > 0" class="alert alert-warning d-flex align-items-center">
            <i class="bi bi-hourglass-split me-2 fs-4"></i>
            <div class="me-auto">
              <strong>{{ formatMoney(summary.finance.outstanding) }}</strong> outstanding on
              {{ summary.finance.outstanding_count }} enrollment(s).
            </div>
            <router-link v-if="userStore.can('reports.financial')" :to="{ name: 'reports', query: { tab: 'balances' } }" class="btn btn-sm btn-outline-dark">
              View balances
            </router-link>
          </div>

          <!-- School structure -->
          <div class="row">
            <div class="col-lg-3 col-6">
              <div class="info-box">
                <span class="info-box-icon text-bg-primary shadow-sm"><i class="bi bi-building"></i></span>
                <div class="info-box-content">
                  <span class="info-box-text">Branches</span>
                  <span class="info-box-number">{{ summary.branches.total }} <small class="text-secondary">({{ summary.branches.active }} active)</small></span>
                </div>
              </div>
            </div>
            <div class="col-lg-3 col-6">
              <div class="info-box">
                <span class="info-box-icon text-bg-success shadow-sm"><i class="bi bi-door-open"></i></span>
                <div class="info-box-content">
                  <span class="info-box-text">Classrooms</span>
                  <span class="info-box-number">{{ summary.classrooms.total }} <small class="text-secondary">({{ summary.classrooms.available }} available)</small></span>
                </div>
              </div>
            </div>
            <div class="col-lg-3 col-6">
              <div class="info-box">
                <span class="info-box-icon text-bg-info shadow-sm"><i class="bi bi-person-video3"></i></span>
                <div class="info-box-content">
                  <span class="info-box-text">Teachers</span>
                  <span class="info-box-number">{{ summary.teachers.active }} <small class="text-secondary">active</small></span>
                </div>
              </div>
            </div>
            <div class="col-lg-3 col-6">
              <div class="info-box">
                <span class="info-box-icon text-bg-secondary shadow-sm"><i class="bi bi-people"></i></span>
                <div class="info-box-content">
                  <span class="info-box-text">Room seats</span>
                  <span class="info-box-number">{{ formatNumber(summary.classrooms.total_capacity) }}</span>
                </div>
              </div>
            </div>
          </div>

          <div class="row">
            <!-- Today's sessions: who teaches what, where, when -->
            <div class="col-lg-8">
              <div class="card mb-4">
                <div class="card-header d-flex align-items-center">
                  <h3 class="card-title me-auto"><i class="bi bi-calendar-day me-1"></i>Today's Teaching Sessions ({{ todayLabel }})</h3>
                  <router-link :to="{ name: 'schedules' }" class="btn btn-sm btn-outline-primary">Full timetable</router-link>
                </div>
                <div class="card-body p-0">
                  <ScheduleTable :schedules="summary.today" empty-text="No teaching sessions scheduled today." />
                </div>
              </div>
            </div>
            <div class="col-lg-4">
              <div class="card mb-4">
                <div class="card-header"><h3 class="card-title">Welcome</h3></div>
                <div class="card-body">
                  <p class="mb-2">Signed in as <strong>{{ userStore.user?.name }}</strong>
                    <span class="badge text-bg-primary ms-1">{{ userStore.roleName }}</span></p>
                  <p v-if="userStore.user?.branch" class="mb-2 text-secondary">Branch: {{ userStore.user.branch.branch_name }}</p>
                  <p v-if="summary.users" class="mb-3 text-secondary">{{ summary.users.total }} user account(s), {{ summary.users.enabled }} enabled.</p>
                  <div class="d-flex flex-wrap gap-2">
                    <router-link v-if="userStore.can('students.manage')" :to="{ name: 'students.create' }" class="btn btn-outline-primary btn-sm">
                      <i class="bi bi-person-plus me-1"></i>Register Student
                    </router-link>
                    <router-link v-if="userStore.can('classes.manage')" :to="{ name: 'classes.create' }" class="btn btn-outline-success btn-sm">
                      <i class="bi bi-plus-lg me-1"></i>Add Class
                    </router-link>
                    <router-link v-if="userStore.can(['reports.students', 'reports.financial'])" :to="{ name: 'reports' }" class="btn btn-outline-secondary btn-sm">
                      <i class="bi bi-bar-chart-line me-1"></i>Reports
                    </router-link>
                  </div>
                </div>
              </div>
              <div class="card mb-4">
                <div class="card-header"><h3 class="card-title"><i class="bi bi-journal-bookmark me-1"></i>Courses</h3></div>
                <ul class="list-group list-group-flush">
                  <li v-for="c in summary.courses" :key="c.id" class="list-group-item d-flex align-items-center">
                    <router-link v-if="userStore.can('classes.view')" :to="{ name: 'classes', query: { course_id: c.id } }" class="me-auto">{{ c.course_name }}</router-link>
                    <span v-else class="me-auto">{{ c.course_name }}</span>
                    <StatusBadge v-if="c.status !== 'active'" type="course" :status="c.status" class="me-2" />
                    <span class="badge text-bg-success me-1" :title="`${c.open_classes_count} open class(es)`">{{ c.open_classes_count }} classes</span>
                    <span class="badge text-bg-primary" :title="`${c.schedules_count} active session(s)`">{{ c.schedules_count }} sessions</span>
                  </li>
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
import { onMounted, ref } from "vue";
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
const todayLabel = new Date().toLocaleDateString("en-GB", { weekday: "long" });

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
