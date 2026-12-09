import Swal from 'sweetalert2';
import { t } from '@/i18n';

// Texts (including messages that come from the API) are passed through t(): a known English
// sentence is shown in the chosen language, anything else is shown as it is.

// Blocking spinner for mutations: a title such as "Loading..." with the spinner under it.
// It stays at least LOADING_MIN_MS, so a fast answer does not make it flash and vanish:
// await waitForLoading() (or CloseModal) before showing what comes next.
const LOADING_MIN_MS = 1200;
let loadingOpenedAt = 0;

export const LoadingModal = (text = 'Loading...') => {
  loadingOpenedAt = Date.now();
  Swal.fire({
    title: t(text),
    allowOutsideClick: false,
    allowEscapeKey: false,
    showConfirmButton: false,
    width: '260px',
    customClass: { popup: 'swal-loading' },
    didOpen: () => Swal.showLoading(),
  });
};

// Resolves once the loading popup has been shown for its minimum time
export const waitForLoading = () => {
  const remaining = loadingOpenedAt + LOADING_MIN_MS - Date.now();
  loadingOpenedAt = 0;
  return remaining > 0 ? new Promise((resolve) => setTimeout(resolve, remaining)) : Promise.resolve();
};

export const CloseModal = async () => {
  await waitForLoading();
  Swal.close();
};

// School theme blue (main.css --seals-primary)
const PRIMARY = '#2160c4';

export const MessageModal = (options) =>
  Swal.fire({
    confirmButtonColor: PRIMARY,
    confirmButtonText: t('OK'),
    cancelButtonText: t('Cancel'),
    ...options,
    title: t(options.title),
    text: options.text === undefined ? undefined : t(options.text),
    ...(options.confirmButtonText ? { confirmButtonText: t(options.confirmButtonText) } : {}),
    ...(options.cancelButtonText ? { cancelButtonText: t(options.cancelButtonText) } : {}),
  });

export const ErrorModal = (error) =>
  MessageModal({
    icon: 'error',
    title: 'Error',
    text: error?.response?.data?.message || error?.message || 'Something went wrong.',
  });

export const ToastMessage = (icon, title) =>
  Swal.fire({
    toast: true,
    position: 'top-end',
    icon,
    title: t(title),
    showConfirmButton: false,
    timer: 2500,
    timerProgressBar: true,
  });

export const ConfirmModal = async ({ title, text, confirmButtonText = 'Yes, delete it!', icon = 'warning', danger = true }) => {
  const result = await Swal.fire({
    icon,
    title: t(title),
    text: text === undefined ? undefined : t(text),
    showCancelButton: true,
    confirmButtonColor: danger ? '#dc3545' : PRIMARY,
    confirmButtonText: t(confirmButtonText),
    cancelButtonText: t('Cancel'),
    focusCancel: danger,
  });
  return result.isConfirmed;
};
