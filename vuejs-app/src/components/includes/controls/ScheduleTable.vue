<template>
  <div class="table-responsive">
    <table class="table table-hover table-data mb-0">
      <thead>
        <tr>
          <th>{{ $t("Days") }}</th>
          <th>{{ $t("Time") }}</th>
          <th v-if="!hide.includes('course')">{{ $t("Course") }}</th>
          <th v-if="!hide.includes('teacher')">{{ $t("Teacher") }}</th>
          <th v-if="!hide.includes('classroom')">{{ $t("Classroom") }}</th>
          <th class="text-center">{{ $t("Status") }}</th>
          <th v-if="userStore.can('schedules.manage')" class="text-center">{{ $t("Edit") }}</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="s in schedules" :key="s.id" :class="{ 'text-secondary': s.status !== 'active' }">
          <td class="text-nowrap">{{ s.days_label }}</td>
          <td class="text-nowrap fw-semibold">{{ s.start_time }}–{{ s.end_time }}</td>
          <td v-if="!hide.includes('course')">{{ s.course?.course_name }}</td>
          <td v-if="!hide.includes('teacher')">
            <router-link v-if="s.teacher" :to="{ name: 'teachers.show', params: { id: s.teacher.id } }">{{ s.teacher.full_name }}</router-link>
          </td>
          <td v-if="!hide.includes('classroom')">
            <router-link v-if="s.classroom" :to="{ name: 'classrooms.show', params: { id: s.classroom.id } }">
              {{ s.classroom.classroom_code }}
            </router-link>
            <small v-if="s.classroom?.branch" class="text-secondary d-block">{{ s.classroom.branch.branch_name }}</small>
          </td>
          <td class="text-center"><StatusBadge type="schedule" :status="s.status" /></td>
          <td v-if="userStore.can('schedules.manage')" class="text-center">
            <router-link :to="{ name: 'schedules.edit', params: { id: s.id } }" class="btn btn-sm btn-outline-secondary" :title="$t('Edit session')">
              <i class="bi bi-pencil"></i>
            </router-link>
          </td>
        </tr>
        <tr v-if="schedules.length === 0">
          <td colspan="7" class="text-center text-secondary py-4">
            <i class="bi bi-calendar-x fs-2 d-block mb-1"></i>{{ $t(emptyText) }}
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script setup>
import StatusBadge from "@/components/includes/controls/StatusBadge.vue";
import { useUserStore } from "@/stores/user";

defineProps({
  schedules: { type: Array, default: () => [] },
  // Columns to hide when the context already implies them: 'course' | 'teacher' | 'classroom'
  hide: { type: Array, default: () => [] },
  emptyText: { type: String, default: "No teaching sessions yet." },
});

const userStore = useUserStore();
</script>
