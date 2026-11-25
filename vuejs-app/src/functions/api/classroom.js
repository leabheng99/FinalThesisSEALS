import http from '@/functions/api/http';

export function apiGetClassrooms(params = {}) {
  return http.get('/classrooms', { params });
}

export function apiReadClassroom(id) {
  return http.get(`/classrooms/${id}`);
}

export function apiCreateClassroom(data) {
  return http.post('/classrooms', data);
}

export function apiUpdateClassroom(id, data) {
  return http.put(`/classrooms/${id}`, data);
}

export function apiUpdateClassroomStatus(id, status) {
  return http.patch(`/classrooms/${id}/status`, { status });
}

export function apiDeleteClassroom(id) {
  return http.delete(`/classrooms/${id}`);
}

// All classrooms with branch (for dropdowns) — not paginated
export function apiGetClassroomOptions() {
  return http.get('/classrooms/options');
}
