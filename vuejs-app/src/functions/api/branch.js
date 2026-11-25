import http from '@/functions/api/http';

export function apiGetBranches(params = {}) {
  return http.get('/branches', { params });
}

// All branches (id, code, name, status) for dropdowns — not paginated
export function apiGetBranchOptions() {
  return http.get('/branches/options');
}

export function apiReadBranch(id) {
  return http.get(`/branches/${id}`);
}

export function apiCreateBranch(data) {
  return http.post('/branches', data);
}

export function apiUpdateBranch(id, data) {
  return http.put(`/branches/${id}`, data);
}

export function apiUpdateBranchStatus(id, status) {
  return http.patch(`/branches/${id}/status`, { status });
}

export function apiDeleteBranch(id) {
  return http.delete(`/branches/${id}`);
}
