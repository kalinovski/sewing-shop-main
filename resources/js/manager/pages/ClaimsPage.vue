<template>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-semibold text-brand-900">Обращения</h1>
            <p class="mt-1 text-sm text-gray-500">
                Отказы от договора, сообщения о проблемах и официальные претензии покупателей. Время в карточке — UTC.
            </p>
        </div>

        <div v-if="notice" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ notice }}</div>
        <div v-if="error" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ error }}</div>

        <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
            <input
                v-model="q"
                type="search"
                placeholder="Email, имя или номер заказа"
                class="w-full rounded-xl border border-gray-200 px-4 py-2.5 text-sm sm:max-w-xs"
                @input="debouncedLoad"
            >
            <select v-model="status" class="rounded-xl border border-gray-200 px-3 py-2.5 text-sm" @change="load(1)">
                <option value="open">Открытые</option>
                <option value="">Все статусы</option>
                <option v-for="(label, key) in statusLabel" :key="key" :value="key">{{ label }}</option>
            </select>
            <select v-model="kind" class="rounded-xl border border-gray-200 px-3 py-2.5 text-sm" @change="load(1)">
                <option value="">Все виды</option>
                <option v-for="(label, key) in kindLabel" :key="key" :value="key">{{ label }}</option>
            </select>
            <span class="text-sm text-gray-500">
                Открытых: {{ summary.open ?? 0 }}<span v-if="summary.overdue" class="ml-2 font-semibold text-red-600">просрочено: {{ summary.overdue }}</span>
            </span>
        </div>

        <div v-if="loading && rows.length === 0" class="rounded-2xl border border-gray-200 bg-white p-8 text-sm text-gray-500">Загрузка…</div>
        <div v-else-if="rows.length === 0" class="rounded-2xl border border-dashed border-gray-300 bg-white p-8 text-sm text-gray-500">
            {{ q || status || kind ? 'Ничего не нашлось.' : 'Обращений пока нет.' }}
        </div>

        <div v-else class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="border-b border-gray-100 bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Получено</th>
                            <th class="px-4 py-3 font-semibold">Вид</th>
                            <th class="px-4 py-3 font-semibold">Статус</th>
                            <th class="px-4 py-3 font-semibold">Заказ</th>
                            <th class="px-4 py-3 font-semibold">Покупатель</th>
                            <th class="px-4 py-3 font-semibold text-right">Сумма</th>
                            <th class="px-4 py-3 font-semibold">Ответить до</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template v-for="row in rows" :key="row.id">
                            <tr class="cursor-pointer border-b border-gray-100 hover:bg-gray-50" :class="{ 'bg-brand-50/50': openId === row.id }" @click="toggle(row)">
                                <td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ formatDateTime(row.received_at) }}</td>
                                <td class="px-4 py-3">
                                    <span :class="row.kind === 'official' ? 'font-semibold text-red-700' : 'text-gray-700'">{{ kindLabel[row.kind] || row.kind }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium" :class="statusClass[row.status]">{{ statusLabel[row.status] || row.status }}</span>
                                    <span v-if="row.automatic" class="ml-1 text-xs text-gray-400">авто</span>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-gray-700">{{ row.order_number || '—' }}</td>
                                <td class="px-4 py-3">
                                    <div class="text-gray-800">{{ row.name || '—' }}</div>
                                    <div class="text-xs text-gray-500">{{ row.email }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-gray-800">{{ row.amount !== null ? money(row.amount) : '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <template v-if="row.due_at">
                                        <span :class="row.overdue ? 'font-semibold text-red-600' : 'text-gray-700'">{{ formatDate(row.due_at) }}</span>
                                        <div v-if="row.answered_at" class="text-xs text-emerald-700">ответ {{ formatDate(row.answered_at) }}</div>
                                        <div v-else-if="row.overdue" class="text-xs text-red-600">просрочено</div>
                                    </template>
                                    <span v-else class="text-gray-400">—</span>
                                </td>
                            </tr>
                            <tr v-if="openId === row.id" class="border-b border-gray-100 bg-gray-50/60">
                                <td colspan="7" class="px-4 py-5">
                                    <div v-if="!detail" class="text-sm text-gray-500">Загрузка…</div>
                                    <div v-else class="grid gap-5 text-sm">
                                        <!-- Official claim deadline -->
                                        <div
                                            v-if="detail.kind === 'official'"
                                            class="rounded-xl border px-4 py-3"
                                            :class="detail.overdue ? 'border-red-300 bg-red-50 text-red-800' : 'border-amber-300 bg-amber-50 text-amber-900'"
                                        >
                                            <div class="font-semibold">Официальная претензия: мотивированный письменный ответ в течение 10 календарных дней</div>
                                            <div class="mt-0.5">
                                                Ответить до {{ formatUtc(detail.due_at) }}
                                                <template v-if="detail.answered_at"> · ответ дан {{ formatUtc(detail.answered_at) }}</template>
                                                <template v-else-if="detail.overdue"> · <b>срок прошёл</b></template>
                                            </div>
                                        </div>

                                        <div class="grid gap-5 lg:grid-cols-2">
                                            <!-- Claim -->
                                            <div class="rounded-xl bg-white p-4">
                                                <h3 class="mb-2 font-semibold text-brand-900">Обращение #{{ detail.id }}</h3>
                                                <dl class="grid grid-cols-[140px_minmax(0,1fr)] gap-x-3 gap-y-1">
                                                    <dt class="text-gray-500">Вид</dt><dd>{{ kindLabel[detail.kind] || detail.kind }}</dd>
                                                    <dt class="text-gray-500">Статус</dt><dd>{{ statusLabel[detail.status] || detail.status }}</dd>
                                                    <dt class="text-gray-500">Получено</dt><dd>{{ formatUtc(detail.received_at) }}</dd>
                                                    <dt class="text-gray-500">Копия покупателю</dt><dd>{{ detail.receipt_sent_at ? formatUtc(detail.receipt_sent_at) : 'не отправлена' }}</dd>
                                                    <dt class="text-gray-500">Покупатель</dt><dd>{{ detail.name || '—' }} · {{ detail.email }}</dd>
                                                    <dt class="text-gray-500">Заказ</dt><dd class="font-mono text-xs">{{ detail.order_number || 'не найден — проверьте вручную' }}</dd>
                                                    <dt class="text-gray-500">Сумма</dt><dd>{{ detail.amount !== null ? money(detail.amount) : '—' }}</dd>
                                                    <dt class="text-gray-500">Причина</dt><dd>{{ detail.reason_label || '—' }}</dd>
                                                    <dt class="text-gray-500">Язык</dt><dd>{{ detail.locale || '—' }}</dd>
                                                    <dt class="text-gray-500">IP</dt><dd class="font-mono text-xs">{{ detail.ip || '—' }}</dd>
                                                    <dt class="text-gray-500">Возврат</dt><dd class="break-all font-mono text-xs">{{ detail.refund_reference || '—' }}</dd>
                                                </dl>
                                                <div v-if="detail.details" class="mt-3 whitespace-pre-line rounded-lg bg-gray-50 p-3 text-gray-700">{{ detail.details }}</div>
                                                <div v-if="detail.admin_note" class="mt-3 rounded-lg border border-brand-100 bg-brand-50 p-3">
                                                    <div class="text-xs font-medium text-brand-700">Ответ покупателю<span v-if="detail.answered_at"> · {{ formatUtc(detail.answered_at) }}</span></div>
                                                    <div class="mt-1 whitespace-pre-line text-gray-800">{{ detail.admin_note }}</div>
                                                </div>
                                            </div>

                                            <!-- History -->
                                            <div class="rounded-xl bg-white p-4">
                                                <h3 class="mb-2 font-semibold text-brand-900">История</h3>
                                                <ol class="relative space-y-2 border-l border-gray-200 pl-4">
                                                    <li v-for="(h, i) in detail.history" :key="i">
                                                        <span class="absolute -left-[5px] mt-1.5 h-2.5 w-2.5 rounded-full bg-brand-500"></span>
                                                        <div class="text-xs text-gray-400">{{ formatUtc(h.at) }}<span v-if="h.by"> · {{ h.by }}</span></div>
                                                        <div class="text-gray-800">{{ eventLabel[h.event] || h.event }}</div>
                                                        <div v-if="h.note" class="whitespace-pre-line break-words text-xs text-gray-500">{{ h.note }}</div>
                                                    </li>
                                                </ol>
                                            </div>
                                        </div>

                                        <!-- Actions -->
                                        <div class="rounded-xl bg-white p-4">
                                            <h3 class="mb-3 font-semibold text-brand-900">Действия</h3>
                                            <div class="flex flex-wrap gap-2">
                                                <button v-if="detail.order && detail.item_ids.length && detail.status !== 'refunded'" type="button" :class="btn" :disabled="busy" @click="act('retry-refund', {}, 'Запустить автоматический возврат ещё раз? Деньги возвращаются только один раз.')">
                                                    Повторить автоматический возврат
                                                </button>
                                                <button v-if="detail.kind !== 'official'" type="button" :class="btnRed" :disabled="busy" @click="act('official', {}, 'Отметить как официальную претензию? Срок ответа — 10 календарных дней с даты получения.')">
                                                    Отметить как официальную претензию
                                                </button>
                                                <button type="button" :class="btn" :disabled="busy" @click="act('resend-receipt', {}, `Отправить копию обращения на ${detail.email}?`)">
                                                    Отправить копию обращения ещё раз
                                                </button>
                                                <button v-if="detail.order?.paid_at" type="button" :class="btn" :disabled="busy" @click="act('resend-confirmation', {}, `Отправить подтверждение заказа на ${detail.order.email}?`)">
                                                    Отправить подтверждение заказа ещё раз
                                                </button>
                                            </div>

                                            <div v-if="detail.order && detail.status !== 'refunded'" class="mt-4 border-t border-gray-100 pt-4">
                                                <div class="font-medium text-gray-700">Подтвердить ручной возврат</div>
                                                <p class="mt-0.5 text-xs text-gray-500">
                                                    Когда деньги вернули вручную (или в кабинете провайдера). Доступ к файлам позиций обращения закроется, доля сертификата вернётся на карту, покупателю уйдёт письмо о возврате.
                                                </p>
                                                <div class="mt-2 flex flex-wrap gap-2">
                                                    <input v-model="refundReference" type="text" maxlength="190" placeholder="Номер операции возврата (необязательно)" class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm sm:max-w-sm">
                                                    <button type="button" :class="btn" :disabled="busy" @click="act('confirm-refund', { reference: refundReference || null }, 'Подтвердить, что деньги возвращены?')">Подтвердить возврат</button>
                                                </div>
                                            </div>

                                            <div class="mt-4 border-t border-gray-100 pt-4">
                                                <div class="font-medium text-gray-700">Статус и ответ покупателю</div>
                                                <p class="mt-0.5 text-xs text-gray-500">
                                                    Текст ответа сохраняется в обращении и в истории (с датой — для подтверждения срока). Само письмо покупателю отправьте с адреса для обращений.
                                                </p>
                                                <textarea v-model="answer" rows="4" placeholder="Ответ покупателю (обязателен для «Решено» и «Отклонено»)" class="mt-2 w-full rounded-xl border border-gray-200 px-3 py-2 text-sm"></textarea>
                                                <p v-if="formErrors.answer" class="mt-1 text-xs text-red-600">{{ formErrors.answer[0] }}</p>
                                                <div class="mt-2 flex flex-wrap gap-2">
                                                    <button type="button" :class="btn" :disabled="busy" @click="act('status', { status: 'under_review', answer })">На рассмотрении</button>
                                                    <button type="button" :class="btnGreen" :disabled="busy" @click="act('status', { status: 'resolved', answer })">Решено</button>
                                                    <button type="button" :class="btnRed" :disabled="busy" @click="act('status', { status: 'rejected', answer }, 'Отклонить обращение с этим ответом?')">Отклонено</button>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Order -->
                                        <div v-if="detail.order" class="rounded-xl bg-white p-4">
                                            <div class="flex flex-wrap items-baseline justify-between gap-2">
                                                <h3 class="font-semibold text-brand-900">
                                                    Заказ <span class="font-mono">{{ detail.order.number }}</span>
                                                    <span class="ml-1 text-sm font-normal text-gray-500">{{ detail.order.status }} · {{ money(detail.order.total) }} {{ detail.order.currency }}</span>
                                                </h3>
                                                <a v-if="detail.order.has_contract" :href="`/manager/api/claims/${detail.id}/contract`" class="text-sm text-brand-700 hover:underline">Скачать копию договора ↓</a>
                                            </div>
                                            <div class="mt-1 text-xs text-gray-500">
                                                {{ detail.order.name }} · {{ detail.order.email }} · создан {{ formatUtc(detail.order.created_at) }} · оплачен {{ detail.order.paid_at ? formatUtc(detail.order.paid_at) : '—' }}
                                                <template v-if="detail.order.payment_provider"> · {{ detail.order.payment_provider }} <span class="font-mono">{{ detail.order.payment_reference }}</span></template>
                                                <template v-if="detail.order.gift_card_amount"> · сертификатом {{ money(detail.order.gift_card_amount) }}</template>
                                                <template v-if="detail.order.discount"> · скидка {{ money(detail.order.discount) }}</template>
                                            </div>

                                            <table class="mt-3 min-w-full text-left text-xs">
                                                <thead class="text-gray-500">
                                                    <tr>
                                                        <th class="py-1 pr-3 font-medium">Позиция</th>
                                                        <th class="py-1 pr-3 font-medium">Статус</th>
                                                        <th class="py-1 pr-3 text-right font-medium">Цена</th>
                                                        <th class="py-1 pr-3 text-right font-medium">Оплачено</th>
                                                        <th class="py-1 pr-3 text-right font-medium">Сертификат</th>
                                                        <th class="py-1 text-right font-medium">Итого</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr v-for="item in detail.order.items" :key="item.id" class="border-t border-gray-100" :class="{ 'bg-amber-50': detail.item_ids.includes(item.id) }">
                                                        <td class="py-1.5 pr-3">
                                                            {{ item.product_name }}
                                                            <span v-if="detail.item_ids.includes(item.id)" class="ml-1 text-amber-700">в обращении</span>
                                                        </td>
                                                        <td class="py-1.5 pr-3">
                                                            {{ itemStatusLabel[item.status] || item.status }}
                                                            <span v-if="item.refunded_at" class="text-gray-400">{{ formatUtc(item.refunded_at) }}</span>
                                                        </td>
                                                        <td class="py-1.5 pr-3 text-right">{{ money(item.price) }}</td>
                                                        <td class="py-1.5 pr-3 text-right">{{ item.paid_amount !== null ? money(item.paid_amount) : '—' }}</td>
                                                        <td class="py-1.5 pr-3 text-right">{{ item.gift_card_share ? money(item.gift_card_share) : '—' }}</td>
                                                        <td class="py-1.5 text-right font-medium">{{ money(item.charged_total) }}</td>
                                                    </tr>
                                                </tbody>
                                            </table>

                                            <!-- Consents -->
                                            <h4 class="mt-5 font-semibold text-gray-700">Согласия при оформлении</h4>
                                            <dl class="mt-1 grid grid-cols-[200px_minmax(0,1fr)] gap-x-3 gap-y-1 text-xs">
                                                <dt class="text-gray-500">Политика конфиденциальности</dt><dd>{{ formatUtc(detail.order.privacy_accepted_at) }}</dd>
                                                <dt class="text-gray-500">Согласие на немедленную доставку</dt><dd>{{ formatUtc(detail.order.digital_consent_at) }}</dd>
                                                <dt class="text-gray-500">Версии</dt>
                                                <dd class="font-mono">terms {{ detail.order.terms_version || '—' }} · privacy {{ detail.order.privacy_version || '—' }} · consent {{ detail.order.digital_consent_version || '—' }}</dd>
                                                <dt class="text-gray-500">Язык согласия</dt><dd>{{ detail.order.consent_locale || '—' }}</dd>
                                                <dt class="text-gray-500">Подтверждение заказа</dt><dd>{{ detail.order.confirmation_sent_at ? formatUtc(detail.order.confirmation_sent_at) : 'не отправлено' }}</dd>
                                            </dl>
                                            <details v-if="detail.order.consent_snapshot" class="mt-2 text-xs">
                                                <summary class="cursor-pointer text-brand-700">Тексты, которые принял покупатель</summary>
                                                <div class="mt-2 grid gap-3 lg:grid-cols-2">
                                                    <div v-for="part in snapshotParts(detail.order.consent_snapshot)" :key="part.title" class="rounded-lg bg-gray-50 p-3">
                                                        <div class="mb-1 font-medium text-gray-600">{{ part.title }}</div>
                                                        <div v-for="(text, key) in part.texts" :key="key" class="mb-1.5">
                                                            <span class="text-gray-400">{{ key }}:</span> <span class="whitespace-pre-line text-gray-800">{{ text }}</span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <dl class="mt-2 grid grid-cols-[200px_minmax(0,1fr)] gap-x-3 gap-y-1">
                                                    <dt class="text-gray-500">Принято (UTC)</dt><dd>{{ detail.order.consent_snapshot.accepted_at_utc || '—' }}</dd>
                                                    <dt class="text-gray-500">Отмечено в браузере</dt>
                                                    <dd>privacy {{ detail.order.consent_snapshot.ticked_at_client?.privacy || '—' }} · digital {{ detail.order.consent_snapshot.ticked_at_client?.digital || '—' }}</dd>
                                                    <dt class="text-gray-500">Имя</dt><dd>{{ detail.order.consent_snapshot.customer_name || '—' }}</dd>
                                                    <dt class="text-gray-500">IP</dt><dd class="font-mono">{{ detail.order.consent_snapshot.ip || '—' }}</dd>
                                                    <dt class="text-gray-500">Браузер</dt><dd class="break-all">{{ detail.order.consent_snapshot.user_agent || '—' }}</dd>
                                                </dl>
                                            </details>

                                            <!-- Downloads -->
                                            <h4 class="mt-5 font-semibold text-gray-700">Журнал скачиваний</h4>
                                            <p v-if="!detail.order.downloads.length" class="mt-1 text-xs text-gray-500">Файлы заказа не скачивались.</p>
                                            <div v-else class="mt-1 overflow-x-auto">
                                                <table class="min-w-full text-left text-xs">
                                                    <thead class="text-gray-500">
                                                        <tr>
                                                            <th class="py-1 pr-3 font-medium">Файл</th>
                                                            <th class="py-1 pr-3 font-medium">Начало</th>
                                                            <th class="py-1 pr-3 text-right font-medium">Отдано / размер</th>
                                                            <th class="py-1 pr-3 font-medium">Завершено</th>
                                                            <th class="py-1 pr-3 font-medium">IP</th>
                                                            <th class="py-1 pr-3 font-medium">Браузер</th>
                                                            <th class="py-1 font-medium">Ключ</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <tr v-for="d in detail.order.downloads" :key="d.id" class="border-t border-gray-100 align-top">
                                                            <td class="py-1.5 pr-3">{{ d.file }}<span v-if="d.range" class="block text-gray-400">range {{ d.range }}</span></td>
                                                            <td class="whitespace-nowrap py-1.5 pr-3">{{ formatUtc(d.started_at) }}</td>
                                                            <td class="whitespace-nowrap py-1.5 pr-3 text-right">{{ bytes(d.bytes_sent) }} / {{ d.file_size ? bytes(d.file_size) : '?' }}</td>
                                                            <td class="whitespace-nowrap py-1.5 pr-3">{{ d.completed_at ? formatUtc(d.completed_at) : '—' }}</td>
                                                            <td class="py-1.5 pr-3 font-mono">{{ d.ip || '—' }}</td>
                                                            <td class="max-w-xs break-all py-1.5 pr-3 text-gray-500">{{ d.user_agent || '—' }}</td>
                                                            <td class="py-1.5 font-mono text-gray-400" :title="d.download_key">{{ (d.download_key || '').slice(0, 10) }}</td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>

                                            <p v-if="detail.order.other_claims.length > 1" class="mt-4 text-xs text-gray-500">
                                                Другие обращения по заказу:
                                                <template v-for="o in detail.order.other_claims.filter((c) => c.id !== detail.id)" :key="o.id">
                                                    #{{ o.id }} ({{ kindLabel[o.kind] || o.kind }}, {{ statusLabel[o.status] || o.status }}, {{ formatDate(o.received_at) }});
                                                </template>
                                            </p>
                                        </div>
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
import { onMounted, ref } from 'vue';
import api from '../api';

const kindLabel = { withdrawal: 'Отказ от договора', problem: 'Проблема', official: 'Официальная претензия' };
const statusLabel = {
    received: 'Получено',
    under_review: 'На рассмотрении',
    refunded: 'Деньги возвращены',
    refund_failed: 'Возврат не прошёл',
    resolved: 'Решено',
    rejected: 'Отклонено',
};
const statusClass = {
    received: 'bg-sky-50 text-sky-700',
    under_review: 'bg-amber-50 text-amber-700',
    refunded: 'bg-emerald-50 text-emerald-700',
    refund_failed: 'bg-red-50 text-red-700',
    resolved: 'bg-emerald-50 text-emerald-700',
    rejected: 'bg-gray-100 text-gray-600',
};
const itemStatusLabel = { active: 'активна', withdrawing: 'возврат (файлы закрыты)', refunded: 'возвращена' };
const eventLabel = {
    received: 'Обращение получено',
    receipt_sent: 'Копия обращения отправлена покупателю',
    receipt_failed: 'Копия обращения не отправилась',
    receipt_resend_requested: 'Запрошена повторная отправка копии',
    needs_review: 'Нужна ручная проверка',
    access_paused: 'Доступ к файлам закрыт',
    manual_refund_needed: 'Нужен ручной возврат',
    refund_sent: 'Возврат отправлен провайдеру',
    refund_failed: 'Возврат не прошёл',
    refund_confirmed: 'Ручной возврат подтверждён',
    gift_card_credited: 'Доля сертификата возвращена на сертификат',
    refunded: 'Позиции возвращены, покупатель уведомлён',
    refund_email_failed: 'Письмо о возврате не отправилось',
    retry_requested: 'Повтор автоматического возврата',
    status_under_review: 'Статус: на рассмотрении',
    status_resolved: 'Статус: решено',
    status_rejected: 'Статус: отклонено',
    marked_official: 'Отмечено как официальная претензия',
    confirmation_resent: 'Подтверждение заказа отправлено повторно',
    confirmation_failed: 'Подтверждение заказа не отправилось',
};

const btn = 'rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 disabled:opacity-50';
const btnRed = 'rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50 disabled:opacity-50';
const btnGreen = 'rounded-lg border border-emerald-200 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50 disabled:opacity-50';

const rows = ref([]);
const meta = ref({ current_page: 1, last_page: 1, total: 0 });
const summary = ref({});
const q = ref('');
const status = ref('open');
const kind = ref('');
const loading = ref(false);
const error = ref('');
const notice = ref('');
const openId = ref(null);
const detail = ref(null);
const busy = ref(false);
const answer = ref('');
const refundReference = ref('');
const formErrors = ref({});

function money(v) {
    return `$${Number(v || 0).toFixed(2)}`;
}

function bytes(n) {
    n = Number(n || 0);
    if (n < 1024) return `${n} Б`;
    if (n < 1024 * 1024) return `${(n / 1024).toFixed(1)} КБ`;

    return `${(n / 1024 / 1024).toFixed(2)} МБ`;
}

function formatDate(value) {
    return value ? new Date(value).toLocaleDateString('ru-RU', { day: 'numeric', month: 'short', year: 'numeric' }) : '—';
}

function formatDateTime(value) {
    return value ? new Date(value).toLocaleString('ru-RU', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '—';
}

// Legal records: always UTC, to the second.
function formatUtc(value) {
    if (!value) return '—';
    const d = new Date(value);

    return Number.isNaN(d.getTime()) ? value : `${d.toISOString().slice(0, 19).replace('T', ' ')} UTC`;
}

function snapshotParts(snapshot) {
    const parts = [];
    if (snapshot.shown) parts.push({ title: `Показано покупателю (${snapshot.shown_language || '?'})`, texts: snapshot.shown });
    if (snapshot.english && snapshot.shown_language !== 'en') parts.push({ title: 'Английский текст', texts: snapshot.english });

    return parts;
}

async function load(page = 1) {
    loading.value = true;
    error.value = '';
    try {
        const { data } = await api.get('/claims', {
            params: { page, q: q.value.trim() || undefined, status: status.value || undefined, kind: kind.value || undefined },
        });
        rows.value = data.data;
        meta.value = data.meta;
        summary.value = data.summary;
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось загрузить обращения.';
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
    answer.value = '';
    refundReference.value = '';
    formErrors.value = {};
    try {
        const { data } = await api.get(`/claims/${row.id}`);
        detail.value = data.data;
        answer.value = data.data.admin_note || '';
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось открыть обращение.';
    }
}

async function act(action, payload = {}, confirmText = null) {
    if (!detail.value || (confirmText && !window.confirm(confirmText))) {
        return;
    }
    busy.value = true;
    error.value = '';
    notice.value = '';
    formErrors.value = {};
    try {
        const { data } = await api.post(`/claims/${detail.value.id}/${action}`, payload);
        detail.value = data.data;
        summary.value = data.summary;
        notice.value = data.message;
        const index = rows.value.findIndex((r) => r.id === data.data.id);
        if (index !== -1) {
            rows.value[index] = { ...rows.value[index], ...data.data };
        }
        if (action === 'confirm-refund') refundReference.value = '';
        window.dispatchEvent(new CustomEvent('manager:claims-changed', { detail: data.summary }));
    } catch (e) {
        formErrors.value = e.response?.data?.errors || {};
        error.value = e.response?.data?.message || 'Действие не выполнено.';
    } finally {
        busy.value = false;
    }
}

onMounted(() => load(1));
</script>
