import http from '@/functions/api/http';

export const apiStudentReport = (params = {}) => http.get('/reports/students', { params });
export const apiClassCapacityReport = (params = {}) => http.get('/reports/class-capacity', { params });
export const apiPaymentReport = (params = {}) => http.get('/reports/payments', { params });
export const apiBalanceReport = (params = {}) => http.get('/reports/balances', { params });
