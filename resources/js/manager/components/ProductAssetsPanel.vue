<template>
    <div class="space-y-4">
        <!-- What the bundle consists of; its products' files are shown in the blocks below. -->
        <section v-if="bundle" class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-sm font-medium text-brand-900">
                    Товары бандла
                    <span class="font-light text-gray-400">{{ bundleItems.length || '' }}</span>
                </h2>
                <button
                    type="button"
                    class="rounded-xl border border-gray-200 px-3 py-1.5 text-sm font-normal text-brand-800 hover:border-brand-500 hover:bg-brand-50 disabled:opacity-50"
                    :disabled="loading || savingBundle"
                    @click="pickerOpen = true"
                >{{ savingBundle ? 'Сохраняю…' : 'Привязать товар' }}</button>
            </div>

            <ul v-if="bundleItems.length" class="mt-3 divide-y divide-gray-100">
                <li v-for="item in bundleItems" :key="item.id" class="flex items-center gap-3 py-2.5">
                    <div class="h-10 w-10 shrink-0 overflow-hidden rounded-lg bg-gray-100">
                        <img v-if="item.thumb" :src="item.thumb" alt="" class="h-full w-full object-cover" loading="lazy">
                    </div>
                    <div class="min-w-0 flex-1">
                        <a :href="`/manager/catalog/${item.id}/edit`" target="_blank" class="block truncate text-sm font-normal text-gray-800 hover:text-brand-700" :title="item.name">{{ item.short_name }}</a>
                        <div v-if="missingFiles(item)" class="text-xs font-light text-red-600">{{ missingFiles(item) }}</div>
                    </div>
                    <span class="shrink-0 text-sm font-light text-gray-600">{{ item.is_free ? 'Бесплатно' : `$${item.price.toFixed(2)}` }}</span>
                    <button
                        type="button"
                        class="shrink-0 rounded-lg px-2 py-1.5 text-gray-400 hover:bg-red-50 hover:text-red-600 disabled:opacity-50"
                        title="Убрать из бандла"
                        aria-label="Убрать из бандла"
                        :disabled="savingBundle"
                        @click="saveBundle(bundleItems.filter((entry) => entry.id !== item.id).map((entry) => entry.id))"
                    ><UiIcon name="close" size="h-4 w-4" /></button>
                </li>
            </ul>
            <p v-else-if="!loading" class="mt-3 text-sm font-light text-gray-400">Товары не привязаны.</p>
            <p v-if="bundleError" class="mt-2 text-sm font-light text-red-600">{{ bundleError }}</p>

            <ProductRelatedPicker
                v-model:open="pickerOpen"
                :selected-ids="bundleItems.map((item) => item.id)"
                :exclude-id="productId"
                :filters="pickerFilters"
                title="Товары бандла"
                hint="Отметьте товары, из которых состоит бандл. Показаны только товары того же магазина."
                confirm-label="Сохранить"
                @confirm="saveBundle($event.ids)"
            />
        </section>

        <section
            v-for="block in blocks"
            :key="block.kind"
            class="rounded-2xl border bg-white p-5 shadow-sm transition"
            :class="blockBorder(block)"
            @dragenter.prevent="onDragEnter(block)"
            @dragover.prevent="onDragOver($event)"
            @dragleave="onDragLeave(block)"
            @drop.prevent="onDrop(block, $event)"
        >
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-sm font-medium text-brand-900">
                    <button type="button" class="inline-flex items-center gap-1.5 hover:text-brand-700" :aria-expanded="!collapsed[block.kind]" @click="collapsed[block.kind] = !collapsed[block.kind]">
                        <span class="inline-block w-3 text-xs text-gray-400 transition-transform" :class="collapsed[block.kind] ? '' : 'rotate-90'">▶</span>
                        {{ block.title }}
                        <span class="font-light text-gray-400">{{ assets[block.kind].length + includedFor(block.kind).length || '' }}</span>
                    </button>
                </h2>
                <button
                    v-if="block.kind === 'pdf' && assets.pdf.length"
                    type="button"
                    class="ml-auto inline-flex h-[34px] w-[34px] items-center justify-center rounded-xl border border-gray-200 text-brand-800 hover:border-brand-500 hover:bg-brand-50"
                    title="Временная ссылка для покупателя"
                    aria-label="Поделиться: временная ссылка для покупателя"
                    @click="openShare"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3" /><circle cx="6" cy="12" r="3" /><circle cx="18" cy="19" r="3" /><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4" /></svg>
                </button>
                <label class="inline-flex cursor-pointer items-center rounded-xl border border-gray-200 px-3 py-1.5 text-sm font-normal text-brand-800 hover:border-brand-500 hover:bg-brand-50">
                    Загрузить
                    <input type="file" class="hidden" multiple :accept="block.accept" @change="onPick(block, $event)">
                </label>
            </div>

            <template v-if="!collapsed[block.kind]">
            <ul v-if="assets[block.kind].length || includedFor(block.kind).length || queueFor(block.kind).length" class="mt-3 divide-y divide-gray-100">
                <li
                    v-for="asset in assets[block.kind]"
                    :key="asset.id"
                    class="flex items-center gap-3 py-2.5"
                >
                    <span
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-[10px] font-normal uppercase text-gray-500"
                    >
                        {{ extension(asset.name) }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="truncate text-sm font-normal text-gray-800" :title="asset.name">{{ asset.name }}</div>
                        <div class="text-xs font-light text-gray-500">
                            {{ asset.size_label }}
                            <template v-if="asset.file_created_at"> · <span :title="fileDatesTitle(asset)">создан {{ formatDateTime(asset.file_created_at) }}</span></template>
                            <template v-else-if="asset.file_modified_at"> · <span :title="fileDatesTitle(asset)">изменён {{ formatDateTime(asset.file_modified_at) }}</span></template>
                            · <span title="Когда файл загружен на сайт">загружен {{ formatDate(asset.uploaded_at) }}</span>
                        </div>
                    </div>
                    <button
                        v-if="block.kind === 'pdf' && asset.view_url"
                        type="button"
                        class="shrink-0 rounded-lg border border-gray-200 px-3 py-1.5 text-sm font-normal text-brand-800 hover:border-brand-500 hover:bg-brand-50"
                        @click="previewId = asset.id"
                    >Просмотр</button>
                    <a
                        :href="asset.download_url"
                        class="shrink-0 rounded-lg bg-brand-700 px-3 py-1.5 text-sm font-normal text-white hover:bg-brand-600"
                        download
                        @click.stop
                    >Скачать</a>
                    <button
                        type="button"
                        class="shrink-0 rounded-lg px-2 py-1.5 text-sm font-light text-gray-400 hover:bg-red-50 hover:text-red-600"
                        title="Удалить файл"
                        :disabled="deletingId === asset.id"
                        @click.stop="remove(block, asset)"
                    >✕</button>
                </li>
                <!-- Files of the bundle's products: can be opened and downloaded, but deleted only in their own product. -->
                <li v-for="asset in includedFor(block.kind)" :key="`included-${asset.id}`" class="flex items-center gap-3 py-2.5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-[10px] font-normal uppercase text-gray-500">
                        {{ extension(asset.name) }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="truncate text-sm font-normal text-gray-800" :title="asset.name">{{ asset.name }}</div>
                        <div class="truncate text-xs font-light text-gray-500" :title="`Файл товара «${asset.productName}»`">{{ asset.size_label }} · из «{{ asset.productName }}»</div>
                    </div>
                    <button
                        v-if="block.kind === 'pdf' && asset.view_url"
                        type="button"
                        class="shrink-0 rounded-lg border border-gray-200 px-3 py-1.5 text-sm font-normal text-brand-800 hover:border-brand-500 hover:bg-brand-50"
                        @click="previewId = asset.id"
                    >Просмотр</button>
                    <a
                        :href="asset.download_url"
                        class="shrink-0 rounded-lg bg-brand-700 px-3 py-1.5 text-sm font-normal text-white hover:bg-brand-600"
                        download
                    >Скачать</a>
                </li>
                <li v-for="item in queueFor(block.kind)" :key="item.key" class="py-2.5">
                    <div class="flex items-center justify-between gap-3 text-sm">
                        <span class="truncate font-normal text-gray-700">{{ item.file.name }}</span>
                        <span class="shrink-0 font-light" :class="item.error ? 'text-red-600' : 'text-gray-500'">
                            {{ item.error ? 'ошибка' : (item.started ? `${item.progress}%` : 'в очереди') }}
                        </span>
                    </div>
                    <div v-if="!item.error" class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-gray-100">
                        <div class="h-full rounded-full bg-brand-600 transition-all" :style="{ width: `${item.progress}%` }"></div>
                    </div>
                    <p v-else class="mt-1 text-xs font-light text-red-600">
                        {{ item.error }}
                        <button v-if="item.uploadId" type="button" class="ml-1 underline" @click="retry(item)">продолжить с {{ item.progress }}%</button>
                        <button type="button" class="ml-1 underline" @click="dismiss(item)">скрыть</button>
                    </p>
                </li>
            </ul>

            <p v-else-if="loading" class="mt-3 text-sm font-light text-gray-400">Загрузка…</p>
            </template>

            <!-- Drop zone: always there (folded blocks too) — files dragged from Explorer / Total Commander land here; a click opens the picker. -->
            <label
                class="mt-3 flex cursor-pointer items-center justify-center gap-2.5 rounded-xl border-2 border-dashed text-center text-sm font-light transition"
                :class="[
                    dropKind === block.kind ? 'border-brand-500 bg-white text-brand-800' : 'border-gray-200 text-gray-400 hover:border-brand-300 hover:text-brand-700',
                    collapsed[block.kind] ? 'px-3 py-2.5' : 'px-3 py-5',
                ]"
            >
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15V4m0 0-4 4m4-4 4 4" /><path d="M4 15v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3" /></svg>
                <span>
                    <template v-if="dropKind === block.kind">Отпустите, чтобы загрузить в «{{ block.title }}»</template>
                    <template v-else>{{ block.empty }} <span class="whitespace-nowrap">или нажмите, чтобы выбрать</span></template>
                </span>
                <input type="file" class="hidden" multiple :accept="block.accept" @change="onPick(block, $event)">
            </label>

            <p v-if="errors[block.kind]" class="mt-2 text-sm font-light text-red-600">{{ errors[block.kind] }}</p>
        </section>

        <!-- Temporary download link for a buyer: one PDF as it is, several as a zip. -->
        <Teleport to="body">
            <div v-if="share.open" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @click.self="closeShare">
                <div class="w-full max-w-lg rounded-2xl bg-white shadow-xl">
                    <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-5 py-4">
                        <div>
                            <h2 class="text-base font-semibold text-brand-900">Ссылка для покупателя</h2>
                            <p class="mt-0.5 text-xs text-gray-500">
                                Действует {{ share.days }} {{ plural(share.days, 'день', 'дня', 'дней') }}
                                и {{ share.downloads }} {{ plural(share.downloads, 'скачивание', 'скачивания', 'скачиваний') }}.
                                Несколько файлов уйдут одним ZIP-архивом.
                            </p>
                        </div>
                        <button type="button" class="rounded-lg px-2 py-1 text-xl text-gray-400 hover:bg-gray-100 hover:text-gray-700" aria-label="Закрыть" @click="closeShare">×</button>
                    </div>

                    <ul class="max-h-[50vh] divide-y divide-gray-100 overflow-y-auto px-5 py-2">
                        <li v-for="asset in assets.pdf" :key="asset.id">
                            <label class="flex cursor-pointer items-center gap-3 py-2.5">
                                <input v-model="share.ids" type="checkbox" :value="asset.id" class="rounded border-gray-300">
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm text-gray-800" :title="asset.name">{{ asset.name }}</span>
                                    <span class="text-xs font-light text-gray-500">{{ asset.size_label }}</span>
                                </span>
                            </label>
                        </li>
                    </ul>

                    <div v-if="share.result" class="mx-5 mb-3 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2.5 text-sm">
                        <div class="font-medium text-emerald-800">{{ share.copied ? 'Ссылка скопирована' : 'Ссылка готова' }}</div>
                        <input
                            :value="share.result.url"
                            readonly
                            class="mt-1.5 w-full rounded-lg border border-emerald-200 bg-white px-2.5 py-1.5 text-xs text-gray-700"
                            @focus="$event.target.select()"
                        >
                        <div class="mt-1 text-xs text-emerald-800">
                            {{ share.result.file_name }} · до {{ formatDate(share.result.expires_at) }} · скачиваний: {{ share.result.max_downloads }}
                        </div>
                    </div>
                    <p v-if="share.error" class="mx-5 mb-3 text-sm text-red-600">{{ share.error }}</p>

                    <div class="flex items-center gap-3 border-t border-gray-100 px-5 py-3">
                        <span class="text-xs text-gray-500">
                            {{ share.ids.length ? `Выбрано: ${share.ids.length}${share.ids.length > 1 ? ' — будет ZIP' : ''}` : 'Отметьте файлы' }}
                        </span>
                        <button
                            type="button"
                            class="ml-auto rounded-xl bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-600 disabled:opacity-50"
                            :disabled="!share.ids.length || share.busy"
                            @click="createShare"
                        >{{ share.busy ? (share.ids.length > 1 ? 'Собираю архив…' : 'Создаю…') : 'Скопировать ссылку' }}</button>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- PDF viewer in a popup, opened by «Просмотр». -->
        <Teleport to="body">
            <div
                v-if="previewAsset"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4"
                @click.self="previewId = null"
            >
                <PdfPreview
                    :key="previewAsset.id"
                    :url="previewAsset.view_url || previewAsset.download_url"
                    :title="previewAsset.name"
                    height="calc(92vh - 2.75rem)"
                    closable
                    class="w-full max-w-5xl shadow-2xl"
                    @close="previewId = null"
                />
            </div>
        </Teleport>

        <p class="px-1 text-xs font-light text-gray-400">
            Файлы хранятся в закрытом хранилище и скачиваются только из админки.
        </p>
    </div>
</template>

<script setup>
import { computed, defineAsyncComponent, h, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { onBeforeRouteLeave } from 'vue-router';
import api from '../api';
import { copyText } from '../utils/catalog';
import ProductRelatedPicker from './ProductRelatedPicker.vue';
import UiIcon from './UiIcon.vue';
// pdf.js is heavy: loaded only when a product has a PDF to show.
// If it cannot load, say so instead of showing nothing.
const PdfPreview = defineAsyncComponent({
    loader: () => import('./PdfPreview.vue'),
    loadingComponent: { render: () => h('p', { class: 'mt-3 text-sm font-light text-gray-400' }, 'Загрузка превью…') },
    errorComponent: { props: ['error'], render() { return h('p', { class: 'mt-3 text-sm font-light text-red-600' }, `Превью PDF не загрузилось: ${this.error?.message || 'ошибка'}. Обновите страницу (Ctrl+F5).`); } },
    delay: 0,
    onError(error, retry, fail) {
        console.error('PDF preview failed to load', error);
        fail();
    },
});
const props = defineProps({
    productId: { type: [Number, String], required: true },
    // The product is a bundle: show its products and their files too.
    bundle: { type: Boolean, default: false },
});

/** Each request carries one 2 MB piece, well under PHP's and the web server's body limits. */
const CHUNK_SIZE = 2 * 1024 * 1024;

const blocks = [
    // PDF first: they are looked at often; the sources are touched rarely.
    { kind: 'pdf', title: 'PDF', accept: '.pdf,application/pdf', ext: 'pdf', empty: 'Перетащите сюда PDF' },
    { kind: 'source', title: 'Исходники', accept: '.cdr', ext: 'cdr', empty: 'Перетащите сюда файлы .cdr' },
    { kind: 'other', title: 'Другие файлы', accept: '', ext: '', empty: 'Перетащите сюда любые файлы' },
];

const assets = reactive({ source: [], pdf: [], other: [] });
const errors = reactive({ source: '', pdf: '', other: '' });
const loading = ref(false);
// Bundle contents: products with their own pdf / source files.
const bundleItems = ref([]);
const shopId = ref(null);
const pickerFilters = computed(() => ({ is_bundle: 0, per_page: 100, ...(shopId.value ? { shop_ids: [shopId.value] } : { include_unknown: 1 }) }));
const pickerOpen = ref(false);
const savingBundle = ref(false);
const bundleError = ref('');

function includedFor(kind) {
    if (!props.bundle || kind === 'other') return [];

    return bundleItems.value.flatMap((item) => item[kind].map((asset) => ({ ...asset, productName: item.short_name })));
}

function missingFiles(item) {
    const missing = [!item.pdf.length && 'PDF', !item.source.length && 'исходников'].filter(Boolean);

    return missing.length ? `Нет ${missing.join(' и ')}` : '';
}

async function saveBundle(ids) {
    const productId = props.productId;
    savingBundle.value = true;
    bundleError.value = '';
    try {
        await api.put(`/products/${productId}/bundle-items`, { product_ids: ids });
        if (productId === props.productId) await load();
    } catch (error) {
        bundleError.value = messageOf(error, 'Не удалось сохранить товары бандла.');
    } finally {
        savingBundle.value = false;
    }
}
// "Other files" are touched rarely: folded until clicked (or until a file is dropped there).
const collapsed = reactive({ pdf: false, source: false, other: true });
// Share popup: which PDFs go into a new temporary link, and the last link made.
const share = reactive({ open: false, ids: [], busy: false, result: null, copied: false, error: '', days: 10, downloads: 3 });

function plural(n, one, few, many) {
    const mod10 = n % 10;
    const mod100 = n % 100;
    if (mod10 === 1 && mod100 !== 11) return one;
    if (mod10 >= 2 && mod10 <= 4 && (mod100 < 10 || mod100 >= 20)) return few;

    return many;
}

function openShare() {
    Object.assign(share, { open: true, ids: [], busy: false, result: null, copied: false, error: '' });
}

function closeShare() {
    if (!share.busy) share.open = false;
}

async function createShare() {
    share.busy = true;
    share.error = '';
    share.result = null;
    try {
        const { data } = await api.post(`/products/${props.productId}/assets/share`, { asset_ids: share.ids });
        share.result = data;
        share.copied = await copyText(data.url);
    } catch (error) {
        share.error = messageOf(error, 'Не удалось создать ссылку.');
    } finally {
        share.busy = false;
    }
}

// PDF open in the popup viewer, if any.
const previewId = ref(null);
function onKey(event) {
    if (event.key === 'Escape') {
        previewId.value = null;
        closeShare();
    }
}
window.addEventListener('keydown', onKey);
const previewAsset = computed(() => [...assets.pdf, ...includedFor('pdf')].find((asset) => asset.id === previewId.value) || null);
const deletingId = ref(null);
const dropKind = ref('');
const queue = ref([]);
let running = false;
let disposed = false;

function queueFor(kind) {
    return queue.value.filter((item) => item.kind === kind);
}

function extension(name) {
    const ext = String(name).split('.').pop();

    return ext && ext !== name ? ext.slice(0, 4) : 'файл';
}

function formatDate(value) {
    return value ? new Date(value).toLocaleDateString('ru-RU', { day: 'numeric', month: 'short', year: 'numeric' }) : '';
}

// PDF and sources are required: red frame while missing, green once there. "Other files" stay neutral.
function blockBorder(block) {
    const width = block.kind === 'other' ? '' : 'border-2 ';
    if (dropKind.value === block.kind) return `${width}border-brand-500 bg-brand-50`;
    if (block.kind === 'other' || loading.value) return `${width}border-gray-200`;

    return assets[block.kind].length + includedFor(block.kind).length ? 'border-2 border-emerald-400' : 'border-2 border-red-400';
}

function formatDateTime(value) {
    return value ? new Date(value).toLocaleString('ru-RU', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '';
}

function fileDatesTitle(asset) {
    const lines = [];
    if (asset.file_created_at) lines.push(`Создан: ${formatDateTime(asset.file_created_at)}`);
    if (asset.file_modified_at) lines.push(`Изменён: ${formatDateTime(asset.file_modified_at)}`);
    lines.push(`Загружен на сайт: ${formatDateTime(asset.uploaded_at)}`);

    return lines.join('\n');
}

function messageOf(error, fallback) {
    const data = error?.response?.data;
    const first = data?.errors ? Object.values(data.errors).flat()[0] : null;

    return first || data?.message || fallback;
}

async function load() {
    loading.value = true;
    errors.source = '';
    errors.pdf = '';
    errors.other = '';
    try {
        const { data } = await api.get(`/products/${props.productId}/assets`);
        assets.source = data.data.source;
        assets.pdf = data.data.pdf;
        assets.other = data.data.other;
        bundleItems.value = data.bundle_items || [];
        shopId.value = data.shop_id;
        if (data.share) {
            share.days = data.share.days;
            share.downloads = data.share.downloads;
        }
    } catch (error) {
        errors.pdf = messageOf(error, 'Не удалось загрузить список файлов.');
    } finally {
        loading.value = false;
    }
}

function enqueue(block, files) {
    errors[block.kind] = '';
    collapsed[block.kind] = false;
    for (const file of files) {
        if (block.ext && file.name.split('.').pop().toLowerCase() !== block.ext) {
            errors[block.kind] = block.kind === 'source'
                ? `«${file.name}» — не .cdr. Такие файлы загружайте в «Другие файлы».`
                : `«${file.name}» — не PDF, в этот блок можно только .pdf`;
            continue;
        }
        queue.value.push({
            key: `${Date.now()}-${Math.random()}`,
            kind: block.kind,
            productId: props.productId,
            file,
            progress: 0,
            started: false,
            error: '',
        });
    }
    run();
}

function onPick(block, event) {
    enqueue(block, Array.from(event.target.files || []));
    event.target.value = '';
}

// dragenter/dragleave fire for every child element: count them so the highlight does not flicker.
const dragDepth = reactive({ source: 0, pdf: 0, other: 0 });

function hasFiles(event) {
    return Array.from(event?.dataTransfer?.types || []).includes('Files');
}

function onDragEnter(block) {
    dragDepth[block.kind] += 1;
    dropKind.value = block.kind;
}

function onDragOver(event) {
    if (event.dataTransfer) event.dataTransfer.dropEffect = 'copy';
}

function onDragLeave(block) {
    dragDepth[block.kind] = Math.max(0, dragDepth[block.kind] - 1);
    if (dragDepth[block.kind] === 0 && dropKind.value === block.kind) {
        dropKind.value = '';
    }
}

// A file let go slightly outside a block must not make the browser open it instead of the admin.
function guardWindowDrop(event) {
    if (hasFiles(event)) {
        event.preventDefault();
        if (event.type === 'drop') {
            dropKind.value = '';
            Object.keys(dragDepth).forEach((kind) => { dragDepth[kind] = 0; });
        }
    }
}
window.addEventListener('dragover', guardWindowDrop);
window.addEventListener('drop', guardWindowDrop);

function onDrop(block, event) {
    dropKind.value = '';
    dragDepth[block.kind] = 0;
    enqueue(block, Array.from(event.dataTransfer?.files || []));
}

async function run() {
    if (running) {
        return;
    }
    running = true;
    while (!disposed) {
        const item = queue.value.find((entry) => !entry.started && !entry.error);
        if (!item) {
            break;
        }
        await upload(item);
    }
    running = false;
}

async function upload(item) {
    item.started = true;
    const { file } = item;
    const total = Math.max(1, Math.ceil(file.size / CHUNK_SIZE));
    // A resumed upload keeps its id and goes on from the first piece the server has not confirmed.
    item.uploadId ||= newUploadId();
    item.nextIndex ||= 0;
    const uploadId = item.uploadId;

    try {
        for (let index = item.nextIndex; index < total; index++) {
            if (disposed) {
                return;
            }
            const body = new FormData();
            body.append('kind', item.kind);
            body.append('upload_id', uploadId);
            body.append('name', file.name);
            body.append('size', String(file.size));
            body.append('chunk_size', String(CHUNK_SIZE));
            body.append('index', String(index));
            body.append('total', String(total));
            if (index === total - 1 && file.lastModified) {
                body.append('last_modified', String(file.lastModified));
            }
            body.append('chunk', file.slice(index * CHUNK_SIZE, (index + 1) * CHUNK_SIZE), 'chunk');

            const { data } = await sendWithRetry(item.productId, body);
            item.nextIndex = index + 1;
            item.progress = Math.round(((index + 1) / total) * 100);

            if (data.done && String(item.productId) === String(props.productId)) {
                assets[item.kind].push(data.data);
            }
        }
        queue.value = queue.value.filter((entry) => entry !== item);
    } catch (error) {
        item.error = uploadError(error);
        // The server threw the pieces away (size mismatch, not a PDF…): resuming makes no sense.
        if (error?.response?.status === 422) {
            item.uploadId = null;
            item.nextIndex = 0;
        }
    }
}

/** Say what actually broke, so a failure can be told apart: timeout, lost connection, unreadable file, server. */
function uploadError(error) {
    const status = error?.response?.status;
    if (status === 422 || status === 413) {
        return messageOf(error, 'Сервер не принял файл.');
    }
    if (status === 419) {
        return 'Сессия истекла — обновите страницу и продолжите.';
    }
    if (status) {
        return messageOf(error, `Ошибка сервера (${status}).`);
    }
    if (error?.name === 'NotReadableError' || /not ?readable|could not be read/i.test(error?.message || '')) {
        return 'Браузер не смог прочитать файл: его изменили или он открыт в другой программе.';
    }
    if (error?.code === 'ECONNABORTED') {
        return 'Сервер не ответил вовремя.';
    }

    return `Связь с сервером прервалась${error?.message ? ` (${error.message})` : ''}.`;
}

function retry(item) {
    item.error = '';
    item.started = false;
    run();
}

/** A dropped connection on one piece should not lose a 70 MB upload: retry it a few times, waiting longer each time. */
async function sendWithRetry(productId, body) {
    let lastError;
    for (let attempt = 0; attempt < 5; attempt++) {
        try {
            return await api.post(`/products/${productId}/assets/chunk`, body, { timeout: 120000 });
        } catch (error) {
            lastError = error;
            if (error?.response && error.response.status < 500) {
                throw error;
            }
            await new Promise((resolve) => setTimeout(resolve, 1500 * (attempt + 1)));
        }
    }
    throw lastError;
}

function newUploadId() {
    if (window.crypto?.randomUUID) {
        return window.crypto.randomUUID();
    }
    const bytes = window.crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    const hex = Array.from(bytes, (b) => b.toString(16).padStart(2, '0')).join('');

    return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
}

function dismiss(item) {
    queue.value = queue.value.filter((entry) => entry !== item);
}

async function remove(block, asset) {
    if (!window.confirm(`Удалить файл «${asset.name}»? Его нельзя будет восстановить.`)) {
        return;
    }
    deletingId.value = asset.id;
    errors[block.kind] = '';
    try {
        await api.delete(`/products/${props.productId}/assets/${asset.id}`);
        assets[block.kind] = assets[block.kind].filter((entry) => entry.id !== asset.id);
    } catch (error) {
        errors[block.kind] = messageOf(error, 'Не удалось удалить файл.');
    } finally {
        deletingId.value = null;
    }
}

function warnBeforeLeave(event) {
    if (queue.value.some((item) => !item.error)) {
        event.preventDefault();
        event.returnValue = '';
    }
}

window.addEventListener('beforeunload', warnBeforeLeave);
onBeforeRouteLeave(() => {
    if (queue.value.some((item) => !item.error)) {
        return window.confirm('Файлы ещё загружаются. Уйти со страницы и прервать загрузку?');
    }

    return true;
});
onBeforeUnmount(() => {
    disposed = true;
    window.removeEventListener('beforeunload', warnBeforeLeave);
    window.removeEventListener('keydown', onKey);
    window.removeEventListener('dragover', guardWindowDrop);
    window.removeEventListener('drop', guardWindowDrop);
});

watch(() => props.productId, load, { immediate: true });
</script>
