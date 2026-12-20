<template>
    <div>
        <p v-if="loading" class="py-16 text-center text-sm font-light text-gray-400">Загрузка…</p>
        <p v-else-if="error" class="py-16 text-center text-sm font-light text-red-600">{{ error }}</p>
        <p v-else-if="!months.length && !sales.length" class="py-16 text-center text-sm font-light text-gray-400">Продаж на Etsy не было.</p>
        <template v-else>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="inline-flex rounded-xl border border-gray-200 p-0.5 text-sm">
                    <button
                        v-for="option in views"
                        :key="option.key"
                        type="button"
                        class="rounded-lg px-3 py-1 font-normal"
                        :class="view === option.key ? 'bg-brand-900 text-white' : 'text-gray-600 hover:bg-gray-50'"
                        @click="view = option.key"
                    >{{ option.label }}<span v-if="option.key === 'list'" class="ml-1 tabular-nums opacity-70">{{ sales.length }}</span></button>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-sm font-light text-gray-600">
                    Всего:
                    <span class="rounded bg-brand-50 px-1.5 py-px font-semibold tabular-nums text-brand-700">{{ data.total_units }} {{ plural(data.total_units, 'продажа', 'продажи', 'продаж') }}</span>
                    <span class="rounded bg-brand-50 px-1.5 py-px font-semibold tabular-nums text-brand-700">{{ money(data.total_revenue) }}</span>
                    <span v-if="months.length" class="text-xs text-gray-400">с {{ monthLabel(months[0].month, true) }}</span>
                </div>
            </div>

            <!-- By month -->
            <template v-if="view === 'chart'">
                <div class="mt-4 flex justify-end">
                    <div class="inline-flex rounded-xl border border-gray-200 p-0.5 text-xs">
                        <button
                            v-for="option in metrics"
                            :key="option.key"
                            type="button"
                            class="rounded-lg px-2.5 py-1 font-normal"
                            :class="metric === option.key ? 'bg-brand-700 text-white' : 'text-gray-600 hover:bg-gray-50'"
                            @click="metric = option.key"
                        >{{ option.label }}</button>
                    </div>
                </div>
                <div class="mt-2 overflow-x-auto">
                    <div class="flex h-64 items-end gap-1 border-b border-gray-200 pt-6" :style="{ minWidth: `${months.length * 34}px` }">
                        <div
                            v-for="row in months"
                            :key="row.month"
                            class="group relative flex h-full flex-1 cursor-pointer flex-col items-center justify-end"
                            :title="`${monthLabel(row.month, true)}: ${row.units} ${plural(row.units, 'продажа', 'продажи', 'продаж')}, ${money(row.revenue)}`"
                            @click="row.units && openMonth(row.month)"
                        >
                            <span v-if="value(row)" class="mb-1 whitespace-nowrap text-[11px] font-semibold tabular-nums text-brand-700">{{ metric === 'revenue' ? moneyShort(row.revenue) : row.units }}</span>
                            <div
                                class="w-full max-w-[40px] rounded-t-md transition-colors"
                                :class="value(row) ? 'bg-brand-500 group-hover:bg-brand-700' : 'bg-gray-100'"
                                :style="{ height: barHeight(row) }"
                            ></div>
                        </div>
                    </div>
                    <div class="flex gap-1 pt-1.5" :style="{ minWidth: `${months.length * 34}px` }">
                        <div v-for="row in months" :key="row.month" class="flex-1 text-center text-[10px] font-light leading-tight text-gray-500">
                            {{ monthLabel(row.month) }}<br>
                            <span v-if="row.month.endsWith('-01') || row === months[0]" class="text-gray-400">{{ row.month.slice(0, 4) }}</span>
                        </div>
                    </div>
                </div>
                <p class="mt-2 text-[11px] font-light text-gray-400">Нажмите на столбик, чтобы увидеть продажи этого месяца.</p>
            </template>

            <!-- List of sales -->
            <template v-else>
                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <select v-model="monthFilter" class="rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-sm text-gray-700 outline-none focus:border-brand-500">
                        <option value="">Все месяцы</option>
                        <option v-for="m in saleMonths" :key="m" :value="m">{{ monthLabel(m, true) }}</option>
                    </select>
                    <span class="text-xs font-light text-gray-500">
                        {{ filtered.length }} {{ plural(filtered.length, 'продажа', 'продажи', 'продаж') }} · {{ money2(filteredPaid) }}
                        <template v-if="filteredCoupon"> · с купоном {{ filteredCoupon }}</template>
                        <template v-if="filteredReturning"> · повторных покупателей {{ filteredReturning }}</template>
                    </span>
                </div>
                <div class="mt-3 overflow-x-auto rounded-xl border border-gray-100" :class="maxHeight">
                    <table class="w-full min-w-[40rem] text-sm">
                        <thead class="sticky top-0 bg-gray-50 text-left text-[11px] font-normal uppercase tracking-wide text-gray-500">
                            <tr>
                                <th class="px-3 py-2 font-normal">Дата</th>
                                <th v-if="manyShops" class="px-3 py-2 font-normal">Магазин</th>
                                <th class="px-3 py-2 text-right font-normal">Шт.</th>
                                <th class="px-3 py-2 text-right font-normal">Цена</th>
                                <th class="px-3 py-2 text-right font-normal">Оплачено</th>
                                <th class="px-3 py-2 font-normal">Купон</th>
                                <th class="px-3 py-2 font-normal">Страна</th>
                                <th class="px-3 py-2 font-normal">Покупатель</th>
                                <th class="px-3 py-2 font-normal">Заказ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <template v-for="(s, i) in filtered" :key="i">
                            <tr class="hover:bg-gray-50/60" :class="openBuyer === s.order_id ? 'bg-brand-50/40' : ''">
                                <td class="whitespace-nowrap px-3 py-2 tabular-nums text-gray-800">{{ dateLabel(s.sold_at) }} <span class="text-xs text-gray-400">{{ s.sold_at.slice(11) }}</span></td>
                                <td v-if="manyShops" class="whitespace-nowrap px-3 py-2 font-light text-gray-600">{{ s.shop }}</td>
                                <td class="px-3 py-2 text-right tabular-nums text-gray-700">{{ s.quantity }}</td>
                                <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums font-light text-gray-500">{{ money2(s.list) }}</td>
                                <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-gray-900">{{ money2(s.paid) }}</td>
                                <td class="px-3 py-2"><span v-if="s.coupon" class="rounded bg-amber-50 px-1.5 py-px text-xs text-amber-800">{{ s.coupon }}</span></td>
                                <td class="whitespace-nowrap px-3 py-2 font-light text-gray-600">{{ s.country || '—' }}</td>
                                <td class="whitespace-nowrap px-3 py-2 text-xs font-light">
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1 rounded px-1 py-px hover:bg-gray-100"
                                        :title="s.buyer_orders > 1 ? 'Все заказы этого покупателя' : 'Покупатель'"
                                        @click="toggleBuyer(s.order_id)"
                                    >
                                        <span v-if="s.returning" class="rounded bg-emerald-50 px-1.5 py-px text-emerald-800">повторный</span>
                                        <span v-else class="text-gray-500">новый</span>
                                        <span v-if="s.buyer_orders > 1" class="text-gray-500 underline decoration-dotted underline-offset-2">{{ s.buyer_orders }} {{ plural(s.buyer_orders, 'заказ', 'заказа', 'заказов') }}</span>
                                        <UiIcon name="chevron-down" size="h-3 w-3" class="text-gray-400 transition" :class="openBuyer === s.order_id ? 'rotate-180' : ''" />
                                    </button>
                                </td>
                                <td class="whitespace-nowrap px-3 py-2 text-xs font-light tabular-nums text-gray-400">{{ s.etsy_order_id || '—' }}</td>
                            </tr>
                            <tr v-if="openBuyer === s.order_id">
                                <td :colspan="manyShops ? 9 : 8" class="bg-gray-50/70 px-4 py-3">
                                    <BuyerOrders :order-id="s.order_id" :highlight-order="s.order_id" :highlight-product="Number(productId)" />
                                </td>
                            </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </template>
        </template>
    </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import api from '../api';
import UiIcon from './UiIcon.vue';
import BuyerOrders from './BuyerOrders.vue';

const props = defineProps({
    productId: { type: [Number, String], default: null },
    // Tailwind max-height for the list, so a long history scrolls inside the popup.
    maxHeight: { type: String, default: 'max-h-[26rem] overflow-y-auto' },
});
const emit = defineEmits(['loaded']);

const openBuyer = ref(null);

function toggleBuyer(orderId) {
    openBuyer.value = openBuyer.value === orderId ? null : orderId;
}

const views = [
    { key: 'chart', label: 'По месяцам' },
    { key: 'list', label: 'Список продаж' },
];
const metrics = [
    { key: 'units', label: 'Штуки' },
    { key: 'revenue', label: 'Выручка' },
];
const view = ref('chart');
const metric = ref('units');
const monthFilter = ref('');
const data = ref(null);
const loading = ref(false);
const error = ref('');
const months = computed(() => data.value?.months || []);
const sales = computed(() => data.value?.sales || []);
const maxValue = computed(() => Math.max(1, ...months.value.map((row) => value(row))));
const saleMonths = computed(() => [...new Set(sales.value.map((s) => s.sold_at.slice(0, 7)))]);
const manyShops = computed(() => new Set(sales.value.map((s) => s.shop)).size > 1);
const filtered = computed(() => (monthFilter.value ? sales.value.filter((s) => s.sold_at.startsWith(monthFilter.value)) : sales.value));
const filteredPaid = computed(() => filtered.value.reduce((sum, s) => sum + s.paid, 0));
const filteredCoupon = computed(() => filtered.value.filter((s) => s.coupon).length);
const filteredReturning = computed(() => filtered.value.filter((s) => s.returning).length);
const monthNames = ['янв', 'фев', 'мар', 'апр', 'май', 'июн', 'июл', 'авг', 'сен', 'окт', 'ноя', 'дек'];

function value(row) {
    return metric.value === 'revenue' ? row.revenue : row.units;
}

function barHeight(row) {
    const v = value(row);

    // Leave room for the number above the bar; empty months get a thin line.
    return v ? `${Math.max(2, (v / maxValue.value) * 85)}%` : '2px';
}

function openMonth(month) {
    monthFilter.value = month;
    view.value = 'list';
}

function monthLabel(key, withYear = false) {
    const [year, month] = key.split('-');
    const label = monthNames[Number(month) - 1];

    return withYear ? `${label} ${year}` : label;
}

function dateLabel(ymd) {
    const [y, m, d] = ymd.slice(0, 10).split('-');

    return `${d}.${m}.${y}`;
}

function plural(n, one, few, many) {
    const mod10 = n % 10;
    const mod100 = n % 100;
    if (mod10 === 1 && mod100 !== 11) return one;
    if (mod10 >= 2 && mod10 <= 4 && (mod100 < 10 || mod100 >= 20)) return few;

    return many;
}

function money(v) {
    return new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'USD', maximumFractionDigits: 0 }).format(v || 0);
}

function money2(v) {
    return new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'USD', minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(v || 0);
}

function moneyShort(v) {
    return `$${Math.round(v)}`;
}

async function load(id) {
    data.value = null;
    error.value = '';
    monthFilter.value = '';
    openBuyer.value = null;
    if (!id) return;
    loading.value = true;
    try {
        const response = await api.get(`/products/${id}/sales`);
        if (String(id) === String(props.productId)) {
            data.value = response.data.data;
            emit('loaded', data.value);
        }
    } catch (e) {
        error.value = e?.response?.data?.message || 'Не удалось загрузить продажи.';
    } finally {
        loading.value = false;
    }
}

watch(() => props.productId, load, { immediate: true });
</script>
