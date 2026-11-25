import http from '@/functions/api/http';

export function apiGetCourses(params = {}) {
  return http.get('/courses', { params });
}

export function apiReadCourse(id) {
  return http.get(`/courses/${id}`);
}

export function apiCreateCourse(data) {
  return http.post('/courses', data);
}

export function apiUpdateCourse(id, data) {
  return http.put(`/courses/${id}`, data);
}

export function apiUpdateCourseStatus(id, status) {
  return http.patch(`/courses/${id}/status`, { status });
}

export function apiDeleteCourse(id) {
  return http.delete(`/courses/${id}`);
}

// All courses (id, code, name, status) for dropdowns — not paginated
export function apiGetCourseOptions() {
  return http.get('/courses/options');
}

// Course levels (e.g. English Level 1, Level 2 ...)
export function apiGetCourseLevels(courseId) {
  return http.get(`/courses/${courseId}/levels`);
}

export function apiCreateCourseLevel(courseId, data) {
  return http.post(`/courses/${courseId}/levels`, data);
}

export function apiUpdateCourseLevel(courseId, levelId, data) {
  return http.put(`/courses/${courseId}/levels/${levelId}`, data);
}

export function apiDeleteCourseLevel(courseId, levelId) {
  return http.delete(`/courses/${courseId}/levels/${levelId}`);
}
