(function ($) {
    var data = window.pazienzaWcOrderData || {};

    // Aggiorna stato fattura
    $(document).on('click', '.pazienza-refresh-status', function () {
        var $btn  = $(this),
            $spin = $btn.siblings('.pazienza-refresh-spinner');
        $btn.prop('disabled', true);
        $spin.addClass('is-active');
        $.post(window.ajaxurl, {
            action:   'pazienza_wc_refresh_invoice_status',
            nonce:    $btn.data('nonce'),
            order_id: $btn.data('order-id'),
        }, function (r) {
            $spin.removeClass('is-active');
            $btn.prop('disabled', false);
            if (r.success) {
                $('#pazienza-invoice-status-' + $btn.data('order-id'))
                    .text(r.data.statusLabel)
                    .css('color', r.data.statusColor);
            }
        }).fail(function () {
            $spin.removeClass('is-active');
            $btn.prop('disabled', false);
        });
    });

    // Bottoni azione fattura
    $(document).on('click', '.pazienza-invoice-action', function () {
        var $btn      = $(this),
            orderId   = $btn.data('order-id'),
            $feedback = $('#pazienza-action-feedback-' + orderId),
            $section  = $btn.closest('div[style]');

        $section.find('.pazienza-invoice-action, a.button').prop('disabled', true);
        $feedback.text(data.inProgress || 'In corso…').css('color', '#646970');

        $.post(window.ajaxurl, {
            action:   $btn.data('wp-action'),
            nonce:    $btn.data('nonce'),
            order_id: orderId,
        }, function (r) {
            if (r.success) {
                $feedback.css('color', '#007017').text(r.data.message || '✓');
                if (r.data.reload) {
                    setTimeout(function () { location.reload(); }, 1200);
                } else {
                    $section.find('.pazienza-invoice-action, a.button').prop('disabled', false);
                }
            } else {
                $feedback.css('color', '#d63638').text(r.data || data.errorGeneric || 'Errore.');
                $section.find('.pazienza-invoice-action, a.button').prop('disabled', false);
            }
        }).fail(function () {
            $feedback.css('color', '#d63638').text(data.errorNetwork || 'Errore di rete.');
            $section.find('.pazienza-invoice-action, a.button').prop('disabled', false);
        });
    });
})(jQuery);
