<template>
    <div class="mx-auto max-w-2xl space-y-6">
        <div>
            <h1 class="text-2xl font-semibold text-brand-900">Профиль</h1>
            <p class="mt-1 text-sm text-gray-500">Можно сменить имя, email и пароль после первого входа.</p>
        </div>

        <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="text-sm font-semibold text-brand-900">Основные данные</h2>

            <form class="mt-4 space-y-4" @submit.prevent="saveProfile">
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700" for="name">Имя</label>
                    <input
                        id="name"
                        v-model="profile.name"
                        type="text"
                        required
                        class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                    >
                    <p v-if="profileErrors.name" class="mt-1.5 text-sm text-red-600">{{ profileErrors.name[0] }}</p>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700" for="email">Email</label>
                    <input
                        id="email"
                        v-model="profile.email"
                        type="email"
                        required
                        class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                    >
                    <p v-if="profileErrors.email" class="mt-1.5 text-sm text-red-600">{{ profileErrors.email[0] }}</p>
                </div>

                <p v-if="profileMessage" class="text-sm text-emerald-700">{{ profileMessage }}</p>

                <button
                    type="submit"
                    class="rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-600"
                    :disabled="savingProfile"
                >
                    {{ savingProfile ? 'Сохранение…' : 'Сохранить профиль' }}
                </button>
            </form>
        </section>

        <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="text-sm font-semibold text-brand-900">Смена пароля</h2>

            <form class="mt-4 space-y-4" @submit.prevent="savePassword">
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700" for="current_password">Текущий пароль</label>
                    <input
                        id="current_password"
                        v-model="passwordForm.current_password"
                        type="password"
                        required
                        class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                    >
                    <p v-if="passwordErrors.current_password" class="mt-1.5 text-sm text-red-600">{{ passwordErrors.current_password[0] }}</p>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700" for="password">Новый пароль</label>
                    <input
                        id="password"
                        v-model="passwordForm.password"
                        type="password"
                        required
                        class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                    >
                    <p v-if="passwordErrors.password" class="mt-1.5 text-sm text-red-600">{{ passwordErrors.password[0] }}</p>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700" for="password_confirmation">Подтверждение</label>
                    <input
                        id="password_confirmation"
                        v-model="passwordForm.password_confirmation"
                        type="password"
                        required
                        class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                    >
                </div>

                <p v-if="passwordMessage" class="text-sm text-emerald-700">{{ passwordMessage }}</p>

                <button
                    type="submit"
                    class="rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-600"
                    :disabled="savingPassword"
                >
                    {{ savingPassword ? 'Сохранение…' : 'Сменить пароль' }}
                </button>
            </form>
        </section>
    </div>
</template>

<script setup>
import { reactive, ref, watch } from 'vue';
import { useAuthStore } from '../stores/auth';

const auth = useAuthStore();

const profile = reactive({
    name: auth.user?.name || '',
    email: auth.user?.email || '',
});

watch(
    () => auth.user,
    (user) => {
        if (!user) {
            return;
        }

        profile.name = user.name;
        profile.email = user.email;
    },
    { immediate: true },
);

const passwordForm = reactive({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const profileErrors = ref({});
const passwordErrors = ref({});
const profileMessage = ref('');
const passwordMessage = ref('');
const savingProfile = ref(false);
const savingPassword = ref(false);

async function saveProfile() {
    savingProfile.value = true;
    profileErrors.value = {};
    profileMessage.value = '';

    try {
        const data = await auth.updateProfile(profile);
        profileMessage.value = data.message;
    } catch (error) {
        profileErrors.value = error.response?.data?.errors || {};
    } finally {
        savingProfile.value = false;
    }
}

async function savePassword() {
    savingPassword.value = true;
    passwordErrors.value = {};
    passwordMessage.value = '';

    try {
        const data = await auth.updatePassword(passwordForm);
        passwordMessage.value = data.message;
        passwordForm.current_password = '';
        passwordForm.password = '';
        passwordForm.password_confirmation = '';
    } catch (error) {
        passwordErrors.value = error.response?.data?.errors || {};
    } finally {
        savingPassword.value = false;
    }
}
</script>
