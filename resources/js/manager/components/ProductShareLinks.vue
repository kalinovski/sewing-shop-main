<template>
    <div>
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold text-brand-900">Ссылки для покупателей</h2>
                <p class="mt-0.5 text-xs text-gray-500">Все временные ссылки на PDF этого товара. Новую — кнопкой «поделиться» в блоке PDF справа.</p>
            </div>
            <button type="button" class="rounded-xl border border-gray-200 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50 disabled:opacity-50" :disabled="loading" @click="load">Обновить</button>
        </div>

        <p v-if="error" class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ error }}</p>
        <p v-else-if="loading && !links.length" class="mt-4 text-sm text-gray-400">Загрузка…</p>
        <p v-else-if="!links.length" class="mt-4 rounded-xl border border-dashed border-gray-200 px-4 py-6 text-center text-sm text-gray-400">
            Ссылок ещё не создавали.
        </p>

        <ul v-else class="mt-4 divide-y divide-gray-100">
            <li v-for="link in links" :key="link.id" class="py-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full px-2 py-0.5 text-[11px] font-medium" :class="STATUS[link.status].class">{{ STATUS[link.status].label }}</span>
                    <span class="text-sm text-gray-800">{{ link.file_name }}</span>
                    <span class="text-xs text-gray-500">скачиваний {{ link.downloads }} из {{ link.max_downloads }}</span>
                    <button
                        v-if="link.status === 'active'"
                        type="button"
                        class="ml-auto rounded-lg border border-gray-200 px-2.5 py-1 text-xs hover:bg-gray-50"
                        :class="copiedId === link.id ? 'text-emerald-600' : 'text-brand-800'"
                        @click="copy(link)"
                    >{{ copiedId === link.id ? '✓ Скопировано' : 'Скопировать ссылку' }}</button>
                </div>
                <div v-if="link.files.length > 1" class="mt-1 text-xs text-gray-500">В архиве: {{ link.files.join(', ') }}</div>
                <div class="mt-1 text-xs text-gray-400">
                    Создана {{ formatDate(link.created_at) }}<template v-if="link.created_by"> · {{ link.created_by }}</template>
                    · {{ link.status === 'expired' ? 'истекла' : 'действует до' }} {{ formatDate(link.expires_at) }}
                    <template v-if="link.last_downloaded_at"> · последнее скачивание {{ formatDate(link.last_downloaded_at) }}</template>
                </div>
            </li>
        </ul>
    </div>
</template>

<script setup>
import { ref, watch } from 'vue';
import api from '../api';
import { copyText } from '../utils/catalog';

const props = defineProps({
    productId: { type: [Number, String], required: true },
    /** Reloaded each time the tab is opened, so links made meanwhile show up. */
    active: { type: Boolean, default: false },
});

const STATUS = {
    active: { label: 'Действует', class: 'bg-emerald-100 text-emerald-800' },
    used: { label: 'Скачивания исчерпаны', class: 'bg-gray-100 text-gray-600' },
    expired: { label: 'Истекла', class: 'bg-gray-100 text-gray-600' },
};

const links = ref([]);
const loading = ref(false);
const error = ref('');
const copiedId = ref(null);

function formatDate(value) {
    return value
        ? new Date(value).toLocaleString('ru-RU', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })
        : '';
}

async function load() {
    loading.value = true;
    error.value = '';
    try {
        const { data } = await api.get(`/products/${props.productId}/assets/shares`);
        links.value = data.data;
    } catch {
        error.value = 'Не удалось загрузить ссылки.';
    } finally {
        loading.value = false;
    }
}

async function copy(link) {
    if (await copyText(link.url)) {
        copiedId.value = link.id;
        setTimeout(() => {
            if (copiedId.value === link.id) copiedId.value = null;
        }, 2000);
    }
}

watch(() => props.active, (active) => active && load(), { immediate: true });
</script>
