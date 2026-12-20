import api from './api';

// The catalog's current order (search + filters) as a list of product ids, for «‹ ›» on the product page.
// A snapshot: editing a product changes its updated_at, and the order must not shift while browsing.
const KEY = 'manager.catalog.order.v1';

export async function rememberCatalogOrder(params) {
    try {
        const { data } = await api.get('/products', { params: { ...params, ids_only: 1 } });
        localStorage.setItem(KEY, JSON.stringify({ ids: data.ids || [], searched: !!params.q }));
    } catch {
        // Browsing simply isn't offered then.
    }
}

export async function catalogOrder() {
    try {
        const saved = JSON.parse(localStorage.getItem(KEY) || 'null');
        if (saved && Array.isArray(saved.ids)) {
            return saved;
        }
    } catch {
        // fall through
    }

    // Never opened the catalog in this browser: the whole catalog in its default order.
    await rememberCatalogOrder({});

    return JSON.parse(localStorage.getItem(KEY) || '{"ids":[]}');
}
