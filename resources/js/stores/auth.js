import { defineStore } from 'pinia';
import api from '../services/api';

export const useAuthStore = defineStore('auth', {
    state: () => ({
        user: null,
        unreadNotifications: 0,
        initialized: false,
    }),

    getters: {
        isAuthenticated: (state) => !!state.user,
    },

    actions: {
        setUserPayload(payload) {
            this.user = payload?.user ?? null;
            this.unreadNotifications = payload?.unread_notifications ?? 0;
        },

        async fetchUser() {
            try {
                const { data } = await api.get('/api/auth/user');
                this.setUserPayload(data.data);
                this.initialized = true;
                return true;
            } catch {
                this.user = null;
                this.unreadNotifications = 0;
                this.initialized = true;
                return false;
            }
        },

        async login(credentials) {
            await api.get('/sanctum/csrf-cookie');
            const { data } = await api.post('/api/auth/login', credentials);
            this.setUserPayload(data.data);
            this.initialized = true;
            return data;
        },

        async logout() {
            try {
                await api.post('/api/auth/logout');
            } catch {
                // no-op
            }

            this.user = null;
            this.unreadNotifications = 0;
            this.initialized = true;
        },

        setUnreadNotifications(value) {
            this.unreadNotifications = value;
        },
    },
});
