import http from '@/functions/api/http';

export function apiGetTeachers(params = {}) {
  return http.get('/teachers', { params });
}

export function apiReadTeacher(id) {
  return http.get(`/teachers/${id}`);
}

export function apiCreateTeacher(data) {
  return http.post('/teachers', data);
}

export function apiUpdateTeacher(id, data) {
  return http.put(`/teachers/${id}`, data);
}

export function apiUpdateTeacherStatus(id, status) {
  return http.patch(`/teachers/${id}/status`, { status });
}

export function apiDeleteTeacher(id) {
  return http.delete(`/teachers/${id}`);
}

// All teachers (id, code, name, status) for dropdowns — not paginated
export function apiGetTeacherOptions() {
  return http.get('/teachers/options');
}
