<template>
  <main class="app-main">
    <PageHeader :title="$t('Add Class')" :breadcrumbs="[{ label: 'Classes', to: { name: 'classes' } }, { label: 'Create' }]" />
    <div class="app-content">
      <div class="container-fluid">
        <ClassForm ref="formRef" :initial="initial" :submitting="submitting" submit-label="Create Class" @submit="save" />
      </div>
    </div>
  </main>
</template>

<script setup>
import { ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import ClassForm from "@/components/includes/forms/ClassForm.vue";
import { apiCreateClass } from "@/functions/api/schoolClass";
import { useFormSubmit } from "@/functions/formSubmit";

const route = useRoute();
const router = useRouter();
const formRef = ref(null);
const { submitting, submit } = useFormSubmit(formRef);

// Pre-fill from links such as ?branch_id=1&classroom_id=3
const initial = Object.fromEntries(
  ["branch_id", "course_id", "classroom_id"].filter((k) => /^\d+$/.test(route.query[k] || "")).map((k) => [k, Number(route.query[k])])
);

function save(payload) {
  submit(
    () => apiCreateClass(payload),
    (data) => router.push({ name: "classes.show", params: { id: data.class.id } })
  );
}
</script>
