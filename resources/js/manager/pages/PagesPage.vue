<template>
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-brand-900">Страницы</h1>
                <p class="mt-1 text-sm text-gray-500">Обычные страницы сайта — создание, редактирование и удаление.</p>
            </div>
            <RouterLink
                to="/pages/create"
                class="inline-flex items-center justify-center rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-600"
            >
                Добавить страницу
            </RouterLink>
        </div>

        <form class="grid gap-3 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm md:grid-cols-3" @submit.prevent="load(1)">
            <input
                v-model="filters.q"
                type="search"
                placeholder="Поиск по заголовку или коду"
                class="rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100 md:col-span-2"
            >
            <select
                v-model="filters.tag"
                class="rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500"
            >
                <option value="">Все теги</option>
                <option v-for="tag in tags" :key="tag.id" :value="String(tag.id)">
                    {{ tag.name }}
                </option>
            </select>
            <div class="flex gap-2 md:col-span-3">
                <button type="submit" class="rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-600">
                    Найти
                </button>
                <button type="button" class="rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50" @click="resetFilters">
                    Сбросить
                </button>
            </div>
        </form>

        <div v-if="error" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ error }}
        </div>

        <div v-if="loading" class="rounded-2xl border border-gray-200 bg-white p-8 text-sm text-gray-500">
            Загрузка страниц…
        </div>

        <div v-else-if="pages.length === 0" class="rounded-2xl border border-dashed border-gray-300 bg-white p-8 text-sm text-gray-500">
            Страниц не найдено.
        </div>

        <div v-else class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="border-b border-gray-100 bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Страница</th>
                            <th class="px-4 py-3 font-semibold">Теги</th>
                            <th class="px-4 py-3 font-semibold">Порядок</th>
                            <th class="px-4 py-3 font-semibold">Статус</th>
                            <th class="px-4 py-3 font-semibold text-right">Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="page in pages" :key="page.id" class="border-b border-gray-100 last:border-0">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="h-14 w-14 shrink-0 overflow-hidden rounded-xl bg-gray-100">
                                        <img
                                            v-if="page.main_image"
                                            :src="page.main_image.url"
                                            :alt="page.main_image.alt || page.title"
                                            class="h-full w-full object-cover"
                                        >
                                    </div>
                                    <div class="min-w-0">
                                        <div class="truncate font-medium text-brand-900">{{ page.title }}</div>
                                        <div class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-gray-500">
                                            <a :href="page.url" target="_blank" rel="noopener" class="hover:text-brand-700 hover:underline">{{ sitePath(page) }}</a>
                                            <span v-if="page.is_site_page" class="rounded-full bg-brand-50 px-2 py-0.5 text-[11px] font-light text-brand-700">страница сайта</span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    <span
                                        v-for="tag in page.tags"
                                        :key="tag.id"
                                        class="rounded-full bg-brand-50 px-2 py-0.5 text-xs text-brand-700"
                                    >
                                        {{ tag.name }}
                                    </span>
                                    <span v-if="!page.tags?.length" class="text-gray-400">—</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-gray-600">{{ page.sort_order }}</td>
                            <td class="px-4 py-3">
                                <span
                                    class="rounded-full px-2 py-0.5 text-xs font-medium"
                                    :class="page.is_published ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-500'"
                                >
                                    {{ page.is_published ? 'Опубликована' : 'Черновик' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <RouterLink
                                        :to="`/pages/${page.id}/edit`"
                                        class="rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                                    >
                                        Изменить
                                    </RouterLink>
                                    <button
                                        v-if="!page.is_site_page"
                                        type="button"
                                        class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50"
                                        :disabled="deletingId === page.id"
                                        @click="remove(page)"
                                    >
                                        {{ deletingId === page.id ? '…' : 'Удалить' }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="meta.last_page > 1" class="flex items-center justify-between border-t border-gray-100 px-4 py-3 text-sm text-gray-600">
                <span>Стр. {{ meta.current_page }} из {{ meta.last_page }} · всего {{ meta.total }}</span>
                <div class="flex gap-2">
                    <button
                        type="button"
                        class="rounded-lg border border-gray-200 px-3 py-1.5 disabled:opacity-40"
                        :disabled="meta.current_page <= 1 || loading"
                        @click="load(meta.current_page - 1)"
                    >
                        Назад
                    </button>
                    <button
                        type="button"
                        class="rounded-lg border border-gray-200 px-3 py-1.5 disabled:opacity-40"
                        :disabled="meta.current_page >= meta.last_page || loading"
                        @click="load(meta.current_page + 1)"
                    >
                        Далее
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import api from '../api';

const pages = ref([]);

/** Path of the page on the site, e.g. /pages/about. */
function sitePath(page) {
    try {
        return new URL(page.url).pathname;
    } catch {
        return page.code;
    }
}

const tags = ref([]);
const loading = ref(false);
const error = ref('');
const deletingId = ref(null);

const filters = reactive({
    q: '',
    tag: '',
});

const meta = reactive({
    current_page: 1,
    last_page: 1,
    total: 0,
});

async function loadMeta() {
    const { data } = await api.get('/pages/meta');
    tags.value = data.tags || [];
}

async function load(page = 1) {
    loading.value = true;
    error.value = '';

    try {
        const { data } = await api.get('/pages', {
            params: {
                page,
                per_page: 12,
                q: filters.q || undefined,
                tag: filters.tag || undefined,
            },
        });

        pages.value = data.data || [];
        meta.current_page = data.meta?.current_page || 1;
        meta.last_page = data.meta?.last_page || 1;
        meta.total = data.meta?.total || 0;
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось загрузить страницы.';
    } finally {
        loading.value = false;
    }
}

function resetFilters() {
    filters.q = '';
    filters.tag = '';
    load(1);
}

async function remove(page) {
    if (!window.confirm(`Удалить страницу «${page.title}»?`)) {
        return;
    }

    deletingId.value = page.id;

    try {
        await api.delete(`/pages/${page.id}`);
        await load(meta.current_page);
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось удалить страницу.';
    } finally {
        deletingId.value = null;
    }
}

onMounted(async () => {
    try {
        await loadMeta();
    } catch {
        // optional
    }

    await load(1);
});
</script>
