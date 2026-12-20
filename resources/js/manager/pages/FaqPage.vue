<template>
    <div class="space-y-5">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-brand-900">FAQ</h1>
                <p class="mt-1 text-sm font-light text-gray-500">
                    Вопросы на странице
                    <a v-if="siteUrl" :href="siteUrl" target="_blank" rel="noopener" class="text-brand-700 hover:underline">{{ sitePath }}</a>.
                    Перетаскивайте вопросы за ⠿ — внутри секции и между секциями.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" class="rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-normal text-brand-800 hover:border-brand-500 hover:bg-brand-50" @click="openSection(null)">Добавить секцию</button>
                <button
                    type="button"
                    class="rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-600 disabled:opacity-50"
                    :disabled="!sections.length"
                    @click="openItem(null, sections[0]?.id)"
                >Добавить вопрос</button>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs font-light text-gray-500">
            <span>Переводы:</span>
            <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-emerald-500"></span> есть</span>
            <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-amber-400"></span> устарел или не полный</span>
            <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-gray-300"></span> нет</span>
            <span class="ml-2">Скрытые вопросы и секции — серые, на сайте их нет.</span>
        </div>

        <p v-if="notice" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ notice }}</p>
        <p v-if="error" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ error }}</p>
        <p v-if="loading" class="text-sm font-light text-gray-400">Загрузка…</p>

        <div v-else-if="!sections.length" class="rounded-2xl border border-dashed border-gray-300 bg-white p-10 text-center text-sm font-light text-gray-500">
            Секций пока нет. Начните с «Добавить секцию».
        </div>

        <section
            v-for="(section, sIndex) in sections"
            :key="section.id"
            class="rounded-2xl border shadow-sm"
            :class="section.is_published ? 'border-gray-200 bg-white' : 'border-dashed border-gray-300 bg-gray-50'"
        >
            <header class="flex flex-wrap items-center gap-2 border-b px-4 py-3" :class="section.is_published ? 'border-gray-100' : 'border-gray-200'">
                <div class="flex flex-col">
                    <button type="button" class="px-1 text-xs leading-none text-gray-400 hover:text-brand-700 disabled:opacity-30" :disabled="sIndex === 0 || busy" title="Секцию выше" @click="moveSection(sIndex, -1)">▲</button>
                    <button type="button" class="mt-1 px-1 text-xs leading-none text-gray-400 hover:text-brand-700 disabled:opacity-30" :disabled="sIndex === sections.length - 1 || busy" title="Секцию ниже" @click="moveSection(sIndex, 1)">▼</button>
                </div>
                <button type="button" class="min-w-0 text-left" title="Изменить секцию и её переводы" @click="openSection(section)">
                    <h2 class="text-base font-normal" :class="section.is_published ? 'text-brand-900' : 'text-gray-400 line-through decoration-gray-300'">{{ section.title }}</h2>
                </button>
                <span class="text-xs font-light text-gray-400">{{ section.items.length }}</span>
                <span v-if="!section.is_published" class="rounded-full bg-gray-200 px-2 py-0.5 text-xs font-light text-gray-600">секция скрыта</span>
                <TranslationDots :translations="section.translations" :locales="locales" @open="(code) => openSection(section, code)" />
                <div class="ml-auto flex items-center gap-1">
                    <button type="button" class="rounded-lg px-2 py-1 text-sm font-light text-brand-700 hover:bg-brand-50" title="Добавить вопрос в эту секцию" @click="openItem(null, section.id)">+ вопрос</button>
                    <EyeToggle :on="section.is_published" :disabled="busy" @toggle="publishSection(section)" />
                    <button
                        type="button"
                        class="rounded-lg px-2 py-1 text-sm font-light text-gray-400 hover:bg-red-50 hover:text-red-600 disabled:opacity-30"
                        :disabled="busy || section.items.length > 0"
                        :title="section.items.length ? 'Сначала перенесите или удалите вопросы секции' : 'Удалить секцию'"
                        @click="removeSection(section)"
                    >✕</button>
                </div>
            </header>

            <draggable
                v-model="section.items"
                item-key="id"
                group="faq-items"
                handle=".faq-handle"
                ghost-class="opacity-40"
                :animation="150"
                class="min-h-[52px] divide-y divide-gray-100"
                :class="section.is_published ? '' : 'opacity-70'"
                @end="saveOrder"
            >
                <template #item="{ element: item }">
                    <div class="flex items-start gap-3 px-4 py-3" :class="item.is_published ? '' : 'bg-gray-50'">
                        <span class="faq-handle cursor-grab select-none pt-0.5 text-lg leading-none text-gray-300 hover:text-brand-600 active:cursor-grabbing" title="Перетащить">⠿</span>
                        <button type="button" class="min-w-0 flex-1 text-left" @click="openItem(item)">
                            <div class="text-sm" :class="item.is_published ? 'font-normal text-gray-900' : 'font-light text-gray-400'">{{ item.question }}</div>
                            <div class="mt-0.5 line-clamp-1 text-xs font-light" :class="item.is_published ? 'text-gray-500' : 'text-gray-400'">{{ item.answer }}</div>
                        </button>
                        <span v-if="!item.is_published" class="mt-0.5 shrink-0 rounded-full bg-gray-200 px-2 py-0.5 text-xs font-light text-gray-600">скрыт</span>
                        <TranslationDots class="mt-1" :translations="item.translations" :locales="locales" @open="(code) => openItem(item, null, code)" />
                        <EyeToggle :on="item.is_published" :disabled="busy" @toggle="publishItem(item)" />
                        <button
                            type="button"
                            class="shrink-0 rounded-lg px-2 py-1 text-sm font-light text-gray-400 hover:bg-red-50 hover:text-red-600"
                            title="Удалить вопрос"
                            :disabled="busy"
                            @click="removeItem(section, item)"
                        >✕</button>
                    </div>
                </template>
                <template #footer>
                    <p v-if="!section.items.length" class="px-4 py-4 text-center text-xs font-light text-gray-400">Перетащите сюда вопрос или добавьте новый.</p>
                </template>
            </draggable>
        </section>

        <FaqEditModal
            v-if="editor"
            :key="editor.key"
            :kind="editor.kind"
            :model="editor.model"
            :sections="sections"
            :locales="locales"
            :translator="translator"
            :default-section-id="editor.sectionId"
            :initial-tab="editor.tab"
            @close="editor = null"
            @saved="onSaved"
        />
    </div>
</template>

<script setup>
import { computed, defineComponent, h, onMounted, ref } from 'vue';
import draggable from 'vuedraggable';
import api from '../api';
import FaqEditModal from '../components/FaqEditModal.vue';

/** DE FR ES PT dots: green = translated, amber = outdated / partial, grey = missing. Click opens that language. */
const TranslationDots = defineComponent({
    props: { translations: { type: Object, default: () => ({}) }, locales: { type: Array, default: () => [] } },
    emits: ['open'],
    setup(props, { emit }) {
        const color = { ok: 'bg-emerald-50 text-emerald-700', outdated: 'bg-amber-50 text-amber-700', partial: 'bg-amber-50 text-amber-700', missing: 'bg-gray-100 text-gray-400' };
        const label = { ok: 'переведено', outdated: 'перевод устарел', partial: 'переведено не всё', missing: 'нет перевода' };

        return () => h('span', { class: 'inline-flex shrink-0 gap-0.5' }, props.locales.map(({ code, name }) => {
            const state = props.translations?.[code]?.status || 'missing';

            return h('button', {
                type: 'button',
                class: `rounded px-1 py-px text-[10px] uppercase leading-tight hover:ring-1 hover:ring-brand-300 ${color[state]}`,
                title: `${name}: ${label[state]}`,
                onClick: () => emit('open', code),
            }, code);
        }));
    },
});

/** Shown on the site or hidden: an eye that is open or crossed out. */
const EyeToggle = defineComponent({
    props: { on: Boolean, disabled: Boolean },
    emits: ['toggle'],
    setup(props, { emit }) {
        return () => h('button', {
            type: 'button',
            class: `shrink-0 rounded-lg px-1.5 py-1 hover:bg-gray-100 disabled:opacity-50 ${props.on ? 'text-emerald-600' : 'text-gray-400'}`,
            title: props.on ? 'Показывается на сайте — нажмите, чтобы скрыть' : 'Скрыт — нажмите, чтобы показать на сайте',
            disabled: props.disabled,
            onClick: () => emit('toggle'),
        }, [h('svg', { class: 'h-4 w-4', viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': 1.8, 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'aria-hidden': 'true' }, props.on
            ? [h('path', { d: 'M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z' }), h('circle', { cx: 12, cy: 12, r: 3 })]
            : [h('path', { d: 'M3 3l18 18' }), h('path', { d: 'M10.6 5.1A10.6 10.6 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4.2M6.6 6.6C3.7 8.4 2 12 2 12s3.6 7 10 7a9.7 9.7 0 0 0 5.4-1.6' }), h('path', { d: 'M9.9 9.9a3 3 0 0 0 4.2 4.2' })])]);
    },
});

const sections = ref([]);
const locales = ref([]);
const siteUrl = ref('');
const translator = ref(false);
const loading = ref(true);
const busy = ref(false);
const error = ref('');
const notice = ref('');
const editor = ref(null);

const sitePath = computed(() => {
    try {
        return new URL(siteUrl.value).pathname;
    } catch {
        return siteUrl.value;
    }
});

function messageOf(e, fallback) {
    const data = e?.response?.data;

    return (data?.errors && Object.values(data.errors).flat()[0]) || data?.message || fallback;
}

function flash(text) {
    notice.value = text;
    error.value = '';
    setTimeout(() => { if (notice.value === text) notice.value = ''; }, 2500);
}

async function load() {
    loading.value = true;
    try {
        const { data } = await api.get('/faq');
        sections.value = data.sections.map((section) => ({ ...section, items: data.items.filter((item) => item.section_id === section.id) }));
        locales.value = data.locales;
        siteUrl.value = data.url;
        translator.value = !!data.translator;
    } catch (e) {
        error.value = messageOf(e, 'Не удалось загрузить FAQ.');
    } finally {
        loading.value = false;
    }
}

let editorKey = 0;
function openItem(item, sectionId = null, tab = 'en') {
    editor.value = { key: ++editorKey, kind: 'item', model: item, sectionId: sectionId ?? item?.section_id ?? null, tab };
}
function openSection(section, tab = 'en') {
    editor.value = { key: ++editorKey, kind: 'section', model: section, sectionId: null, tab };
}

function onSaved(saved) {
    const { kind, model } = editor.value;
    editor.value = null;
    if (kind === 'section') {
        if (model) {
            Object.assign(sections.value.find((s) => s.id === saved.id), { ...saved, items: sections.value.find((s) => s.id === saved.id).items });
        } else {
            sections.value.push({ ...saved, items: [] });
        }
        flash(model ? 'Секция сохранена.' : 'Секция добавлена.');

        return;
    }
    // A question may have moved to another section: take it out everywhere, put it where it belongs.
    for (const section of sections.value) {
        const index = section.items.findIndex((i) => i.id === saved.id);
        if (index !== -1) {
            if (section.id === saved.section_id) {
                section.items.splice(index, 1, saved);
                flash('Вопрос сохранён.');

                return;
            }
            section.items.splice(index, 1);
        }
    }
    sections.value.find((s) => s.id === saved.section_id)?.items.push(saved);
    flash(model ? 'Вопрос сохранён.' : 'Вопрос добавлен.');
}

async function saveOrder() {
    busy.value = true;
    try {
        for (const section of sections.value) {
            for (const item of section.items) item.section_id = section.id;
        }
        await api.put('/faq/reorder', { sections: sections.value.map((s) => ({ id: s.id, item_ids: s.items.map((i) => i.id) })) });
    } catch (e) {
        error.value = messageOf(e, 'Не удалось сохранить порядок.');
        await load();
    } finally {
        busy.value = false;
    }
}

async function moveSection(index, step) {
    const list = [...sections.value];
    [list[index], list[index + step]] = [list[index + step], list[index]];
    sections.value = list;
    busy.value = true;
    try {
        await api.put('/faq/sections/reorder', { ids: list.map((s) => s.id) });
    } catch (e) {
        error.value = messageOf(e, 'Не удалось сохранить порядок секций.');
        await load();
    } finally {
        busy.value = false;
    }
}

async function publishItem(item) {
    busy.value = true;
    try {
        const { data } = await api.put(`/faq/${item.id}/published`, { is_published: !item.is_published });
        item.is_published = data.data.is_published;
    } catch (e) {
        error.value = messageOf(e, 'Не удалось изменить видимость.');
    } finally {
        busy.value = false;
    }
}

async function publishSection(section) {
    busy.value = true;
    try {
        const { data } = await api.put(`/faq/sections/${section.id}/published`, { is_published: !section.is_published });
        section.is_published = data.data.is_published;
    } catch (e) {
        error.value = messageOf(e, 'Не удалось изменить видимость секции.');
    } finally {
        busy.value = false;
    }
}

async function removeItem(section, item) {
    if (!window.confirm(`Удалить вопрос «${item.question}» вместе с переводами?`)) return;
    busy.value = true;
    try {
        await api.delete(`/faq/${item.id}`);
        section.items = section.items.filter((entry) => entry.id !== item.id);
        flash('Вопрос удалён.');
    } catch (e) {
        error.value = messageOf(e, 'Не удалось удалить вопрос.');
    } finally {
        busy.value = false;
    }
}

async function removeSection(section) {
    if (!window.confirm(`Удалить пустую секцию «${section.title}»?`)) return;
    busy.value = true;
    try {
        await api.delete(`/faq/sections/${section.id}`);
        sections.value = sections.value.filter((s) => s.id !== section.id);
        flash('Секция удалена.');
    } catch (e) {
        error.value = messageOf(e, 'Не удалось удалить секцию.');
    } finally {
        busy.value = false;
    }
}

onMounted(load);
</script>
