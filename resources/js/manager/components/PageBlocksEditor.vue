<template>
    <div class="flex flex-col gap-3">
        <!-- Toolbar -->
        <div class="flex flex-wrap items-center gap-2">
            <div ref="addBox" class="relative">
                <button type="button" class="inline-flex items-center gap-1.5 rounded-xl bg-brand-700 px-3.5 py-2 text-sm font-normal text-white hover:bg-brand-600" @click="addOpen = !addOpen">
                    <UiIcon name="plus" size="h-4 w-4" /> Добавить блок
                </button>
                <div v-if="addOpen" class="absolute left-0 top-full z-30 mt-1 w-72 rounded-xl border border-gray-200 bg-white p-1.5 shadow-lg">
                    <button
                        v-for="(meta, type) in BLOCK_TYPES"
                        :key="type"
                        type="button"
                        class="flex w-full items-start gap-3 rounded-lg px-3 py-2 text-left hover:bg-brand-50"
                        @click="addBlock(type)"
                    >
                        <UiIcon :name="meta.icon" size="mt-0.5 h-4 w-4 text-brand-700" />
                        <span>
                            <span class="block text-sm font-normal text-gray-800">{{ meta.label }}</span>
                            <span class="block text-xs font-light text-gray-500">{{ meta.hint }}</span>
                        </span>
                    </button>
                </div>
            </div>

            <SegmentedControl
                v-model="device"
                :options="[{ value: 'desktop', label: 'Компьютер', icon: 'monitor' }, { value: 'mobile', label: 'Телефон', icon: 'phone' }]"
            />

            <div class="ml-auto flex flex-wrap items-center gap-3">
                <span class="text-xs font-light" :class="error ? 'text-red-600' : dirty ? 'text-amber-700' : 'text-gray-400'">
                    {{ error || (dirty ? 'Есть несохранённые изменения' : savedNote) }}
                </span>
                <a v-if="siteUrl" :href="siteUrl" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-sm font-light text-brand-700 hover:underline">
                    На сайте <UiIcon name="external" size="h-3.5 w-3.5" />
                </a>
                <button
                    type="button"
                    class="rounded-xl bg-brand-700 px-4 py-2 text-sm font-normal text-white hover:bg-brand-600 disabled:opacity-50"
                    :disabled="saving || !dirty"
                    @click="save"
                >{{ saving ? 'Сохранение…' : 'Сохранить блоки' }}</button>
            </div>
        </div>

        <div class="relative grid grid-cols-[170px_minmax(0,1fr)] gap-3 xl:grid-cols-[200px_minmax(0,1fr)_300px] 2xl:grid-cols-[220px_minmax(0,1fr)_340px]" style="height: calc(100vh - 230px); min-height: 560px">
            <!-- Sidebar: block thumbnails, drag to reorder -->
            <aside class="flex min-h-0 flex-col rounded-2xl border border-gray-200 bg-white">
                <div class="border-b border-gray-100 px-3 py-2 text-xs font-light text-gray-500">Блоки страницы · {{ blocks.length }}</div>
                <div class="min-h-0 flex-1 overflow-y-auto p-2">
                    <p v-if="!blocks.length" class="px-2 py-6 text-center text-xs font-light text-gray-400">Пока пусто. Нажмите «Добавить блок».</p>
                    <draggable v-model="blocks" item-key="id" handle=".pb-grip" ghost-class="opacity-40" :animation="150" class="space-y-2">
                        <template #item="{ element: block, index }">
                            <div
                                class="group cursor-pointer rounded-xl border bg-white p-2 transition"
                                :class="selected.id === block.id && selected.cell === null ? 'border-brand-500 ring-2 ring-brand-100' : 'border-gray-200 hover:border-gray-300'"
                                @click="select(block.id)"
                            >
                                <div class="flex items-center gap-1.5">
                                    <span class="pb-grip cursor-grab text-gray-300 hover:text-brand-600 active:cursor-grabbing" title="Перетащить"><UiIcon name="grip" size="h-4 w-4" /></span>
                                    <span class="w-4 text-[11px] font-light text-gray-400">{{ index + 1 }}</span>
                                    <UiIcon :name="BLOCK_TYPES[block.type].icon" size="h-4 w-4 text-brand-700" />
                                    <span class="min-w-0 flex-1 truncate text-xs font-normal text-gray-800">{{ BLOCK_TYPES[block.type].label }}</span>
                                    <span class="hidden items-center group-hover:flex">
                                        <button type="button" class="rounded p-0.5 text-gray-400 hover:text-brand-700" title="Дублировать" @click.stop="duplicate(index)"><UiIcon name="duplicate" size="h-3.5 w-3.5" /></button>
                                        <button type="button" class="rounded p-0.5 text-gray-400 hover:text-red-600" title="Удалить" @click.stop="remove(index)"><UiIcon name="trash" size="h-3.5 w-3.5" /></button>
                                    </span>
                                </div>
                                <!-- Mini schematic: cells of a container, or a line of content -->
                                <div v-if="block.type === 'container'" class="mt-1.5 grid gap-1" :style="{ gridTemplateColumns: `repeat(${block.settings.columns}, minmax(0, 1fr))` }">
                                    <button
                                        v-for="(cell, cellIndex) in block.cells"
                                        :key="cellIndex"
                                        type="button"
                                        class="flex h-9 items-center justify-center rounded-md border text-gray-400"
                                        :class="[
                                            cell ? 'border-gray-200 bg-gray-50 text-brand-700' : 'border-dashed border-gray-300',
                                            selected.id === block.id && selected.cell === cellIndex ? '!border-brand-500 ring-1 ring-brand-200' : '',
                                        ]"
                                        :title="cell ? BLOCK_TYPES[cell.type].label : 'Пустая ячейка'"
                                        @click.stop="select(block.id, cellIndex)"
                                    >
                                        <UiIcon v-if="cell" :name="BLOCK_TYPES[cell.type].icon" size="h-3.5 w-3.5" />
                                        <UiIcon v-else name="plus" size="h-3 w-3" />
                                    </button>
                                </div>
                                <div v-else class="mt-1 truncate pl-[22px] text-[11px] font-light text-gray-500">{{ blockSummary(block, contacts) }}</div>
                            </div>
                        </template>
                    </draggable>
                </div>
            </aside>

            <!-- Live preview rendered by the site itself -->
            <section class="relative flex min-h-0 flex-col overflow-hidden rounded-2xl border border-gray-200 bg-gray-100">
                <!-- The page is drawn at its real width and scaled down to fit, like a slide. -->
                <div ref="stage" class="relative min-h-0 flex-1 overflow-hidden" :class="device === 'mobile' ? 'py-3' : ''">
                    <div class="absolute left-1/2 top-0" :style="frameBox">
                        <iframe
                            ref="frame"
                            title="Предпросмотр страницы"
                            class="block h-full w-full bg-white"
                            :class="device === 'mobile' ? 'rounded-xl border border-gray-300 shadow' : ''"
                            :srcdoc="html"
                            @load="onFrameLoad"
                        ></iframe>
                    </div>
                </div>
                <div class="border-t border-gray-200 bg-white px-3 py-1 text-right text-[11px] font-light text-gray-400">
                    {{ device === 'mobile' ? 'Телефон, 390 px' : 'Компьютер, 1280 px' }} · масштаб {{ Math.round(scale * 100) }}%
                </div>
                <div v-if="previewing" class="pointer-events-none absolute right-3 top-3 rounded-full bg-white/90 px-2.5 py-1 text-[11px] font-light text-gray-500 shadow">обновляю…</div>
            </section>

            <!-- Settings of the selected block; on narrower screens a panel over the preview -->
            <aside
                class="absolute inset-y-0 right-0 z-20 min-h-0 w-[320px] max-w-[85%] flex-col rounded-2xl border border-gray-200 bg-white shadow-2xl xl:static xl:flex xl:w-auto xl:max-w-none xl:shadow-none"
                :class="selected.id ? 'flex' : 'hidden'"
            >
                <template v-if="current">
                    <div class="flex items-center gap-2 border-b border-gray-100 px-4 py-2.5">
                        <button v-if="selected.cell !== null" type="button" class="text-xs font-light text-brand-700 hover:underline" @click="select(selected.id)">Контейнер</button>
                        <span v-if="selected.cell !== null" class="text-xs text-gray-300">/</span>
                        <UiIcon :name="BLOCK_TYPES[current.type].icon" size="h-4 w-4 text-brand-700" />
                        <span class="text-sm font-normal text-gray-800">
                            {{ BLOCK_TYPES[current.type].label }}<template v-if="selected.cell !== null"> · ячейка {{ selected.cell + 1 }}</template>
                        </span>
                        <button type="button" class="ml-auto rounded p-1 text-gray-400 hover:bg-red-50 hover:text-red-600" title="Удалить блок" @click="removeCurrent">
                            <UiIcon name="trash" size="h-4 w-4" />
                        </button>
                        <button type="button" class="rounded p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-700 xl:hidden" title="Закрыть настройки" @click="select(null)">
                            <UiIcon name="close" size="h-4 w-4" />
                        </button>
                    </div>
                    <div class="min-h-0 flex-1 overflow-y-auto p-4">
                        <PageBlockSettings
                            :key="current.id"
                            :block="current"
                            :page-id="pageId"
                            :contacts="contacts"
                            :networks="networks"
                            :images="images"
                            @select-cell="(i) => select(selected.id, i)"
                            @add-cell="addCell"
                            @remove-cell="removeCell"
                            @columns="setColumns"
                            @uploaded="(item) => images.push(item)"
                        />
                    </div>
                </template>
                <template v-else-if="selected.cell !== null && containerOf(selected.id)">
                    <div class="border-b border-gray-100 px-4 py-2.5 text-sm font-normal text-gray-800">
                        <button type="button" class="text-xs font-light text-brand-700 hover:underline" @click="select(selected.id)">Контейнер</button>
                        <span class="text-xs text-gray-300"> / </span>пустая ячейка {{ selected.cell + 1 }}
                        <button type="button" class="float-right rounded p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-700 xl:hidden" title="Закрыть" @click="select(null)">
                            <UiIcon name="close" size="h-4 w-4" />
                        </button>
                    </div>
                    <div class="grid gap-1.5 p-4">
                        <p class="mb-1 text-xs font-light text-gray-500">Что поставить в ячейку:</p>
                        <button
                            v-for="type in CELL_TYPES"
                            :key="type"
                            type="button"
                            class="flex items-center gap-2.5 rounded-lg border border-gray-200 px-3 py-2 text-left text-sm font-light text-gray-700 hover:border-brand-400 hover:bg-brand-50"
                            @click="addCell(selected.cell, type)"
                        >
                            <UiIcon :name="BLOCK_TYPES[type].icon" size="h-4 w-4 text-brand-700" /> {{ BLOCK_TYPES[type].label }}
                        </button>
                    </div>
                </template>
                <p v-else class="p-6 text-center text-sm font-light text-gray-400">Выберите блок слева или кликните по нему в предпросмотре.</p>
            </aside>
        </div>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import draggable from 'vuedraggable';
import api from '../api';
import { BLOCK_TYPES, CELL_TYPES, blockSummary, cloneBlock, newBlock, resizeCells } from '../pageBlocks';
import PageBlockSettings from './PageBlockSettings.vue';
import SegmentedControl from './SegmentedControl.vue';
import UiIcon from './UiIcon.vue';

const props = defineProps({
    pageId: { type: [Number, String], required: true },
    initialBlocks: { type: Array, default: () => [] },
    siteUrl: { type: String, default: '' },
});
const emit = defineEmits(['saved', 'dirty']);

const copy = (value) => JSON.parse(JSON.stringify(value));
const prepare = (list) => copy(list || []).map((block) => {
    if (block.type === 'container') resizeCells(block);

    return block;
});

const blocks = ref(prepare(props.initialBlocks));
const savedJson = ref(JSON.stringify(blocks.value));
const dirty = computed(() => JSON.stringify(blocks.value) !== savedJson.value);
watch(dirty, (value) => emit('dirty', value), { immediate: true });

const selected = ref({ id: blocks.value[0]?.id ?? null, cell: null });
const device = ref(localStorage.getItem('manager.blocks.device') || 'desktop');
watch(device, (value) => localStorage.setItem('manager.blocks.device', value));

const contacts = ref(null);
const networks = ref({});
const images = ref([]);
const saving = ref(false);
const error = ref('');
const savedNote = ref('Все изменения сохранены');
const addOpen = ref(false);
const addBox = ref(null);

function containerOf(id) {
    return blocks.value.find((block) => block.id === id && block.type === 'container') || null;
}

/** The block whose settings are shown: a top-level block or a container cell. */
const current = computed(() => {
    const top = blocks.value.find((block) => block.id === selected.value.id);
    if (!top) return null;
    if (selected.value.cell === null) return top;

    return top.cells?.[selected.value.cell] || null;
});

function select(id, cell = null) {
    selected.value = { id, cell };
}

/** A click in the preview gives a block id: a top-level block or a cell inside a container. */
function selectById(id) {
    for (const block of blocks.value) {
        if (block.id === id) return select(block.id);
        const index = (block.cells || []).findIndex((cell) => cell?.id === id);
        if (index !== -1) return select(block.id, index);
    }
}

function addBlock(type) {
    addOpen.value = false;
    const block = newBlock(type);
    // Insert after the selected top-level block, or at the end.
    const at = blocks.value.findIndex((item) => item.id === selected.value.id);
    blocks.value.splice(at === -1 ? blocks.value.length : at + 1, 0, block);
    select(block.id);
}

function duplicate(index) {
    const block = cloneBlock(blocks.value[index]);
    blocks.value.splice(index + 1, 0, block);
    select(block.id);
}

function remove(index) {
    const block = blocks.value[index];
    const filled = block.type === 'container' ? block.cells.filter(Boolean).length : 0;
    if (!window.confirm(filled ? `Удалить контейнер вместе с блоками внутри (${filled})?` : `Удалить блок «${BLOCK_TYPES[block.type].label}»?`)) return;
    blocks.value.splice(index, 1);
    const next = blocks.value[Math.min(index, blocks.value.length - 1)];
    select(next?.id ?? null);
}

function removeCurrent() {
    if (selected.value.cell !== null) {
        removeCell(selected.value.cell);

        return;
    }
    remove(blocks.value.findIndex((block) => block.id === selected.value.id));
}

function addCell(index, type) {
    const container = containerOf(selected.value.id);
    if (!container || !type) return;
    container.cells[index] = newBlock(type);
    select(container.id, index);
}

function removeCell(index) {
    const container = containerOf(selected.value.id);
    if (!container?.cells[index]) return;
    if (!window.confirm(`Убрать «${BLOCK_TYPES[container.cells[index].type].label}» из ячейки ${index + 1}?`)) return;
    container.cells[index] = null;
    select(container.id, index);
}

function setColumns(columns) {
    const container = containerOf(selected.value.id);
    if (!container) return;
    const lost = container.cells.slice(columns).filter(Boolean).length;
    if (lost && !window.confirm(`В убираемых ячейках есть блоки (${lost}). Убрать их?`)) return;
    container.settings.columns = columns;
    resizeCells(container);
}

// ---- Preview: the site renders the unsaved blocks; selection goes both ways via postMessage.
const frame = ref(null);
const stage = ref(null);
const stageSize = ref({ width: 0, height: 0 });
const frameWidth = computed(() => (device.value === 'mobile' ? 390 : 1280));
const scale = computed(() => {
    const room = stageSize.value.width - (device.value === 'mobile' ? 24 : 0);

    return room > 0 ? Math.min(1, room / frameWidth.value) : 1;
});
const frameBox = computed(() => {
    const pad = device.value === 'mobile' ? 12 : 0;
    const height = Math.max(200, (stageSize.value.height - pad * 2) / scale.value);

    return {
        width: `${frameWidth.value}px`,
        height: `${height}px`,
        marginTop: `${pad}px`,
        transform: `translateX(-50%) scale(${scale.value})`,
        transformOrigin: 'top center',
    };
});
let stageObserver = null;
const html = ref('');
const previewing = ref(false);
let previewTimer = null;
let previewSeq = 0;
let keepScroll = 0;

async function refreshPreview() {
    const seq = ++previewSeq;
    previewing.value = true;
    try {
        const { data } = await api.post(`/pages/${props.pageId}/blocks/preview`, { blocks: blocks.value });
        if (seq !== previewSeq) return;
        keepScroll = frame.value?.contentWindow?.scrollY || 0;
        html.value = data.html;
    } catch (e) {
        if (seq === previewSeq) error.value = e?.response?.data?.message || 'Не удалось обновить предпросмотр.';
    } finally {
        if (seq === previewSeq) previewing.value = false;
    }
}

watch(blocks, () => {
    clearTimeout(previewTimer);
    previewTimer = setTimeout(refreshPreview, 450);
}, { deep: true });

function onFrameLoad() {
    const win = frame.value?.contentWindow;
    if (!win) return;
    if (keepScroll) win.scrollTo(0, keepScroll);
    highlight();
}

function highlight() {
    const id = current.value?.id || selected.value.id;
    frame.value?.contentWindow?.postMessage({ type: 'pb-highlight', id }, '*');
}
watch(selected, highlight, { deep: true });

function onMessage(event) {
    if (event.source !== frame.value?.contentWindow) return;
    if (event.data?.type === 'pb-select') selectById(event.data.id);
}

// ---- Save
async function save() {
    saving.value = true;
    error.value = '';
    try {
        const { data } = await api.put(`/pages/${props.pageId}/blocks`, { blocks: blocks.value });
        // The server may have cleaned something (e.g. a wrong link): show what is really saved.
        const keep = selected.value;
        blocks.value = prepare(data.blocks);
        savedJson.value = JSON.stringify(blocks.value);
        selected.value = keep;
        savedNote.value = `Сохранено в ${new Date().toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit' })}`;
        emit('saved', data.blocks);
    } catch (e) {
        const data = e?.response?.data;
        error.value = (data?.errors && Object.values(data.errors).flat()[0]) || data?.message || 'Не удалось сохранить блоки.';
    } finally {
        saving.value = false;
    }
}

function onKey(event) {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') {
        event.preventDefault();
        if (dirty.value && !saving.value) save();
    }
}
function onDocClick(event) {
    if (addOpen.value && addBox.value && !addBox.value.contains(event.target)) addOpen.value = false;
}
function onBeforeUnload(event) {
    if (dirty.value) {
        event.preventDefault();
        event.returnValue = '';
    }
}

onMounted(async () => {
    window.addEventListener('message', onMessage);
    window.addEventListener('keydown', onKey);
    window.addEventListener('beforeunload', onBeforeUnload);
    document.addEventListener('click', onDocClick);
    refreshPreview();
    stageObserver = new ResizeObserver(([entry]) => {
        stageSize.value = { width: entry.contentRect.width, height: entry.contentRect.height };
    });
    if (stage.value) stageObserver.observe(stage.value);
    try {
        const [context, media] = await Promise.all([
            api.get('/pages/blocks/context'),
            api.get(`/pages/${props.pageId}/media`),
        ]);
        contacts.value = context.data.contacts;
        networks.value = context.data.social_networks;
        images.value = (media.data.data || media.data || []).filter((item) => item.type === 'image');
    } catch {
        // The editor still works; settings just show less help.
    }
});
onBeforeUnmount(() => {
    clearTimeout(previewTimer);
    stageObserver?.disconnect();
    window.removeEventListener('message', onMessage);
    window.removeEventListener('keydown', onKey);
    window.removeEventListener('beforeunload', onBeforeUnload);
    document.removeEventListener('click', onDocClick);
});

defineExpose({ dirty, save });
</script>
