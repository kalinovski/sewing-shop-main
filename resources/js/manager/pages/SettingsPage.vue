<template>
    <div class="max-w-6xl">
        <div>
            <h1 class="text-2xl font-semibold text-brand-900">Настройки</h1>
            <p class="mt-1 text-sm font-light text-gray-500">{{ currentItem.hint }}</p>
        </div>

        <div class="mt-6 grid grid-cols-[minmax(0,1fr)] items-start gap-6 lg:grid-cols-[220px_minmax(0,1fr)]">
            <!-- Left panel: sections of the settings -->
            <nav class="min-w-0 lg:sticky lg:top-6">
                <div class="flex gap-1 overflow-x-auto pb-1 lg:flex-col lg:gap-4 lg:overflow-visible lg:pb-0">
                    <div v-for="group in menu" :key="group.title" class="flex shrink-0 gap-1 lg:flex-col">
                        <div class="hidden px-3 pb-1 text-[11px] font-normal uppercase tracking-wider text-gray-400 lg:block">{{ group.title }}</div>
                        <RouterLink
                            v-for="item in group.items"
                            :key="item.id"
                            :to="{ name: 'settings', params: { section: item.id } }"
                            class="flex items-center gap-2.5 whitespace-nowrap rounded-xl px-3 py-2 text-sm font-light transition"
                            :class="section === item.id ? 'bg-brand-700 text-white' : 'text-gray-600 hover:bg-gray-100'"
                        >
                            <UiIcon :name="item.icon" size="h-4 w-4" />
                            {{ item.label }}
                        </RouterLink>
                    </div>
                </div>
            </nav>

            <div class="min-w-0">
                <p v-if="loading && (section === 'sales' || section === 'promo')" class="text-sm text-gray-500">Загрузка…</p>

                <section v-else-if="section === 'sales'" class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="text-sm font-semibold text-brand-900">Продажа на сайте</h2>
                    <label class="mt-4 flex cursor-pointer items-start gap-4">
                        <button
                            type="button"
                            role="switch"
                            :aria-checked="form.sales_enabled"
                            class="relative mt-0.5 inline-flex h-7 w-12 shrink-0 rounded-full transition-colors"
                            :class="form.sales_enabled ? 'bg-brand-700' : 'bg-gray-300'"
                            @click="form.sales_enabled = !form.sales_enabled"
                        >
                            <span
                                class="absolute top-1 h-5 w-5 rounded-full bg-white shadow transition-all"
                                :class="form.sales_enabled ? 'left-6' : 'left-1'"
                            />
                        </button>
                        <span>
                            <span class="block text-sm font-medium text-gray-800">
                                {{ form.sales_enabled ? 'Включена: корзина и оформление заказа' : 'Выключена: только «Купить на Etsy»' }}
                            </span>
                            <span class="mt-1 block text-sm text-gray-500">
                                Включено — на сайте работает корзина: добавление, подсчёт суммы, оформление заказа.
                                Выключено — корзина скрыта, у товаров остаётся только кнопка «Buy on Etsy».
                            </span>
                        </span>
                    </label>

                    <div
                        class="mt-4 rounded-xl px-4 py-3 text-sm"
                        :class="paymentsConnected ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800'"
                    >
                        <template v-if="paymentsConnected">Онлайн-оплата подключена.</template>
                        <template v-else>
                            Онлайн-оплата пока не подключена: оформление заказа доходит до кнопки «Pay» и останавливается,
                            покупателю предлагается купить на Etsy.
                        </template>
                    </div>

                    <div class="mt-6 border-t border-gray-100 pt-5">
                        <h3 class="text-sm font-semibold text-brand-900">Доступ к сайту</h3>
                        <label class="mt-4 flex cursor-pointer items-start gap-4">
                            <button
                                type="button"
                                role="switch"
                                :aria-checked="form.site_closed"
                                class="relative mt-0.5 inline-flex h-7 w-12 shrink-0 rounded-full transition-colors"
                                :class="form.site_closed ? 'bg-amber-600' : 'bg-gray-300'"
                                @click="form.site_closed = !form.site_closed"
                            >
                                <span class="absolute top-1 h-5 w-5 rounded-full bg-white shadow transition-all" :class="form.site_closed ? 'left-6' : 'left-1'" />
                            </button>
                            <span>
                                <span class="block text-sm font-normal text-gray-800">
                                    {{ form.site_closed ? 'Сайт закрыт: посетители видят «Coming soon»' : 'Сайт открыт для всех' }}
                                </span>
                                <span class="mt-1 block text-sm font-light text-gray-500">
                                    Закрыт — вместо сайта страница «Coming soon» со ссылками на оба магазина Etsy; поисковики её не индексируют.
                                    Админка и ссылки на скачивание файлов для покупателей работают как обычно.
                                </span>
                            </span>
                        </label>

                        <div v-if="savedSiteClosed" class="mt-4 rounded-xl border border-gray-200 px-4 py-3">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <span class="text-sm text-gray-800">Ссылка на полную версию сайта</span>
                                <span class="text-xs font-light text-gray-500">действует 12 часов; открывший её браузер видит сайт до конца этого срока</span>
                            </div>
                            <div v-if="preview.url" class="mt-3 flex flex-wrap items-center gap-2">
                                <input :value="preview.url" readonly class="min-w-0 flex-1 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-700" @focus="$event.target.select()" />
                                <a :href="preview.url" target="_blank" rel="noopener" class="rounded-lg bg-brand-700 px-3 py-2 text-sm text-white hover:bg-brand-600">Открыть сайт</a>
                                <button type="button" class="rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50" @click="copyPreview">{{ preview.copied ? 'Скопировано' : 'Копировать' }}</button>
                            </div>
                            <p v-if="preview.url" class="mt-2 text-xs font-light text-gray-500">Действует до {{ preview.until }}.</p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <button type="button" class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50" :disabled="preview.busy" @click="makePreview">
                                    {{ preview.url ? 'Новая ссылка' : 'Получить ссылку' }}
                                </button>
                                <button type="button" class="rounded-lg px-3 py-1.5 text-sm font-light text-gray-500 hover:text-red-700" :disabled="preview.busy" @click="resetPreview">Отозвать все ссылки</button>
                            </div>
                            <p v-if="preview.note" class="mt-2 text-xs text-gray-600">{{ preview.note }}</p>
                        </div>
                        <p v-else-if="form.site_closed" class="mt-3 text-xs font-light text-amber-700">Сохраните настройки — после этого появится ссылка для входа на сайт.</p>
                    </div>

                <p v-if="message" class="mt-4 text-sm text-emerald-700">{{ message }}</p>
                <p v-if="error" class="mt-4 text-sm text-red-600">{{ error }}</p>
                <button
                    type="button"
                    class="mt-5 rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-normal text-white hover:bg-brand-600"
                    :disabled="saving"
                    @click="save"
                >
                    {{ saving ? 'Сохранение…' : 'Сохранить' }}
                </button>
                </section>

                <section v-else-if="section === 'promo'" class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="text-sm font-semibold text-brand-900">Промо-фото товаров</h2>
                    <p class="mt-1 text-sm font-light text-gray-500">
                        Инструкция для Gemini: по ней кнопка «Промо-фото» на вкладке «Медиа» товара перерисовывает отмеченные картинки.
                        Формат берётся из текста: «9:16», «4 на 5», «рилс», «сторис»… Если формат не указан — квадрат 1:1.
                    </p>
                    <div class="mt-3 flex flex-wrap gap-1.5">
                        <button
                            v-for="tab in promptTabs"
                            :key="tab.id"
                            type="button"
                            class="rounded-full border px-3 py-1 text-xs font-light"
                            :class="promptTab === tab.id ? 'border-brand-700 bg-brand-700 text-white' : 'border-gray-200 text-gray-600 hover:border-brand-500'"
                            @click="promptTab = tab.id"
                        >
                            {{ tab.label }}<span v-if="tab.own" class="ml-1 opacity-70">· свой</span>
                        </button>
                    </div>
                    <p v-if="promptTab !== 'common'" class="mt-2 text-xs font-light text-gray-500">
                        Для товаров этого магазина. Пустое поле — используется общий промпт.
                        <button
                            v-if="!currentPrompt.trim()"
                            type="button"
                            class="ml-1 text-brand-700 hover:underline"
                            @click="currentPrompt = form.cover_style_prompt"
                        >Скопировать общий, чтобы править</button>
                        <button
                            v-else
                            type="button"
                            class="ml-1 text-brand-700 hover:underline"
                            @click="currentPrompt = ''"
                        >Очистить — снова общий</button>
                    </p>
                    <textarea
                        v-model="currentPrompt"
                        :placeholder="promptTab === 'common' ? '' : 'Используется общий промпт'"
                        rows="12"
                        class="mt-2 w-full rounded-xl border border-gray-200 px-3.5 py-2.5 font-mono text-xs font-light leading-relaxed outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
                    ></textarea>
                    <div class="mt-1.5 flex flex-wrap items-center justify-between gap-2 text-xs font-light text-gray-500">
                        <span>Сейчас формат: <span class="text-gray-800">{{ aspectRatio }}</span><span v-if="aspectRatioUnsaved"> (после сохранения)</span></span>
                        <button type="button" class="text-brand-700 hover:underline" @click="currentPrompt = defaultPrompt">Вернуть стандартный промпт</button>
                    </div>
                    <p class="mt-1 text-xs font-light text-gray-500">
                        <span class="font-mono text-gray-700">{shadows}</span> — при каждой генерации подставляется случайный вид теней (широкая полоса солнца, большие мягкие тени, тюль, градиент…). Уберите его, если нужны одинаковые тени.
                    </p>

                <p v-if="message" class="mt-4 text-sm text-emerald-700">{{ message }}</p>
                <p v-if="error" class="mt-4 text-sm text-red-600">{{ error }}</p>
                <button
                    type="button"
                    class="mt-5 rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-normal text-white hover:bg-brand-600"
                    :disabled="saving"
                    @click="save"
                >
                    {{ saving ? 'Сохранение…' : 'Сохранить' }}
                </button>
                </section>

                <section v-else-if="section === 'contacts'" class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                    <ContactsSettings />
                </section>

                <section v-else-if="section === 'footer'" class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                    <FooterMenuSettings />
                </section>

                <section v-else-if="section === 'categories'" class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                    <CategoriesEditor />
                </section>

                <section v-else-if="section === 'collections'" class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                    <CollectionsDictionary />
                </section>

                <ShopsPage v-else-if="section === 'shops'" embedded />

                <LegalPage v-else-if="section === 'legal'" embedded />
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import api from '../api';
import CollectionsDictionary from '../components/CollectionsDictionary.vue';
import CategoriesEditor from '../components/CategoriesEditor.vue';
import ContactsSettings from '../components/ContactsSettings.vue';
import FooterMenuSettings from '../components/FooterMenuSettings.vue';
import LegalPage from './LegalPage.vue';
import ShopsPage from './ShopsPage.vue';
import { useRoute } from 'vue-router';
import UiIcon from '../components/UiIcon.vue';

const route = useRoute();
const menu = [
    {
        title: 'Магазин',
        items: [
            { id: 'sales', label: 'Продажа на сайте', icon: 'cart', hint: 'Корзина, оформление заказа и онлайн-оплата.' },
            { id: 'promo', label: 'Промо-фото', icon: 'image', hint: 'Инструкция для генерации промо-фото товаров.' },
            { id: 'contacts', label: 'Контакты', icon: 'contact', hint: 'Email, телефон, адрес, соцсети и темы контактной формы.' },
            { id: 'footer', label: 'Меню в подвале', icon: 'layers', hint: 'Колонки и ссылки в подвале сайта.' },
        ],
    },
    {
        title: 'Компания',
        items: [
            { id: 'shops', label: 'Магазины', icon: 'store', hint: 'Студии на главной: название, описание, слоган, CTA и фото.' },
            { id: 'legal', label: 'Юридические данные', icon: 'scale', hint: 'Реквизиты продавца для условий продажи, политики конфиденциальности и согласий при оформлении заказа.' },
        ],
    },
    {
        title: 'Справочники',
        items: [
            { id: 'categories', label: 'Категории', icon: 'grid', hint: 'Разделы магазина: названия, порядок, фото на главной.' },
            { id: 'collections', label: 'Коллекции', icon: 'library', hint: 'Серии товаров, выбираются в форме товара.' },
        ],
    },
];
const menuItems = menu.flatMap((group) => group.items);
const section = computed(() => (menuItems.some((item) => item.id === route.params.section) ? route.params.section : 'sales'));
const currentItem = computed(() => menuItems.find((item) => item.id === section.value));

const loading = ref(true);
const saving = ref(false);
const message = ref('');
const error = ref('');
const paymentsConnected = ref(false);
const form = reactive({ sales_enabled: false, site_closed: false, cover_style_prompt: '' });
const savedSiteClosed = ref(false);
const preview = reactive({ url: '', until: '', busy: false, copied: false, note: '' });

async function makePreview() {
    preview.busy = true;
    preview.note = '';
    try {
        const { data } = await api.post('/settings/preview-link');
        preview.url = data.url;
        preview.until = new Date(data.expires_at).toLocaleString('ru-RU', { day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' });
        preview.copied = false;
    } catch {
        preview.note = 'Не удалось получить ссылку.';
    } finally {
        preview.busy = false;
    }
}

async function copyPreview() {
    try {
        await navigator.clipboard.writeText(preview.url);
        preview.copied = true;
    } catch {
        preview.note = 'Скопируйте ссылку из поля вручную.';
    }
}

async function resetPreview() {
    if (!window.confirm('Отозвать все выданные ссылки? Все браузеры, которые сейчас видят сайт, снова увидят «Coming soon».')) {
        return;
    }
    preview.busy = true;
    try {
        const { data } = await api.post('/settings/preview-link/reset');
        preview.url = '';
        preview.note = data.message;
    } catch {
        preview.note = 'Не удалось отозвать ссылки.';
    } finally {
        preview.busy = false;
    }
}

const defaultPrompt = ref('');
const savedPrompt = ref('');

// Same rule as the server (CoverStyler::aspectRatioFrom): a named ratio, reels/stories → 9:16, otherwise square.
const shops = ref([]);
const shopPrompts = reactive({});
const savedShopPrompts = ref('{}');
const promptTab = ref('common');
const promptTabs = computed(() => [
    { id: 'common', label: 'Общий', own: false },
    ...shops.value.map((shop) => ({ id: shop.id, label: shop.name, own: !!(shopPrompts[shop.id] || '').trim() })),
]);
const currentPrompt = computed({
    get: () => (promptTab.value === 'common' ? form.cover_style_prompt : shopPrompts[promptTab.value] || ''),
    set: (value) => {
        if (promptTab.value === 'common') {
            form.cover_style_prompt = value;
        } else {
            shopPrompts[promptTab.value] = value;
        }
    },
});
// The prompt that will actually be used on the selected tab.
const effectivePrompt = computed(() => currentPrompt.value.trim() || form.cover_style_prompt);

const RATIOS = ['1:1', '2:3', '3:2', '3:4', '4:3', '4:5', '5:4', '9:16', '16:9', '21:9'];
const aspectRatio = computed(() => {
    const text = effectivePrompt.value || '';
    for (const m of text.matchAll(/(?:^|[^\d])(\d{1,2})\s*(?::|x|х|×|\/|на|by|to)\s*(\d{1,2})(?!\d)/giu)) {
        const ratio = `${Number(m[1])}:${Number(m[2])}`;
        if (RATIOS.includes(ratio)) {
            return ratio;
        }
    }
    const lower = text.toLowerCase();
    if (/\b(reels?|stories|story|tiktok|shorts)\b|рилс|сторис|вертикал/u.test(lower)) {
        return '9:16';
    }
    if (/\b(landscape|horizontal|widescreen)\b|горизонтал|альбомн/u.test(lower)) {
        return '16:9';
    }
    return '1:1';
});
const aspectRatioUnsaved = computed(
    () => form.cover_style_prompt !== savedPrompt.value || JSON.stringify(shopPrompts) !== savedShopPrompts.value,
);

function apply(data) {
    form.sales_enabled = !!data.settings.sales_enabled;
    form.site_closed = !!data.settings.site_closed;
    savedSiteClosed.value = form.site_closed;
    form.cover_style_prompt = data.settings.cover_style_prompt || data.cover_default_prompt || '';
    savedPrompt.value = form.cover_style_prompt;
    defaultPrompt.value = data.cover_default_prompt || '';
    shops.value = data.cover_shops || [];
    const own = data.settings.cover_style_prompts_by_shop || {};
    for (const shop of shops.value) {
        shopPrompts[shop.id] = own[shop.id] || '';
    }
    savedShopPrompts.value = JSON.stringify(shopPrompts);
    paymentsConnected.value = !!data.payments_connected;
}

onMounted(async () => {
    try {
        const { data } = await api.get('/settings');
        apply(data);
    } catch (e) {
        error.value = 'Не удалось загрузить настройки';
    } finally {
        loading.value = false;
    }
});

async function save() {
    saving.value = true;
    message.value = '';
    error.value = '';

    try {
        const { data } = await api.put('/settings', { ...form, cover_style_prompts_by_shop: { ...shopPrompts } });
        apply(data);
        message.value = data.message;
    } catch (e) {
        error.value = 'Не удалось сохранить настройки';
    } finally {
        saving.value = false;
    }
}
</script>
