<template>
  <main class="app-main">
    <PageHeader :title="$t('Edit Student')" :breadcrumbs="[
      { label: 'Students', to: { name: 'students' } },
      { label: student?.full_name || '...', to: { name: 'students.show', params: { id } } },
      { label: 'Edit' },
    ]" />
    <div class="app-content">
      <div class="container-fluid">
        <LoadingState v-if="loading" />
        <StudentForm v-else-if="student" ref="formRef" :initial="student" :submitting="submitting" submit-label="Update Student"
          :cancel-to="{ name: 'students.show', params: { id } }" @submit="save" />
      </div>
    </div>
  </main>
</template>

<script setup>
import { onMounted, ref } from "vue";
import { useRouter } from "vue-router";
import LoadingState from "@/components/includes/controls/LoadingState.vue";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import StudentForm from "@/components/includes/forms/StudentForm.vue";
import { apiReadStudent, apiUpdateStudent } from "@/functions/api/student";
import { applyValidationErrors } from "@/functions/status";
import { ConfirmModal, ErrorModal, ToastMessage } from "@/functions/swal";

const props = defineProps({ id: { type: [String, Number], required: true } });
const router = useRouter();
const formRef = ref(null);
const student = ref(null);
const loading = ref(true);
const submitting = ref(false);

onMounted(async () => {
  try {
    const { data } = await apiReadStudent(props.id);
    student.value = data.student;
  } catch (error) {
    if (error.response?.status !== 401) {
      await ErrorModal(error);
      router.replace({ name: "students" });
    }
  } finally {
    loading.value = false;
  }
});

async function save(payload, confirmDuplicate = false) {
  if (submitting.value) return;
  submitting.value = true;
  try {
    const { data } = await apiUpdateStudent(props.id, confirmDuplicate ? { ...payload, confirm_duplicate: true } : payload);
    ToastMessage("success", data.message);
    router.push({ name: "students.show", params: { id: props.id } });
  } catch (error) {
    const body = error.response?.data;
    if (error.response?.status === 422 && body?.errors?.duplicate) {
      submitting.value = false;
      const ok = await ConfirmModal({ title: "Possible duplicate", text: body.errors.full_name?.[0], confirmButtonText: "Save anyway", danger: false });
      if (ok) await save(payload, true);
      return;
    }
    const matched = error.response?.status === 422 && formRef.value && applyValidationErrors(formRef.value.errors, body);
    if (!matched) ErrorModal(error);
  } finally {
    submitting.value = false;
  }
}
</script>
