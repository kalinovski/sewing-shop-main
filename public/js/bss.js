document.addEventListener('DOMContentLoaded', () => {
    const burger = document.querySelector('[data-bss-burger]');
    const links = document.querySelector('[data-bss-links]');

    if (burger && links) {
        burger.addEventListener('click', () => {
            const open = links.classList.toggle('is-open');
            burger.setAttribute('aria-expanded', open ? 'true' : 'false');
            const icon = burger.querySelector('[data-lucide]');
            if (icon) {
                icon.setAttribute('data-lucide', open ? 'x' : 'menu');
                if (window.lucide?.createIcons) {
                    window.lucide.createIcons();
                }
            }
        });
    }

    if (window.lucide?.createIcons) {
        window.lucide.createIcons();
    }

    initProductGallery();
    initShopLoadMore();
});

function initShopLoadMore() {
    const wrapper = document.querySelector('[data-bss-shop-load-more]');
    const grid = document.querySelector('[data-bss-shop-grid]');
    const countEl = document.querySelector('[data-bss-shop-count]');

    if (!wrapper || !grid) {
        return;
    }

    const button = wrapper.querySelector('[data-bss-shop-load-more-btn]');
    const baseUrl = wrapper.dataset.url;
    let page = parseInt(wrapper.dataset.page || '2', 10);
    const defaultLabel = button?.textContent?.trim() || 'Load more items';

    button?.addEventListener('click', async () => {
        if (!button || button.disabled) {
            return;
        }

        button.disabled = true;
        button.textContent = 'Loading…';

        const url = new URL(baseUrl, window.location.origin);
        url.searchParams.set('page', String(page));

        const currentParams = new URLSearchParams(window.location.search);
        ['category', 'level', 'sort', 'q'].forEach((key) => {
            const value = currentParams.get(key);
            if (value) {
                url.searchParams.set(key, value);
            }
        });

        try {
            const response = await fetch(url, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) {
                throw new Error('Failed to load more items');
            }

            const data = await response.json();
            grid.insertAdjacentHTML('beforeend', data.html);

            if (countEl && typeof data.total === 'number') {
                countEl.textContent = `${data.total} patterns`;
            }

            if (data.has_more && data.next_page) {
                page = data.next_page;
                wrapper.dataset.page = String(page);
                button.disabled = false;
                button.textContent = defaultLabel;
            } else {
                wrapper.remove();
            }

            if (window.lucide?.createIcons) {
                window.lucide.createIcons();
            }
        } catch (error) {
            button.disabled = false;
            button.textContent = defaultLabel;
        }
    });
}

function initProductGallery() {
    const gallery = document.querySelector('[data-bss-product-gallery]');
    if (!gallery) {
        return;
    }

    const mainImg = gallery.querySelector('[data-bss-gallery-main]');
    const thumbs = [...gallery.querySelectorAll('[data-bss-gallery-thumb]')];
    const prevBtn = gallery.querySelector('[data-bss-gallery-prev]');
    const nextBtn = gallery.querySelector('[data-bss-gallery-next]');

    if (!mainImg || thumbs.length === 0) {
        return;
    }

    let current = thumbs.findIndex((thumb) => thumb.classList.contains('is-active'));
    if (current < 0) {
        current = 0;
    }

    const show = (index) => {
        current = (index + thumbs.length) % thumbs.length;
        const thumb = thumbs[current];
        const thumbImg = thumb.querySelector('img');

        if (!thumbImg) {
            return;
        }

        mainImg.src = thumbImg.src;
        mainImg.alt = thumbImg.alt;

        thumbs.forEach((item, itemIndex) => {
            const active = itemIndex === current;
            item.classList.toggle('is-active', active);
            item.setAttribute('aria-current', active ? 'true' : 'false');
        });
    };

    thumbs.forEach((thumb, index) => {
        thumb.addEventListener('click', () => show(index));
    });

    prevBtn?.addEventListener('click', () => show(current - 1));
    nextBtn?.addEventListener('click', () => show(current + 1));

    gallery.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            show(current - 1);
        }

        if (event.key === 'ArrowRight') {
            event.preventDefault();
            show(current + 1);
        }
    });
}
