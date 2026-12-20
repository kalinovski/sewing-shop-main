<template>
    <div class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-brand-900">Бизнес-аналитика</h1>
                <p class="mt-1 text-sm text-gray-500">
                    По письмам Etsy о заказах и выплатах<template v-if="data.tracking_from">, учёт с {{ formatDate(data.tracking_from) }}</template>, и по загруженным CSV.
                    Выручка — сколько заплатили покупатели после скидок, без налога.
                </p>
            </div>
            <label
                class="inline-flex shrink-0 cursor-pointer items-center justify-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50"
                :class="{ 'pointer-events-none opacity-50': uploading }"
                title="Выписки за месяц (Финансы → Выписки за месяц) и заказы (Настройки → Варианты → Загрузка данных → Orders)"
            >
                <UiIcon name="upload" size="h-4 w-4" />
                {{ uploading ? 'Загружаю…' : 'Загрузить CSV Etsy' }}
                <input type="file" accept=".csv,text/csv" multiple class="hidden" @change="uploadCsv" />
            </label>
        </div>

        <div v-if="uploadResults.length" class="rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm">
            <div class="mb-1 flex items-center justify-between">
                <span class="text-gray-700">Загрузка CSV</span>
                <button type="button" class="text-gray-400 hover:text-gray-700" aria-label="Закрыть" @click="uploadResults = []"><UiIcon name="close" size="h-4 w-4" /></button>
            </div>
            <div v-for="(r, i) in uploadResults" :key="'up-' + i" class="flex flex-wrap gap-x-2 py-0.5" :class="r.ok ? 'text-gray-700' : 'text-red-700'">
                <span class="font-light text-gray-500">{{ r.file }}</span>
                <span v-if="r.shop" class="text-gray-900">{{ r.shop }}</span>
                <span>{{ r.summary }}</span>
            </div>
        </div>

        <!-- Filters -->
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

            <span class="mx-1 hidden h-6 w-px bg-gray-200 sm:inline-block"></span>

            <div
                class="inline-flex overflow-hidden rounded-xl border border-gray-200 bg-white transition"
                :class="periodIgnored ? 'opacity-40' : ''"
                :title="periodIgnored ? 'На этой вкладке период не используется' : ''"
            >
                <button
                    v-for="d in WINDOWS"
                    :key="d"
                    type="button"
                    class="border-r border-gray-200 px-3 py-2 text-sm last:border-r-0"
                    :class="days === d ? 'bg-brand-900 text-white' : 'text-gray-700 hover:bg-gray-50'"
                    :disabled="loading"
                    @click="setDays(d)"
                >{{ windowLabel(d) }}</button>
            </div>
            <span v-if="periodIgnored" class="text-xs font-light text-gray-400">{{ periodIgnored }}</span>
            <span v-else-if="data.window" class="text-xs font-light text-gray-400">
                {{ formatDate(data.window.from) }} – {{ formatDate(data.window.to) }}<template v-if="data.window.prev_from">, сравнение с {{ formatDate(data.window.prev_from) }} – {{ formatDate(data.window.prev_to) }}</template><template v-else>, с первой продажи</template>
            </span>
        </div>

        <!-- Tabs -->
        <div class="flex flex-wrap gap-1 border-b border-gray-200">
            <button
                v-for="t in TABS"
                :key="t.id"
                type="button"
                class="-mb-px border-b-2 px-3 py-2 text-sm transition"
                :class="tab === t.id ? 'border-brand-700 text-brand-900' : 'border-transparent text-gray-500 hover:text-gray-800'"
                @click="setTab(t.id)"
            >{{ t.label }}</button>
        </div>

        <p v-if="error" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ error }}</p>
        <div v-if="loading && !loaded" class="py-10 text-center text-sm text-gray-500">Загрузка…</div>

        <div v-else-if="loaded" class="space-y-5" :class="{ 'opacity-60': loading }">
            <!-- ============ Overview ============ -->
            <template v-if="tab === 'overview'">
                <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                    <h3 class="text-sm font-semibold text-brand-900">Главная панель</h3>
                    <p class="mb-3 mt-0.5 text-xs text-gray-500"><template v-if="days">{{ windowLabel(days) }} против предыдущих {{ days }} дней.</template><template v-else>Всё время с первой продажи, без сравнения.</template> Комиссии — оценка по ставкам Etsy, без рекламы.</p>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b text-left text-xs text-gray-500">
                                    <th class="py-2 pr-4 font-normal">Показатель</th>
                                    <th v-for="col in overview.columns" :key="'h-' + col.name" class="py-2 pr-4 text-right font-normal">{{ col.name }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="row in OVERVIEW_ROWS" :key="row.key" class="border-b border-gray-50" :class="row.accent ? 'bg-emerald-50/60' : ''">
                                    <td class="py-2 pr-4 text-gray-700">
                                        {{ row.label }}
                                        <div v-if="row.hint" class="text-[11px] font-light text-gray-400">{{ row.hint }}</div>
                                    </td>
                                    <td v-for="col in overview.columns" :key="row.key + col.name" class="whitespace-nowrap py-2 pr-4 text-right tabular-nums text-gray-900">
                                        {{ formatCell(row, col.current) }}
                                        <div v-if="row.compare" class="text-[11px] font-light" :class="deltaClass(col.current[row.key], col.previous[row.key], row.lowerIsBetter)">
                                            {{ deltaLabel(col.current[row.key], col.previous[row.key], row.type) }}
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                    <h3 class="text-sm font-semibold text-brand-900">От чего зависит доход</h3>
                    <p class="mb-3 mt-0.5 text-xs text-gray-500">{{ windowLabel(days) }}. Нажмите на карточку, чтобы увидеть, из каких выкроек получилась цифра.</p>
                    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                        <button
                            v-for="(card, ci) in depCards"
                            :key="'dc-' + ci"
                            type="button"
                            class="rounded-xl border p-3 text-left transition"
                            :class="depOpen === card.id ? 'border-brand-700 bg-brand-50/60' : 'border-gray-100 hover:border-gray-300'"
                            @click="depOpen = depOpen === card.id ? '' : card.id"
                        >
                            <div class="flex items-center justify-between text-xs text-gray-500">
                                {{ card.label }}
                                <UiIcon name="chevron-down" size="h-3.5 w-3.5" class="transition" :class="depOpen === card.id ? 'rotate-180' : ''" />
                            </div>
                            <div class="mt-1 text-xl text-brand-900 tabular-nums">{{ card.value }}</div>
                            <div class="mt-0.5 line-clamp-2 text-[11px] font-light text-gray-400">{{ card.sub }}</div>
                            <div class="mt-1.5 text-[11px]" :class="TONE_TEXT[card.verdict.tone]">{{ card.verdict.text }}</div>
                        </button>
                    </div>

                    <div v-if="depOpen" class="mt-3 rounded-xl border border-gray-100 p-3">
                        <p class="mb-2 text-xs font-light text-gray-500">{{ depDetail.note }}</p>
                        <div v-if="!depDetail.rows.length" class="py-3 text-center text-sm text-gray-400">Таких выкроек нет.</div>
                        <table v-else class="min-w-full text-sm">
                            <tbody>
                                <tr v-for="(r, i) in depDetail.rows" :key="'dd-' + r.product_id" class="border-b border-gray-50 last:border-0">
                                    <td class="w-6 py-1.5 pr-2 text-right text-xs tabular-nums text-gray-400">{{ i + 1 }}</td>
                                    <td class="max-w-[28rem] py-1.5 pr-3">
                                        <div class="flex items-center gap-2.5"><ProductThumb :id="r.product_id" /><RouterLink :to="`/catalog/${r.product_id}/edit`" class="line-clamp-1 font-light text-brand-900 hover:underline" :title="r.name">{{ r.name }}</RouterLink></div>
                                    </td>
                                    <td v-if="depOpen === 'idle'" class="whitespace-nowrap py-1.5 text-right text-xs text-gray-600">
                                        <template v-if="r.last_sale">последняя продажа {{ formatDate(r.last_sale) }} · {{ r.days_idle }} дн. назад</template>
                                        <span v-else class="text-amber-700">ни разу не продавалась</span>
                                    </td>
                                    <template v-else>
                                        <td v-if="depOpen === 'new'" class="whitespace-nowrap py-1.5 pr-3 text-right text-xs text-gray-500">с {{ formatDate(r.first_sale) }}</td>
                                        <td class="whitespace-nowrap py-1.5 pr-3 text-right tabular-nums text-gray-700">{{ formatMoney(r.revenue) }}</td>
                                        <td class="w-40 py-1.5">
                                            <div class="flex items-center gap-2">
                                                <div class="h-2 flex-1 overflow-hidden rounded bg-gray-100"><div class="h-full bg-brand-600/70" :style="{ width: Math.min(100, (r.share || 0) * 3) + '%' }"></div></div>
                                                <span class="w-12 text-right text-xs tabular-nums text-gray-600">{{ formatPct(r.share) }}</span>
                                            </div>
                                        </td>
                                    </template>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                    <h3 class="text-sm font-semibold text-brand-900">Сколько выкроек нужно для цели</h3>
                    <p class="mb-3 mt-0.5 text-xs text-gray-500">
                        Сейчас каталог приносит {{ formatMoney(forecast.monthly_revenue) }} в месяц (по последним 90 дням):
                        {{ formatMoney(forecast.per_listing_month) }} на каждый из {{ forecast.active_listings }} листингов.
                        Новых выкроек в месяц: {{ formatNum(forecast.launches_per_month) }}.
                    </p>
                    <div class="flex flex-wrap items-end gap-3">
                        <label class="text-xs text-gray-500">
                            Цель в месяц, $
                            <input v-model.number="goal" type="number" min="100" step="100" class="mt-1 block w-32 rounded-xl border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none focus:border-brand-500" />
                        </label>
                        <label class="text-xs text-gray-500">
                            Выручка с выкройки в месяц, $
                            <input v-model.number="perPattern" type="number" min="1" step="0.5" class="mt-1 block w-32 rounded-xl border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none focus:border-brand-500" />
                        </label>
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm text-emerald-900">
                            Нужно выкроек: <span class="tabular-nums">{{ patternsNeeded ?? '—' }}</span>
                            <template v-if="monthsToGoal !== null">
                                · при нынешнем темпе выпуска — через {{ monthsToGoal }} мес.
                            </template>
                        </div>
                    </div>
                    <p class="mt-2 text-[11px] font-light text-gray-400">Простой расчёт: не учитывает сезонность, старение каталога и то, что новые выкройки продаются по-разному.</p>
                </section>

                <section class="rounded-2xl border border-dashed border-gray-300 bg-white p-4 text-sm text-gray-600 sm:p-5">
                    <h3 class="text-sm font-semibold text-brand-900">Откуда остальные цифры</h3>
                    <p class="mt-1 font-light">
                        Фактические комиссии, реклама Etsy Ads и Offsite Ads, возвраты — во вкладке «Финансы», страны — в «Странах»: они берутся из CSV Etsy, которые нужно загружать раз в месяц по каждому магазину.
                        Просмотры, избранное и конверсия появятся после подключения Etsy API.
                    </p>
                </section>
            </template>

            <!-- ============ Products ============ -->
            <template v-if="tab === 'products'">
                <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                    <h3 class="text-sm font-semibold text-brand-900">Что делать с каждой выкройкой</h3>
                    <p class="mb-3 mt-0.5 text-xs text-gray-500">
                        Каждая выкройка оценена по двум вопросам: сколько денег приносит (строки) и насколько регулярно её покупают (столбцы).
                        Деньги — за {{ formatDate(products.abc_period?.from) }} – {{ formatDate(products.abc_period?.to) }}. Нажмите клетку, чтобы увидеть эти выкройки в таблице ниже.
                    </p>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[46rem] border-separate border-spacing-1 text-sm">
                            <thead>
                                <tr class="text-left text-xs text-gray-500">
                                    <th class="w-44 font-normal"></th>
                                    <th v-for="x in ['X', 'Y', 'Z']" :key="'mx-' + x" class="px-1 pb-1 font-normal">
                                        <div class="text-gray-800">{{ XYZ_INFO[x].title }}</div>
                                        <div class="font-light">{{ XYZ_INFO[x].hint }}</div>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="a in ['A', 'B', 'C']" :key="'ma-' + a">
                                    <td class="pr-2 align-top">
                                        <div class="text-gray-800">{{ ABC_INFO[a].title }}</div>
                                        <div class="text-[11px] font-light text-gray-500">{{ ABC_INFO[a].hint }}</div>
                                    </td>
                                    <td v-for="x in ['X', 'Y', 'Z']" :key="'mc-' + a + x" class="h-px align-top">
                                        <button
                                            type="button"
                                            class="h-full w-full rounded-xl border border-l-4 px-3 py-2 text-left transition"
                                            :class="[TONE_BORDER[MATRIX[a + x].tone], classFilter === a + x ? 'bg-brand-50 ring-1 ring-brand-700' : 'hover:bg-gray-50']"
                                            @click="pickClass(a + x)"
                                        >
                                            <div class="flex items-baseline justify-between gap-2">
                                                <span class="text-lg text-brand-900 tabular-nums">{{ matrixCount(a + x) }}</span>
                                                <span class="text-[11px]" :class="TONE_TEXT[MATRIX[a + x].tone]">{{ TONE_LABEL[MATRIX[a + x].tone] }}</span>
                                            </div>
                                            <div class="text-xs text-gray-800">{{ MATRIX[a + x].title }}</div>
                                            <div class="mt-0.5 text-[11px] font-light leading-snug text-gray-500">{{ MATRIX[a + x].todo }}</div>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-2 text-xs">
                        <button type="button" class="rounded-full border px-3 py-1" :class="classFilter === 'new' ? 'border-brand-700 bg-brand-50' : 'border-gray-200 hover:bg-gray-50'" @click="pickClass('new')">
                            Новинки до 90 дней: {{ specialCount('new') }} — оценивать рано
                        </button>
                        <button type="button" class="rounded-full border px-3 py-1" :class="classFilter === 'short' ? 'border-brand-700 bg-brand-50' : 'border-gray-200 hover:bg-gray-50'" @click="pickClass('short')">
                            Мало истории: {{ specialCount('short') }} — меньше 3 полных месяцев, регулярность не видна
                        </button>
                        <button type="button" class="rounded-full border px-3 py-1" :class="classFilter === 'idle' ? 'border-brand-700 bg-brand-50' : 'border-gray-200 hover:bg-gray-50'" @click="pickClass('idle')">
                            Без продаж 90 дней: {{ specialCount('idle') }}
                        </button>
                    </div>
                </section>

                <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                    <div class="mb-3 flex flex-wrap items-center gap-2">
                        <h3 class="mr-2 text-sm font-semibold text-brand-900">Выкройки</h3>
                        <input v-model="productSearch" type="search" placeholder="Поиск по названию" class="w-56 rounded-xl border border-gray-200 px-3 py-1.5 text-sm outline-none focus:border-brand-500" />
                        <select v-model="classFilter" class="rounded-xl border border-gray-200 bg-white px-3 py-1.5 text-sm outline-none focus:border-brand-500">
                            <option value="">Все выкройки</option>
                            <option value="new">Новинки (до 90 дней)</option>
                            <option value="idle">Без продаж 90 дней</option>
                            <option value="short">Мало истории</option>
                            <option v-for="c in ALL_CLASSES" :key="'opt-' + c" :value="c">{{ MATRIX[c].title }}</option>
                        </select>
                        <span class="text-xs font-light text-gray-400">{{ filteredProducts.length }} шт.</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b text-left text-xs text-gray-500">
                                    <th class="py-2 pr-3 font-normal">Выкройка</th>
                                    <th v-for="c in PRODUCT_COLUMNS" :key="'pc-' + c.key" class="whitespace-nowrap py-2 pr-3 text-right font-normal">
                                        <button type="button" class="inline-flex items-center gap-1 hover:text-gray-800" :title="c.hint || ''" @click="sortProducts(c.key)">
                                            {{ c.label }}<span class="text-[10px]">{{ productSort.key === c.key ? (productSort.dir === 'asc' ? '↑' : '↓') : '' }}</span>
                                        </button>
                                    </th>
                                    <th class="py-2 text-right font-normal">Оценка</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="p in filteredProducts" :key="'p-' + p.product_id" class="border-b border-gray-50 align-top">
                                    <td class="min-w-[18rem] max-w-[26rem] py-2 pr-3">
                                        <div class="flex items-start gap-2.5">
                                            <ProductThumb :id="p.product_id" size="h-11 w-11" />
                                            <div class="min-w-0">
                                                <RouterLink :to="`/catalog/${p.product_id}/edit`" class="line-clamp-2 font-light text-brand-900 hover:underline" :title="p.name">{{ p.name }}</RouterLink>
                                                <div class="mt-0.5 text-[11px] font-light text-gray-400">
                                                    {{ p.shop }}<template v-if="p.category"> · {{ p.category }}</template><template v-if="p.deleted"> · удалён</template>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap py-2 pr-3 text-right tabular-nums text-gray-700">
                                        <template v-if="p.first_sale">{{ p.pre_tracking ? 'до ' : '' }}{{ formatDate(p.first_sale) }}</template>
                                        <span v-else class="text-gray-400">не продавалась</span>
                                    </td>
                                    <td class="py-2 pr-3 text-right tabular-nums text-gray-700">{{ p.units_all }}</td>
                                    <td class="py-2 pr-3 text-right tabular-nums text-gray-700">{{ formatMoney(p.revenue_all) }}</td>
                                    <td class="py-2 pr-3 text-right tabular-nums text-gray-700">{{ formatMoney(p.revenue_window) }}</td>
                                    <td class="py-2 pr-3 text-right tabular-nums text-gray-700">{{ p.units_30 }}</td>
                                    <td class="py-2 pr-3 text-right tabular-nums text-gray-700">{{ p.first_30 != null ? formatMoney(p.first_30) : '—' }}</td>
                                    <td class="py-2 pr-3 text-right tabular-nums text-gray-700">{{ p.first_90 != null ? formatMoney(p.first_90) : '—' }}</td>
                                    <td class="py-2 pr-3 text-right tabular-nums text-gray-700">{{ p.per_day != null ? formatMoney(p.per_day) : '—' }}</td>
                                    <td class="whitespace-nowrap py-2 text-right">
                                        <span v-if="p.abc && p.xyz && !p.is_new" class="whitespace-nowrap rounded-md border border-l-4 px-2 py-0.5 text-[11px] text-gray-700" :class="TONE_BORDER[MATRIX[p.abc + p.xyz].tone]" :title="classTitle(p)">{{ MATRIX[p.abc + p.xyz].title }}</span>
                                        <span v-else-if="p.abc && !p.is_new" class="whitespace-nowrap rounded-md bg-gray-50 px-2 py-0.5 text-[11px] text-gray-500" :title="classTitle(p)">{{ ABC_INFO[p.abc].short }}, мало истории</span>
                                        <span v-if="p.is_new" class="ml-1 rounded-full bg-sky-100 px-2 py-0.5 text-[11px] text-sky-800">новинка</span>
                                        <span v-else-if="!p.abc" class="text-gray-300">—</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-2 text-[11px] font-light text-gray-400">
                        Старт — дата первой продажи; «до» — выкройка продавалась ещё до начала учёта, для неё нет результатов первых 30/90 дней. «За период» — {{ windowLabel(days).toLowerCase() }}.
                    </p>
                </section>
            </template>

            <!-- ============ Categories ============ -->
            <template v-if="tab === 'categories'">
                <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                    <div class="mb-1 flex flex-wrap items-center gap-3">
                        <h3 class="text-sm font-semibold text-brand-900">Какие категории расширять</h3>
                        <div class="inline-flex overflow-hidden rounded-xl border border-gray-200 text-sm">
                            <button type="button" class="px-3 py-1.5" :class="groupBy === 'categories' ? 'bg-brand-900 text-white' : 'text-gray-700 hover:bg-gray-50'" @click="groupBy = 'categories'">Категории</button>
                            <button type="button" class="border-l border-gray-200 px-3 py-1.5" :class="groupBy === 'collections' ? 'bg-brand-900 text-white' : 'text-gray-700 hover:bg-gray-50'" @click="groupBy = 'collections'">Коллекции</button>
                        </div>
                    </div>
                    <p class="mb-3 text-xs text-gray-500">
                        {{ windowLabel(days) }}. Сравните «на выкройку» с медианой и с результатом без лидера: если без лидера цифра резко падает, спрос держится на одном хите.
                    </p>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b text-left text-xs text-gray-500">
                                    <th class="py-2 pr-3 font-normal">{{ groupBy === 'categories' ? 'Категория' : 'Коллекция' }}</th>
                                    <th class="py-2 pr-3 text-right font-normal">Выкроек</th>
                                    <th class="py-2 pr-3 text-right font-normal">Выручка</th>
                                    <th class="py-2 pr-3 text-right font-normal">На выкройку</th>
                                    <th class="py-2 pr-3 text-right font-normal">Медиана</th>
                                    <th class="py-2 pr-3 text-right font-normal">Без лидера</th>
                                    <th class="py-2 font-normal">Лидер</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="g in groupRows" :key="'g-' + g.name" class="border-b border-gray-50 align-top">
                                    <td class="py-2 pr-3 text-gray-900">{{ g.name }}</td>
                                    <td class="whitespace-nowrap py-2 pr-3 text-right tabular-nums text-gray-700">{{ g.products }} <span class="text-[11px] font-light text-gray-400">(продавались {{ g.sold }})</span></td>
                                    <td class="py-2 pr-3 text-right tabular-nums text-gray-700">{{ formatMoney(g.revenue) }}</td>
                                    <td class="py-2 pr-3 text-right tabular-nums text-brand-900">{{ formatMoney(g.per_product) }}</td>
                                    <td class="py-2 pr-3 text-right tabular-nums text-gray-700">{{ formatMoney(g.median) }}</td>
                                    <td class="py-2 pr-3 text-right tabular-nums" :class="leaderDependent(g) ? 'text-amber-700' : 'text-gray-700'">{{ g.without_leader != null ? formatMoney(g.without_leader) : '—' }}</td>
                                    <td class="max-w-[18rem] py-2 text-xs font-light text-gray-500">
                                        <div v-if="g.leader" class="flex items-center gap-2"><ProductThumb :id="g.leader.product_id" size="h-8 w-8" /><div class="min-w-0"><span class="line-clamp-1" :title="g.leader.name">{{ g.leader.name }}</span> {{ formatPct(g.leader.share) }}</div></div>
                                        <template v-else>—</template>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-2 text-[11px] font-light text-gray-400">Оранжевым — без лидера выручка на выкройку падает больше чем вдвое.</p>
                </section>
            </template>

            <!-- ============ Cohorts ============ -->
            <template v-if="tab === 'cohorts'">
                <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                    <h3 class="text-sm font-semibold text-brand-900">Как долго новинка приносит деньги</h3>
                    <p class="mb-3 mt-0.5 text-xs text-gray-500">
                        Сколько в среднем зарабатывает одна новая выкройка в свой 1-й, 2-й, 3-й и 4-й месяц продаж (месяц — 30 дней от первой продажи).
                        Показывает, как быстро новинка «остывает» и сколько приносит выпуск одной выкройки.
                    </p>

                    <div class="grid gap-3 sm:grid-cols-4">
                        <div v-for="(t, i) in cohorts.typical || []" :key="'ty-' + i" class="rounded-xl border border-gray-100 p-3">
                            <div class="text-xs text-gray-500">{{ i + 1 }}-й месяц</div>
                            <div class="mt-1 text-xl text-brand-900 tabular-nums">{{ t.avg != null ? formatMoney(t.avg) : '—' }}</div>
                            <div class="mt-0.5 text-[11px] font-light text-gray-400">
                                <template v-if="i > 0 && t.avg != null && cohorts.typical[0].avg">{{ formatPct(Math.round((t.avg / cohorts.typical[0].avg) * 1000) / 10) }} от первого месяца · </template>по {{ t.products }} выкр.
                            </div>
                            <div class="mt-2 h-1.5 overflow-hidden rounded bg-gray-100"><div class="h-full bg-brand-600/70" :style="{ width: typicalBar(t.avg) + '%' }"></div></div>
                        </div>
                    </div>
                    <p v-if="typicalSum" class="mt-2 text-xs text-gray-600">
                        Типичная новинка приносит около {{ formatMoney(typicalSum) }} за первые 4 месяца, из них {{ formatPct(typicalFirstShare) }} — в первый месяц.
                        Старые выкройки продолжают продаваться, но заметно слабее, поэтому рост выручки держится на регулярном выпуске новинок.
                    </p>

                    <h4 class="mb-1 mt-5 text-xs text-gray-700">По месяцам выпуска</h4>
                    <p class="mb-2 text-[11px] font-light text-gray-500">
                        Строка — выкройки, впервые проданные в этом месяце; цифра — средний заработок одной такой выкройки. Зелёнее — больше.
                        Пусто — месяц ещё не прошёл. Нажмите строку, чтобы увидеть выкройки. Без {{ cohorts.pre_tracking_products }} выкроек, продававшихся ещё до начала учёта.
                    </p>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b text-left text-xs text-gray-500">
                                    <th class="py-2 pr-3 font-normal">Выпуск</th>
                                    <th class="py-2 pr-3 text-right font-normal">Выкроек</th>
                                    <th v-for="h in ['1-й месяц', '2-й', '3-й', '4-й']" :key="'ch-' + h" class="py-2 pr-3 text-right font-normal">{{ h }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template v-for="c in cohortsDesc" :key="'c-' + c.month">
                                    <tr class="cursor-pointer border-b border-gray-50 hover:bg-gray-50" @click="cohortOpen = cohortOpen === c.month ? '' : c.month">
                                        <td class="whitespace-nowrap py-1.5 pr-3 text-gray-900">
                                            <UiIcon name="chevron-down" size="h-3.5 w-3.5" class="mr-1 inline text-gray-400 transition" :class="cohortOpen === c.month ? 'rotate-180' : ''" />{{ formatMonth(c.month) }}
                                        </td>
                                        <td class="py-1.5 pr-3 text-right tabular-nums text-gray-700">{{ c.products }}</td>
                                        <td v-for="(v, i) in c.periods" :key="'cv-' + c.month + i" class="py-1.5 pr-3 text-right tabular-nums" :style="heatStyle(v)">{{ v != null ? formatMoney(v) : '' }}</td>
                                    </tr>
                                    <tr v-for="it in cohortOpen === c.month ? c.items : []" :key="'ci-' + it.product_id" class="border-b border-gray-50 bg-gray-50/60 text-xs">
                                        <td class="max-w-[24rem] py-1 pl-6 pr-3" colspan="2">
                                            <div class="flex items-center gap-2"><ProductThumb :id="it.product_id" size="h-7 w-7" /><RouterLink :to="`/catalog/${it.product_id}/edit`" class="line-clamp-1 font-light text-brand-900 hover:underline" :title="it.name">{{ it.name }}</RouterLink></div>
                                        </td>
                                        <td v-for="(v, i) in it.periods" :key="'civ-' + it.product_id + i" class="py-1 pr-3 text-right tabular-nums text-gray-600">{{ v != null ? formatMoney(v) : '' }}</td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-2 text-[11px] font-light text-gray-400">Сезонные выкройки (например, рождественские) сравнивайте с тем же сезоном: вне сезона они естественно проседают.</p>
                </section>

                <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                    <h3 class="text-sm font-semibold text-brand-900">Вклад старого каталога</h3>
                    <p class="mb-3 mt-0.5 text-xs text-gray-500">{{ windowLabel(days) }}: выручка по возрасту выкройки на момент продажи.</p>
                    <div class="space-y-2">
                        <div v-for="g in data.age_groups" :key="g.key" class="flex items-center gap-3 text-sm">
                            <span class="w-36 text-gray-600">{{ g.label }}</span>
                            <div class="h-4 flex-1 overflow-hidden rounded bg-gray-100">
                                <div class="h-full bg-brand-600/70" :style="{ width: (g.share || 0) + '%' }"></div>
                            </div>
                            <span class="w-40 text-right text-xs tabular-nums text-gray-700">{{ formatPct(g.share) }} · {{ formatMoney(g.revenue) }}</span>
                        </div>
                    </div>
                </section>
            </template>

            <!-- ============ Discounts ============ -->
            <template v-if="tab === 'discounts'">
                <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                    <h3 class="text-sm font-semibold text-brand-900">Какая скидка приносит больше денег</h3>
                    <p class="mb-3 mt-0.5 text-xs text-gray-500">
                        Дни за {{ formatDate(discounts.from) }} – {{ formatDate(discounts.to) }} сгруппированы по скидке, с которой прошло большинство заказов дня (округлено до 5%).
                        Не зависит от выбранного периода.
                    </p>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b text-left text-xs text-gray-500">
                                    <th class="py-2 pr-3 font-normal">Скидка</th>
                                    <th class="py-2 pr-3 text-right font-normal">Дней</th>
                                    <th class="py-2 pr-3 text-right font-normal">Заказов в день</th>
                                    <th class="py-2 pr-3 text-right font-normal">Средний чек</th>
                                    <th class="py-2 pr-3 text-right font-normal">Выручка в день</th>
                                    <th class="w-1/3 py-2 font-normal"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="r in discounts.rows" :key="'d-' + r.level" class="border-b border-gray-50" :class="r.days < 10 ? 'text-gray-400' : ''">
                                    <td class="py-2 pr-3">{{ r.level ? r.level + '%' : 'Без скидки' }}</td>
                                    <td class="py-2 pr-3 text-right tabular-nums" :title="weekdayTitle(r.weekdays)">{{ r.days }}</td>
                                    <td class="py-2 pr-3 text-right tabular-nums">{{ formatNum(r.orders_per_day) }}</td>
                                    <td class="py-2 pr-3 text-right tabular-nums">{{ formatMoney(r.avg_order) }}</td>
                                    <td class="py-2 pr-3 text-right tabular-nums" :class="r.days >= 10 ? 'text-brand-900' : ''">{{ formatMoney(r.revenue_per_day) }}</td>
                                    <td class="py-2">
                                        <div class="h-2.5 overflow-hidden rounded bg-gray-100">
                                            <div class="h-full" :class="r.days >= 10 ? 'bg-emerald-500/80' : 'bg-gray-300'" :style="{ width: barWidth(r.revenue_per_day, maxDiscountRevenue) }"></div>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-2 text-[11px] font-light text-gray-400">
                        Серым — меньше 10 дней, вывод ненадёжен. Наведите на число дней, чтобы увидеть, на какие дни недели они пришлись.
                        Скидки совпадают с сезонами и новинками, поэтому это сравнение, а не доказательство: при равной цене выручки сильнее влияет время года.
                    </p>
                </section>
            </template>

            <!-- ============ Finance ============ -->
            <template v-if="tab === 'finance'">
                <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                    <h3 class="text-sm font-semibold text-brand-900">Финансовый результат по выпискам Etsy</h3>
                    <p class="mb-3 mt-0.5 text-xs text-gray-500">Фактические суммы из выписок за месяц: каждая комиссия, реклама, подписка и возврат. Не зависит от выбранного периода.</p>
                    <div v-if="!financeRows.length" class="py-6 text-center text-sm text-gray-500">
                        Выписок пока нет. Скачайте в Etsy: Финансы → Выписки за месяц → Download CSV, и загрузите кнопкой «Загрузить CSV Etsy».
                    </div>
                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b text-left text-xs text-gray-500">
                                    <th class="py-2 pr-4 font-normal">Статья</th>
                                    <th v-for="r in financeRows" :key="'fh-' + r.shop_id + r.month" class="py-2 pr-4 text-right font-normal">
                                        <div class="text-gray-700">{{ formatMonth(r.month) }}</div>
                                        <div class="font-light">{{ r.shop }}</div>
                                        <div v-if="!r.complete" class="font-light text-amber-700">по {{ formatDate(r.last_day) }}</div>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="row in FINANCE_ROWS" :key="'fr-' + row.key" class="border-b border-gray-50" :class="row.accent ? 'bg-emerald-50/60' : ''">
                                    <td class="py-2 pr-4 text-gray-700">
                                        {{ row.label }}
                                        <div v-if="row.hint" class="text-[11px] font-light text-gray-400">{{ row.hint }}</div>
                                    </td>
                                    <td v-for="r in financeRows" :key="'fv-' + row.key + r.shop_id + r.month" class="whitespace-nowrap py-2 pr-4 text-right tabular-nums text-gray-900">
                                        <template v-if="row.pct">{{ formatPct(r[row.key]) }}</template>
                                        <template v-else-if="row.key === 'orders'">{{ r.orders }}</template>
                                        <template v-else>{{ r[row.key] ? formatMoney(r[row.key]) : '—' }}</template>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-2 text-[11px] font-light text-gray-400">
                        Все комиссии — вместе с НДС на них. «Чистыми» — что осталось от выручки после всех списаний Etsy; выплаты на Payoneer приходят с задержкой, поэтому за месяц они не совпадают с «чистыми».
                    </p>
                </section>
            </template>

            <!-- ============ Countries ============ -->
            <template v-if="tab === 'countries'">
                <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                    <h3 class="text-sm font-semibold text-brand-900">Страны покупателей</h3>
                    <p class="mb-3 mt-0.5 text-xs text-gray-500">
                        {{ windowLabel(days) }}: страна известна у {{ countries.orders_with_country }} из {{ countries.orders_total }} заказов.
                        <template v-if="countries.from">Файлы заказов загружены за {{ formatDate(countries.from) }} – {{ formatDate(countries.to) }}.</template>
                        Страна лишь косвенно говорит о языке.
                    </p>
                    <div
                        v-if="countries.orders_total && countries.orders_with_country < countries.orders_total * 0.8"
                        class="mb-3 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-900"
                    >
                        Страна известна только у {{ formatPct(Math.round((countries.orders_with_country / countries.orders_total) * 1000) / 10) }} заказов периода — доли могут быть неточными.
                        Загрузите файлы заказов за недостающие месяцы.
                    </div>
                    <div v-if="!countries.rows?.length" class="py-6 text-center text-sm text-gray-500">
                        За этот период стран нет: файлы заказов загружены за {{ countries.from ? formatDate(countries.from) + ' – ' + formatDate(countries.to) : 'другие месяцы' }}.
                        Выберите период побольше или загрузите заказы за эти месяцы (Etsy: Настройки → Варианты → Загрузка данных → Orders).
                    </div>
                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b text-left text-xs text-gray-500">
                                    <th class="py-2 pr-3 font-normal">Страна</th>
                                    <th class="py-2 pr-3 text-right font-normal">Заказы</th>
                                    <th class="py-2 pr-3 text-right font-normal">Выручка</th>
                                    <th class="w-1/4 py-2 pr-3 font-normal">Доля</th>
                                    <th class="py-2 pr-3 text-right font-normal">Средний чек</th>
                                    <th class="py-2 text-right font-normal" title="Доля покупателей этой страны, у которых больше одного заказа за всё время учёта">Повторные</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="c in countriesTop" :key="'cn-' + c.country" class="border-b border-gray-50" :class="c.orders < 10 ? 'text-gray-400' : 'text-gray-800'">
                                    <td class="py-1.5 pr-3">{{ c.country }}</td>
                                    <td class="py-1.5 pr-3 text-right tabular-nums">{{ c.orders }}</td>
                                    <td class="py-1.5 pr-3 text-right tabular-nums">{{ formatMoney(c.revenue) }}</td>
                                    <td class="py-1.5 pr-3">
                                        <div class="flex items-center gap-2">
                                            <div class="h-2 flex-1 overflow-hidden rounded bg-gray-100"><div class="h-full bg-brand-600/70" :style="{ width: (c.share || 0) + '%' }"></div></div>
                                            <span class="w-12 text-right text-xs tabular-nums">{{ formatPct(c.share) }}</span>
                                        </div>
                                    </td>
                                    <td class="py-1.5 pr-3 text-right tabular-nums">{{ formatMoney(c.avg_order) }}</td>
                                    <td class="py-1.5 text-right tabular-nums">{{ formatPct(c.repeat_pct) }}</td>
                                </tr>
                                <tr v-if="countriesRest.count" class="text-gray-500">
                                    <td class="py-1.5 pr-3">Остальные страны: {{ countriesRest.count }}</td>
                                    <td class="py-1.5 pr-3 text-right tabular-nums">{{ countriesRest.orders }}</td>
                                    <td class="py-1.5 pr-3 text-right tabular-nums">{{ formatMoney(countriesRest.revenue) }}</td>
                                    <td class="py-1.5 pr-3">
                                        <div class="flex items-center gap-2">
                                            <div class="h-2 flex-1 overflow-hidden rounded bg-gray-100"><div class="h-full bg-gray-400/60" :style="{ width: countriesRest.share + '%' }"></div></div>
                                            <span class="w-12 text-right text-xs tabular-nums">{{ formatPct(countriesRest.share) }}</span>
                                        </div>
                                    </td>
                                    <td class="py-1.5 pr-3 text-right tabular-nums">{{ formatMoney(countriesRest.avg_order) }}</td>
                                    <td class="py-1.5 text-right"></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-2 text-[11px] font-light text-gray-400">Показаны страны с долей выручки от 1%, не больше 20; остальные собраны в одну строку. Серым — меньше 10 заказов, выводы ненадёжны.</p>
                </section>
            </template>

            <!-- ============ Customers ============ -->
            <template v-if="tab === 'customers'">
                <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                    <h3 class="text-sm font-semibold text-brand-900">Повторные покупки</h3>
                    <p class="mb-3 mt-0.5 text-xs text-gray-500">За всё время учёта. Покупатель определяется по email из письма Etsy.</p>
                    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                        <div class="rounded-xl border border-gray-100 p-3">
                            <div class="text-xs text-gray-500">Покупателей</div>
                            <div class="mt-1 text-xl text-brand-900 tabular-nums">{{ customers.buyers }}</div>
                            <div class="mt-0.5 text-[11px] font-light text-gray-400">Выручка на покупателя {{ formatMoney(customers.value_per_buyer) }}</div>
                        </div>
                        <div class="rounded-xl border border-gray-100 p-3">
                            <div class="text-xs text-gray-500">Вернулись хотя бы раз</div>
                            <div class="mt-1 text-xl text-brand-900 tabular-nums">{{ formatPct(customers.repeat_pct) }}</div>
                            <div class="mt-0.5 text-[11px] font-light text-gray-400">{{ customers.repeat_buyers }} чел. · обычно через {{ customers.median_days_to_second ?? '—' }} дн.</div>
                        </div>
                        <div class="rounded-xl border border-gray-100 p-3">
                            <div class="text-xs text-gray-500">Вернулись в течение</div>
                            <div class="mt-1 space-y-0.5 text-sm tabular-nums text-gray-800">
                                <div v-for="w in customers.returned_within" :key="'rw-' + w.days" :title="`Из ${w.base} покупателей, у которых с первой покупки прошло ${w.days}+ дней`">
                                    {{ w.days }} дн. — {{ formatPct(w.pct) }}
                                </div>
                            </div>
                        </div>
                        <div class="rounded-xl border border-gray-100 p-3">
                            <div class="text-xs text-gray-500">Выкроек в заказе</div>
                            <div class="mt-1 text-xl text-brand-900 tabular-nums">{{ formatNum(customers.patterns_per_order) }}</div>
                            <div class="mt-0.5 text-[11px] font-light text-gray-400">Заказов с 2+ разными выкройками: {{ formatPct(customers.multi_item_orders_pct) }}</div>
                        </div>
                    </div>
                </section>

                <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                    <h3 class="text-sm font-semibold text-brand-900">Какие выкройки приводят постоянных клиентов</h3>
                    <p class="mb-3 mt-0.5 text-xs text-gray-500">
                        Покупатели сгруппированы по выкройке из их первого заказа: какая доля потом вернулась и сколько всего потратила за 90 дней.
                        Только покупатели, у которых с первой покупки прошло 90+ дней, и выкройки с 10+ такими покупателями. Нажмите заголовок, чтобы отсортировать.
                    </p>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b text-left text-xs text-gray-500">
                                    <th class="py-2 pr-3 font-normal">Первая покупка</th>
                                    <th v-for="c in FIRST_COLUMNS" :key="'fc-' + c.key" class="whitespace-nowrap py-2 pr-3 text-right font-normal">
                                        <button type="button" class="inline-flex items-center gap-1 hover:text-gray-800" @click="sortFirst(c.key)">
                                            {{ c.label }}<span class="w-2 text-[10px]">{{ firstSort.key === c.key ? (firstSort.dir === 'asc' ? '↑' : '↓') : '' }}</span>
                                        </button>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="r in firstProducts" :key="'fp-' + r.product_id" class="border-b border-gray-50">
                                    <td class="max-w-[28rem] py-2 pr-3"><div class="flex items-center gap-2.5"><ProductThumb :id="r.product_id" /><RouterLink :to="`/catalog/${r.product_id}/edit`" class="line-clamp-1 font-light text-brand-900 hover:underline" :title="r.name">{{ r.name }}</RouterLink></div></td>
                                    <td class="py-2 pr-3 text-right tabular-nums text-gray-700">{{ r.customers }}</td>
                                    <td class="py-2 pr-3 text-right tabular-nums text-gray-700">{{ r.returned }}</td>
                                    <td class="py-2 pr-3 text-right tabular-nums" :class="returned90 != null && r.returned_pct > returned90 ? 'text-emerald-700' : 'text-gray-700'">{{ formatPct(r.returned_pct) }}</td>
                                    <td class="py-2 pr-3 text-right tabular-nums text-gray-700">{{ formatMoney(r.value_90) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-2 text-[11px] font-light text-gray-400">Зелёным — возвращаются чаще, чем в среднем по магазину за 90 дней ({{ formatPct(returned90) }}).</p>
                </section>

                <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                    <h3 class="text-sm font-semibold text-brand-900">Что покупают вместе</h3>
                    <p class="mb-3 mt-0.5 text-xs text-gray-500">
                        Какая доля покупателей первой выкройки купила и вторую — в том же заказе или позже. Lift больше 1 — пару берут чаще, чем случайно: кандидат в набор или в рекомендацию.
                    </p>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b text-left text-xs text-gray-500">
                                    <th class="py-2 pr-3 font-normal">Купили</th>
                                    <th class="py-2 pr-3 font-normal">И ещё</th>
                                    <th class="py-2 pr-3 text-right font-normal">Покупателей</th>
                                    <th class="py-2 pr-3 text-right font-normal">Вместе / позже</th>
                                    <th class="py-2 pr-3 text-right font-normal">Доля</th>
                                    <th class="py-2 text-right font-normal">Lift</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(r, i) in data.pairs?.rows || []" :key="'pair-' + i" class="border-b border-gray-50 align-top">
                                    <td class="max-w-[20rem] py-2 pr-3 font-light text-gray-900"><div class="flex items-center gap-2.5"><ProductThumb :id="r.a.product_id" /><span class="line-clamp-2" :title="r.a.name">{{ r.a.name }}</span></div></td>
                                    <td class="max-w-[20rem] py-2 pr-3 font-light text-gray-900"><div class="flex items-center gap-2.5"><ProductThumb :id="r.b.product_id" /><span class="line-clamp-2" :title="r.b.name">{{ r.b.name }}</span></div></td>
                                    <td class="whitespace-nowrap py-2 pr-3 text-right tabular-nums text-gray-700">{{ r.both }} из {{ r.buyers_a }}</td>
                                    <td class="py-2 pr-3 text-right tabular-nums text-gray-700">{{ r.same_order }} / {{ r.later }}</td>
                                    <td class="py-2 pr-3 text-right tabular-nums text-gray-700">{{ formatPct(r.confidence) }}</td>
                                    <td class="py-2 text-right tabular-nums" :class="r.lift >= 2 ? 'text-emerald-700' : 'text-gray-700'">{{ formatNum(r.lift) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-2 text-[11px] font-light text-gray-400">Пары, где у первой выкройки 10+ покупателей и обе купили хотя бы 3 человека.</p>
                </section>
            </template>
        </div>
    </div>
</template>

<script setup>
import { computed, h, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '../api';
import { shopChipStyle } from '../utils/catalog';
import UiIcon from '../components/UiIcon.vue';

const WINDOWS = [7, 28, 90, 365, 0]; // 0 = all time
const TABS = [
    { id: 'overview', label: 'Обзор' },
    { id: 'products', label: 'Выкройки' },
    { id: 'categories', label: 'Категории' },
    { id: 'cohorts', label: 'Новинки и возраст' },
    { id: 'discounts', label: 'Скидки' },
    { id: 'customers', label: 'Покупатели' },
    { id: 'finance', label: 'Финансы' },
    { id: 'countries', label: 'Страны' },
];
const FINANCE_ROWS = [
    { key: 'orders', label: 'Заказов' },
    { key: 'revenue', label: 'Выручка после скидок', hint: 'без налогов, которые платит покупатель' },
    { key: 'transaction', label: 'Комиссия за сделку' },
    { key: 'processing', label: 'Обработка платежа' },
    { key: 'listing', label: 'Размещение и продление' },
    { key: 'ads', label: 'Etsy Ads' },
    { key: 'offsite', label: 'Offsite Ads' },
    { key: 'subscription', label: 'Подписка Etsy Plus' },
    { key: 'bonus', label: 'Бонусы Etsy' },
    { key: 'refund', label: 'Возвраты' },
    { key: 'other', label: 'Прочее' },
    { key: 'net', label: 'Чистыми', accent: true },
    { key: 'fees_pct', label: 'Доля комиссий', pct: true },
    { key: 'ads_pct', label: 'Доля рекламы (TACOS)', hint: 'Etsy Ads + Offsite Ads к выручке', pct: true },
    { key: 'net_pct', label: 'Остаётся от выручки', pct: true, accent: true },
    { key: 'deposits', label: 'Отправлено на Payoneer' },
];
const OVERVIEW_ROWS = [
    { key: 'revenue', label: 'Выручка после скидок', type: 'money', compare: true },
    { key: 'fees_est', label: 'Комиссии Etsy', hint: 'оценка, без рекламы', type: 'money', compare: true, lowerIsBetter: true },
    { key: 'profit_est', label: 'После комиссий', hint: 'оценка', type: 'money', compare: true, accent: true },
    { key: 'payouts', label: 'Выплаты на Payoneer', hint: 'фактически, по датам выплат', type: 'money', compare: true },
    { key: 'orders', label: 'Заказы / выкройки', type: 'orders', compare: true },
    { key: 'avg_order', label: 'Средний чек', type: 'money', compare: true },
    { key: 'per_day', label: 'Выручка в день', type: 'money', compare: true },
    { key: 'active_listings', label: 'Активные листинги', hint: 'сейчас', type: 'num' },
    { key: 'revenue_per_listing', label: 'Выручка на листинг', type: 'money', compare: true, accent: true },
    { key: 'buyers', label: 'Покупатели', type: 'num', compare: true },
    { key: 'repeat_buyers_pct', label: 'Повторные покупатели', type: 'pct', compare: true },
    { key: 'new_products', label: 'Новые выкройки', hint: 'первая продажа в периоде', type: 'num', compare: true },
];
const XYZ_LABELS = { X: 'ровно', Y: 'с колебаниями', Z: 'рывками' };
const ABC_INFO = {
    A: { title: 'Хиты', short: 'Хит', hint: 'вместе дают 80% выручки' },
    B: { title: 'Середина', short: 'Середина', hint: 'следующие 15% выручки' },
    C: { title: 'Хвост', short: 'Хвост', hint: 'последние 5% выручки' },
};
const XYZ_INFO = {
    X: { title: 'Покупают ровно', hint: 'каждый месяц примерно одинаково' },
    Y: { title: 'С колебаниями', hint: 'есть удачные и слабые месяцы' },
    Z: { title: 'Рывками', hint: 'продажи редкие или разовые всплески' },
};
const MATRIX = {
    AX: { tone: 'good', title: 'Опора магазина', todo: 'Ничего не ломать: держать в рекламе, ставить в наборы и рекомендации.' },
    AY: { tone: 'good', title: 'Хит с сезонами', todo: 'Готовить к пику заранее: обновить фото, включить рекламу до сезона.' },
    AZ: { tone: 'watch', title: 'Хит на всплесках', todo: 'Выяснить, что дало всплеск (сезон, реклама, тренд), и повторить.' },
    BX: { tone: 'good', title: 'Надёжный середняк', todo: 'Лучший кандидат на продолжение: похожие выкройки или вариации.' },
    BY: { tone: 'ok', title: 'Может вырасти', todo: 'Улучшить карточку: главное фото, заголовок, теги.' },
    BZ: { tone: 'ok', title: 'Спрос под вопросом', todo: 'Проверить спрос: неделя рекламы или скидка.' },
    CX: { tone: 'watch', title: 'Покупают, но мало', todo: 'Спрос есть, денег мало: попробовать поднять цену или обновить подачу.' },
    CY: { tone: 'watch', title: 'Слабая', todo: 'Один раз обновить фото и заголовок; не поможет — не тратить время.' },
    CZ: { tone: 'low', title: 'Почти не продаётся', todo: 'Не вкладываться. Решить, нужна ли в каталоге: продление стоит $0.20.' },
};
const TONE_LABEL = { good: 'хорошо', ok: 'можно лучше', watch: 'внимание', low: 'низкий приоритет' };
const TONE_TEXT = { good: 'text-emerald-700', ok: 'text-sky-700', watch: 'text-amber-700', low: 'text-gray-400' };
const TONE_BORDER = { good: 'border-gray-100 border-l-emerald-400', ok: 'border-gray-100 border-l-sky-300', watch: 'border-gray-100 border-l-amber-400', low: 'border-gray-100 border-l-gray-300' };
const ALL_CLASSES = Object.keys(MATRIX);
const FIRST_COLUMNS = [
    { key: 'customers', label: 'Покупателей' },
    { key: 'returned', label: 'Вернулись' },
    { key: 'returned_pct', label: 'Доля вернувшихся' },
    { key: 'value_90', label: 'Потратили за 90 дней' },
];
const PRODUCT_COLUMNS = [
    { key: 'first_sale', label: 'Старт' },
    { key: 'units_all', label: 'Продано' },
    { key: 'revenue_all', label: 'Выручка' },
    { key: 'revenue_window', label: 'За период' },
    { key: 'units_30', label: 'Шт. за 30 дн.' },
    { key: 'first_30', label: 'Первые 30 дн.', hint: 'Выручка за первые 30 дней продаж' },
    { key: 'first_90', label: 'Первые 90 дн.', hint: 'Выручка за первые 90 дней продаж' },
    { key: 'per_day', label: 'В день', hint: 'Выручка за всё время / дней с первой продажи' },
];
const WEEKDAYS = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'];

const route = useRoute();
const router = useRouter();

const loading = ref(false);
const loaded = ref(false);
const error = ref('');
const data = ref({});
const shopId = ref(String(route.query.shop || ''));
const days = ref(WINDOWS.includes(Number(route.query.days)) ? Number(route.query.days) : 28);
const tab = ref(TABS.some((t) => t.id === route.query.tab) ? String(route.query.tab) : 'overview');

const goal = ref(5000);
const perPattern = ref(null);
const classFilter = ref('');
const productSearch = ref('');
const productSort = ref({ key: 'revenue_window', dir: 'desc' });
const groupBy = ref('categories');
const depOpen = ref('');
const cohortOpen = ref('');
const firstSort = ref({ key: 'returned_pct', dir: 'desc' });
const uploading = ref(false);
const uploadResults = ref([]);

const overview = computed(() => data.value.overview || { columns: [], dependence: {} });
const dep = computed(() => overview.value.dependence || {});
const forecast = computed(() => data.value.forecast || {});
const products = computed(() => data.value.products || { rows: [], matrix: {} });
const cohorts = computed(() => data.value.cohorts || { rows: [] });
const discounts = computed(() => data.value.discounts || { rows: [] });
const customers = computed(() => data.value.customers || { returned_within: [], by_first_product: [] });
const groupRows = computed(() => data.value[groupBy.value] || []);
const financeRows = computed(() => data.value.finance?.rows || []);
const countries = computed(() => data.value.countries || { rows: [] });
const thumbs = computed(() => data.value.thumbs || {});
const PERIOD_IGNORED = {
    discounts: 'Скидки считаются за последний год, период не используется',
    customers: 'Покупатели считаются за всё время учёта, период не используется',
    finance: 'Финансы показаны по месяцам выписок, период не используется',
};
const periodIgnored = computed(() => PERIOD_IGNORED[tab.value] || '');

/** Main image preview of a product; an empty square keeps the rows aligned when there is no picture. */
function ProductThumb(props) {
    const cls = `${props.size || 'h-9 w-9'} shrink-0 rounded-md border border-gray-100`;
    const src = thumbs.value[props.id];

    return src ? h('img', { src, alt: '', loading: 'lazy', class: `${cls} bg-gray-50 object-cover` }) : h('div', { class: `${cls} bg-gray-50` });
}
ProductThumb.props = ['id', 'size'];
const countriesTop = computed(() => (countries.value.rows || []).filter((c) => Number(c.share) >= 1).slice(0, 20));
const countriesRest = computed(() => {
    const shown = new Set(countriesTop.value.map((c) => c.country));
    const rest = (countries.value.rows || []).filter((c) => !shown.has(c.country));
    const orders = rest.reduce((sum, c) => sum + c.orders, 0);
    const revenue = Math.round(rest.reduce((sum, c) => sum + Number(c.revenue), 0) * 100) / 100;

    return {
        count: rest.length,
        orders,
        revenue,
        share: Math.round(rest.reduce((sum, c) => sum + Number(c.share), 0) * 10) / 10,
        avg_order: orders ? Math.round((revenue / orders) * 100) / 100 : null,
    };
});

const patternsNeeded = computed(() => {
    const per = Number(perPattern.value);

    return per > 0 && Number(goal.value) > 0 ? Math.ceil(Number(goal.value) / per) : null;
});

const monthsToGoal = computed(() => {
    const need = patternsNeeded.value;
    const pace = Number(forecast.value.launches_per_month);
    const have = Number(forecast.value.active_listings) || 0;
    if (need === null || !(pace > 0)) {
        return null;
    }

    return need <= have ? 0 : Math.ceil((need - have) / pace);
});

const depCards = computed(() => {
    const d = dep.value;
    const leader = Number(d.leader?.share) || 0;
    const top10 = Number(d.top10_share) || 0;
    const fresh = Number(d.new_30d_share) || 0;
    const idle = Number(d.idle_90d_pct) || 0;

    return [
        {
            id: 'top', label: 'Доля лидера', value: formatPct(d.leader?.share), sub: d.leader?.name || '—',
            verdict: leader >= 30 ? { tone: 'watch', text: 'Сильная зависимость от одной выкройки' } : leader >= 15 ? { tone: 'ok', text: 'Заметная зависимость от лидера' } : { tone: 'good', text: 'Доход не держится на одной выкройке' },
        },
        {
            id: 'top', label: 'Топ-5 / топ-10 выкроек', value: `${formatPct(d.top5_share)} / ${formatPct(d.top10_share)}`, sub: `Если лидер продаст вдвое меньше, выручка упадёт на ${formatPct(d.leader_half_drop_pct)}`,
            verdict: top10 >= 70 ? { tone: 'watch', text: 'Почти всё держится на десятке' } : top10 >= 50 ? { tone: 'ok', text: 'Половина денег — от десятка' } : { tone: 'good', text: 'Выручка распределена широко' },
        },
        {
            id: 'new', label: 'Новинки за 30 дней', value: formatPct(d.new_30d_share), sub: 'Доля выручки от выкроек, впервые проданных в последние 30 дней',
            verdict: fresh >= 10 ? { tone: 'good', text: 'Новинки заметно пополняют выручку' } : fresh >= 3 ? { tone: 'ok', text: 'Новинки дают немного' } : { tone: 'watch', text: 'Новинок почти нет или они не продаются' },
        },
        {
            id: 'idle', label: 'Без продаж 90 дней', value: `${d.idle_90d ?? 0} из ${d.idle_90d_of ?? 0}`, sub: `${formatPct(d.idle_90d_pct)} листингов${d.never_sold ? `, из них ни разу не продавались: ${d.never_sold}` : ''}`,
            verdict: idle >= 30 ? { tone: 'watch', text: 'Много мёртвых листингов' } : idle >= 10 ? { tone: 'ok', text: 'Есть что обновить или убрать' } : { tone: 'good', text: 'Почти весь каталог продаётся' },
        },
    ];
});

const depDetail = computed(() => {
    const d = dep.value;
    if (depOpen.value === 'new') {
        return { rows: d.new_list || [], note: 'Выкройки, впервые проданные за последние 30 дней, и их выручка за выбранный период. Процент — доля от всей выручки.' };
    }
    if (depOpen.value === 'idle') {
        return { rows: d.idle_list || [], note: 'Опубликованные листинги старше 90 дней, которые за последние 90 дней не продались ни разу. Сначала — самые давние. Обновите фото и заголовок или решите, нужны ли они в каталоге.' };
    }

    return { rows: d.top_list || [], note: 'Десять выкроек с наибольшей выручкой за выбранный период. Процент — доля от всей выручки.' };
});

const typicalSum = computed(() => {
    const t = cohorts.value.typical || [];

    return t.length === 4 && t.every((x) => x.avg != null) ? Math.round(t.reduce((sum, x) => sum + Number(x.avg), 0) * 100) / 100 : null;
});
const typicalFirstShare = computed(() => (typicalSum.value ? Math.round((Number(cohorts.value.typical[0].avg) / typicalSum.value) * 1000) / 10 : null));
const cohortsDesc = computed(() => [...cohorts.value.rows].reverse());

const idleIds = computed(() => new Set((dep.value.idle_list || []).map((r) => r.product_id)));
const returned90 = computed(() => customers.value.returned_within?.find((w) => w.days === 90)?.pct ?? null);
const firstProducts = computed(() => {
    const { key, dir } = firstSort.value;
    const sign = dir === 'asc' ? 1 : -1;

    return [...(customers.value.by_first_product || [])].sort((a, b) => ((Number(a[key]) || 0) - (Number(b[key]) || 0)) * sign || b.customers - a.customers);
});

const maxDiscountRevenue = computed(() => Math.max(1, ...discounts.value.rows.map((r) => Number(r.revenue_per_day) || 0)));

const maxCohortValue = computed(() => Math.max(1, ...cohorts.value.rows.flatMap((r) => r.periods.map((v) => Number(v) || 0))));

const filteredProducts = computed(() => {
    const q = productSearch.value.trim().toLowerCase();
    const f = classFilter.value;
    const rows = products.value.rows.filter((p) => {
        if (q && !String(p.name).toLowerCase().includes(q)) {
            return false;
        }
        if (!f) {
            return !p.deleted || p.units_all > 0;
        }
        if (f === 'new') {
            return p.is_new;
        }
        if (f === 'idle') {
            return idleIds.value.has(p.product_id);
        }
        if (f === 'short') {
            return p.abc && !p.xyz && !p.is_new;
        }

        return `${p.abc}${p.xyz}` === f;
    });
    const { key, dir } = productSort.value;
    const sign = dir === 'asc' ? 1 : -1;

    return rows.sort((a, b) => {
        const av = a[key];
        const bv = b[key];
        if (av == null && bv == null) {
            return 0;
        }
        if (av == null) {
            return 1;
        }
        if (bv == null) {
            return -1;
        }

        return (av < bv ? -1 : av > bv ? 1 : 0) * sign;
    });
});

watch(() => forecast.value.per_listing_month, (v) => {
    if (perPattern.value === null && v) {
        perPattern.value = Number(v);
    }
});

function windowLabel(d) {
    return { 7: '7 дней', 28: '28 дней', 90: '90 дней', 365: 'Год', 0: 'Всё время' }[d] ?? `${d} дней`;
}

function syncQuery() {
    router.replace({ query: { ...(tab.value !== 'overview' ? { tab: tab.value } : {}), ...(shopId.value ? { shop: shopId.value } : {}), ...(days.value !== 28 ? { days: days.value } : {}) } });
}

function setTab(id) {
    tab.value = id;
    syncQuery();
}

function setShop(id) {
    if (shopId.value === id) {
        return;
    }
    shopId.value = id;
    perPattern.value = null;
    syncQuery();
    load();
}

function setDays(d) {
    if (days.value === d) {
        return;
    }
    days.value = d;
    syncQuery();
    load();
}

function sortProducts(key) {
    productSort.value = productSort.value.key === key
        ? { key, dir: productSort.value.dir === 'desc' ? 'asc' : 'desc' }
        : { key, dir: 'desc' };
}

function sortFirst(key) {
    firstSort.value = firstSort.value.key === key ? { key, dir: firstSort.value.dir === 'desc' ? 'asc' : 'desc' } : { key, dir: 'desc' };
}

function pickClass(cls) {
    classFilter.value = classFilter.value === cls ? '' : cls;
}

function specialCount(f) {

    return products.value.rows.filter((p) => {
        if (f === 'new') {
            return p.is_new;
        }
        if (f === 'idle') {
            return idleIds.value.has(p.product_id);
        }

        return p.abc && !p.xyz && !p.is_new;
    }).length;
}

function typicalBar(v) {
    const first = Number(cohorts.value.typical?.[0]?.avg) || 0;

    return first > 0 && v != null ? Math.min(100, (Number(v) / first) * 100) : 0;
}

function matrixCount(cls) {
    return products.value.matrix?.[cls]?.count || 0;
}

function classTitle(p) {
    const parts = [`${ABC_INFO[p.abc].title}: ${ABC_INFO[p.abc].hint}`];
    if (p.xyz) {
        parts.push(`Покупают ${XYZ_LABELS[p.xyz]} (${p.xyz_months} мес. наблюдений, из них без продаж: ${p.months_without_sales})`);
        parts.push(`Что делать: ${MATRIX[p.abc + p.xyz].todo}`);
    } else if (!p.is_new) {
        parts.push('Меньше 3 полных месяцев продаж — ровность не оценить');
    }

    return parts.join('\n');
}

function leaderDependent(g) {
    return g.without_leader != null && g.per_product > 0 && g.without_leader < g.per_product / 2;
}

function heatStyle(v) {
    if (v == null) {
        return { backgroundColor: '#fafafa' };
    }
    const a = Math.min(1, Number(v) / maxCohortValue.value);

    return { backgroundColor: `rgba(16, 185, 129, ${(0.08 + a * 0.45).toFixed(2)})`, color: '#064e3b' };
}

function weekdayTitle(counts) {
    return (counts || []).map((n, i) => `${WEEKDAYS[i]}: ${n}`).join(', ');
}

function formatCell(row, values) {
    const v = values?.[row.key];
    if (row.type === 'orders') {
        return `${values.orders ?? 0} / ${values.units ?? 0}`;
    }
    if (v == null) {
        return '—';
    }
    if (row.type === 'money') {
        return formatMoney(v);
    }
    if (row.type === 'pct') {
        return formatPct(v);
    }

    return String(v);
}

function deltaLabel(cur, prev, type) {
    const c = Number(cur);
    const p = Number(prev);
    if (!Number.isFinite(c) || !Number.isFinite(p) || cur == null || prev == null) {
        return '';
    }
    if (type === 'pct') {
        const d = Math.round((c - p) * 10) / 10;

        return `${d > 0 ? '+' : ''}${d} п.п.`;
    }
    if (p === 0) {
        return c === 0 ? '0%' : 'было 0';
    }
    const d = Math.round(((c - p) / p) * 1000) / 10;

    return `${d > 0 ? '+' : ''}${d}%`;
}

function deltaClass(cur, prev, lowerIsBetter) {
    const c = Number(cur);
    const p = Number(prev);
    if (cur == null || prev == null || c === p) {
        return 'text-gray-400';
    }

    return (c > p) !== Boolean(lowerIsBetter) ? 'text-emerald-600' : 'text-red-600';
}

function barWidth(value, max) {
    return `${Math.min(100, Math.max(0, Math.round((Number(value) / Math.max(1, max)) * 100)))}%`;
}

function formatMoney(v) {
    if (v == null || v === '') {
        return '—';
    }

    return new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'USD' }).format(Number(v));
}

function formatPct(v) {
    return v == null ? '—' : `${Number(v).toFixed(1)}%`;
}

function formatNum(v) {
    return v == null ? '—' : new Intl.NumberFormat('ru-RU', { maximumFractionDigits: 1 }).format(Number(v));
}

function ymd(s) {
    const [y, m, d] = String(s).split('-').map(Number);

    return new Date(y, (m || 1) - 1, d || 1);
}

function formatDate(s) {
    return s ? new Intl.DateTimeFormat('ru-RU', { day: '2-digit', month: '2-digit', year: 'numeric' }).format(ymd(s)) : '—';
}

function formatMonth(s) {
    const label = new Intl.DateTimeFormat('ru-RU', { month: 'long', year: 'numeric' }).format(ymd(`${s}-01`));

    return label.charAt(0).toUpperCase() + label.slice(1);
}

async function uploadCsv(event) {
    const files = [...(event.target.files || [])];
    event.target.value = '';
    if (!files.length) {
        return;
    }
    const form = new FormData();
    files.forEach((f) => form.append('files[]', f));
    uploading.value = true;
    try {
        const { data: res } = await api.post('/analytics/import', form, { headers: { 'Content-Type': 'multipart/form-data' }, timeout: 120000 });
        uploadResults.value = res.results || [];
        await load();
    } catch (e) {
        uploadResults.value = [{ file: '', ok: false, summary: e.response?.data?.message || 'Не удалось загрузить файлы.' }];
    } finally {
        uploading.value = false;
    }
}

let seq = 0;
async function load() {
    loading.value = true;
    error.value = '';
    const mine = ++seq;
    try {
        const params = { days: days.value };
        if (shopId.value) {
            params.shop_id = shopId.value;
        }
        const { data: res } = await api.get('/analytics', { params });
        if (mine !== seq) {
            return;
        }
        data.value = res;
        loaded.value = true;
    } catch (e) {
        if (mine === seq) {
            error.value = e.response?.data?.message || 'Не удалось загрузить аналитику.';
        }
    } finally {
        if (mine === seq) {
            loading.value = false;
        }
    }
}

onMounted(load);
</script>
