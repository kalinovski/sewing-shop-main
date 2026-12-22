<template>
    <div class="w-full space-y-6">
        <div class="flex items-center justify-between gap-4">
            <div>
                <RouterLink to="/catalog" class="text-sm font-medium text-brand-600 hover:text-brand-700">← К каталогу</RouterLink>
                <h1 class="mt-2 text-2xl font-semibold text-brand-900">
                    {{ isEdit ? 'Редактирование товара' : 'Новый товар' }}
                </h1>
            </div>
            <div v-if="isEdit && position >= 0" class="flex items-center gap-1.5 text-sm font-light text-gray-500">
                <button
                    type="button"
                    class="flex h-9 w-9 items-center justify-center rounded-xl border border-gray-200 bg-white text-lg text-brand-800 hover:border-brand-500 disabled:opacity-40"
                    :disabled="position === 0"
                    :title="orderSearched ? 'Предыдущий в результатах поиска' : 'Предыдущий в каталоге'"
                    @click="goTo(position - 1)"
                >‹</button>
                <span class="min-w-[4.5rem] text-center">{{ position + 1 }} из {{ orderIds.length }}</span>
                <button
                    type="button"
                    class="flex h-9 w-9 items-center justify-center rounded-xl border border-gray-200 bg-white text-lg text-brand-800 hover:border-brand-500 disabled:opacity-40"
                    :disabled="position === orderIds.length - 1"
                    :title="orderSearched ? 'Следующий в результатах поиска' : 'Следующий в каталоге'"
                    @click="goTo(position + 1)"
                >›</button>
            </div>
        </div>

        <div v-if="pageLoading" class="rounded-2xl border border-gray-200 bg-white p-8 text-sm text-gray-500">
            Загрузка…
        </div>

        <div v-else-if="pageError" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ pageError }}
        </div>

        <!-- Tabs over the form only; the files panel sits level with the form card. -->
        <div v-else :class="isEdit && activeTab !== 'sales' ? 'grid items-start gap-6 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]' : 'space-y-6'">
            <div class="flex flex-wrap gap-2 border-b border-gray-200 pb-1 lg:col-start-1">
                <button
                    v-for="tab in tabs"
                    :key="tab.id"
                    type="button"
                    class="rounded-xl px-4 py-2 text-sm font-semibold transition"
                    :class="activeTab === tab.id
                        ? 'bg-brand-700 text-white'
                        : 'text-gray-600 hover:bg-gray-100'"
                    @click="activeTab = tab.id"
                >
                    {{ tab.label }}
                </button>
                <button
                    v-if="activeTab !== 'links' && activeTab !== 'i18n' && activeTab !== 'sales'"
                    type="submit"
                    form="product-form"
                    class="ml-auto rounded-xl bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-600 disabled:opacity-60"
                    :disabled="saving || savingRelated || (activeTab === 'related' && !relatedDirty)"
                >
                    {{ saving || savingRelated ? 'Сохранение…' : (activeTab === 'related' ? 'Сохранить связанные' : (isEdit ? 'Сохранить' : 'Создать товар')) }}
                </button>
            </div>

        <form id="product-form" class="min-w-0 space-y-6 lg:col-start-1" @submit.prevent="onSubmit">

            <section v-show="activeTab === 'main'" class="flex flex-col gap-6 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm md:flex-row">
                <!-- Storefront filters: a checkbox sidebar, so a product is marked up in a few clicks. -->
                <aside class="shrink-0 border-gray-100 md:sticky md:top-4 md:max-h-[calc(100vh-2rem)] md:w-56 md:self-start md:overflow-y-auto md:border-r md:pr-3 max-md:max-h-80 max-md:overflow-y-auto max-md:rounded-xl max-md:border max-md:p-3">
                    <h2 class="text-sm font-semibold text-brand-900">Фильтры на сайте</h2>

                    <fieldset v-for="field in filterFields" :key="field.key" class="mt-4">
                        <legend class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ field.label }}</legend>
                        <label
                            v-for="option in [{ value: '', label: field.empty }, ...field.options]"
                            :key="option.value"
                            class="mt-1 flex cursor-pointer items-center gap-2 rounded-lg px-1.5 py-1 text-sm hover:bg-gray-50"
                            :class="form[field.key] === option.value ? 'font-medium text-brand-800' : 'text-gray-700'"
                        >
                            <input v-model="form[field.key]" type="radio" :name="field.key" :value="option.value" class="border-gray-300">
                            <span :class="option.value === '' ? 'text-gray-400' : ''">{{ option.label }}</span>
                        </label>
                        <p v-if="errors[field.key]" class="mt-1 text-xs text-red-600">{{ errors[field.key][0] }}</p>
                    </fieldset>

                    <fieldset v-for="group in groupedFilterTags" :key="group.value" class="mt-4">
                        <legend class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ group.label }}</legend>
                        <p v-if="group.value === 'construction'" class="mt-0.5 text-[11px] leading-snug text-gray-400">
                            Отмечайте всё, что есть. По «⊘» покупатель скрывает товары.
                        </p>
                        <p v-else-if="group.value === 'language'" class="mt-0.5 text-[11px] leading-snug text-gray-400">
                            Переводы. Английский есть всегда.
                        </p>
                        <label
                            v-for="tag in group.tags"
                            :key="tag.id"
                            class="mt-1 flex cursor-pointer items-center gap-2 rounded-lg px-1.5 py-1 text-sm hover:bg-gray-50"
                            :class="form.tag_ids.includes(tag.id) ? 'font-medium text-brand-800' : 'text-gray-700'"
                        >
                            <input v-model="form.tag_ids" type="checkbox" :value="tag.id" class="rounded border-gray-300">
                            <span class="flex-1">{{ tag.name }}</span>
                            <span v-if="tag.avoidable" class="text-gray-400" title="Покупатель может скрыть товары с этим">⊘</span>
                        </label>
                    </fieldset>
                    <p v-if="errors.tag_ids" class="mt-2 text-xs text-red-600">{{ errors.tag_ids[0] }}</p>
                </aside>

                <div class="min-w-0 flex-1 space-y-6">
                <div class="grid gap-6 lg:grid-cols-4">
                    <div class="lg:col-span-1">
                        <div class="overflow-hidden rounded-xl border border-gray-200 bg-gray-50">
                            <img
                                v-if="mainImage"
                                :src="mainImage.url"
                                :alt="mainImage.alt || form.name || 'Главное фото'"
                                class="aspect-square w-full object-cover"
                            >
                            <div
                                v-else
                                class="flex aspect-square w-full flex-col items-center justify-center gap-2 px-4 text-center text-sm text-gray-400"
                            >
                                <span>Нет главного фото</span>
                                <button
                                    v-if="isEdit"
                                    type="button"
                                    class="text-xs font-medium text-brand-600 hover:text-brand-700"
                                    @click="activeTab = 'media'"
                                >
                                    Добавить на вкладке «Медиа»
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-4 lg:col-span-3">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700" for="name">Название</label>
                            <input
                                id="name"
                                v-model="form.name"
                                type="text"
                                required
                                class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                                @blur="onNameBlur"
                            >
                            <p v-if="errors.name" class="mt-1.5 text-sm text-red-600">{{ errors.name[0] }}</p>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700" for="shop_id">Магазин</label>
                                <select
                                    id="shop_id"
                                    v-model="form.shop_id"
                                    required
                                    class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500"
                                >
                                    <option disabled value="">Выберите магазин</option>
                                    <option v-for="shop in shops" :key="shop.id" :value="shop.id">
                                        {{ shop.name }}
                                    </option>
                                </select>
                                <p v-if="errors.shop_id" class="mt-1.5 text-sm text-red-600">{{ errors.shop_id[0] }}</p>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700" for="code">Код (URL)</label>
                                <input
                                    id="code"
                                    v-model="form.code"
                                    type="text"
                                    required
                                    class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                                    @input="codeTouched = true"
                                >
                                <p v-if="errors.code" class="mt-1.5 text-sm text-red-600">{{ errors.code[0] }}</p>
                            </div>

                        </div>

                        <div class="grid gap-4 sm:grid-cols-3">
                            <div>
                                <span class="mb-1.5 block text-sm font-medium text-gray-700">Бандл</span>
                                <label
                                    class="flex cursor-pointer items-center gap-2.5 rounded-xl border px-3.5 py-2.5 text-sm"
                                    :class="form.is_bundle ? 'border-brand-300 bg-brand-50 text-brand-700' : 'border-gray-200 text-gray-600'"
                                >
                                    <input v-model="form.is_bundle" type="checkbox" class="rounded border-gray-300">
                                    {{ form.is_bundle ? 'Да' : 'Нет' }}
                                </label>
                            </div>

                            <div class="sm:col-span-2">
                                <label class="mb-1.5 block text-sm font-medium text-gray-700" for="collection_id">Коллекция</label>
                                <select
                                    id="collection_id"
                                    v-model="form.collection_id"
                                    class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500"
                                >
                                    <option value="">Без коллекции</option>
                                    <option v-for="collection in collections" :key="collection.id" :value="collection.id">
                                        {{ collection.name }}
                                    </option>
                                </select>
                                <p v-if="errors.collection_id" class="mt-1.5 text-sm text-red-600">{{ errors.collection_id[0] }}</p>
                                <p v-else-if="!collections.length" class="mt-1.5 text-xs font-light text-gray-500">
                                    Коллекций пока нет — добавьте их в
                                    <RouterLink to="/settings/collections" class="text-brand-700 hover:underline">Настройках → Коллекции</RouterLink>.
                                </p>
                            </div>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700" for="print_formats">Форматы печати</label>
                            <input
                                id="print_formats"
                                v-model="form.print_formats"
                                type="text"
                                maxlength="120"
                                :placeholder="printFormatsDefault"
                                class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                            >
                            <p v-if="errors.print_formats" class="mt-1.5 text-sm text-red-600">{{ errors.print_formats[0] }}</p>
                            <p v-else class="mt-1.5 text-xs font-light text-gray-500">Показываются покупателю на странице выкройки. Пусто — «{{ printFormatsDefault }}».</p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700" for="short_description">Краткое описание</label>
                            <textarea
                                id="short_description"
                                v-model="form.short_description"
                                rows="4"
                                class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                            ></textarea>
                            <p v-if="errors.short_description" class="mt-1.5 text-sm text-red-600">{{ errors.short_description[0] }}</p>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700">Полное описание</label>
                    <RichTextEditor v-model="form.description" />
                    <p v-if="errors.description" class="mt-1.5 text-sm text-red-600">{{ errors.description[0] }}</p>
                </div>

                <div class="grid gap-4 border-t border-gray-100 pt-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700" for="etsy_url">Etsy URL</label>
                        <div class="flex gap-2">
                            <input
                                id="etsy_url"
                                v-model="form.etsy_url"
                                type="url"
                                class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                            >
                            <button
                                v-if="isEdit"
                                type="button"
                                class="shrink-0 rounded-xl border border-gray-200 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50"
                                title="Связать с листингом Etsy, заполнить пустые описания и добавить фото и видео"
                                @click="etsyFillOpen = true"
                            >Заполнить из Etsy</button>
                        </div>
                        <p v-if="etsyFillMessage" class="mt-1.5 text-sm text-emerald-700">{{ etsyFillMessage }}</p>
                        <p v-if="errors.etsy_url" class="mt-1.5 text-sm text-red-600">{{ errors.etsy_url[0] }}</p>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700" for="youtube_url">YouTube URL</label>
                        <input
                            id="youtube_url"
                            v-model="form.youtube_url"
                            type="url"
                            class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                        >
                        <p v-if="errors.youtube_url" class="mt-1.5 text-sm text-red-600">{{ errors.youtube_url[0] }}</p>
                    </div>
                </div>

                <div class="grid gap-4 border-t border-gray-100 pt-4">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700" for="meta_title">Meta title</label>
                        <input
                            id="meta_title"
                            v-model="form.meta_title"
                            type="text"
                            class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                        >
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700" for="meta_description">Meta description</label>
                        <textarea
                            id="meta_description"
                            v-model="form.meta_description"
                            rows="3"
                            class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                        ></textarea>
                    </div>
                </div>
                </div>
            </section>

            <section v-show="activeTab === 'price'" class="space-y-4 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700" for="price">Цена</label>
                        <input
                            id="price"
                            v-model.number="form.price"
                            type="number"
                            min="0"
                            step="0.01"
                            required
                            class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                        >
                        <p v-if="errors.price" class="mt-1.5 text-sm text-red-600">{{ errors.price[0] }}</p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700" for="compare_price">Старая цена</label>
                        <input
                            id="compare_price"
                            v-model.number="form.compare_price"
                            type="number"
                            min="0"
                            step="0.01"
                            class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                        >
                        <p v-if="errors.compare_price" class="mt-1.5 text-sm text-red-600">{{ errors.compare_price[0] }}</p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700" for="sort_order">Порядок</label>
                        <input
                            id="sort_order"
                            v-model.number="form.sort_order"
                            type="number"
                            min="0"
                            class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                        >
                    </div>

                    <div class="sm:col-span-2">
                        <div class="mb-1.5 text-sm font-medium text-gray-700">Разделы</div>
                        <div class="flex flex-wrap gap-2">
                            <label
                                v-for="category in categories"
                                :key="category.id"
                                class="inline-flex items-center gap-2 rounded-full border border-gray-200 px-3 py-1.5 text-sm"
                                :class="form.category_ids.includes(category.id) ? 'border-brand-300 bg-brand-50 text-brand-700' : 'text-gray-600'"
                            >
                                <input
                                    v-model="form.category_ids"
                                    type="checkbox"
                                    :value="category.id"
                                    class="rounded border-gray-300"
                                >
                                {{ category.name }}
                            </label>
                        </div>
                        <p v-if="errors.category_ids" class="mt-1.5 text-sm text-red-600">{{ errors.category_ids[0] }}</p>
                    </div>
                </div>

                <div class="flex flex-wrap gap-4 border-t border-gray-100 pt-4">
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                        <input v-model="form.is_published" type="checkbox" class="rounded border-gray-300">
                        Опубликован
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                        <input v-model="form.is_featured" type="checkbox" class="rounded border-gray-300">
                        В избранном
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                        <input v-model="form.is_free" type="checkbox" class="rounded border-gray-300">
                        Free pattern
                    </label>
                </div>
            </section>

            <section v-show="activeTab === 'tags'" class="space-y-6 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                <p class="rounded-xl bg-brand-50 px-4 py-3 text-sm text-brand-800">
                    Фильтры для сайта (сложность, время, размер, назначение, стиль, ткань, застёжки, языки) — слева на вкладке
                    <button type="button" class="font-semibold underline" @click="activeTab = 'main'">«Основное»</button>.
                </p>

                <div>
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 class="text-sm font-semibold text-brand-900">Ключевые слова</h2>
                        <span class="text-xs" :class="form.keyword_names.length > 13 ? 'text-amber-700' : 'text-gray-500'">
                            {{ form.keyword_names.length }} шт. · Etsy принимает до 13
                        </span>
                    </div>
                    <p class="mt-1 text-xs text-gray-500">Для Etsy, SEO и smm-admin. На сайте покупатели их не видят. Общие с smm-admin: изменения видны в обеих админках.</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <span
                            v-for="(keyword, index) in form.keyword_names"
                            :key="keyword"
                            class="inline-flex items-center gap-1.5 rounded-full border border-gray-200 bg-gray-50 py-1 pl-3 pr-1.5 text-sm text-gray-700"
                            :class="index >= 13 ? 'border-amber-200 bg-amber-50' : ''"
                        >
                            {{ keyword }}
                            <button
                                type="button"
                                class="flex h-5 w-5 items-center justify-center rounded-full text-gray-400 hover:bg-gray-200 hover:text-gray-700"
                                :aria-label="`Удалить ${keyword}`"
                                @click="removeKeyword(index)"
                            >×</button>
                        </span>
                        <span v-if="!form.keyword_names.length" class="text-sm text-gray-400">Ключевых слов пока нет.</span>
                    </div>
                    <div class="mt-3 flex gap-2">
                        <input
                            v-model="keywordInput"
                            type="text"
                            placeholder="easy sewing pattern, plus size"
                            class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                            @keydown.enter.prevent="addKeywords"
                        >
                        <button
                            type="button"
                            class="shrink-0 rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50"
                            @click="addKeywords"
                        >Добавить</button>
                    </div>
                    <p class="mt-1.5 text-xs text-gray-500">Можно несколько через запятую. Изменения сохраняются кнопкой «Сохранить товар».</p>

                    <div class="mt-4 rounded-xl border border-sky-100 bg-sky-50/60 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-sm text-gray-700">Подобрать ключевые слова по названию и описанию (Gemini).</p>
                            <button
                                type="button"
                                class="rounded-xl bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-500 disabled:opacity-60"
                                :disabled="suggesting || !form.name"
                                @click="suggestKeywords"
                            >{{ suggesting ? 'Подбираю…' : 'Подобрать' }}</button>
                        </div>
                        <p v-if="suggestError" class="mt-2 text-sm text-red-600">{{ suggestError }}</p>
                        <div v-if="suggestions.length" class="mt-3 space-y-3">
                            <div class="flex flex-wrap gap-2">
                                <label
                                    v-for="keyword in suggestions"
                                    :key="keyword"
                                    class="inline-flex items-center gap-2 rounded-full border px-3 py-1 text-sm"
                                    :class="chosenSuggestions.includes(keyword) ? 'border-sky-300 bg-white text-sky-800' : 'border-gray-200 text-gray-500'"
                                >
                                    <input v-model="chosenSuggestions" type="checkbox" :value="keyword" class="rounded border-gray-300">
                                    {{ keyword }}
                                </label>
                            </div>
                            <button
                                type="button"
                                class="rounded-xl border border-sky-300 bg-white px-4 py-2 text-sm font-semibold text-sky-800 hover:bg-sky-50 disabled:opacity-60"
                                :disabled="!chosenSuggestions.length"
                                @click="applySuggestions"
                            >Добавить выбранные ({{ chosenSuggestions.length }})</button>
                        </div>
                    </div>
                    <p v-if="errors.keyword_names" class="mt-1.5 text-sm text-red-600">{{ errors.keyword_names[0] }}</p>
                </div>
            </section>

            <section v-show="activeTab === 'media'" class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                <ProductMediaManager
                    v-if="isEdit"
                    :key="'media-' + mediaKey"
                    :product-id="route.params.id"
                    :active="activeTab === 'media'"
                />
                <div v-else class="rounded-2xl border border-dashed border-gray-300 bg-gray-50 p-8 text-center text-sm text-gray-500">
                    Сначала сохраните товар — после этого можно будет добавлять фото и видео.
                </div>
            </section>

            <section v-if="activeTab === 'sales'" class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                <h3 class="text-sm font-semibold text-brand-900">Продажи на Etsy</h3>
                <p class="mb-4 mt-0.5 text-xs font-light text-gray-500">По письмам Etsy о заказах. «Оплачено» — после скидки, без налога.</p>
                <ProductSalesView v-if="isEdit" :product-id="route.params.id" max-height="max-h-[70vh] overflow-y-auto" />
                <p v-else class="text-sm font-light text-gray-400">Продажи появятся после создания товара.</p>
            </section>

            <section v-show="activeTab === 'i18n'" class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                <ProductTranslations v-if="isEdit" :product-id="route.params.id" :active="activeTab === 'i18n'" />
                <div v-else class="rounded-2xl border border-dashed border-gray-300 bg-gray-50 p-8 text-center text-sm text-gray-500">
                    Сначала сохраните товар.
                </div>
            </section>

            <section v-show="activeTab === 'links'" class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                <ProductShareLinks v-if="isEdit" :product-id="route.params.id" :active="activeTab === 'links'" />
                <div v-else class="rounded-2xl border border-dashed border-gray-300 bg-gray-50 p-8 text-center text-sm text-gray-500">
                    Сначала сохраните товар и загрузите PDF.
                </div>
            </section>

            <section v-show="activeTab === 'related'" class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-brand-900">Связанные товары</h2>
                        <p class="mt-1 text-sm text-gray-500">
                            Эти товары будут показаны в блоке «Похожие» на странице товара.
                        </p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex items-center justify-center rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-600"
                        @click="pickerOpen = true"
                    >
                        Добавить связанный товар
                    </button>
                </div>

                <div v-if="relatedProducts.length === 0" class="mt-4 rounded-2xl border border-dashed border-gray-300 bg-gray-50 p-8 text-center text-sm text-gray-500">
                    Связанные товары не выбраны.
                </div>

                <div v-else class="mt-4 space-y-2">
                    <div
                        v-for="product in relatedProducts"
                        :key="product.id"
                        class="flex items-center gap-3 rounded-xl border border-gray-200 px-3 py-3"
                    >
                        <div class="h-12 w-12 shrink-0 overflow-hidden rounded-lg bg-gray-100">
                            <img
                                v-if="product.main_image"
                                :src="product.main_image.url"
                                :alt="product.main_image.alt || product.name"
                                class="h-full w-full object-cover"
                            >
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-sm font-medium text-brand-900">{{ product.name }}</div>
                            <div class="mt-0.5 truncate text-xs text-gray-500">{{ product.code }}</div>
                        </div>
                        <button
                            type="button"
                            class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50"
                            @click="removeRelated(product.id)"
                        >
                            Убрать
                        </button>
                    </div>
                </div>

                <div v-if="!isEdit" class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    Сначала создайте товар на других вкладках — после этого можно сохранить связи.
                </div>

                <div v-else class="mt-4 flex flex-col gap-3 border-t border-gray-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm text-gray-500">
                        Связи сохраняются отдельно и не затрагивают остальные поля товара.
                    </p>
                    <div class="flex flex-wrap items-center gap-3">
                        <span v-if="relatedSuccess" class="text-sm font-medium text-emerald-700">{{ relatedSuccess }}</span>
                        <button
                            type="button"
                            class="rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-600 disabled:opacity-60"
                            :disabled="savingRelated || !relatedDirty"
                            @click="saveRelated"
                        >
                            {{ savingRelated ? 'Сохранение…' : 'Сохранить связанные товары' }}
                        </button>
                    </div>
                </div>

                <p v-if="relatedError" class="mt-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    {{ relatedError }}
                </p>
            </section>

            <ProductRelatedPicker
                v-model:open="pickerOpen"
                :selected-ids="form.related_product_ids"
                :exclude-id="isEdit ? Number(route.params.id) : null"
                @confirm="applyRelated"
            />

            <div v-if="formError" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ formError }}
            </div>

            <div v-if="activeTab !== 'related' && activeTab !== 'links' && activeTab !== 'i18n' && activeTab !== 'sales'" class="flex flex-wrap gap-3">
                <button
                    type="submit"
                    class="rounded-xl bg-brand-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-600 disabled:opacity-60"
                    :disabled="saving"
                >
                    {{ saving ? 'Сохранение…' : (isEdit ? 'Сохранить товар' : 'Создать товар') }}
                </button>
                <RouterLink
                    to="/catalog"
                    class="rounded-xl border border-gray-200 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50"
                >
                    К каталогу
                </RouterLink>
            </div>

            <div v-else class="flex flex-wrap gap-3">
                <RouterLink
                    to="/catalog"
                    class="rounded-xl border border-gray-200 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50"
                >
                    К каталогу
                </RouterLink>
            </div>
        </form>

        <!-- Sources and sale PDFs: always visible next to the form, so a file is one click away. -->
        <!-- Sales get the full width; the files panel keeps its state while hidden. -->
        <aside v-if="isEdit" v-show="activeTab !== 'sales'" class="min-w-0 lg:sticky lg:top-6 lg:col-start-2 lg:row-start-2">
            <ProductAssetsPanel :product-id="Number(route.params.id)" :bundle="form.is_bundle" />
        </aside>
        </div>

        <EtsyImportModal
            v-if="isEdit"
            v-model:open="etsyFillOpen"
            :product-id="route.params.id"
            :initial-url="form.etsy_url"
            @saved="onEtsyFilled"
        />
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { catalogOrder } from '../catalogOrder';
import { useRoute, useRouter } from 'vue-router';
import api from '../api';
import ProductMediaManager from '../components/ProductMediaManager.vue';
import EtsyImportModal from '../components/EtsyImportModal.vue';
import ProductAssetsPanel from '../components/ProductAssetsPanel.vue';
import ProductRelatedPicker from '../components/ProductRelatedPicker.vue';
import ProductShareLinks from '../components/ProductShareLinks.vue';
import ProductTranslations from '../components/ProductTranslations.vue';
import ProductSalesView from '../components/ProductSalesView.vue';
import RichTextEditor from '../components/RichTextEditor.vue';

const route = useRoute();
const router = useRouter();

const isEdit = computed(() => Boolean(route.params.id));
const relatedDirty = computed(() => {
    const current = [...form.related_product_ids].map(Number).sort((a, b) => a - b).join(',');
    const saved = [...savedRelatedProductIds.value].map(Number).sort((a, b) => a - b).join(',');

    return current !== saved;
});
const pageLoading = ref(false);
const pageError = ref('');
const saving = ref(false);
const formError = ref('');
const errors = ref({});
const categories = ref([]);
const shops = ref([]);
const skillLevels = ref([]);
const codeTouched = ref(false);
const activeTab = ref(['main', 'price', 'tags', 'media', 'related', 'links', 'i18n', 'sales'].includes(route.query.tab) ? route.query.tab : 'main');
const pickerOpen = ref(false);
const relatedProducts = ref([]);
const mainImage = ref(null);
const savedRelatedProductIds = ref([]);
const savingRelated = ref(false);
const relatedError = ref('');
const relatedSuccess = ref('');
const filterTags = ref([]);
const sewTimes = ref([]);
const sizes = ref([]);
const tagGroups = ref([]);
const filterFields = computed(() => [
    { key: 'skill_level', label: 'Сложность', empty: 'Не указана', options: skillLevels.value },
    { key: 'sew_time', label: 'Время шитья', empty: 'Не указано', options: sewTimes.value },
    { key: 'size', label: 'Размер', empty: 'Не указан', options: sizes.value },
]);
const groupedFilterTags = computed(() => {
    const groups = tagGroups.value.map((group) => ({ ...group, tags: filterTags.value.filter((tag) => tag.group === group.value) }));
    const known = new Set(tagGroups.value.map((group) => group.value));
    groups.push({ value: '', label: 'Без группы', tags: filterTags.value.filter((tag) => !known.has(tag.group)) });

    return groups.filter((group) => group.tags.length);
});
const collections = ref([]);
const printFormatsDefault = ref('A4, US Letter');
const keywordInput = ref('');
const suggesting = ref(false);
const suggestError = ref('');
const suggestions = ref([]);
const chosenSuggestions = ref([]);

const tabs = [
    { id: 'main', label: 'Основное' },
    { id: 'price', label: 'Цена и разделы' },
    { id: 'tags', label: 'Теги' },
    { id: 'media', label: 'Медиа' },
    { id: 'related', label: 'Связанные товары' },
    { id: 'links', label: 'Ссылки' },
    { id: 'i18n', label: 'Переводы' },
    { id: 'sales', label: 'Продажи' },
];

const form = reactive({
    name: '',
    code: '',
    shop_id: '',
    short_description: '',
    description: '',
    price: 0,
    compare_price: null,
    skill_level: '',
    sew_time: '',
    size: '',
    sort_order: 0,
    category_ids: [],
    is_published: true,
    is_featured: false,
    is_free: false,
    is_bundle: false,
    collection_id: '',
    etsy_url: '',
    youtube_url: '',
    meta_title: '',
    meta_description: '',
    print_formats: '',
    related_product_ids: [],
    tag_ids: [],
    keyword_names: [],
});

function slugify(value) {
    return String(value || '')
        .toLowerCase()
        .trim()
        .replace(/['"]/g, '')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 100);
}

function onNameBlur() {
    if (!isEdit.value && !codeTouched.value && form.name) {
        form.code = slugify(form.name);
    }
}

function fillForm(product) {
    form.name = product.name || '';
    form.code = product.code || '';
    form.shop_id = product.shop_id || '';
    form.short_description = product.short_description || '';
    form.description = product.description || '';
    form.price = Number(product.price || 0);
    form.compare_price = product.compare_price;
    form.skill_level = product.skill_level || '';
    form.sew_time = product.sew_time || '';
    form.size = product.size || '';
    form.sort_order = product.sort_order || 0;
    form.category_ids = [...(product.category_ids || [])];
    form.is_published = !!product.is_published;
    form.is_featured = !!product.is_featured;
    form.is_free = !!product.is_free;
    form.is_bundle = !!product.is_bundle;
    form.collection_id = product.collection_id || '';
    form.etsy_url = product.etsy_url || '';
    form.youtube_url = product.youtube_url || '';
    form.meta_title = product.meta_title || '';
    form.meta_description = product.meta_description || '';
    form.print_formats = product.print_formats || '';
    form.related_product_ids = [...(product.related_product_ids || [])];
    relatedProducts.value = [...(product.related_products || [])];
    savedRelatedProductIds.value = [...(product.related_product_ids || [])];
    form.tag_ids = [...(product.tag_ids || [])];
    form.keyword_names = [...(product.keyword_names || [])];
    mainImage.value = product.main_image || null;
    codeTouched.value = true;
}

function applyRelated({ ids, products }) {
    form.related_product_ids = [...ids];
    relatedSuccess.value = '';

    const merged = [...relatedProducts.value];

    for (const product of products) {
        if (!merged.some((entry) => entry.id === product.id)) {
            merged.push({
                id: product.id,
                code: product.code,
                name: product.name,
                main_image: product.main_image || null,
            });
        }
    }

    relatedProducts.value = merged.filter((entry) => ids.includes(entry.id));
}

function removeRelated(id) {
    form.related_product_ids = form.related_product_ids.filter((entry) => entry !== id);
    relatedProducts.value = relatedProducts.value.filter((entry) => entry.id !== id);
    relatedSuccess.value = '';
}

function addKeywords() {
    const known = new Set(form.keyword_names.map((keyword) => keyword.toLowerCase()));

    for (const raw of keywordInput.value.split(',')) {
        const keyword = raw.trim().replace(/\s+/g, ' ');

        if (keyword && !known.has(keyword.toLowerCase())) {
            form.keyword_names.push(keyword);
            known.add(keyword.toLowerCase());
        }
    }

    keywordInput.value = '';
}

function removeKeyword(index) {
    form.keyword_names.splice(index, 1);
}

async function suggestKeywords() {
    suggesting.value = true;
    suggestError.value = '';

    try {
        const { data } = await api.post('/keywords/suggest', {
            title: form.name,
            description: form.description || form.short_description || '',
            exclude: form.keyword_names,
        });
        suggestions.value = data.keywords || [];
        chosenSuggestions.value = [...suggestions.value];

        if (!suggestions.value.length) {
            suggestError.value = 'Gemini не предложил новых слов.';
        }
    } catch (e) {
        suggestError.value = e.response?.data?.message || 'Не удалось подобрать ключевые слова.';
    } finally {
        suggesting.value = false;
    }
}

function applySuggestions() {
    keywordInput.value = chosenSuggestions.value.join(', ');
    addKeywords();
    suggestions.value = [];
    chosenSuggestions.value = [];
}

function buildPayload() {
    return {
        ...form,
        shop_id: Number(form.shop_id),
        compare_price: form.compare_price === '' || form.compare_price === null ? null : form.compare_price,
        etsy_url: form.etsy_url || null,
        youtube_url: form.youtube_url || null,
        skill_level: form.skill_level || null,
        sew_time: form.sew_time || null,
        size: form.size || null,
        collection_id: form.collection_id ? Number(form.collection_id) : null,
        print_formats: form.print_formats.trim() || null,
    };
}

async function onSubmit() {
    // Links are not part of the product form: Enter there saves nothing.
    if (activeTab.value === 'links' || activeTab.value === 'i18n' || activeTab.value === 'sales') {
        return;
    }

    if (activeTab.value === 'related') {
        await saveRelated();
        return;
    }

    await save();
}

async function saveRelated() {
    if (!isEdit.value) {
        relatedError.value = 'Сначала создайте товар на других вкладках.';
        return;
    }

    if (!relatedDirty.value) {
        relatedSuccess.value = 'Изменений нет';
        relatedError.value = '';
        return;
    }

    savingRelated.value = true;
    relatedError.value = '';
    relatedSuccess.value = '';

    try {
        const { data } = await api.put(`/products/${route.params.id}`, buildPayload());
        const product = data.data || data;

        form.related_product_ids = [...(product.related_product_ids || [])];
        relatedProducts.value = [...(product.related_products || [])];
        savedRelatedProductIds.value = [...(product.related_product_ids || [])];
        relatedSuccess.value = 'Связанные товары сохранены';
    } catch (e) {
        relatedError.value = e.response?.data?.message || 'Не удалось сохранить связанные товары.';
    } finally {
        savingRelated.value = false;
    }
}

async function loadMeta() {
    const { data } = await api.get('/catalog/meta');
    categories.value = data.categories || [];
    shops.value = data.shops || [];
    skillLevels.value = data.skill_levels || [];
    filterTags.value = data.tags || [];
    sewTimes.value = data.sew_times || [];
    sizes.value = data.sizes || [];
    tagGroups.value = data.tag_groups || [];
    collections.value = data.collections || [];
    printFormatsDefault.value = data.print_formats_default || printFormatsDefault.value;

    if (!form.shop_id && shops.value.length) {
        const defaultShop = shops.value.find((shop) => shop.code === 'bss') || shops.value[0];
        form.shop_id = defaultShop.id;
    }
}

const etsyFillOpen = ref(false);
const etsyFillMessage = ref('');
const mediaKey = ref(0);

async function onEtsyFilled(res) {
    etsyFillMessage.value = [res.message, ...(res.errors || [])].filter(Boolean).join(' ');
    await loadProduct();
    await refreshMainImage();
    mediaKey.value++;
}

async function loadProduct() {
    const { data } = await api.get(`/products/${route.params.id}`);
    fillForm(data.data || data);
}

async function refreshMainImage() {
    if (!isEdit.value) {
        return;
    }

    try {
        const { data } = await api.get(`/products/${route.params.id}`);
        const product = data.data || data;
        mainImage.value = product.main_image || null;
    } catch {
        // preview is optional
    }
}

watch(activeTab, (tab) => {
    if (tab === 'main') {
        refreshMainImage();
    }

    if (tab === 'related') {
        relatedSuccess.value = '';
        relatedError.value = '';
    }
});

async function save() {
    saving.value = true;
    formError.value = '';
    errors.value = {};

    const payload = buildPayload();

    try {
        if (isEdit.value) {
            await api.put(`/products/${route.params.id}`, payload);
            router.push('/catalog');
        } else {
            const { data } = await api.post('/products', payload);
            const created = data.data || data;
            router.push(`/catalog/${created.id}/edit`);
        }
    } catch (e) {
        errors.value = e.response?.data?.errors || {};
        formError.value = e.response?.data?.message || 'Не удалось сохранить товар.';

        if (errors.value.name || errors.value.code || errors.value.description || errors.value.short_description) {
            activeTab.value = 'main';
        } else if (errors.value.price || errors.value.category_ids) {
            activeTab.value = 'price';
        }
    } finally {
        saving.value = false;
    }
}

// «‹ ›»: neighbours in the catalog as it was last shown (search, shops, status, category).
const orderIds = ref([]);
const orderSearched = ref(false);
const position = computed(() => orderIds.value.indexOf(Number(route.params.id)));

function goTo(index) {
    const id = orderIds.value[index];
    if (id) {
        router.push({ path: `/catalog/${id}/edit`, query: activeTab.value !== 'main' ? { tab: activeTab.value } : {} });
    }
}

function onArrowKeys(event) {
    const target = event.target;
    if (!event.altKey || target?.closest?.('input, textarea, select, [contenteditable="true"]')) {
        return;
    }
    if (event.key === 'ArrowLeft' && position.value > 0) {
        event.preventDefault();
        goTo(position.value - 1);
    } else if (event.key === 'ArrowRight' && position.value >= 0 && position.value < orderIds.value.length - 1) {
        event.preventDefault();
        goTo(position.value + 1);
    }
}

onMounted(() => window.addEventListener('keydown', onArrowKeys));
onBeforeUnmount(() => window.removeEventListener('keydown', onArrowKeys));

onMounted(async () => {
    if (isEdit.value) {
        catalogOrder().then((order) => {
            orderIds.value = (order.ids || []).map(Number);
            orderSearched.value = !!order.searched;
        });
    }
});

onMounted(async () => {
    pageLoading.value = true;
    pageError.value = '';

    if (route.query.tab === 'media') {
        activeTab.value = 'media';
    }

    if (route.query.tab === 'related') {
        activeTab.value = 'related';
    }

    try {
        await loadMeta();

        if (isEdit.value) {
            await loadProduct();
        }
    } catch (e) {
        pageError.value = e.response?.data?.message || 'Не удалось открыть форму.';
    } finally {
        pageLoading.value = false;
    }
});
</script>
