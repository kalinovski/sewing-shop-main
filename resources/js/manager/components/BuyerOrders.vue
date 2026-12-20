<template>
    <div>
        <p v-if="!buyer" class="text-xs font-light text-gray-400">Загрузка…</p>
        <p v-else-if="buyer.error" class="text-xs text-red-600">{{ buyer.error }}</p>
        <template v-else>
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-gray-600">
                <a v-if="buyer.username && !hideHeader" :href="`https://www.etsy.com/people/${encodeURIComponent(buyer.username)}`" target="_blank" rel="noopener" class="text-brand-700 hover:underline">{{ buyer.username }} на Etsy</a>
                <a v-if="buyer.email && !hideHeader" :href="`mailto:${buyer.email}`" class="font-light text-gray-500 hover:text-brand-700 hover:underline">{{ buyer.email }}</a>
                <span class="font-light">{{ buyer.orders.length }} {{ plural(buyer.orders.length, 'заказ', 'заказа', 'заказов') }} · {{ buyer.total_items }} {{ plural(buyer.total_items, 'выкройка', 'выкройки', 'выкроек') }} · {{ money2(buyer.total_paid) }}</span>
                <span v-if="buyer.countries.length" class="font-light text-gray-400">{{ buyer.countries.join(', ') }}</span>
            </div>
            <div class="mt-2 space-y-1.5">
                <div
                    v-for="o in buyer.orders"
                    :key="o.order_id"
                    class="flex flex-wrap items-start gap-x-3 gap-y-1 rounded-lg border bg-white px-3 py-2"
                    :class="o.source !== 'site' && o.order_id === highlightOrder ? 'border-brand-200' : 'border-gray-100'"
                >
                    <div class="w-36 shrink-0 text-xs">
                        <div class="tabular-nums text-gray-800">{{ o.sold_at ? dateLabel(o.sold_at) : '—' }} <span class="text-gray-400">{{ o.sold_at?.slice(11) }}</span></div>
                        <div class="font-light text-gray-400">
                            <span v-if="o.source === 'site'" class="rounded bg-brand-50 px-1.5 py-px text-brand-800">Сайт</span>
                            <template v-else>{{ o.shop }}</template>
                        </div>
                        <div v-if="o.source === 'site' && o.number" class="font-light text-gray-400">№ {{ o.number }}</div>
                    </div>
                    <div class="min-w-0 flex-1 space-y-1">
                        <component
                            :is="it.product_id ? 'RouterLink' : 'div'"
                            v-for="(it, k) in o.items"
                            :key="k"
                            :to="it.product_id ? `/catalog/${it.product_id}/edit?tab=sales` : undefined"
                            class="flex items-center gap-2 text-xs text-gray-700"
                            :class="it.product_id ? 'hover:text-brand-700' : ''"
                        >
                            <img v-if="it.thumb" :src="it.thumb" alt="" class="h-7 w-7 shrink-0 rounded object-cover" />
                            <span v-else class="h-7 w-7 shrink-0 rounded bg-gray-100"></span>
                            <span class="truncate" :class="[highlightProduct && it.product_id === highlightProduct ? 'text-brand-900' : '', it.refunded ? 'text-gray-400 line-through' : '']">{{ it.name }}</span>
                            <span v-if="it.refunded" class="text-[11px] text-red-600">возврат</span>
                            <span v-if="it.quantity > 1" class="text-gray-400">× {{ it.quantity }}</span>
                        </component>
                    </div>
                    <div class="shrink-0 text-right text-xs">
                        <div class="tabular-nums text-gray-900">{{ money2(o.paid) }}</div>
                        <div v-if="o.gift_card" class="font-light text-gray-400">+ {{ money2(o.gift_card) }} сертификатом</div>
                        <div v-if="o.status" class="text-[11px] text-red-600">{{ o.status }}</div>
                        <span v-if="o.coupon" class="rounded bg-amber-50 px-1 text-[11px] text-amber-800">{{ o.coupon }}</span>
                        <div v-if="o.country" class="font-light text-gray-400">{{ o.country }}</div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>

<script setup>
import { ref, watch } from 'vue';
import api from '../api';

const props = defineProps({
    // The buyer (Покупатели), or any of their Etsy orders (a product's sales list).
    customerId: { type: [Number, String], default: null },
    orderId: { type: [Number, String], default: null },
    highlightOrder: { type: Number, default: null },
    highlightProduct: { type: Number, default: null },
    // The popup shows name and e-mail in its own header.
    hideHeader: { type: Boolean, default: false },
});
const emit = defineEmits(['loaded']);

const buyer = ref(null);

const key = () => `${props.customerId}-${props.orderId}`;

async function load() {
    const mine = key();
    buyer.value = null;
    try {
        const url = props.customerId ? `/buyers/${props.customerId}` : `/etsy-orders/${props.orderId}/buyer`;
        const { data } = await api.get(url);
        if (mine === key()) {
            buyer.value = data.data;
            emit('loaded', data.data);
        }
    } catch (e) {
        if (mine === key()) {
            buyer.value = { error: e?.response?.data?.message || 'Не удалось загрузить заказы покупателя.' };
        }
    }
}

watch(() => [props.customerId, props.orderId], load, { immediate: true });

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

function money2(v) {
    return new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'USD', minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(v || 0);
}
</script>
