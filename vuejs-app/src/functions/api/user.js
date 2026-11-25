import http from '@/functions/api/http';

export function apiGetUsers(params = {}) {
  return http.get('/users', { params });
}

export function apiReadUser(id) {
  return http.get(`/users/${id}`);
}

export function apiCreateUser(data) {
  return http.post('/users', data);
}

export function apiUpdateUser(id, data) {
  return http.put(`/users/${id}`, data);
}

export function apiUpdateUserStatus(id, status) {
  return http.patch(`/users/${id}/status`, { status });
}

export function apiDeleteUser(id) {
  return http.delete(`/users/${id}`);
}
