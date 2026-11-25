import http from '@/functions/api/http';

export function apiGetDashboardSummary() {
  return http.get('/dashboard');
}
