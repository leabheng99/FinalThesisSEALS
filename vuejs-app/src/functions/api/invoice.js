import http from '@/functions/api/http';

export const apiGetInvoices = (params = {}) => http.get('/invoices', { params });
export const apiReadInvoice = (id) => http.get(`/invoices/${id}`);
