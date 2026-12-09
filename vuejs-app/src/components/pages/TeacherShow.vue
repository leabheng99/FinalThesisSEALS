<template>
  <main class="app-main">
    <PageHeader :title="$t('Teacher Details')"
      :breadcrumbs="[{ label: 'Teachers', to: { name: 'teachers' } }, { label: teacher?.full_name || '...' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <LoadingState v-if="loading" />

        <template v-else-if="teacher">
          <div class="row">
            <div class="col-lg-4">
              <div class="card card-primary card-outline mb-4">
                <div class="card-header d-flex align-items-center">
                  <h3 class="card-title me-auto"><i class="bi bi-person-badge me-1"></i>{{ teacher.full_name }}</h3>
                  <StatusBadge type="teacher" :status="teacher.status" />
                </div>
                <div class="card-body p-0">
                  <table class="table detail-table mb-0">
                    <tbody>
                      <tr><th>{{ $t("Teacher Code") }}</th><td>{{ teacher.teacher_code }}</td></tr>
                      <tr><th>{{ $t("Gender") }}</th><td>{{ genderLabel }}</td></tr>
                      <tr><th>{{ $t("Phone") }}</th><td>{{ teacher.phone }}</td></tr>
                      <tr><th>{{ $t("Email") }}</th><td>{{ teacher.email || "-" }}</td></tr>
                      <tr><th>{{ $t("Address") }}</th><td>{{ teacher.address || "-" }}</td></tr>
                      <tr><th>{{ $t("Note") }}</th><td style="white-space: pre-line">{{ teacher.note || "-" }}</td></tr>
                      <tr><th>{{ $t("Active Sessions") }}</th><td>{{ teacher.schedules_count }}</td></tr>
                      <tr><th>{{ $t("Teaching Hours / Week") }}</th><td>{{ weeklyHours }}</td></tr>
                    </tbody>
                  </table>
                </div>
                <div class="card-footer d-flex flex-wrap gap-2">
                  <router-link :to="{ name: 'teachers' }" class="btn btn-outline-secondary me-auto">
                    <i class="bi bi-arrow-left me-1"></i>{{ $t("Back") }}
                  </router-link>
                  <button v-if="userStore.can('teachers.manage')" type="button" class="btn btn-secondary" @click="formModal.open(teacher)">
                    <i class="bi bi-pencil me-1"></i>{{ $t("Edit") }}
                  </button>
                </div>
              </div>
            </div>

            <div class="col-lg-8">
              <div class="card mb-4">
                <div class="card-header d-flex align-items-center">
                  <h3 class="card-title me-auto">{{ $t("Teaching Sessions") }}</h3>
                  <router-link v-if="userStore.can('schedules.manage') && teacher.status === 'active'"
                    :to="{ name: 'schedules.create', query: { teacher_id: teacher.id } }" class="btn btn-sm btn-success">
                    <i class="bi bi-plus-lg me-1"></i>{{ $t("Add Session") }}
                  </router-link>
                </div>
                <div class="card-body p-0">
                  <ScheduleTable :schedules="teacher.schedules" :hide="['teacher']"
                    empty-text="This teacher has no teaching sessions yet." />
                </div>
              </div>
            </div>
          </div>

          <div class="card mb-4">
            <div class="card-header"><h3 class="card-title">{{ $t("Weekly Timetable") }}</h3></div>
            <div class="card-body">
              <WeeklyTimetable :schedules="activeSessions" :linkable="userStore.can('schedules.manage')" />
            </div>
          </div>
        </template>
      </div>
    </div>

    <TeacherFormModal ref="formModal" @saved="fetchTeacher(false)" />
  </main>
</template>

<script setup>
import { computed, onMounted, ref, watch } from "vue";
import { useRouter } from "vue-router";
import LoadingState from "@/components/includes/controls/LoadingState.vue";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import ScheduleTable from "@/components/includes/controls/ScheduleTable.vue";
import StatusBadge from "@/components/includes/controls/StatusBadge.vue";
import WeeklyTimetable from "@/components/includes/controls/WeeklyTimetable.vue";
import TeacherFormModal from "@/components/includes/modals/TeacherFormModal.vue";
import { apiReadTeacher } from "@/functions/api/teacher";
import { GENDERS } from "@/functions/status";
import { sessionMinutes } from "@/functions/format";
import { ErrorModal } from "@/functions/swal";
import { useUserStore } from "@/stores/user";

const props = defineProps({ id: { type: [String, Number], required: true } });

const router = useRouter();
const userStore = useUserStore();
const teacher = ref(null);
const loading = ref(true);
const formModal = ref(null);

const genderLabel = computed(() => GENDERS.find((g) => g.value === teacher.value?.gender)?.label || "-");
const activeSessions = computed(() => teacher.value?.schedules.filter((s) => s.status === "active") ?? []);

// Sum of (session length × number of days) for active sessions
const weeklyHours = computed(() => {
  const minutes = activeSessions.value.reduce((sum, s) => sum + sessionMinutes(s) * s.days.length, 0);
  return `${Math.floor(minutes / 60)}h ${String(minutes % 60).padStart(2, "0")}m`;
});

async function fetchTeacher(showSpinner = true) {
  if (showSpinner) loading.value = true;
  try {
    const { data } = await apiReadTeacher(props.id);
    teacher.value = data.teacher;
  } catch (error) {
    if (error.response?.status !== 401) {
      await ErrorModal(error);
      router.replace({ name: "teachers" });
    }
  } finally {
    loading.value = false;
  }
}

onMounted(() => fetchTeacher());
watch(() => props.id, () => fetchTeacher());
</script>
