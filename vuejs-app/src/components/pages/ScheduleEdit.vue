<template>
  <main class="app-main">
    <PageHeader :title="$t('Edit Teaching Session')"
      :breadcrumbs="[{ label: 'Teaching Schedule', to: { name: 'schedules' } }, { label: 'Edit' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <LoadingState v-if="loading" />
        <ScheduleForm v-else-if="schedule" ref="formRef" :initial="schedule" :submitting="submitting"
          submit-label="Update Session" @submit="save">
          <template #extra-actions>
            <button type="button" class="btn btn-outline-danger" :disabled="submitting || deleting" @click="remove">
              <i class="bi bi-trash me-1"></i>{{ $t("Delete") }}
            </button>
          </template>
        </ScheduleForm>
      </div>
    </div>
  </main>
</template>

<script setup>
import { t } from "@/i18n";
import { onMounted, ref } from "vue";
import { useRouter } from "vue-router";
import LoadingState from "@/components/includes/controls/LoadingState.vue";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import ScheduleForm from "@/components/includes/forms/ScheduleForm.vue";
import { apiDeleteSchedule, apiReadSchedule, apiUpdateSchedule } from "@/functions/api/schedule";
import { useFormSubmit } from "@/functions/formSubmit";
import { ConfirmModal, ErrorModal, ToastMessage } from "@/functions/swal";

const props = defineProps({ id: { type: [String, Number], required: true } });

const router = useRouter();
const formRef = ref(null);
const schedule = ref(null);
const loading = ref(true);
const deleting = ref(false);
const { submitting, submit } = useFormSubmit(formRef);

onMounted(async () => {
  try {
    const { data } = await apiReadSchedule(props.id);
    schedule.value = data.schedule;
  } catch (error) {
    if (error.response?.status !== 401) {
      await ErrorModal(error);
      router.replace({ name: "schedules" });
    }
  } finally {
    loading.value = false;
  }
});

function save(payload) {
  submit(
    () => apiUpdateSchedule(props.id, payload),
    () => router.push({ name: "schedules", query: { classroom_id: payload.classroom_id } })
  );
}

async function remove() {
  const s = schedule.value;
  const confirmed = await ConfirmModal({
    title: "Delete teaching session?",
    text: t("{p1} with {p2} ({p3} {p4}–{p5}) will be removed.", { p1: s.course?.course_name, p2: s.teacher?.full_name, p3: s.days_label, p4: s.start_time, p5: s.end_time }),
  });
  if (!confirmed) return;

  deleting.value = true;
  try {
    const { data } = await apiDeleteSchedule(props.id);
    ToastMessage("success", data.message);
    router.push({ name: "schedules" });
  } catch (error) {
    ErrorModal(error);
  } finally {
    deleting.value = false;
  }
}
</script>
