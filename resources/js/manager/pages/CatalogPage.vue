<template>
    <div class="space-y-5">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-brand-900">Каталог</h1>
                <p class="mt-1 text-sm text-gray-500">Товары всех магазинов: карточки, ключевые слова, медиа.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    class="inline-flex items-center justify-center rounded-xl bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-500"
                    @click="etsyOpen = true"
                >
                    Etsy товар
                </button>
                <RouterLink
                    to="/catalog/create"
                    class="inline-flex items-center justify-center rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-600"
                >
                    Добавить товар
                </RouterLink>
            </div>
        </div>

        <p v-if="notice" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ notice }}</p>

        <!-- Shops -->
        <div class="flex flex-wrap gap-2">
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-sm font-light transition"
                :class="allShops ? 'border-brand-900 bg-brand-900 text-white' : 'border-gray-200 bg-white text-gray-500 hover:bg-gray-50'"
                @click="toggleAllShops"
            >
                <span class="flex h-4 w-4 items-center justify-center rounded border" :class="allShops ? 'border-white' : 'border-gray-300'">
                    <span v-if="allShops" class="text-[11px] leading-none">✓</span>
                </span>
                Все
            </button>
            <button
                v-for="shop in shops"
                :key="shop.id"
                type="button"
                class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-sm font-light transition"
                :class="isShopOn(shop.id) ? '' : 'border-gray-200 bg-white text-gray-500 hover:bg-gray-50'"
                :style="isShopOn(shop.id) ? shopChipStyle(shop.color) : null"
                @click="toggleShop(shop.id)"
            >
                <span class="flex h-4 w-4 items-center justify-center rounded border border-current">
                    <span v-if="isShopOn(shop.id)" class="text-[11px] leading-none">✓</span>
                </span>
                {{ shop.name }}
            </button>
        </div>

        <!-- Search and filters -->
        <form class="flex flex-col gap-2 lg:flex-row" @submit.prevent="applySearch">
            <input
                v-model="searchInput"
                type="search"
                placeholder="Поиск: слова из названия, описания, тегов, ключевых слов или № товара"
                class="min-w-0 flex-1 rounded-xl border border-gray-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
            >
            <select v-model="status" class="rounded-xl border border-gray-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-brand-500" @change="applyFilters">
                <option value="">Любой статус</option>
                <option value="1">Опубликованные</option>
                <option value="0">Черновики</option>
            </select>
            <select v-model="category" class="rounded-xl border border-gray-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-brand-500" @change="applyFilters">
                <option value="">Все разделы</option>
                <option v-for="item in categories" :key="item.id" :value="String(item.id)">{{ item.name }}</option>
            </select>
            <div ref="sortBox" class="relative">
                <button
                    type="button"
                    class="flex h-full w-full items-center justify-between gap-2 rounded-xl border border-gray-200 bg-white px-3.5 py-2.5 text-sm outline-none hover:border-brand-300 focus:border-brand-500 lg:w-auto"
                    :class="sortField ? 'border-brand-300 text-brand-800' : 'text-gray-700'"
                    :aria-expanded="sortOpen"
                    @click="sortOpen = !sortOpen"
                >
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 4v16m0 0-3-3m3 3 3-3" /><path d="M17 20V4m0 0-3 3m3-3 3 3" /></svg>
                    <span class="whitespace-nowrap">{{ sortButtonLabel }}</span>
                    <span class="text-xs text-gray-400">▾</span>
                </button>
                <div v-if="sortOpen" class="absolute right-0 z-30 mt-1 w-72 overflow-hidden rounded-xl border border-gray-200 bg-white py-1 text-sm shadow-lg">
                    <div class="px-3 pb-1 pt-1.5 text-[11px] font-light uppercase tracking-wide text-gray-400">Сортировать по</div>
                    <button
                        v-for="option in SORT_FIELDS"
                        :key="option.key"
                        type="button"
                        class="flex w-full items-center gap-2 px-3 py-1.5 text-left font-light hover:bg-brand-50"
                        :class="sortField === option.key ? 'text-brand-800' : 'text-gray-700'"
                        @click="chooseSortField(option.key)"
                    >
                        <span class="w-3 text-brand-700">{{ sortField === option.key ? '✓' : '' }}</span>
                        {{ option.key === '' && searchQuery ? 'релевантности' : option.label }}
                    </button>
                    <template v-if="sortField">
                        <div class="my-1 border-t border-gray-100"></div>
                        <div class="px-3 pb-1 pt-1 text-[11px] font-light uppercase tracking-wide text-gray-400">Порядок</div>
                        <button
                            v-for="dir in ['asc', 'desc']"
                            :key="dir"
                            type="button"
                            class="flex w-full items-center gap-2 px-3 py-1.5 text-left font-light hover:bg-brand-50"
                            :class="sortDir === dir ? 'text-brand-800' : 'text-gray-700'"
                            @click="chooseSortDir(dir)"
                        >
                            <span class="w-3 text-brand-700">{{ sortDir === dir ? '✓' : '' }}</span>
                            {{ dirLabel(sortField, dir) }}
                        </button>
                    </template>
                </div>
            </div>
            <button type="submit" class="rounded-xl bg-brand-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">Найти</button>
        </form>

        <div class="-mt-3 flex flex-wrap items-center gap-x-5 gap-y-1 px-1 text-sm text-gray-600">
            <label v-for="flag in FLAGS" :key="flag.key" class="inline-flex cursor-pointer items-center gap-2">
                <input v-model="flags[flag.key]" type="checkbox" class="rounded border-gray-300" @change="applyFilters">
                {{ flag.label }}
            </label>
        </div>

        <!-- Selection toolbar -->
        <div class="flex flex-wrap items-center gap-2 border-b border-gray-200 pb-3">
            <button type="button" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50" @click="selectAllLoaded">Выбрать всё</button>
            <button type="button" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50" :disabled="!selectedIds.length" @click="clearSelection">Снять выделение</button>
            <select
                v-model="batchAction"
                class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-sm text-gray-700 disabled:opacity-50"
                :disabled="!selectedIds.length || batchBusy"
                @change="onBatchChange"
            >
                <option value="">С выделенными…</option>
                <option value="publish">Опубликовать</option>
                <option value="unpublish">Снять с публикации</option>
                <option value="assign_shop">Назначить магазин…</option>
                <option value="assign_collection">Назначить коллекцию…</option>
                <option value="filters">Фильтры сайта…</option>
                <option value="save_images">Сохранить обложки в галерею</option>
                <option value="delete">Удалить</option>
            </select>
            <template v-if="batchAction === 'assign_shop'">
                <select v-model="batchShopId" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-sm text-gray-700">
                    <option :value="null" disabled>Магазин</option>
                    <option v-for="shop in shops" :key="shop.id" :value="shop.id">{{ shop.name }}</option>
                </select>
                <button type="button" class="rounded-lg bg-brand-700 px-3 py-1.5 text-sm font-semibold text-white disabled:opacity-50" :disabled="!batchShopId || batchBusy" @click="runBatch('assign_shop')">Назначить</button>
                <button type="button" class="text-sm text-gray-500 hover:text-gray-800" @click="batchAction = ''">Отмена</button>
            </template>
            <template v-if="batchAction === 'assign_collection'">
                <select v-model="batchCollectionId" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-sm text-gray-700">
                    <option :value="null" disabled>Коллекция</option>
                    <option v-for="collection in collections" :key="collection.id" :value="collection.id">{{ collection.name }}</option>
                    <option :value="0">— Убрать из коллекции</option>
                </select>
                <button type="button" class="rounded-lg bg-brand-700 px-3 py-1.5 text-sm font-semibold text-white disabled:opacity-50" :disabled="batchCollectionId === null || batchBusy" @click="runBatch('assign_collection')">Назначить</button>
                <button type="button" class="text-sm text-gray-500 hover:text-gray-800" @click="batchAction = ''">Отмена</button>
                <RouterLink v-if="!collections.length" to="/settings/collections" class="text-xs font-light text-brand-700 hover:underline">Коллекций нет — добавить в Настройках</RouterLink>
            </template>
            <span class="ml-auto text-sm text-gray-500">
                Выбрано: {{ selectedIds.length }} · Показано: {{ products.length }} из {{ total }}
            </span>
        </div>

        <p v-if="error" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ error }}</p>

        <div v-if="!loading && !products.length" class="rounded-2xl border border-dashed border-gray-300 bg-white p-10 text-center text-sm text-gray-500">
            {{ noShopsChosen ? 'Выберите хотя бы один магазин.' : 'Ничего не найдено.' }}
        </div>

        <!-- Cards -->
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
            <article
                v-for="(product, index) in products"
                :key="product.id"
                class="flex flex-col rounded-2xl border bg-white p-3 shadow-sm transition"
                :class="selected[product.id] ? 'border-brand-500 ring-2 ring-brand-100' : 'border-gray-200'"
            >
                <div class="flex gap-3">
                    <div class="relative h-24 w-24 shrink-0 overflow-hidden rounded-xl bg-gray-100">
                        <RouterLink :to="editUrl(product, 'media')" class="block h-full w-full" :title="'Медиа товара'">
                            <img
                                v-if="product.main_image"
                                :src="product.main_image.url"
                                :alt="product.name"
                                class="h-full w-full object-cover"
                                loading="lazy"
                            >
                        </RouterLink>
                        <span
                            v-if="product.is_bundle"
                            class="pointer-events-none absolute inset-x-0 bottom-0 flex items-center justify-center gap-1 bg-violet-700/90 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-white"
                            title="Бандл (набор выкроек)"
                        >
                            <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 8 12 3 3 8l9 5 9-5Z" /><path d="m3 12 9 5 9-5" /><path d="m3 16 9 5 9-5" /></svg>
                            Бандл
                        </span>
                        <button
                            type="button"
                            class="absolute left-1.5 top-1.5 flex h-5 w-5 items-center justify-center rounded border-2 text-[11px] font-bold leading-none shadow"
                            :class="selected[product.id] ? 'border-brand-700 bg-brand-700 text-white' : 'border-white bg-white/80 text-transparent'"
                            :aria-label="selected[product.id] ? 'Снять выделение' : 'Выделить'"
                            @mousedown.prevent
                            @click="onSelectClick(index, $event)"
                        >✓</button>
                    </div>

                    <div class="min-w-0 flex-1">
                        <RouterLink :to="editUrl(product)" class="line-clamp-3 text-sm font-light leading-snug text-brand-900 hover:underline" :title="product.name">
                            {{ product.name }}
                        </RouterLink>
                        <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                            <span
                                v-if="product.shop"
                                class="rounded-full border px-2 py-0.5 text-[11px] font-light"
                                :style="shopChipStyle(product.shop.color)"
                            >{{ product.shop.name }}</span>
                            <span
                                v-if="product.collection_name"
                                class="inline-flex max-w-full items-center gap-1 truncate rounded-full border border-brand-200 bg-brand-50 px-2 py-0.5 text-[11px] font-light text-brand-700"
                                :title="`Коллекция: ${product.collection_name}`"
                            >
                                <svg class="h-3 w-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m12 3 9 5-9 5-9-5 9-5Z" /><path d="m3 13 9 5 9-5" /></svg>
                                <span class="truncate">{{ product.collection_name }}</span>
                            </span>
                            <span v-if="!product.is_published" class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-light text-amber-800">Черновик</span>
                            <span class="text-xs text-gray-500">№{{ product.id }}</span>
                            <span v-if="product.price > 0" class="text-xs text-gray-500">· ${{ product.price.toFixed(2) }}</span>
                            <span v-else class="text-xs font-light text-red-600">· без цены</span>
                        </div>
                    </div>
                </div>

                <!-- Site filters: what shoppers filter this pattern by. Click opens the form, where they are edited. -->
                <RouterLink
                    :to="editUrl(product)"
                    class="mt-2.5 block space-y-1 rounded-xl bg-gray-50 px-2.5 py-2 text-[11px] leading-snug hover:bg-gray-100"
                    title="Фильтры сайта — нажмите, чтобы изменить"
                >
                    <div class="flex flex-wrap gap-x-2 gap-y-0.5">
                        <span :class="product.skill_level_label && product.skill_level ? 'text-gray-700' : 'text-red-500'">{{ product.skill_level ? product.skill_level_label : 'нет сложности' }}</span>
                        <span class="text-gray-300">·</span>
                        <span :class="product.sew_time_label ? 'text-gray-700' : (product.is_bundle ? 'text-gray-400' : 'text-red-500')">{{ product.sew_time_label || 'нет времени' }}</span>
                        <span class="text-gray-300">·</span>
                        <span :class="product.size_label ? 'text-gray-700' : (product.is_bundle ? 'text-gray-400' : 'text-red-500')">{{ product.size_label || 'нет размера' }}</span>
                    </div>
                    <div v-if="product.filter_tags?.length" class="flex flex-wrap gap-1">
                        <span
                            v-for="tag in product.filter_tags"
                            :key="tag.id"
                            class="rounded-full px-1.5 py-px"
                            :class="filterTagClass(tag.group)"
                            :title="filterGroupLabel(tag.group)"
                        >{{ tag.avoidable ? '⊘ ' : '' }}{{ tag.name }}</span>
                    </div>
                    <div v-else class="text-red-500">Фильтров нет</div>
                </RouterLink>

                <div class="mt-3 flex items-center gap-3 border-t border-gray-100 pt-2.5 text-xs text-gray-500">
                    <RouterLink :to="editUrl(product, 'media')" class="inline-flex items-center gap-1 hover:text-brand-700" :title="`Фото и видео: ${product.media_count ?? 0}. Нажмите, чтобы открыть вкладку «Медиа»`">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2" /><circle cx="9" cy="10" r="2" /><path d="m21 16-5-5-9 9" /></svg>
                        {{ product.media_count ?? 0 }}
                    </RouterLink>

                    <span
                        v-if="product.assets_counts"
                        class="inline-flex cursor-default items-center gap-1"
                        :class="assetsTotal(product) ? 'text-gray-600' : 'text-gray-300'"
                        :title="assetsTitle(product)"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m21.4 11.6-8.9 8.9a5.5 5.5 0 0 1-7.8-7.8l8.9-8.9a3.7 3.7 0 0 1 5.2 5.2l-8.9 8.9a1.8 1.8 0 0 1-2.6-2.6l8.2-8.2" /></svg>
                        {{ assetsTotal(product) }}
                    </span>

                    <button
                        type="button"
                        class="inline-flex items-center rounded-md px-1 hover:bg-brand-50 hover:text-brand-700"
                        :title="salesTitle(product)"
                        aria-label="График продаж по месяцам"
                        @click="openSales(product)"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 20h16" /><path d="M7 16v-4M12 16V7M17 16v-7" /></svg>
                        <span v-if="product.sales" class="ml-1 tabular-nums" :class="product.sales.units ? 'text-gray-600' : 'text-gray-300'">{{ salesBadge(product) }}</span>
                    </button>

                    <button
                        type="button"
                        class="inline-flex items-center gap-1 rounded-md px-1 hover:bg-sky-50 hover:text-sky-700 disabled:opacity-60"
                        :class="[busyKey === `filters-${product.id}` ? 'animate-pulse text-sky-600' : '', !product.tags_count ? 'text-sky-600' : '']"
                        :disabled="busyKey !== null"
                        :title="`Фильтры сайта: ${product.tags_count || 0}. По ним покупатели фильтруют каталог. Нажмите, чтобы подобрать ещё через Gemini`"
                        @click="generateFilters(product)"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 5h18l-7 8v6l-4 2v-8z" /></svg>
                        {{ busyKey === `filters-${product.id}` ? '…' : (product.tags_count ?? 0) }}
                    </button>

                    <button
                        type="button"
                        class="inline-flex items-center gap-1 rounded-md px-1 hover:bg-sky-50 hover:text-sky-700 disabled:opacity-60"
                        :class="[busyKey === `keywords-${product.id}` ? 'animate-pulse text-sky-600' : '', !product.keywords_count ? 'text-sky-600' : (product.keywords_count > 6 ? 'text-emerald-600' : '')]"
                        :disabled="busyKey !== null"
                        :title="`Ключевые слова (теги Etsy и smm-admin): ${product.keywords_count || 0}. Нажмите, чтобы подобрать ещё через Gemini`"
                        @click="generateKeywords(product)"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z" /><circle cx="7.5" cy="7.5" r="1.5" /></svg>
                        {{ busyKey === `keywords-${product.id}` ? '…' : (product.keywords_count || '0 · подобрать') }}
                    </button>

                    <button
                        type="button"
                        class="inline-flex items-center gap-1 rounded-md px-1 hover:bg-violet-50 hover:text-violet-700 disabled:opacity-60"
                        :class="busyKey === `promo-${product.id}` ? 'animate-pulse text-violet-600' : ''"
                        :disabled="busyKey !== null || !product.main_image"
                        :title="product.main_image ? 'Промо-фото из главного фото через Gemini. Новое фото станет главным и первым' : 'Нет главного фото'"
                        @click="generatePromo(product)"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3l1.8 4.2L18 9l-4.2 1.8L12 15l-1.8-4.2L6 9l4.2-1.8z" /><path d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9z" /><path d="M5 16l.6 1.4L7 18l-1.4.6L5 20l-.6-1.4L3 18l1.4-.6z" /></svg>
                        <span v-if="busyKey === `promo-${product.id}`">…</span>
                    </button>

                    <div class="ml-auto flex items-center gap-1">
                        <button
                            v-if="product.etsy_url || product.link"
                            type="button"
                            class="rounded-md px-1.5 py-1 font-light hover:bg-orange-50 hover:text-orange-700"
                            :class="copiedKey === `etsy-${product.id}` ? 'text-emerald-600' : 'text-orange-600'"
                            title="Скопировать ссылку на Etsy"
                            @click="copy(product.etsy_url || product.link, `etsy-${product.id}`)"
                        >{{ copiedKey === `etsy-${product.id}` ? '✓ Etsy' : 'Etsy' }}</button>
                        <button
                            v-if="product.is_published"
                            type="button"
                            class="rounded-md px-1.5 py-1 hover:bg-gray-100"
                            :class="copiedKey === `site-${product.id}` ? 'text-emerald-600' : 'text-gray-500'"
                            title="Скопировать ссылку на сайт"
                            @click="copy(product.site_url, `site-${product.id}`)"
                        >
                            <svg v-if="copiedKey !== `site-${product.id}`" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7" /><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7" /></svg>
                            <span v-else>✓</span>
                        </button>
                    </div>
                </div>
            </article>
        </div>

        <div ref="sentinel" class="h-8"></div>
        <p v-if="loading" class="text-center text-sm text-gray-500">Загрузка…</p>

        <ProductSalesModal v-model:product-id="salesProductId" :name="salesProductName" />

        <BatchFiltersModal
            v-model:open="filtersOpen"
            :products="selectedProducts"
            :meta="filterMeta"
            :busy="batchBusy"
            @apply="applyBatchFilters"
        />

        <EtsyImportModal
            v-model:open="etsyOpen"
            :shops="shops"
            :default-shop-id="shopIds.length === 1 ? shopIds[0] : null"
            @saved="onEtsySaved"
        />
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { rememberCatalogOrder } from '../catalogOrder';
import api from '../api';
import EtsyImportModal from '../components/EtsyImportModal.vue';
import BatchFiltersModal from '../components/BatchFiltersModal.vue';
import ProductSalesModal from '../components/ProductSalesModal.vue';
import { copyText, saveImagesToGallery, shopChipStyle } from '../utils/catalog';

// Monthly sales popup.
const salesProductId = ref(null);
const salesProductName = ref('');
// The number next to the chart icon follows the sort: revenue, last 30 days, last sale or all-time units.
function salesBadge(product) {
    const sales = product.sales;
    if (sortField.value === 'revenue') return `$${Math.round(sales.revenue)}`;
    if (sortField.value === 'units_30') return `${sales.units_30} за 30 дн`;
    if (sortField.value === 'last_sale') {
        return sales.last_sold_at
            ? new Date(String(sales.last_sold_at).replace(' ', 'T')).toLocaleDateString('ru-RU', { day: 'numeric', month: 'short', year: '2-digit' })
            : '—';
    }

    return sales.units;
}

function salesTitle(product) {
    const sales = product.sales;
    if (!sales) return 'График продаж по месяцам';

    return `Продано всего: ${sales.units}, за 30 дней: ${sales.units_30}, выручка $${Math.round(sales.revenue)}. Нажмите — график по месяцам`;
}

function openSales(product) {
    salesProductName.value = product.name;
    salesProductId.value = product.id;
}

const FILTER_GROUPS = {
    purpose: ['Назначение', 'bg-sky-100 text-sky-800'],
    style: ['Стиль', 'bg-pink-100 text-pink-800'],
    material: ['Ткань', 'bg-amber-100 text-amber-800'],
    construction: ['Застёжки и техники', 'bg-violet-100 text-violet-800'],
    language: ['Языки инструкции', 'bg-emerald-100 text-emerald-800'],
};
const filterTagClass = (group) => FILTER_GROUPS[group]?.[1] || 'bg-gray-200 text-gray-700';
const filterGroupLabel = (group) => FILTER_GROUPS[group]?.[0] || 'Без группы';


const PAGE_SIZE = 32;
const STORAGE_KEY = 'manager.catalog.filters.v1';

const router = useRouter();

const shops = ref([]);
const categories = ref([]);
const shopIds = ref([]);
const searchInput = ref('');
const searchQuery = ref('');
const status = ref('');
const category = ref('');

// Sorting: the field on top of the dropdown, the direction below it. '' = newest changes first (relevance when searching).
const SORT_FIELDS = [
    { key: '', label: 'последним изменениям', short: 'Сортировка', kind: 'date' },
    { key: 'units', label: 'продано всего', short: 'Продано всего', kind: 'number', dir: 'desc' },
    { key: 'units_30', label: 'продано за 30 дней', short: 'Продано за 30 дней', kind: 'number', dir: 'desc' },
    { key: 'revenue', label: 'выручке', short: 'Выручка', kind: 'number', dir: 'desc' },
    { key: 'last_sale', label: 'последней продаже', short: 'Последняя продажа', kind: 'date', dir: 'desc' },
    { key: 'price', label: 'цене', short: 'Цена', kind: 'number', dir: 'asc' },
    { key: 'name', label: 'названию', short: 'Название', kind: 'text', dir: 'asc' },
    { key: 'created', label: 'дате добавления', short: 'Дата добавления', kind: 'date', dir: 'desc' },
    { key: 'updated', label: 'дате изменения', short: 'Дата изменения', kind: 'date', dir: 'desc' },
    { key: 'id', label: 'номеру товара', short: 'Номер товара', kind: 'number', dir: 'asc' },
];
const sortField = ref('');
const sortDir = ref('desc');
const sortOpen = ref(false);
const sortBox = ref(null);

const sortButtonLabel = computed(() => {
    const option = SORT_FIELDS.find((entry) => entry.key === sortField.value) || SORT_FIELDS[0];
    if (!option.key) return searchQuery.value ? 'По релевантности' : option.short;

    return `${option.short} ${sortDir.value === 'asc' ? '↑' : '↓'}`;
});

function dirLabel(field, dir) {
    const kind = SORT_FIELDS.find((entry) => entry.key === field)?.kind;
    if (kind === 'text') return dir === 'asc' ? 'От A до Z' : 'От Z до A';
    if (kind === 'date') return dir === 'asc' ? 'Сначала старые' : 'Сначала новые';

    return dir === 'asc' ? 'По возрастанию: меньше → больше' : 'По убыванию: больше → меньше';
}

function chooseSortField(key) {
    if (key !== sortField.value) {
        sortField.value = key;
        sortDir.value = SORT_FIELDS.find((entry) => entry.key === key)?.dir || 'desc';
        reload();
    }
    if (!key) sortOpen.value = false;
}

function chooseSortDir(dir) {
    sortOpen.value = false;
    if (dir !== sortDir.value) {
        sortDir.value = dir;
        reload();
    }
}

function closeSortOnOutside(event) {
    if (sortOpen.value && sortBox.value && !sortBox.value.contains(event.target)) sortOpen.value = false;
}
document.addEventListener('mousedown', closeSortOnOutside);

const products = ref([]);
const total = ref(0);
const page = ref(0);
const hasMore = ref(true);
const loading = ref(false);
const error = ref('');
const notice = ref('');

const selected = ref({});
const lastClickedIndex = ref(null);
const batchAction = ref('');
const batchShopId = ref(null);
const batchCollectionId = ref(null);
const collections = ref([]);
const batchBusy = ref(false);

const busyKey = ref(null);
const copiedKey = ref('');
const etsyOpen = ref(false);
const sentinel = ref(null);

let observer = null;
let requestSeq = 0;

const allShops = computed(() => shops.value.length > 0 && shops.value.every((shop) => shopIds.value.includes(shop.id)));
const noShopsChosen = computed(() => shops.value.length > 0 && shopIds.value.length === 0);
const filtersOpen = ref(false);
const filterMeta = ref({});
const selectedProducts = computed(() => products.value.filter((product) => selected.value[product.id]));
const selectedIds = computed(() => Object.keys(selected.value).filter((id) => selected.value[id]).map(Number));

function editUrl(product, tab = null) {
    return tab ? { path: `/catalog/${product.id}/edit`, query: { tab } } : `/catalog/${product.id}/edit`;
}

// Checkboxes under the search: each one narrows the list.
const FLAGS = [
    { key: 'bundle', param: 'is_bundle', label: 'Бандл' },
    { key: 'emptyBundle', param: 'empty_bundle', label: 'Бандл без товаров' },
    { key: 'noSources', param: 'no_sources', label: 'Нет исходников' },
    { key: 'noPdf', param: 'no_pdf', label: 'Нет PDF' },
    { key: 'noFilters', param: 'no_filters', label: 'Нет фильтров' },
];
const flags = reactive({ bundle: false, emptyBundle: false, noSources: false, noPdf: false, noFilters: false });

function isShopOn(id) {
    return shopIds.value.includes(id);
}

function persist() {
    localStorage.setItem(STORAGE_KEY, JSON.stringify({
        shopIds: shopIds.value,
        searchQuery: searchQuery.value,
        status: status.value,
        category: category.value,
        sortField: sortField.value,
        sortDir: sortDir.value,
        flags: { ...flags },
    }));
}

function restore() {
    let saved = {};
    try {
        saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}') || {};
    } catch {
        saved = {};
    }

    const known = shops.value.map((shop) => shop.id);
    const ids = Array.isArray(saved.shopIds) ? saved.shopIds.filter((id) => known.includes(id)) : [];
    shopIds.value = ids.length ? ids : known;
    searchQuery.value = saved.searchQuery || '';
    searchInput.value = searchQuery.value;
    status.value = saved.status ?? '';
    category.value = saved.category ?? '';
    sortField.value = SORT_FIELDS.some((entry) => entry.key === saved.sortField) ? saved.sortField : '';
    sortDir.value = saved.sortDir === 'asc' ? 'asc' : 'desc';
    for (const flag of FLAGS) {
        flags[flag.key] = Boolean(saved.flags?.[flag.key]);
    }
}

function toggleAllShops() {
    shopIds.value = allShops.value ? [] : shops.value.map((shop) => shop.id);
    reload();
}

function toggleShop(id) {
    shopIds.value = isShopOn(id) ? shopIds.value.filter((entry) => entry !== id) : [...shopIds.value, id];
    reload();
}

function applySearch() {
    searchQuery.value = searchInput.value.trim();
    reload();
}

function applyFilters() {
    reload();
}

function reload() {
    persist();
    selected.value = {};
    lastClickedIndex.value = null;
    products.value = [];
    total.value = 0;
    page.value = 0;
    hasMore.value = true;
    loadMore();
}

async function loadMore() {
    if (loading.value || !hasMore.value) {
        return;
    }

    if (noShopsChosen.value) {
        hasMore.value = false;

        return;
    }

    loading.value = true;
    error.value = '';
    const seq = ++requestSeq;

    try {
        const params = { page: page.value + 1, per_page: PAGE_SIZE };
        if (!allShops.value) {
            params['shop_ids[]'] = shopIds.value;
        }
        if (searchQuery.value) {
            params.q = searchQuery.value;
        }
        if (status.value !== '') {
            params.is_published = status.value;
        }
        if (category.value) {
            params.category = category.value;
        }
        if (sortField.value) {
            params.sort = sortField.value;
            params.dir = sortDir.value;
        }
        for (const flag of FLAGS) {
            if (flags[flag.key]) {
                params[flag.param] = 1;
            }
        }

        if (page.value === 0) {
            const { page: _page, per_page: _perPage, ...filters } = params;
            rememberCatalogOrder(filters);
        }

        const { data } = await api.get('/products', { params });

        if (seq !== requestSeq) {
            return;
        }

        products.value = [...products.value, ...(data.data || [])];
        page.value = data.meta?.current_page || page.value + 1;
        total.value = data.meta?.total ?? products.value.length;
        hasMore.value = !!data.meta?.has_more;
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось загрузить каталог.';
        hasMore.value = false;
    } finally {
        if (seq === requestSeq) {
            loading.value = false;
        }
    }

    // Short pages may not fill the screen: keep loading while the sentinel is visible.
    requestAnimationFrame(() => {
        const box = sentinel.value?.getBoundingClientRect();
        if (box && box.top < window.innerHeight + 200 && hasMore.value) {
            loadMore();
        }
    });
}

function onSelectClick(index, event) {
    const product = products.value[index];
    const value = !selected.value[product.id];
    const next = { ...selected.value };

    if (event.shiftKey && lastClickedIndex.value !== null) {
        const [from, to] = [lastClickedIndex.value, index].sort((a, b) => a - b);
        for (let i = from; i <= to; i++) {
            next[products.value[i].id] = value;
        }
    } else {
        next[product.id] = value;
    }

    selected.value = next;
    lastClickedIndex.value = index;
}

function selectAllLoaded() {
    selected.value = Object.fromEntries(products.value.map((product) => [product.id, true]));
}

function clearSelection() {
    selected.value = {};
    lastClickedIndex.value = null;
}

async function onBatchChange() {
    const action = batchAction.value;

    if (action === 'assign_shop') {
        batchShopId.value = null;

        return;
    }

    if (action === 'assign_collection') {
        batchCollectionId.value = null;

        return;
    }

    if (action === 'filters') {
        batchAction.value = '';
        filtersOpen.value = true;

        return;
    }

    if (action === 'save_images') {
        batchAction.value = '';
        await saveCovers();

        return;
    }

    const count = selectedIds.value.length;
    const confirmText = {
        delete: `Удалить выбранные товары (${count})?\n\nОни пропадут с сайта и из каталога.`,
        unpublish: `Снять с публикации выбранные товары (${count})?\n\nОни перестанут показываться на сайте.`,
    }[action];

    if (confirmText && !window.confirm(confirmText)) {
        batchAction.value = '';

        return;
    }

    if (action) {
        await runBatch(action);
    }
}

async function runBatch(action) {
    batchBusy.value = true;
    error.value = '';
    notice.value = '';

    try {
        const { data } = await api.post('/products/batch', {
            action,
            ids: selectedIds.value,
            shop_id: action === 'assign_shop' ? batchShopId.value : undefined,
            collection_id: action === 'assign_collection' ? batchCollectionId.value : undefined,
        });
        notice.value = data.message || 'Готово.';
        batchAction.value = '';
        reload();
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось выполнить действие.';
        batchAction.value = '';
    } finally {
        batchBusy.value = false;
    }
}

// Bulk site filters. The cards are updated in place, so the selection stays for the next round.
async function applyBatchFilters(payload) {
    batchBusy.value = true;
    error.value = '';
    notice.value = '';

    try {
        const ids = selectedIds.value;
        const { data } = await api.post('/products/batch', { action: 'filters', ids, ...payload });
        const meta = filterMeta.value;
        const tagsById = Object.fromEntries((meta.tags || []).map((tag) => [tag.id, tag]));
        const order = (meta.tag_groups || []).map((group) => group.value);
        const labelOf = (list, value) => (list || []).find((option) => option.value === value)?.label || null;

        for (const product of selectedProducts.value) {
            if ('skill_level' in payload) {
                product.skill_level = payload.skill_level || null;
                product.skill_level_label = labelOf(meta.skill_levels, payload.skill_level);
            }
            if ('sew_time' in payload) {
                product.sew_time = payload.sew_time || null;
                product.sew_time_label = labelOf(meta.sew_times, payload.sew_time);
            }
            if ('size' in payload) {
                product.size = payload.size || null;
                product.size_label = labelOf(meta.sizes, payload.size);
            }
            const tags = (product.filter_tags || []).filter((tag) => !payload.remove_tag_ids.includes(tag.id));
            for (const id of payload.add_tag_ids) {
                if (!tags.some((tag) => tag.id === id) && tagsById[id]) {
                    const { name, group, avoidable } = tagsById[id];
                    tags.push({ id, name, group, avoidable });
                }
            }
            const rank = (tag) => (order.indexOf(tag.group) === -1 ? 99 : order.indexOf(tag.group));
            product.filter_tags = tags.sort((a, b) => rank(a) - rank(b) || a.name.localeCompare(b.name));
            product.tags_count = tags.length;
        }

        notice.value = data.message || 'Готово.';
        filtersOpen.value = false;
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось обновить фильтры.';
        filtersOpen.value = false;
    } finally {
        batchBusy.value = false;
    }
}

async function saveCovers() {
    const urls = products.value
        .filter((product) => selected.value[product.id] && product.main_image?.url)
        .map((product) => product.main_image.url);

    if (!urls.length) {
        error.value = 'У выбранных товаров нет обложек.';

        return;
    }

    try {
        const result = await saveImagesToGallery(urls);
        if (result === 'downloaded') {
            notice.value = `Скачано картинок: ${urls.length}.`;
        }
    } catch {
        error.value = 'Не удалось сохранить картинки. На iPhone: «Поделиться» → «Сохранить изображение».';
    }
}

async function generateKeywords(product) {
    const has = product.keywords_count || 0;
    const question = has
        ? `Подобрать через Gemini ещё ключевые слова для «${product.name}»? Сейчас их ${has}, новые добавятся к ним.`
        : `Подобрать через Gemini ключевые слова для «${product.name}»?`;
    if (!window.confirm(question)) {
        return;
    }

    await runGeneration(product, 'keywords', async () => {
        const { data } = await api.post(`/products/${product.id}/keywords/generate`);
        const added = data.keywords_count - has;
        product.keywords_count = data.keywords_count;
        return added > 0
            ? `№ ${product.id}: добавлено ключевых слов — ${added}, всего ${data.keywords_count}.`
            : `№ ${product.id}: новых ключевых слов не нашлось.`;
    });
}

async function generateFilters(product) {
    if (!window.confirm(`Подобрать через Gemini фильтры сайта для «${product.name}»? Подходящие добавятся к текущим (${product.tags_count || 0}).`)) {
        return;
    }

    await runGeneration(product, 'filters', async () => {
        const { data } = await api.post(`/products/${product.id}/filters/generate`);
        product.tags_count = data.tags_count;
        if (data.filter_tags) product.filter_tags = data.filter_tags;
        return data.added.length
            ? `№ ${product.id}: добавлены фильтры — ${data.added.join(', ')}.`
            : `№ ${product.id}: новых фильтров не нашлось. Сейчас: ${data.tag_names.join(', ') || 'нет'}.`;
    });
}

function assetsTotal(product) {
    const counts = product.assets_counts || {};

    return (counts.source || 0) + (counts.pdf || 0) + (counts.other || 0) + (counts.bundle?.source || 0) + (counts.bundle?.pdf || 0);
}

function assetsTitle(product) {
    const counts = product.assets_counts;
    const own = `исходники ${counts.source}, PDF ${counts.pdf}, другие ${counts.other}`;
    if (!counts.bundle) return `Файлы: ${own}`;
    if (!counts.bundle.items) return `Файлы бандла: ${own}\nТовары бандла не привязаны`;

    return `Файлы бандла: ${own}\nТоваров в бандле: ${counts.bundle.items}, из них с исходниками ${counts.bundle.with_source}, с PDF ${counts.bundle.with_pdf}`;
}

async function generatePromo(product) {
    if (!product.main_image) {
        return;
    }
    if (!window.confirm(`Сделать промо-фото из главного фото «${product.name}»? Новое фото станет главным и первым, старое останется в галерее. Займёт около 30 секунд.`)) {
        return;
    }

    await runGeneration(product, 'promo', async () => {
        const { data } = await api.post(`/products/${product.id}/media/${product.main_image.id}/promo`, {}, { timeout: 300000 });
        const media = data.data ?? data;
        product.main_image = { id: media.id, url: media.url, alt: media.alt ?? product.name };
        product.media_count = (product.media_count ?? 0) + 1;
        return `№ ${product.id}: промо-фото готово и стало главным.`;
    }, 'Не удалось сделать промо-фото.');
}

async function runGeneration(product, kind, request, failMessage = 'Не удалось подобрать через Gemini.') {
    busyKey.value = `${kind}-${product.id}`;
    error.value = '';
    notice.value = '';

    try {
        notice.value = await request();
    } catch (e) {
        error.value = e.response?.data?.message || failMessage;
    } finally {
        busyKey.value = null;
    }
}

async function copy(text, key) {
    if (await copyText(text)) {
        copiedKey.value = key;
        setTimeout(() => {
            if (copiedKey.value === key) {
                copiedKey.value = '';
            }
        }, 1500);
    }
}

function onEtsySaved(response) {
    notice.value = response.message || 'Товар добавлен.';
    if (response.errors?.length) {
        notice.value += ` Не загрузились: ${response.errors.length}.`;
    }
    router.push(editUrl(response.data, 'price'));
}

onMounted(async () => {
    try {
        const { data } = await api.get('/catalog/meta');
        shops.value = data.shops || [];
        categories.value = data.categories || [];
        collections.value = data.collections || [];
        filterMeta.value = {
            tags: data.tags || [],
            tag_groups: data.tag_groups || [],
            skill_levels: data.skill_levels || [],
            sew_times: data.sew_times || [],
            sizes: data.sizes || [],
        };
    } catch {
        error.value = 'Не удалось загрузить магазины.';
    }

    restore();
    reload();

    observer = new IntersectionObserver((entries) => {
        if (entries.some((entry) => entry.isIntersecting)) {
            loadMore();
        }
    }, { rootMargin: '200px' });

    if (sentinel.value) {
        observer.observe(sentinel.value);
    }
});

onBeforeUnmount(() => {
    observer?.disconnect();
    document.removeEventListener('mousedown', closeSortOnOutside);
});
</script>
