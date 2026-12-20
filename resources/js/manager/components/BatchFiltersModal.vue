<template>
    <div v-if="open" class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black/40 p-4" @click.self="close">
        <div class="my-8 w-full max-w-4xl rounded-2xl bg-white shadow-xl">
            <div class="flex items-center justify-between gap-4 border-b border-gray-100 px-6 py-4">
                <div>
                    <h2 class="text-lg font-semibold text-brand-900">Фильтры для выбранных: {{ products.length }}</h2>
                    <p class="mt-0.5 text-xs text-gray-500">
                        Меняется только то, что вы тронули. Тег: клик — «добавить» (+), ещё клик — «снять» (−), ещё — «не менять».
                    </p>
                </div>
                <button type="button" class="rounded-lg px-2 py-1 text-xl text-gray-400 hover:bg-gray-100 hover:text-gray-700" aria-label="Закрыть" @click="close">×</button>
            </div>

            <div class="max-h-[70vh] space-y-6 overflow-y-auto px-6 py-5">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div v-for="field in fields" :key="field.key">
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500" :for="`bf-${field.key}`">{{ field.label }}</label>
                        <select
                            :id="`bf-${field.key}`"
                            v-model="values[field.key]"
                            class="w-full rounded-xl border px-3 py-2 text-sm outline-none focus:border-brand-500"
                            :class="values[field.key] === KEEP ? 'border-gray-200 text-gray-500' : 'border-brand-500 bg-brand-50 text-brand-900'"
                        >
                            <option :value="KEEP">— не менять —</option>
                            <option v-for="option in field.options" :key="option.value" :value="option.value">{{ option.label }}</option>
                            <option value="">Очистить</option>
                        </select>
                        <p class="mt-1 text-[11px] text-gray-400">Сейчас: {{ fieldSummary(field) }}</p>
                    </div>
                </div>

                <fieldset v-for="group in groups" :key="group.value">
                    <legend class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">{{ group.label }}</legend>
                    <div class="flex flex-wrap gap-1.5">
                        <button
                            v-for="tag in group.tags"
                            :key="tag.id"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs transition"
                            :class="tagClass(tag.id)"
                            :title="tagTitle(tag)"
                            @click="cycle(tag.id)"
                        >
                            <span class="w-3 text-center font-bold">{{ tagState[tag.id] === 'add' ? '+' : (tagState[tag.id] === 'remove' ? '−' : '') }}</span>
                            <span>{{ tag.avoidable ? '⊘ ' : '' }}{{ tag.name }}</span>
                            <span class="text-[10px] opacity-70">{{ countOf(tag.id) }}/{{ products.length }}</span>
                        </button>
                    </div>
                </fieldset>
            </div>

            <div class="flex flex-wrap items-center gap-3 border-t border-gray-100 px-6 py-4">
                <span class="text-sm text-gray-600">{{ changeSummary || 'Пока ничего не меняется.' }}</span>
                <button type="button" class="ml-auto rounded-xl border border-gray-200 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50" @click="close">Отмена</button>
                <button
                    type="button"
                    class="rounded-xl bg-brand-700 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-600 disabled:opacity-50"
                    :disabled="!changeSummary || busy"
                    @click="apply"
                >{{ busy ? 'Сохранение…' : 'Применить' }}</button>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue';

const KEEP = '__keep__';

const props = defineProps({
    open: { type: Boolean, default: false },
    products: { type: Array, default: () => [] },
    meta: { type: Object, default: () => ({}) },
    busy: { type: Boolean, default: false },
});
const emit = defineEmits(['update:open', 'apply']);

const values = reactive({ skill_level: KEEP, sew_time: KEEP, size: KEEP });
const tagState = ref({});

watch(() => props.open, (open) => {
    if (open) {
        values.skill_level = KEEP;
        values.sew_time = KEEP;
        values.size = KEEP;
        tagState.value = {};
    }
});

const fields = computed(() => [
    { key: 'skill_level', label: 'Сложность', options: props.meta.skill_levels || [] },
    { key: 'sew_time', label: 'Время шитья', options: props.meta.sew_times || [] },
    { key: 'size', label: 'Размер', options: props.meta.sizes || [] },
]);

const groups = computed(() => {
    const tags = props.meta.tags || [];
    const list = (props.meta.tag_groups || []).map((group) => ({
        ...group,
        tags: tags.filter((tag) => tag.group === group.value),
    }));
    const known = new Set(list.map((group) => group.value));
    const rest = tags.filter((tag) => !known.has(tag.group));
    if (rest.length) {
        list.push({ value: '', label: 'Без группы', tags: rest });
    }

    return list.filter((group) => group.tags.length);
});

function fieldSummary(field) {
    const counts = {};
    for (const product of props.products) {
        const value = product[field.key] || '';
        counts[value] = (counts[value] || 0) + 1;
    }
    const label = (value) => (value === '' ? 'пусто' : (field.options.find((o) => o.value === value)?.label || value));

    return Object.entries(counts).sort((a, b) => b[1] - a[1]).map(([value, count]) => `${label(value)} ${count}`).join(', ') || '—';
}

const tagCounts = computed(() => {
    const counts = {};
    for (const product of props.products) {
        for (const tag of product.filter_tags || []) {
            counts[tag.id] = (counts[tag.id] || 0) + 1;
        }
    }

    return counts;
});
const countOf = (id) => tagCounts.value[id] || 0;

function cycle(id) {
    const next = { add: 'remove', remove: undefined }[tagState.value[id]];
    const state = { ...tagState.value };
    if (tagState.value[id] === undefined) {
        state[id] = 'add';
    } else if (next) {
        state[id] = next;
    } else {
        delete state[id];
    }
    tagState.value = state;
}

function tagClass(id) {
    if (tagState.value[id] === 'add') return 'border-emerald-500 bg-emerald-50 text-emerald-800';
    if (tagState.value[id] === 'remove') return 'border-red-400 bg-red-50 text-red-700 line-through';
    const count = countOf(id);
    if (count && count === props.products.length) return 'border-brand-300 bg-brand-50 text-brand-800';
    if (count) return 'border-brand-200 bg-white text-brand-800';

    return 'border-gray-200 bg-white text-gray-600 hover:border-gray-300';
}

function tagTitle(tag) {
    const count = countOf(tag.id);
    const state = { add: 'будет добавлен всем', remove: 'будет снят у всех' }[tagState.value[tag.id]] || 'не меняется';

    return `${tag.name}: сейчас у ${count} из ${props.products.length}; ${state}`;
}

const addIds = computed(() => Object.keys(tagState.value).filter((id) => tagState.value[id] === 'add').map(Number));
const removeIds = computed(() => Object.keys(tagState.value).filter((id) => tagState.value[id] === 'remove').map(Number));
const changedFields = computed(() => fields.value.filter((field) => values[field.key] !== KEEP));

const changeSummary = computed(() => {
    const parts = changedFields.value.map((field) => {
        const value = values[field.key];

        return `${field.label}: ${value === '' ? 'очистить' : field.options.find((o) => o.value === value)?.label}`;
    });
    if (addIds.value.length) parts.push(`добавить тегов: ${addIds.value.length}`);
    if (removeIds.value.length) parts.push(`снять тегов: ${removeIds.value.length}`);

    return parts.join(' · ');
});

function close() {
    if (!props.busy) emit('update:open', false);
}

function apply() {
    const payload = { add_tag_ids: addIds.value, remove_tag_ids: removeIds.value };
    for (const field of changedFields.value) {
        payload[field.key] = values[field.key];
    }
    emit('apply', payload);
}
</script>
