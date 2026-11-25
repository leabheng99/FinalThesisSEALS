import http from '@/functions/api/http';

export const apiGetEnrollments = (params = {}) => http.get('/enrollments', { params });
export const apiReadEnrollment = (id) => http.get(`/enrollments/${id}`);
export const apiCreateEnrollment = (data) => http.post('/enrollments', data);
export const apiUpdateEnrollment = (id, data) => http.put(`/enrollments/${id}`, data);
export const apiUpdateEnrollmentStatus = (id, data) => http.patch(`/enrollments/${id}/status`, data);
export const apiDeleteEnrollment = (id) => http.delete(`/enrollments/${id}`);
