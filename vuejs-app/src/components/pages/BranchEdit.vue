<template>
  <main class="app-main">
    <PageHeader :title="$t('Edit Branch')" :breadcrumbs="[
      { label: 'Branches', to: { name: 'branches' } },
      { label: branch?.branch_name || '...', to: { name: 'branches.show', params: { id } } },
      { label: 'Edit' },
    ]" />

    <div class="app-content">
      <div class="container-fluid">
        <LoadingState v-if="loading" />
        <BranchForm v-else-if="branch" ref="formRef" :initial="branch" :submitting="submitting"
          submit-label="Update Branch" :cancel-to="{ name: 'branches.show', params: { id } }" @submit="save" />
      </div>
    </div>
  </main>
</template>

<script setup>
import { onMounted, ref } from "vue";
import { useRouter } from "vue-router";
import LoadingState from "@/components/includes/controls/LoadingState.vue";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import BranchForm from "@/components/includes/forms/BranchForm.vue";
import { apiReadBranch, apiUpdateBranch } from "@/functions/api/branch";
import { useFormSubmit } from "@/functions/formSubmit";
import { ErrorModal } from "@/functions/swal";

const props = defineProps({ id: { type: [String, Number], required: true } });

const router = useRouter();
const formRef = ref(null);
const branch = ref(null);
const loading = ref(true);
const { submitting, submit } = useFormSubmit(formRef);

onMounted(async () => {
  try {
    const { data } = await apiReadBranch(props.id);
    branch.value = data.branch;
  } catch (error) {
    if (error.response?.status !== 401) {
      await ErrorModal(error);
      router.replace({ name: "branches" });
    }
  } finally {
    loading.value = false;
  }
});

function save(payload) {
  submit(
    () => apiUpdateBranch(props.id, payload),
    () => router.push({ name: "branches.show", params: { id: props.id } })
  );
}
</script>
