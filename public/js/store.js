/* Storefront behaviour: promo strip, search, mobile menu, carousels, wishlist, recently viewed. */
(() => {
    const t = (s, vars = {}) => Object.entries(vars).reduce((out, [k, v]) => out.replaceAll(':' + k, v), (window.ST?.i18n?.[s]) ?? s);
    const WISH_KEY = 'st_wishlist';
    const RECENT_KEY = 'st_recent';
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const readIds = (key) => {
        try {
            const value = JSON.parse(localStorage.getItem(key) || '[]');
            return Array.isArray(value) ? value.map(Number).filter(Boolean) : [];
        } catch (e) {
            return [];
        }
    };
    const writeIds = (key, ids) => {
        try { localStorage.setItem(key, JSON.stringify(ids)); } catch (e) { /* ignore */ }
    };

    async function loadCards(ids) {
        if (!ids.length || !window.ST?.cardsUrl) return '';
        const res = await fetch(`${window.ST.cardsUrl}?ids=${ids.join(',')}`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        return res.ok ? res.text() : '';
    }

    /* Grey strip: rotate promo messages */
    function initStrip() {
        const msgs = [...document.querySelectorAll('[data-st-strip] .st-strip__msg')];
        if (msgs.length < 2 || reduceMotion) return;
        let i = 0;
        setInterval(() => {
            msgs[i].hidden = true;
            i = (i + 1) % msgs.length;
            msgs[i].hidden = false;
        }, 5000);
    }

    function initSearch() {
        const toggle = document.querySelector('[data-st-search-toggle]');
        const form = document.querySelector('[data-st-search]');
        if (!toggle || !form) return;
        // On the results page the big search field is the one to use.
        const pageInput = document.querySelector('[data-st-page-search]');
        toggle.addEventListener('click', () => {
            if (pageInput) {
                pageInput.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' });
                pageInput.focus();
                pageInput.select();
                return;
            }
            form.hidden = !form.hidden;
            toggle.setAttribute('aria-expanded', String(!form.hidden));
            if (!form.hidden) form.querySelector('input')?.focus();
        });
        form.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') { form.hidden = true; toggle.setAttribute('aria-expanded', 'false'); toggle.focus(); }
        });
    }

    /* "×" button inside a search field */
    function initClear(btn) {
        const input = document.getElementById(btn.dataset.stClear);
        if (!input) return;
        const sync = () => { btn.hidden = input.value === ''; };
        btn.addEventListener('click', () => {
            input.value = '';
            sync();
            input.focus();
            input.dispatchEvent(new Event('input'));
        });
        input.addEventListener('input', sync);
        sync();
    }

    /* Search results: mark the searched words in pattern names (also in cards loaded later). */
    function initHighlight() {
        const holder = document.querySelector('[data-st-highlight]');
        if (!holder) return;
        let stems = [];
        try { stems = JSON.parse(holder.dataset.stHighlight || '[]'); } catch (e) { return; }
        if (!stems.length) return;
        const escRe = (t) => t.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        const re = new RegExp(`(^|[^\\p{L}\\p{N}])((?:${stems.map(escRe).join('|')})[\\p{L}\\p{N}]*)`, 'giu');
        const mark = (root) => root.querySelectorAll('.st-card__name a:not([data-st-marked])').forEach((a) => {
            a.dataset.stMarked = '1';
            const text = a.textContent;
            const html = text.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]))
                .replace(re, '$1<mark class="st-hit">$2</mark>');
            if (html !== text) a.innerHTML = html;
        });
        mark(document);
        const grid = document.querySelector('[data-bss-shop-grid]');
        if (grid) new MutationObserver(() => mark(grid)).observe(grid, { childList: true });
    }

    /* Search suggestions under a search box: tags, sections and patterns while typing. */
    function initSuggest(input) {
        if (!window.ST?.suggestUrl) return;
        const host = input.parentElement;
        host.classList.add('st-suggest-host');
        const list = document.createElement('div');
        const listId = `${input.id || 'q'}-suggest`;
        list.id = listId;
        list.className = 'st-suggest';
        list.setAttribute('role', 'listbox');
        list.setAttribute('aria-label', t('Suggestions'));
        list.hidden = true;
        host.appendChild(list);
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-expanded', 'false');
        input.setAttribute('aria-controls', listId);

        let timer = null;
        let controller = null;
        let active = -1;
        const esc = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const options = () => [...list.querySelectorAll('[role="option"]')];
        const close = () => {
            list.hidden = true;
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            active = -1;
        };
        const setActive = (i) => {
            const opts = options();
            if (!opts.length) return;
            active = (i + opts.length) % opts.length;
            opts.forEach((o, n) => o.classList.toggle('is-active', n === active));
            input.setAttribute('aria-activedescendant', opts[active].id);
            opts[active].scrollIntoView({ block: 'nearest' });
        };

        const render = (data, q) => {
            let n = 0;
            const opt = (href, inner, cls = '') => `<a id="${listId}-${n++}" role="option" class="st-suggest__opt ${cls}" href="${esc(href)}">${inner}</a>`;
            let html = '';
            if (data.tags.length || data.sections.length) {
                html += `<div class="st-suggest__group"><p class="st-suggest__head">${esc(t('Tags & sections'))}</p>`;
                data.tags.forEach((tag) => { html += opt(tag.url, `<i class="ph ph-tag" data-icon aria-hidden="true"></i><span>${esc(tag.label)}</span><span class="st-suggest__count">${esc(t(':count patterns', { count: tag.count }))}</span>`); });
                data.sections.forEach((s) => { html += opt(s.url, `<i class="ph ph-folder-open" data-icon aria-hidden="true"></i><span>${esc(s.label)}</span>`); });
                html += '</div>';
            }
            if (data.products.length) {
                html += `<div class="st-suggest__group"><p class="st-suggest__head">${esc(t('Patterns'))}</p>`;
                data.products.forEach((p) => {
                    const img = p.image ? `<img src="${esc(p.image)}" alt="" loading="lazy">` : '<span class="st-suggest__noimg"></span>';
                    html += opt(p.url, `${img}<span>${esc(p.label)}</span>${p.price ? `<span class="st-suggest__price">${esc(p.price)}</span>` : ''}`, 'st-suggest__opt--product');
                });
                html += '</div>';
            }
            const all = `${window.ST.searchUrl}?q=${encodeURIComponent(q)}`;
            html += opt(all, html ? `${esc(t('See all results for “:query”', { query: q }))} <i class="ph ph-arrow-right" data-icon aria-hidden="true"></i>` : `${esc(t('Nothing quick to suggest — search for “:query”', { query: q }))} <i class="ph ph-arrow-right" data-icon aria-hidden="true"></i>`, 'st-suggest__all');
            list.innerHTML = html;
            list.hidden = false;
            input.setAttribute('aria-expanded', 'true');
            active = -1;
        };

        const fetchFor = async (q) => {
            controller?.abort();
            controller = new AbortController();
            try {
                const res = await fetch(`${window.ST.suggestUrl}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' }, signal: controller.signal });
                if (!res.ok) return;
                const data = await res.json();
                if (input.value.trim() === q) render(data, q);
            } catch (e) { /* aborted or offline */ }
        };

        input.addEventListener('input', () => {
            // Typing again forgets an option picked with the arrow keys: Enter then searches the typed words.
            active = -1;
            options().forEach((o) => o.classList.remove('is-active'));
            input.removeAttribute('aria-activedescendant');
            clearTimeout(timer);
            const q = input.value.trim();
            if (q.length < 2) { close(); return; }
            timer = setTimeout(() => fetchFor(q), 220);
        });
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.isComposing) {
                e.preventDefault();
                if (!list.hidden && active >= 0) { options()[active].click(); return; }
                close();
                controller?.abort();
                clearTimeout(timer);
                if (input.form) {
                    if (input.form.requestSubmit) input.form.requestSubmit(); else input.form.submit();
                }
                return;
            }
            if (list.hidden) return;
            if (e.key === 'ArrowDown') { e.preventDefault(); setActive(active + 1); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); setActive(active - 1); }
            else if (e.key === 'Escape') { e.stopPropagation(); close(); }
        });
        input.addEventListener('focus', () => { if (list.innerHTML && input.value.trim().length >= 2) { list.hidden = false; input.setAttribute('aria-expanded', 'true'); } });
        document.addEventListener('click', (e) => { if (!host.contains(e.target)) close(); });
    }

    function initDrawer() {
        const drawer = document.querySelector('[data-st-drawer]');
        const openBtn = document.querySelector('[data-st-menu-open]');
        if (!drawer || !openBtn) return;
        const set = (open) => {
            drawer.hidden = !open;
            openBtn.setAttribute('aria-expanded', String(open));
            document.body.classList.toggle('st-noscroll', open);
            if (open) drawer.querySelector('[data-st-menu-close]:not(.st-drawer__backdrop)')?.focus();
        };
        openBtn.addEventListener('click', () => set(true));
        drawer.querySelectorAll('[data-st-menu-close]').forEach((el) => el.addEventListener('click', () => set(false)));
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !drawer.hidden) set(false); });
    }

    /* Carousel: native horizontal scroll + round arrows + dots (one dot per "page") */
    function initCarousel(root) {
        const viewport = root.querySelector('[data-st-viewport]');
        const prev = root.querySelector('[data-st-prev]');
        const next = root.querySelector('[data-st-next]');
        const dotsWrap = root.querySelector('[data-st-dots]');
        if (!viewport) return;

        const pageWidth = () => viewport.clientWidth;
        const pages = () => Math.max(1, Math.ceil((viewport.scrollWidth - 4) / pageWidth()));

        const renderDots = () => {
            if (!dotsWrap) return;
            const n = pages();
            dotsWrap.innerHTML = n > 1 ? Array.from({ length: n }, () => '<span></span>').join('') : '';
        };

        const update = () => {
            const max = viewport.scrollWidth - viewport.clientWidth;
            const x = viewport.scrollLeft;
            if (prev) prev.disabled = x <= 2;
            if (next) next.disabled = x >= max - 2;
            root.classList.toggle('is-static', max <= 2);
            if (dotsWrap) {
                const dots = [...dotsWrap.children];
                const current = max <= 0 ? 0 : Math.round((x / max) * (dots.length - 1));
                dots.forEach((d, i) => d.classList.toggle('is-active', i === current));
            }
        };

        const go = (dir) => viewport.scrollBy({ left: dir * pageWidth(), behavior: reduceMotion ? 'auto' : 'smooth' });
        prev?.addEventListener('click', () => go(-1));
        next?.addEventListener('click', () => go(1));
        viewport.addEventListener('scroll', () => window.requestAnimationFrame(update), { passive: true });
        viewport.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowRight') { e.preventDefault(); go(1); }
            if (e.key === 'ArrowLeft') { e.preventDefault(); go(-1); }
        });
        window.addEventListener('resize', () => { renderDots(); update(); });
        renderDots();
        update();
    }

    /* Wishlist (saved on this device) */
    function syncWishButtons(scope = document) {
        const ids = readIds(WISH_KEY);
        scope.querySelectorAll('[data-st-wish]').forEach((btn) => {
            const on = ids.includes(Number(btn.dataset.stWish));
            btn.setAttribute('aria-pressed', String(on));
            btn.classList.toggle('is-on', on);
            const text = btn.querySelector('[data-st-wish-text]');
            if (text) text.textContent = on ? t('Saved') : t('Save for later');
        });
        const count = document.querySelector('[data-st-wishlist-count]');
        if (count) {
            count.textContent = String(ids.length);
            count.hidden = ids.length === 0;
        }
    }

    /* Signed-in customers: the list lives in the account; the browser keeps a copy. */
    const post = (url, body) => fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': window.ST?.csrf || '',
        },
        body: JSON.stringify(body),
    });

    function syncAccountWishlist() {
        if (!window.ST?.user || !window.ST.wishSyncUrl) return;
        post(window.ST.wishSyncUrl, { ids: readIds(WISH_KEY) })
            .then((res) => (res.ok ? res.json() : null))
            .then((data) => {
                if (!data || !Array.isArray(data.ids)) return;
                writeIds(WISH_KEY, data.ids.map(Number));
                syncWishButtons();
            })
            .catch(() => {});
    }

    function initWishlist() {
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-st-wish]');
            if (!btn) return;
            e.preventDefault();
            const id = Number(btn.dataset.stWish);
            let ids = readIds(WISH_KEY);
            const saved = !ids.includes(id);
            ids = saved ? [id, ...ids] : ids.filter((x) => x !== id);
            writeIds(WISH_KEY, ids);
            syncWishButtons();
            if (window.ST?.user && window.ST.wishToggleUrl) {
                post(`${window.ST.wishToggleUrl}/${id}`, { saved }).catch(() => {});
            }
        });
        syncWishButtons();
        syncAccountWishlist();

        // Signing out: forget this account's list on the device.
        document.querySelectorAll('[data-st-logout]').forEach((form) => {
            form.addEventListener('submit', () => writeIds(WISH_KEY, []));
        });

        // Cards added by "Show more patterns" (bss.js).
        const grid = document.querySelector('[data-bss-shop-grid]');
        if (grid) new MutationObserver(() => syncWishButtons(grid)).observe(grid, { childList: true });

        const list = document.querySelector('[data-st-wishlist-list]');
        if (list) {
            const ids = readIds(WISH_KEY);
            const empty = document.querySelector('[data-st-wishlist-empty]');
            if (!ids.length) { if (empty) empty.hidden = false; return; }
            loadCards(ids).then((html) => {
                list.innerHTML = html;
                if (!html.trim() && empty) empty.hidden = false;
                syncWishButtons(list);
            });
        }
    }

    /* Recently viewed */
    function initRecent() {
        const productEl = document.querySelector('[data-st-product]');
        const currentId = productEl ? Number(productEl.dataset.stProduct) : null;
        const ids = readIds(RECENT_KEY).filter((id) => id !== currentId);

        const block = document.querySelector('[data-st-recent]');
        const list = block?.querySelector('[data-st-recent-list]');
        if (block && list && ids.length) {
            loadCards(ids.slice(0, 4)).then((html) => {
                if (!html.trim()) return;
                list.innerHTML = html;
                block.hidden = false;
                syncWishButtons(list);
            });
        }

        if (currentId) writeIds(RECENT_KEY, [currentId, ...ids].slice(0, 12));
    }

    /* Gallery counter "2 / 7" (the gallery itself lives in bss.js) */
    function initGalleryCounter() {
        const counter = document.querySelector('[data-st-gallery-counter]');
        const gallery = document.querySelector('[data-bss-product-gallery]');
        if (!counter || !gallery) return;
        const thumbs = [...gallery.querySelectorAll('[data-bss-gallery-thumb]')];
        new MutationObserver(() => {
            const i = thumbs.findIndex((t) => t.classList.contains('is-active'));
            counter.textContent = `${i + 1} / ${thumbs.length}`;
            thumbs[i]?.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: reduceMotion ? 'auto' : 'smooth' });
        }).observe(gallery, { subtree: true, attributes: true, attributeFilter: ['class'] });
    }

    /* Language menu: close on a click elsewhere or Esc */
    function initLangMenu() {
        const menus = [...document.querySelectorAll('[data-st-lang]')];
        if (!menus.length) return;
        document.addEventListener('click', (e) => menus.forEach((m) => { if (m.open && !m.contains(e.target)) m.open = false; }));
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') menus.forEach((m) => { m.open = false; }); });
    }

    /*
     * Language: remember what the visitor picks (switcher or suggestion) in localStorage and, when
     * signed in, in the account (emails follow it). On a page in another language, offer once the
     * remembered one, else the account's, else the first browser language the shop has.
     */
    const LANG_KEY = 'st-lang';

    function rememberLang(code, saveUrl) {
        try { localStorage.setItem(LANG_KEY, code); } catch (e) { /* private mode */ }
        if (saveUrl) {
            const body = new FormData();
            body.append('locale', code);
            body.append('_token', window.ST?.csrf || '');
            fetch(saveUrl, { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' }, keepalive: true }).catch(() => {});
        }
    }

    function initLangSuggest() {
        const box = document.querySelector('[data-st-langsuggest]');
        const saveUrl = box?.dataset.save || '';

        document.querySelectorAll('[data-st-lang-pick]').forEach((a) => {
            a.addEventListener('click', () => rememberLang(a.dataset.stLangPick, saveUrl));
        });
        if (!box) return;

        let offers;
        try { offers = JSON.parse(box.querySelector('[data-st-langsuggest-offers]').textContent); } catch (e) { return; }
        const current = box.dataset.current;
        let stored = null;
        try { stored = localStorage.getItem(LANG_KEY); } catch (e) { /* private mode */ }

        let wanted = stored || box.dataset.account || null;
        if (!wanted) {
            const browser = (navigator.languages || [navigator.language || '']).map((l) => String(l).slice(0, 2).toLowerCase());
            // The first browser language the shop has; if that is this page's, nothing to offer.
            wanted = browser.find((l) => l === current || offers[l]) || null;
        }
        if (!wanted || wanted === current || !offers[wanted]) return;

        const offer = offers[wanted];
        const link = box.querySelector('[data-st-langsuggest-switch]');
        box.querySelector('[data-st-langsuggest-text]').textContent = offer.text;
        link.textContent = offer.switch;
        link.href = offer.url;
        link.lang = wanted;
        box.querySelector('[data-st-langsuggest-text]').lang = wanted;

        const close = () => { box.hidden = true; document.removeEventListener('keydown', onKey); };
        const onKey = (e) => { if (e.key === 'Escape') { rememberLang(current, ''); close(); } };
        link.addEventListener('click', () => rememberLang(wanted, saveUrl));
        box.querySelector('[data-st-langsuggest-stay]').addEventListener('click', () => { rememberLang(current, ''); close(); });
        document.addEventListener('keydown', onKey);
        box.hidden = false;
    }

    /*
     * Checkout consents: the block's own language switch (shop language / EN / RU / KK) clears both
     * boxes, ticking time is recorded, and a missing box stops the form with its own message.
     */
    function initConsent(form) {
        const block = form.querySelector('[data-st-consent]');
        if (!block) return;
        const localeInput = block.querySelector('[data-st-consent-locale]');
        const boxes = [...block.querySelectorAll('[data-st-consent-box]')];
        const showLang = (code) => {
            form.querySelectorAll('[data-l]').forEach((el) => { el.hidden = el.dataset.l !== code; });
            block.querySelectorAll('[data-st-consent-lang]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.stConsentLang === code)));
            localeInput.value = code;
        };
        block.querySelectorAll('[data-st-consent-lang]').forEach((btn) => btn.addEventListener('click', () => {
            if (btn.dataset.stConsentLang === localeInput.value) return;
            showLang(btn.dataset.stConsentLang);
            boxes.forEach((b) => { b.checked = false; form.querySelector(`[data-st-ticked="${b.dataset.stConsentBox}"]`).value = ''; });
        }));
        boxes.forEach((box) => box.addEventListener('change', () => {
            form.querySelector(`[data-st-ticked="${box.dataset.stConsentBox}"]`).value = box.checked ? new Date().toISOString() : '';
            if (box.checked) {
                const err = block.querySelector(`[data-st-consent-error="${box.dataset.stConsentBox}"]`);
                if (err) err.hidden = true;
                box.removeAttribute('aria-invalid');
            }
        }));
        form.addEventListener('submit', (e) => {
            let first = null;
            boxes.forEach((box) => {
                const err = block.querySelector(`[data-st-consent-error="${box.dataset.stConsentBox}"]`);
                if (!box.checked) {
                    if (err) err.hidden = false;
                    box.setAttribute('aria-invalid', 'true');
                    first = first || box;
                }
            });
            if (first) { e.preventDefault(); first.focus(); }
        });
    }

    /* Pop-up windows (<dialog>): open button, big close cross, click outside, Esc */
    function initDialogs() {
        document.querySelectorAll('[data-st-dialog-open]').forEach((btn) => {
            const dialog = document.getElementById(btn.dataset.stDialogOpen);
            if (!dialog?.showModal) return;
            btn.addEventListener('click', () => {
                dialog.showModal();
                document.body.classList.add('st-noscroll');
                dialog.querySelector('.st-modal__body')?.scrollTo(0, 0);
                // Video pop-up: start playing at once (the click allows sound).
                dialog.querySelector('video[data-st-dialog-autoplay]')?.play().catch(() => {});
            });
            dialog.addEventListener('close', () => {
                document.body.classList.remove('st-noscroll');
                dialog.querySelectorAll('video').forEach((video) => video.pause());
                btn.focus();
            });
            dialog.addEventListener('click', (e) => { if (e.target === dialog) dialog.close(); });
            dialog.querySelectorAll('[data-st-dialog-close]').forEach((c) => c.addEventListener('click', () => dialog.close()));
        });
    }

    /* Cart: add / remove without leaving the page, slide-in mini cart */
    function setCartCount(n) {
        document.querySelectorAll('[data-st-cart-count]').forEach((el) => {
            el.textContent = String(n);
            el.hidden = !n;
        });
    }

    function initCart() {
        const panel = document.querySelector('[data-st-cartpanel]');
        const content = panel?.querySelector('[data-st-cart-content]');
        const onCartPage = !!document.querySelector('.st-cartpage');
        let opener = null;

        async function refreshPanel() {
            if (!content || !window.ST?.cartPanelUrl) return;
            const res = await fetch(window.ST.cartPanelUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (res.ok) {
                content.innerHTML = await res.text();
            }
        }

        async function openPanel() {
            if (!panel) return;
            await refreshPanel();
            if (!panel.open) {
                opener = document.activeElement;
                panel.showModal();
                document.body.classList.add('st-noscroll');
            }
            panel.querySelector('[data-st-cart-close]')?.focus();
        }

        if (panel) {
            panel.addEventListener('close', () => {
                document.body.classList.remove('st-noscroll');
                opener?.focus?.();
            });
            panel.addEventListener('click', (e) => {
                if (e.target === panel || e.target.closest('[data-st-cart-close]')) panel.close();
            });
        }

        document.querySelectorAll('[data-st-cart-open]').forEach((link) => {
            link.addEventListener('click', (e) => {
                if (onCartPage || !panel) return; // the cart page itself: just follow the link
                e.preventDefault();
                openPanel();
            });
        });

        document.addEventListener('submit', async (e) => {
            const form = e.target.closest('form[data-st-cart-form]');
            if (!form) return;
            e.preventDefault();
            const btn = form.querySelector('button[type="submit"]');
            if (btn) btn.disabled = true;
            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!res.ok) throw new Error(String(res.status));
                const data = await res.json();
                setCartCount(data.count);

                const addedId = form.dataset.stCartAdd;
                if (addedId) {
                    // The button turns into "In your cart — checkout".
                    document.querySelectorAll(`form[data-st-cart-add="${addedId}"]`).forEach((f) => {
                        const old = f.querySelector('button');
                        const link = document.createElement('a');
                        link.href = window.ST.checkoutUrl;
                        link.className = old.className;
                        link.dataset.stInCart = addedId;
                        link.innerHTML = '<i class="ph ph-handbag-simple" data-icon aria-hidden="true"></i> ' + t('In your cart — checkout').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
                        f.replaceWith(link);
                    });
                    document.querySelectorAll('dialog.st-modal[open]').forEach((d) => d.close());
                    openPanel();
                } else if (onCartPage) {
                    window.location.reload();
                } else {
                    refreshPanel();
                }
            } catch (err) {
                form.submit(); // fall back to a normal page load
            } finally {
                if (btn) btn.disabled = false;
            }
        });
    }

    /* "Show" / "Hide" buttons in password fields */
    function initReveal() {
        document.querySelectorAll('[data-st-reveal]').forEach((btn) => {
            const input = document.getElementById(btn.dataset.stReveal);
            if (!input) return;
            btn.addEventListener('click', () => {
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.textContent = show ? t('Hide') : t('Show');
                btn.setAttribute('aria-pressed', String(show));
                btn.setAttribute('aria-label', show ? t('Hide password') : t('Show password'));
            });
        });
    }

    /* Newsletter sign-up: send in place, show the answer right under the field. */
    function initNewsletter(box) {
        const form = box.querySelector('form');
        const msg = box.querySelector('.st-newsmsg');
        if (!form || !msg) return;
        const input = form.querySelector('input[type=email]');
        const button = form.querySelector('button[type=submit]');

        const showError = (text) => {
            msg.textContent = text;
            msg.classList.add('is-error');
            input.setAttribute('aria-invalid', 'true');
            input.focus();
        };

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const email = input.value.trim();
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email)) {
                showError(email ? t('This does not look like an email address. Please check it.') : t('Please type your email address.'));
                return;
            }

            msg.textContent = t('Sending…');
            msg.classList.remove('is-error');
            input.removeAttribute('aria-invalid');
            button.disabled = true;

            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: new FormData(form),
                    credentials: 'same-origin',
                });
                const data = await res.json().catch(() => ({}));

                if (res.ok) {
                    const done = document.createElement('div');
                    done.className = 'st-newsdone';
                    done.setAttribute('role', 'status');
                    done.tabIndex = -1;
                    done.innerHTML = '<i class="ph ph-envelope-simple-open" data-icon aria-hidden="true"></i> <span></span>';
                    done.querySelector('span').innerHTML = data.message || t('Thank you!');
                    box.replaceChildren(done);
                    done.focus();
                    return;
                }

                const errors = data.errors || {};
                showError((errors.email || errors.form || [])[0]
                    || (res.status === 429 ? t('Too many tries. Please wait a minute and try again.') : t('Sorry, something went wrong. Please try again.')));
            } catch {
                showError(t('No connection. Please check your internet and try again.'));
            } finally {
                button.disabled = false;
            }
        });
    }

    /* Gift card form: live amount on the card and button, show only the fields that matter. */
    function initGiftForm(form) {
        const other = form.querySelector('[data-st-gift-other]');
        const otherInput = other?.querySelector('input');
        const recipient = form.querySelector('[data-st-gift-recipient]');
        const message = form.querySelector('textarea[name=message]');
        const counter = form.querySelector('[data-st-gift-count]');
        const previews = document.querySelectorAll('[data-st-gift-preview]');

        const sync = () => {
            const amount = form.querySelector('input[name=amount]:checked')?.value;
            const isOther = amount === 'other';
            if (other) other.hidden = !isOther;
            const value = isOther ? (parseInt(otherInput?.value, 10) || '—') : amount;
            previews.forEach((el) => { el.textContent = value; });

            const toMe = form.querySelector('input[name=send_to]:checked')?.value === 'me';
            if (recipient) recipient.hidden = toMe;

            if (message && counter) {
                const left = 500 - message.value.length;
                counter.textContent = left < 100 ? t(':count characters left', { count: left }) : '';
            }
        };

        form.addEventListener('change', (e) => {
            sync();
            if (e.target.name === 'amount' && e.target.value === 'other') otherInput?.focus();
        });
        form.addEventListener('input', sync);
        sync();
    }

    /**
     * The header is sticky and on phones the section menu wraps onto several lines, so there the menu
     * is shown at the top of the page and folded away once the visitor scrolls down. The page is shifted
     * by the folded height so nothing jumps under the reader's eyes.
     */
    function initCompactHeader() {
        const header = document.querySelector('.st-header');
        const sub = header?.querySelector('.st-subnav');
        if (!header || !sub) return;

        const narrow = window.matchMedia('(max-width: 767px)');
        let ticking = false;
        const update = () => {
            ticking = false;
            const compact = header.classList.contains('is-compact');
            // Only phones: there the wrapped menu takes several lines; on wider screens it stays.
            if (!narrow.matches) {
                header.classList.remove('is-compact');
                return;
            }
            if (!compact && window.scrollY > sub.offsetHeight + 160) {
                const height = sub.offsetHeight;
                header.classList.add('is-compact');
                window.scrollBy(0, -height);
            } else if (compact && window.scrollY < 4) {
                header.classList.remove('is-compact');
            }
        };
        window.addEventListener('scroll', () => {
            if (!ticking) {
                ticking = true;
                requestAnimationFrame(update);
            }
        }, { passive: true });
        update();
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-st-giftform]').forEach(initGiftForm);
        document.querySelectorAll('[data-st-newsletter]').forEach(initNewsletter);
        initStrip();
        initReveal();
        initCart();
        initSearch();
        document.querySelectorAll('[data-st-suggest]').forEach(initSuggest);
        document.querySelectorAll('[data-st-clear]').forEach(initClear);
        initHighlight();
        initDrawer();
        document.querySelectorAll('[data-st-carousel]').forEach(initCarousel);
        initWishlist();
        initRecent();
        initGalleryCounter();
        initDialogs();
        initLangMenu();
        initLangSuggest();
        document.querySelectorAll('[data-st-consent-form]').forEach(initConsent);
        // Withdrawal: the amount of the chosen lines, before confirming.
        document.querySelectorAll('[data-st-withdraw-sum]').forEach((form) => {
            const out = form.querySelector('[data-st-withdraw-total]');
            if (!out) return;
            const update = () => {
                const sum = [...form.querySelectorAll('input[name="items[]"]:checked')].reduce((t, i) => t + parseFloat(i.dataset.amount || 0), 0);
                out.textContent = '$' + sum.toFixed(2);
            };
            form.addEventListener('change', update);
            update();
        });
        // Blocks with their own EN / RU / KK switch (purchase information on a pattern page).
        document.querySelectorAll('[data-st-local]').forEach((block) => {
            block.querySelectorAll('[data-st-local-lang]').forEach((btn) => btn.addEventListener('click', () => {
                block.querySelectorAll(':scope > [data-l]').forEach((el) => { el.hidden = el.dataset.l !== btn.dataset.stLocalLang; });
                block.querySelectorAll('[data-st-local-lang]').forEach((b) => b.setAttribute('aria-pressed', String(b === btn)));
            }));
        });
        initCompactHeader();

    });
})();
