(function () {
    'use strict';

    var data = window.technoshopCartData || {};
    var cartItems = data.items || {};
    var pendingProducts = {};

    var ARROW_SVG =
        '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' +
        '<path d="M3.333 8h9.334M8.667 4l4 4-4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>' +
        '</svg>';

    function isAjaxCartButton(btn) {
        if (!btn) {
            return false;
        }
        return (
            (btn.classList.contains('ajax_add_to_cart') ||
                btn.classList.contains('wc-block-components-product-button__button')) &&
            !btn.classList.contains('product_type_variable') &&
            !btn.classList.contains('product_type_grouped') &&
            !btn.classList.contains('product_type_external')
        );
    }

    function getProductIdFromWrapper(wrapper) {
        var btn = wrapper.querySelector('[data-product_id]');
        if (!btn) {
            return null;
        }
        var id = parseInt(btn.getAttribute('data-product_id'), 10);
        return isNaN(id) ? null : id;
    }

    function getDefaultAddToCartText(wrapper, btn) {
        var ctxAttr = wrapper.getAttribute('data-wp-context');
        if (ctxAttr) {
            try {
                var ctx = JSON.parse(ctxAttr);
                if (ctx && ctx.addToCartText) {
                    return ctx.addToCartText;
                }
            } catch (e) {
            }
        }
        return (btn && btn.getAttribute('data-default-text')) || 'В корзину';
    }

    function parseInCartTextQuantity(wrapper) {
        var span = wrapper.querySelector('.wc-block-components-product-button__button span');
        if (!span) {
            return 0;
        }
        var text = (span.textContent || '').trim();
        var match = text.match(/^(\d+)\s+(?:в\s+корзине|in\s+cart)/i);
        return match ? parseInt(match[1], 10) : 0;
    }

    // Создаём блок - 1 + и кнопку Корзина
    function buildControls(productId, qty) {
        var container = document.createElement('div');
        container.className = 'technoshop-cart-controls';
        container.setAttribute('data-product-id', String(productId));

        var stepper = document.createElement('div');
        stepper.className = 'technoshop-qty-stepper';

        var minusBtn = document.createElement('button');
        minusBtn.type = 'button';
        minusBtn.className = 'technoshop-qty-btn technoshop-qty-minus';
        minusBtn.setAttribute('aria-label', 'Уменьшить количество');
        minusBtn.textContent = '−';

        var qtyValue = document.createElement('span');
        qtyValue.className = 'technoshop-qty-value';
        qtyValue.textContent = String(qty);

        var plusBtn = document.createElement('button');
        plusBtn.type = 'button';
        plusBtn.className = 'technoshop-qty-btn technoshop-qty-plus';
        plusBtn.setAttribute('aria-label', 'Увеличить количество');
        plusBtn.textContent = '+';

        stepper.appendChild(minusBtn);
        stepper.appendChild(qtyValue);
        stepper.appendChild(plusBtn);

        var goCart = document.createElement('a');
        goCart.href = data.cartUrl || '/cart/';
        goCart.className = 'technoshop-go-cart-btn';
        goCart.innerHTML = '<span>Корзина</span>' + ARROW_SVG;

        container.appendChild(stepper);
        container.appendChild(goCart);

        return container;
    }

    // Переключаем состояние кнопки товара в зависимости от количества в корзине
    function renderWrapperState(wrapper, qty) {
        var btn = wrapper.querySelector('.wc-block-components-product-button__button, .add_to_cart_button');
        if (!isAjaxCartButton(btn)) {
            return;
        }

        var productId = getProductIdFromWrapper(wrapper);
        if (!productId) {
            return;
        }

        var existingControls = wrapper.querySelector('.technoshop-cart-controls');
        var addedLinks = wrapper.querySelectorAll('.added_to_cart');

        if (qty > 0) {
            btn.classList.add('technoshop-hidden-btn');
            addedLinks.forEach(function (link) {
                link.style.setProperty('display', 'none', 'important');
                if (link.parentElement && link.parentElement.hasAttribute('data-wp-bind--hidden')) {
                    link.parentElement.style.setProperty('display', 'none', 'important');
                }
            });

            if (existingControls) {
                var valEl = existingControls.querySelector('.technoshop-qty-value');
                if (valEl) {
                    valEl.textContent = String(qty);
                }
            } else {
                wrapper.appendChild(buildControls(productId, qty));
            }
            wrapper.classList.add('technoshop-in-cart');
            delete wrapper.dataset.technoshopReset;
        } else {
            if (existingControls) {
                existingControls.remove();
            }
            btn.classList.remove('technoshop-hidden-btn', 'added');
            btn.style.removeProperty('display');

            var span = btn.querySelector('span');
            if (span) {
                span.textContent = getDefaultAddToCartText(wrapper, btn);
            }

            addedLinks.forEach(function (link) {
                link.style.setProperty('display', 'none', 'important');
            });

            wrapper.classList.remove('technoshop-in-cart');
            wrapper.dataset.technoshopReset = '1';
        }
    }

    function getAllWrappers() {
        return document.querySelectorAll('.wc-block-components-product-button, .custom-cart-btn, .wc-block-grid__product-add-to-cart');
    }

    function syncProductEverywhere(productId, qty) {
        if (qty > 0) {
            cartItems[productId] = qty;
        } else {
            delete cartItems[productId];
        }

        getAllWrappers().forEach(function (wrapper) {
            var id = getProductIdFromWrapper(wrapper);
            if (id === productId) {
                renderWrapperState(wrapper, qty);
            }
        });
    }

    function applyFragments(fragments) {
        if (!fragments || typeof fragments !== 'object') {
            return;
        }
        Object.keys(fragments).forEach(function (selector) {
            var html = fragments[selector];
            document.querySelectorAll(selector).forEach(function (el) {
                el.outerHTML = html;
            });
        });
        if (window.jQuery) {
            window.jQuery(document.body).trigger('wc_fragments_refreshed');
        }
    }

    function setControlsLoading(productId, isLoading) {
        document.querySelectorAll('.technoshop-cart-controls[data-product-id="' + productId + '"]').forEach(function (el) {
            if (isLoading) {
                el.classList.add('is-loading');
            } else {
                el.classList.remove('is-loading');
            }
        });
    }

    // Отправляем новое количество на сервер через AJAX
    function updateProductQuantity(productId, newQty) {
        if (!data.ajaxUrl || pendingProducts[productId]) {
            return;
        }

        pendingProducts[productId] = true;
        setControlsLoading(productId, true);

        var body = new URLSearchParams();
        body.append('action', 'technoshop_update_cart_qty');
        body.append('nonce', data.nonce || '');
        body.append('product_id', String(productId));
        body.append('quantity', String(Math.max(0, newQty)));

        fetch(data.ajaxUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
            },
            body: body.toString()
        })
            .then(function (res) {
                return res.json();
            })
            .then(function (json) {
                if (json && json.success && json.data) {
                    cartItems = json.data.items || {};
                    var confirmedQty = parseInt(cartItems[productId], 10) || 0;
                    syncProductEverywhere(productId, confirmedQty);
                    if (json.data.fragments) {
                        applyFragments(json.data.fragments);
                    }
                }
            })
            .catch(function () {
                var prevQty = parseInt(cartItems[productId], 10) || 0;
                syncProductEverywhere(productId, prevQty);
            })
            .finally(function () {
                pendingProducts[productId] = false;
                setControlsLoading(productId, false);
            });
    }

    function initWrapper(wrapper) {
        var productId = getProductIdFromWrapper(wrapper);
        if (!productId) {
            return;
        }

        var qty = parseInt(cartItems[productId], 10) || 0;
        if (qty === 0 && !wrapper.dataset.technoshopReset) {
            qty = parseInCartTextQuantity(wrapper);
            if (qty > 0) {
                cartItems[productId] = qty;
            }
        }

        if (qty > 0) {
            renderWrapperState(wrapper, qty);
        }
    }

    // Следим за перерисовкой кнопок в блоках WooCommerce
    function observeBlockButtons() {
        if (typeof MutationObserver === 'undefined') {
            return;
        }

        var observer = new MutationObserver(function (mutations) {
            mutations.forEach(function (mutation) {
                var target = mutation.target;
                var wrapper = target.nodeType === 1
                    ? target.closest('.wc-block-components-product-button')
                    : (target.parentElement ? target.parentElement.closest('.wc-block-components-product-button') : null);

                if (!wrapper) {
                    return;
                }

                var productId = getProductIdFromWrapper(wrapper);
                if (!productId || pendingProducts[productId]) {
                    return;
                }

                if (wrapper.dataset.technoshopReset === '1' && !wrapper.classList.contains('technoshop-in-cart')) {
                    var btn = wrapper.querySelector('.wc-block-components-product-button__button');
                    var span = btn ? btn.querySelector('span') : null;
                    var defaultText = getDefaultAddToCartText(wrapper, btn);
                    if (span && span.textContent !== defaultText && parseInCartTextQuantity(wrapper) > 0) {
                        if (wrapper.dataset.technoshopAdding === '1') {
                            delete wrapper.dataset.technoshopAdding;
                            syncProductEverywhere(productId, 1);
                        } else {
                            span.textContent = defaultText;
                        }
                    }
                    return;
                }

                var parsedQty = parseInCartTextQuantity(wrapper);
                if (parsedQty > 0 && !wrapper.classList.contains('technoshop-in-cart')) {
                    syncProductEverywhere(productId, parsedQty);
                }
            });
        });

        observer.observe(document.body, {
            childList: true,
            subtree: true,
            characterData: true
        });
    }

    // Обработка кликов по плюсу и минусу
    function bindDelegatedEvents() {
        document.addEventListener('click', function (e) {
            var minusBtn = e.target.closest('.technoshop-qty-minus');
            if (minusBtn) {
                e.preventDefault();
                e.stopPropagation();
                var controls = minusBtn.closest('.technoshop-cart-controls');
                if (!controls) {
                    return;
                }
                var productId = parseInt(controls.getAttribute('data-product-id'), 10);
                var valEl = controls.querySelector('.technoshop-qty-value');
                var current = valEl ? (parseInt(valEl.textContent, 10) || 1) : 1;
                if (productId) {
                    updateProductQuantity(productId, current - 1);
                }
                return;
            }

            var plusBtn = e.target.closest('.technoshop-qty-plus');
            if (plusBtn) {
                e.preventDefault();
                e.stopPropagation();
                var plusControls = plusBtn.closest('.technoshop-cart-controls');
                if (!plusControls) {
                    return;
                }
                var plusProductId = parseInt(plusControls.getAttribute('data-product-id'), 10);
                var plusValEl = plusControls.querySelector('.technoshop-qty-value');
                var plusCurrent = plusValEl ? (parseInt(plusValEl.textContent, 10) || 1) : 1;
                if (plusProductId) {
                    updateProductQuantity(plusProductId, plusCurrent + 1);
                }
                return;
            }

            var addBtn = e.target.closest('.wc-block-components-product-button__button');
            if (addBtn) {
                var wrapper = addBtn.closest('.wc-block-components-product-button');
                if (wrapper && wrapper.dataset.technoshopReset === '1') {
                    wrapper.dataset.technoshopAdding = '1';
                }
            }
        });
    }

    function init() {
        bindDelegatedEvents();
        getAllWrappers().forEach(initWrapper);
        observeBlockButtons();

        if (window.jQuery) {
            window.jQuery(document.body).on('added_to_cart', function (event, fragments, cartHash, $button) {
                if (!$button || !$button.length) {
                    return;
                }
                var productId = parseInt($button.data('product_id'), 10);
                if (!productId) {
                    return;
                }
                var nextQty = (parseInt(cartItems[productId], 10) || 0) + 1;
                syncProductEverywhere(productId, nextQty);
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
