<template>
    <div>
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold text-brand-900">Категории</h2>
                <p class="mt-1 text-xs font-light text-gray-500">
                    Разделы магазина. Порядок здесь — порядок плиток на главной и в меню сайта.
                    Без своего фото на плитке показывается фото самого продаваемого товара раздела.
                </p>
            </div>
            <button
                type="button"
                class="rounded-xl bg-brand-700 px-4 py-2 text-sm font-normal text-white hover:bg-brand-600 disabled:opacity-50"
                :disabled="editingId === 'new'"
                @click="startCreate"
            >+ Добавить раздел</button>
        </div>

        <p v-if="error" class="mt-3 text-sm text-red-600">{{ error }}</p>
        <p v-if="notice" class="mt-3 text-sm text-emerald-700">{{ notice }}</p>
        <p v-if="loading" class="mt-4 text-sm font-light text-gray-500">Загрузка…</p>

        <ul v-else class="mt-4 space-y-2">
            <li v-if="editingId === 'new'" class="rounded-xl border border-brand-300 bg-brand-50/40 p-4">
                <div class="mb-3 text-sm font-normal text-brand-900">Новый раздел</div>
                <CategoryFields v-model="draft" :errors="fieldErrors" />
                <div class="mt-4 flex items-center gap-3">
                    <button type="button" class="rounded-xl bg-brand-700 px-4 py-2 text-sm font-normal text-white hover:bg-brand-600 disabled:opacity-50" :disabled="busy" @click="create">
                        {{ busy ? 'Сохранение…' : 'Создать' }}
                    </button>
                    <button type="button" class="text-sm text-gray-500 hover:underline" @click="cancelEdit">Отмена</button>
                </div>
            </li>

            <li
                v-for="(item, index) in items"
                :key="item.id"
                class="rounded-xl border bg-white"
                :class="editingId === item.id ? 'border-brand-300' : 'border-gray-200'"
            >
                <div class="flex items-center gap-3 p-3">
                    <div class="flex flex-col">
                        <button type="button" class="px-1 text-xs leading-none text-gray-400 hover:text-brand-700 disabled:opacity-30" title="Выше" :disabled="index === 0 || busy" @click="move(index, -1)">▲</button>
                        <button type="button" class="px-1 text-xs leading-none text-gray-400 hover:text-brand-700 disabled:opacity-30" title="Ниже" :disabled="index === items.length - 1 || busy" @click="move(index, 1)">▼</button>
                    </div>

                    <div class="h-14 w-[74px] shrink-0 overflow-hidden rounded-lg bg-gray-100">
                        <img v-if="item.photo_url" :src="item.photo_url" alt="" class="h-full w-full object-cover">
                        <div v-else class="flex h-full w-full items-center justify-center text-center text-[10px] font-light leading-tight text-gray-400">авто<br>из товаров</div>
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="truncate text-sm font-normal text-gray-800">{{ item.name }}</span>
                            <span v-if="!item.is_active" class="rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-light text-gray-500">выключен</span>
                        </div>
                        <div class="mt-0.5 truncate text-xs font-light text-gray-400">
                            /collections/{{ item.code }} · {{ item.products_count }} {{ plural(item.products_count) }}
                        </div>
                    </div>

                    <a :href="item.url" target="_blank" rel="noopener" class="hidden text-xs font-light text-gray-500 hover:text-brand-700 sm:inline" title="Открыть на сайте">на сайте ↗</a>
                    <button type="button" class="text-xs text-brand-700 hover:underline" @click="editingId === item.id ? cancelEdit() : startEdit(item)">
                        {{ editingId === item.id ? 'Свернуть' : 'Изменить' }}
                    </button>
                </div>

                <div v-if="editingId === item.id" class="border-t border-gray-100 p-4">
                    <div class="grid gap-5 md:grid-cols-[220px_minmax(0,1fr)]">
                        <div>
                            <div class="mb-1.5 text-sm font-normal text-gray-700">Фото на главной</div>
                            <div
                                class="relative aspect-[4/3] overflow-hidden rounded-xl border-2 border-dashed bg-gray-50"
                                :class="dragOver ? 'border-brand-500 bg-brand-50' : 'border-gray-200'"
                                @dragover.prevent="dragOver = true"
                                @dragleave.prevent="dragOver = false"
                                @drop.prevent="onDrop(item, $event)"
                            >
                                <img v-if="item.photo_url" :src="item.photo_url" alt="" class="h-full w-full object-cover">
                                <div v-else class="flex h-full w-full items-center justify-center p-3 text-center text-xs font-light text-gray-400">
                                    Перетащите фото сюда или нажмите «Загрузить»
                                </div>
                                <div v-if="uploading" class="absolute inset-0 flex items-center justify-center bg-white/70 text-xs text-gray-600">Загрузка…</div>
                            </div>
                            <div class="mt-2 flex flex-wrap gap-3 text-xs">
                                <label class="cursor-pointer text-brand-700 hover:underline">
                                    {{ item.photo_url ? 'Заменить' : 'Загрузить' }}
                                    <input type="file" accept="image/jpeg,image/png,image/webp" class="hidden" @change="onPick(item, $event)">
                                </label>
                                <button v-if="item.photo_url" type="button" class="text-gray-500 hover:text-red-600" :disabled="uploading" @click="removePhoto(item)">Убрать фото</button>
                            </div>
                            <p class="mt-1 text-[11px] font-light text-gray-400">Плитка 4:3, лучше от 1200×900. Текст ложится на нижнюю часть фото.</p>
                        </div>

                        <div>
                            <CategoryFields v-model="draft" :errors="fieldErrors" />
                            <div class="mt-4 flex flex-wrap items-center gap-3">
                                <button type="button" class="rounded-xl bg-brand-700 px-4 py-2 text-sm font-normal text-white hover:bg-brand-600 disabled:opacity-50" :disabled="busy" @click="saveEdit(item)">
                                    {{ busy ? 'Сохранение…' : 'Сохранить' }}
                                </button>
                                <button type="button" class="text-sm text-gray-500 hover:underline" @click="cancelEdit">Отмена</button>
                                <button
                                    v-if="item.products_count === 0"
                                    type="button"
                                    class="ml-auto text-sm text-gray-400 hover:text-red-600"
                                    :disabled="busy"
                                    @click="remove(item)"
                                >Удалить раздел</button>
                                <span v-else class="ml-auto text-xs font-light text-gray-400">Раздел с товарами можно только выключить</span>
                            </div>
                        </div>
                    </div>
                </div>
            </li>
        </ul>
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import api from '../api';
import CategoryFields from './CategoryFields.vue';

const items = ref([]);
const loading = ref(true);
const error = ref('');
const notice = ref('');
const editingId = ref(null);
const draft = ref(emptyDraft());
const fieldErrors = ref({});
const busy = ref(false);
const uploading = ref(false);
const dragOver = ref(false);

function emptyDraft() {
    return { name: '', code: '', description: '', is_active: true, meta_title: '', meta_description: '' };
}

function plural(n) {
    const mod10 = n % 10;
    const mod100 = n % 100;
    if (mod10 === 1 && mod100 !== 11) return 'товар';
    if (mod10 >= 2 && mod10 <= 4 && (mod100 < 12 || mod100 > 14)) return 'товара';
    return 'товаров';
}

function fail(e, fallback) {
    fieldErrors.value = e.response?.data?.errors || {};
    error.value = e.response?.data?.message || fallback;
}

function reset() {
    error.value = '';
    notice.value = '';
    fieldErrors.value = {};
}

async function load() {
    try {
        const { data } = await api.get('/categories');
        items.value = data.data || [];
    } catch (e) {
        error.value = 'Не удалось загрузить категории';
    } finally {
        loading.value = false;
    }
}

function startCreate() {
    reset();
    draft.value = emptyDraft();
    editingId.value = 'new';
}

function startEdit(item) {
    reset();
    draft.value = {
        name: item.name,
        code: item.code,
        description: item.description || '',
        is_active: item.is_active,
        meta_title: item.meta_title || '',
        meta_description: item.meta_description || '',
    };
    editingId.value = item.id;
}

function cancelEdit() {
    editingId.value = null;
    fieldErrors.value = {};
}

async function create() {
    busy.value = true;
    reset();
    try {
        const { data } = await api.post('/categories', draft.value);
        items.value.push(data.data);
        editingId.value = data.data.id;
        startEdit(data.data);
        notice.value = 'Раздел создан. Добавьте фото и привяжите товары в их форме («Цена и разделы»).';
    } catch (e) {
        fail(e, 'Не удалось создать раздел');
    } finally {
        busy.value = false;
    }
}

async function saveEdit(item) {
    if (item.code !== draft.value.code && !window.confirm(`Адрес раздела изменится на /collections/${draft.value.code || '…'}.\nСтарые ссылки на раздел перестанут открываться. Продолжить?`)) {
        return;
    }
    busy.value = true;
    reset();
    try {
        const { data } = await api.put(`/categories/${item.id}`, draft.value);
        Object.assign(item, data.data);
        editingId.value = null;
        notice.value = 'Сохранено.';
    } catch (e) {
        fail(e, 'Не удалось сохранить раздел');
    } finally {
        busy.value = false;
    }
}

async function move(index, delta) {
    const target = index + delta;
    const list = [...items.value];
    [list[index], list[target]] = [list[target], list[index]];
    items.value = list;
    busy.value = true;
    reset();
    try {
        await api.put('/categories/reorder', { ids: list.map((i) => i.id) });
    } catch (e) {
        fail(e, 'Не удалось сохранить порядок');
        await load();
    } finally {
        busy.value = false;
    }
}

async function remove(item) {
    if (!window.confirm(`Удалить раздел «${item.name}»? Это нельзя отменить.`)) return;
    busy.value = true;
    reset();
    try {
        await api.delete(`/categories/${item.id}`);
        items.value = items.value.filter((i) => i.id !== item.id);
        editingId.value = null;
    } catch (e) {
        fail(e, 'Не удалось удалить раздел');
    } finally {
        busy.value = false;
    }
}

async function upload(item, file) {
    if (!file) return;
    if (!/\.(jpe?g|png|webp)$/i.test(file.name)) {
        error.value = 'Допустимы изображения jpg, png или webp.';
        return;
    }
    uploading.value = true;
    reset();
    try {
        const body = new FormData();
        body.append('file', file);
        const { data } = await api.post(`/categories/${item.id}/photo`, body);
        Object.assign(item, data.data);
    } catch (e) {
        fail(e, 'Не удалось загрузить фото');
    } finally {
        uploading.value = false;
    }
}

function onPick(item, event) {
    upload(item, event.target.files?.[0]);
    event.target.value = '';
}

function onDrop(item, event) {
    dragOver.value = false;
    upload(item, event.dataTransfer?.files?.[0]);
}

async function removePhoto(item) {
    if (!window.confirm('Убрать фото раздела? На главной снова будет фото товара.')) return;
    uploading.value = true;
    reset();
    try {
        const { data } = await api.delete(`/categories/${item.id}/photo`);
        Object.assign(item, data.data);
    } catch (e) {
        fail(e, 'Не удалось убрать фото');
    } finally {
        uploading.value = false;
    }
}

onMounted(load);
</script>
