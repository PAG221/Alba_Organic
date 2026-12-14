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

    var cityInput = $('#city');
    var feePreview = $('#delivery-fee-preview');
    var totalPreview = $('#total-preview');
    if (cityInput && feePreview && totalPreview) {
        cityInput.addEventListener('change', function () {
            var city = (cityInput.value || '').trim().toLowerCase();
            var dakar = parseInt(feePreview.dataset.feeDakar || '2000', 10);
            var regions = parseInt(feePreview.dataset.feeRegions || '3500', 10);
            var fee = city === 'dakar' ? dakar : regions;
            var rows = $$('.summary-item strong');
            var subtotal = 0;
            rows.forEach(function (el) {
                var num = parseInt(el.textContent.replace(/[^\d]/g, ''), 10) || 0;
                subtotal += num;
            });
            feePreview.textContent = formatFcfa(fee);
            totalPreview.textContent = formatFcfa(subtotal + fee);
        });
    }

    /* ---------- Marque la page active ---------- */

    var path = window.location.pathname.split('/').pop() || 'index.php';
    $$('.main-nav a, .mobile-bottom-nav a').forEach(function (link) {
        var href = (link.getAttribute('href') || '').split('?')[0].split('#')[0];
        if (href && href === path) {
            if (link.closest('.mobile-bottom-nav')) link.classList.add('active');
        }
    });
})();
