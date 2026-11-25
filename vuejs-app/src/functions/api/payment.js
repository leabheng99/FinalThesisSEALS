import http from '@/functions/api/http';

export const apiGetPayments = (params = {}) => http.get('/payments', { params });
export const apiReadPayment = (id) => http.get(`/payments/${id}`);
// Receive money on an enrollment (issues the invoice). data.idempotency_key prevents double payment.
export const apiCreatePayment = (enrollmentId, data) => http.post(`/enrollments/${enrollmentId}/payments`, data);
export const apiCreateRefund = (enrollmentId, data) => http.post(`/enrollments/${enrollmentId}/refunds`, data);
export const apiVoidPayment = (id, reason) => http.post(`/payments/${id}/void`, { reason });
