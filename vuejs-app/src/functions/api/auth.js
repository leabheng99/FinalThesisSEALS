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

// avatar: "data:image/jpeg;base64,..." (see functions/image.js)
export function apiUpdateAvatar(avatar) {
  return http.put('/profile/avatar', { avatar });
}

export function apiDeleteAvatar() {
  return http.delete('/profile/avatar');
}

export function apiChangePassword(data) {
  return http.put('/change/password', data);
}
