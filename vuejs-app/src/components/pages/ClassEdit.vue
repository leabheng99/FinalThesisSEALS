<template>
  <main class="app-main">
    <PageHeader title="Edit Class" :breadcrumbs="[
      { label: 'Classes', to: { name: 'classes' } },
      { label: schoolClass?.class_name || '...', to: { name: 'classes.show', params: { id } } },
      { label: 'Edit' },
    ]" />
    <div class="app-content">
      <div class="container-fluid">
        <LoadingState v-if="loading" />
        <template v-else-if="schoolClass">
          <div v-if="schoolClass.enrolled_count > 0" class="alert alert-info">
            <i class="bi bi-info-circle me-1"></i>{{ schoolClass.enrolled_count }} student(s) are enrolled: the branch and course
            can no longer change, and the capacity cannot go below {{ schoolClass.enrolled_count }}.
          </div>
          <ClassForm ref="formRef" :initial="schoolClass" :submitting="submitting" submit-label="Update Class"
            :cancel-to="{ name: 'classes.show', params: { id } }" @submit="save" />
        </template>
      </div>
    </div>
  </main>
</template>

<script setup>
import { onMounted, ref } from "vue";
import { useRouter } from "vue-router";
import LoadingState from "@/components/includes/controls/LoadingState.vue";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import ClassForm from "@/components/includes/forms/ClassForm.vue";
import { apiReadClass, apiUpdateClass } from "@/functions/api/schoolClass";
import { useFormSubmit } from "@/functions/formSubmit";
import { ErrorModal } from "@/functions/swal";

const props = defineProps({ id: { type: [String, Number], required: true } });
const router = useRouter();
const formRef = ref(null);
const schoolClass = ref(null);
const loading = ref(true);
const { submitting, submit } = useFormSubmit(formRef);

onMounted(async () => {
  try {
    const { data } = await apiReadClass(props.id);
    schoolClass.value = data.class;
  } catch (error) {
    if (error.response?.status !== 401) {
      await ErrorModal(error);
      router.replace({ name: "classes" });
    }
  } finally {
    loading.value = false;
  }
});

function save(payload) {
  submit(
    () => apiUpdateClass(props.id, payload),
    () => router.push({ name: "classes.show", params: { id: props.id } })
  );
}
</script>
