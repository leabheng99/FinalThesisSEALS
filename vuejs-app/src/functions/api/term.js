import http from '@/functions/api/http';

export const apiGetTerms = (params = {}) => http.get('/terms', { params });
export const apiGetTermOptions = () => http.get('/terms/options');
export const apiCreateTerm = (data) => http.post('/terms', data);
export const apiUpdateTerm = (id, data) => http.put(`/terms/${id}`, data);
export const apiDeleteTerm = (id) => http.delete(`/terms/${id}`);
