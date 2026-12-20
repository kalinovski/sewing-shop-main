<template>
    <div class="mx-auto space-y-6" :class="activeTab === 'content' ? 'max-w-none' : 'max-w-6xl'">
        <div>
            <RouterLink to="/pages" class="text-sm font-medium text-brand-600 hover:text-brand-700">← К страницам</RouterLink>
            <h1 class="mt-2 text-2xl font-semibold text-brand-900">
                {{ isEdit ? 'Редактирование страницы' : 'Новая страница' }}
            </h1>
            <p v-if="site.url" class="mt-1 text-sm font-light text-gray-500">
                <a :href="site.url" target="_blank" rel="noopener" class="text-brand-700 hover:underline">{{ site.url }}</a>
            </p>
            <p v-if="site.isSitePage && !hasBlocks && !hasBody" class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-light text-amber-800">
                Страница сайта со своим оформлением. Пока на вкладке «Содержание» нет блоков, на сайте показывается её готовый шаблон-заглушка.
            </p>
        </div>

        <div v-if="pageLoading" class="rounded-2xl border border-gray-200 bg-white p-8 text-sm text-gray-500">
            Загрузка…
        </div>

        <div v-else-if="pageError" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ pageError }}
        </div>

        <form v-else class="space-y-6" @submit.prevent="save">
            <div class="flex flex-wrap gap-2 border-b border-gray-200 pb-1">
                <button
                    v-for="tab in tabs"
                    :key="tab.id"
                    type="button"
                    class="rounded-xl px-4 py-2 text-sm font-semibold transition"
                    :class="activeTab === tab.id ? 'bg-brand-700 text-white' : 'text-gray-600 hover:bg-gray-100'"
                    @click="activeTab = tab.id"
                >
                    {{ tab.label }}
                </button>
            </div>

            <section v-show="activeTab === 'main'" class="space-y-4 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-sm font-medium text-gray-700" for="title">Заголовок</label>
                        <input
                            id="title"
                            v-model="form.title"
                            type="text"
                            required
                            class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                            @blur="onTitleBlur"
                        >
                        <p v-if="errors.title" class="mt-1.5 text-sm text-red-600">{{ errors.title[0] }}</p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700" for="code">Код (URL)</label>
                        <input
                            id="code"
                            v-model="form.code"
                            type="text"
                            required
                            :disabled="site.isSitePage"
                            :title="site.isSitePage ? 'Адрес страницы сайта не меняется: на него ведут ссылки' : undefined"
                            class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100 disabled:bg-gray-50 disabled:text-gray-500"
                            @input="codeTouched = true"
                        >
                        <p v-if="errors.code" class="mt-1.5 text-sm text-red-600">{{ errors.code[0] }}</p>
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
                        <label class="mb-1.5 block text-sm font-medium text-gray-700" for="excerpt">Краткое описание</label>
                        <textarea
                            id="excerpt"
                            v-model="form.excerpt"
                            rows="3"
                            class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                        ></textarea>
                    </div>

                    <div class="sm:col-span-2">
                        <VideoLinksEditor v-model="form.video_urls" />
                    </div>

                    <div class="sm:col-span-2 flex flex-wrap gap-4 border-t border-gray-100 pt-4">
                        <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                            <input v-model="form.is_published" type="checkbox" class="rounded border-gray-300">
                            Опубликована
                        </label>
                    </div>

                    <div class="sm:col-span-2 grid gap-4 border-t border-gray-100 pt-4">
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

            <section v-show="activeTab === 'content'">
                <PageBlocksEditor
                    v-if="isEdit"
                    ref="blocksEditor"
                    :page-id="route.params.id"
                    :initial-blocks="initialBlocks"
                    :site-url="site.url"
                    @saved="(saved) => { initialBlocks = saved; hasBlocks = saved.length > 0; }"
                    @dirty="(value) => (blocksDirty = value)"
                />
                <div v-else class="rounded-2xl border border-dashed border-gray-300 bg-gray-50 p-8 text-center text-sm text-gray-500">
                    Сначала сохраните страницу на вкладке «Основное» — после этого можно собирать её из блоков.
                </div>
            </section>

            <div v-if="formError && activeTab === 'main'" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ formError }}
            </div>

            <div v-show="activeTab === 'main'" class="flex flex-wrap items-center gap-3">
                <button
                    type="submit"
                    class="rounded-xl bg-brand-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-600 disabled:opacity-60"
                    :disabled="saving"
                >
                    {{ saving ? 'Сохранение…' : (isEdit ? 'Сохранить' : 'Создать') }}
                </button>
                <RouterLink
                    to="/pages"
                    class="rounded-xl border border-gray-200 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50"
                >
                    К списку
                </RouterLink>
                <span v-if="savedMessage" class="text-sm font-light text-emerald-700">{{ savedMessage }}</span>
            </div>
        </form>
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { onBeforeRouteLeave, useRoute, useRouter } from 'vue-router';
import api from '../api';
import PageBlocksEditor from '../components/PageBlocksEditor.vue';
import VideoLinksEditor from '../components/VideoLinksEditor.vue';

const route = useRoute();
const router = useRouter();

const isEdit = computed(() => Boolean(route.params.id));
const pageLoading = ref(false);
const pageError = ref('');
const saving = ref(false);
const formError = ref('');
const errors = ref({});
const codeTouched = ref(false);
const activeTab = ref('main');
const tagsInput = ref('');

const tabs = [
    { id: 'main', label: 'Основное' },
    { id: 'content', label: 'Содержание' },
];

const site = reactive({ url: '', isSitePage: false });
const initialBlocks = ref([]);
const hasBlocks = ref(false);
const blocksDirty = ref(false);
const blocksEditor = ref(null);
const savedMessage = ref('');
const hasBody = computed(() => String(form.body || '').replace(/<[^>]*>/g, '').trim() !== '');

const form = reactive({
    title: '',
    code: '',
    excerpt: '',
    body: '',
    sort_order: 0,
    is_published: false,
    meta_title: '',
    meta_description: '',
    video_urls: [],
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

function onTitleBlur() {
    if (!isEdit.value && !codeTouched.value && form.title) {
        form.code = slugify(form.title);
    }
}

function parseTagsInput() {
    return tagsInput.value
        .split(',')
        .map((tag) => tag.trim())
        .filter(Boolean);
}

function fillForm(page) {
    site.url = page.url || '';
    initialBlocks.value = page.blocks || [];
    hasBlocks.value = (page.blocks || []).length > 0;
    site.isSitePage = !!page.is_site_page;
    form.title = page.title || '';
    form.code = page.code || '';
    form.excerpt = page.excerpt || '';
    form.body = page.body || '';
    form.sort_order = page.sort_order || 0;
    form.is_published = !!page.is_published;
    form.meta_title = page.meta_title || '';
    form.meta_description = page.meta_description || '';
    form.video_urls = [...(page.video_urls || [])];
    tagsInput.value = (page.tag_names || []).join(', ');
    codeTouched.value = true;
}

async function loadPage() {
    const { data } = await api.get(`/pages/${route.params.id}`);
    fillForm(data.data || data);
}

async function save() {
    saving.value = true;
    formError.value = '';
    errors.value = {};

    const payload = {
        ...form,
        tag_names: parseTagsInput(),
        video_urls: form.video_urls.filter((url) => url && url.trim()),
    };

    try {
        if (isEdit.value) {
            await api.put(`/pages/${route.params.id}`, payload);
            savedMessage.value = 'Сохранено';
            setTimeout(() => { savedMessage.value = ''; }, 2500);
        } else {
            const { data } = await api.post('/pages', payload);
            const created = data.data || data;
            router.push(`/pages/${created.id}/edit?tab=content`);
        }
    } catch (e) {
        errors.value = e.response?.data?.errors || {};
        formError.value = e.response?.data?.message || 'Не удалось сохранить страницу.';
        activeTab.value = 'main';
    } finally {
        saving.value = false;
    }
}

watch(activeTab, (tab) => {
    router.replace({ query: { ...route.query, tab: tab === 'main' ? undefined : tab } });
});

onBeforeRouteLeave(() => {
    if (blocksDirty.value && !window.confirm('Блоки не сохранены. Уйти со страницы без сохранения?')) return false;

    return true;
});

onMounted(async () => {
    pageLoading.value = true;
    pageError.value = '';

    if (route.query.tab === 'content') {
        activeTab.value = 'content';
    }

    try {
        if (isEdit.value) {
            await loadPage();
        }
    } catch (e) {
        pageError.value = e.response?.data?.message || 'Не удалось открыть форму.';
    } finally {
        pageLoading.value = false;
    }
});
</script>
