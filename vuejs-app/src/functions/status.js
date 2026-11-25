// Status/role definitions shared across modules (labels + Bootstrap 5 badge colors)

export const BRANCH_STATUSES = [
  { value: 'active', label: 'Active', badge: 'success' },
  { value: 'inactive', label: 'Inactive', badge: 'secondary' },
];

export const CLASSROOM_STATUSES = [
  { value: 'available', label: 'Available', badge: 'success' },
  { value: 'occupied', label: 'Occupied', badge: 'primary' },
  { value: 'maintenance', label: 'Maintenance', badge: 'warning' },
  { value: 'inactive', label: 'Inactive', badge: 'secondary' },
];

export const USER_STATUSES = [
  { value: 'ENABLED', label: 'Enabled', badge: 'success' },
  { value: 'DISABLED', label: 'Disabled', badge: 'danger' },
];

// Built-in roles (badge colors); the list of roles itself comes from the API
export const ROLE_BADGES = {
  super_admin: 'danger',
  branch_admin: 'primary',
  registrar: 'info',
  accountant: 'success',
  teacher: 'warning',
  staff: 'secondary',
};

// Courses, teachers, teaching sessions, terms and levels share the simple active/inactive pair
export const ACTIVE_STATUSES = [
  { value: 'active', label: 'Active', badge: 'success' },
  { value: 'inactive', label: 'Inactive', badge: 'secondary' },
];

export const COURSE_CATEGORIES = [
  { value: 'language', label: 'Language', badge: 'info' },
  { value: 'computer', label: 'Computer', badge: 'primary' },
  { value: 'other', label: 'Other', badge: 'secondary' },
];

export const CLASS_STATUSES = [
  { value: 'open', label: 'Open', badge: 'success' },
  { value: 'closed', label: 'Closed', badge: 'warning' },
  { value: 'completed', label: 'Completed', badge: 'secondary' },
  { value: 'cancelled', label: 'Cancelled', badge: 'danger' },
];

export const FEE_UNITS = [
  { value: 'month', label: 'Per month' },
  { value: 'course', label: 'Per course' },
];

export const STUDENT_STATUSES = [
  { value: 'active', label: 'Active', badge: 'success' },
  { value: 'inactive', label: 'Inactive', badge: 'secondary' },
  { value: 'graduated', label: 'Graduated', badge: 'primary' },
  { value: 'dropped', label: 'Dropped', badge: 'danger' },
];

export const ENROLLMENT_STATUSES = [
  { value: 'active', label: 'Active', badge: 'success' },
  { value: 'completed', label: 'Completed', badge: 'primary' },
  { value: 'withdrawn', label: 'Withdrawn', badge: 'warning' },
  { value: 'cancelled', label: 'Cancelled', badge: 'danger' },
];

export const PAYMENT_STATUSES = [
  { value: 'paid', label: 'Paid', badge: 'success' },
  { value: 'partial', label: 'Partially Paid', badge: 'warning' },
  { value: 'unpaid', label: 'Unpaid', badge: 'danger' },
  { value: 'refunded', label: 'Refunded', badge: 'secondary' },
];

export const TRANSACTION_STATUSES = [
  { value: 'completed', label: 'Completed', badge: 'success' },
  { value: 'voided', label: 'Void', badge: 'danger' },
];

export const INVOICE_STATUSES = [
  { value: 'issued', label: 'Issued', badge: 'success' },
  { value: 'void', label: 'Void', badge: 'danger' },
];

export const PAYMENT_METHODS = [
  { value: 'cash', label: 'Cash' },
  { value: 'bank_transfer', label: 'Bank transfer' },
  { value: 'mobile_banking', label: 'Mobile banking (ABA, ACLEDA, Wing…)' },
  { value: 'card', label: 'Card' },
  { value: 'other', label: 'Other' },
];

export const DISCOUNT_TYPES = [
  { value: 'none', label: 'No discount' },
  { value: 'percent', label: 'Percent (%)' },
  { value: 'amount', label: 'Amount ($)' },
];

export const GENDERS = [
  { value: 'male', label: 'Male' },
  { value: 'female', label: 'Female' },
];

// ISO weekdays (1 = Monday ... 7 = Sunday), matching the API
export const WEEKDAYS = [
  { value: 1, short: 'Mon', label: 'Monday' },
  { value: 2, short: 'Tue', label: 'Tuesday' },
  { value: 3, short: 'Wed', label: 'Wednesday' },
  { value: 4, short: 'Thu', label: 'Thursday' },
  { value: 5, short: 'Fri', label: 'Friday' },
  { value: 6, short: 'Sat', label: 'Saturday' },
  { value: 7, short: 'Sun', label: 'Sunday' },
];

const STATUS_MAP = {
  branch: BRANCH_STATUSES,
  classroom: CLASSROOM_STATUSES,
  user: USER_STATUSES,
  course: ACTIVE_STATUSES,
  teacher: ACTIVE_STATUSES,
  schedule: ACTIVE_STATUSES,
  term: ACTIVE_STATUSES,
  level: ACTIVE_STATUSES,
  category: COURSE_CATEGORIES,
  class: CLASS_STATUSES,
  student: STUDENT_STATUSES,
  enrollment: ENROLLMENT_STATUSES,
  payment: PAYMENT_STATUSES,
  transaction: TRANSACTION_STATUSES,
  invoice: INVOICE_STATUSES,
};

export function getStatusMeta(type, value) {
  return STATUS_MAP[type]?.find((s) => s.value === value) || { value, label: value || '-', badge: 'light' };
}

export function labelOf(list, value) {
  return list.find((i) => i.value === value)?.label || value || '-';
}

/**
 * Copy a Laravel 422 response into an errors object ({ field: firstMessage }).
 * Returns true when at least one known field received a message.
 */
export function applyValidationErrors(target, data) {
  let matched = false;
  Object.keys(target).forEach((key) => {
    target[key] = data?.errors?.[key] ? data.errors[key][0] : '';
    if (target[key]) matched = true;
  });
  return matched;
}

export function clearErrors(target) {
  Object.keys(target).forEach((key) => (target[key] = ''));
}
