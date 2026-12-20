<template>
    <div class="space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h3 class="text-base font-semibold text-gray-900">Переводы витрины</h3>
                <p class="mt-1 max-w-2xl text-sm text-gray-500">
                    Тексты товара на других языках сайта. Переводятся машинно (Gemini) автоматически в течение 15 минут
                    после изменения английского текста. Здесь можно поправить перевод вручную или перевести заново.
                </p>
            </div>
            <button
                type="button"
                class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50"
                :disabled="busy || !data?.configured"
                @click="machine(null, false)"
            >
                {{ busy === 'all' ? 'Перевожу…' : 'Перевести недостающее' }}
            </button>
        </div>

        <p v-if="error" class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ error }}</p>
        <p v-if="data && !data.configured" class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">
            GEMINI_API_KEY не задан — машинный перевод недоступен, можно только править вручную.
        </p>
        <p v-if="loading && !data" class="text-sm text-gray-500">Загрузка…</p>

        <template v-if="data">
            <!-- Languages with progress -->
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="lang in data.locales"
                    :key="lang.code"
                    type="button"
                    class="flex items-center gap-2 rounded-lg border px-3 py-2 text-sm"
                    :class="lang.code === current ? 'border-indigo-500 bg-indigo-50 text-indigo-900' : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50'"
                    @click="select(lang.code)"
                >
                    <span class="font-semibold uppercase">{{ lang.code }}</span>
                    <span>{{ lang.name }}</span>
                    <span
                        class="rounded-full px-2 py-0.5 text-xs"
                        :class="lang.outdated ? 'bg-amber-100 text-amber-800' : lang.translated < lang.total ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-800'"
                    >
                        {{ lang.translated }}/{{ lang.total }}<template v-if="lang.outdated"> · устарело {{ lang.outdated }}</template>
                    </span>
                </button>
            </div>

            <div v-if="lang" class="space-y-4">
                <div class="flex flex-wrap items-center gap-3 text-sm">
                    <a :href="lang.url" target="_blank" rel="noopener" class="text-indigo-700 underline">Открыть на сайте ({{ lang.name }})</a>
                    <button
                        type="button"
                        class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50"
                        :disabled="busy || !data.configured"
                        @click="machine(lang.code, true)"
                    >
                        {{ busy === lang.code ? 'Перевожу…' : `Перевести заново (${lang.code.toUpperCase()})` }}
                    </button>
                    <span class="text-gray-400">Ручные правки при этом заменятся машинным переводом.</span>
                </div>

                <div v-for="field in data.fields" :key="field.field" class="rounded-xl border border-gray-200 p-4">
                    <div class="mb-2 flex flex-wrap items-center gap-2">
                        <span class="text-sm font-semibold text-gray-800">{{ field.label }}</span>
                        <span v-if="!hasSource(field)" class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-500">нет английского текста</span>
                        <template v-else>
                            <span v-if="!lang.fields[field.field].value" class="rounded-full bg-red-100 px-2 py-0.5 text-xs text-red-700">не переведено</span>
                            <span v-else-if="lang.fields[field.field].outdated" class="rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800">устарело — английский текст изменился</span>
                            <span v-else-if="lang.fields[field.field].machine" class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600">машинный перевод</span>
                            <span v-else class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs text-emerald-800">поправлено вручную</span>
                        </template>
                    </div>
                    <div v-if="hasSource(field)" class="grid gap-3 lg:grid-cols-2">
                        <div>
                            <div class="mb-1 text-xs uppercase tracking-wide text-gray-400">English</div>
                            <div
                                class="max-h-64 overflow-y-auto whitespace-pre-wrap rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-700"
                                :class="field.html ? 'font-mono text-xs' : ''"
                            >{{ field.source }}</div>
                        </div>
                        <div>
                            <div class="mb-1 text-xs uppercase tracking-wide text-gray-400">{{ lang.name }}</div>
                            <textarea
                                v-model="drafts[lang.code][field.field]"
                                :rows="field.long ? (field.html ? 12 : 4) : 2"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                                :class="field.html ? 'font-mono text-xs' : ''"
                            />
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50"
                        :disabled="busy || !dirty"
                        @click="save"
                    >
                        {{ busy === 'save' ? 'Сохранение…' : `Сохранить перевод (${lang.code.toUpperCase()})` }}
                    </button>
                    <span v-if="saved" class="text-sm text-emerald-700">Сохранено</span>
                </div>
            </div>
        </template>
    </div>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue';
import api from '../api';

const props = defineProps({
    productId: { type: [Number, String], required: true },
    active: { type: Boolean, default: false },
});

const data = ref(null);
const loading = ref(false);
const error = ref('');
const busy = ref('');
const saved = ref(false);
const current = ref('de');
const drafts = reactive({});

const lang = computed(() => data.value?.locales.find((l) => l.code === current.value) ?? null);

const dirty = computed(() => {
    if (!lang.value) return false;
    return Object.entries(drafts[lang.value.code] ?? {}).some(([field, value]) => (value ?? '') !== (lang.value.fields[field]?.value ?? ''));
});

function hasSource(field) {
    return (field.source ?? '').replace(/<[^>]*>/g, '').trim() !== '';
}

function apply(payload) {
    data.value = payload;
    for (const l of payload.locales) {
        drafts[l.code] = Object.fromEntries(Object.entries(l.fields).map(([field, f]) => [field, f.value ?? '']));
    }
    if (!payload.locales.some((l) => l.code === current.value) && payload.locales.length) {
        current.value = payload.locales[0].code;
    }
}

function select(code) {
    current.value = code;
    saved.value = false;
}

async function load() {
    loading.value = true;
    error.value = '';
    try {
        const { data: payload } = await api.get(`/products/${props.productId}/translations`);
        apply(payload);
    } catch {
        error.value = 'Не удалось загрузить переводы.';
    } finally {
        loading.value = false;
    }
}

async function save() {
    busy.value = 'save';
    error.value = '';
    saved.value = false;
    try {
        const { data: payload } = await api.put(`/products/${props.productId}/translations/${current.value}`, { fields: drafts[current.value] });
        apply(payload);
        saved.value = true;
    } catch {
        error.value = 'Не удалось сохранить перевод.';
    } finally {
        busy.value = '';
    }
}

async function machine(locale, force) {
    if (force && !confirm(`Перевести товар на ${locale.toUpperCase()} заново? Ручные правки этого языка заменятся.`)) return;
    busy.value = locale ?? 'all';
    error.value = '';
    try {
        const { data: payload } = await api.post(`/products/${props.productId}/translations/machine`, {
            locales: locale ? [locale] : undefined,
            force,
        }, { timeout: 300000 });
        apply(payload);
    } catch {
        error.value = 'Машинный перевод не удался. Попробуйте ещё раз.';
    } finally {
        busy.value = '';
    }
}

watch(() => props.active, (on) => { if (on) load(); }, { immediate: true });
</script>
