<template>
    <Teleport to="body">
        <div
            v-if="open"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
        >
            <div class="absolute inset-0 bg-black/45" @click="close"></div>

            <div class="relative flex max-h-[85vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-xl">
                <div class="border-b border-gray-100 px-5 py-4">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h2 class="text-lg font-semibold text-brand-900">{{ title }}</h2>
                            <p class="mt-1 text-sm text-gray-500">{{ hint }}</p>
                        </div>
                        <button
                            type="button"
                            class="rounded-lg border border-gray-200 px-2.5 py-1.5 text-sm text-gray-600 hover:bg-gray-50"
                            @click="close"
                        >
                            ×
                        </button>
                    </div>

                    <form class="mt-4 flex gap-2" @submit.prevent="search">
                        <input
                            v-model="query"
                            type="search"
                            placeholder="Поиск по названию, описанию или тегам"
                            class="min-w-0 flex-1 rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                        >
                        <button
                            type="submit"
                            class="rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-600"
                            :disabled="loading"
                        >
                            Найти
                        </button>
                    </form>
                </div>

                <div class="min-h-0 flex-1 overflow-y-auto px-5 py-4">
                    <p v-if="error" class="mb-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        {{ error }}
                    </p>

                    <div v-if="loading" class="py-10 text-center text-sm text-gray-500">
                        Загрузка товаров…
                    </div>

                    <div v-else-if="products.length === 0" class="py-10 text-center text-sm text-gray-500">
                        Товары не найдены.
                    </div>

                    <div v-else class="space-y-2">
                        <label
                            v-for="product in products"
                            :key="product.id"
                            class="flex cursor-pointer items-center gap-3 rounded-xl border border-gray-200 px-3 py-3 transition hover:border-brand-200 hover:bg-brand-50/40"
                            :class="{ 'border-brand-300 bg-brand-50': selectedIds.includes(product.id) }"
                        >
                            <input
                                type="checkbox"
                                class="rounded border-gray-300"
                                :checked="selectedIds.includes(product.id)"
                                @change="toggle(product.id)"
                            >
                            <div class="h-12 w-12 shrink-0 overflow-hidden rounded-lg bg-gray-100">
                                <img
                                    v-if="product.main_image"
                                    :src="product.main_image.url"
                                    :alt="product.main_image.alt || product.name"
                                    class="h-full w-full object-cover"
                                >
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="truncate text-sm font-medium text-brand-900">{{ product.name }}</div>
                                <div class="mt-0.5 truncate text-xs text-gray-500">{{ product.code }}</div>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-3 border-t border-gray-100 px-5 py-4">
                    <span class="text-sm text-gray-500">Выбрано: {{ selectedIds.length }}</span>
                    <div class="flex gap-2">
                        <button
                            type="button"
                            class="rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50"
                            @click="close"
                        >
                            Отмена
                        </button>
                        <button
                            type="button"
                            class="rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-600"
                            @click="confirm"
                        >
                            {{ confirmLabel }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<script setup>
import { ref, watch } from 'vue';
import api from '../api';

const props = defineProps({
    open: {
        type: Boolean,
        default: false,
    },
    selectedIds: {
        type: Array,
        default: () => [],
    },
    excludeId: {
        type: [Number, String, null],
        default: null,
    },
    title: { type: String, default: 'Выбор связанных товаров' },
    hint: { type: String, default: 'Отметьте товары, которые нужно связать с текущим.' },
    confirmLabel: { type: String, default: 'Добавить выбранные' },
    // Extra filters of the product list, e.g. { is_bundle: 0 }.
    filters: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['update:open', 'confirm']);

const query = ref('');
const products = ref([]);
const loading = ref(false);
const error = ref('');
const draftIds = ref([]);

function close() {
    emit('update:open', false);
}

function toggle(id) {
    if (draftIds.value.includes(id)) {
        draftIds.value = draftIds.value.filter((entry) => entry !== id);
        return;
    }

    draftIds.value = [...draftIds.value, id];
}

async function search() {
    loading.value = true;
    error.value = '';

    try {
        const { data } = await api.get('/products', {
            params: {
                per_page: 50,
                ...props.filters,
                q: query.value || undefined,
                exclude: props.excludeId || undefined,
            },
        });

        products.value = data.data || [];
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось загрузить товары.';
    } finally {
        loading.value = false;
    }
}

function confirm() {
    const selectedProducts = products.value.filter((product) => draftIds.value.includes(product.id));
    emit('confirm', {
        ids: [...draftIds.value],
        products: selectedProducts,
    });
    close();
}

watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) {
            return;
        }

        draftIds.value = [...props.selectedIds];
        query.value = '';
        search();
    },
);
</script>
