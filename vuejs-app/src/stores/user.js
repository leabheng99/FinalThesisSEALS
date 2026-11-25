import { defineStore } from 'pinia';
import { apiSignIn, apiSignOut, apiVerify } from '@/functions/api/auth';

export const useUserStore = defineStore('user', {
  state: () => ({
    user: null,   // { id, name, email, role: { slug, name }, branch, teacher, status, permissions: [] }
    token: null,  // Sanctum personal access token
    verified: false, // token checked against the API during this page load (not persisted)
  }),
  getters: {
    isAuthenticated: (state) => !!state.token && !!state.user,
    isSuperAdmin: (state) => state.user?.role?.slug === 'super_admin',
    // Kept for older components: "admin" now means Super Admin
    isAdmin: (state) => state.user?.role?.slug === 'super_admin',
    roleName: (state) => state.user?.role?.name || '-',
    // Branch the user is limited to (null = all branches)
    branchScope: (state) => (state.user?.role?.slug === 'super_admin' ? null : state.user?.branch_id || null),
    /**
     * can('payments.create') or can(['reports.students', 'reports.financial']) (any of).
     * Only hides/shows UI — the API enforces every permission itself.
     */
    can: (state) => (permission) => {
      if (state.user?.role?.slug === 'super_admin') return true;
      const granted = state.user?.permissions || [];
      return (Array.isArray(permission) ? permission : [permission]).some((p) => granted.includes(p));
    },
  },
  actions: {
    async signIn(credentials) {
      const { data } = await apiSignIn(credentials);
      this.token = data.token;
      this.user = data.user;
      this.verified = true;
      return data;
    },

    /**
     * Confirm the stored token is still valid and refresh the user (role/status may have changed).
     * Returns false when the session is no longer valid.
     */
    async verify() {
      if (!this.token) return false;
      try {
        const { data } = await apiVerify();
        this.user = data.user;
        this.verified = true;
        return true;
      } catch (error) {
        const status = error.response?.status;
        if (status === 401 || status === 403) {
          this.reset();
          return false;
        }
        // Network/server error: keep the session, the next request will retry
        return this.isAuthenticated;
      }
    },

    async signOut() {
      try {
        if (this.token) await apiSignOut();
      } catch {
        // Token may already be invalid; local sign-out still proceeds
      } finally {
        this.reset();
      }
    },

    setUser(user) {
      // Profile updates do not return permissions: keep the ones we already have
      this.user = { ...user, permissions: user.permissions ?? this.user?.permissions ?? [] };
    },

    reset() {
      this.user = null;
      this.token = null;
      this.verified = false;
    },
  },
  persist: {
    key: 'school-auth',
    pick: ['user', 'token'],
  },
});
