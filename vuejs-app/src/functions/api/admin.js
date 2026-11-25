import http from '@/functions/api/http';

export const apiGetRoles = () => http.get('/roles');
export const apiUpdateRolePermissions = (id, permissions) => http.put(`/roles/${id}/permissions`, { permissions });
export const apiGetSettings = () => http.get('/settings');
export const apiUpdateSettings = (data) => http.put('/settings', data);
export const apiGetAuditLogs = (params = {}) => http.get('/audit-logs', { params });
