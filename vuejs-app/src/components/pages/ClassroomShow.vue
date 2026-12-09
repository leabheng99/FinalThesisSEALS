<template>
  <main class="app-main">
    <PageHeader :title="$t('Classroom Details')"
      :breadcrumbs="[{ label: 'Classrooms', to: { name: 'classrooms' } }, { label: classroom?.classroom_name || '...' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <LoadingState v-if="loading" />

        <div v-else-if="classroom" class="row">
          <div class="col-lg-8">
            <div class="card card-primary card-outline mb-4">
              <div class="card-header d-flex align-items-center">
                <h3 class="card-title me-auto">
                  <i class="bi bi-door-open me-1"></i>{{ classroom.classroom_name }}
                  <small class="text-secondary">({{ classroom.classroom_code }})</small>
                </h3>
                <StatusBadge type="classroom" :status="classroom.status" />
              </div>
              <div class="card-body p-0">
                <table class="table detail-table mb-0">
                  <tbody>
                    <tr><th>{{ $t("Classroom Code") }}</th><td>{{ classroom.classroom_code }}</td></tr>
                    <tr><th>{{ $t("Classroom Name") }}</th><td>{{ classroom.classroom_name }}</td></tr>
                    <tr>
                      <th>{{ $t("Branch") }}</th>
                      <td>
                        <template v-if="classroom.branch">
                          <router-link :to="{ name: 'branches.show', params: { id: classroom.branch.id } }">
                            {{ classroom.branch.branch_code }} - {{ classroom.branch.branch_name }}
                          </router-link>
                          <StatusBadge class="ms-1" type="branch" :status="classroom.branch.status" />
                        </template>
                      </td>
                    </tr>
                    <tr><th>{{ $t("Building") }}</th><td>{{ classroom.building || "-" }}</td></tr>
                    <tr><th>{{ $t("Floor") }}</th><td>{{ classroom.floor || "-" }}</td></tr>
                    <tr><th>{{ $t("Capacity") }}</th><td>{{ $t("{n} seats", { n: classroom.capacity }) }}</td></tr>
                    <tr><th>{{ $t("Current Students") }}</th><td>{{ classroom.current_occupancy ?? 0 }} <span class="small text-secondary">{{ $t("(largest open class)") }}</span></td></tr>
                    <tr><th>{{ $t("Description") }}</th><td style="white-space: pre-line">{{ classroom.description || "-" }}</td></tr>
                    <tr><th>{{ $t("Created") }}</th><td>{{ formatDateTime(classroom.created_at) }}</td></tr>
                    <tr><th>{{ $t("Updated") }}</th><td>{{ formatDateTime(classroom.updated_at) }}</td></tr>
                  </tbody>
                </table>
              </div>
              <div class="card-footer d-flex flex-wrap gap-2">
                <router-link :to="{ name: 'classrooms' }" class="btn btn-outline-secondary me-auto">
                  <i class="bi bi-arrow-left me-1"></i>{{ $t("Back") }}
                </router-link>
                <template v-if="userStore.can('classrooms.manage')">
                  <router-link :to="{ name: 'classrooms.edit', params: { id } }" class="btn btn-secondary">
                    <i class="bi bi-pencil me-1"></i>{{ $t("Edit") }}
                  </router-link>
                  <button type="button" class="btn btn-danger" :disabled="busy" @click="removeClassroom">
                    <i class="bi bi-trash me-1"></i>{{ $t("Delete") }}
                  </button>
                </template>
              </div>
            </div>
          </div>

          <div class="col-lg-4">
            <!-- Availability -->
            <div class="small-box" :class="classroom.is_available ? 'text-bg-success' : 'text-bg-secondary'">
              <div class="inner">
                <h3>{{ classroom.capacity }}</h3>
                <p>{{ $t(classroom.is_available ? "Available" : "Not available") }}</p>
              </div>
              <i class="small-box-icon bi" :class="classroom.is_available ? 'bi-check2-circle' : 'bi-x-circle'" aria-hidden="true"></i>
              <span class="small-box-footer">{{ availabilityReason }}</span>
            </div>

            <!-- Quick status change (administrators) -->
            <div v-if="userStore.can('classrooms.manage')" class="card mb-4">
              <div class="card-header">
                <h3 class="card-title">{{ $t("Change Status") }}</h3>
              </div>
              <div class="card-body">
                <div class="input-group">
                  <select v-model="newStatus" class="form-select" :disabled="busy" :aria-label="$t('New status')">
                    <option v-for="s in CLASSROOM_STATUSES" :key="s.value" :value="s.value">{{ $t(s.label) }}</option>
                  </select>
                  <button type="button" class="btn btn-primary" :disabled="busy || newStatus === classroom.status"
                    @click="changeStatus">
                    <span v-if="busy" class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                    <template v-else>{{ $t("Update") }}</template>
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Who teaches in this room, and when -->
        <template v-if="!loading && classroom">
          <div v-if="userStore.can('classes.view')" class="card mb-4">
            <div class="card-header d-flex flex-wrap gap-2 align-items-center">
              <h3 class="card-title me-auto"><i class="bi bi-easel me-1"></i>{{ $t("Classes in this room") }}</h3>
              <router-link v-if="userStore.can('classes.manage')"
                :to="{ name: 'classes.create', query: { branch_id: classroom.branch_id, classroom_id: classroom.id } }" class="btn btn-sm btn-success">
                <i class="bi bi-plus-lg me-1"></i>{{ $t("Add Class") }}
              </router-link>
            </div>
            <div class="card-body table-responsive p-0">
              <table class="table table-sm table-hover mb-0">
                <thead><tr><th>{{ $t("Class") }}</th><th>{{ $t("Course") }}</th><th>{{ $t("Teacher") }}</th><th>{{ $t("Days / Time") }}</th><th>{{ $t("Students") }}</th><th class="text-center">{{ $t("Status") }}</th></tr></thead>
                <tbody>
                  <tr v-for="c in classroom.classes || []" :key="c.id">
                    <td><router-link :to="{ name: 'classes.show', params: { id: c.id } }">{{ c.class_name }}</router-link></td>
                    <td>{{ c.course?.course_name }}</td>
                    <td>{{ $t(c.teacher?.full_name || "-") }}</td>
                    <td>{{ daysLabel(c.days) }} {{ c.study_time || "" }}</td>
                    <td style="min-width: 140px"><CapacityBar :enrolled="c.enrolled_count" :capacity="Math.min(c.capacity, classroom.capacity)" /></td>
                    <td class="text-center"><StatusBadge type="class" :status="c.status" /></td>
                  </tr>
                  <tr v-if="!(classroom.classes || []).length"><td colspan="6" class="text-center text-secondary py-3">{{ $t("No open class uses this room.") }}</td></tr>
                </tbody>
              </table>
            </div>
          </div>

          <div class="card mb-4">
            <div class="card-header d-flex flex-wrap gap-2 align-items-center">
              <h3 class="card-title me-auto">
                <i class="bi bi-calendar-week me-1"></i>{{ $t("Teachers & Teaching Hours") }}
                <small class="text-secondary">{{ $t("({n} active session(s))", { n: classroom.schedules_count }) }}</small>
              </h3>
              <router-link :to="{ name: 'schedules', query: { classroom_id: classroom.id } }" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-calendar3 me-1"></i>{{ $t("Open in Teaching Schedule") }}
              </router-link>
              <router-link v-if="userStore.can('schedules.manage')"
                :to="{ name: 'schedules.create', query: { classroom_id: classroom.id } }" class="btn btn-sm btn-success">
                <i class="bi bi-plus-lg me-1"></i>{{ $t("Add Session") }}
              </router-link>
            </div>
            <div class="card-body p-0">
              <ScheduleTable :schedules="classroom.schedules" :hide="['classroom']"
                empty-text="No teacher is scheduled in this classroom yet." />
            </div>
          </div>

          <div v-if="activeSessions.length" class="card mb-4">
            <div class="card-header"><h3 class="card-title">{{ $t("Weekly Timetable") }} — {{ classroom.classroom_code }}</h3></div>
            <div class="card-body">
              <WeeklyTimetable :schedules="activeSessions" :linkable="userStore.can('schedules.manage')" />
            </div>
          </div>
        </template>
      </div>
    </div>
  </main>
</template>

<script setup>
import { t } from "@/i18n";
import { computed, onMounted, ref, watch } from "vue";
import { useRouter } from "vue-router";
import CapacityBar from "@/components/includes/controls/CapacityBar.vue";
import LoadingState from "@/components/includes/controls/LoadingState.vue";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import ScheduleTable from "@/components/includes/controls/ScheduleTable.vue";
import StatusBadge from "@/components/includes/controls/StatusBadge.vue";
import WeeklyTimetable from "@/components/includes/controls/WeeklyTimetable.vue";
import { apiDeleteClassroom, apiReadClassroom, apiUpdateClassroomStatus } from "@/functions/api/classroom";
import { daysLabel, formatDateTime } from "@/functions/format";
import { CLASSROOM_STATUSES, getStatusMeta } from "@/functions/status";
import { ConfirmModal, ErrorModal, ToastMessage } from "@/functions/swal";
import { useUserStore } from "@/stores/user";

const props = defineProps({ id: { type: [String, Number], required: true } });

const router = useRouter();
const userStore = useUserStore();
const classroom = ref(null);
const newStatus = ref("");
const loading = ref(true);
const busy = ref(false);

const activeSessions = computed(() => classroom.value?.schedules?.filter((s) => s.status === "active") ?? []);

const availabilityReason = computed(() => {
  const c = classroom.value;
  if (!c) return "";
  if (c.is_available) return "Ready to be used";
  if (c.status !== "available") return `Classroom is ${getStatusMeta("classroom", c.status).label.toLowerCase()}`;
  return "Branch is inactive";
});

async function fetchClassroom() {
  loading.value = true;
  try {
    const { data } = await apiReadClassroom(props.id);
    classroom.value = data.classroom;
    newStatus.value = data.classroom.status;
  } catch (error) {
    if (error.response?.status !== 401) {
      await ErrorModal(error);
      router.replace({ name: "classrooms" });
    }
  } finally {
    loading.value = false;
  }
}

onMounted(fetchClassroom);
watch(() => props.id, fetchClassroom);

async function changeStatus() {
  if (busy.value) return;
  busy.value = true;
  try {
    const { data } = await apiUpdateClassroomStatus(props.id, newStatus.value);
    // The status response has no schedules: merge so the teaching schedule card keeps its data
    classroom.value = { ...classroom.value, ...data.classroom };
    newStatus.value = data.classroom.status;
    ToastMessage("success", data.message);
  } catch (error) {
    ErrorModal(error);
  } finally {
    busy.value = false;
  }
}

async function removeClassroom() {
  const confirmed = await ConfirmModal({
    title: "Delete classroom?",
    text: t("Are you sure you want to delete \"{name}\"? This action cannot be undone.", { name: classroom.value.classroom_name }),
  });
  if (!confirmed) return;

  busy.value = true;
  try {
    const { data } = await apiDeleteClassroom(props.id);
    ToastMessage("success", data.message);
    router.push({ name: "classrooms" });
  } catch (error) {
    ErrorModal(error);
  } finally {
    busy.value = false;
  }
}
</script>
