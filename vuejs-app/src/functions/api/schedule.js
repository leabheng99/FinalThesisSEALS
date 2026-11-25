import http from '@/functions/api/http';

export function apiGetSchedules(params = {}) {
  return http.get('/schedules', { params });
}

export function apiReadSchedule(id) {
  return http.get(`/schedules/${id}`);
}

export function apiCreateSchedule(data) {
  return http.post('/schedules', data);
}

export function apiUpdateSchedule(id, data) {
  return http.put(`/schedules/${id}`, data);
}

export function apiUpdateScheduleStatus(id, status) {
  return http.patch(`/schedules/${id}/status`, { status });
}

export function apiDeleteSchedule(id) {
  return http.delete(`/schedules/${id}`);
}

// All ACTIVE sessions matching filters (not paginated) for the weekly timetable
export function apiGetTimetable(params = {}) {
  return http.get('/schedules/timetable', { params });
}
