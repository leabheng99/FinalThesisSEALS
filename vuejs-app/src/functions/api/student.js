import http from '@/functions/api/http';

export const apiGetStudents = (params = {}) => http.get('/students', { params });
export const apiReadStudent = (id) => http.get(`/students/${id}`);
export const apiCreateStudent = (data) => http.post('/students', data);
export const apiUpdateStudent = (id, data) => http.put(`/students/${id}`, data);
export const apiUpdateStudentStatus = (id, status) => http.patch(`/students/${id}/status`, { status });
export const apiDeleteStudent = (id) => http.delete(`/students/${id}`);
