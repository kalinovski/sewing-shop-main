<template>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-semibold text-brand-900">Обзор</h1>
            <p class="mt-1 text-sm text-gray-500">Добро пожаловать в админку.</p>
        </div>

        <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="text-base font-normal text-brand-900">Самые продаваемые</h2>
                <div class="flex items-center gap-4">
                    <a
                        href="/manager/api/dashboard/top-sellers.pdf"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 px-3 py-1.5 text-sm font-normal text-brand-800 hover:border-brand-500 hover:bg-brand-50"
                        title="Таблица с превью, по странице на магазин"
                        download
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11m0 0-4-4m4 4 4-4" /><path d="M5 19h14" /></svg>
                        Скачать PDF
                    </a>
                    <RouterLink to="/stats" class="text-sm font-light text-brand-700 hover:underline">Вся статистика →</RouterLink>
                </div>
            </div>
            <p class="mt-1 text-xs font-light text-gray-500">Продажи на Etsy, по числу проданных штук.</p>

            <p v-if="loading" class="mt-4 text-sm font-light text-gray-400">Загрузка…</p>
            <p v-else-if="error" class="mt-4 text-sm font-light text-red-600">{{ error }}</p>
            <div v-for="shop in shops" v-else :key="shop.shop_id" class="mt-5">
                <h3 class="text-sm font-normal text-gray-700">{{ shop.shop }}</h3>
                <div class="mt-2 grid gap-4 md:grid-cols-2 2xl:grid-cols-4">
                <div v-for="period in shop.periods" :key="period.key" class="rounded-xl border border-gray-100 bg-gray-50/60 p-4">
                    <div class="flex items-baseline justify-between gap-2">
                        <h4 class="text-sm font-normal text-brand-900">{{ period.label }}</h4>
                        <span v-if="period.from" class="text-xs font-light text-gray-400">с {{ formatDate(period.from) }}</span>
                    </div>
                    <ol v-if="period.rows.length" class="mt-3 space-y-3">
                        <li v-for="(row, index) in period.rows" :key="row.product_id" class="flex items-center gap-3">
                            <span class="w-4 shrink-0 text-center text-sm font-light text-gray-400">{{ index + 1 }}</span>
                            <img v-if="row.image" :src="row.image" alt="" class="h-12 w-12 shrink-0 rounded-lg object-cover" loading="lazy">
                            <span v-else class="h-12 w-12 shrink-0 rounded-lg bg-gray-200"></span>
                            <div class="min-w-0 flex-1">
                                <component
                                    :is="row.edit_url ? 'RouterLink' : 'span'"
                                    :to="row.edit_url || undefined"
                                    class="line-clamp-2 text-sm font-normal leading-snug text-gray-800"
                                    :class="row.edit_url ? 'hover:text-brand-700' : ''"
                                    :title="row.name"
                                >{{ row.name }}</component>
                                <div class="mt-1 text-xs font-light text-gray-500">
                                    <span class="rounded bg-brand-50 px-1.5 py-px text-sm font-semibold tabular-nums text-brand-700">{{ money(row.revenue) }}</span>
                                </div>
                            </div>
                            <div class="shrink-0 rounded-lg bg-brand-50 px-2.5 py-1 text-center" :title="`${row.units} ${plural(row.units, 'продажа', 'продажи', 'продаж')}`">
                                <div class="text-xl font-semibold leading-none tabular-nums text-brand-700">{{ row.units }}</div>
                                <div class="mt-0.5 text-[10px] font-light leading-none text-brand-500">{{ plural(row.units, 'продажа', 'продажи', 'продаж') }}</div>
                            </div>
                        </li>
                    </ol>
                    <p v-else class="mt-3 text-sm font-light text-gray-400">Продаж не было.</p>
                </div>
                </div>
            </div>
        </section>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <RouterLink
                to="/catalog"
                class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm transition hover:border-brand-200 hover:shadow-md"
            >
                <div class="text-sm font-semibold text-brand-900">Каталог</div>
                <p class="mt-2 text-sm text-gray-500">Товары, разделы, медиа и файлы паттернов.</p>
            </RouterLink>

            <RouterLink
                to="/blog"
                class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm transition hover:border-brand-200 hover:shadow-md"
            >
                <div class="text-sm font-semibold text-brand-900">Блог</div>
                <p class="mt-2 text-sm text-gray-500">Посты, теги, медиа и ссылки на видео.</p>
            </RouterLink>

            <RouterLink
                to="/pages"
                class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm transition hover:border-brand-200 hover:shadow-md"
            >
                <div class="text-sm font-semibold text-brand-900">Страницы</div>
                <p class="mt-2 text-sm text-gray-500">Обычные страницы сайта с текстом и медиа.</p>
            </RouterLink>

            <RouterLink
                to="/seo"
                class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm transition hover:border-brand-200 hover:shadow-md"
            >
                <div class="text-sm font-semibold text-brand-900">SEO</div>
                <p class="mt-2 text-sm text-gray-500">Мета-теги и настройки поисковой выдачи.</p>
            </RouterLink>
        </div>
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import api from '../api';

const shops = ref([]);
const loading = ref(true);
const error = ref('');

function plural(n, one, few, many) {
    const mod10 = n % 10;
    const mod100 = n % 100;
    if (mod10 === 1 && mod100 !== 11) return one;
    if (mod10 >= 2 && mod10 <= 4 && (mod100 < 10 || mod100 >= 20)) return few;

    return many;
}

function money(value) {
    return new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'USD', maximumFractionDigits: 0 }).format(value || 0);
}

function formatDate(value) {
    return value ? new Date(`${value}T00:00:00`).toLocaleDateString('ru-RU', { day: 'numeric', month: 'short', year: 'numeric' }) : '';
}

onMounted(async () => {
    try {
        const { data } = await api.get('/dashboard/top-sellers');
        shops.value = data.data;
    } catch (e) {
        error.value = e?.response?.data?.message || 'Не удалось загрузить статистику.';
    } finally {
        loading.value = false;
    }
});
</script>
