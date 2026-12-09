<template>
  <main class="app-main">
    <PageHeader :title="$t('Add Teaching Session')"
      :breadcrumbs="[{ label: 'Teaching Schedule', to: { name: 'schedules' } }, { label: 'Create' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <ScheduleForm ref="formRef" :initial="initial" :submitting="submitting" submit-label="Create Session" @submit="save" />
      </div>
    </div>
  </main>
</template>

<script setup>
import { ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import ScheduleForm from "@/components/includes/forms/ScheduleForm.vue";
import { apiCreateSchedule } from "@/functions/api/schedule";
import { useFormSubmit } from "@/functions/formSubmit";

const route = useRoute();
const router = useRouter();
const formRef = ref(null);
const { submitting, submit } = useFormSubmit(formRef);

// Pre-fill from links such as /schedules/create?classroom_id=3 or ?teacher_id=5
const initial = Object.fromEntries(
  ["course_id", "teacher_id", "classroom_id"]
    .filter((k) => /^\d+$/.test(route.query[k] || ""))
    .map((k) => [k, Number(route.query[k])])
);

function save(payload) {
  submit(
    () => apiCreateSchedule(payload),
    () => router.push({ name: "schedules", query: { classroom_id: payload.classroom_id } })
  );
}
</script>
