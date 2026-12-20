<template>
    <div class="space-y-5">
        <div>
            <h1 class="text-xl font-normal text-brand-900">Покупатели</h1>
            <p class="mt-1 text-sm font-light text-gray-500">
                Покупатели с Etsy (по письмам о заказах) и с сайта: один покупатель — один адрес почты, все его заказы вместе.
                Выручка — после скидок, без налога; на сайте — оплаченное деньгами, за вычетом возвратов.
            </p>
        </div>

        <div class="grid gap-3 sm:grid-cols-5">
            <div v-for="card in cards" :key="card.label" class="rounded-2xl border border-gray-200 bg-white px-4 py-3 shadow-sm">
                <div class="text-xs font-light text-gray-500">{{ card.label }}</div>
                <div class="mt-1 text-xl font-normal tabular-nums text-brand-900">{{ card.value }}</div>
                <div v-if="card.hint" class="text-[11px] font-light text-gray-400">{{ card.hint }}</div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button
                v-for="shop in [{ id: null, name: 'Все магазины' }, ...shops]"
                :key="shop.id ?? 'all'"
                type="button"
                class="rounded-full border px-3.5 py-1.5 text-sm"
                :class="shopId === shop.id ? 'border-brand-900 bg-brand-900 text-white' : 'border-gray-200 bg-white text-gray-700 hover:border-gray-300'"
                @click="setShop(shop.id)"
            >{{ shop.name }}</button>
            <span class="mx-1 h-6 w-px bg-gray-200"></span>
            <button
                v-for="s in SOURCES"
                :key="s.id ?? 'all'"
                type="button"
                class="rounded-full border px-3 py-1.5 text-sm"
                :class="source === s.id ? 'border-brand-700 bg-brand-700 text-white' : 'border-gray-200 bg-white text-gray-600 hover:border-gray-300'"
                :title="s.hint"
                @click="setSource(s.id)"
            >{{ s.label }}</button>
            <label class="ml-1 flex items-center gap-2 text-sm font-light text-gray-600">
                <input v-model="repeatOnly" type="checkbox" class="rounded border-gray-300" @change="reload" />
                Только повторные
            </label>
            <input
                v-model.trim="q"
                type="search"
                placeholder="Имя на Etsy или почта"
                class="ml-auto w-64 rounded-xl border border-gray-200 px-3 py-2 text-sm outline-none focus:border-brand-500"
                @input="onSearch"
            />
        </div>

        <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-sm">
            <table class="w-full min-w-[56rem] text-sm">
                <thead class="bg-gray-50 text-left text-[11px] uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-4 py-2.5 font-normal">Покупатель</th>
                        <th v-for="col in COLUMNS" :key="col.key" class="px-3 py-2.5 font-normal" :class="col.right ? 'text-right' : ''">
                            <button v-if="col.sort" type="button" class="inline-flex items-center gap-1 uppercase hover:text-brand-900" :class="sort === col.sort ? 'text-brand-900' : ''" @click="setSort(col.sort)">
                                {{ col.label }}
                                <UiIcon v-if="sort === col.sort" name="chevron-down" size="h-3 w-3" :class="dir === 'asc' ? 'rotate-180' : ''" />
                            </button>
                            <template v-else>{{ col.label }}</template>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-if="loading && !rows.length"><td :colspan="COLUMNS.length + 1" class="py-12 text-center text-sm font-light text-gray-400">Загрузка…</td></tr>
                    <tr v-else-if="!rows.length"><td :colspan="COLUMNS.length + 1" class="py-12 text-center text-sm font-light text-gray-400">Никого не нашлось.</td></tr>
                    <tr v-for="(b, i) in rows" :key="b.id" class="cursor-pointer hover:bg-gray-50" :class="loading ? 'opacity-60' : ''" @click="open(b)">
                        <td class="px-4 py-2.5">
                            <div class="flex items-center gap-2">
                                <span class="w-7 shrink-0 text-right text-xs tabular-nums text-gray-300">{{ (page - 1) * 50 + i + 1 }}</span>
                                <div class="min-w-0">
                                    <div class="truncate text-gray-900">{{ b.username || b.name || '—' }}</div>
                                    <div class="truncate text-xs font-light text-gray-400">
                                        {{ b.email }}<span v-if="b.has_account" class="ml-1.5 rounded bg-gray-100 px-1 text-[10px] text-gray-600">аккаунт на сайте</span>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="px-3 py-2.5 text-right tabular-nums" :class="b.orders > 1 ? 'text-emerald-700' : 'text-gray-700'">
                            {{ b.orders }}
                            <div v-if="b.site_orders" class="text-[11px] font-light text-brand-700">сайт {{ b.site_orders }}</div>
                        </td>
                        <td class="px-3 py-2.5 text-right tabular-nums text-gray-700">{{ b.items }}</td>
                        <td class="px-3 py-2.5 text-right tabular-nums text-gray-900">{{ money2(b.revenue) }}</td>
                        <td class="px-3 py-2.5 text-right tabular-nums font-light text-gray-500">{{ money2(b.avg_order) }}</td>
                        <td class="whitespace-nowrap px-3 py-2.5 tabular-nums font-light text-gray-600">{{ dateLabel(b.first) }}</td>
                        <td class="whitespace-nowrap px-3 py-2.5 tabular-nums font-light text-gray-600">{{ dateLabel(b.last) }}</td>
                        <td class="px-3 py-2.5 text-xs font-light text-gray-500">{{ b.shops.join(', ') }}</td>
                        <td class="px-3 py-2.5 text-xs font-light text-gray-500">{{ b.country || '—' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-if="lastPage > 1" class="flex items-center justify-center gap-2 text-sm">
            <button type="button" class="rounded-lg border border-gray-200 px-3 py-1.5 text-gray-700 hover:bg-gray-50 disabled:opacity-40" :disabled="page <= 1 || loading" @click="go(page - 1)">Назад</button>
            <span class="px-2 font-light tabular-nums text-gray-500">{{ page }} из {{ lastPage }}</span>
            <button type="button" class="rounded-lg border border-gray-200 px-3 py-1.5 text-gray-700 hover:bg-gray-50 disabled:opacity-40" :disabled="page >= lastPage || loading" @click="go(page + 1)">Далее</button>
        </div>
        <p v-if="error" class="text-sm text-red-600">{{ error }}</p>

        <!-- One buyer's orders -->
        <Teleport to="body">
            <div v-if="current" class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black/40 p-3 sm:p-8" @mousedown.self="current = null">
                <div class="w-full max-w-3xl rounded-2xl bg-white shadow-xl">
                    <div class="flex items-start gap-3 border-b border-gray-100 px-5 py-4">
                        <div class="min-w-0 flex-1">
                            <h2 class="truncate text-base font-normal text-brand-900">{{ current.username || current.name || 'Покупатель' }}</h2>
                            <div class="mt-0.5 flex flex-wrap gap-x-3 text-xs font-light text-gray-500">
                                <a v-if="current.email" :href="`mailto:${current.email}`" class="hover:text-brand-700 hover:underline">{{ current.email }}</a>
                                <a v-if="current.username" :href="`https://www.etsy.com/people/${encodeURIComponent(current.username)}`" target="_blank" rel="noopener" class="text-brand-700 hover:underline">Профиль на Etsy</a>
                                <span>Покупает с {{ dateLabel(current.first) }}</span>
                                <span v-if="current.has_account">есть аккаунт на сайте</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" class="rounded-lg border border-gray-200 p-1.5 text-gray-600 hover:bg-gray-50 disabled:opacity-30" :disabled="currentIndex <= 0" aria-label="Предыдущий" @click="step(-1)">
                                <UiIcon name="chevron" size="h-4 w-4" class="rotate-180" />
                            </button>
                            <button type="button" class="rounded-lg border border-gray-200 p-1.5 text-gray-600 hover:bg-gray-50 disabled:opacity-30" :disabled="currentIndex >= rows.length - 1" aria-label="Следующий" @click="step(1)">
                                <UiIcon name="chevron" size="h-4 w-4" />
                            </button>
                        </div>
                        <button type="button" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700" aria-label="Закрыть" @click="current = null">
                            <UiIcon name="close" size="h-4 w-4" />
                        </button>
                    </div>
                    <div class="max-h-[75vh] overflow-y-auto bg-gray-50/60 px-5 py-4">
                        <BuyerOrders :customer-id="current.id" hide-header />
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import api from '../api';
import UiIcon from '../components/UiIcon.vue';
import BuyerOrders from '../components/BuyerOrders.vue';

const COLUMNS = [
    { key: 'orders', label: 'Заказы', sort: 'orders', right: true },
    { key: 'items', label: 'Выкройки', sort: 'items', right: true },
    { key: 'revenue', label: 'Выручка', sort: 'revenue', right: true },
    { key: 'avg', label: 'Ср. заказ', right: true },
    { key: 'first', label: 'Первый', sort: 'first' },
    { key: 'last', label: 'Последний', sort: 'last' },
    { key: 'shops', label: 'Где покупал' },
    { key: 'country', label: 'Страна' },
];

const SOURCES = [
    { id: null, label: 'Все' },
    { id: 'etsy', label: 'Только Etsy' },
    { id: 'site', label: 'Только сайт' },
    { id: 'both', label: 'Etsy и сайт' },
    { id: 'moved', label: 'Перешли с Etsy', hint: 'Сначала купили на Etsy, потом на сайте' },
];

const rows = ref([]);
const source = ref(null);
const shops = ref([]);
const summary = ref(null);
const loading = ref(false);
const error = ref('');
const sort = ref('revenue');
const dir = ref('desc');
const shopId = ref(null);
const repeatOnly = ref(false);
const q = ref('');
const page = ref(1);
const lastPage = ref(1);
const current = ref(null);

const currentIndex = computed(() => rows.value.findIndex((r) => r.id === current.value?.id));
const cards = computed(() => {
    const s = summary.value;
    if (!s) return [];
    const repeatPct = s.buyers ? Math.round((s.repeat_buyers / s.buyers) * 1000) / 10 : 0;

    return [
        { label: 'Покупателей', value: s.buyers.toLocaleString('ru-RU') },
        { label: 'Повторных', value: s.repeat_buyers.toLocaleString('ru-RU'), hint: `${repeatPct}% купили больше одного раза` },
        { label: 'Заказов', value: s.orders.toLocaleString('ru-RU'), hint: s.buyers ? `${(s.orders / s.buyers).toFixed(2)} на покупателя` : '' },
        { label: 'Выручка', value: money2(s.revenue), hint: s.buyers ? `${money2(s.revenue / s.buyers)} на покупателя` : '' },
        { label: 'Покупали на сайте', value: s.site_buyers.toLocaleString('ru-RU'), hint: `из них ${s.both_buyers} и на Etsy` },
    ];
});

let seq = 0;
async function load() {
    const mine = ++seq;
    loading.value = true;
    error.value = '';
    try {
        const params = { sort: sort.value, dir: dir.value, page: page.value };
        if (shopId.value) params.shop_id = shopId.value;
        if (repeatOnly.value) params.repeat = 1;
        if (source.value) params.source = source.value;
        if (q.value) params.q = q.value;
        const { data } = await api.get('/buyers', { params });
        if (mine !== seq) return;
        rows.value = data.data;
        shops.value = data.shops;
        summary.value = data.meta.summary;
        lastPage.value = data.meta.last_page;
    } catch {
        if (mine === seq) error.value = 'Не удалось загрузить покупателей.';
    } finally {
        if (mine === seq) loading.value = false;
    }
}

function reload() {
    page.value = 1;
    load();
}

function setSort(key) {
    if (sort.value === key) {
        dir.value = dir.value === 'desc' ? 'asc' : 'desc';
    } else {
        sort.value = key;
        dir.value = 'desc';
    }
    reload();
}

function setSource(id) {
    source.value = id;
    reload();
}

function setShop(id) {
    shopId.value = id;
    reload();
}

let searchTimer = null;
function onSearch() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(reload, 300);
}

function go(p) {
    page.value = p;
    load();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function open(b) {
    current.value = b;
}

function step(delta) {
    const next = rows.value[currentIndex.value + delta];
    if (next) current.value = next;
}

function onKey(e) {
    if (!current.value) return;
    const tag = (e.target?.tagName || '').toLowerCase();
    if (tag === 'input' || tag === 'textarea') return;
    if (e.key === 'Escape') current.value = null;
    else if (e.key === 'ArrowRight') step(1);
    else if (e.key === 'ArrowLeft') step(-1);
}

function dateLabel(ymd) {
    if (!ymd) return '—';
    const [y, m, d] = ymd.split('-');

    return `${d}.${m}.${y}`;
}

function money2(v) {
    return new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'USD', minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(v || 0);
}

onMounted(() => {
    load();
    window.addEventListener('keydown', onKey);
});
onBeforeUnmount(() => window.removeEventListener('keydown', onKey));
</script>
