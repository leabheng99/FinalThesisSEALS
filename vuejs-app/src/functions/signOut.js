import { useRouter } from 'vue-router';
import { useUserStore } from '@/stores/user';
import { ConfirmModal, LoadingModal, CloseModal } from '@/functions/swal';

/**
 * Confirm, revoke the token on the API, clear local state and return to the login page.
 */
export function useSignOut() {
  const router = useRouter();
  const userStore = useUserStore();

  return async function signOut() {
    const confirmed = await ConfirmModal({
      title: 'Sign out?',
      text: 'You will be signed out of the system.',
      confirmButtonText: 'Yes, sign me out',
      icon: 'question',
      danger: false,
    });
    if (!confirmed) return;

    LoadingModal('Signing out...');
    await userStore.signOut();
    await CloseModal();
    router.replace({ name: 'auth.signin' });
  };
}
