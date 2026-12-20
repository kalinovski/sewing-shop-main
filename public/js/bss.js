document.addEventListener('DOMContentLoaded', () => {
    const t = (s, vars = {}) => Object.entries(vars).reduce((out, [k, v]) => out.replaceAll(':' + k, v), (window.ST?.i18n?.[s]) ?? s);
    const burger = document.querySelector('[data-bss-burger]');
    const links = document.querySelector('[data-bss-links]');

    if (burger && links) {
        burger.addEventListener('click', () => {
            const open = links.classList.toggle('is-open');
            burger.setAttribute('aria-expanded', open ? 'true' : 'false');
            const icon = burger.querySelector('[data-icon]');
            if (icon) {
                icon.classList.toggle('ph-x', open);
                icon.classList.toggle('ph-list', !open);
            }
        });
    }

    initCookieConsent();
    initProductGallery();
    initShopLoadMore();
});

function initCookieConsent() {
    const banner = document.querySelector('[data-bss-cookie-banner]');
    const prefs = document.querySelector('[data-bss-cookie-prefs]');
    const storageKey = 'bss_cookie_consent';
    const optionalCategories = ['functional', 'performance', 'targeting'];

    if (!banner || !prefs) {
        return;
    }

    const acceptBtn = banner.querySelector('[data-bss-cookie-accept]');
    const declineBtn = banner.querySelector('[data-bss-cookie-decline]');
    const manageBtn = banner.querySelector('[data-bss-cookie-manage]');
    const acceptAllBtn = prefs.querySelector('[data-bss-cookie-accept-all]');
    const rejectAllBtn = prefs.querySelector('[data-bss-cookie-reject-all]');
    const saveBtn = prefs.querySelector('[data-bss-cookie-save]');
    const closeBtns = prefs.querySelectorAll('[data-bss-cookie-close]');
    const switches = [...prefs.querySelectorAll('[data-bss-cookie-switch]')];

    const defaultPrefs = () => ({
        necessary: true,
        functional: false,
        performance: false,
        targeting: false,
    });

    const readStored = () => {
        try {
            const raw = localStorage.getItem(storageKey);
            if (!raw) {
                return null;
            }

            if (raw === 'accepted') {
                return {
                    necessary: true,
                    functional: true,
                    performance: true,
                    targeting: true,
                };
            }

            if (raw === 'declined') {
                return defaultPrefs();
            }

            const parsed = JSON.parse(raw);
            if (!parsed || typeof parsed !== 'object') {
                return null;
            }

            return {
                necessary: true,
                functional: !!parsed.functional,
                performance: !!parsed.performance,
                targeting: !!parsed.targeting,
            };
        } catch (error) {
            return null;
        }
    };

    const writeStored = (value) => {
        try {
            localStorage.setItem(storageKey, JSON.stringify(value));
        } catch (error) {
            // ignore storage errors
        }

        document.dispatchEvent(new CustomEvent('bss:cookie-consent', {
            detail: { value },
        }));
    };

    const applySwitches = (value) => {
        switches.forEach((input) => {
            const key = input.dataset.category;
            input.checked = !!value[key];
        });
    };

    const readSwitches = () => {
        const value = defaultPrefs();

        switches.forEach((input) => {
            value[input.dataset.category] = input.checked;
        });

        return value;
    };

    const hideBanner = () => {
        banner.hidden = true;
    };

    const openPrefs = () => {
        const current = readStored() || defaultPrefs();
        applySwitches(current);
        prefs.hidden = false;
        document.body.classList.add('bss-cookie-prefs-open');
    };

    const closePrefs = () => {
        prefs.hidden = true;
        document.body.classList.remove('bss-cookie-prefs-open');
    };

    const saveAndClose = (value) => {
        writeStored({
            necessary: true,
            functional: !!value.functional,
            performance: !!value.performance,
            targeting: !!value.targeting,
            updated_at: new Date().toISOString(),
        });
        hideBanner();
        closePrefs();
    };

    const acceptAll = () => {
        const value = defaultPrefs();
        optionalCategories.forEach((key) => {
            value[key] = true;
        });
        saveAndClose(value);
    };

    const rejectAll = () => {
        saveAndClose(defaultPrefs());
    };

    prefs.querySelectorAll('[data-bss-cookie-accordion]').forEach((button) => {
        button.addEventListener('click', () => {
            const item = button.closest('[data-bss-cookie-item]');
            const body = item?.querySelector('.bss-cookie-prefs__body');
            if (!item || !body) {
                return;
            }

            const open = item.classList.toggle('is-open');
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
            body.hidden = !open;
        });
    });

    acceptBtn?.addEventListener('click', acceptAll);
    declineBtn?.addEventListener('click', rejectAll);
    manageBtn?.addEventListener('click', openPrefs);
    acceptAllBtn?.addEventListener('click', acceptAll);
    rejectAllBtn?.addEventListener('click', rejectAll);
    saveBtn?.addEventListener('click', () => saveAndClose(readSwitches()));
    closeBtns.forEach((button) => button.addEventListener('click', closePrefs));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !prefs.hidden) {
            closePrefs();
        }
    });

    if (!readStored()) {
        banner.hidden = false;
    }

    document.querySelectorAll('[data-bss-cookie-open]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            openPrefs();
        });
    });

    window.bssCookieConsent = {
        get: readStored,
        open: openPrefs,
    };
}

/**
 * «Show more patterns»: the next page is appended in place, by a click or by itself when the visitor
 * scrolls close to the end of the grid. The control is a real link to ?page=N, so search engines
 * (which neither click nor scroll) still reach every product.
 */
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
    const defaultLabel = button?.textContent?.trim() || t('Load more items');
    let loading = false;
    let failures = 0;
    let observer = null;

    const nextPageHref = (next) => {
        if (!button?.href) return;
        const link = new URL(button.href, window.location.origin);
        link.searchParams.set('page', String(next));
        button.href = link.toString();
    };

    const load = async () => {
        if (loading || !button) {
            return;
        }
        loading = true;
        button.setAttribute('aria-busy', 'true');
        button.classList.add('is-loading');
        button.textContent = t('Loading…');

        const url = new URL(baseUrl, window.location.origin);
        url.searchParams.set('page', String(page));

        const currentParams = new URLSearchParams(window.location.search);
        ['category', 'level', 'sort', 'q', 'tag'].forEach((key) => {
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
            failures = 0;

            if (countEl && typeof data.total === 'number') {
                countEl.textContent = t(':count patterns', { count: data.total });
            }

            if (data.has_more && data.next_page) {
                page = data.next_page;
                wrapper.dataset.page = String(page);
                nextPageHref(page);
                button.textContent = defaultLabel;
                // Still close to the bottom (short page, tall screen)? The observer will not fire
                // again by itself, so ask for the next page right away.
                if (observer && wrapper.getBoundingClientRect().top < window.innerHeight + 800) {
                    setTimeout(load, 0);
                }
            } else {
                observer?.disconnect();
                wrapper.remove();
            }
        } catch (error) {
            failures += 1;
            button.textContent = defaultLabel;
            // After two failures in a row stop loading by itself; the link still works.
            if (failures >= 2) {
                observer?.disconnect();
            }
        } finally {
            loading = false;
            button.removeAttribute('aria-busy');
            button.classList.remove('is-loading');
        }
    };

    button?.addEventListener('click', (event) => {
        event.preventDefault();
        load();
    });

    if ('IntersectionObserver' in window) {
        // Start a little before the end of the grid is reached, so scrolling does not stall.
        observer = new IntersectionObserver((entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
                load();
            }
        }, { rootMargin: '0px 0px 800px 0px' });
        observer.observe(wrapper);
    }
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

    const videoSlides = [...gallery.querySelectorAll('[data-bss-gallery-video]')];

    const show = (index) => {
        current = (index + thumbs.length) % thumbs.length;
        const thumb = thumbs[current];
        const videoId = thumb.dataset.bssGalleryVideoId;

        // A video slide: hide the photo, show the video's first frame with a play button.
        videoSlides.forEach((slide) => {
            const on = slide.dataset.bssGalleryVideo === videoId;
            slide.hidden = !on;
            const preview = slide.querySelector('video');
            if (on && preview && !preview.getAttribute('src')) {
                preview.src = preview.dataset.src;
                preview.preload = 'metadata';
            }
        });
        mainImg.hidden = Boolean(videoId);

        if (!videoId) {
            const thumbImg = thumb.querySelector('img');
            if (!thumbImg) {
                return;
            }
            mainImg.src = thumb.dataset.bssGallerySrc || thumbImg.currentSrc || thumbImg.src;
            mainImg.alt = thumbImg.alt;
        }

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
