/* ============================================================
   ALBA ORGANIC – JavaScript principal (vanilla)
   ============================================================ */
(function () {
    'use strict';

    var csrfToken = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var BASE_URL = (document.querySelector('meta[name="base-url"]') || {}).content || '/';
    var CART_KEY = 'alba_cart_v1';

    /* ---------- Utilitaires ---------- */

    function $(sel, ctx) { return (ctx || document).querySelector(sel); }
    function $$(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }

    function showToast(message) {
        var toast = $('#toast');
        if (!toast) return;
        toast.textContent = message;
        toast.hidden = false;
        requestAnimationFrame(function () { toast.classList.add('show'); });
        clearTimeout(toast._timer);
        toast._timer = setTimeout(function () {
            toast.classList.remove('show');
            setTimeout(function () { toast.hidden = true; }, 400);
        }, 2600);
    }

    function updateCartCounters(count) {
        ['#cart-count', '#cart-count-bottom'].forEach(function (sel) {
            var el = $(sel);
            if (!el) return;
            el.textContent = count;
            if (count > 0) { el.removeAttribute('hidden'); } else { el.setAttribute('hidden', ''); }
        });
    }

    function apiCart(params) {
        params.csrf_token = csrfToken;
        var body = new URLSearchParams(params);
        return fetch(BASE_URL + 'api/cart.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString(),
            credentials: 'same-origin'
        }).then(function (res) { return res.json(); });
    }

    function readLocalCart() {
        try { return JSON.parse(localStorage.getItem(CART_KEY) || '[]'); }
        catch (e) { return []; }
    }

    function writeLocalCart() {
        try {
            var items = $$('.cart-qty').map(function (input) {
                return { id: parseInt(input.dataset.productId, 10), q: parseInt(input.value, 10) || 0 };
            });
            localStorage.setItem(CART_KEY, JSON.stringify(items));
        } catch (e) { /* stockage indisponible */ }
    }

    function clearLocalCart() {
        try { localStorage.removeItem(CART_KEY); } catch (e) { }
    }

    /* ---------- Restauration du panier ---------- */

    function restoreCart() {
        if (!$('#cart-count')) return;
        if ($$('.cart-item').length > 0) return;
        var stored = readLocalCart();
        if (!stored.length) return;
        var body = new URLSearchParams();
        body.set('action', 'sync');
        body.set('csrf_token', csrfToken);
        body.set('items', JSON.stringify(stored));
        fetch(BASE_URL + 'api/cart.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString(),
            credentials: 'same-origin'
        }).then(function (res) { return res.json(); }).then(function (data) {
            if (data && data.ok && data.count > 0) {
                updateCartCounters(data.count);
                if (window.location.pathname.indexOf('panier.php') !== -1) {
                    window.location.reload();
                }
            }
        }).catch(function () { });
    }

    /* ---------- Header : menu mobile et recherche ---------- */

    var menuToggle = $('#menu-toggle');
    var mobileMenu = $('#mobile-menu');
    if (menuToggle && mobileMenu) {
        menuToggle.addEventListener('click', function () {
            var open = menuToggle.classList.toggle('open');
            mobileMenu.hidden = !open;
            menuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    var searchToggle = $('#search-toggle');
    var searchBar = $('#search-bar');
    if (searchToggle && searchBar) {
        searchToggle.addEventListener('click', function () {
            var willOpen = searchBar.hidden;
            searchBar.hidden = !willOpen;
            searchToggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            if (willOpen) {
                var input = searchBar.querySelector('input[type="search"]');
                if (input) input.focus();
            }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                searchBar.hidden = true;
                searchToggle.setAttribute('aria-expanded', 'false');
                if (menuToggle && !mobileMenu.hidden) {
                    menuToggle.classList.remove('open');
                    mobileMenu.hidden = true;
                }
            }
        });
    }

    /* ---------- Apparitions au scroll ---------- */

    if ('IntersectionObserver' in window) {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });
        $$('.reveal').forEach(function (el) { observer.observe(el); });
    } else {
        $$('.reveal').forEach(function (el) { el.classList.add('visible'); });
    }

    /* ---------- Ajout au panier ---------- */

    $$('.add-to-cart-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var productId = parseInt(form.dataset.productId, 10);
            var qtyInput = form.querySelector('input[name="quantity"]');
            var quantity = qtyInput ? parseInt(qtyInput.value, 10) || 1 : 1;
            var button = form.querySelector('button[type="submit"]');
            if (button) button.disabled = true;

            apiCart({ action: 'add', product_id: productId, quantity: quantity })
                .then(function (data) {
                    if (button) button.disabled = false;
                    if (data && data.ok) {
                        updateCartCounters(data.count);
                        showToast('Produit ajouté au panier');
                        var counters = ['#cart-count'];
                        counters.forEach(function (sel) {
                            var el = $(sel);
                            if (el) {
                                el.classList.remove('bump');
                                void el.offsetWidth;
                                el.classList.add('bump');
                            }
                        });
                    } else {
                        showToast((data && data.error) || 'Ajout impossible');
                    }
                })
                .catch(function () {
                    if (button) button.disabled = false;
                    showToast('Connexion impossible, réessayez');
                });
        });
    });

    /* ---------- Sélecteur de quantité (fiche produit) ---------- */

    $$('.qty-selector').forEach(function (box) {
        var input = box.querySelector('input[type="number"]');
        if (!input) return;
        $$('.qty-btn', box).forEach(function (btn) {
            btn.addEventListener('click', function () {
                var delta = parseInt(btn.dataset.qtyDelta || btn.dataset.cartDelta, 10) || 0;
                var min = parseInt(input.min, 10) || 0;
                var max = parseInt(input.max, 10) || 999;
                var value = parseInt(input.value, 10) || 0;
                input.value = Math.min(max, Math.max(min, value + delta));
                input.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });
    });

    /* ---------- Panier : mise à jour / suppression ---------- */

    function refreshCartSummary() {
        var rows = $$('.cart-item');
        var subtotal = 0;
        var count = 0;
        rows.forEach(function (row) {
            var qtyInput = $('.cart-qty', row);
            var qty = qtyInput ? parseInt(qtyInput.value, 10) || 0 : 0;
            var unitPrice = row.dataset.unitPrice ? parseInt(row.dataset.unitPrice, 10) : null;
            if (unitPrice === null) return;
            var lineTotalEl = $('.cart-line-total', row);
            if (lineTotalEl) {
                lineTotalEl.textContent = formatFcfa(unitPrice * qty);
            }
            subtotal += unitPrice * qty;
            count += qty;
        });
        var subtotalEl = $('#cart-subtotal');
        if (subtotalEl) subtotalEl.textContent = formatFcfa(subtotal);
        updateCartCounters(count);
        if (count === 0) window.location.reload();
    }

    function formatFcfa(amount) {
        return amount.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' FCFA';
    }

    $$('.qty-btn[data-cart-delta]').forEach(function (btn) {
        /* géré par le sélecteur de quantité générique ci-dessus */
    });

    $$('.cart-qty').forEach(function (input) {
        input.addEventListener('change', function () {
            var productId = parseInt(input.dataset.productId, 10);
            var qty = parseInt(input.value, 10) || 0;
            apiCart({ action: 'update', product_id: productId, quantity: qty }).then(function (data) {
                if (data && data.ok) {
                    updateCartCounters(data.count);
                    writeLocalCart();
                    refreshCartSummary();
                } else if (data && data.error) {
                    showToast(data.error);
                }
            }).catch(function () { showToast('Connexion impossible'); });
        });
    });

    $$('.cart-remove').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var productId = parseInt(btn.dataset.cartRemove, 10);
            var row = btn.closest('.cart-item');
            if (row) row.classList.add('removing');
            apiCart({ action: 'remove', product_id: productId }).then(function (data) {
                if (data && data.ok) {
                    updateCartCounters(data.count);
                    writeLocalCart();
                    if (row) setTimeout(function () { row.remove(); refreshCartSummary(); }, 250);
                }
            }).catch(function () { showToast('Connexion impossible'); if (row) row.classList.remove('removing'); });
        });
    });

    if ($('.cart-item')) {
        $$('.cart-item').forEach(function (row) {
            var img = $('.cart-item-price', row);
            if (img) {
                var match = img.textContent.match(/^([\d\s]+)\s*FCFA/);
                if (match) row.dataset.unitPrice = match[1].replace(/\s/g, '');
            }
        });
        writeLocalCart();
    } else {
        clearLocalCart();
    }
    restoreCart();

    /* ---------- Galerie produit ---------- */

    var mainImg = $('#gallery-main-img');
    if (mainImg) {
        $$('.gallery-thumb').forEach(function (thumb) {
            thumb.addEventListener('click', function () {
                mainImg.src = thumb.dataset.src;
                $$('.gallery-thumb').forEach(function (t) { t.classList.remove('active'); });
                thumb.classList.add('active');
                mainImg.style.opacity = '0';
                requestAnimationFrame(function () {
                    mainImg.style.transition = 'opacity 0.3s ease';
                    mainImg.style.opacity = '1';
                });
            });
        });
    }

    /* ---------- Boutique : filtres ---------- */

    var filtersToggle = $('#filters-toggle');
    var filtersPanel = $('#shop-filters');
    if (filtersToggle && filtersPanel) {
        filtersToggle.addEventListener('click', function () {
            var open = filtersPanel.classList.toggle('open');
            filtersToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            document.body.style.overflow = open ? 'hidden' : '';
        });
    }

    var priceRange = $('#price-range');
    var priceLabel = $('#price-range-label');
    if (priceRange && priceLabel) {
        priceRange.addEventListener('input', function () {
            priceLabel.textContent = formatFcfa(parseInt(priceRange.value, 10));
        });
    }

    var sortSelect = $('#tri');
    if (sortSelect) {
        sortSelect.addEventListener('change', function () {
            var form = $('#sort-form');
            if (form) form.submit();
        });
    }

    /* ---------- Commande : aperçu des frais ---------- */

    var regionSelect = $('#region');
    var cityInput = $('#city');
    var feePreview = $('#delivery-fee-preview');
    var totalPreview = $('#total-preview');

    function deliveryMode() {
        var checked = document.querySelector('input[name="delivery_mode"]:checked');
        return checked ? checked.value : 'livraison';
    }

    function updateFeePreview() {
        if (!feePreview || !totalPreview) return;
        var dakar = parseInt(feePreview.dataset.feeDakar || '2000', 10);
        var regions = parseInt(feePreview.dataset.feeRegions || '3500', 10);
        var fee;
        if (deliveryMode() === 'retrait') {
            fee = 0;
        } else {
            var region = regionSelect ? regionSelect.value : '';
            fee = (region && region !== 'Dakar') ? regions : dakar;
        }
        var rows = $$('.summary-item strong');
        var subtotal = 0;
        rows.forEach(function (el) {
            var num = parseInt(el.textContent.replace(/[^\d]/g, ''), 10) || 0;
            subtotal += num;
        });
        feePreview.textContent = formatFcfa(fee);
        totalPreview.textContent = formatFcfa(subtotal + fee);
    }

    if (feePreview && totalPreview) {
        if (regionSelect) regionSelect.addEventListener('change', updateFeePreview);
        if (cityInput) cityInput.addEventListener('change', updateFeePreview);
        $$('input[name="delivery_mode"]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                var addressFields = $('#delivery-address-fields');
                if (addressFields) addressFields.hidden = deliveryMode() === 'retrait';
                updateFeePreview();
            });
        });
        updateFeePreview();
    }

    /* ---------- Favoris (localStorage) ---------- */

    var FAV_KEY = 'alba_favoris_v1';

    function readFavorites() {
        try {
            var raw = JSON.parse(localStorage.getItem(FAV_KEY) || '[]');
            return Array.isArray(raw) ? raw.filter(function (id) { return parseInt(id, 10) > 0; }) : [];
        } catch (e) { return []; }
    }

    function writeFavorites(ids) {
        try { localStorage.setItem(FAV_KEY, JSON.stringify(ids)); } catch (e) { }
    }

    function updateFavCounters() {
        var count = readFavorites().length;
        var el = $('#fav-count-bottom');
        if (el) {
            el.textContent = count;
            if (count > 0) { el.removeAttribute('hidden'); } else { el.setAttribute('hidden', ''); }
        }
    }

    function syncFavButtons() {
        var ids = readFavorites();
        $$('.fav-toggle').forEach(function (btn) {
            var active = ids.indexOf(parseInt(btn.dataset.favId, 10)) !== -1;
            btn.classList.toggle('active', active);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('.fav-toggle') : null;
        if (!btn) return;
        e.preventDefault();
        var id = parseInt(btn.dataset.favId, 10);
        var ids = readFavorites();
        var index = ids.indexOf(id);
        if (index === -1) {
            ids.push(id);
            showToast('Ajouté à vos favoris');
        } else {
            ids.splice(index, 1);
            showToast('Retiré de vos favoris');
        }
        writeFavorites(ids);
        syncFavButtons();
        updateFavCounters();
        if (typeof window.renderFavorisPage === 'function') window.renderFavorisPage();
    });

    /* ---------- Page favoris ---------- */

    window.renderFavorisPage = function () {
        var grid = $('#favoris-grid');
        var empty = $('#favoris-empty');
        if (!grid) return;
        var ids = readFavorites();
        if (!ids.length) {
            grid.hidden = true;
            grid.innerHTML = '';
            if (empty) empty.hidden = false;
            updateFavCounters();
            return;
        }
        fetch(BASE_URL + 'api/favoris.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ csrf_token: csrfToken, ids: ids }),
            credentials: 'same-origin'
        }).then(function (res) { return res.json(); }).then(function (data) {
            if (!data || !data.ok) return;
            if (!data.products.length) {
                grid.hidden = true;
                if (empty) empty.hidden = false;
                updateFavCounters();
                return;
            }
            var escHtml = function (s) {
                return String(s).replace(/[&<>"']/g, function (c) {
                    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
                });
            };
            grid.innerHTML = data.products.map(function (p) {
                var url = BASE_URL + 'produit.php?slug=' + encodeURIComponent(p.slug);
                var name = escHtml(p.name);
                var badges = '';
                if (p.stock <= 0) {
                    badges = '<span class="badge badge-out">Rupture</span>';
                } else {
                    if (p.promo) badges += '<span class="badge badge-promo">Promo</span>';
                    if (p.is_new) badges += '<span class="badge">Nouveau</span>';
                    if (p.is_best_seller) badges += '<span class="badge">Best-seller</span>';
                }
                var action = p.stock > 0
                    ? '<button type="button" class="btn btn-primary btn-small" data-fav-add-cart="' + p.id + '">Ajouter</button>'
                    : '<span class="btn btn-disabled btn-small">Indisponible</span>';
                return '<article class="product-card reveal visible">' +
                    '<div class="product-card-media">' +
                    '<a href="' + url + '"><img src="' + BASE_URL + escHtml(p.image) + '" alt="' + name + '" loading="lazy" width="600" height="600"></a>' +
                    '<button type="button" class="fav-toggle active" data-fav-id="' + p.id + '" aria-label="Retirer des favoris" aria-pressed="true">' +
                    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M12 20.5C7 16.5 3.5 13.2 3.5 9.4 3.5 6.9 5.4 5 7.9 5c1.6 0 3.1.8 4.1 2.2C13 5.8 14.5 5 16.1 5c2.5 0 4.4 1.9 4.4 4.4 0 3.8-3.5 7.1-8.5 11.1z"/></svg>' +
                    '</button>' +
                    '<div class="product-badges">' + badges + '</div></div>' +
                    '<div class="product-card-body">' +
                    (p.category_name ? '<p class="product-category">' + escHtml(p.category_name) + '</p>' : '') +
                    '<h3 class="product-title"><a href="' + url + '">' + name + '</a></h3>' +
                    '<p class="product-price">' +
                    (p.promo ? '<span class="price-old">' + formatFcfa(p.price) + '</span>' : '') +
                    '<span class="price-current">' + formatFcfa(p.effective_price) + '</span></p>' +
                    '<div class="product-card-actions">' + action +
                    '<a class="link-arrow" href="' + url + '">Voir le produit →</a></div>' +
                    '</div></article>';
            }).join('');
            grid.hidden = false;
            if (empty) empty.hidden = true;
            updateFavCounters();
        }).catch(function () { });
    };

    if ($('#favoris-grid')) {
        window.renderFavorisPage();
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('[data-fav-add-cart]') : null;
        if (!btn) return;
        e.preventDefault();
        var productId = parseInt(btn.dataset.favAddCart, 10);
        btn.disabled = true;
        apiCart({ action: 'add', product_id: productId, quantity: 1 }).then(function (data) {
            btn.disabled = false;
            if (data && data.ok) {
                updateCartCounters(data.count);
                showToast('Produit ajouté au panier');
            } else {
                showToast((data && data.error) || 'Ajout impossible');
            }
        }).catch(function () {
            btn.disabled = false;
            showToast('Connexion impossible, réessayez');
        });
    });

    syncFavButtons();
    updateFavCounters();

    /* ---------- Marque la page active ---------- */

    var path = window.location.pathname.split('/').pop() || 'index.php';
    $$('.main-nav a, .mobile-bottom-nav a').forEach(function (link) {
        var href = (link.getAttribute('href') || '').split('?')[0].split('#')[0];
        if (href && href === path) {
            if (link.closest('.mobile-bottom-nav')) link.classList.add('active');
        }
    });
})();
