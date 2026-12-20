<template>
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-brand-900">Подписчики рассылки</h1>
                <p class="mt-1 text-sm text-gray-500">
                    Подписка с подтверждением по письму: «Активен» — человек нажал кнопку в письме, и ему можно писать.
                </p>
            </div>
            <a
                :href="exportUrl"
                class="inline-flex items-center justify-center rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-600"
            >
                Скачать CSV
            </a>
        </div>

        <div class="grid gap-3 sm:grid-cols-3">
            <button
                v-for="tab in tabs"
                :key="tab.value"
                type="button"
                class="rounded-2xl border bg-white p-4 text-left shadow-sm transition"
                :class="status === tab.value ? 'border-brand-600 ring-2 ring-brand-100' : 'border-gray-200 hover:border-gray-300'"
                @click="setStatus(tab.value)"
            >
                <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ tab.label }}</div>
                <div class="mt-1 text-2xl font-semibold text-brand-900">{{ counts[tab.value] ?? 0 }}</div>
                <div class="mt-1 text-xs text-gray-500">{{ tab.hint }}</div>
            </button>
        </div>

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <input
                v-model="q"
                type="search"
                placeholder="Поиск по email"
                class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm sm:max-w-sm"
                @input="debouncedLoad"
            >
            <button
                v-if="status"
                type="button"
                class="text-sm font-medium text-brand-700 hover:underline"
                @click="setStatus('')"
            >
                Показать всех
            </button>
        </div>

        <div v-if="error" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ error }}
        </div>

        <div v-if="loading && rows.length === 0" class="rounded-2xl border border-gray-200 bg-white p-8 text-sm text-gray-500">
            Загрузка…
        </div>

        <div v-else-if="rows.length === 0" class="rounded-2xl border border-dashed border-gray-300 bg-white p-8 text-sm text-gray-500">
            {{ q || status ? 'Никого не нашлось.' : 'Подписчиков пока нет. Формы подписки есть в подвале сайта, в блоге и на странице бесплатных выкроек.' }}
        </div>

        <div v-else class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="border-b border-gray-100 bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Email</th>
                            <th class="px-4 py-3 font-semibold">Статус</th>
                            <th class="px-4 py-3 font-semibold">Где подписался</th>
                            <th class="px-4 py-3 font-semibold">Дата</th>
                            <th class="px-4 py-3 font-semibold text-right">Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="row in rows" :key="row.id" class="border-b border-gray-100 last:border-0">
                            <td class="px-4 py-3">
                                <div class="font-medium text-brand-900">{{ row.email }}</div>
                                <div v-if="row.has_account" class="mt-0.5 text-xs text-gray-500">есть аккаунт на сайте</div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs font-medium" :class="statusClass[row.status]">
                                    {{ statusLabel[row.status] || row.status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-gray-600">{{ sourceLabel[row.source] || row.source || '—' }}</td>
                            <td class="px-4 py-3 text-gray-600">
                                <div>{{ formatDate(row.created_at) }}</div>
                                <div v-if="row.status === 'unsubscribed' && row.unsubscribed_at" class="mt-0.5 text-xs text-gray-400">
                                    отписался {{ formatDate(row.unsubscribed_at) }}
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <button
                                    type="button"
                                    class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50"
                                    @click="remove(row)"
                                >
                                    Удалить
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="meta.last_page > 1" class="flex items-center justify-between border-t border-gray-100 px-4 py-3 text-sm">
                <button
                    type="button"
                    class="rounded-lg border border-gray-200 px-3 py-1.5 font-medium disabled:opacity-40"
                    :disabled="meta.current_page <= 1"
                    @click="load(meta.current_page - 1)"
                >
                    ← Назад
                </button>
                <span class="text-gray-500">Страница {{ meta.current_page }} из {{ meta.last_page }} · всего {{ meta.total }}</span>
                <button
                    type="button"
                    class="rounded-lg border border-gray-200 px-3 py-1.5 font-medium disabled:opacity-40"
                    :disabled="meta.current_page >= meta.last_page"
                    @click="load(meta.current_page + 1)"
                >
                    Вперёд →
                </button>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../api';

const tabs = [
    { value: 'active', label: 'Активные', hint: 'подтвердили, можно писать' },
    { value: 'pending', label: 'Ждут подтверждения', hint: 'ещё не нажали кнопку в письме' },
    { value: 'unsubscribed', label: 'Отписались', hint: 'писать им нельзя' },
];
const statusLabel = { active: 'Активен', pending: 'Ждёт подтверждения', unsubscribed: 'Отписался' };
const statusClass = {
    active: 'bg-emerald-50 text-emerald-700',
    pending: 'bg-amber-50 text-amber-700',
    unsubscribed: 'bg-gray-100 text-gray-500',
};
const sourceLabel = {
    footer: 'Подвал сайта',
    blog: 'Блог',
    article: 'Статья блога',
    'free-patterns': 'Бесплатные выкройки',
    home: 'Главная',
    account: 'Личный кабинет',
};

const rows = ref([]);
const meta = ref({ current_page: 1, last_page: 1, total: 0 });
const counts = ref({});
const status = ref('active');
const q = ref('');
const loading = ref(false);
const error = ref('');

const exportUrl = computed(() => {
    const params = new URLSearchParams();
    if (status.value) params.set('status', status.value);
    if (q.value.trim()) params.set('q', q.value.trim());
    const qs = params.toString();
    return `/manager/api/subscribers/export${qs ? `?${qs}` : ''}`;
});

async function load(page = 1) {
    loading.value = true;
    error.value = '';

    try {
        const { data } = await api.get('/subscribers', { params: { page, status: status.value || undefined, q: q.value.trim() || undefined } });
        rows.value = data.data;
        meta.value = data.meta;
        counts.value = data.counts;
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось загрузить подписчиков.';
    } finally {
        loading.value = false;
    }
}

let timer = null;
function debouncedLoad() {
    clearTimeout(timer);
    timer = setTimeout(() => load(1), 300);
}

function setStatus(value) {
    status.value = value;
    load(1);
}

async function remove(row) {
    if (!window.confirm(`Удалить ${row.email} из списка полностью? Это нельзя отменить. Если человек просто не хочет писем, ему достаточно отписаться.`)) {
        return;
    }

    try {
        await api.delete(`/subscribers/${row.id}`);
        await load(meta.value.current_page);
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось удалить подписчика.';
    }
}

function formatDate(value) {
    return value ? new Date(value).toLocaleDateString('ru-RU', { day: 'numeric', month: 'short', year: 'numeric' }) : '—';
}

onMounted(() => load(1));
</script>
