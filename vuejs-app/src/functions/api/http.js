import axios from 'axios';

// The single Axios instance used by every API module.
const http = axios.create({
  baseURL: import.meta.env.VITE_APP_API_URL,
  headers: { Accept: 'application/json' },
  timeout: 30000,
});

let authHandlers = {
  getToken: () => null,
  onUnauthorized: () => {},
};

/**
 * Wired up once in main.js so this module does not import the store/router directly.
 */
export function setupHttpAuth(handlers) {
  authHandlers = { ...authHandlers, ...handlers };
}

http.interceptors.request.use((config) => {
  const token = authHandlers.getToken();
  if (token && !config.headers.Authorization) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

http.interceptors.response.use(
  (response) => response,
  (error) => {
    const status = error.response?.status;
    const isSignin = error.config?.url?.endsWith('/signin');
    const disabled = status === 403 && /disabled/i.test(error.response?.data?.message || '');
    // Expired/revoked token or disabled account: drop the session and go to the login page
    if ((status === 401 && !isSignin) || disabled) {
      authHandlers.onUnauthorized();
    }
    return Promise.reject(error);
  }
);

export default http;
