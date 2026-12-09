<template>
  <main class="app-main">
    <PageHeader :title="$t('Add Classroom')"
      :breadcrumbs="[{ label: 'Classrooms', to: { name: 'classrooms' } }, { label: 'Create' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <ClassroomForm ref="formRef" :initial="initial" :submitting="submitting" submit-label="Create Classroom"
          @submit="save" />
      </div>
    </div>
  </main>
</template>

<script setup>
import { ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import ClassroomForm from "@/components/includes/forms/ClassroomForm.vue";
import { apiCreateClassroom } from "@/functions/api/classroom";
import { useFormSubmit } from "@/functions/formSubmit";

const route = useRoute();
const router = useRouter();
const formRef = ref(null);
const { submitting, submit } = useFormSubmit(formRef);

// Pre-select the branch when coming from a branch detail page (?branch_id=)
const initial = /^\d+$/.test(route.query.branch_id || "") ? { branch_id: Number(route.query.branch_id) } : {};

function save(payload) {
  submit(
    () => apiCreateClassroom(payload),
    (data) => router.push({ name: "classrooms.show", params: { id: data.classroom.id } })
  );
}
</script>
