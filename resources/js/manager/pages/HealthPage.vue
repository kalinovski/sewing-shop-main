<template>
    <div class="space-y-5">
        <div>
            <h1 class="text-2xl font-normal text-brand-900">Проверка данных</h1>
            <p class="mt-1 text-sm font-light text-gray-500">
                Что скачать и загрузить, и что не заполнено в каталоге. Каждый пункт исчезает сам, когда данные появляются.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                class="rounded-full border px-3.5 py-1.5 text-sm font-light transition"
                :class="!shopId ? 'border-brand-900 bg-brand-900 text-white' : 'border-gray-200 bg-white text-gray-500 hover:bg-gray-50'"
                :disabled="loading"
                @click="setShop('')"
            >Все магазины</button>
            <button
                v-for="shop in data.shops || []"
                :key="shop.id"
                type="button"
                class="rounded-full border px-3.5 py-1.5 text-sm font-light transition"
                :class="shopId === String(shop.id) ? '' : 'border-gray-200 bg-white text-gray-500 hover:bg-gray-50'"
                :style="shopId === String(shop.id) ? shopChipStyle(shop.color) : null"
                :disabled="loading"
                @click="setShop(String(shop.id))"
            >{{ shop.name }}</button>
        </div>

        <p v-if="error" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-light text-red-700">{{ error }}</p>
        <div v-if="!loaded" class="py-16 text-center text-sm text-gray-400">Загрузка…</div>

        <template v-else>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="rounded-2xl border border-gray-200 bg-white p-4">
                    <div class="text-xs text-gray-500">Задач для вас</div>
                    <div class="mt-1 text-2xl font-light text-brand-900 tabular-nums">{{ tasks.length }}</div>
                    <div class="mt-0.5 text-[11px] font-light text-gray-400">скачать, загрузить, привязать</div>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-white p-4">
                    <div class="text-xs text-gray-500">Важных проблем в каталоге</div>
                    <div class="mt-1 text-2xl font-light tabular-nums" :class="criticalCount ? 'text-red-700' : 'text-emerald-700'">{{ criticalCount }}</div>
                    <div class="mt-0.5 text-[11px] font-light text-gray-400">мешают продавать на сайте</div>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-white p-4">
                    <div class="text-xs text-gray-500">Проверок пройдено</div>
                    <div class="mt-1 text-2xl font-light text-brand-900 tabular-nums">{{ passed.length }} из {{ checks.length }}</div>
                    <div class="mt-0.5 text-[11px] font-light text-gray-400">по каталогу выкроек</div>
                </div>
            </div>

            <!-- ============ To-dos ============ -->
            <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                <h3 class="text-sm font-semibold text-brand-900">Что сделать</h3>
                <p class="mb-3 mt-0.5 text-xs text-gray-500">Нажмите задачу, чтобы увидеть, где это взять. Сверху — самое срочное.</p>
                <div v-if="!tasks.length" class="py-4 text-center text-sm text-emerald-700">Всё загружено, задач нет.</div>
                <div class="space-y-2">
                    <div
                        v-for="t in tasks"
                        :key="t.id"
                        class="rounded-xl border border-l-4 border-gray-100"
                        :class="SEVERITY[t.severity].border"
                    >
                        <button type="button" class="flex w-full items-start gap-3 px-4 py-3 text-left" @click="toggleTask(t.id)">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm text-gray-900">{{ t.title }}</span>
                                    <span class="rounded-full px-2 py-0.5 text-[11px]" :class="SEVERITY[t.severity].badge">{{ SEVERITY[t.severity].task }}</span>
                                    <span class="text-[11px] font-light text-gray-400">{{ t.group }}</span>
                                </div>
                                <p class="mt-0.5 text-xs font-light text-gray-500">{{ t.detail }}</p>
                            </div>
                            <UiIcon name="chevron-down" size="mt-1 h-4 w-4" class="text-gray-400 transition" :class="openTask[t.id] ? 'rotate-180' : ''" />
                        </button>
                        <div v-if="openTask[t.id]" class="border-t border-gray-100 px-4 py-3">
                            <ol class="list-decimal space-y-1 pl-5 text-sm font-light text-gray-700">
                                <li v-for="(step, i) in t.steps" :key="t.id + '-s' + i">{{ step }}</li>
                            </ol>
                            <div v-if="t.months?.length" class="mt-3 flex flex-wrap gap-1.5">
                                <span v-for="m in t.months" :key="t.id + m" class="rounded-md border border-gray-200 px-2 py-0.5 text-xs text-gray-700">{{ formatMonth(m) }}</span>
                            </div>
                            <RouterLink
                                v-if="t.link"
                                :to="t.link"
                                class="mt-3 inline-flex items-center gap-1.5 rounded-lg border border-gray-200 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50"
                            >{{ t.link_label }}<UiIcon name="chevron" size="h-3.5 w-3.5" /></RouterLink>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ============ Catalog ============ -->
            <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                <h3 class="text-sm font-semibold text-brand-900">Каталог выкроек</h3>
                <p class="mb-3 mt-0.5 text-xs text-gray-500">«Исправить» открывает выкройки по очереди в короткой форме — только то, чего не хватает. Нажмите строку, чтобы увидеть список.</p>
                <div class="space-y-2">
                    <div v-for="c in failing" :key="c.id" class="rounded-xl border border-l-4 border-gray-100" :class="SEVERITY[c.severity].border">
                        <div role="button" tabindex="0" class="flex w-full cursor-pointer items-center gap-3 px-4 py-3 text-left" @click="toggleCheck(c.id)" @keydown.enter="toggleCheck(c.id)">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm text-gray-900">{{ c.title }}</span>
                                    <span class="rounded-full px-2 py-0.5 text-[11px]" :class="SEVERITY[c.severity].badge">{{ SEVERITY[c.severity].check }}</span>
                                </div>
                                <p class="mt-0.5 text-xs font-light text-gray-500">{{ c.hint }}</p>
                            </div>
                            <button
                                type="button"
                                class="shrink-0 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-sm text-gray-700 hover:border-brand-700 hover:text-brand-900"
                                @click.stop="openFix(c, 0)"
                            >Исправить</button>
                            <div class="w-20 shrink-0 text-right">
                                <div class="text-lg font-light tabular-nums text-gray-900">{{ c.count }}</div>
                                <div class="text-[11px] font-light text-gray-400">из {{ c.of }}</div>
                            </div>
                            <UiIcon name="chevron-down" size="h-4 w-4" class="text-gray-400 transition" :class="openCheck[c.id] ? 'rotate-180' : ''" />
                        </div>
                        <div v-if="openCheck[c.id]" class="grid gap-2 border-t border-gray-100 p-3 sm:grid-cols-2 xl:grid-cols-3">
                            <button
                                v-for="(it, i) in c.items"
                                :key="c.id + '-' + it.product_id"
                                type="button"
                                class="flex items-center gap-3 rounded-lg border p-2 text-left hover:border-gray-300 hover:bg-gray-50"
                                :class="fixedIds[c.id + '-' + it.product_id] ? 'border-emerald-200 bg-emerald-50/50' : 'border-gray-100'"
                                @click="openFix(c, i)"
                            >
                                <img v-if="it.thumb" :src="it.thumb" alt="" loading="lazy" class="h-12 w-12 shrink-0 rounded-md border border-gray-100 bg-gray-50 object-cover" />
                                <div v-else class="h-12 w-12 shrink-0 rounded-md border border-gray-100 bg-gray-50"></div>
                                <div class="min-w-0">
                                    <div class="line-clamp-2 text-xs font-light text-brand-900" :title="it.name">{{ it.name }}</div>
                                    <div class="mt-0.5 text-[11px] font-light text-gray-400">
                                        {{ it.shop }}<template v-if="it.note"> · {{ it.note }}</template><template v-if="!it.published"> · не опубликована</template>
                                    </div>
                                    <div v-if="fixedIds[c.id + '-' + it.product_id]" class="mt-0.5 text-[11px] text-emerald-700">исправлено</div>
                                </div>
                            </button>
                        </div>
                    </div>
                </div>
                <div v-if="passed.length" class="mt-4 flex flex-wrap items-center gap-1.5 text-xs">
                    <span class="mr-1 text-gray-500">В порядке:</span>
                    <span v-for="c in passed" :key="'ok-' + c.id" class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-emerald-800">
                        <UiIcon name="check" size="h-3 w-3" />{{ c.title.replace(/^Нет /, '').replace(/^Не /, '') }}
                    </span>
                </div>
            </section>
        </template>

        <HealthFixModal v-model:index="fixIndex" :check="fixCheck" @fixed="onFixed" @close="closeFix" />
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '../api';
import { shopChipStyle } from '../utils/catalog';
import UiIcon from '../components/UiIcon.vue';
import HealthFixModal from '../components/HealthFixModal.vue';

const SEVERITY = {
    high: { border: 'border-l-red-400', badge: 'bg-red-50 text-red-700', task: 'срочно', check: 'важно' },
    medium: { border: 'border-l-amber-400', badge: 'bg-amber-50 text-amber-800', task: 'желательно', check: 'желательно' },
    low: { border: 'border-l-sky-300', badge: 'bg-sky-50 text-sky-700', task: 'когда будет время', check: 'по возможности' },
};
const MONTHS = ['январь', 'февраль', 'март', 'апрель', 'май', 'июнь', 'июль', 'август', 'сентябрь', 'октябрь', 'ноябрь', 'декабрь'];

const route = useRoute();
const router = useRouter();
const data = ref({});
const loading = ref(false);
const loaded = ref(false);
const error = ref('');
const shopId = ref(String(route.query.shop || ''));
const openTask = reactive({});
const openCheck = reactive({});
const fixCheck = ref(null);
const fixIndex = ref(0);
const fixedIds = reactive({});
let fixedSomething = false;

function openFix(check, index) {
    fixCheck.value = check;
    fixIndex.value = index;
}

function onFixed(productId) {
    fixedIds[fixCheck.value.id + '-' + productId] = true;
    fixedSomething = true;
}

async function closeFix() {
    fixCheck.value = null;
    // Files, photos and translations change inside the popup without telling us, so always re-check.
    await load();
    fixedSomething = false;
}

const tasks = computed(() => data.value.tasks || []);
const checks = computed(() => data.value.checks || []);
const failing = computed(() => checks.value.filter((c) => c.count > 0));
const passed = computed(() => checks.value.filter((c) => c.count === 0));
const criticalCount = computed(() => failing.value.filter((c) => c.severity === 'high').reduce((sum, c) => sum + c.count, 0));

function toggleTask(id) {
    openTask[id] = !openTask[id];
}

function toggleCheck(id) {
    openCheck[id] = !openCheck[id];
}

function formatMonth(ym) {
    const [y, m] = String(ym).split('-').map(Number);

    return `${MONTHS[m - 1]} ${y}`;
}

function setShop(id) {
    if (shopId.value === id) {
        return;
    }
    shopId.value = id;
    router.replace({ query: id ? { shop: id } : {} });
    load();
}

async function load() {
    loading.value = true;
    error.value = '';
    try {
        const { data: res } = await api.get('/health', { params: shopId.value ? { shop_id: shopId.value } : {} });
        data.value = res;
        loaded.value = true;
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось загрузить проверку.';
    } finally {
        loading.value = false;
    }
}

onMounted(load);
</script>
