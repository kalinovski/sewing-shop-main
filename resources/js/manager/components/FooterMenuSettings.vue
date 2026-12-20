<template>
    <div>
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-sm font-normal text-brand-900">Меню в подвале</h2>
                <p class="mt-1 max-w-2xl text-sm font-light text-gray-500">
                    Колонки и ссылки в подвале сайта. Перетаскивайте ссылки за значок слева — внутри колонки и между колонками.
                    Заголовки и подписи пишите по-английски: на других языках сайт подставит перевод, если он есть.
                </p>
            </div>
            <a :href="siteUrl" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-sm font-light text-brand-700 hover:underline">
                Посмотреть на сайте <UiIcon name="external" size="h-3.5 w-3.5" />
            </a>
        </div>

        <p v-if="loading" class="mt-4 text-sm font-light text-gray-400">Загрузка…</p>
        <template v-else>
            <draggable
                v-model="columns"
                item-key="key"
                handle=".fm-col-grip"
                ghost-class="opacity-40"
                :animation="150"
                class="mt-5 grid gap-4 md:grid-cols-2 2xl:grid-cols-4"
            >
                <template #item="{ element: column, index: c }">
                    <div class="flex flex-col rounded-2xl border border-gray-200 bg-gray-50/60 p-3">
                        <div class="flex items-center gap-1.5">
                            <span class="fm-col-grip cursor-grab text-gray-300 hover:text-brand-600 active:cursor-grabbing" title="Перетащить колонку"><UiIcon name="grip" size="h-4 w-4" /></span>
                            <input v-model="column.title" :class="inputClass" class="!py-2" maxlength="60" placeholder="Заголовок колонки">
                            <button type="button" class="rounded-lg p-2 text-gray-400 hover:bg-red-50 hover:text-red-600" title="Удалить колонку" @click="removeColumn(c)">
                                <UiIcon name="trash" size="h-4 w-4" />
                            </button>
                        </div>

                        <draggable
                            v-model="column.items"
                            item-key="key"
                            group="footer-links"
                            handle=".fm-grip"
                            ghost-class="opacity-40"
                            :animation="150"
                            class="mt-2 min-h-[48px] flex-1 space-y-1.5"
                        >
                            <template #item="{ element: item, index: i }">
                                <div class="rounded-xl border border-gray-200 bg-white p-2">
                                    <div class="flex items-center gap-1.5">
                                        <span class="fm-grip cursor-grab text-gray-300 hover:text-brand-600 active:cursor-grabbing" title="Перетащить"><UiIcon name="grip" size="h-4 w-4" /></span>
                                        <UiIcon :name="typeIcon(item)" size="h-4 w-4 shrink-0 text-brand-700" />
                                        <span class="min-w-0 flex-1 truncate text-sm font-light text-gray-800">{{ itemTitle(item) }}</span>
                                        <button type="button" class="rounded p-1 text-gray-400 hover:text-brand-700" :title="open === item.key ? 'Свернуть' : 'Настроить'" @click="open = open === item.key ? null : item.key">
                                            <UiIcon name="pen" size="h-3.5 w-3.5" />
                                        </button>
                                        <button type="button" class="rounded p-1 text-gray-400 hover:text-red-600" title="Убрать" @click="column.items.splice(i, 1)">
                                            <UiIcon name="close" size="h-3.5 w-3.5" />
                                        </button>
                                    </div>
                                    <div class="mt-0.5 truncate pl-[46px] text-[11px] font-light" :class="itemWarning(item) ? 'text-amber-600' : 'text-gray-400'">
                                        {{ itemWarning(item) || itemHint(item) }}
                                    </div>

                                    <div v-if="open === item.key" class="mt-2 space-y-2 border-t border-gray-100 pt-2">
                                        <select v-if="item.type === 'system'" v-model="item.link" :class="inputClass" class="!py-2">
                                            <option v-for="link in systemLinks" :key="link.key" :value="link.key">{{ link.name }}</option>
                                        </select>
                                        <select v-if="item.type === 'page'" v-model="item.code" :class="inputClass" class="!py-2">
                                            <option v-for="page in pages" :key="page.code" :value="page.code">{{ page.title }}{{ page.published ? '' : ' (скрыта)' }}</option>
                                        </select>
                                        <input v-if="item.type === 'url'" v-model="item.url" :class="inputClass" class="!py-2" maxlength="300" placeholder="https://… или /shop">
                                        <input
                                            v-if="['system', 'page', 'url'].includes(item.type)"
                                            v-model="item.label"
                                            :class="inputClass"
                                            class="!py-2"
                                            maxlength="80"
                                            :placeholder="item.type === 'url' ? 'Подпись (обязательно)' : `Подпись, по умолчанию «${defaultLabel(item)}»`"
                                        >
                                        <label v-if="item.type === 'url'" class="flex items-center gap-2 text-xs font-light text-gray-600">
                                            <input v-model="item.new_tab" type="checkbox" class="rounded border-gray-300"> Открывать в новой вкладке
                                        </label>
                                        <label v-if="item.type === 'categories'" class="flex items-center gap-2 text-xs font-light text-gray-600">
                                            Показывать не больше
                                            <input v-model.number="item.limit" type="number" min="1" max="20" :class="inputClass" class="!w-20 !py-1.5">
                                            разделов
                                        </label>
                                        <p v-if="item.type === 'social'" class="text-xs font-light text-gray-500">
                                            Ссылки берутся из «Настройки → Контакты» в том же порядке.
                                        </p>
                                    </div>
                                </div>
                            </template>
                        </draggable>

                        <select
                            class="mt-2 w-full rounded-xl border border-dashed border-gray-300 bg-white px-3 py-2 text-sm font-light text-brand-700 outline-none hover:border-brand-400"
                            :value="''"
                            @change="addItem(column, $event.target.value); $event.target.value = ''"
                        >
                            <option value="" disabled>+ Добавить ссылку…</option>
                            <option value="page">Страница сайта</option>
                            <option value="system">Раздел сайта (каталог, блог, условия…)</option>
                            <option value="url">Свой адрес</option>
                            <option value="categories">Разделы каталога (автоматически)</option>
                            <option value="social">Соцсети из контактов (автоматически)</option>
                        </select>
                    </div>
                </template>
            </draggable>

            <button
                v-if="columns.length < 6"
                type="button"
                class="mt-3 inline-flex items-center gap-1 text-sm font-light text-brand-700 hover:underline"
                @click="addColumn"
            >
                <UiIcon name="plus" size="h-4 w-4" /> Добавить колонку
            </button>

            <div class="mt-6 flex flex-wrap items-center gap-3">
                <button type="button" class="rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-normal text-white hover:bg-brand-600 disabled:opacity-50" :disabled="saving" @click="save()">
                    {{ saving ? 'Сохранение…' : 'Сохранить' }}
                </button>
                <button
                    v-if="!isDefault"
                    type="button"
                    class="rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-light text-gray-600 hover:bg-gray-50 disabled:opacity-50"
                    :disabled="saving"
                    @click="reset"
                >
                    Вернуть исходный подвал
                </button>
                <span v-if="message" class="text-sm font-light text-emerald-700">{{ message }}</span>
                <span v-if="error" class="text-sm font-light text-red-600">{{ error }}</span>
            </div>
            <p class="mt-2 text-[11px] font-light text-gray-400">
                Скрытые страницы и пустые колонки на сайте не показываются. «Подарочные сертификаты» видны, только когда включены продажи.
            </p>
        </template>
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import draggable from 'vuedraggable';
import api from '../api';
import UiIcon from './UiIcon.vue';

const inputClass = 'w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2.5 text-sm font-light outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100';

const siteUrl = `${window.location.origin}/`;
const loading = ref(true);
const saving = ref(false);
const message = ref('');
const error = ref('');
const columns = ref([]);
const systemLinks = ref([]);
const pages = ref([]);
const isDefault = ref(true);
const open = ref(null);
let nextKey = 0;

// The server item {type, key, label…} uses "key" for the system link; in the editor "key" is the
// row id for drag and drop, so the system link lives in "link".
function toEditor(item) {
    const row = { ...item, key: `i${++nextKey}` };
    if (item.type === 'system') row.link = item.key;
    return row;
}

function toServer(item) {
    const { key, link, ...rest } = item;
    return item.type === 'system' ? { ...rest, key: link } : rest;
}

function fill(data) {
    systemLinks.value = data.system_links;
    pages.value = data.pages;
    isDefault.value = data.is_default;
    columns.value = data.columns.map((column) => ({
        key: `c${++nextKey}`,
        title: column.title,
        items: column.items.map(toEditor),
    }));
}

function systemLink(item) {
    return systemLinks.value.find((link) => link.key === item.link);
}

function pageOf(item) {
    return pages.value.find((page) => page.code === item.code);
}

function defaultLabel(item) {
    if (item.type === 'system') return systemLink(item)?.label || '';
    if (item.type === 'page') return pageOf(item)?.title || '';
    return '';
}

function itemTitle(item) {
    if (item.type === 'categories') return 'Разделы каталога';
    if (item.type === 'social') return 'Соцсети';
    return item.label || defaultLabel(item) || 'Без подписи';
}

function itemHint(item) {
    if (item.type === 'system') return systemLink(item)?.name || '';
    if (item.type === 'page') return `Страница: ${pageOf(item)?.title || item.code}`;
    if (item.type === 'url') return item.url || 'адрес не задан';
    if (item.type === 'categories') return `Автоматически, до ${item.limit}`;
    return 'Автоматически из контактов';
}

function itemWarning(item) {
    if (item.type === 'page') {
        const page = pageOf(item);
        if (!page) return 'Страница не найдена — на сайте не покажется';
        if (!page.published) return 'Страница скрыта — на сайте не покажется';
    }
    if (item.type === 'url' && (!item.url || !item.label)) return 'Нужны адрес и подпись';
    return '';
}

function typeIcon(item) {
    return { system: 'layers', page: 'page', url: 'external', categories: 'grid', social: 'share' }[item.type] || 'page';
}

function addItem(column, type) {
    if (!type) return;
    const defaults = {
        system: { link: systemLinks.value[0]?.key, label: '' },
        page: { code: pages.value[0]?.code, label: '' },
        url: { url: '', label: '', new_tab: false },
        categories: { limit: 8 },
        social: {},
    };
    const row = { type, key: `i${++nextKey}`, ...defaults[type] };
    column.items.push(row);
    if (!['categories', 'social'].includes(type)) open.value = row.key;
}

function addColumn() {
    columns.value.push({ key: `c${++nextKey}`, title: '', items: [] });
}

function removeColumn(index) {
    const column = columns.value[index];
    if (column.items.length && !window.confirm(`Удалить колонку «${column.title || 'без заголовка'}» вместе со ссылками?`)) return;
    columns.value.splice(index, 1);
}

async function save(payload = null) {
    saving.value = true;
    message.value = '';
    error.value = '';
    try {
        const { data } = await api.put('/settings/footer-menu', payload || {
            columns: columns.value.map((column) => ({ title: column.title, items: column.items.map(toServer) })),
        });
        fill(data);
        open.value = null;
        message.value = data.message;
    } catch (e) {
        const data = e?.response?.data;
        error.value = (data?.errors && Object.values(data.errors).flat()[0]) || data?.message || 'Не удалось сохранить.';
    } finally {
        saving.value = false;
    }
}

function reset() {
    if (window.confirm('Вернуть подвал к исходному виду? Ваши колонки и ссылки будут заменены.')) save({ reset: true });
}

onMounted(async () => {
    try {
        fill((await api.get('/settings/footer-menu')).data);
    } catch {
        error.value = 'Не удалось загрузить меню подвала.';
    } finally {
        loading.value = false;
    }
});
</script>
