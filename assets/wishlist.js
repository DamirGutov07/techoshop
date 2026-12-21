(function () {
    'use strict';

    var STORAGE_KEY = 'technoshop_wishlist_ids';
    var data = window.technoshopWishlistData || {};

    // Список ID товаров в избранном из localStorage
    function getIds() {
        try {
            var raw = localStorage.getItem(STORAGE_KEY);
            var parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed.map(Number).filter(Boolean) : [];
        } catch (e) {
            return [];
        }
    }

    function saveIds(ids) {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(ids));
        } catch (e) {
        }
    }

    // Добавление или удаление товара из избранного
    function toggleId(productId) {
        var ids = getIds();
        var idx = ids.indexOf(productId);
        if (idx === -1) {
            ids.push(productId);
        } else {
            ids.splice(idx, 1);
        }
        saveIds(ids);
        syncUI();
    }

    function getProductIdFromCard(card) {
        var btn = card.querySelector('[data-product_id]');
        if (btn) {
            return parseInt(btn.getAttribute('data-product_id'), 10) || 0;
        }
        if (card.className) {
            var match = card.className.match(/\bpost-(\d+)\b/);
            if (match) {
                return parseInt(match[1], 10) || 0;
            }
        }
        return 0;
    }

    // Добавляем иконку сердечка на карточки товаров
    function injectCardButtons() {
        var cards = document.querySelectorAll(
            '.wp-block-woocommerce-product-collection .wc-block-product, .woocommerce ul.products li.product'
        );
        cards.forEach(function (card) {
            if (card.querySelector('.technoshop-wishlist-btn')) {
                return;
            }
            var productId = getProductIdFromCard(card);
            if (!productId) {
                return;
            }

            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'technoshop-wishlist-btn';
            btn.setAttribute('data-product-id', String(productId));
            btn.setAttribute('aria-label', 'Добавить в избранное');
            btn.innerHTML =
                '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">' +
                '<path d="M12 21s-7-4.5-9.5-9A5.5 5.5 0 0 1 12 6.5 5.5 5.5 0 0 1 21.5 12C19 16.5 12 21 12 21z"/>' +
                '</svg>';

            btn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                toggleId(productId);
            });

            card.appendChild(btn);
        });
    }

    function injectHeaderIcon() {
        var container = document.querySelector('.header-woo-icon-container');
        if (!container || container.querySelector('.technoshop-header-wishlist')) {
            return;
        }

        var box = document.createElement('div');
        box.className = 'woocommerce-bar-icons technoshop-header-wishlist';
        box.innerHTML =
            '<a class="technoshop-header-wishlist-link" href="' + (data.wishlistUrl || '/wishlist/') + '" title="Избранное">' +
            '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.9">' +
            '<path d="M12 21s-7-4.5-9.5-9A5.5 5.5 0 0 1 12 6.5 5.5 5.5 0 0 1 21.5 12C19 16.5 12 21 12 21z"/>' +
            '</svg>' +
            '<span class="technoshop-wishlist-count">0</span>' +
            '</a>';

        var cartBlock = container.querySelector('.header-cart');
        if (cartBlock && cartBlock.parentElement) {
            container.insertBefore(box, cartBlock.parentElement);
        } else {
            container.appendChild(box);
        }
    }

    function syncUI() {
        var ids = getIds();

        document.querySelectorAll('.technoshop-wishlist-btn').forEach(function (btn) {
            var id = parseInt(btn.getAttribute('data-product-id'), 10);
            if (ids.indexOf(id) !== -1) {
                btn.classList.add('is-active');
            } else {
                btn.classList.remove('is-active');
            }
        });

        document.querySelectorAll('.technoshop-wishlist-count').forEach(function (el) {
            el.textContent = String(ids.length);
            el.style.display = ids.length > 0 ? 'inline-flex' : 'none';
        });
    }

    // Отрисовка страницы Избранное
    function renderWishlistPage() {
        var container = document.getElementById('technoshop-wishlist-page');
        if (!container || !data.ajaxUrl) {
            return;
        }

        var ids = getIds();
        if (ids.length === 0) {
            container.innerHTML =
                '<div class="technoshop-wishlist-empty">' +
                '<p>В избранном пока нет товаров.</p>' +
                '<a class="technoshop-wishlist-open" href="' + (data.shopUrl || '/') + '">Перейти в каталог</a>' +
                '</div>';
            return;
        }

        var body = new URLSearchParams();
        body.append('action', 'technoshop_get_wishlist_products');
        body.append('ids', ids.join(','));

        fetch(data.ajaxUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: body.toString()
        })
            .then(function (r) { return r.json(); })
            .then(function (json) {
                if (json && json.success && json.data && json.data.html) {
                    container.innerHTML = json.data.html;
                    container.querySelectorAll('.technoshop-wishlist-remove').forEach(function (btn) {
                        btn.addEventListener('click', function () {
                            var id = parseInt(btn.getAttribute('data-product-id'), 10);
                            toggleId(id);
                            renderWishlistPage();
                        });
                    });
                } else {
                    container.innerHTML = '<p>Список избранного пуст.</p>';
                }
            });
    }

    function formatProductsCount(n) {
        var mod10 = n % 10;
        var mod100 = n % 100;
        if (mod10 === 1 && mod100 !== 11) {
            return n + ' товар';
        }
        if (mod10 >= 2 && mod10 <= 4 && (mod100 < 12 || mod100 > 14)) {
            return n + ' товара';
        }
        return n + ' товаров';
    }

    // Кнопка В избранное и счётчик товаров на странице корзины
    function enhanceCartPage() {
        var totalsTitle = document.querySelector('.wp-block-woocommerce-cart-totals-block .wc-block-cart__totals-title');
        if (totalsTitle) {
            if (totalsTitle.textContent.trim() !== 'В корзине') {
                totalsTitle.textContent = 'В корзине';
            }

            var totalQty = 0;
            document.querySelectorAll('.wc-block-cart-items__row .wc-block-components-quantity-selector__input').forEach(function (inp) {
                totalQty += parseInt(inp.value, 10) || 0;
            });

            var countEl = document.querySelector('.technoshop-cart-summary-count');
            if (!countEl) {
                countEl = document.createElement('div');
                countEl.className = 'technoshop-cart-summary-count';
                totalsTitle.insertAdjacentElement('afterend', countEl);
            }
            countEl.textContent = formatProductsCount(totalQty);
        }

        var couponBtn = document.querySelector('.wp-block-woocommerce-cart-totals-block .wc-block-components-panel__button span')
            || document.querySelector('.wp-block-woocommerce-cart-totals-block .wc-block-components-panel__button');
        if (couponBtn && couponBtn.textContent.trim() === 'Добавить купоны') {
            couponBtn.textContent = 'Использовать промокод';
        }

        document.querySelectorAll('.wc-block-cart-items__row').forEach(function (row) {
            if (row.querySelector('.technoshop-cart-fav-btn')) {
                return;
            }
            var link = row.querySelector('.wc-block-components-product-name');
            var removeWrap = row.querySelector('.wc-block-cart-item__quantity');
            if (!link || !removeWrap) {
                return;
            }

            var productId = 0;
            var idMatch = row.innerHTML.match(/data-product_id="(\d+)"/);
            if (idMatch) {
                productId = parseInt(idMatch[1], 10);
            } else {
                var codeEl = row.querySelector('.wc-block-components-product-details__kod-tovara .wc-block-components-product-details__value');
                if (codeEl) {
                    productId = parseInt(codeEl.textContent.replace('#', '').trim(), 10) || 0;
                }
            }
            if (!productId) {
                return;
            }

            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'technoshop-cart-fav-btn technoshop-wishlist-btn';
            btn.setAttribute('data-product-id', String(productId));
            btn.innerHTML =
                '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">' +
                '<path d="M12 21s-7-4.5-9.5-9A5.5 5.5 0 0 1 12 6.5 5.5 5.5 0 0 1 21.5 12C19 16.5 12 21 12 21z"/>' +
                '</svg>' +
                '<span>В избранное</span>';

            btn.addEventListener('click', function (e) {
                e.preventDefault();
                toggleId(productId);
            });

            removeWrap.appendChild(btn);
        });
    }

        function init() {
        injectHeaderIcon();
        injectCardButtons();
        syncUI();
        renderWishlistPage();
        enhanceCartPage();
        setTimeout(function () {
            enhanceCartPage();
            syncUI();
        }, 800);

        var cartRoot = document.querySelector('.wp-block-woocommerce-cart');
        if (cartRoot && typeof MutationObserver !== 'undefined') {
            var cartTimer = null;
            var cartObserver = new MutationObserver(function () {
                clearTimeout(cartTimer);
                cartTimer = setTimeout(function () {
                    enhanceCartPage();
                    syncUI();
                }, 150);
            });
            cartObserver.observe(cartRoot, { childList: true, subtree: true });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
