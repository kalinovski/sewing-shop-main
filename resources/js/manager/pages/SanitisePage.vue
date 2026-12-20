<template>
    <div class="space-y-5">
        <div>
            <h1 class="text-2xl font-normal text-brand-900">Порядок</h1>
            <p class="mt-1 text-sm font-light text-gray-500">То, что система не смогла разобрать сама и где нужно ваше решение.</p>
        </div>

        <!-- Sections -->
        <div class="flex flex-wrap gap-2 border-b border-gray-200 pb-3">
            <button
                type="button"
                class="rounded-full border px-3.5 py-1.5 text-sm font-light"
                :class="section === 'unlinked-sales' ? 'border-brand-700 bg-brand-700 text-white' : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50'"
                @click="section = 'unlinked-sales'"
            >
                Продажи без товара
                <span class="ml-1 opacity-80">{{ groups.length }}</span>
            </button>
        </div>

        <p v-if="notice" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-light text-emerald-800">{{ notice }}</p>
        <p v-if="error" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-light text-red-700">{{ error }}</p>

        <template v-if="section === 'unlinked-sales'">
            <p class="text-sm font-light text-gray-600">
                Строки из писем о продажах, которые не удалось сопоставить с товаром каталога: товар переименован, снят с Etsy или его ещё нет на сайте.
                Отметьте одну или несколько карточек, которые относятся к одному товару, и нажмите «Привязать к товару». Привязка запоминается,
                и при следующих импортах такие строки будут привязываться сами.
            </p>

            <!-- Toolbar -->
            <div class="sticky top-16 z-10 -mx-1 flex flex-wrap items-center gap-2 rounded-xl bg-gray-50/95 px-1 py-2 backdrop-blur">
                <button type="button" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-sm font-light text-gray-700 hover:bg-gray-50" @click="selectAll">Выбрать всё</button>
                <button type="button" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-sm font-light text-gray-700 hover:bg-gray-50 disabled:opacity-50" :disabled="!selectedKeys.length" @click="selected = {}">Снять выделение</button>
                <button
                    type="button"
                    class="rounded-lg bg-brand-700 px-3.5 py-1.5 text-sm font-normal text-white hover:bg-brand-600 disabled:opacity-50"
                    :disabled="!selectedKeys.length"
                    @click="openPicker()"
                >
                    Привязать к товару…
                </button>
                <span class="text-sm font-light text-gray-500">
                    Выбрано: {{ selectedKeys.length }}<template v-if="selectedKeys.length"> · {{ selectedUnits }} шт.</template>
                </span>
            </div>

            <div v-if="loading" class="py-10 text-center text-sm font-light text-gray-500">Загрузка…</div>
            <div v-else-if="!groups.length" class="rounded-2xl border border-gray-200 bg-white px-6 py-10 text-center text-sm font-light text-gray-500">
                Всё привязано — непривязанных продаж нет.
            </div>

            <!-- Cards -->
            <div v-else class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                <article
                    v-for="group in groups"
                    :key="group.key"
                    class="flex cursor-pointer select-none flex-col rounded-2xl border bg-white p-3 shadow-sm transition"
                    :class="selected[group.key] ? 'border-brand-500 ring-2 ring-brand-100' : 'border-gray-200 hover:border-gray-300'"
                    @click="toggle(group)"
                >
                    <div class="flex gap-3">
                        <span
                            class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded border-2 text-[11px] leading-none"
                            :class="selected[group.key] ? 'border-brand-700 bg-brand-700 text-white' : 'border-gray-300 bg-white text-transparent'"
                        >✓</span>
                        <div class="min-w-0 flex-1">
                            <div class="line-clamp-3 text-sm font-light leading-snug text-brand-900" :title="group.product_name">{{ group.product_name }}</div>
                            <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-[11px] font-light">
                                <span v-if="group.shop_name" class="rounded-full border px-2 py-0.5" :style="shopChipStyle(group.shop_color)">{{ group.shop_name }}</span>
                                <span v-if="group.is_junk" class="rounded-full bg-amber-100 px-2 py-0.5 text-amber-800" title="Похоже, что это не товар, а строка письма, которую парсер принял за товар">не товар?</span>
                                <a
                                    v-if="group.etsy_url"
                                    :href="group.etsy_url"
                                    target="_blank"
                                    rel="noopener"
                                    class="rounded-full border border-orange-200 px-2 py-0.5 text-orange-700 hover:bg-orange-50"
                                    @click.stop
                                >Etsy</a>
                            </div>
                            <div class="mt-2 text-xs font-light text-gray-600">
                                {{ group.quantity }} шт. · {{ money(group.revenue) }} · {{ periodLabel(group) }}
                            </div>
                        </div>
                    </div>

                    <div v-if="group.suggestions.length" class="mt-3 border-t border-gray-100 pt-2.5">
                        <div class="mb-1.5 text-[11px] font-light text-gray-500">Похоже на:</div>
                        <div class="space-y-1">
                            <button
                                v-for="s in group.suggestions"
                                :key="s.id"
                                type="button"
                                class="flex w-full items-center gap-2 rounded-lg border border-gray-100 px-1.5 py-1 text-left hover:border-brand-200 hover:bg-brand-50"
                                :title="'Привязать к этому товару'"
                                @click.stop="openPicker(group, s.id)"
                            >
                                <img v-if="productById[s.id]?.thumb" :src="productById[s.id].thumb" alt="" class="h-8 w-8 shrink-0 rounded object-cover" loading="lazy">
                                <span v-else class="h-8 w-8 shrink-0 rounded bg-gray-100"></span>
                                <span class="min-w-0 flex-1 truncate text-xs font-light text-gray-700">#{{ s.id }} {{ productById[s.id]?.name }}</span>
                                <span class="shrink-0 text-[10px] font-light text-gray-400">{{ Math.round(s.score) }}%</span>
                            </button>
                        </div>
                    </div>
                </article>
            </div>
        </template>

        <!-- Product picker -->
        <Teleport to="body">
            <div v-if="picker.open" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @click.self="closePicker">
                <div class="flex max-h-[90vh] w-full max-w-2xl flex-col rounded-2xl bg-white shadow-xl">
                    <div class="border-b border-gray-100 px-5 py-4">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <h2 class="text-lg font-normal text-brand-900">Какой это товар?</h2>
                                <p class="mt-0.5 text-sm font-light text-gray-500">
                                    {{ pickerGroups.length }} {{ plural(pickerGroups.length, 'позиция', 'позиции', 'позиций') }} · {{ pickerUnits }} шт. будут привязаны к выбранному товару.
                                </p>
                            </div>
                            <button type="button" class="text-xl leading-none text-gray-400 hover:text-gray-700" @click="closePicker">×</button>
                        </div>
                        <ul class="mt-2 max-h-24 space-y-0.5 overflow-y-auto text-xs font-light text-gray-600">
                            <li v-for="g in pickerGroups" :key="g.key" class="truncate">— {{ g.product_name }}</li>
                        </ul>
                        <input
                            ref="searchInput"
                            v-model="picker.q"
                            type="search"
                            placeholder="Поиск товара: название или №"
                            class="mt-3 w-full rounded-xl border border-gray-200 px-3.5 py-2 text-sm font-light outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                        >
                        <div class="mt-2 flex flex-wrap items-center gap-2 text-xs font-light text-gray-600">
                            <template v-if="pickerShops.length">
                                <span>Товары магазина:</span>
                                <span
                                    v-for="shop in pickerShops"
                                    :key="shop.id"
                                    class="rounded-full border px-2 py-0.5"
                                    :style="shopChipStyle(shop.color)"
                                >{{ shop.name }}</span>
                            </template>
                            <label class="ml-auto inline-flex items-center gap-1.5" title="Показать товары всех магазинов, например если выкройку перенесли в другой магазин">
                                <input v-model="picker.allShops" type="checkbox" class="rounded border-gray-300">
                                Все магазины
                            </label>
                        </div>
                    </div>

                    <div class="min-h-0 flex-1 overflow-y-auto px-3 py-3">
                        <template v-if="!picker.q && pickerSuggestions.length">
                            <div class="px-2 pb-1 text-[11px] font-light uppercase tracking-wide text-gray-400">Подсказки</div>
                            <ProductRow
                                v-for="p in pickerSuggestions"
                                :key="'s' + p.id"
                                :product="p"
                                :active="picker.productId === p.id"
                                @pick="picker.productId = p.id"
                            />
                            <div class="px-2 pb-1 pt-3 text-[11px] font-light uppercase tracking-wide text-gray-400">Все товары</div>
                        </template>
                        <ProductRow
                            v-for="p in pickerList"
                            :key="p.id"
                            :product="p"
                            :active="picker.productId === p.id"
                            @pick="picker.productId = p.id"
                        />
                        <div v-if="!pickerList.length" class="py-6 text-center text-sm font-light text-gray-500">Ничего не найдено.</div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 px-5 py-3">
                        <label class="inline-flex items-center gap-2 text-sm font-light text-gray-700" title="Следующие импорты из почты будут сами привязывать строки с таким названием к этому товару">
                            <input v-model="picker.remember" type="checkbox" class="rounded border-gray-300">
                            Запомнить для следующих импортов
                        </label>
                        <div class="flex gap-2">
                            <button type="button" class="rounded-lg border border-gray-200 px-3.5 py-1.5 text-sm font-light text-gray-700 hover:bg-gray-50" @click="closePicker">Отмена</button>
                            <button
                                type="button"
                                class="rounded-lg bg-brand-700 px-3.5 py-1.5 text-sm font-normal text-white hover:bg-brand-600 disabled:opacity-50"
                                :disabled="!picker.productId || picker.busy"
                                @click="link"
                            >
                                {{ picker.busy ? 'Привязываю…' : 'Привязать' }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>

<script setup>
import { computed, defineComponent, h, nextTick, onMounted, reactive, ref } from 'vue';
import api from '../api';
import { shopChipStyle } from '../utils/catalog';

const ProductRow = defineComponent({
    props: { product: { type: Object, required: true }, active: Boolean },
    emits: ['pick'],
    setup(props, { emit }) {
        return () => {
            const p = props.product;
            return h('button', {
                type: 'button',
                class: [
                    'flex w-full items-center gap-3 rounded-xl px-2 py-1.5 text-left',
                    props.active ? 'bg-brand-50 ring-2 ring-brand-300' : 'hover:bg-gray-50',
                ],
                onClick: () => emit('pick'),
            }, [
                p.thumb
                    ? h('img', { src: p.thumb, alt: '', class: 'h-11 w-11 shrink-0 rounded-lg object-cover', loading: 'lazy' })
                    : h('span', { class: 'h-11 w-11 shrink-0 rounded-lg bg-gray-100' }),
                h('span', { class: 'min-w-0 flex-1' }, [
                    h('span', { class: 'block truncate text-sm font-light text-brand-900' }, `#${p.id} ${p.name}`),
                    h('span', { class: 'mt-0.5 flex flex-wrap items-center gap-1.5 text-[11px] font-light text-gray-500' }, [
                        p.shop_name ? h('span', { class: 'rounded-full border px-1.5 py-px', style: shopChipStyle(p.shop_color) }, p.shop_name) : null,
                        p.kind !== 'pattern' ? h('span', {}, p.kind === 'video' ? 'видео' : p.kind) : null,
                        !p.is_published ? h('span', { class: 'rounded-full bg-amber-100 px-1.5 py-px text-amber-800' }, 'Черновик') : null,
                        h('span', {}, `продано ${p.sales_count}`),
                    ]),
                ]),
            ]);
        };
    },
});

const section = ref('unlinked-sales');
const loading = ref(true);
const groups = ref([]);
const products = ref([]);
const selected = ref({});
const notice = ref('');
const error = ref('');
const searchInput = ref(null);

const picker = reactive({ open: false, keys: [], q: '', productId: null, remember: true, busy: false, allShops: false });

const productById = computed(() => Object.fromEntries(products.value.map((p) => [p.id, p])));
const groupByKey = computed(() => Object.fromEntries(groups.value.map((g) => [g.key, g])));
const selectedKeys = computed(() => Object.keys(selected.value).filter((k) => selected.value[k] && groupByKey.value[k]));
const selectedUnits = computed(() => selectedKeys.value.reduce((sum, k) => sum + groupByKey.value[k].quantity, 0));

const pickerGroups = computed(() => picker.keys.map((k) => groupByKey.value[k]).filter(Boolean));
// Shops of the selected sale lines: the popup lists only their products unless "Все магазины" is on.
const pickerShops = computed(() => {
    const shops = {};
    for (const g of pickerGroups.value) {
        if (g.shop_id) {
            shops[g.shop_id] = { id: g.shop_id, name: g.shop_name, color: g.shop_color };
        }
    }
    return Object.values(shops);
});

const pickerUnits = computed(() => pickerGroups.value.reduce((sum, g) => sum + g.quantity, 0));

// Union of the selected lines' suggestions, best score first.
const pickerSuggestions = computed(() => {
    const best = {};
    for (const g of pickerGroups.value) {
        for (const s of g.suggestions) {
            best[s.id] = Math.max(best[s.id] ?? 0, s.score);
        }
    }
    return Object.entries(best)
        .sort((a, b) => b[1] - a[1])
        .map(([id]) => productById.value[id])
        .filter(Boolean);
});

const pickerList = computed(() => {
    const shopIds = pickerShops.value.map((shop) => shop.id);
    const pool = picker.allShops || !shopIds.length
        ? products.value
        : products.value.filter((p) => shopIds.includes(p.shop_id));
    const q = picker.q.trim().toLowerCase();
    if (!q) {
        return pool;
    }
    const words = q.split(/\s+/);
    return pool.filter((p) => {
        if (/^#?\d+$/.test(q)) {
            return String(p.id) === q.replace('#', '') || String(p.etsy_listing_id ?? '') === q;
        }
        const name = p.name.toLowerCase();
        return words.every((w) => name.includes(w));
    });
});

onMounted(load);

async function load() {
    loading.value = true;
    error.value = '';
    try {
        const { data } = await api.get('/sanitise/unlinked-sales');
        groups.value = data.data;
        products.value = data.products;
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось загрузить данные.';
    } finally {
        loading.value = false;
    }
}

function toggle(group) {
    selected.value = { ...selected.value, [group.key]: !selected.value[group.key] };
}

function selectAll() {
    selected.value = Object.fromEntries(groups.value.map((g) => [g.key, true]));
}

async function openPicker(group = null, productId = null) {
    // From a suggestion: that card plus whatever else is already selected.
    const keys = new Set(selectedKeys.value);
    if (group) {
        keys.add(group.key);
    }
    Object.assign(picker, { open: true, keys: [...keys], q: '', productId, remember: true, busy: false, allShops: false });
    await nextTick();
    searchInput.value?.focus();
}

function closePicker() {
    if (!picker.busy) {
        picker.open = false;
    }
}

async function link() {
    picker.busy = true;
    error.value = '';
    notice.value = '';
    const product = productById.value[picker.productId];
    try {
        const { data } = await api.post('/sanitise/unlinked-sales/link', {
            product_id: picker.productId,
            remember: picker.remember,
            groups: pickerGroups.value.map((g) => ({ shop_id: g.shop_id, product_name: g.product_name })),
        });
        const done = new Set(picker.keys);
        groups.value = groups.value.filter((g) => !done.has(g.key));
        selected.value = Object.fromEntries(Object.entries(selected.value).filter(([k]) => !done.has(k)));
        notice.value = `${data.message} Товар: #${product.id} ${product.name}.`;
        picker.busy = false;
        picker.open = false;
        // Refresh sales counts shown in the picker.
        load();
    } catch (e) {
        picker.busy = false;
        error.value = e.response?.data?.message || 'Не удалось привязать.';
    }
}

function money(value) {
    return '$' + Number(value || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function periodLabel(group) {
    const fmt = (v) => (v ? new Date(v.replace(' ', 'T')).toLocaleDateString('ru-RU', { month: 'short', year: 'numeric' }) : '');
    const a = fmt(group.first_sold_at);
    const b = fmt(group.last_sold_at);
    return a === b ? a : `${a} – ${b}`;
}

function plural(n, one, few, many) {
    const m10 = n % 10;
    const m100 = n % 100;
    if (m10 === 1 && m100 !== 11) return one;
    if (m10 >= 2 && m10 <= 4 && (m100 < 12 || m100 > 14)) return few;
    return many;
}
</script>
