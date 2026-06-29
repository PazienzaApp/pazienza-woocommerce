/**
 * Gestisce la visibilità condizionale dei campi Pazienza nel checkout WooCommerce.
 *
 * Classic checkout: usa jQuery (garantito da WooCommerce).
 * Block checkout:   usa MutationObserver per intercettare il rendering React.
 *
 * Logica:
 *   - Privato  → mostra CF; nasconde P.IVA
 *   - Azienda  → mostra CF e P.IVA
 *   - (vuoto)  → nasconde tutto
 */
(function ($) {
    'use strict';

    // ── Classic checkout ──────────────────────────────────────────────────

    function updateClassicVisibility(type) {
        var $vat = $('#billing_vat_number_field');
        var $cf  = $('#billing_fiscal_code_field');

        if (type === 'company') {
            $vat.show();
            $cf.show();
        } else if (type === 'person') {
            $vat.hide().find('input').val('');
            $cf.show();
        } else {
            $vat.hide().find('input').val('');
            $cf.hide().find('input').val('');
        }
    }

    function initClassicCheckout() {
        var $typeField = $('#billing_customer_type');
        if (!$typeField.length) return;

        $typeField.on('change', function () {
            updateClassicVisibility($(this).val());
        });

        updateClassicVisibility($typeField.val());
    }

    // ── Block checkout ────────────────────────────────────────────────────

    var blockObserver = null;

    function getBlockFieldWrapper(fieldId) {
        return document.querySelector('[data-id="' + fieldId + '"]') ||
               document.querySelector('.wc-block-components-checkout-step [id*="' + fieldId.replace('/', '\\/') + '"]');
    }

    function updateBlockVisibility(type) {
        var config = window.pazienzaCheckout || {};

        var vatWrapper = getBlockFieldWrapper(config.blockFieldVat || 'pazienza-for-woocommerce/vat-number');
        var cfWrapper  = getBlockFieldWrapper(config.blockFieldCf  || 'pazienza-for-woocommerce/fiscal-code');

        if (!vatWrapper && !cfWrapper) return;

        function show(el) { if (el) el.style.display = ''; }
        function hide(el) {
            if (!el) return;
            el.style.display = 'none';
            var input = el.querySelector('input, select');
            if (input && input.type !== 'checkbox') input.value = '';
        }

        if (type === 'company') {
            show(vatWrapper);
            show(cfWrapper);
        } else if (type === 'person') {
            hide(vatWrapper);
            show(cfWrapper);
        } else {
            hide(vatWrapper);
            hide(cfWrapper);
        }
    }

    function initBlockCheckout() {
        var config  = window.pazienzaCheckout || {};
        var fieldId = config.blockFieldCustomerType || 'pazienza-for-woocommerce/customer-type';

        blockObserver = new MutationObserver(function () {
            var wrapper = getBlockFieldWrapper(fieldId);
            if (!wrapper) return;

            var sel = wrapper.querySelector('select');
            if (sel && !sel.dataset.pazienzaBound) {
                sel.dataset.pazienzaBound = '1';
                sel.addEventListener('change', function () {
                    updateBlockVisibility(this.value);
                });
                updateBlockVisibility(sel.value);
            }
        });

        var checkoutEl = document.querySelector('.wp-block-woocommerce-checkout');
        if (checkoutEl) {
            blockObserver.observe(checkoutEl, { childList: true, subtree: true });
        }
    }

    // ── Bootstrap ─────────────────────────────────────────────────────────

    $(function () {
        if ($('form.woocommerce-checkout').length) {
            initClassicCheckout();
            $(document.body).on('updated_checkout', function () {
                initClassicCheckout();
            });
        }

        if (document.querySelector('.wp-block-woocommerce-checkout')) {
            initBlockCheckout();
        }
    });

}(jQuery));
