<template>
    <div v-if="open" class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black/40 p-4 sm:p-8" @mousedown.self="close">
        <div class="w-full max-w-3xl rounded-2xl bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                <h2 class="text-lg font-semibold text-brand-900">{{ productId ? 'Заполнить карточку из Etsy' : 'Товар с Etsy' }}</h2>
                <button type="button" class="rounded-lg px-2 py-1 text-xl leading-none text-gray-400 hover:bg-gray-100 hover:text-gray-700" aria-label="Закрыть" @click="close">×</button>
            </div>

            <!-- Step 1: where to read the listing from -->
            <div v-if="!preview" class="space-y-4 px-6 py-5">
                <p v-if="productId" class="text-sm font-light text-gray-600">
                    Карточка будет связана с листингом. Пустые описания заполнятся с Etsy, уже заполненные останутся как есть.
                    Фото и видео, которых ещё нет в карточке, будут добавлены.
                </p>
                <div v-if="!productId">
                    <label class="mb-1.5 block text-sm font-medium text-gray-700" for="etsy-shop">Магазин</label>
                    <select id="etsy-shop" v-model="shopId" class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500">
                        <option v-for="shop in shops" :key="shop.id" :value="shop.id">{{ shop.name }}</option>
                    </select>
                </div>

                <div class="flex gap-2">
                    <button
                        v-for="option in modes"
                        :key="option.id"
                        type="button"
                        class="rounded-xl px-3.5 py-2 text-sm font-semibold"
                        :class="mode === option.id ? 'bg-brand-700 text-white' : 'border border-gray-200 text-gray-600 hover:bg-gray-50'"
                        @click="mode = option.id"
                    >{{ option.label }}</button>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700" for="etsy-url">Ссылка на товар Etsy</label>
                    <input
                        id="etsy-url"
                        v-model.trim="url"
                        type="url"
                        placeholder="https://www.etsy.com/listing/123456789/..."
                        class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                    >
                </div>

                <div v-if="mode === 'html'">
                    <label class="mb-1.5 block text-sm font-medium text-gray-700" for="etsy-html">Код страницы</label>
                    <textarea
                        id="etsy-html"
                        v-model="html"
                        rows="8"
                        placeholder="Откройте товар на Etsy, нажмите Ctrl+U (код страницы), выделите всё (Ctrl+A), скопируйте и вставьте сюда"
                        class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 font-mono text-xs outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                    ></textarea>
                    <p class="mt-1.5 text-xs text-gray-500">Etsy блокирует автоматическую загрузку, поэтому код страницы удобнее вставить вручную.</p>
                </div>

                <p v-if="error" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ error }}</p>

                <div class="flex justify-end gap-3">
                    <button type="button" class="rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50" @click="close">Отмена</button>
                    <button
                        type="button"
                        class="rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-600 disabled:opacity-60"
                        :disabled="busy || !url || (mode === 'html' && html.length < 100)"
                        @click="parse"
                    >{{ busy ? 'Читаю…' : 'Прочитать товар' }}</button>
                </div>
            </div>

            <!-- Step 2: check and import -->
            <div v-else class="space-y-4 px-6 py-5">
                <p v-if="conflict" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    Этот товар уже есть в каталоге:
                    <RouterLink :to="`/catalog/${preview.existing.id}/edit`" class="font-semibold underline" @click="close">№ {{ preview.existing.id }} {{ preview.existing.name }}</RouterLink>
                </p>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700" for="etsy-title">Название</label>
                    <input id="etsy-title" v-model="preview.title" type="text" class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500">
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700" for="etsy-description">Описание</label>
                    <textarea id="etsy-description" v-model="preview.description" rows="6" class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500"></textarea>
                </div>

                <div>
                    <div class="mb-1.5 flex items-baseline justify-between">
                        <span class="text-sm font-medium text-gray-700">Картинки: {{ chosenImages.length }} из {{ preview.images.length }}</span>
                        <span class="text-xs text-gray-500">Нажмите на картинку, чтобы не загружать её. Первая станет обложкой.</span>
                    </div>
                    <div class="grid grid-cols-4 gap-2 sm:grid-cols-6">
                        <button
                            v-for="image in preview.images"
                            :key="image"
                            type="button"
                            class="relative aspect-square overflow-hidden rounded-xl border-2 bg-gray-100"
                            :class="skipped.has(image) ? 'border-transparent opacity-30' : 'border-brand-500'"
                            @click="toggleImage(image)"
                        >
                            <img :src="image" alt="" class="h-full w-full object-cover" loading="lazy">
                        </button>
                    </div>
                </div>

                <p v-if="preview.videos.length" class="text-sm text-gray-600">Видео: {{ preview.videos.length }} — тоже будут загружены.</p>

                <p v-if="error" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ error }}</p>

                <div class="flex justify-between gap-3">
                    <button type="button" class="rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50" @click="preview = null">← Назад</button>
                    <button
                        type="button"
                        class="rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-600 disabled:opacity-60"
                        :disabled="busy || (!productId && (!chosenImages.length || !preview.title)) || conflict"
                        @click="save"
                    >{{ busy ? 'Загружаю фото…' : productId ? 'Заполнить карточку' : 'Добавить в каталог черновиком' }}</button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import api from '../api';

const props = defineProps({
    open: { type: Boolean, default: false },
    shops: { type: Array, default: () => [] },
    defaultShopId: { type: [Number, String, null], default: null },
    // When set, the listing fills this existing product instead of creating a new one.
    productId: { type: [Number, String, null], default: null },
    initialUrl: { type: String, default: '' },
});

const emit = defineEmits(['update:open', 'saved']);

const modes = [
    { id: 'html', label: 'Вставить код страницы' },
    { id: 'url', label: 'Только ссылка' },
];

const mode = ref('html');
const shopId = ref(null);
const url = ref('');
const html = ref('');
const preview = ref(null);
const skipped = ref(new Set());
const busy = ref(false);
const error = ref('');

const conflict = computed(() => Boolean(preview.value?.existing) && String(preview.value.existing.id) !== String(props.productId || ''));
const chosenImages = computed(() => (preview.value?.images || []).filter((image) => !skipped.value.has(image)));

watch(() => props.open, (value) => {
    if (value) {
        shopId.value = props.defaultShopId || props.shops[0]?.id || null;
        url.value = props.initialUrl || url.value;
        error.value = '';
    }
});

function close() {
    emit('update:open', false);
    preview.value = null;
    url.value = '';
    html.value = '';
    skipped.value = new Set();
    error.value = '';
}

function toggleImage(image) {
    const next = new Set(skipped.value);
    next.has(image) ? next.delete(image) : next.add(image);
    skipped.value = next;
}

function messageOf(e, fallback) {
    return e.response?.data?.message
        || Object.values(e.response?.data?.errors || {})[0]?.[0]
        || fallback;
}

async function parse() {
    busy.value = true;
    error.value = '';

    try {
        const { data } = await api.post('/products/etsy/parse', {
            url: url.value,
            html: mode.value === 'html' ? html.value : null,
        });
        preview.value = { ...data.data, images: data.data.images || [], videos: data.data.videos || [] };
        skipped.value = new Set();
    } catch (e) {
        error.value = messageOf(e, 'Не удалось прочитать товар.');

        if (/403|заблокир/i.test(error.value)) {
            error.value += ' Вставьте код страницы вручную.';
            mode.value = 'html';
        }
    } finally {
        busy.value = false;
    }
}

async function save() {
    busy.value = true;
    error.value = '';

    try {
        if (props.productId) {
            const { data } = await api.post(`/products/${props.productId}/etsy/fill`, {
                url: preview.value.url,
                title: preview.value.title,
                description: preview.value.description,
                images: chosenImages.value,
                videos: preview.value.videos,
            }, { timeout: 300000 });
            emit('saved', data);
            close();

            return;
        }
        const { data } = await api.post('/products/etsy/import', {
            shop_id: shopId.value,
            url: preview.value.url,
            title: preview.value.title,
            description: preview.value.description,
            images: chosenImages.value,
            videos: preview.value.videos,
        });
        emit('saved', data);
        close();
    } catch (e) {
        error.value = messageOf(e, 'Не удалось добавить товар.');
    } finally {
        busy.value = false;
    }
}
</script>
