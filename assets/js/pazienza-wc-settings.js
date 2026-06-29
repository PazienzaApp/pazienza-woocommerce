(function ($) {
    var data = window.pazienzaWcSettingsData || {};

    // Importa dati azienda
    $('#pazienza_import_company').on('click', function () {
        var $btn  = $(this),
            $spin = $('#pazienza_import_company_spinner'),
            $res  = $('#pazienza_import_company_result');
        $btn.prop('disabled', true);
        $spin.addClass('is-active');
        $res.text('');
        $.post(window.ajaxurl, {
            action: 'pazienza_wc_import_company',
            nonce:  data.nonceImportCompany,
        }, function (r) {
            $spin.removeClass('is-active');
            $btn.prop('disabled', false);
            if (r.success) {
                $res.css('color', '#007017').text(r.data.message);
            } else {
                $res.css('color', '#d63638').text(r.data || data.errorImport || 'Errore durante l\'importazione.');
            }
        }).fail(function () {
            $spin.removeClass('is-active');
            $btn.prop('disabled', false);
            $res.css('color', '#d63638').text(data.errorNetwork || 'Errore di rete.');
        });
    });

    // Importa aliquote IVA
    $('#pazienza_import_rates').on('click', function () {
        var $btn  = $(this),
            $spin = $('#pazienza_import_spinner'),
            $res  = $('#pazienza_import_result');
        $btn.prop('disabled', true);
        $spin.addClass('is-active');
        $res.text('');
        $.post(window.ajaxurl, {
            action: 'pazienza_wc_import_tax_rates',
            nonce:  data.nonceImportRates,
        }, function (r) {
            $spin.removeClass('is-active');
            $btn.prop('disabled', false);
            if (r.success) {
                $res.css('color', '#007017').text(r.data.message);
                setTimeout(function () { location.reload(); }, 1200);
            } else {
                $res.css('color', '#d63638').text(r.data || data.errorImport || 'Errore durante l\'importazione.');
            }
        }).fail(function () {
            $spin.removeClass('is-active');
            $btn.prop('disabled', false);
            $res.css('color', '#d63638').text(data.errorNetwork || 'Errore di rete.');
        });
    });
})(jQuery);
