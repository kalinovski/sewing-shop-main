<template>
    <div class="flex min-h-screen items-center justify-center bg-[linear-gradient(160deg,#f7f4fb_0%,#efe8f6_45%,#f8f6f3_100%)] px-4">
        <div class="w-full max-w-md rounded-3xl border border-white/70 bg-white p-8 shadow-[0_30px_80px_-40px_rgba(66,58,84,0.45)]">
            <div class="mb-8 text-center">
                <img :src="logoUrl" alt="" class="mx-auto mb-4 h-12 w-12 rounded-2xl" width="48" height="48">
                <h1 class="text-2xl font-semibold text-brand-900">Вход в Manager</h1>
                <p class="mt-2 text-sm text-gray-500">Панель управления сайтом</p>
            </div>

            <form class="space-y-4" @submit.prevent="onSubmit">
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700" for="email">Email</label>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        autocomplete="username"
                        required
                        class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                    >
                    <p v-if="errors.email" class="mt-1.5 text-sm text-red-600">{{ errors.email[0] }}</p>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700" for="password">Пароль</label>
                    <input
                        id="password"
                        v-model="form.password"
                        type="password"
                        autocomplete="current-password"
                        required
                        class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                    >
                    <p v-if="errors.password" class="mt-1.5 text-sm text-red-600">{{ errors.password[0] }}</p>
                </div>

                <label class="flex items-center gap-2 text-sm text-gray-600">
                    <input v-model="form.remember" type="checkbox" class="rounded border-gray-300">
                    Запомнить меня
                </label>

                <button
                    type="submit"
                    class="flex w-full items-center justify-center rounded-xl bg-brand-700 px-4 py-3 text-sm font-semibold text-white transition hover:bg-brand-600 disabled:opacity-60"
                    :disabled="auth.loading"
                >
                    {{ auth.loading ? 'Вход…' : 'Войти' }}
                </button>
            </form>
        </div>
    </div>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';

const logoUrl = '/favicon.svg';

const auth = useAuthStore();
const router = useRouter();
const route = useRoute();

const form = reactive({
    email: '',
    password: '',
    remember: true,
});

const errors = ref({});

async function onSubmit() {
    errors.value = {};

    try {
        await auth.login(form);
        const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '/';
        router.replace(redirect);
    } catch (error) {
        errors.value = error.response?.data?.errors || {
            email: [error.response?.data?.message || 'Не удалось войти.'],
        };
    }
}
</script>
