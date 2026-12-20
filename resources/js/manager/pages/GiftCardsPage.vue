<template>
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-brand-900">Подарочные сертификаты</h1>
                <p class="mt-1 text-sm text-gray-500">
                    Покупаются на сайте, когда включена «Продажа на сайте». Код вводят в корзине — сумма списывается частями.
                </p>
            </div>
            <button
                type="button"
                class="inline-flex items-center justify-center rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-600"
                @click="showIssue = !showIssue"
            >
                {{ showIssue ? 'Скрыть форму' : 'Выпустить сертификат' }}
            </button>
        </div>

        <div v-if="notice" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ notice }}</div>
        <div v-if="error" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ error }}</div>

        <form v-if="showIssue" class="grid gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:grid-cols-2" @submit.prevent="issue">
            <p class="text-sm text-gray-500 sm:col-span-2">
                Сертификат без оплаты — например, в подарок или в качестве извинения. Он сразу активен.
            </p>
            <label class="grid gap-1 text-sm">
                <span class="font-medium text-gray-700">Сумма, $</span>
                <input v-model.number="form.amount" type="number" min="1" step="1" required class="rounded-xl border border-gray-200 px-3 py-2">
                <span v-if="formErrors.amount" class="text-xs text-red-600">{{ formErrors.amount[0] }}</span>
            </label>
            <label class="grid gap-1 text-sm">
                <span class="font-medium text-gray-700">Email получателя</span>
                <input v-model="form.recipient_email" type="email" required class="rounded-xl border border-gray-200 px-3 py-2">
                <span v-if="formErrors.recipient_email" class="text-xs text-red-600">{{ formErrors.recipient_email[0] }}</span>
            </label>
            <label class="grid gap-1 text-sm">
                <span class="font-medium text-gray-700">Имя получателя (для письма)</span>
                <input v-model="form.recipient_name" type="text" class="rounded-xl border border-gray-200 px-3 py-2">
            </label>
            <label class="grid gap-1 text-sm">
                <span class="font-medium text-gray-700">От кого (подпись в письме)</span>
                <input v-model="form.sender_name" type="text" class="rounded-xl border border-gray-200 px-3 py-2">
            </label>
            <label class="grid gap-1 text-sm sm:col-span-2">
                <span class="font-medium text-gray-700">Сообщение (на английском — письмо уходит покупателю)</span>
                <textarea v-model="form.message" rows="3" maxlength="500" class="rounded-xl border border-gray-200 px-3 py-2" />
            </label>
            <label class="flex items-center gap-2 text-sm sm:col-span-2">
                <input v-model="form.send" type="checkbox" class="h-4 w-4">
                <span>Сразу отправить письмо с сертификатом получателю</span>
            </label>
            <div class="sm:col-span-2">
                <button type="submit" :disabled="saving" class="rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-600 disabled:opacity-50">
                    {{ saving ? 'Выпускаем…' : 'Выпустить' }}
                </button>
            </div>
        </form>

        <div class="grid gap-3 sm:grid-cols-2">
            <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Активных сертификатов</div>
                <div class="mt-1 text-2xl font-semibold text-brand-900">{{ summary.active_cards ?? 0 }}</div>
            </div>
            <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Ещё не потрачено на них</div>
                <div class="mt-1 text-2xl font-semibold text-brand-900">{{ money(summary.outstanding ?? 0) }}</div>
                <div class="mt-1 text-xs text-gray-500">обязательство магазина перед покупателями</div>
            </div>
        </div>

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <input
                v-model="q"
                type="search"
                placeholder="Код, email или имя получателя"
                class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm sm:max-w-sm"
                @input="debouncedLoad"
            >
            <select v-model="status" class="rounded-xl border border-gray-200 px-3 py-2.5 text-sm" @change="load(1)">
                <option value="">Все статусы</option>
                <option value="active">Активные</option>
                <option value="pending">Ждут оплаты</option>
                <option value="disabled">Отключённые</option>
            </select>
        </div>

        <div v-if="loading && rows.length === 0" class="rounded-2xl border border-gray-200 bg-white p-8 text-sm text-gray-500">Загрузка…</div>
        <div v-else-if="rows.length === 0" class="rounded-2xl border border-dashed border-gray-300 bg-white p-8 text-sm text-gray-500">
            {{ q || status ? 'Ничего не нашлось.' : 'Сертификатов пока нет.' }}
        </div>

        <div v-else class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="border-b border-gray-100 bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Код</th>
                            <th class="px-4 py-3 font-semibold">Получатель</th>
                            <th class="px-4 py-3 font-semibold">Номинал / остаток</th>
                            <th class="px-4 py-3 font-semibold">Статус</th>
                            <th class="px-4 py-3 font-semibold">Откуда</th>
                            <th class="px-4 py-3 font-semibold text-right">Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template v-for="row in rows" :key="row.id">
                            <tr class="border-b border-gray-100">
                                <td class="px-4 py-3">
                                    <button type="button" class="font-mono text-sm font-semibold text-brand-800 hover:underline" @click="toggle(row)">
                                        {{ row.code }}
                                    </button>
                                    <div class="mt-0.5 text-xs text-gray-400">{{ formatDate(row.created_at) }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-gray-800">{{ row.recipient_name || '—' }}</div>
                                    <div class="text-xs text-gray-500">{{ row.recipient_email }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-800">{{ money(row.balance) }} <span class="text-gray-400">из {{ money(row.initial_amount) }}</span></div>
                                    <div class="mt-1 h-1.5 w-28 overflow-hidden rounded-full bg-gray-100">
                                        <div class="h-full bg-brand-600" :style="{ width: `${Math.round((row.balance / row.initial_amount) * 100)}%` }" />
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-medium" :class="statusClass[row.status]">
                                        {{ statusLabel[row.status] || row.status }}
                                    </span>
                                    <div v-if="row.delivered_at" class="mt-0.5 text-xs text-gray-400">письмо {{ formatDate(row.delivered_at) }}</div>
                                </td>
                                <td class="px-4 py-3 text-gray-600">
                                    <template v-if="row.order_number">
                                        Заказ {{ row.order_number }}
                                        <div v-if="row.purchaser" class="text-xs text-gray-500">{{ row.purchaser.email }}</div>
                                    </template>
                                    <span v-else>Выпущен вручную</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex justify-end gap-2">
                                        <button
                                            v-if="row.status === 'active'"
                                            type="button"
                                            class="rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                                            @click="resend(row)"
                                        >
                                            Отправить ещё раз
                                        </button>
                                        <button
                                            v-if="row.status === 'active' || row.status === 'expired'"
                                            type="button"
                                            class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50"
                                            @click="setStatus(row, 'disabled')"
                                        >
                                            Отключить
                                        </button>
                                        <button
                                            v-if="row.status === 'disabled'"
                                            type="button"
                                            class="rounded-lg border border-emerald-200 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50"
                                            @click="setStatus(row, 'active')"
                                        >
                                            Включить
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="openId === row.id" class="border-b border-gray-100 bg-gray-50/60">
                                <td colspan="6" class="px-4 py-4">
                                    <div v-if="!detail" class="text-sm text-gray-500">Загрузка истории…</div>
                                    <div v-else class="grid gap-3 text-sm">
                                        <div v-if="detail.message" class="rounded-xl bg-white p-3 italic text-gray-700">«{{ detail.message }}» — {{ detail.sender_name || 'без подписи' }}</div>
                                        <div class="font-semibold text-gray-700">История списаний</div>
                                        <div v-if="detail.transactions.length === 0" class="text-gray-500">Сертификатом ещё не пользовались.</div>
                                        <ul v-else class="grid gap-1">
                                            <li v-for="t in detail.transactions" :key="t.id" class="flex flex-wrap gap-x-4">
                                                <span class="w-28 text-gray-400">{{ formatDate(t.created_at) }}</span>
                                                <span :class="t.amount > 0 ? 'text-red-600' : 'text-emerald-700'" class="w-24 font-medium">
                                                    {{ t.amount > 0 ? '−' : '+' }}{{ money(Math.abs(t.amount)) }}
                                                </span>
                                                <span class="text-gray-600">{{ t.note }}</span>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div v-if="meta.last_page > 1" class="flex items-center justify-between border-t border-gray-100 px-4 py-3 text-sm">
                <button type="button" class="rounded-lg border border-gray-200 px-3 py-1.5 font-medium disabled:opacity-40" :disabled="meta.current_page <= 1" @click="load(meta.current_page - 1)">← Назад</button>
                <span class="text-gray-500">Страница {{ meta.current_page }} из {{ meta.last_page }} · всего {{ meta.total }}</span>
                <button type="button" class="rounded-lg border border-gray-200 px-3 py-1.5 font-medium disabled:opacity-40" :disabled="meta.current_page >= meta.last_page" @click="load(meta.current_page + 1)">Вперёд →</button>
            </div>
        </div>
    </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import api from '../api';

const statusLabel = { active: 'Активен', pending: 'Ждёт оплаты', disabled: 'Отключён', expired: 'Истёк' };
const statusClass = {
    active: 'bg-emerald-50 text-emerald-700',
    pending: 'bg-amber-50 text-amber-700',
    disabled: 'bg-gray-100 text-gray-500',
    expired: 'bg-gray-100 text-gray-500',
};

const rows = ref([]);
const meta = ref({ current_page: 1, last_page: 1, total: 0 });
const summary = ref({});
const q = ref('');
const status = ref('');
const loading = ref(false);
const error = ref('');
const notice = ref('');
const openId = ref(null);
const detail = ref(null);

const showIssue = ref(false);
const saving = ref(false);
const formErrors = ref({});
const emptyForm = () => ({ amount: 25, recipient_email: '', recipient_name: '', sender_name: '', message: '', send: true });
const form = reactive(emptyForm());

function money(v) {
    return `$${Number(v).toFixed(2)}`;
}

function formatDate(value) {
    return value ? new Date(value).toLocaleDateString('ru-RU', { day: 'numeric', month: 'short', year: 'numeric' }) : '—';
}

async function load(page = 1) {
    loading.value = true;
    error.value = '';
    try {
        const { data } = await api.get('/gift-cards', { params: { page, q: q.value.trim() || undefined, status: status.value || undefined } });
        rows.value = data.data;
        meta.value = data.meta;
        summary.value = data.summary;
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось загрузить сертификаты.';
    } finally {
        loading.value = false;
    }
}

let timer = null;
function debouncedLoad() {
    clearTimeout(timer);
    timer = setTimeout(() => load(1), 300);
}

async function toggle(row) {
    if (openId.value === row.id) {
        openId.value = null;
        return;
    }
    openId.value = row.id;
    detail.value = null;
    try {
        const { data } = await api.get(`/gift-cards/${row.id}`);
        detail.value = data.data;
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось загрузить историю.';
    }
}

async function issue() {
    saving.value = true;
    formErrors.value = {};
    error.value = '';
    try {
        const { data } = await api.post('/gift-cards', form);
        notice.value = `${data.message}: ${data.data.code}${form.send ? ` — письмо отправлено на ${data.data.recipient_email}` : ''}`;
        Object.assign(form, emptyForm());
        showIssue.value = false;
        await load(1);
    } catch (e) {
        formErrors.value = e.response?.data?.errors || {};
        error.value = e.response?.data?.message || 'Не удалось выпустить сертификат.';
    } finally {
        saving.value = false;
    }
}

async function setStatus(row, value) {
    if (value === 'disabled' && !window.confirm(`Отключить сертификат ${row.code}? Им больше нельзя будет расплатиться, пока вы его снова не включите.`)) {
        return;
    }
    try {
        const { data } = await api.put(`/gift-cards/${row.id}/status`, { status: value });
        notice.value = data.message;
        Object.assign(row, data.data);
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось изменить статус.';
    }
}

async function resend(row) {
    if (!window.confirm(`Отправить письмо с сертификатом ещё раз на ${row.recipient_email}?`)) {
        return;
    }
    try {
        const { data } = await api.post(`/gift-cards/${row.id}/resend`);
        notice.value = data.message;
        await load(meta.value.current_page);
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось отправить письмо.';
    }
}

onMounted(() => load(1));
</script>
