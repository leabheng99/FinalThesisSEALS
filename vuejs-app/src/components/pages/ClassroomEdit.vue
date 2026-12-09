<template>
  <main class="app-main">
    <PageHeader :title="$t('Edit Classroom')" :breadcrumbs="[
      { label: 'Classrooms', to: { name: 'classrooms' } },
      { label: classroom?.classroom_name || '...', to: { name: 'classrooms.show', params: { id } } },
      { label: 'Edit' },
    ]" />

    <div class="app-content">
      <div class="container-fluid">
        <LoadingState v-if="loading" />
        <ClassroomForm v-else-if="classroom" ref="formRef" :initial="classroom" :submitting="submitting"
          submit-label="Update Classroom" :cancel-to="{ name: 'classrooms.show', params: { id } }" @submit="save" />
      </div>
    </div>
  </main>
</template>

<script setup>
import { onMounted, ref } from "vue";
import { useRouter } from "vue-router";
import LoadingState from "@/components/includes/controls/LoadingState.vue";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import ClassroomForm from "@/components/includes/forms/ClassroomForm.vue";
import { apiReadClassroom, apiUpdateClassroom } from "@/functions/api/classroom";
import { useFormSubmit } from "@/functions/formSubmit";
import { ErrorModal } from "@/functions/swal";

const props = defineProps({ id: { type: [String, Number], required: true } });

const router = useRouter();
const formRef = ref(null);
const classroom = ref(null);
const loading = ref(true);
const { submitting, submit } = useFormSubmit(formRef);

onMounted(async () => {
  try {
    const { data } = await apiReadClassroom(props.id);
    classroom.value = data.classroom;
  } catch (error) {
    if (error.response?.status !== 401) {
      await ErrorModal(error);
      router.replace({ name: "classrooms" });
    }
  } finally {
    loading.value = false;
  }
});

function save(payload) {
  submit(
    () => apiUpdateClassroom(props.id, payload),
    () => router.push({ name: "classrooms.show", params: { id: props.id } })
  );
}
</script>
