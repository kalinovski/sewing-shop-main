<template>
    <Teleport to="body">
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black/40 p-4 sm:items-center" @click.self="emit('close')">
            <div class="my-6 w-full max-w-3xl rounded-2xl bg-white shadow-xl">
                <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-5 py-4">
                    <h2 class="text-base font-normal text-brand-900">{{ heading }}</h2>
                    <button type="button" class="rounded-lg px-2 py-1 text-xl text-gray-400 hover:bg-gray-100 hover:text-gray-700" aria-label="Закрыть" @click="emit('close')">×</button>
                </div>

                <!-- Language tabs: English is the original, the rest are translations of it. -->
                <div class="flex flex-wrap items-center gap-1 border-b border-gray-100 px-5 pt-3">
                    <button
                        v-for="tab in tabs"
                        :key="tab.code"
                        type="button"
                        class="-mb-px inline-flex items-center gap-1.5 rounded-t-lg border border-b-0 px-3 py-1.5 text-sm"
                        :class="activeTab === tab.code ? 'border-gray-200 bg-white font-normal text-brand-800' : 'border-transparent font-light text-gray-500 hover:text-brand-700'"
                        @click="activeTab = tab.code"
                    >
                        <span class="uppercase">{{ tab.code }}</span>
                        <span v-if="tab.code !== 'en'" class="h-1.5 w-1.5 rounded-full" :class="dotClass(localeState(tab.code))" :title="stateLabel(localeState(tab.code))"></span>
                    </button>
                    <div class="ml-auto flex items-center gap-2 pb-1.5">
                        <button
                            type="button"
                            class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-normal text-brand-800 hover:border-brand-500 hover:bg-brand-50 disabled:opacity-50"
                            :disabled="translating || !translator || !hasSource"
                            :title="translator ? 'Gemini переведёт пустые поля всех языков с английского' : 'Машинный перевод не настроен'"
                            @click="machineTranslate(false)"
                        >{{ translating ? 'Перевожу…' : 'Перевести пустые' }}</button>
                        <button
                            type="button"
                            class="text-xs font-light text-gray-500 underline-offset-2 hover:text-brand-700 hover:underline disabled:opacity-50"
                            :disabled="translating || !translator || !hasSource"
                            title="Перевести все языки заново, заменив текущие переводы"
                            @click="machineTranslate(true)"
                        >заново все</button>
                    </div>
                </div>

                <div class="space-y-3 px-5 py-4">
                    <!-- English + settings -->
                    <template v-if="activeTab === 'en'">
                        <div v-if="kind === 'item'" class="grid gap-3 sm:grid-cols-[1fr_auto]">
                            <label>
                                <span :class="labelClass">Секция</span>
                                <select v-model="form.section_id" :class="inputClass">
                                    <option v-for="section in sections" :key="section.id" :value="section.id">{{ section.title }}</option>
                                </select>
                            </label>
                            <label class="flex items-end gap-2 pb-2.5 text-sm font-light text-gray-700">
                                <input v-model="form.is_published" type="checkbox" class="rounded border-gray-300">
                                Показывать на сайте
                            </label>
                        </div>
                        <label v-else class="flex items-center gap-2 text-sm font-light text-gray-700">
                            <input v-model="form.is_published" type="checkbox" class="rounded border-gray-300">
                            Показывать секцию на сайте
                        </label>

                        <label v-for="field in fields" :key="field.key" class="block">
                            <span :class="labelClass">{{ field.label }} · English</span>
                            <textarea v-if="field.long" v-model="form[field.key]" :class="[inputClass, 'min-h-[150px]']" rows="6" :maxlength="field.max"></textarea>
                            <input v-else v-model="form[field.key]" :class="inputClass" :maxlength="field.max">
                        </label>
                        <p v-if="kind === 'item'" class="text-xs font-light text-gray-400">Пустая строка в ответе начинает новый абзац.</p>
                    </template>

                    <!-- A translation: the English original above each field. -->
                    <template v-else>
                        <p v-if="sourceChanged" class="rounded-lg bg-amber-50 px-3 py-2 text-xs font-light text-amber-800">
                            Английский текст изменён в этом окне — проверьте перевод или нажмите «заново все».
                        </p>
                        <p v-else-if="initialStatus(activeTab) === 'outdated'" class="rounded-lg bg-amber-50 px-3 py-2 text-xs font-light text-amber-800">
                            Английский текст менялся после этого перевода — проверьте его.
                        </p>
                        <div v-for="field in fields" :key="field.key">
                            <div :class="labelClass">{{ field.label }} · {{ localeName(activeTab) }}</div>
                            <p class="mb-1.5 whitespace-pre-line rounded-lg bg-gray-50 px-3 py-2 text-xs font-light text-gray-500">{{ form[field.key] || '—' }}</p>
                            <textarea
                                v-if="field.long"
                                :value="translations[activeTab][field.key]"
                                :class="[inputClass, 'min-h-[150px]']"
                                rows="6"
                                :placeholder="`Перевод: ${localeName(activeTab)}`"
                                @input="setTranslation(activeTab, field.key, $event.target.value)"
                            ></textarea>
                            <input
                                v-else
                                :value="translations[activeTab][field.key]"
                                :class="inputClass"
                                :placeholder="`Перевод: ${localeName(activeTab)}`"
                                @input="setTranslation(activeTab, field.key, $event.target.value)"
                            >
                            <p v-if="machine.has(`${activeTab}.${field.key}`)" class="mt-1 text-[11px] font-light text-gray-400">машинный перевод</p>
                        </div>
                    </template>
                </div>

                <div class="flex flex-wrap items-center gap-2 border-t border-gray-100 px-5 py-4">
                    <button type="button" class="rounded-xl bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-600 disabled:opacity-50" :disabled="saving" @click="save">
                        {{ model ? 'Сохранить' : 'Добавить' }}
                    </button>
                    <button type="button" class="rounded-xl px-3 py-2 text-sm font-light text-gray-500 hover:text-gray-800" @click="emit('close')">Отмена</button>
                    <span v-if="message" class="text-sm font-light" :class="messageError ? 'text-red-600' : 'text-gray-500'">{{ message }}</span>
                    <span class="ml-auto text-xs font-light text-gray-400">Переводы: {{ filledCount }} из {{ locales.length }} языков</span>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<script setup>
import { computed, onBeforeUnmount, reactive, ref } from 'vue';
import api from '../api';

const props = defineProps({
    kind: { type: String, required: true }, // 'item' | 'section'
    model: { type: Object, default: null },
    sections: { type: Array, default: () => [] },
    locales: { type: Array, default: () => [] },
    translator: { type: Boolean, default: false },
    defaultSectionId: { type: Number, default: null },
    initialTab: { type: String, default: 'en' },
});
const emit = defineEmits(['close', 'saved']);

const inputClass = 'w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2.5 text-sm font-light outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100';
const labelClass = 'mb-1 block text-xs font-light text-gray-500';

const fields = props.kind === 'item'
    ? [
        { key: 'question', label: 'Вопрос', max: 300 },
        { key: 'answer', label: 'Ответ', long: true, max: 10000 },
    ]
    : [{ key: 'title', label: 'Название секции', max: 150 }];

const heading = computed(() => {
    if (props.kind === 'section') return props.model ? 'Секция FAQ' : 'Новая секция FAQ';

    return props.model ? 'Вопрос FAQ' : 'Новый вопрос FAQ';
});

const form = reactive(props.kind === 'item'
    ? {
        section_id: props.model?.section_id ?? props.defaultSectionId ?? props.sections[0]?.id ?? null,
        question: props.model?.question ?? '',
        answer: props.model?.answer ?? '',
        is_published: props.model?.is_published ?? true,
    }
    : { title: props.model?.title ?? '', is_published: props.model?.is_published ?? true });
const original = fields.map((field) => form[field.key]).join('\u0000');

const translations = reactive(Object.fromEntries(props.locales.map(({ code }) => [
    code,
    Object.fromEntries(fields.map((field) => [field.key, props.model?.translations?.[code]?.fields?.[field.key] ?? ''])),
])));
// Fields filled by the machine and not edited since: saved with the "machine" mark.
const machine = ref(new Set());

const tabs = computed(() => [{ code: 'en' }, ...props.locales]);
const activeTab = ref(props.initialTab);
const translating = ref(false);
const saving = ref(false);
const message = ref('');
const messageError = ref(false);

const hasSource = computed(() => fields.some((field) => String(form[field.key] || '').trim() !== ''));
const sourceChanged = computed(() => props.model && fields.map((field) => form[field.key]).join('\u0000') !== original);
const filledCount = computed(() => props.locales.filter(({ code }) => localeState(code) === 'ok').length);

function localeName(code) {
    return props.locales.find((locale) => locale.code === code)?.name || code;
}

function initialStatus(code) {
    return props.model?.translations?.[code]?.status || 'missing';
}

/** ok / partial / missing / outdated, as the tab dot shows it. */
function localeState(code) {
    const values = fields.map((field) => String(translations[code]?.[field.key] || '').trim());
    if (values.every((v) => v === '')) return 'missing';
    if (values.some((v) => v === '')) return 'partial';
    if (sourceChanged.value) return 'outdated';
    const edited = fields.some((field) => translations[code][field.key] !== (props.model?.translations?.[code]?.fields?.[field.key] ?? ''));
    if (!edited && initialStatus(code) === 'outdated') return 'outdated';

    return 'ok';
}

function dotClass(state) {
    return { ok: 'bg-emerald-500', partial: 'bg-amber-400', outdated: 'bg-amber-400', missing: 'bg-gray-300' }[state];
}

function stateLabel(state) {
    return { ok: 'Переведено', partial: 'Переведено не всё', outdated: 'Перевод устарел', missing: 'Нет перевода' }[state];
}

function setTranslation(code, key, value) {
    translations[code][key] = value;
    machine.value.delete(`${code}.${key}`);
}

function errorOf(e, fallback) {
    const data = e?.response?.data;

    return (data?.errors && Object.values(data.errors).flat()[0]) || data?.message || fallback;
}

async function machineTranslate(all) {
    const source = Object.fromEntries(fields.map((field) => [field.key, form[field.key]]));
    const targets = props.locales.map(({ code }) => code)
        .filter((code) => all || fields.some((field) => !String(translations[code][field.key] || '').trim()));
    if (!targets.length) {
        message.value = 'Все языки уже заполнены.';
        messageError.value = false;

        return;
    }
    translating.value = true;
    message.value = '';
    try {
        const { data } = await api.post('/faq/translate', { fields: source, locales: targets });
        for (const [code, values] of Object.entries(data.data || {})) {
            for (const field of fields) {
                const value = values?.[field.key];
                if (!value) continue;
                if (all || !String(translations[code][field.key] || '').trim()) {
                    translations[code][field.key] = value;
                    machine.value.add(`${code}.${field.key}`);
                }
            }
        }
        message.value = 'Переведено — проверьте и сохраните.';
        messageError.value = false;
    } catch (e) {
        message.value = errorOf(e, 'Перевод не удался.');
        messageError.value = true;
    } finally {
        translating.value = false;
    }
}

async function save() {
    saving.value = true;
    message.value = '';
    const payload = { ...form, translations, machine: [...machine.value] };
    const base = props.kind === 'item' ? '/faq' : '/faq/sections';
    try {
        const { data } = props.model
            ? await api.put(`${base}/${props.model.id}`, payload)
            : await api.post(base, payload);
        emit('saved', data.data);
    } catch (e) {
        message.value = errorOf(e, 'Не удалось сохранить.');
        messageError.value = true;
        activeTab.value = 'en';
    } finally {
        saving.value = false;
    }
}

function onKey(event) {
    if (event.key === 'Escape') emit('close');
}
window.addEventListener('keydown', onKey);
onBeforeUnmount(() => window.removeEventListener('keydown', onKey));
</script>
