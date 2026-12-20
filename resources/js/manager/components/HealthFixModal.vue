<template>
    <div v-if="check" class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black/40 p-3 sm:p-8" @mousedown.self="close">
        <div class="w-full max-w-3xl rounded-2xl bg-white shadow-xl">
            <!-- Header: what is being fixed and where we are in the list -->
            <div class="flex items-center gap-3 border-b border-gray-100 px-5 py-3">
                <div class="min-w-0 flex-1">
                    <div class="text-sm text-brand-900">{{ check.title }}</div>
                    <div class="text-[11px] font-light text-gray-500">{{ check.hint }}</div>
                </div>
                <div class="flex items-center gap-1">
                    <button type="button" class="rounded-lg border border-gray-200 p-1.5 text-gray-600 hover:bg-gray-50 disabled:opacity-30" :disabled="index <= 0" aria-label="Предыдущая" @click="go(-1)">
                        <UiIcon name="chevron" size="h-4 w-4" class="rotate-180" />
                    </button>
                    <span class="w-16 text-center text-xs tabular-nums text-gray-500">{{ index + 1 }} из {{ check.items.length }}</span>
                    <button type="button" class="rounded-lg border border-gray-200 p-1.5 text-gray-600 hover:bg-gray-50 disabled:opacity-30" :disabled="index >= check.items.length - 1" aria-label="Следующая" @click="go(1)">
                        <UiIcon name="chevron" size="h-4 w-4" />
                    </button>
                </div>
                <button type="button" class="ml-1 rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700" aria-label="Закрыть" @click="close">
                    <UiIcon name="close" size="h-4 w-4" />
                </button>
            </div>

            <!-- Product -->
            <div class="flex items-center gap-4 px-5 py-4">
                <img v-if="product?.thumb || item?.thumb" :src="product?.thumb || item?.thumb" alt="" class="h-20 w-20 shrink-0 rounded-xl border border-gray-100 bg-gray-50 object-cover" />
                <div v-else class="h-20 w-20 shrink-0 rounded-xl border border-gray-100 bg-gray-50"></div>
                <div class="min-w-0 flex-1">
                    <div class="line-clamp-2 text-sm text-gray-900">{{ product?.name || item?.name }}</div>
                    <div class="mt-0.5 text-xs font-light text-gray-500">
                        {{ item?.shop }}<template v-if="item?.note"> · {{ item.note }}</template><template v-if="product && !product.is_published"> · не опубликована</template>
                    </div>
                    <RouterLink :to="`/catalog/${item?.product_id}/edit`" class="mt-1 inline-block text-xs text-brand-700 hover:underline" @click="close">Открыть всю карточку</RouterLink>
                </div>
                <span v-if="fixed[item?.product_id]" class="inline-flex shrink-0 items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-xs text-emerald-800">
                    <UiIcon name="check" size="h-3.5 w-3.5" />Исправлено
                </span>
            </div>

            <!-- The one thing to fix -->
            <div class="border-t border-gray-100 px-5 py-4">
                <div v-if="!product" class="py-8 text-center text-sm text-gray-400">Загрузка…</div>

                <template v-else>
                    <!-- Files: PDF and sources are usually missing together, so both are shown -->
                    <ProductAssetsPanel v-if="kind === 'assets'" :key="'a' + product.id" :product-id="product.id" />

                    <ProductMediaManager v-else-if="kind === 'media'" :key="'m' + product.id" :product-id="product.id" :active="true" />

                    <ProductTranslations v-else-if="kind === 'translations'" :key="'t' + product.id" :product-id="product.id" :active="true" />

                    <div v-else-if="check.id === 'price'" class="flex items-end gap-3">
                        <label class="text-xs text-gray-500">
                            Цена, $
                            <input v-model="draft.price" type="number" min="0.01" step="0.01" class="mt-1 block w-36 rounded-xl border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none focus:border-brand-500" @keydown.enter.prevent="saveAndNext({ price: draft.price })" />
                        </label>
                    </div>

                    <div v-else-if="check.id === 'skill'" class="flex flex-wrap gap-2">
                        <button
                            v-for="s in meta.skill_levels || []"
                            :key="s.value"
                            type="button"
                            class="rounded-xl border px-4 py-2 text-sm transition"
                            :class="product.skill_level === s.value ? 'border-brand-900 bg-brand-900 text-white' : 'border-gray-200 text-gray-700 hover:bg-gray-50'"
                            :disabled="saving"
                            @click="saveAndNext({ skill_level: s.value })"
                        >{{ s.label }}</button>
                    </div>

                    <div v-else-if="check.id === 'category' || check.id === 'collection'" class="flex flex-wrap gap-2">
                        <button
                            v-for="o in check.id === 'category' ? meta.categories || [] : meta.collections || []"
                            :key="o.id"
                            type="button"
                            class="rounded-xl border px-3 py-1.5 text-sm transition"
                            :class="product[check.id + '_id'] === o.id ? 'border-brand-900 bg-brand-900 text-white' : 'border-gray-200 text-gray-700 hover:bg-gray-50'"
                            :disabled="saving"
                            @click="saveAndNext({ [check.id + '_id']: o.id })"
                        >{{ o.name }}</button>
                    </div>

                    <RichTextEditor v-else-if="check.id === 'description'" :key="'d' + product.id" v-model="draft.description" />

                    <textarea
                        v-else-if="check.id === 'short'"
                        v-model="draft.short_description"
                        rows="3"
                        maxlength="1000"
                        class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm outline-none focus:border-brand-500"
                        placeholder="Одно-два предложения под названием"
                    ></textarea>

                    <div v-else-if="check.id === 'etsy'">
                        <input v-model.trim="draft.etsy_url" type="url" placeholder="https://www.etsy.com/listing/123456789/..." class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm outline-none focus:border-brand-500" @keydown.enter.prevent="saveAndNext({ etsy_url: draft.etsy_url })" />
                    </div>

                    <div v-else-if="kind === 'weak'" class="space-y-4">
                        <div class="flex flex-wrap gap-2">
                            <RouterLink
                                v-for="link in WEAK_LINKS"
                                :key="link.tab"
                                :to="`/catalog/${product.id}/edit?tab=${link.tab}`"
                                target="_blank"
                                class="rounded-xl border border-gray-200 px-3 py-1.5 text-sm text-gray-700 hover:border-brand-700 hover:text-brand-900"
                                :title="link.hint"
                            >{{ link.label }}</RouterLink>
                            <a v-if="product.etsy_url" :href="product.etsy_url" target="_blank" rel="noopener" class="rounded-xl border border-gray-200 px-3 py-1.5 text-sm text-gray-700 hover:border-brand-700 hover:text-brand-900">Листинг на Etsy</a>
                        </div>
                        <p class="text-xs font-light text-gray-500">
                            Что проверить: понятно ли из названия, что это за выкройка и для чего; продаёт ли первое фото (готовое изделие крупно, светлый фон);
                            есть ли в описании размеры и что входит в PDF; совпадают ли теги с тем, что ищут покупатели. Ссылки открываются в новой вкладке.
                        </p>
                        <ProductSalesView :key="'s' + product.id" :product-id="product.id" max-height="max-h-[40vh] overflow-y-auto" />
                    </div>

                    <div v-else-if="check.id === 'draft'" class="text-sm text-gray-600">
                        Перед публикацией проверьте, что есть цена, PDF и фото.
                    </div>

                    <div v-else class="text-sm text-gray-600">Это исправляется в карточке товара.</div>

                    <p v-if="error" class="mt-3 rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{{ error }}</p>
                </template>
            </div>

            <!-- Footer -->
            <div class="flex items-center justify-between gap-3 border-t border-gray-100 px-5 py-3">
                <span class="text-[11px] font-light text-gray-400">Стрелки ← → на клавиатуре листают выкройки.</span>
                <div class="flex gap-2">
                    <button
                        v-if="formField"
                        type="button"
                        class="rounded-xl bg-brand-700 px-4 py-2 text-sm text-white hover:bg-brand-600 disabled:opacity-50"
                        :disabled="saving || !product"
                        @click="saveAndNext({ [formField]: draft[formField] })"
                    >{{ saving ? 'Сохраняю…' : 'Сохранить и далее' }}</button>
                    <button
                        v-else-if="check.id === 'draft'"
                        type="button"
                        class="rounded-xl bg-brand-700 px-4 py-2 text-sm text-white hover:bg-brand-600 disabled:opacity-50"
                        :disabled="saving || !product"
                        @click="saveAndNext({ is_published: true })"
                    >{{ saving ? 'Публикую…' : 'Опубликовать и далее' }}</button>
                    <button
                        v-else-if="kind"
                        type="button"
                        class="rounded-xl bg-brand-700 px-4 py-2 text-sm text-white hover:bg-brand-600 disabled:opacity-50"
                        :disabled="index >= check.items.length - 1"
                        @click="markAndNext"
                    >Готово, далее</button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import api from '../api';
import UiIcon from './UiIcon.vue';
import ProductAssetsPanel from './ProductAssetsPanel.vue';
import ProductMediaManager from './ProductMediaManager.vue';
import ProductTranslations from './ProductTranslations.vue';
import RichTextEditor from './RichTextEditor.vue';
import ProductSalesView from './ProductSalesView.vue';

const WEAK_LINKS = [
    { tab: 'main', label: 'Название и описание' },
    { tab: 'media', label: 'Фото' },
    { tab: 'tags', label: 'Теги' },
    { tab: 'price', label: 'Цена и разделы' },
];

const props = defineProps({
    // { id, title, hint, items: [{ product_id, name, thumb, shop, note }] }
    check: { type: Object, default: null },
    index: { type: Number, default: 0 },
});
const emit = defineEmits(['update:index', 'close', 'fixed']);

const KINDS = { weak: 'weak', pdf: 'assets', source: 'assets', image: 'media', gallery: 'media', translations: 'translations', outdated: 'translations' };
const FORM_FIELDS = { price: 'price', description: 'description', short: 'short_description', etsy: 'etsy_url' };

const product = ref(null);
const meta = ref({});
const draft = reactive({});
const saving = ref(false);
const error = ref('');
const fixed = reactive({});

const item = computed(() => props.check?.items?.[props.index] || null);
const kind = computed(() => KINDS[props.check?.id] || '');
const formField = computed(() => FORM_FIELDS[props.check?.id] || '');

let seq = 0;
async function loadProduct() {
    if (!item.value) {
        return;
    }
    const mine = ++seq;
    product.value = null;
    error.value = '';
    try {
        const { data } = await api.get(`/health/products/${item.value.product_id}`);
        if (mine !== seq) {
            return;
        }
        product.value = data.data;
        Object.assign(draft, {
            price: Number(data.data.price) > 0 ? data.data.price : '',
            description: data.data.description || '',
            short_description: data.data.short_description || '',
            etsy_url: data.data.etsy_url || '',
        });
    } catch (e) {
        error.value = e.response?.data?.message || 'Не удалось загрузить выкройку.';
        product.value = { id: item.value.product_id };
    }
}

async function loadMeta() {
    if (meta.value.skill_levels) {
        return;
    }
    try {
        const { data } = await api.get('/catalog/meta');
        meta.value = data;
    } catch {
        // the choice buttons stay empty; the full card still works
    }
}

function go(step) {
    const next = props.index + step;
    if (props.check && next >= 0 && next < props.check.items.length) {
        emit('update:index', next);
    }
}

function markAndNext() {
    fixed[item.value.product_id] = true;
    emit('fixed', item.value.product_id);
    go(1);
}

async function saveAndNext(payload) {
    saving.value = true;
    error.value = '';
    try {
        const { data } = await api.patch(`/health/products/${item.value.product_id}`, payload);
        product.value = data.data;
        fixed[item.value.product_id] = true;
        emit('fixed', item.value.product_id);
        go(1);
    } catch (e) {
        error.value = e.response?.data?.message || Object.values(e.response?.data?.errors || {})[0]?.[0] || 'Не удалось сохранить.';
    } finally {
        saving.value = false;
    }
}

function close() {
    emit('close');
}

function onKey(e) {
    if (!props.check) {
        return;
    }
    const tag = (e.target?.tagName || '').toLowerCase();
    if (tag === 'input' || tag === 'textarea' || tag === 'select' || e.target?.isContentEditable) {
        return;
    }
    if (e.key === 'ArrowRight') {
        go(1);
    } else if (e.key === 'ArrowLeft') {
        go(-1);
    } else if (e.key === 'Escape') {
        close();
    }
}

watch(() => [props.check?.id, props.index], () => {
    if (props.check) {
        loadMeta();
        loadProduct();
    }
}, { immediate: true });

onMounted(() => window.addEventListener('keydown', onKey));
onBeforeUnmount(() => window.removeEventListener('keydown', onKey));
</script>
