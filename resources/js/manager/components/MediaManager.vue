<template>
    <div class="space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-sm font-semibold text-brand-900">Медиа</h2>
                <p class="mt-1 text-sm text-gray-500">
                    {{ description }}
                </p>
            </div>
            <label
                v-if="!atLimit"
                class="inline-flex cursor-pointer items-center justify-center rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-600"
            >
                {{ uploading ? 'Загрузка…' : 'Добавить файл' }}
                <input
                    type="file"
                    class="hidden"
                    :accept="accept"
                    :disabled="uploading"
                    @change="onUpload"
                >
            </label>
            <span
                v-else
                class="rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-medium text-gray-500"
            >
                Лимит: {{ maxFiles }} фото
            </span>
        </div>

        <p v-if="error" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ error }}</p>

        <div v-if="loading" class="rounded-2xl border border-gray-200 bg-gray-50 p-8 text-center text-sm text-gray-500">
            Загрузка медиа…
        </div>

        <div v-else-if="!media.length" class="rounded-2xl border border-dashed border-gray-300 bg-gray-50 p-8 text-center text-sm text-gray-500">
            Пока нет медиафайлов.
        </div>

        <draggable
            v-else
            v-model="media"
            item-key="id"
            class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4"
            ghost-class="opacity-40"
            drag-class="shadow-lg"
            :animation="180"
            handle=".media-drag-handle"
            @end="persistOrder"
        >
            <template #item="{ element: item }">
                <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white">
                    <div class="media-drag-handle relative aspect-square cursor-grab bg-gray-100 active:cursor-grabbing">
                        <video
                            v-if="item.type === 'video'"
                            :src="item.url"
                            class="pointer-events-none h-full w-full object-cover"
                            muted
                            playsinline
                        ></video>
                        <img
                            v-else
                            :src="item.url"
                            :alt="item.alt || 'Медиа'"
                            class="pointer-events-none h-full w-full object-cover"
                            draggable="false"
                        >
                        <span
                            v-if="item.role === 'main'"
                            class="absolute left-2 top-2 rounded-full bg-brand-700 px-2 py-0.5 text-[11px] font-semibold text-white"
                        >
                            Главное
                        </span>
                        <span class="absolute right-2 top-2 rounded-full bg-black/45 px-2 py-0.5 text-[11px] font-semibold text-white">
                            ⋮⋮
                        </span>
                    </div>

                    <div class="space-y-2 p-3">
                        <input
                            :value="item.alt || ''"
                            type="text"
                            placeholder="Alt-текст"
                            class="w-full rounded-lg border border-gray-200 px-2.5 py-1.5 text-xs outline-none focus:border-brand-500"
                            @change="updateAlt(item, $event.target.value)"
                        >

                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-if="item.type === 'image' && item.role !== 'main'"
                                type="button"
                                class="rounded-lg border border-gray-200 px-2 py-1 text-[11px] font-semibold text-gray-700 hover:bg-gray-50"
                                @click="setMain(item)"
                            >
                                Сделать главным
                            </button>
                            <button
                                type="button"
                                class="rounded-lg border border-red-200 px-2 py-1 text-[11px] font-semibold text-red-600 hover:bg-red-50"
                                @click="remove(item)"
                            >
                                Удалить
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </draggable>
    </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import draggable from 'vuedraggable';
import api from '../api';

const props = defineProps({
    apiBase: {
        type: String,
        required: true,
    },
    description: {
        type: String,
        default: 'Картинки и видео. Перетащите карточки, чтобы изменить порядок.',
    },
    maxFiles: {
        type: Number,
        default: null,
    },
    accept: {
        type: String,
        default: 'image/jpeg,image/png,image/webp,image/gif,video/mp4',
    },
});

const media = ref([]);
const loading = ref(false);
const uploading = ref(false);
const error = ref('');
const savingOrder = ref(false);

const mediaUrl = computed(() => `${props.apiBase}/media`);
const atLimit = computed(() => props.maxFiles != null && media.value.length >= props.maxFiles);

async function loadMedia() {
    loading.value = true;
    error.value = '';

    try {
        const { data } = await api.get(mediaUrl.value);
        media.value = data.data || data || [];
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось загрузить медиа.';
    } finally {
        loading.value = false;
    }
}

async function onUpload(event) {
    const file = event.target.files?.[0];
    event.target.value = '';

    if (!file) {
        return;
    }

    if (props.maxFiles != null && media.value.length >= props.maxFiles) {
        error.value = `Можно загрузить не больше ${props.maxFiles} файлов.`;
        return;
    }

    uploading.value = true;
    error.value = '';

    const body = new FormData();
    body.append('file', file);

    try {
        const { data } = await api.post(mediaUrl.value, body, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        const item = data.data || data;
        media.value = [...media.value, item];
    } catch (e) {
        error.value = e.response?.data?.message
            || Object.values(e.response?.data?.errors || {})[0]?.[0]
            || 'Не удалось загрузить файл.';
    } finally {
        uploading.value = false;
    }
}

async function updateAlt(item, alt) {
    try {
        const { data } = await api.put(`${mediaUrl.value}/${item.id}`, { alt });
        const updated = data.data || data;
        media.value = media.value.map((entry) => (entry.id === item.id ? updated : entry));
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось обновить alt.';
    }
}

async function setMain(item) {
    try {
        await api.post(`${mediaUrl.value}/${item.id}/main`);
        media.value = media.value.map((entry) => ({
            ...entry,
            role: entry.id === item.id ? 'main' : (entry.role === 'main' ? 'gallery' : entry.role),
        }));
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось назначить главное фото.';
    }
}

async function persistOrder() {
    if (savingOrder.value || !media.value.length) {
        return;
    }

    savingOrder.value = true;
    error.value = '';

    try {
        const { data } = await api.put(`${mediaUrl.value}/reorder`, {
            order: media.value.map((item) => item.id),
        });

        if (data.media) {
            media.value = data.media;
        }
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось сохранить порядок.';
        await loadMedia();
    } finally {
        savingOrder.value = false;
    }
}

async function remove(item) {
    if (!window.confirm('Удалить этот медиафайл?')) {
        return;
    }

    try {
        await api.delete(`${mediaUrl.value}/${item.id}`);
        media.value = media.value.filter((entry) => entry.id !== item.id);
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось удалить файл.';
    }
}

onMounted(loadMedia);

watch(
    () => props.apiBase,
    (value, previous) => {
        if (value && value !== previous) {
            loadMedia();
        }
    },
);
</script>
