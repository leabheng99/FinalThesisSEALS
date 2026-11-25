import Swal from 'sweetalert2';

// Blocking spinner for mutations (closed by the next Swal call or CloseModal)
export const LoadingModal = (text = 'Loading...') => {
  Swal.fire({
    text,
    allowOutsideClick: false,
    allowEscapeKey: false,
    showConfirmButton: false,
    width: '220px',
    didOpen: () => Swal.showLoading(),
  });
};

export const CloseModal = () => Swal.close();

export const MessageModal = (options) => Swal.fire({ confirmButtonColor: '#0d6efd', ...options });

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
    title,
    showConfirmButton: false,
    timer: 2500,
    timerProgressBar: true,
  });

export const ConfirmModal = async ({ title, text, confirmButtonText = 'Yes, delete it!', icon = 'warning', danger = true }) => {
  const result = await Swal.fire({
    icon,
    title,
    text,
    showCancelButton: true,
    confirmButtonColor: danger ? '#dc3545' : '#0d6efd',
    confirmButtonText,
    focusCancel: danger,
  });
  return result.isConfirmed;
};
