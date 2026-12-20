<template>
    <div class="min-h-screen lg:flex">
        <aside
            class="fixed inset-y-0 left-0 z-40 w-72 shrink-0 -translate-x-full border-r border-gray-200 bg-white transition-[transform,width] lg:static lg:translate-x-0"
            :class="{ 'translate-x-0': sidebarOpen, 'lg:w-16': collapsed }"
        >
            <div class="flex h-16 items-center gap-3 border-b border-gray-100 px-6" :class="{ 'lg:justify-center lg:px-0': collapsed }">
                <img :src="logoUrl" alt="" class="h-9 w-9 rounded-xl" width="36" height="36">
                <div :class="{ 'lg:hidden': collapsed }">
                    <div class="text-sm font-semibold text-brand-900">Manager</div>
                    <div class="text-xs text-gray-500">Beginner Sewing Studio</div>
                </div>
            </div>

            <nav class="space-y-1 p-4" :class="{ 'lg:p-2': collapsed }">
                <template v-for="item in nav" :key="item.to || item.label">
                    <!-- A group: its title opens and closes the list; open by itself while one of its pages is shown. -->
                    <template v-if="item.children">
                        <button
                            type="button"
                            class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-gray-600 transition hover:bg-brand-50 hover:text-brand-700"
                            :class="{ '!text-brand-700': isGroupActive(item), 'lg:hidden': collapsed }"
                            :aria-expanded="isGroupOpen(item)"
                            @click="toggleGroup(item)"
                        >
                            <UiIcon :name="item.icon" />
                            <span class="flex-1 text-left">{{ item.label }}</span>
                            <span
                                v-if="!isGroupOpen(item) && groupBadge(item)"
                                class="ml-auto rounded-full bg-red-500 px-1.5 py-0.5 text-[10px] font-semibold leading-none text-white"
                            >{{ groupBadge(item) }}</span>
                            <UiIcon name="chevron" size="h-4 w-4 text-gray-400 transition-transform" :class="isGroupOpen(item) ? 'rotate-90' : ''" />
                        </button>
                        <div v-show="isGroupOpen(item) || collapsed" class="space-y-1" :class="collapsed ? '' : 'ml-4 border-l border-gray-100 pl-2'">
                            <RouterLink
                                v-for="child in item.children"
                                :key="child.to"
                                :to="child.to"
                                class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium text-gray-600 transition hover:bg-brand-50 hover:text-brand-700"
                                :class="{ '!bg-brand-50 !text-brand-700': isNavActive(child), 'lg:justify-center lg:px-0': collapsed }"
                                :title="collapsed ? `${item.label}: ${child.label}` : undefined"
                            >
                                <UiIcon :name="child.icon" />
                                <span :class="{ 'lg:hidden': collapsed }">{{ child.label }}</span>
                                <span
                                    v-if="child.badge && badges[child.badge]"
                                    class="ml-auto rounded-full bg-red-500 px-1.5 py-0.5 text-[10px] font-semibold leading-none text-white"
                                    :class="{ 'lg:hidden': collapsed }"
                                    :title="`Открытых: ${badges[child.badge]}`"
                                >{{ badges[child.badge] }}</span>
                            </RouterLink>
                        </div>
                    </template>
                    <RouterLink
                        v-else
                        :to="item.to"
                        class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-gray-600 transition hover:bg-brand-50 hover:text-brand-700"
                        :class="{ '!bg-brand-50 !text-brand-700': isNavActive(item), 'lg:justify-center lg:px-0': collapsed }"
                        :title="collapsed ? item.label : undefined"
                    >
                        <UiIcon :name="item.icon" />
                        <span :class="{ 'lg:hidden': collapsed }">{{ item.label }}</span>
                        <span
                            v-if="item.badge && badges[item.badge]"
                            class="ml-auto rounded-full bg-red-500 px-1.5 py-0.5 text-[10px] font-semibold leading-none text-white"
                            :class="{ 'lg:hidden': collapsed }"
                            :title="`Открытых: ${badges[item.badge]}`"
                        >{{ badges[item.badge] }}</span>
                    </RouterLink>
                </template>
            </nav>
        </aside>

        <div
            v-if="sidebarOpen"
            class="fixed inset-0 z-30 bg-black/30 lg:hidden"
            @click="sidebarOpen = false"
        ></div>

        <div class="min-w-0 flex-1">
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-gray-200 bg-white/90 px-4 backdrop-blur sm:px-6">
                <button
                    type="button"
                    class="inline-flex rounded-lg border border-gray-200 p-2 text-gray-600 lg:hidden"
                    @click="sidebarOpen = !sidebarOpen"
                >
                    Меню
                </button>

                <div class="hidden items-center gap-3 text-sm text-gray-500 lg:flex">
                    <button
                        type="button"
                        class="rounded-lg border border-gray-200 px-2.5 py-1.5 text-gray-600 hover:bg-gray-50"
                        :title="collapsed ? 'Развернуть меню' : 'Свернуть меню'"
                        :aria-label="collapsed ? 'Развернуть меню' : 'Свернуть меню'"
                        @click="toggleCollapsed"
                    >{{ collapsed ? '»' : '«' }}</button>
                    Админ-панель
                </div>

                <div class="flex items-center gap-3">
                    <RouterLink
                        to="/profile"
                        class="rounded-xl px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                    >
                        {{ auth.user?.name }}
                    </RouterLink>
                    <button
                        type="button"
                        class="rounded-xl border border-gray-200 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                        @click="onLogout"
                    >
                        Выйти
                    </button>
                </div>
            </header>

            <main class="p-4 sm:p-6 lg:p-8">
                <RouterView v-slot="{ Component, route }">
                    <!-- A new product id is a new page: ‹ › on the product page must reload the form. -->
                    <component :is="Component" :key="route.name === 'catalog.edit' ? route.path : route.name" />
                </RouterView>
            </main>
        </div>
    </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import api from '../api';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import UiIcon from '../components/UiIcon.vue';

const auth = useAuthStore();
const route = useRoute();
const router = useRouter();
const sidebarOpen = ref(false);
// Desktop menu folded to icons, so wide pages (the product form) get the room; remembered in this browser.
const collapsed = ref(localStorage.getItem('manager.sidebarCollapsed') === '1');
function toggleCollapsed() {
    collapsed.value = !collapsed.value;
    localStorage.setItem('manager.sidebarCollapsed', collapsed.value ? '1' : '0');
}
const logoUrl = '/favicon.svg';

const nav = [
    { to: '/', label: 'Обзор', icon: 'dashboard', exact: true },
    { to: '/catalog', label: 'Каталог', icon: 'bag' },
    {
        label: 'Данные',
        icon: 'chart',
        children: [
            { to: '/stats', label: 'Статистика', icon: 'chart', exact: true },
            { to: '/analytics', label: 'Бизнес-аналитика', icon: 'trend', exact: true },
            { to: '/sanitise', label: 'Порядок', icon: 'checklist', exact: true },
            { to: '/health', label: 'Проверка данных', icon: 'pulse', exact: true },
        ],
    },
    {
        label: 'Содержание',
        icon: 'layers',
        children: [
            { to: '/blog', label: 'Блог', icon: 'pen' },
            { to: '/pages', label: 'Страницы', icon: 'page' },
            { to: '/faq', label: 'FAQ', icon: 'help', exact: true },
            { to: '/seo', label: 'SEO', icon: 'search', exact: true },
        ],
    },
    {
        label: 'Клиенты',
        icon: 'users',
        children: [
            { to: '/buyers', label: 'Покупатели', icon: 'user', exact: true },
            { to: '/claims', label: 'Обращения', icon: 'inbox', exact: true, badge: 'claims' },
            { to: '/subscribers', label: 'Подписчики', icon: 'mail', exact: true },
            { to: '/gift-cards', label: 'Сертификаты', icon: 'gift', exact: true },
        ],
    },
    { to: '/settings', label: 'Настройки', icon: 'settings', also: ['/shops'] },
    { to: '/profile', label: 'Профиль', icon: 'user', exact: true },
];

// Open customer claims in the menu (refreshed on navigation and after actions on «Обращения»).
const badges = reactive({ claims: 0 });
async function loadBadges() {
    try {
        const { data } = await api.get('/claims/summary');
        badges.claims = data.open || 0;
    } catch {
        // The badge is a hint only.
    }
}
function onClaimsChanged(event) {
    badges.claims = event.detail?.open ?? badges.claims;
}
onMounted(() => {
    loadBadges();
    window.addEventListener('manager:claims-changed', onClaimsChanged);
});
onBeforeUnmount(() => window.removeEventListener('manager:claims-changed', onClaimsChanged));
watch(() => route.name, loadBadges);

// Groups the user opened or closed by hand (remembered in this browser); otherwise open while one of its pages is shown.
const groupState = reactive(JSON.parse(localStorage.getItem('manager.navGroups') || '{}'));
function isGroupActive(item) {
    return item.children.some((child) => isNavActive(child));
}
function groupBadge(item) {
    return item.children.reduce((sum, child) => sum + (child.badge ? badges[child.badge] || 0 : 0), 0);
}
function isGroupOpen(item) {
    return isGroupActive(item) || groupState[item.label] === true;
}
function toggleGroup(item) {
    groupState[item.label] = !isGroupOpen(item);
    localStorage.setItem('manager.navGroups', JSON.stringify(groupState));
}

function isNavActive(item) {
    const path = route.path.replace(/\/$/, '') || '/';

    if (item.exact) {
        return path === item.to;
    }

    // «also»: other paths shown under this item (shop forms live under Настройки → Магазины).
    return [item.to, ...(item.also || [])].some((to) => path === to || path.startsWith(`${to}/`));
}

async function onLogout() {
    await auth.logout();
    router.push({ name: 'login' });
}
</script>
