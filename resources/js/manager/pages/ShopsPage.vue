<template>
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between" :class="{ 'sm:justify-end': embedded }">
            <div v-if="!embedded">
                <h1 class="text-2xl font-semibold text-brand-900">Магазины</h1>
                <p class="mt-1 text-sm text-gray-500">Студии на главной — название, описание, слоган, CTA и фото.</p>
            </div>
            <RouterLink
                to="/shops/create"
                class="inline-flex items-center justify-center rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-600"
            >
                Добавить магазин
            </RouterLink>
        </div>

        <div v-if="error" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ error }}
        </div>

        <div v-if="loading" class="rounded-2xl border border-gray-200 bg-white p-8 text-sm text-gray-500">
            Загрузка магазинов…
        </div>

        <div v-else-if="shops.length === 0" class="rounded-2xl border border-dashed border-gray-300 bg-white p-8 text-sm text-gray-500">
            Магазинов пока нет.
        </div>

        <div v-else class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="border-b border-gray-100 bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Магазин</th>
                            <th class="px-4 py-3 font-semibold">Слоган</th>
                            <th class="px-4 py-3 font-semibold">Товары</th>
                            <th class="px-4 py-3 font-semibold">Статус</th>
                            <th class="px-4 py-3 font-semibold text-right">Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="shop in shops" :key="shop.id" class="border-b border-gray-100 last:border-0">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="h-14 w-14 shrink-0 overflow-hidden rounded-xl bg-gray-100">
                                        <img
                                            v-if="shop.media?.[0]"
                                            :src="shop.media[0].url"
                                            :alt="shop.name"
                                            class="h-full w-full object-cover"
                                        >
                                    </div>
                                    <div class="min-w-0">
                                        <div class="truncate font-medium text-brand-900">{{ shop.name }}</div>
                                        <div class="mt-0.5 text-xs text-gray-500">
                                            {{ shop.code }}
                                            <span v-if="shop.is_default" class="ml-1 text-brand-600">· default</span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-gray-600">{{ shop.tagline || '—' }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ shop.products_count ?? 0 }}</td>
                            <td class="px-4 py-3">
                                <span
                                    class="rounded-full px-2 py-0.5 text-xs font-medium"
                                    :class="shop.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-500'"
                                >
                                    {{ shop.is_active ? 'Активен' : 'Выключен' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-2">
                                    <RouterLink
                                        :to="`/shops/${shop.id}/edit`"
                                        class="rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                                    >
                                        Изменить
                                    </RouterLink>
                                    <button
                                        v-if="!shop.is_default"
                                        type="button"
                                        class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50"
                                        @click="remove(shop)"
                                    >
                                        Удалить
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import api from '../api';

// embedded: shown as a section of Настройки, which gives the title.
defineProps({ embedded: { type: Boolean, default: false } });

const shops = ref([]);
const loading = ref(false);
const error = ref('');

async function load() {
    loading.value = true;
    error.value = '';

    try {
        const { data } = await api.get('/shops');
        shops.value = data.data || data || [];
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось загрузить магазины.';
    } finally {
        loading.value = false;
    }
}

async function remove(shop) {
    if (!window.confirm(`Удалить магазин «${shop.name}»?`)) {
        return;
    }

    try {
        await api.delete(`/shops/${shop.id}`);
        shops.value = shops.value.filter((entry) => entry.id !== shop.id);
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось удалить магазин.';
    }
}

onMounted(load);
</script>
