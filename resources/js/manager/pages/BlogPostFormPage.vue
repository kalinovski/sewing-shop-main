<template>
    <div class="mx-auto max-w-6xl space-y-6">
        <div>
            <RouterLink to="/blog" class="text-sm font-medium text-brand-600 hover:text-brand-700">← К блогу</RouterLink>
            <h1 class="mt-2 text-2xl font-semibold text-brand-900">
                {{ isEdit ? 'Редактирование поста' : 'Новый пост' }}
            </h1>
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
                            class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                            @input="codeTouched = true"
                        >
                        <p v-if="errors.code" class="mt-1.5 text-sm text-red-600">{{ errors.code[0] }}</p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700" for="blog_category_id">Категория</label>
                        <select
                            id="blog_category_id"
                            v-model="form.blog_category_id"
                            class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500"
                        >
                            <option value="">Без категории</option>
                            <option v-for="category in categories" :key="category.id" :value="String(category.id)">
                                {{ category.name }}
                            </option>
                        </select>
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
                        <label class="mb-1.5 block text-sm font-medium text-gray-700">Текст поста</label>
                        <RichTextEditor v-model="form.body" />
                        <p v-if="errors.body" class="mt-1.5 text-sm text-red-600">{{ errors.body[0] }}</p>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-sm font-medium text-gray-700" for="tags">Теги</label>
                        <input
                            id="tags"
                            v-model="tagsInput"
                            type="text"
                            placeholder="sewing, tutorial, beginner"
                            class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                        >
                        <p class="mt-1.5 text-xs text-gray-500">Через запятую. Новые теги создаются автоматически.</p>
                    </div>

                    <div class="sm:col-span-2">
                        <VideoLinksEditor v-model="form.video_urls" />
                        <p v-if="errors['video_urls.0']" class="mt-1.5 text-sm text-red-600">{{ errors['video_urls.0'][0] }}</p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700" for="read_time_minutes">Время чтения (мин)</label>
                        <input
                            id="read_time_minutes"
                            v-model.number="form.read_time_minutes"
                            type="number"
                            min="1"
                            class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                        >
                    </div>

                    <div class="flex items-end">
                        <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                            <input v-model="form.is_published" type="checkbox" class="rounded border-gray-300">
                            Опубликован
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

            <section v-show="activeTab === 'media'" class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                <MediaManager
                    v-if="isEdit"
                    :api-base="`/blog-posts/${route.params.id}`"
                />
                <div v-else class="rounded-2xl border border-dashed border-gray-300 bg-gray-50 p-8 text-center text-sm text-gray-500">
                    Сначала сохраните пост — после этого можно будет добавлять фото и видео.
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
                    {{ saving ? 'Сохранение…' : (isEdit ? 'Сохранить' : 'Создать') }}
                </button>
                <RouterLink
                    to="/blog"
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
import RichTextEditor from '../components/RichTextEditor.vue';
import VideoLinksEditor from '../components/VideoLinksEditor.vue';

const route = useRoute();
const router = useRouter();

const isEdit = computed(() => Boolean(route.params.id));
const pageLoading = ref(false);
const pageError = ref('');
const saving = ref(false);
const formError = ref('');
const errors = ref({});
const categories = ref([]);
const codeTouched = ref(false);
const activeTab = ref('main');
const tagsInput = ref('');

const tabs = [
    { id: 'main', label: 'Основное' },
    { id: 'media', label: 'Медиа' },
];

const form = reactive({
    title: '',
    code: '',
    excerpt: '',
    body: '',
    blog_category_id: '',
    read_time_minutes: null,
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

function fillForm(post) {
    form.title = post.title || '';
    form.code = post.code || '';
    form.excerpt = post.excerpt || '';
    form.body = post.body || '';
    form.blog_category_id = post.blog_category_id ? String(post.blog_category_id) : '';
    form.read_time_minutes = post.read_time_minutes;
    form.is_published = !!post.is_published;
    form.meta_title = post.meta_title || '';
    form.meta_description = post.meta_description || '';
    form.video_urls = [...(post.video_urls || [])];
    tagsInput.value = (post.tag_names || []).join(', ');
    codeTouched.value = true;
}

async function loadMeta() {
    const { data } = await api.get('/blog/meta');
    categories.value = data.categories || [];
}

async function loadPost() {
    const { data } = await api.get(`/blog-posts/${route.params.id}`);
    fillForm(data.data || data);
}

async function save() {
    saving.value = true;
    formError.value = '';
    errors.value = {};

    const payload = {
        ...form,
        blog_category_id: form.blog_category_id ? Number(form.blog_category_id) : null,
        read_time_minutes: form.read_time_minutes || null,
        tag_names: parseTagsInput(),
        video_urls: form.video_urls.filter((url) => url && url.trim()),
    };

    try {
        if (isEdit.value) {
            await api.put(`/blog-posts/${route.params.id}`, payload);
            router.push('/blog');
        } else {
            const { data } = await api.post('/blog-posts', payload);
            const created = data.data || data;
            router.push(`/blog/${created.id}/edit`);
        }
    } catch (e) {
        errors.value = e.response?.data?.errors || {};
        formError.value = e.response?.data?.message || 'Не удалось сохранить пост.';
        activeTab.value = 'main';
    } finally {
        saving.value = false;
    }
}

onMounted(async () => {
    pageLoading.value = true;
    pageError.value = '';

    if (route.query.tab === 'media') {
        activeTab.value = 'media';
    }

    try {
        await loadMeta();

        if (isEdit.value) {
            await loadPost();
        }
    } catch (e) {
        pageError.value = e.response?.data?.message || 'Не удалось открыть форму.';
    } finally {
        pageLoading.value = false;
    }
});
</script>
