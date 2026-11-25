import http from '@/functions/api/http';

export function apiSignIn(credentials) {
  return http.post('/signin', credentials);
}

export function apiSignOut() {
  return http.post('/signout');
}

export function apiVerify() {
  return http.get('/verify');
}

export function apiUpdateProfile(data) {
  return http.put('/profile', data);
}

export function apiChangePassword(data) {
  return http.put('/change/password', data);
}
