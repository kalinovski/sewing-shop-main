<template>
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <RouterLink to="/settings/shops" class="text-sm font-medium text-brand-600 hover:text-brand-700">← Настройки · Магазины</RouterLink>
            <h1 class="mt-2 text-2xl font-semibold text-brand-900">
                {{ isEdit ? 'Редактирование магазина' : 'Новый магазин' }}
            </h1>
        </div>

        <div v-if="pageLoading" class="rounded-2xl border border-gray-200 bg-white p-8 text-sm text-gray-500">
            Загрузка…
        </div>

        <div v-else-if="pageError" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ pageError }}
        </div>

        <form v-else class="space-y-6" @submit.prevent="save">
            <section class="space-y-4 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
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
                        <p class="mt-1.5 text-xs text-gray-500">Например: bss, mint. Используется в адресах /bss/shop</p>
                        <p v-if="errors.code" class="mt-1.5 text-sm text-red-600">{{ errors.code[0] }}</p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700" for="theme">Тема оформления</label>
                        <select
                            id="theme"
                            v-model="form.theme"
                            class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500"
                        >
                            <option value="lilac">Lilac (BSS)</option>
                            <option value="mint">Mint</option>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-sm font-medium text-gray-700" for="tagline">Слоган</label>
                        <input
                            id="tagline"
                            v-model="form.tagline"
                            type="text"
                            class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                        >
                        <p v-if="errors.tagline" class="mt-1.5 text-sm text-red-600">{{ errors.tagline[0] }}</p>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-sm font-medium text-gray-700" for="description">Краткое описание</label>
                        <textarea
                            id="description"
                            v-model="form.description"
                            rows="4"
                            class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                        ></textarea>
                        <p v-if="errors.description" class="mt-1.5 text-sm text-red-600">{{ errors.description[0] }}</p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700" for="badge_label">Бейдж</label>
                        <input
                            id="badge_label"
                            v-model="form.badge_label"
                            type="text"
                            placeholder="Soft & floral"
                            class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                        >
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700" for="cta_label">Call to action</label>
                        <input
                            id="cta_label"
                            v-model="form.cta_label"
                            type="text"
                            placeholder="Enter the studio"
                            class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                        >
                        <p v-if="errors.cta_label" class="mt-1.5 text-sm text-red-600">{{ errors.cta_label[0] }}</p>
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

                    <div class="flex flex-wrap items-end gap-4">
                        <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                            <input v-model="form.is_active" type="checkbox" class="rounded border-gray-300">
                            Активен
                        </label>
                        <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                            <input v-model="form.is_default" type="checkbox" class="rounded border-gray-300">
                            По умолчанию
                        </label>
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                <MediaManager
                    v-if="isEdit"
                    :api-base="`/shops/${route.params.id}`"
                    :max-files="5"
                    accept="image/jpeg,image/png,image/webp,image/gif"
                    description="До 5 фото магазина. В блоке на главной картинки берутся случайно из товаров; эти фото — запасной вариант."
                />
                <div v-else class="rounded-2xl border border-dashed border-gray-300 bg-gray-50 p-8 text-center text-sm text-gray-500">
                    Сначала сохраните магазин — после этого можно загрузить до 5 фото.
                </div>
            </section>

            <div v-if="formError" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ formError }}
            </div>

            <div class="flex flex-wrap gap-3">
                <button
                    type="submit"
                    class="rounded-xl bg-brand-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-600 disabled:opacity-60"
                    :disabled="saving"
                >
                    {{ saving ? 'Сохранение…' : 'Сохранить' }}
                </button>
                <RouterLink
                    to="/settings/shops"
                    class="rounded-xl border border-gray-200 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50"
                >
                    Отмена
                </RouterLink>
            </div>
        </form>
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '../api';
import MediaManager from '../components/MediaManager.vue';

const route = useRoute();
const router = useRouter();

const isEdit = computed(() => Boolean(route.params.id));
const pageLoading = ref(false);
const pageError = ref('');
const saving = ref(false);
const formError = ref('');
const errors = ref({});
const codeTouched = ref(false);

const form = reactive({
    code: '',
    name: '',
    tagline: '',
    badge_label: '',
    theme: 'lilac',
    cta_label: '',
    description: '',
    is_default: false,
    is_active: true,
    sort_order: 0,
});

function slugify(value) {
    return String(value || '')
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 60);
}

function onNameBlur() {
    if (!codeTouched.value && form.name && !form.code) {
        form.code = slugify(form.name);
    }
}

function fillForm(shop) {
    form.code = shop.code || '';
    form.name = shop.name || '';
    form.tagline = shop.tagline || '';
    form.badge_label = shop.badge_label || '';
    form.theme = shop.theme || 'lilac';
    form.cta_label = shop.cta_label || '';
    form.description = shop.description || '';
    form.is_default = Boolean(shop.is_default);
    form.is_active = shop.is_active !== false;
    form.sort_order = shop.sort_order ?? 0;
    codeTouched.value = true;
}

async function loadShop() {
    const { data } = await api.get(`/shops/${route.params.id}`);
    fillForm(data.data || data);
}

async function save() {
    saving.value = true;
    formError.value = '';
    errors.value = {};

    const payload = { ...form };

    try {
        if (isEdit.value) {
            await api.put(`/shops/${route.params.id}`, payload);
            router.push('/settings/shops');
        } else {
            const { data } = await api.post('/shops', payload);
            const created = data.data || data;
            router.push(`/shops/${created.id}/edit`);
        }
    } catch (e) {
        errors.value = e.response?.data?.errors || {};
        formError.value = e.response?.data?.message || 'Не удалось сохранить магазин.';
    } finally {
        saving.value = false;
    }
}

onMounted(async () => {
    if (!isEdit.value) {
        return;
    }

    pageLoading.value = true;
    pageError.value = '';

    try {
        await loadShop();
    } catch (e) {
        pageError.value = e.response?.data?.message || 'Не удалось загрузить магазин.';
    } finally {
        pageLoading.value = false;
    }
});
</script>
