<template>
  <main class="app-main">
    <PageHeader :title="$t('Add Branch')" :breadcrumbs="[{ label: 'Branches', to: { name: 'branches' } }, { label: 'Create' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <BranchForm ref="formRef" :submitting="submitting" submit-label="Create Branch" @submit="save" />
      </div>
    </div>
  </main>
</template>

<script setup>
import { ref } from "vue";
import { useRouter } from "vue-router";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import BranchForm from "@/components/includes/forms/BranchForm.vue";
import { apiCreateBranch } from "@/functions/api/branch";
import { useFormSubmit } from "@/functions/formSubmit";

const router = useRouter();
const formRef = ref(null);
const { submitting, submit } = useFormSubmit(formRef);

function save(payload) {
  submit(
    () => apiCreateBranch(payload),
    (data) => router.push({ name: "branches.show", params: { id: data.branch.id } })
  );
}
</script>
