import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import api from '../api';

export const useAuthStore = defineStore('auth', () => {
    const user = ref(null);
    const bootstrapped = ref(false);
    const loading = ref(false);

    const isAuthenticated = computed(() => !!user.value);

    async function fetchUser() {
        loading.value = true;

        try {
            const { data } = await api.get('/user');
            user.value = data.user ?? null;
        } catch {
            user.value = null;
        } finally {
            loading.value = false;
            bootstrapped.value = true;
        }
    }

    async function login(payload) {
        loading.value = true;

        try {
            const { data } = await api.post('/login', payload);
            user.value = data.user;
            return data;
        } finally {
            loading.value = false;
        }
    }

    async function logout() {
        await api.post('/logout');
        user.value = null;
    }

    async function updateProfile(payload) {
        const { data } = await api.put('/profile', payload);
        user.value = data.user;
        return data;
    }

    async function updatePassword(payload) {
        const { data } = await api.put('/password', payload);
        return data;
    }

    return {
        user,
        bootstrapped,
        loading,
        isAuthenticated,
        fetchUser,
        login,
        logout,
        updateProfile,
        updatePassword,
    };
});
