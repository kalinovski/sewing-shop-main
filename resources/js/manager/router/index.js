import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '../stores/auth';

const router = createRouter({
    history: createWebHistory('/manager'),
    routes: [
        {
            path: '/login',
            name: 'login',
            component: () => import('../pages/LoginPage.vue'),
            meta: { guest: true, title: 'Вход' },
        },
        {
            path: '/',
            component: () => import('../layouts/AdminLayout.vue'),
            meta: { requiresAuth: true },
            children: [
                {
                    path: '',
                    name: 'dashboard',
                    component: () => import('../pages/DashboardPage.vue'),
                    meta: { title: 'Обзор' },
                },
                {
                    path: 'catalog',
                    name: 'catalog',
                    component: () => import('../pages/CatalogPage.vue'),
                    meta: { title: 'Каталог' },
                },
                {
                    path: 'catalog/create',
                    name: 'catalog.create',
                    component: () => import('../pages/ProductFormPage.vue'),
                    meta: { title: 'Новый товар' },
                },
                {
                    path: 'catalog/:id/edit',
                    name: 'catalog.edit',
                    component: () => import('../pages/ProductFormPage.vue'),
                    meta: { title: 'Редактирование товара' },
                },
                {
                    path: 'stats',
                    name: 'stats',
                    component: () => import('../pages/StatsPage.vue'),
                    meta: { title: 'Статистика' },
                },
                {
                    path: 'buyers',
                    name: 'buyers',
                    component: () => import('../pages/BuyersPage.vue'),
                    meta: { title: 'Покупатели' },
                },
                {
                    path: 'health',
                    name: 'health',
                    component: () => import('../pages/HealthPage.vue'),
                    meta: { title: 'Проверка данных' },
                },
                {
                    path: 'analytics',
                    name: 'analytics',
                    component: () => import('../pages/AnalyticsPage.vue'),
                    meta: { title: 'Бизнес-аналитика' },
                },
                {
                    path: 'sanitise',
                    name: 'sanitise',
                    component: () => import('../pages/SanitisePage.vue'),
                    meta: { title: 'Порядок' },
                },
                {
                    path: 'blog',
                    name: 'blog',
                    component: () => import('../pages/BlogPostsPage.vue'),
                    meta: { title: 'Блог' },
                },
                {
                    path: 'blog/create',
                    name: 'blog.create',
                    component: () => import('../pages/BlogPostFormPage.vue'),
                    meta: { title: 'Новый пост' },
                },
                {
                    path: 'blog/:id/edit',
                    name: 'blog.edit',
                    component: () => import('../pages/BlogPostFormPage.vue'),
                    meta: { title: 'Редактирование поста' },
                },
                {
                    path: 'faq',
                    name: 'faq',
                    component: () => import('../pages/FaqPage.vue'),
                    meta: { title: 'FAQ' },
                },
                {
                    path: 'pages',
                    name: 'pages',
                    component: () => import('../pages/PagesPage.vue'),
                    meta: { title: 'Страницы' },
                },
                {
                    path: 'pages/create',
                    name: 'pages.create',
                    component: () => import('../pages/PageFormPage.vue'),
                    meta: { title: 'Новая страница' },
                },
                {
                    path: 'pages/:id/edit',
                    name: 'pages.edit',
                    component: () => import('../pages/PageFormPage.vue'),
                    meta: { title: 'Редактирование страницы' },
                },
                {
                    path: 'shops',
                    name: 'shops',
                    component: () => import('../pages/ShopsPage.vue'),
                    meta: { title: 'Магазины' },
                },
                {
                    path: 'shops/create',
                    name: 'shops.create',
                    component: () => import('../pages/ShopFormPage.vue'),
                    meta: { title: 'Новый магазин' },
                },
                {
                    path: 'shops/:id/edit',
                    name: 'shops.edit',
                    component: () => import('../pages/ShopFormPage.vue'),
                    meta: { title: 'Редактирование магазина' },
                },
                {
                    path: 'gift-cards',
                    name: 'gift-cards',
                    component: () => import('../pages/GiftCardsPage.vue'),
                    meta: { title: 'Сертификаты' },
                },
                {
                    path: 'subscribers',
                    name: 'subscribers',
                    component: () => import('../pages/SubscribersPage.vue'),
                    meta: { title: 'Подписчики' },
                },
                {
                    path: 'seo',
                    name: 'seo',
                    component: () => import('../pages/SeoPage.vue'),
                    meta: { title: 'SEO' },
                },
                {
                    path: 'claims',
                    name: 'claims',
                    component: () => import('../pages/ClaimsPage.vue'),
                    meta: { title: 'Обращения' },
                },
                {
                    path: 'legal',
                    name: 'legal',
                    component: () => import('../pages/LegalPage.vue'),
                    meta: { title: 'Юридические данные' },
                },
                {
                    path: 'settings/:section?',
                    name: 'settings',
                    component: () => import('../pages/SettingsPage.vue'),
                    meta: { title: 'Настройки' },
                },
                {
                    path: 'profile',
                    name: 'profile',
                    component: () => import('../pages/ProfilePage.vue'),
                    meta: { title: 'Профиль' },
                },
            ],
        },
        {
            path: '/:pathMatch(.*)*',
            redirect: '/',
        },
    ],
});

router.beforeEach(async (to) => {
    const auth = useAuthStore();

    if (!auth.bootstrapped) {
        await auth.fetchUser();
    }

    if (to.meta.requiresAuth && !auth.isAuthenticated) {
        return { name: 'login', query: { redirect: to.fullPath } };
    }

    if (to.meta.guest && auth.isAuthenticated) {
        return { name: 'dashboard' };
    }

    document.title = `${to.meta.title || 'Manager'} — Manager`;

    return true;
});

export default router;
