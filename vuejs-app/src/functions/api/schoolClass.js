import http from '@/functions/api/http';

export const apiGetClasses = (params = {}) => http.get('/classes', { params });
// Open classes with live seat counts, for the enrollment form
export const apiGetClassOptions = (params = {}) => http.get('/classes/options', { params });
// Class details + student list
export const apiReadClass = (id) => http.get(`/classes/${id}`);
export const apiCreateClass = (data) => http.post('/classes', data);
export const apiUpdateClass = (id, data) => http.put(`/classes/${id}`, data);
export const apiUpdateClassStatus = (id, status) => http.patch(`/classes/${id}/status`, { status });
export const apiDeleteClass = (id) => http.delete(`/classes/${id}`);
