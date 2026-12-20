<template>
    <div class="space-y-5">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-brand-900">Статистика продаж Etsy</h1>
                <p class="mt-1 text-sm text-gray-500">Заказы из писем Etsy (transaction@etsy.com) по всем почтовым ящикам магазинов.</p>
            </div>
            <button
                type="button"
                class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 disabled:opacity-50"
                :disabled="loading || importing"
                @click="load"
            >
                Обновить
            </button>
        </div>

        <!-- Mail import -->
        <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-brand-900">Загрузка продаж из почты</h2>
                    <p class="mt-0.5 text-sm text-gray-500">
                        В базе заказов: {{ mail.orders_in_db ?? 0 }}.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        v-if="importing"
                        type="button"
                        class="inline-flex items-center justify-center rounded-xl border border-red-200 bg-white px-4 py-2.5 text-sm text-red-700 hover:bg-red-50 disabled:opacity-50"
                        :disabled="stopRequested"
                        @click="stopRequested = true"
                    >
                        {{ stopRequested ? 'Останавливаю…' : 'Стоп' }}
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center justify-center rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-600 disabled:opacity-50"
                        :disabled="loading || importing || !configuredAccounts.length || !mail.imap_extension"
                        @click="runImport"
                    >
                        {{ importing ? 'Загружаю…' : 'Загрузить продажи' }}
                    </button>
                </div>
            </div>

            <p v-if="mailHint" class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ mailHint }}</p>
            <p v-if="firstRunHint" class="mt-3 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
                Первая загрузка читает весь почтовый ящик и может занять много времени. Если её прервать, следующая продолжит с того места, где остановилась.
            </p>

            <div v-if="importing || progress.finished" class="mt-3 rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-700">
                <template v-if="importing">
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <span class="inline-block h-2 w-2 animate-pulse rounded-full bg-brand-600"></span>
                        <span>{{ progress.account }}:</span>
                        <span class="tabular-nums">обработано {{ progress.processed }} из {{ progress.total }} писем</span>
                        <span class="text-gray-500">· загружено за сеанс: {{ progress.imported }}</span>
                    </div>
                    <div v-if="progress.total" class="mt-2 h-1.5 overflow-hidden rounded bg-gray-200">
                        <div class="h-full bg-brand-600 transition-all" :style="{ width: barWidth(progress.processed, progress.total) }"></div>
                    </div>
                </template>
                <template v-else>
                    {{ progress.stopped ? 'Загрузка остановлена.' : 'Загрузка завершена.' }}
                    Новых заказов за сеанс: {{ progress.imported }}<template v-if="progress.skipped">, пропущено писем: {{ progress.skipped }}</template><template v-if="progress.failed">, ошибок: {{ progress.failed }}</template>.
                </template>
            </div>

            <p v-if="importError" class="mt-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ importError }}</p>

            <div v-if="mailAccounts.length" class="mt-4 grid gap-3 md:grid-cols-2">
                <div
                    v-for="acc in mailAccounts"
                    :key="acc.key"
                    class="rounded-xl border border-gray-200 p-3 text-sm"
                >
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="rounded-full border px-2 py-0.5 text-[11px] font-light"
                            :style="shopChipStyle(shopColor(acc.shop_id))"
                        >{{ acc.label }}</span>
                        <span v-if="acc.username" class="text-xs text-gray-500">{{ acc.username }}</span>
                        <span v-else class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-light text-amber-800">не настроен</span>
                    </div>
                    <div class="mt-2 space-y-0.5 text-gray-700">
                        <div class="tabular-nums">Обработано {{ acc.processed_total ?? 0 }} из {{ acc.mailbox_total ?? 0 }} писем</div>
                        <div class="tabular-nums">Заказов: {{ acc.orders ?? 0 }}</div>
                        <div class="text-xs text-gray-500">
                            Последний запуск: {{ acc.last_run_at ? formatDateTime(acc.last_run_at) : 'ещё не было' }}
                        </div>
                    </div>
                    <div class="mt-2 flex flex-wrap items-center gap-3 text-xs">
                        <button
                            v-if="acc.recent_errors && acc.recent_errors.length"
                            type="button"
                            class="text-red-600 hover:underline"
                            @click="toggleErrors(acc.key)"
                        >
                            Ошибки: {{ acc.recent_errors.length }} {{ openErrors[acc.key] ? '▴' : '▾' }}
                        </button>
                        <button
                            v-if="acc.configured"
                            type="button"
                            class="text-gray-500 hover:text-brand-700 hover:underline disabled:opacity-50"
                            :disabled="importing || rewinding === acc.key"
                            @click="rewind(acc)"
                        >
                            {{ rewinding === acc.key ? 'Сбрасываю…' : 'Перечитать ящик заново' }}
                        </button>
                    </div>
                    <ul
                        v-if="openErrors[acc.key] && acc.recent_errors && acc.recent_errors.length"
                        class="mt-2 max-h-48 space-y-1 overflow-y-auto rounded-lg bg-red-50 p-2 text-xs font-light text-red-800"
                    >
                        <li v-for="(err, i) in acc.recent_errors" :key="i" class="break-words">{{ err }}</li>
                    </ul>
                </div>
            </div>
        </section>

        <!-- Filters -->
        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-sm font-light transition"
                :class="!shopId ? 'border-brand-900 bg-brand-900 text-white' : 'border-gray-200 bg-white text-gray-500 hover:bg-gray-50'"
                :disabled="loading"
                @click="setShop('')"
            >
                Все магазины
            </button>
            <button
                v-for="shop in shops"
                :key="shop.id"
                type="button"
                class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-sm font-light transition"
                :class="shopId === String(shop.id) ? '' : 'border-gray-200 bg-white text-gray-500 hover:bg-gray-50'"
                :style="shopId === String(shop.id) ? shopChipStyle(shop.color) : null"
                :disabled="loading"
                @click="setShop(String(shop.id))"
            >
                {{ shop.name }}
            </button>

            <span class="mx-1 hidden h-6 w-px bg-gray-200 sm:inline-block"></span>

            <label class="inline-flex items-center gap-2 text-sm text-gray-600">
                <span class="whitespace-nowrap">Группировать</span>
                <select
                    v-model="periodMode"
                    class="rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 outline-none focus:border-brand-500"
                    @change="load"
                >
                    <option value="today">Сегодня</option>
                    <option value="yesterday">Вчера</option>
                    <option value="month">По месяцам</option>
                    <option value="all">За всё время</option>
                </select>
            </label>
            <div
                v-if="periodMode === 'month'"
                class="inline-flex items-center overflow-hidden rounded-xl border border-gray-200 bg-white"
            >
                <button
                    type="button"
                    class="px-3 py-2 text-sm text-gray-700 hover:bg-gray-50 disabled:opacity-40"
                    :disabled="loading"
                    aria-label="Предыдущий месяц"
                    @click="shiftMonth(-1)"
                >‹</button>
                <div class="min-w-[10.5rem] border-x border-gray-200 px-3 py-2 text-center text-sm text-gray-900 tabular-nums">
                    {{ monthLabel }}
                </div>
                <button
                    type="button"
                    class="px-3 py-2 text-sm text-gray-700 hover:bg-gray-50 disabled:opacity-40"
                    :disabled="loading || isCurrentMonth"
                    aria-label="Следующий месяц"
                    @click="shiftMonth(1)"
                >›</button>
            </div>
        </div>

        <p v-if="error" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ error }}</p>

        <div v-if="loading && !loaded" class="py-10 text-center text-sm text-gray-500">Загрузка…</div>

        <template v-else-if="loaded">
            <div class="space-y-5" :class="{ 'opacity-60': loading }">
                <!-- Summary -->
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                        <div class="text-xs text-gray-500">Заказы</div>
                        <div class="mt-1 text-xl text-brand-900 tabular-nums">{{ summary.orders || 0 }}</div>
                    </div>
                    <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                        <div class="text-xs text-gray-500">Выручка (как на Etsy)</div>
                        <div class="mt-1 text-xl text-brand-900 tabular-nums">{{ formatMoney(summary.revenue, summary.currency) }}</div>
                        <div class="mt-0.5 text-[11px] font-light text-gray-400">После скидок, без налога</div>
                    </div>
                    <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                        <div class="text-xs text-gray-500">Комиссии Etsy (оценка)</div>
                        <div class="mt-1 text-xl text-brand-900 tabular-nums">−{{ formatMoney(summary.fees?.total, summary.currency) }}</div>
                        <div class="mt-0.5 text-[11px] font-light leading-snug text-gray-400" :title="feeHint">
                            Транзакция {{ formatMoney(summary.fees?.transaction, summary.currency) }} · оплата {{ formatMoney(summary.fees?.processing, summary.currency) }} · продление {{ formatMoney(summary.fees?.listing, summary.currency) }} · НДС на сборы {{ formatMoney(summary.fees?.vat, summary.currency) }}
                        </div>
                    </div>
                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 shadow-sm">
                        <div class="text-xs text-emerald-800">Чистая прибыль (оценка)</div>
                        <div class="mt-1 text-xl text-emerald-900 tabular-nums">{{ formatMoney(summary.profit, summary.currency) }}</div>
                        <div class="mt-0.5 text-[11px] font-light text-emerald-700">Выручка − комиссии Etsy, без рекламы</div>
                    </div>

                    <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                        <div class="text-xs text-gray-500">Налог покупателей</div>
                        <div class="mt-1 text-xl text-brand-900 tabular-nums">{{ formatMoney(summary.tax_sum, summary.currency) }}</div>
                        <div class="mt-0.5 text-[11px] font-light text-gray-400">Etsy платит сам · с налогом {{ formatMoney(summary.gross_total, summary.currency) }}</div>
                    </div>
                    <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                        <div class="text-xs text-gray-500">Таймзона</div>
                        <div class="mt-1 text-sm text-brand-900">{{ summary.timezone || '—' }}</div>
                    </div>
                    <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                        <div class="text-xs text-gray-500">Период</div>
                        <div class="mt-1 text-sm text-brand-900">{{ periodLabel }}</div>
                    </div>

                    <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                        <div class="text-xs text-gray-500">Со скидкой</div>
                        <div class="mt-1 text-xl text-brand-900 tabular-nums">
                            {{ summary.discounted_orders ?? 0 }}
                            <span class="text-sm font-light text-gray-500">({{ formatPct(summary.discounted_orders_pct) }})</span>
                        </div>
                    </div>
                    <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                        <div class="text-xs text-gray-500">Ср. скидка (среди скидочных)</div>
                        <div class="mt-1 text-xl text-brand-900 tabular-nums">{{ formatPct(summary.avg_discount_pct) }}</div>
                        <div class="mt-0.5 text-[11px] font-light text-gray-400">Только заказы со скидкой</div>
                    </div>
                    <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                        <div class="text-xs text-gray-500">Discount Rate</div>
                        <div class="mt-1 text-xl text-brand-900 tabular-nums">{{ formatPct(summary.discount_rate) }}</div>
                        <div class="mt-0.5 text-[11px] font-light text-gray-400">Σ скидок / Σ цены без скидки</div>
                    </div>
                    <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                        <div class="text-xs text-gray-500">Сумма скидок</div>
                        <div class="mt-1 text-xl text-brand-900 tabular-nums">{{ formatMoney(summary.discount_sum, summary.currency) }}</div>
                        <div class="mt-0.5 text-[11px] font-light text-gray-400">Без скидки: {{ formatMoney(summary.original_sum, summary.currency) }}</div>
                    </div>

                    <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                        <div class="text-xs text-gray-500">Покупателей</div>
                        <div class="mt-1 text-xl text-brand-900 tabular-nums">{{ summary.buyers ?? 0 }}</div>
                    </div>
                    <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                        <div class="text-xs text-gray-500">Повторных</div>
                        <div class="mt-1 text-xl text-brand-900 tabular-nums">{{ summary.repeat_buyers ?? 0 }}</div>
                        <div class="mt-0.5 text-[11px] font-light text-gray-400">Их заказов: {{ summary.repeat_orders ?? 0 }}</div>
                    </div>
                </div>

                <p
                    v-if="summary.orders_with_pricing != null && summary.orders_with_pricing < (summary.orders || 0)"
                    class="text-xs text-amber-700"
                >
                    Цены/скидки известны для {{ summary.orders_with_pricing }} из {{ summary.orders }} заказов.
                </p>

                <!-- Payouts -->
                <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                    <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                        <h3 class="text-sm font-semibold text-brand-900">Выплаты Etsy по неделям</h3>
                        <span class="text-xs font-light text-gray-400">Последние 52 недели · не зависит от выбранного периода</span>
                    </div>
                    <p class="mb-3 mt-0.5 text-xs text-gray-500">Деньги, которые Etsy перевела на Payoneer, — уже после всех комиссий, рекламы и возвратов.</p>

                    <div v-if="!payouts.all_time_count" class="py-6 text-center text-sm text-gray-500">
                        Выплат пока нет. Они загружаются вместе с продажами из писем «Ваши денежные средства … уже в пути!».
                    </div>
                    <template v-else>
                        <div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <div class="rounded-xl border border-gray-100 p-3">
                                <div class="text-xs text-gray-500">За 52 недели</div>
                                <div class="mt-1 text-xl text-brand-900 tabular-nums">{{ formatMoney(payouts.year_total, payouts.currency) }}</div>
                            </div>
                            <div class="rounded-xl border border-gray-100 p-3">
                                <div class="text-xs text-gray-500">В среднем в неделю</div>
                                <div class="mt-1 text-xl text-brand-900 tabular-nums">{{ formatMoney(payouts.avg_week, payouts.currency) }}</div>
                                <div class="mt-0.5 text-[11px] font-light text-gray-400">За {{ payouts.active_weeks }} нед. с первой выплаты</div>
                            </div>
                            <div class="rounded-xl border border-gray-100 p-3">
                                <div class="text-xs text-gray-500">Последние 4 недели</div>
                                <div class="mt-1 text-xl text-brand-900 tabular-nums">{{ formatMoney(payouts.last_4_weeks, payouts.currency) }}</div>
                            </div>
                            <div class="rounded-xl border border-gray-100 p-3">
                                <div class="text-xs text-gray-500">Последняя выплата</div>
                                <div class="mt-1 text-xl text-brand-900 tabular-nums">{{ payouts.last ? formatMoney(payouts.last.amount, payouts.currency) : '—' }}</div>
                                <div v-if="payouts.last" class="mt-0.5 text-[11px] font-light text-gray-400">{{ formatYmd(payouts.last.date) }}</div>
                            </div>
                        </div>

                        <div v-if="payoutShops.length > 1" class="mb-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-600">
                            <span v-for="shop in payoutShops" :key="'leg-' + shop.id" class="inline-flex items-center gap-1.5">
                                <span class="inline-block h-2.5 w-2.5 rounded-sm" :style="{ backgroundColor: shop.color }"></span>
                                {{ shop.name }}
                            </span>
                        </div>

                        <div class="flex h-48 items-end gap-px border-b border-gray-200 sm:gap-0.5">
                            <div
                                v-for="week in payouts.weeks"
                                :key="'pw-' + week.week"
                                class="group relative flex h-full min-w-0 flex-1 flex-col items-center justify-end"
                                :title="payoutWeekTitle(week)"
                            >
                                <div
                                    class="flex w-full max-w-[18px] flex-col-reverse overflow-hidden rounded-t opacity-85 group-hover:opacity-100"
                                    :style="{ height: payoutBarHeight(week.total) }"
                                >
                                    <div
                                        v-for="seg in payoutSegments(week)"
                                        :key="seg.id"
                                        :style="{ height: seg.pct + '%', backgroundColor: seg.color }"
                                    ></div>
                                </div>
                            </div>
                        </div>
                        <div class="mt-1 flex gap-px sm:gap-0.5">
                            <div
                                v-for="week in payouts.weeks"
                                :key="'pl-' + week.week"
                                class="relative h-4 min-w-0 flex-1"
                            >
                                <span
                                    v-if="isMonthStart(week)"
                                    class="absolute left-0 whitespace-nowrap text-[10px] leading-none text-gray-400"
                                >{{ shortMonth(week.week_end) }}</span>
                            </div>
                        </div>
                        <p class="mt-2 text-[11px] font-light text-gray-400">
                            Всего с {{ formatYmd(payouts.first_date) }}: {{ payouts.all_time_count }} выплат на {{ formatMoney(payouts.all_time_total, payouts.currency) }}.
                        </p>
                    </template>
                </section>

                <!-- By day -->
                <section v-if="!singleDay" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                    <h3 class="text-sm font-semibold text-brand-900">{{ byDayTitle }}</h3>
                    <p class="mb-3 mt-0.5 text-xs text-gray-500">Сравнение начала и конца месяца — зелёный 1–10, синий 11–20, фиолетовый 21–31</p>

                    <div class="mb-4 grid grid-cols-3 gap-3">
                        <div
                            v-for="phase in byMonthPhase"
                            :key="phase.key"
                            class="rounded-xl border border-gray-100 p-3"
                        >
                            <div class="text-xs text-gray-500">
                                {{ PHASE_LABELS[phase.key] || phase.key }}
                                <span class="text-gray-400">({{ phase.label_days }})</span>
                            </div>
                            <div class="mt-1 text-xl text-brand-900 tabular-nums">{{ phase.orders || 0 }}</div>
                            <div class="mt-0.5 text-[11px] font-light text-gray-400">
                                {{ formatMoney(phase.revenue, summary.currency) }}
                                <span v-if="phaseOrdersShare(phase)" class="ml-1">· {{ phaseOrdersShare(phase) }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4 rounded-xl border border-gray-100 p-4">
                        <div class="mb-3 text-xs text-gray-500">Среднее число заказов в день</div>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <div>
                                <div class="text-[11px] text-gray-400">За весь период</div>
                                <div class="mt-0.5 text-xl text-brand-900 tabular-nums">{{ formatAvg(avgOrdersPerDay.overall) }}</div>
                                <div class="mt-0.5 text-[11px] font-light text-gray-400">{{ avgOrdersPerDay.days }} дн.</div>
                            </div>
                            <div v-for="phase in avgOrdersPerDay.phases" :key="'avg-' + phase.key">
                                <div class="text-[11px] text-gray-400">{{ PHASE_LABELS[phase.key] }}</div>
                                <div class="mt-0.5 text-xl text-brand-900 tabular-nums">{{ formatAvg(phase.avg) }}</div>
                                <div class="mt-0.5 text-[11px] font-light text-gray-400">{{ phase.days }} дн.</div>
                            </div>
                        </div>
                    </div>

                    <div
                        v-if="byDay.length"
                        class="flex h-44 items-end gap-px overflow-x-auto border-b border-gray-200 sm:gap-0.5"
                    >
                        <div
                            v-for="row in byDay"
                            :key="'day-' + (row.date || row.day)"
                            class="group relative flex h-full min-w-[8px] flex-1 flex-col items-center justify-end sm:min-w-0"
                            :title="dayBarTitle(row)"
                        >
                            <span class="mb-0.5 text-[9px] text-gray-500 tabular-nums opacity-0 group-hover:opacity-100 sm:opacity-100">{{ row.orders || '' }}</span>
                            <div
                                class="mx-auto w-full max-w-[18px] rounded-t transition-colors"
                                :class="dayBarClass(row.day)"
                                :style="{ height: dayBarHeight(row.orders) }"
                            ></div>
                            <span
                                class="mt-1 text-[9px] leading-none text-gray-400 tabular-nums"
                                :class="row.day % 5 === 0 || row.day === 1 ? 'opacity-100' : 'opacity-0 sm:opacity-40'"
                            >{{ row.day }}</span>
                        </div>
                    </div>
                    <div v-else class="py-6 text-center text-sm text-gray-500">{{ EMPTY_TEXT }}</div>
                </section>

                <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                    <!-- By hour -->
                    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                        <h3 class="mb-2 text-sm font-semibold text-brand-900">Продажи по часам</h3>
                        <div class="space-y-0.5">
                            <div v-for="row in byHour" :key="'h-' + row.hour" class="flex items-center gap-2 text-xs">
                                <span class="w-10 text-gray-500 tabular-nums">{{ pad2(row.hour) }}:00</span>
                                <div class="h-2.5 flex-1 overflow-hidden rounded bg-gray-100">
                                    <div class="h-full bg-blue-500/80" :style="{ width: barWidth(row.orders, maxHourOrders) }"></div>
                                </div>
                                <span class="w-28 text-right text-gray-700 tabular-nums">{{ row.orders }} / {{ formatMoney(row.revenue, summary.currency) }}</span>
                            </div>
                        </div>
                    </section>

                    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                        <!-- Time of day -->
                        <h3 class="mb-2 text-sm font-semibold text-brand-900">Время суток</h3>
                        <div class="space-y-2">
                            <div v-for="row in byTimeOfDay" :key="row.key" class="flex items-center gap-2 text-sm">
                                <span class="w-28 text-gray-600">{{ TOD_LABELS[row.key] || row.key }}</span>
                                <div class="h-4 flex-1 overflow-hidden rounded bg-gray-100">
                                    <div class="h-full bg-emerald-500/80" :style="{ width: barWidth(row.orders, maxTodOrders) }"></div>
                                </div>
                                <span class="w-28 text-right text-xs text-gray-700 tabular-nums">{{ row.orders }} / {{ formatMoney(row.revenue, summary.currency) }}</span>
                            </div>
                        </div>

                        <!-- Weekday -->
                        <h3 class="mb-2 mt-6 text-sm font-semibold text-brand-900">День недели</h3>
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-xs">
                                <thead>
                                    <tr class="border-b text-left text-gray-500">
                                        <th class="py-1.5 pr-2 font-normal">День</th>
                                        <th class="py-1.5 pr-2 text-right font-normal">Заказы</th>
                                        <th class="py-1.5 pr-2 text-right font-normal">Полная цена</th>
                                        <th class="py-1.5 pr-2 text-right font-normal">Со скидкой</th>
                                        <th class="py-1.5 pr-2 text-right font-normal">%</th>
                                        <th class="py-1.5 pr-2 text-right font-normal">Ср. скидка</th>
                                        <th class="py-1.5 text-right font-normal">Disc. rate</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="row in byWeekday" :key="'d-' + row.weekday" class="border-b border-gray-50">
                                        <td class="py-1.5 pr-2 text-gray-700">{{ WEEKDAYS[row.weekday] || '' }}</td>
                                        <td class="py-1.5 pr-2 text-right tabular-nums">{{ row.orders }}</td>
                                        <td class="py-1.5 pr-2 text-right tabular-nums">{{ row.full_price_orders ?? '—' }}</td>
                                        <td class="py-1.5 pr-2 text-right tabular-nums">{{ row.discounted_orders ?? '—' }}</td>
                                        <td class="py-1.5 pr-2 text-right tabular-nums">{{ formatPct(row.discounted_orders_pct) }}</td>
                                        <td class="py-1.5 pr-2 text-right tabular-nums">{{ formatPct(row.avg_discount_pct) }}</td>
                                        <td class="py-1.5 text-right tabular-nums">{{ formatPct(row.discount_rate) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>

                <!-- Top products -->
                <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                    <h3 class="mb-2 text-sm font-semibold text-brand-900">Топ товаров</h3>
                    <div v-if="!topProducts.length" class="py-6 text-center text-sm text-gray-500">{{ EMPTY_TEXT }}</div>
                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b text-left text-xs text-gray-500">
                                    <th class="py-2 pr-3 font-normal">Товар</th>
                                    <th class="py-2 pr-3 text-right font-normal">
                                        <button type="button" class="inline-flex items-center gap-1 hover:text-gray-800" @click="toggleProductSort('units')">
                                            Шт.
                                            <span class="text-[10px] tabular-nums">{{ productSortMark('units') }}</span>
                                        </button>
                                    </th>
                                    <th class="py-2 text-right font-normal">
                                        <button type="button" class="inline-flex items-center gap-1 hover:text-gray-800" @click="toggleProductSort('revenue')">
                                            Выручка
                                            <span class="text-[10px] tabular-nums">{{ productSortMark('revenue') }}</span>
                                        </button>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(p, idx) in sortedTopProducts" :key="idx" class="border-b border-gray-50">
                                    <td class="py-2 pr-3 text-gray-900">
                                        <div class="flex flex-wrap items-baseline gap-x-2">
                                            <RouterLink
                                                v-if="p.product_id"
                                                :to="productEditUrl(p.product_id)"
                                                class="font-light text-brand-900 hover:underline"
                                            >{{ p.product_name }}</RouterLink>
                                            <span v-else class="font-light">{{ p.product_name }}</span>
                                            <a
                                                v-if="p.site_url"
                                                :href="p.site_url"
                                                target="_blank"
                                                rel="noopener"
                                                class="text-[11px] font-light text-gray-500 hover:text-brand-700"
                                            >на сайте ↗</a>
                                        </div>
                                        <div v-if="p.etsy_listing_id" class="mt-0.5 font-mono text-[11px] text-gray-400">#{{ p.etsy_listing_id }}</div>
                                        <div
                                            v-if="p.name_variants && p.name_variants.length > 1"
                                            class="mt-0.5 text-[11px] font-light text-amber-700"
                                            :title="p.name_variants.join('\n')"
                                        >
                                            Склеены {{ p.name_variants.length }} варианта названия
                                        </div>
                                    </td>
                                    <td class="py-2 pr-3 text-right text-gray-700 tabular-nums">{{ p.units }}</td>
                                    <td class="py-2 text-right text-gray-700 tabular-nums">{{ formatMoney(p.revenue, summary.currency) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Promo codes -->
                <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                    <h3 class="mb-2 text-sm font-semibold text-brand-900">Промокоды</h3>
                    <div v-if="!byPromoCode.length" class="py-6 text-center text-sm text-gray-500">{{ EMPTY_TEXT }}</div>
                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b text-left text-xs text-gray-500">
                                    <th class="py-2 pr-3 font-normal">Промокод</th>
                                    <th class="py-2 pr-3 text-right font-normal">Шт.</th>
                                    <th class="py-2 text-right font-normal">Скидка %</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(row, idx) in byPromoCode" :key="'promo-' + idx" class="border-b border-gray-50">
                                    <td class="py-2 pr-3 text-gray-900">
                                        <span v-if="row.promo_code" class="font-mono text-xs">{{ row.promo_code }}</span>
                                        <span v-else class="font-light text-gray-500">Без промокода</span>
                                    </td>
                                    <td class="py-2 pr-3 text-right text-gray-700 tabular-nums">{{ row.units }}</td>
                                    <td class="py-2 text-right text-gray-700 tabular-nums">{{ formatPct(row.avg_discount_pct) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Buyers -->
                <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                    <h3 class="mb-2 text-sm font-semibold text-brand-900">Покупатели</h3>
                    <div v-if="!topBuyers.length" class="py-6 text-center text-sm text-gray-500">{{ EMPTY_TEXT }}</div>
                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b text-left text-xs text-gray-500">
                                    <th class="py-2 pr-3 font-normal">Email</th>
                                    <th class="py-2 pr-3 font-normal">Etsy</th>
                                    <th class="py-2 pr-3 text-right font-normal">Заказы</th>
                                    <th class="py-2 pr-3 text-right font-normal">Выручка</th>
                                    <th class="py-2 text-right font-normal">Последний заказ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(b, idx) in topBuyers" :key="'buyer-' + idx" class="border-b border-gray-50">
                                    <td class="py-2 pr-3 text-gray-900">
                                        <div v-if="b.email" class="flex items-center gap-1.5">
                                            <span class="font-light break-all">{{ b.email }}</span>
                                            <button
                                                type="button"
                                                class="shrink-0 rounded-md px-1 text-xs hover:bg-gray-100"
                                                :class="copiedKey === 'buyer-' + idx ? 'text-emerald-600' : 'text-gray-400'"
                                                title="Скопировать email"
                                                @click="copy(b.email, 'buyer-' + idx)"
                                            ><UiIcon :name="copiedKey === 'buyer-' + idx ? 'check' : 'copy'" size="h-3.5 w-3.5" /></button>
                                        </div>
                                        <span v-else class="text-gray-400">—</span>
                                    </td>
                                    <td class="py-2 pr-3 font-light text-gray-700">{{ b.username || '—' }}</td>
                                    <td class="py-2 pr-3 text-right text-gray-700 tabular-nums">{{ b.orders }}</td>
                                    <td class="py-2 pr-3 text-right text-gray-700 tabular-nums">{{ formatMoney(b.revenue, summary.currency) }}</td>
                                    <td class="py-2 text-right text-gray-500 tabular-nums">{{ b.last_order_at ? formatDate(b.last_order_at) : '—' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Recent orders -->
                <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
                    <h3 class="mb-2 text-sm font-semibold text-brand-900">
                        Последние заказы
                        <span v-if="recentOrders.length" class="text-xs font-light text-gray-400">({{ recentOrders.length }})</span>
                    </h3>
                    <div v-if="!recentOrders.length" class="py-6 text-center text-sm text-gray-500">{{ EMPTY_TEXT }}</div>
                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b text-left text-xs text-gray-500">
                                    <th class="py-2 pr-3 font-normal">Дата</th>
                                    <th class="py-2 pr-3 font-normal">Магазин</th>
                                    <th class="py-2 pr-3 font-normal">Товары</th>
                                    <th class="py-2 pr-3 text-right font-normal">Сумма</th>
                                    <th class="py-2 pr-3 text-right font-normal">Скидка</th>
                                    <th class="py-2 font-normal">Покупатель</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="o in recentOrders" :key="o.id" class="border-b border-gray-50 align-top">
                                    <td class="whitespace-nowrap py-2 pr-3 text-gray-700 tabular-nums">
                                        {{ o.ordered_at ? formatDateTime(o.ordered_at) : '—' }}
                                        <div v-if="o.etsy_order_id" class="font-mono text-[11px] text-gray-400">#{{ o.etsy_order_id }}</div>
                                    </td>
                                    <td class="py-2 pr-3">
                                        <span
                                            v-if="o.shop"
                                            class="whitespace-nowrap rounded-full border px-2 py-0.5 text-[11px] font-light"
                                            :style="shopChipStyle(o.shop.color)"
                                        >{{ o.shop.name }}</span>
                                        <span v-else class="text-gray-400">—</span>
                                    </td>
                                    <td class="py-2 pr-3 text-gray-900">
                                        <div v-for="(item, i) in o.items" :key="i" class="font-light leading-snug">
                                            <RouterLink
                                                v-if="item.product_id"
                                                :to="productEditUrl(item.product_id)"
                                                class="text-brand-900 hover:underline"
                                            >{{ item.product_name }}</RouterLink>
                                            <span v-else>{{ item.product_name }}</span>
                                            <span v-if="item.quantity > 1" class="text-gray-500"> × {{ item.quantity }}</span>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap py-2 pr-3 text-right text-gray-700 tabular-nums">
                                        {{ o.order_total != null ? formatMoney(o.order_total, o.currency || summary.currency) : '—' }}
                                    </td>
                                    <td class="whitespace-nowrap py-2 pr-3 text-right text-gray-700 tabular-nums">
                                        <template v-if="o.discount_amount > 0">
                                            −{{ formatMoney(o.discount_amount, o.currency || summary.currency) }}
                                            <span v-if="orderDiscountPct(o)" class="text-xs text-gray-400">({{ orderDiscountPct(o) }})</span>
                                        </template>
                                        <span v-else class="text-gray-400">—</span>
                                        <div v-if="o.discount_code" class="font-mono text-[11px] text-gray-500">{{ o.discount_code }}</div>
                                    </td>
                                    <td class="py-2 text-gray-700">
                                        <div v-if="o.buyer_email" class="font-light break-all">{{ o.buyer_email }}</div>
                                        <div v-if="o.buyer_username" class="text-xs font-light text-gray-500">{{ o.buyer_username }}</div>
                                        <span v-if="!o.buyer_email && !o.buyer_username" class="text-gray-400">—</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </template>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import api from '../api';
import { copyText, shopChipStyle } from '../utils/catalog';
import UiIcon from '../components/UiIcon.vue';

const EMPTY_TEXT = 'Пока нет продаж. Нажмите «Загрузить продажи», чтобы подтянуть заказы из почты.';
const PHASE_LABELS = { start: 'Начало месяца', middle: 'Середина', end: 'Конец месяца' };
const TOD_LABELS = { night: 'Ночь (0–5)', morning: 'Утро (6–11)', afternoon: 'День (12–17)', evening: 'Вечер (18–23)' };
const WEEKDAYS = ['Воскресенье', 'Понедельник', 'Вторник', 'Среда', 'Четверг', 'Пятница', 'Суббота'];
const IMPORT_TIMEOUT_MS = 180000;

function pad2(n) {
    return String(n).padStart(2, '0');
}

function currentMonthCursor() {
    const now = new Date();

    return { year: now.getFullYear(), month: now.getMonth() }; // month 0–11
}

function daysInMonth(year, month) {
    return new Date(year, month + 1, 0).getDate();
}

const cursor = currentMonthCursor();

const loading = ref(false);
const loaded = ref(false);
const error = ref('');
const shopId = ref('');
const viewYear = ref(cursor.year);
const viewMonth = ref(cursor.month);
const periodMode = ref('month'); // today | yesterday | month | all
const singleDay = computed(() => periodMode.value === 'today' || periodMode.value === 'yesterday');

const shops = ref([]);
const mail = ref({ imap_extension: true, orders_in_db: 0, accounts: [] });
const summary = ref({});
const byHour = ref([]);
const byDay = ref([]);
const byDayMode = ref('date');
const byMonthPhase = ref([]);
const byTimeOfDay = ref([]);
const byWeekday = ref([]);
const topProducts = ref([]);
const byPromoCode = ref([]);
const topBuyers = ref([]);
const recentOrders = ref([]);
const payouts = ref({ weeks: [] });

const productSortKey = ref('revenue');
const productSortDir = ref('desc');
const copiedKey = ref('');
const openErrors = ref({});

const importing = ref(false);
const stopRequested = ref(false);
const importError = ref('');
const rewinding = ref(null);
const progress = ref({ account: '', processed: 0, total: 0, imported: 0, skipped: 0, failed: 0, finished: false, stopped: false });

let unmounted = false;
let loadSeq = 0;

const mailAccounts = computed(() => (Array.isArray(mail.value?.accounts) ? mail.value.accounts : []));
const configuredAccounts = computed(() => mailAccounts.value.filter((acc) => acc.configured));

const mailHint = computed(() => {
    if (!loaded.value) {
        return '';
    }
    if (!mail.value?.imap_extension) {
        return 'Выключено PHP-расширение imap. В php.ini включите extension=imap и перезапустите PHP.';
    }
    if (!configuredAccounts.value.length) {
        return 'Почта не настроена: укажите логин и пароль почтовых ящиков в .env (для Gmail — пароль приложения).';
    }

    return '';
});

const firstRunHint = computed(() => loaded.value
    && configuredAccounts.value.length > 0
    && !mailAccounts.value.some((acc) => acc.started)
    && !Number(mail.value?.orders_in_db));

const from = computed(() => `${viewYear.value}-${pad2(viewMonth.value + 1)}-01`);
const to = computed(() => `${viewYear.value}-${pad2(viewMonth.value + 1)}-${pad2(daysInMonth(viewYear.value, viewMonth.value))}`);

const isCurrentMonth = computed(() => {
    const cur = currentMonthCursor();

    return viewYear.value === cur.year && viewMonth.value === cur.month;
});

const monthLabel = computed(() => {
    const d = new Date(viewYear.value, viewMonth.value, 1);
    try {
        const label = new Intl.DateTimeFormat('ru-RU', { month: 'long', year: 'numeric' }).format(d);

        return label.charAt(0).toUpperCase() + label.slice(1);
    } catch {
        return `${pad2(viewMonth.value + 1)}.${viewYear.value}`;
    }
});

const periodLabel = computed(() => {
    if (periodMode.value === 'all') {
        return 'За всё время';
    }
    if (singleDay.value) {
        const s = summary.value || {};
        const word = periodMode.value === 'today' ? 'Сегодня' : 'Вчера';

        // Only a one-day period gets a date; while switching, the previous period's data is still loaded.
        return s.from && s.from === s.to ? `${word}, ${formatDayLabel(s.from)}` : word;
    }

    return monthLabel.value;
});

function formatDayLabel(ymd) {
    const [y, m, d] = String(ymd).split('-').map(Number);
    try {
        return new Intl.DateTimeFormat('ru-RU', { day: 'numeric', month: 'long' }).format(new Date(y, m - 1, d));
    } catch {
        return ymd;
    }
}

const feeHint = computed(() => {
    const r = summary.value?.fee_rates;
    if (!r) {
        return '';
    }

    return `Оценка по ставкам: транзакция ${r.transaction_pct}% от цены без налога; обработка платежа ${r.processing_pct}% от суммы с налогом + ${r.processing_fixed} за заказ; продление объявления ${r.listing} за каждый проданный товар; НДС ${r.vat_on_fees_pct}% на эти сборы. Ставки подобраны по отчётам Etsy за 2026 год. Реклама Etsy (Ads, Offsite Ads) и конвертация валют не учтены. Ставки меняются в .env: ETSY_FEE_*.`;
});

const byDayTitle = computed(() => (byDayMode.value === 'day_of_month'
    ? 'Заказы по числу месяца (за всё время)'
    : 'Заказы по дням'));

const maxHourOrders = computed(() => Math.max(1, ...byHour.value.map((r) => Number(r.orders) || 0)));
const maxDayOrders = computed(() => Math.max(1, ...byDay.value.map((r) => Number(r.orders) || 0)));
const maxTodOrders = computed(() => Math.max(1, ...byTimeOfDay.value.map((r) => Number(r.orders) || 0)));
const phaseOrdersTotal = computed(() => byMonthPhase.value.reduce((sum, p) => sum + (Number(p.orders) || 0), 0));

const avgOrdersPerDay = computed(() => {
    const days = byDay.value || [];
    const totalOrders = days.reduce((sum, r) => sum + (Number(r.orders) || 0), 0);
    const dayCount = days.length;
    const ranges = [
        { key: 'start', min: 1, max: 10 },
        { key: 'middle', min: 11, max: 20 },
        { key: 'end', min: 21, max: 31 },
    ];
    const phases = ranges.map(({ key, min, max }) => {
        const slice = days.filter((r) => {
            const d = Number(r.day) || 0;

            return d >= min && d <= max;
        });
        const orders = slice.reduce((sum, r) => sum + (Number(r.orders) || 0), 0);
        const n = slice.length;

        return { key, days: n, avg: n > 0 ? orders / n : 0 };
    });

    return { days: dayCount, overall: dayCount > 0 ? totalOrders / dayCount : 0, phases };
});

const sortedTopProducts = computed(() => {
    const key = productSortKey.value;
    const dir = productSortDir.value === 'asc' ? 1 : -1;

    return [...topProducts.value].sort((a, b) => {
        const av = Number(a?.[key] ?? 0);
        const bv = Number(b?.[key] ?? 0);
        if (av === bv) {
            return String(a.product_name || '').localeCompare(String(b.product_name || ''));
        }

        return av < bv ? -dir : dir;
    });
});

function productEditUrl(id) {
    return `/catalog/${id}/edit`;
}

function shopColor(id) {
    return shops.value.find((shop) => shop.id === id)?.color || null;
}

function setShop(id) {
    if (shopId.value === id) {
        return;
    }
    shopId.value = id;
    load();
}

function shiftMonth(delta) {
    if (periodMode.value !== 'month' || (delta > 0 && isCurrentMonth.value)) {
        return;
    }
    let y = viewYear.value;
    let m = viewMonth.value + delta;
    while (m < 0) {
        m += 12;
        y -= 1;
    }
    while (m > 11) {
        m -= 12;
        y += 1;
    }
    const cur = currentMonthCursor();
    if (y > cur.year || (y === cur.year && m > cur.month)) {
        y = cur.year;
        m = cur.month;
    }
    viewYear.value = y;
    viewMonth.value = m;
    load();
}

function barWidth(value, max) {
    const pct = Math.round((Number(value) / Math.max(1, max)) * 100);

    return `${Math.min(100, Math.max(0, pct))}%`;
}

function dayBarHeight(value) {
    const pct = Math.round((Number(value) / maxDayOrders.value) * 100);
    const h = Math.min(100, Math.max(0, pct));

    return h === 0 && Number(value) === 0 ? '2px' : `${Math.max(h, Number(value) > 0 ? 4 : 0)}%`;
}

function dayBarClass(day) {
    if (day <= 10) {
        return 'bg-emerald-500/80 group-hover:bg-emerald-600';
    }
    if (day <= 20) {
        return 'bg-blue-500/80 group-hover:bg-blue-600';
    }

    return 'bg-violet-500/80 group-hover:bg-violet-600';
}

function dayBarTitle(row) {
    const money = formatMoney(row.revenue, summary.value.currency);

    return row.date ? `${row.date}: ${row.orders} · ${money}` : `День ${row.day}: ${row.orders} · ${money}`;
}

function phaseOrdersShare(phase) {
    const total = phaseOrdersTotal.value;
    if (!total) {
        return '';
    }

    return `${Math.round((Number(phase.orders) / total) * 1000) / 10}%`;
}

const PAYOUT_FALLBACK_COLORS = ['#6d5a8e', '#4f9d8f', '#c98a4b', '#5b7fb8'];

const payoutShops = computed(() => {
    const ids = new Set();
    (payouts.value.weeks || []).forEach((w) => Object.keys(w.by_shop || {}).forEach((id) => ids.add(id)));

    return [...ids].sort().map((id, i) => {
        const shop = shops.value.find((s) => String(s.id) === id);

        return { id, name: shop?.name || 'Без магазина', color: barColor(shop?.color) || PAYOUT_FALLBACK_COLORS[i % PAYOUT_FALLBACK_COLORS.length] };
    });
});

/** Shop colours are pale chip backgrounds; bars keep the hue with enough saturation and depth to read. */
function barColor(hex) {
    const m = /^#?([0-9a-f]{6})$/i.exec(String(hex || '').trim());
    if (!m) {
        return null;
    }
    const n = parseInt(m[1], 16);
    const [r, g, b] = [(n >> 16) & 255, (n >> 8) & 255, n & 255].map((v) => v / 255);
    const max = Math.max(r, g, b);
    const min = Math.min(r, g, b);
    let h = 0;
    if (max !== min) {
        const d = max - min;
        h = max === r ? ((g - b) / d) % 6 : max === g ? (b - r) / d + 2 : (r - g) / d + 4;
        h = Math.round(h * 60 + 360) % 360;
    }

    return `hsl(${h} 42% 56%)`;
}

const maxPayoutWeek = computed(() => Math.max(1, ...(payouts.value.weeks || []).map((w) => Number(w.total) || 0)));

function payoutBarHeight(total) {
    const n = Number(total) || 0;
    if (n <= 0) {
        return '0px';
    }

    return `${Math.max(2, Math.round((n / maxPayoutWeek.value) * 100))}%`;
}

function payoutSegments(week) {
    const total = Number(week.total) || 0;
    if (total <= 0) {
        return [];
    }

    return payoutShops.value
        .filter((shop) => Number(week.by_shop?.[shop.id]) > 0)
        .map((shop) => ({ id: shop.id, color: shop.color, pct: (Number(week.by_shop[shop.id]) / total) * 100 }));
}

function payoutWeekTitle(week) {
    const head = `${formatYmd(week.week)} – ${formatYmd(week.week_end)}: ${formatMoney(week.total, payouts.value.currency)}`;
    const parts = payoutShops.value
        .filter((shop) => Number(week.by_shop?.[shop.id]) > 0)
        .map((shop) => `${shop.name}: ${formatMoney(week.by_shop[shop.id], payouts.value.currency)}`);

    return parts.length > 1 ? `${head}\n${parts.join('\n')}` : head;
}

function ymdToDate(ymd) {
    const [y, m, d] = String(ymd).split('-').map(Number);

    return new Date(y, m - 1, d);
}

function formatYmd(ymd) {
    return ymd ? new Intl.DateTimeFormat('ru-RU', { day: '2-digit', month: '2-digit', year: 'numeric' }).format(ymdToDate(ymd)) : '—';
}

/** The week that contains the 1st of a month gets that month's label. */
function isMonthStart(week) {
    return ymdToDate(week.week_end).getDate() <= 7;
}

function shortMonth(ymd) {
    const label = new Intl.DateTimeFormat('ru-RU', { month: 'short' }).format(ymdToDate(ymd)).replace('.', '');

    return label.charAt(0).toUpperCase() + label.slice(1);
}

function orderDiscountPct(order) {
    const original = Number(order.original_total);
    const discount = Number(order.discount_amount);
    if (!(original > 0) || !(discount > 0)) {
        return '';
    }

    return formatPct((discount / original) * 100);
}

function formatMoney(amount, currency) {
    const n = Number(amount || 0);
    const cur = currency || 'USD';
    try {
        return new Intl.NumberFormat('ru-RU', { style: 'currency', currency: cur }).format(n);
    } catch {
        return `${n.toFixed(2)} ${cur}`;
    }
}

function formatPct(value) {
    if (value == null || value === '') {
        return '—';
    }
    const n = Number(value);

    return Number.isNaN(n) ? '—' : `${n.toFixed(1)}%`;
}

function formatAvg(value) {
    const n = Number(value);

    return Number.isFinite(n) ? n.toFixed(n >= 10 ? 1 : 2) : '—';
}

function formatInTz(iso, options) {
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) {
        return String(iso);
    }
    const tz = summary.value?.timezone;
    try {
        return new Intl.DateTimeFormat('ru-RU', tz ? { ...options, timeZone: tz } : options).format(d);
    } catch {
        return new Intl.DateTimeFormat('ru-RU', options).format(d);
    }
}

function formatDateTime(iso) {
    return formatInTz(iso, { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}

function formatDate(iso) {
    return formatInTz(iso, { day: '2-digit', month: '2-digit', year: 'numeric' });
}

function toggleProductSort(key) {
    if (productSortKey.value === key) {
        productSortDir.value = productSortDir.value === 'desc' ? 'asc' : 'desc';
    } else {
        productSortKey.value = key;
        productSortDir.value = 'desc';
    }
}

function productSortMark(key) {
    if (productSortKey.value !== key) {
        return '';
    }

    return productSortDir.value === 'asc' ? '↑' : '↓';
}

function toggleErrors(key) {
    openErrors.value = { ...openErrors.value, [key]: !openErrors.value[key] };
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

async function load() {
    loading.value = true;
    error.value = '';
    const seq = ++loadSeq;

    try {
        const params = {};
        if (shopId.value) {
            params.shop_id = shopId.value;
        }
        if (periodMode.value === 'all') {
            params.all_time = 1;
        } else if (periodMode.value === 'today') {
            params.today = 1;
        } else if (periodMode.value === 'yesterday') {
            params.yesterday = 1;
        } else {
            params.from = from.value;
            params.to = to.value;
        }

        const { data } = await api.get('/stats', { params });
        if (seq !== loadSeq) {
            return;
        }

        summary.value = data.summary || {};
        byHour.value = data.by_hour || [];
        byDay.value = data.by_day || [];
        byDayMode.value = data.by_day_mode || 'date';
        byMonthPhase.value = data.by_month_phase || [];
        byTimeOfDay.value = data.by_time_of_day || [];
        byWeekday.value = data.by_weekday || [];
        topProducts.value = data.top_products || [];
        byPromoCode.value = data.by_promo_code || [];
        topBuyers.value = data.top_buyers || [];
        recentOrders.value = data.recent_orders || [];
        payouts.value = data.payouts || { weeks: [] };
        shops.value = data.shops || [];
        if (data.mail) {
            mail.value = data.mail;
        }
        loaded.value = true;
    } catch (e) {
        if (seq === loadSeq) {
            error.value = e.response?.data?.message || 'Не удалось загрузить статистику.';
        }
    } finally {
        if (seq === loadSeq) {
            loading.value = false;
        }
    }
}

function syncProgressFromMail(accountKey, fallback) {
    const acc = mailAccounts.value.find((a) => a.key === accountKey);
    const total = Number(fallback?.mailbox_total ?? acc?.mailbox_total ?? 0);
    const processed = acc
        ? Number(acc.processed_total ?? 0)
        : Math.max(0, total - Number(fallback?.remaining ?? total));
    progress.value = { ...progress.value, processed, total };
}

/** Sequentially runs import steps for every configured mailbox until each reports done (or Stop). */
async function runImport() {
    if (importing.value) {
        return;
    }

    importing.value = true;
    stopRequested.value = false;
    importError.value = '';
    progress.value = { account: '', processed: 0, total: 0, imported: 0, skipped: 0, failed: 0, finished: false, stopped: false };

    try {
        for (const acc of configuredAccounts.value.slice()) {
            if (stopRequested.value || unmounted) {
                break;
            }

            progress.value = { ...progress.value, account: acc.label };
            syncProgressFromMail(acc.key, null);

            let done = false;
            while (!done && !stopRequested.value && !unmounted) {
                const { data } = await api.post('/stats/import', { account: acc.key }, { timeout: IMPORT_TIMEOUT_MS });

                if (data.mail) {
                    mail.value = data.mail;
                } else if (data.orders_in_db != null) {
                    mail.value = { ...mail.value, orders_in_db: data.orders_in_db };
                }
                progress.value = {
                    ...progress.value,
                    imported: progress.value.imported + Number(data.imported || 0),
                    skipped: progress.value.skipped + Number(data.skipped || 0),
                    failed: progress.value.failed + Number(data.failed || 0),
                };
                syncProgressFromMail(acc.key, data);
                done = data.done !== false;
            }
        }
    } catch (e) {
        importError.value = e.response?.data?.message || e.message || 'Не удалось загрузить продажи.';
    } finally {
        progress.value = { ...progress.value, finished: true, stopped: stopRequested.value || !!importError.value };
        importing.value = false;
        stopRequested.value = false;
        if (!unmounted) {
            await load();
        }
    }
}

async function rewind(acc) {
    if (!window.confirm(`Перечитать ящик «${acc.label}» заново? Следующая загрузка пройдёт по всем письмам ящика (уже сохранённые заказы будут пропущены).`)) {
        return;
    }

    rewinding.value = acc.key;
    importError.value = '';
    try {
        const { data } = await api.post('/stats/rewind', { account: acc.key });
        if (data.mail) {
            mail.value = data.mail;
        }
    } catch (e) {
        importError.value = e.response?.data?.message || 'Не удалось сбросить ящик.';
    } finally {
        rewinding.value = null;
    }
}

onMounted(load);

onBeforeUnmount(() => {
    unmounted = true;
});
</script>
