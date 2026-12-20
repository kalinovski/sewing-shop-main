<template>
    <div class="space-y-6" :class="{ 'mx-auto max-w-6xl': !embedded }">
        <div v-if="!embedded">
            <h1 class="text-2xl font-semibold text-brand-900">Юридические данные</h1>
            <p class="mt-1 text-sm font-light text-gray-500">
                Реквизиты продавца для «Условий продажи» (/terms), «Политики конфиденциальности» (/privacy) и согласий при оформлении заказа — на английском, русском и казахском.
            </p>
        </div>

        <p v-if="loading" class="text-sm text-gray-500">Загрузка…</p>
        <div v-else-if="loadError" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ loadError }}</div>

        <template v-else>
            <!-- Status -->
            <section
                class="rounded-2xl border p-5 text-sm shadow-sm"
                :class="ready ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-amber-200 bg-amber-50 text-amber-900'"
            >
                <div class="font-semibold">
                    {{ ready ? 'Все обязательные данные заполнены — страницы и оформление заказа открыты.' : 'Не всё заполнено' }}
                </div>
                <template v-if="!ready">
                    <p class="mt-1">
                        Пока не заполнено всё обязательное, страницы /terms и /privacy и оформление заказа закрыты для покупателей.
                        Вы (вошедший администратор) можете открыть их для проверки.
                    </p>
                    <ul class="mt-2 list-inside list-disc space-y-0.5">
                        <li v-for="m in missing" :key="m.key">
                            {{ m.label }}<span v-if="m.languages.length" class="text-amber-700"> — {{ m.languages.map((l) => l.toUpperCase()).join(', ') }}</span>
                        </li>
                    </ul>
                </template>

                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <div v-for="p in previews" :key="p.document" class="text-gray-700">
                        <div class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ p.title }}</div>
                        <div class="mt-1 flex flex-wrap gap-2">
                            <a
                                v-for="link in p.links"
                                :key="link.locale"
                                :href="link.url"
                                target="_blank"
                                rel="noopener"
                                class="rounded-lg border border-gray-200 bg-white px-2.5 py-1 text-xs text-brand-700 hover:border-brand-500"
                            >{{ link.locale.toUpperCase() }} ↗</a>
                        </div>
                    </div>
                </div>

                <div class="mt-4 text-xs text-gray-600">
                    Текущие версии:
                    <span class="font-mono">terms {{ versions.terms }}</span> ·
                    <span class="font-mono">privacy {{ versions.privacy }}</span> ·
                    <span class="font-mono">consent {{ versions.consent }}</span>
                    <span class="block mt-0.5 text-gray-500">Версия меняется при любом изменении текста или данных. В заказе сохраняется та версия, которую принял покупатель.</span>
                </div>
            </section>

            <!-- Form -->
            <form class="space-y-4 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm" @submit.prevent="save">
                <div v-for="field in fields" :key="field.key" class="border-b border-gray-100 pb-4 last:border-b-0">
                    <div class="mb-1.5 flex flex-wrap items-baseline gap-x-2">
                        <span class="text-sm font-medium text-gray-700">{{ field.label }}</span>
                        <span v-if="!field.required" class="text-xs font-light text-gray-400">необязательно</span>
                        <span v-if="isMissing(field.key)" class="text-xs text-amber-700">не заполнено</span>
                    </div>

                    <div v-if="field.multilingual" class="grid gap-2 lg:grid-cols-3">
                        <label v-for="(name, locale) in locales" :key="locale" class="block">
                            <span class="mb-0.5 block text-[11px] uppercase tracking-wide text-gray-400">{{ locale }} · {{ name }}</span>
                            <textarea
                                v-if="longFields.includes(field.key)"
                                v-model="form[field.key][locale]"
                                rows="3"
                                class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                                :class="{ 'border-amber-300': isMissing(field.key, locale) }"
                            ></textarea>
                            <input
                                v-else
                                v-model="form[field.key][locale]"
                                type="text"
                                class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                                :class="{ 'border-amber-300': isMissing(field.key, locale) }"
                            >
                        </label>
                    </div>
                    <input
                        v-else
                        v-model="form[field.key]"
                        :type="field.key === 'email' ? 'email' : field.key === 'website_url' ? 'url' : 'text'"
                        :inputmode="field.key === 'bin' ? 'numeric' : undefined"
                        :maxlength="field.key === 'bin' ? 12 : undefined"
                        class="w-full max-w-xl rounded-xl border border-gray-200 px-3 py-2 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                        :class="{ 'border-amber-300': isMissing(field.key), 'font-mono': field.key === 'bin' }"
                    >

                    <p v-if="errors[field.key]" class="mt-1 text-xs text-red-600">{{ errors[field.key][0] }}</p>
                    <p v-for="(locale) in Object.keys(locales)" v-show="errors[`${field.key}.${locale}`]" :key="locale" class="mt-1 text-xs text-red-600">
                        {{ locale.toUpperCase() }}: {{ errors[`${field.key}.${locale}`]?.[0] }}
                    </p>
                    <p v-if="hints[field.key]" class="mt-1 text-xs font-light text-gray-500">{{ hints[field.key] }}</p>
                </div>

                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-200 px-4 py-3 text-sm">
                    <input v-model="form[dbKey]" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-gray-300">
                    <span>
                        <span class="font-medium text-gray-800">База данных размещена в Казахстане (проверено) — только тогда на сайте появится фраза о хранении в Казахстане</span>
                        <span class="mt-0.5 block text-xs font-light text-gray-500">Отмечайте, только если сервер с базой данных действительно находится в Казахстане (уточните у хостинга).</span>
                    </span>
                </label>

                <div class="flex flex-wrap items-center gap-3">
                    <button
                        type="submit"
                        class="rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-normal text-white hover:bg-brand-600 disabled:opacity-50"
                        :disabled="saving"
                    >{{ saving ? 'Сохранение…' : 'Сохранить' }}</button>
                    <span v-if="message" class="text-sm text-emerald-700">{{ message }}</span>
                    <span v-if="error" class="text-sm text-red-600">{{ error }}</span>
                </div>
            </form>
        </template>
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import api from '../api';

// embedded: shown as a section of Настройки, which gives the title.
defineProps({ embedded: { type: Boolean, default: false } });

const loading = ref(true);
const loadError = ref('');
const saving = ref(false);
const message = ref('');
const error = ref('');
const errors = ref({});

const fields = ref([]);
const locales = ref({});
const dbKey = ref('db_in_kazakhstan');
const form = ref({});
const missing = ref([]);
const ready = ref(false);
const versions = ref({});
const previews = ref([]);

// Long texts get a textarea; the rest are one line.
const longFields = [
    'legal_address', 'actual_address', 'payment_methods', 'delivery_method', 'warranty_terms', 'personal_data_list',
    'data_processing_period', 'consent_period', 'third_party_transfer', 'cross_border_transfer', 'public_data_distribution', 'sales_scope',
];

const hints = {
    store_name: 'Как магазин называется на сайте (бренд), например в шапке.',
    website_url: 'Полный адрес с https://, без слэша в конце.',
    company_name: 'Как в справке о государственной регистрации, с организационно-правовой формой (ТОО / LLP / ЖШС).',
    bin: 'Ровно 12 цифр. Ведущие нули не терять — поле текстовое, вводите как в справке.',
    legal_address: 'Как в регистрационных документах, включая страну (Республика Казахстан) и индекс.',
    actual_address: 'Где фактически работает продавец; если совпадает с юридическим — повторите его.',
    phone: 'В международном формате: +7 …',
    email: 'На этот адрес покупатели пишут претензии и отказы — он должен реально читаться.',
    working_hours: 'С часовым поясом, например: Пн–Пт 10:00–18:00 (GMT+5, Астана).',
    authority_url: 'Официальная страница Комитета по защите прав потребителей на gov.kz для каждого языка.',
    payment_methods: 'Что реально подключено: банковские карты через платёжного провайдера, подарочные сертификаты и т. п.',
    delivery_method: 'Например: ссылка на скачивание PDF в личном кабинете и в письме после оплаты.',
    delivery_time: 'Например: сразу после подтверждения оплаты.',
    warranty_terms: 'Если гарантийного срока нет — так и напишите; не обещайте того, чего нет.',
    personal_data_list: 'Перечислите всё, что реально хранится: имя, email, данные заказа, отметки о согласиях (время, версия, язык), журнал скачиваний, обращения и претензии, IP-адрес и браузер.',
    data_processing_period: 'Сколько хранятся данные заказа и журналы (с учётом бухгалтерских сроков).',
    consent_period: 'Например: до отзыва согласия или до истечения срока хранения.',
    third_party_transfer: 'Кому и зачем: почтовый сервис (письма), платёжный провайдер (оплата и возвраты), хостинг (хранение). Без лишних получателей.',
    cross_border_transfer: 'Укажите, какие сервисы находятся за пределами РК и в каких странах: почтовый сервис, платёжный провайдер, хостинг.',
    public_data_distribution: 'Обычно: данные покупателей в общедоступных источниках не публикуются.',
    sales_scope: 'Если магазин работает только для нерезидентов РК — напишите это здесь; фраза добавится в раздел об оформлении заказа.',
};

function apply(data) {
    fields.value = data.fields;
    locales.value = data.locales;
    dbKey.value = data.db_key;
    form.value = data.values;
    missing.value = data.missing;
    ready.value = data.ready;
    versions.value = data.versions;
    previews.value = data.previews;
}

function isMissing(key, locale = null) {
    const m = missing.value.find((entry) => entry.key === key);
    if (!m) {
        return false;
    }

    return locale === null || m.languages.length === 0 || m.languages.includes(locale);
}

async function load() {
    loading.value = true;
    loadError.value = '';
    try {
        const { data } = await api.get('/legal');
        apply(data);
    } catch (e) {
        loadError.value = e.response?.data?.message || 'Не удалось загрузить данные.';
    } finally {
        loading.value = false;
    }
}

async function save() {
    saving.value = true;
    message.value = '';
    error.value = '';
    errors.value = {};
    try {
        const { data } = await api.put('/legal', form.value);
        apply(data);
        message.value = data.message || 'Сохранено';
    } catch (e) {
        errors.value = e.response?.data?.errors || {};
        error.value = e.response?.data?.message || 'Не удалось сохранить.';
    } finally {
        saving.value = false;
    }
}

onMounted(load);
</script>
