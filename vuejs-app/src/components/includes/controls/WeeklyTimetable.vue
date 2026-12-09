<template>
  <div class="timetable-scroll">
    <div class="timetable-grid">
      <div v-for="day in WEEKDAYS" :key="day.value" class="timetable-day" :class="{ 'is-today': day.value === today }">
        <div class="timetable-day-header">
          {{ $t(day.label) }}
          <span v-if="day.value === today" class="badge text-bg-primary ms-1">{{ $t("Today") }}</span>
        </div>
        <div class="timetable-day-body">
          <component :is="linkable ? 'router-link' : 'div'" v-for="s in byDay[day.value]" :key="s.id"
            :to="linkable ? { name: 'schedules.edit', params: { id: s.id } } : undefined"
            class="timetable-session" :style="{ borderLeftColor: colorFor(s.course_id) }">
            <div class="fw-semibold">{{ s.start_time }}–{{ s.end_time }}</div>
            <div class="text-truncate" :title="s.course?.course_name">{{ s.course?.course_name }}</div>
            <div class="small text-secondary text-truncate" :title="s.teacher?.full_name">
              <i class="bi bi-person"></i> {{ s.teacher?.full_name }}
            </div>
            <div class="small text-secondary text-truncate">
              <i class="bi bi-door-open"></i> {{ s.classroom?.classroom_code }}
              <template v-if="s.classroom?.branch"> · {{ s.classroom.branch.branch_code }}</template>
            </div>
          </component>
          <div v-if="byDay[day.value].length === 0" class="text-secondary small text-center py-3">—</div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from "vue";
import { WEEKDAYS } from "@/functions/status";

const props = defineProps({
  schedules: { type: Array, default: () => [] },
  // Admins can click a session to edit it
  linkable: { type: Boolean, default: false },
});

// ISO weekday: Sunday = 7
const today = ((new Date().getDay() + 6) % 7) + 1;

const byDay = computed(() => {
  const groups = Object.fromEntries(WEEKDAYS.map((d) => [d.value, []]));
  for (const s of props.schedules) {
    for (const d of s.days) groups[d]?.push(s);
  }
  for (const list of Object.values(groups)) list.sort((a, b) => a.start_time.localeCompare(b.start_time));
  return groups;
});

// Stable colour per course so the same programme looks the same everywhere
const PALETTE = ["#0d6efd", "#198754", "#dc3545", "#fd7e14", "#6f42c1", "#20c997", "#d63384"];
function colorFor(courseId) {
  return PALETTE[(courseId || 0) % PALETTE.length];
}
</script>

<style scoped>
.timetable-scroll {
  overflow-x: auto;
}

.timetable-grid {
  display: grid;
  grid-template-columns: repeat(7, minmax(150px, 1fr));
  gap: 0.5rem;
  min-width: 1100px;
}

.timetable-day {
  border: 1px solid var(--bs-border-color);
  border-radius: 0.375rem;
  background: var(--bs-body-bg);
}

.timetable-day.is-today {
  border-color: var(--bs-primary);
}

.timetable-day-header {
  padding: 0.5rem;
  font-weight: 600;
  text-align: center;
  border-bottom: 1px solid var(--bs-border-color);
  background: var(--bs-tertiary-bg);
  border-radius: 0.375rem 0.375rem 0 0;
}

.timetable-day-body {
  padding: 0.5rem;
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.timetable-session {
  display: block;
  padding: 0.4rem 0.5rem;
  border: 1px solid var(--bs-border-color);
  border-left-width: 4px;
  border-radius: 0.25rem;
  color: inherit;
  text-decoration: none;
  font-size: 0.875rem;
  background: var(--bs-body-bg);
}

a.timetable-session:hover {
  background: var(--bs-tertiary-bg);
}
</style>
