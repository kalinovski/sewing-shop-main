<template>
    <div class="space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-sm font-semibold text-brand-900">Медиа</h2>
            </div>
            <div class="flex flex-wrap gap-2">
                <button
                    v-if="selectedIds.length"
                    type="button"
                    class="rounded-xl border border-gray-200 px-3 py-2.5 text-sm text-gray-600 hover:bg-gray-50"
                    @click="selectedIds = []"
                >Снять выделение</button>
                <button
                    type="button"
                    class="rounded-xl border border-sky-300 bg-sky-50 px-4 py-2.5 text-sm font-semibold text-sky-800 hover:bg-sky-100 disabled:opacity-50"
                    :disabled="!selectedIds.length || saving"
                    title="Отметьте картинки галочкой. На iPhone откроется «Поделиться» → «Сохранить изображения»"
                    @click="saveSelected"
                >{{ saving ? 'Готовлю…' : `В галерею (${selectedIds.length})` }}</button>
                <button
                    type="button"
                    class="rounded-xl border border-violet-300 bg-violet-50 px-4 py-2.5 text-sm font-normal text-violet-800 hover:bg-violet-100 disabled:opacity-50"
                    :disabled="!selectedImageIds.length || promoBusy"
                    title="Отметьте картинки галочкой: по каждой Gemini сделает промо-фото по промпту из «Настроек»; новое фото становится главным и первым в списке"
                    @click="generatePromo"
                >{{ promoBusy ? promoLabel : `Промо-фото (${selectedImageIds.length})` }}</button>
                <button
                    type="button"
                    class="rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 disabled:opacity-60"
                    :disabled="uploading"
                    @click="pasteFromClipboard"
                >Из буфера</button>
                <label class="inline-flex cursor-pointer items-center justify-center rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-600">
                    {{ uploading ? uploadLabel : 'Добавить файлы' }}
                    <input
                        type="file"
                        class="hidden"
                        multiple
                        accept="image/jpeg,image/png,image/webp,image/gif,video/mp4"
                        :disabled="uploading"
                        @change="onUpload"
                    >
                </label>
            </div>
        </div>

        <div
            class="rounded-2xl border-2 border-dashed px-4 py-3 text-center text-sm transition"
            :class="dropActive ? 'border-brand-500 bg-brand-50 text-brand-700' : 'border-gray-200 text-gray-400'"
            @dragover.prevent="onDragOver"
            @dragleave="dropActive = false"
            @drop.prevent="onDrop"
        >
            Перетащите фото или mp4 сюда
        </div>
        <p v-if="hint" class="text-sm text-gray-500">{{ hint }}</p>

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
                <div class="overflow-hidden rounded-2xl border bg-white" :class="selectedIds.includes(item.id) ? 'border-sky-500 ring-2 ring-sky-100' : 'border-gray-200'">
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
                            class="h-full w-full object-cover"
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
                        <button
                            v-if="item.type === 'image'"
                            type="button"
                            class="absolute bottom-2 left-2 flex h-6 w-6 items-center justify-center rounded-full border-2 text-xs font-bold shadow"
                            :class="selectedIds.includes(item.id) ? 'border-sky-600 bg-sky-600 text-white' : 'border-white bg-white/80 text-transparent'"
                            :aria-label="selectedIds.includes(item.id) ? 'Снять отметку' : 'Отметить'"
                            @mousedown.stop
                            @click.stop="toggleSelected(item.id)"
                        >✓</button>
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
                            <a
                                :href="item.url"
                                target="_blank"
                                rel="noopener"
                                class="rounded-lg border border-gray-200 px-2 py-1 text-[11px] font-normal text-gray-700 hover:bg-gray-50"
                                title="Открыть в новой вкладке в полном размере"
                            >Открыть</a>
                            <a
                                :href="item.url"
                                :download="downloadName(item)"
                                class="rounded-lg border border-gray-200 px-2 py-1 text-[11px] font-normal text-gray-700 hover:bg-gray-50"
                                title="Скачать оригинал"
                            >Скачать</a>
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
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import draggable from 'vuedraggable';
import api from '../api';
import { saveImagesToGallery } from '../utils/catalog';

const props = defineProps({
    productId: {
        type: [Number, String],
        required: true,
    },
    // Ctrl+V is caught only while the media tab is on screen.
    active: {
        type: Boolean,
        default: true,
    },
});

const media = ref([]);
const loading = ref(false);
const uploading = ref(false);
const error = ref('');
const savingOrder = ref(false);

async function loadMedia() {
    loading.value = true;
    error.value = '';

    try {
        const { data } = await api.get(`/products/${props.productId}/media`);
        media.value = data.data || data || [];
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось загрузить медиа.';
    } finally {
        loading.value = false;
    }
}

const ACCEPTED = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'video/mp4'];
const uploadLabel = ref('');
const selectedIds = ref([]);
const saving = ref(false);
const dropActive = ref(false);
const hint = ref('');

/** Uploads files one by one, in the order given; each new file goes to the end of the gallery. */
async function uploadFiles(files) {
    const list = files.filter((file) => ACCEPTED.includes(file.type));
    const skipped = files.length - list.length;

    if (!list.length) {
        error.value = 'Подходят только картинки jpg/png/webp/gif и видео mp4.';

        return;
    }

    uploading.value = true;
    error.value = '';
    hint.value = '';
    const failed = [];

    for (const [index, file] of list.entries()) {
        uploadLabel.value = `Загрузка ${index + 1} из ${list.length}…`;
        const body = new FormData();
        body.append('file', file, file.name || `clipboard-${Date.now()}.png`);

        try {
            const { data } = await api.post(`/products/${props.productId}/media`, body, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            media.value = [...media.value, data.data || data];
        } catch (e) {
            failed.push(`${file.name || 'файл'}: ${e.response?.data?.message || Object.values(e.response?.data?.errors || {})[0]?.[0] || 'ошибка'}`);
        }
    }

    uploading.value = false;
    if (failed.length) {
        error.value = `Не загрузились: ${failed.join('; ')}`;
    }
    if (skipped) {
        hint.value = `Пропущено файлов неподходящего типа: ${skipped}.`;
    }
}

async function onUpload(event) {
    const files = Array.from(event.target.files || []);
    event.target.value = '';
    await uploadFiles(files);
}

function onDragOver(event) {
    // Only files from the computer, not tiles being reordered.
    if (Array.from(event.dataTransfer?.types || []).includes('Files')) {
        dropActive.value = true;
    }
}

async function onDrop(event) {
    dropActive.value = false;
    await uploadFiles(Array.from(event.dataTransfer?.files || []));
}

function onWindowPaste(event) {
    if (!props.active) {
        return;
    }

    const target = event.target;
    if (target instanceof HTMLElement && (target.closest('input, textarea, [contenteditable="true"]'))) {
        return;
    }

    const files = Array.from(event.clipboardData?.files || []);
    if (files.length) {
        event.preventDefault();
        uploadFiles(files);
    }
}

async function pasteFromClipboard() {
    try {
        const items = await navigator.clipboard.read();
        const files = [];

        for (const item of items) {
            const type = item.types.find((entry) => entry.startsWith('image/'));
            if (type) {
                const blob = await item.getType(type);
                files.push(new File([blob], `clipboard-${Date.now()}-${files.length + 1}.${type.split('/')[1]}`, { type }));
            }
        }

        if (!files.length) {
            hint.value = 'В буфере нет картинки. Скопируйте фото и нажмите ещё раз или Ctrl+V на этой странице.';

            return;
        }

        await uploadFiles(files);
    } catch {
        hint.value = 'Браузер не дал прочитать буфер. Нажмите Ctrl+V на этой странице (⌘V на Mac).';
    }
}

const promoBusy = ref(false);
const promoLabel = ref('');
const selectedImageIds = computed(() => media.value
    .filter((item) => item.type === 'image' && selectedIds.value.includes(item.id))
    .map((item) => item.id));

/** One Gemini request per selected image (~20–40 s each); results go to the end of the gallery. */
async function generatePromo() {
    const ids = [...selectedImageIds.value];
    if (!ids.length) {
        return;
    }

    promoBusy.value = true;
    error.value = '';
    hint.value = '';
    const failed = [];
    let done = 0;

    for (const [index, id] of ids.entries()) {
        promoLabel.value = `Промо-фото ${index + 1} из ${ids.length}…`;
        try {
            const { data } = await api.post(`/products/${props.productId}/media/${id}/promo`, {}, { timeout: 300000 });
            const created = data.data || data;
            // The server makes it the main photo and puts it first.
            media.value = [
                created,
                ...media.value.map((entry) => ({ ...entry, role: entry.role === 'main' ? 'gallery' : entry.role })),
            ];
            done++;
        } catch (e) {
            failed.push(e.response?.data?.message || 'ошибка');
        }
    }

    promoBusy.value = false;
    selectedIds.value = [];
    hint.value = `Готово промо-фото: ${done} из ${ids.length}. Последнее стало главным и стоит первым.`;
    if (failed.length) {
        error.value = `Не получилось: ${[...new Set(failed)].join('; ')}`;
    }
}

function downloadName(item) {
    const ext = (item.path || item.url || '').split('?')[0].split('.').pop() || 'jpg';
    return `product-${props.productId}-${item.id}.${ext}`;
}

function toggleSelected(id) {
    selectedIds.value = selectedIds.value.includes(id)
        ? selectedIds.value.filter((entry) => entry !== id)
        : [...selectedIds.value, id];
}

async function saveSelected() {
    // In gallery order, not in click order.
    const urls = media.value.filter((item) => selectedIds.value.includes(item.id)).map((item) => item.url);
    saving.value = true;
    error.value = '';

    try {
        const result = await saveImagesToGallery(urls);
        if (result === 'downloaded') {
            hint.value = `Скачано картинок: ${urls.length}.`;
        }
    } catch {
        error.value = 'Не удалось сохранить картинки. На iPhone: «Поделиться» → «Сохранить изображение».';
    } finally {
        saving.value = false;
    }
}

async function updateAlt(item, alt) {
    try {
        const { data } = await api.put(`/products/${props.productId}/media/${item.id}`, { alt });
        const updated = data.data || data;
        media.value = media.value.map((entry) => (entry.id === item.id ? updated : entry));
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось обновить alt.';
    }
}

async function setMain(item) {
    try {
        await api.post(`/products/${props.productId}/media/${item.id}/main`);
        // The main photo goes first right away (the server renumbers the order the same way).
        const updated = media.value.map((entry) => ({
            ...entry,
            role: entry.id === item.id ? 'main' : (entry.role === 'main' ? 'gallery' : entry.role),
        }));
        media.value = [
            ...updated.filter((entry) => entry.id === item.id),
            ...updated.filter((entry) => entry.id !== item.id),
        ].map((entry, index) => ({ ...entry, sort_order: index }));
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
        const { data } = await api.put(`/products/${props.productId}/media/reorder`, {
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
        await api.delete(`/products/${props.productId}/media/${item.id}`);
        media.value = media.value.filter((entry) => entry.id !== item.id);
        selectedIds.value = selectedIds.value.filter((entry) => entry !== item.id);
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось удалить файл.';
    }
}

onMounted(() => {
    loadMedia();
    window.addEventListener('paste', onWindowPaste);
});

onBeforeUnmount(() => window.removeEventListener('paste', onWindowPaste));

watch(
    () => props.productId,
    (id, previous) => {
        if (id && id !== previous) {
            loadMedia();
        }
    },
);
</script>
