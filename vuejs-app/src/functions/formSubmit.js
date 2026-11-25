import { ref } from 'vue';
import { applyValidationErrors } from '@/functions/status';
import { ErrorModal, ToastMessage } from '@/functions/swal';

/**
 * Shared create/edit submit flow: prevents double submission, shows a toast on success,
 * maps 422 errors into the form component's exposed `errors`, and reports other failures.
 *
 * @param {import('vue').Ref} formRef  ref to a form component that exposes { errors }
 */
export function useFormSubmit(formRef) {
  const submitting = ref(false);

  async function submit(request, onSuccess) {
    if (submitting.value) return;
    submitting.value = true;
    try {
      const { data } = await request();
      ToastMessage('success', data.message);
      await onSuccess(data);
    } catch (error) {
      const matched = error.response?.status === 422 && formRef.value
        && applyValidationErrors(formRef.value.errors, error.response.data);
      if (!matched) ErrorModal(error);
    } finally {
      submitting.value = false;
    }
  }

  return { submitting, submit };
}
