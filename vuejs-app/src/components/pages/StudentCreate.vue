<template>
  <main class="app-main">
    <PageHeader :title="$t('Register Student')" :breadcrumbs="[{ label: 'Students', to: { name: 'students' } }, { label: 'Register' }]" />
    <div class="app-content">
      <div class="container-fluid">
        <StudentForm ref="formRef" :submitting="submitting" submit-label="Register" @submit="save">
          <template #default="{ branchId }">
            <template v-if="canEnroll">
              <hr />
              <div class="form-check form-switch mb-3">
                <input id="enrollNow" v-model="enrollNow" class="form-check-input" type="checkbox" />
                <label class="form-check-label fw-semibold" for="enrollNow">{{ $t("Enroll in a class now") }}</label>
                <div class="form-text">{{ $t("The student and the enrollment are saved together — if the class is full, nothing is saved.") }}</div>
              </div>
              <EnrollmentFields v-if="enrollNow" ref="enrollRef" v-model="enrollment" :branch-id="branchId" :errors="enrollErrors" />
            </template>
          </template>
        </StudentForm>
      </div>
    </div>
  </main>
</template>

<script setup>
import { computed, reactive, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import EnrollmentFields from "@/components/includes/forms/EnrollmentFields.vue";
import StudentForm from "@/components/includes/forms/StudentForm.vue";
import { apiCreateStudent } from "@/functions/api/student";
import { applyValidationErrors, clearErrors } from "@/functions/status";
import { ConfirmModal, ErrorModal, ToastMessage } from "@/functions/swal";
import { useUserStore } from "@/stores/user";

const route = useRoute();
const router = useRouter();
const userStore = useUserStore();
const formRef = ref(null);
const enrollRef = ref(null);
const submitting = ref(false);

const canEnroll = computed(() => userStore.can("enrollments.manage"));
const presetClass = /^\d+$/.test(route.query.class_id || "") ? Number(route.query.class_id) : null;
const enrollNow = ref(canEnroll.value && !!presetClass);
const enrollment = ref({
  course_id: null, class_id: presetClass, quantity: 1, discount_type: "none", discount_value: 0,
  override_capacity: false, override_reason: "", allow_cross_branch: false, note: "",
});
const enrollErrors = reactive({ course_id: "", class_id: "", quantity: "", discount_value: "", override_reason: "" });

async function save(student, confirmDuplicate = false) {
  if (submitting.value) return;
  clearErrors(enrollErrors);
  let payload = { ...student };

  if (enrollNow.value && enrollRef.value) {
    const errs = enrollRef.value.validate();
    if (Object.keys(errs).length) {
      Object.assign(enrollErrors, errs);
      return;
    }
    payload.enrollment = enrollRef.value.payload();
  }
  if (confirmDuplicate) payload.confirm_duplicate = true;

  submitting.value = true;
  try {
    const { data } = await apiCreateStudent(payload);
    ToastMessage("success", data.message);
    router.push({ name: "students.show", params: { id: data.student.id } });
  } catch (error) {
    const body = error.response?.data;
    if (error.response?.status === 422 && body?.errors?.duplicate) {
      // Possible accidental double registration: show the matches and let the user decide
      submitting.value = false;
      const confirmed = await ConfirmModal({
        title: "Possible duplicate",
        text: body.errors.full_name?.[0],
        confirmButtonText: "Register anyway",
        icon: "warning",
        danger: false,
      });
      if (confirmed) await save(student, true);
      return;
    }
    if (error.response?.status === 422) {
      // "enrollment.class_id" -> "class_id" for the enrollment section
      const nested = Object.fromEntries(
        Object.entries(body?.errors || {}).filter(([k]) => k.startsWith("enrollment.")).map(([k, v]) => [k.slice(11), v])
      );
      const matchedEnroll = applyValidationErrors(enrollErrors, { errors: nested });
      const matchedStudent = formRef.value && applyValidationErrors(formRef.value.errors, body);
      if (!matchedEnroll && !matchedStudent) ErrorModal(error);
    } else {
      ErrorModal(error);
    }
  } finally {
    submitting.value = false;
  }
}
</script>
