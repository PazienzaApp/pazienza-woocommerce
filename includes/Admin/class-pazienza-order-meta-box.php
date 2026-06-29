<?php
defined('ABSPATH') || exit;

/**
 * Meta box laterale nella pagina ordine WooCommerce.
 * Mostra lo stato della fattura Pazienza e i bottoni di gestione.
 * Compatibile con HPOS e legacy post-based orders.
 */
class Pazienza_WC_Order_Meta_Box
{
    public function register(): void
    {
        add_action('add_meta_boxes', [$this, 'add_meta_box']);
    }

    public function add_meta_box(): void
    {
        add_meta_box(
            'pazienza_invoice_status',
            __('Fattura Pazienza', 'pazienza-for-woocommerce'),
            [$this, 'render'],
            wc_get_page_screen_id('shop-order'),
            'side',
            'default'
        );
    }

    // ── Render ────────────────────────────────────────────────────────────────

    /** @param \WP_Post|\WC_Order $post_or_order */
    public function render(mixed $post_or_order): void
    {
        $order = $post_or_order instanceof \WC_Order
            ? $post_or_order
            : wc_get_order($post_or_order->ID);

        if (!$order instanceof \WC_Order) {
            return;
        }

        $invoice_id  = $order->get_meta('_pazienza_invoice_id');
        $customer_id = $order->get_meta('_pazienza_customer_id');
        $status      = self::normalize_status($order->get_meta('_pazienza_invoice_status') ?: 0);
        $synced_at   = $order->get_meta('_pazienza_invoice_synced_at');
        $sync_error  = $order->get_meta('_pazienza_sync_error');
        $order_id    = $order->get_id();

        if (!$invoice_id && !$sync_error) {
            echo '<p style="color:#888;margin:0">'
                . esc_html__('Ordine non ancora sincronizzato con Pazienza.', 'pazienza-for-woocommerce')
                . '</p>';
            return;
        }

        if ($sync_error): ?>
            <p style="color:#d63638;margin:0 0 10px">
                <strong><?php esc_html_e('Errore di sincronizzazione:', 'pazienza-for-woocommerce'); ?></strong><br>
                <?php echo esc_html($sync_error); ?>
            </p>
        <?php endif;

        if (!$invoice_id) {
            return;
        }

        $status_label  = self::status_label($status);
        $status_color  = self::status_color($status);
        $billing_email = $order->get_billing_email();

        // Visibilità bottoni per stato
        $can_ready    = $status === 'Draft';
        $can_validate = in_array($status, ['Draft', 'ReadyToSend'], true);
        $can_send_sdi = $status === 'ReadyToSend';
        $can_email    = $status !== 'Cancelled' && !empty($billing_email);

        $pdf_url = add_query_arg([
            'action'   => 'pazienza_wc_download_invoice_pdf',
            'order_id' => $order_id,
            'nonce'    => wp_create_nonce('pazienza_wc_download_pdf_' . $order_id),
        ], admin_url('admin-ajax.php'));
        ?>

        <table style="width:100%;font-size:12px;border-collapse:collapse;line-height:1.7">
            <tr>
                <td style="color:#646970"><?php esc_html_e('Fattura', 'pazienza-for-woocommerce'); ?></td>
                <td style="text-align:right;font-family:monospace"><?php echo esc_html(substr($invoice_id, -8)); ?></td>
            </tr>
            <?php if ($customer_id): ?>
            <tr>
                <td style="color:#646970"><?php esc_html_e('Cliente', 'pazienza-for-woocommerce'); ?></td>
                <td style="text-align:right;font-family:monospace"><?php echo esc_html(substr($customer_id, -8)); ?></td>
            </tr>
            <?php endif; ?>
            <tr>
                <td style="color:#646970;padding-top:4px"><?php esc_html_e('Stato', 'pazienza-for-woocommerce'); ?></td>
                <td style="text-align:right;padding-top:4px">
                    <span id="pazienza-invoice-status-<?php echo esc_attr($order_id); ?>"
                          style="color:<?php echo esc_attr($status_color); ?>;font-weight:600">
                        <?php echo esc_html($status_label); ?>
                    </span>
                </td>
            </tr>
            <?php if ($synced_at): ?>
            <tr>
                <td style="color:#646970"><?php esc_html_e('Sincronizzato', 'pazienza-for-woocommerce'); ?></td>
                <td style="text-align:right;color:#646970;font-size:11px">
                    <?php echo esc_html(date_i18n(
                        get_option('date_format') . ' ' . get_option('time_format'),
                        strtotime($synced_at)
                    )); ?>
                </td>
            </tr>
            <?php endif; ?>
        </table>

        <p style="margin:10px 0 4px">
            <button type="button"
                    class="button button-small pazienza-refresh-status"
                    data-order-id="<?php echo esc_attr($order_id); ?>"
                    data-nonce="<?php echo esc_attr(wp_create_nonce('pazienza_wc_refresh_invoice_status')); ?>">
                <?php esc_html_e('Aggiorna stato', 'pazienza-for-woocommerce'); ?>
            </button>
            <span class="spinner pazienza-refresh-spinner" style="float:none;vertical-align:middle"></span>
        </p>

        <div style="border-top:1px solid #eee;margin-top:10px;padding-top:10px">
            <div id="pazienza-action-feedback-<?php echo esc_attr($order_id); ?>"
                 style="font-size:11px;font-weight:500;min-height:1em;margin-bottom:6px"></div>

            <div style="display:flex;flex-direction:column;gap:4px">
                <?php if ($can_ready): ?>
                <button type="button"
                        class="button button-primary button-small pazienza-invoice-action"
                        data-wp-action="pazienza_wc_invoice_ready"
                        data-order-id="<?php echo esc_attr($order_id); ?>"
                        data-nonce="<?php echo esc_attr(wp_create_nonce('pazienza_wc_invoice_ready_' . $order_id)); ?>">
                    <?php esc_html_e("Pronta per l'invio", 'pazienza-for-woocommerce'); ?>
                </button>
                <?php endif; ?>

                <?php if ($can_validate): ?>
                <button type="button"
                        class="button button-small pazienza-invoice-action"
                        data-wp-action="pazienza_wc_invoice_validate_xml"
                        data-order-id="<?php echo esc_attr($order_id); ?>"
                        data-nonce="<?php echo esc_attr(wp_create_nonce('pazienza_wc_invoice_validate_xml_' . $order_id)); ?>">
                    <?php esc_html_e('Verifica XML', 'pazienza-for-woocommerce'); ?>
                </button>
                <?php endif; ?>

                <?php if ($can_send_sdi): ?>
                <button type="button"
                        class="button button-primary button-small pazienza-invoice-action"
                        data-wp-action="pazienza_wc_invoice_send_sdi"
                        data-order-id="<?php echo esc_attr($order_id); ?>"
                        data-nonce="<?php echo esc_attr(wp_create_nonce('pazienza_wc_invoice_send_sdi_' . $order_id)); ?>">
                    <?php esc_html_e('Invia allo SDI', 'pazienza-for-woocommerce'); ?>
                </button>
                <?php endif; ?>

                <a href="<?php echo esc_url($pdf_url); ?>"
                   class="button button-small"
                   target="_blank"
                   rel="noopener">
                    <?php esc_html_e('Scarica PDF', 'pazienza-for-woocommerce'); ?>
                </a>

                <?php if ($can_email): ?>
                <button type="button"
                        class="button button-small pazienza-invoice-action"
                        data-wp-action="pazienza_wc_invoice_send_pdf_email"
                        data-order-id="<?php echo esc_attr($order_id); ?>"
                        data-nonce="<?php echo esc_attr(wp_create_nonce('pazienza_wc_invoice_send_pdf_email_' . $order_id)); ?>"
                        title="<?php /* translators: %s: billing email address */ printf(esc_attr__('Invia a %s', 'pazienza-for-woocommerce'), esc_attr($billing_email)); ?>">
                    <?php esc_html_e('Invia PDF via email', 'pazienza-for-woocommerce'); ?>
                </button>
                <?php endif; ?>
            </div>
        </div>

        <script>
        (function($) {
            // Aggiorna stato
            $(document).on('click', '.pazienza-refresh-status', function() {
                var $btn  = $(this),
                    $spin = $btn.siblings('.pazienza-refresh-spinner');

                $btn.prop('disabled', true);
                $spin.addClass('is-active');

                $.post(ajaxurl, {
                    action:   'pazienza_wc_refresh_invoice_status',
                    nonce:    $btn.data('nonce'),
                    order_id: $btn.data('order-id')
                }, function(r) {
                    $spin.removeClass('is-active');
                    $btn.prop('disabled', false);
                    if (r.success) {
                        $('#pazienza-invoice-status-' + $btn.data('order-id'))
                            .text(r.data.statusLabel)
                            .css('color', r.data.statusColor);
                    }
                }).fail(function() {
                    $spin.removeClass('is-active');
                    $btn.prop('disabled', false);
                });
            });

            // Bottoni azione fattura
            $(document).on('click', '.pazienza-invoice-action', function() {
                var $btn      = $(this),
                    orderId   = $btn.data('order-id'),
                    $feedback = $('#pazienza-action-feedback-' + orderId),
                    $section  = $btn.closest('div[style]');

                $section.find('.pazienza-invoice-action, a.button').prop('disabled', true);
                $feedback.text('<?php echo esc_js(__('In corso…', 'pazienza-for-woocommerce')); ?>').css('color', '#646970');

                $.post(ajaxurl, {
                    action:   $btn.data('wp-action'),
                    nonce:    $btn.data('nonce'),
                    order_id: orderId
                }, function(r) {
                    if (r.success) {
                        $feedback.css('color', '#007017').text(r.data.message || '✓');
                        if (r.data.reload) {
                            setTimeout(function() { location.reload(); }, 1200);
                        } else {
                            $section.find('.pazienza-invoice-action, a.button').prop('disabled', false);
                        }
                    } else {
                        $feedback.css('color', '#d63638').text(r.data || '<?php echo esc_js(__('Errore.', 'pazienza-for-woocommerce')); ?>');
                        $section.find('.pazienza-invoice-action, a.button').prop('disabled', false);
                    }
                }).fail(function() {
                    $feedback.css('color', '#d63638').text('<?php echo esc_js(__('Errore di rete.', 'pazienza-for-woocommerce')); ?>');
                    $section.find('.pazienza-invoice-action, a.button').prop('disabled', false);
                });
            });
        })(jQuery);
        </script>
        <?php
    }

    // ── AJAX: aggiorna stato ──────────────────────────────────────────────────

    public static function ajax_refresh_status(): void
    {
        check_ajax_referer('pazienza_wc_refresh_invoice_status', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(__('Permesso negato.', 'pazienza-for-woocommerce'));
        }

        [$order, $invoice_id, $client] = self::resolve_order_and_client(
            absint(wp_unslash($_POST['order_id'] ?? 0))
        );

        try {
            $invoice = $client->get_invoice($invoice_id);
        } catch (RuntimeException $e) {
            wp_send_json_error($e->getMessage());
            return;
        }

        $status = self::normalize_status($invoice['status'] ?? 0);
        $order->update_meta_data('_pazienza_invoice_status',    $status);
        $order->update_meta_data('_pazienza_invoice_synced_at', current_time('mysql'));
        $order->save();

        wp_send_json_success([
            'status'      => $status,
            'statusLabel' => self::status_label($status),
            'statusColor' => self::status_color($status),
        ]);
    }

    // ── AJAX: pronta per l'invio ──────────────────────────────────────────────

    public static function ajax_invoice_ready(): void
    {
        $order_id = absint(wp_unslash($_POST['order_id'] ?? 0));
        check_ajax_referer('pazienza_wc_invoice_ready_' . $order_id, 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(__('Permesso negato.', 'pazienza-for-woocommerce'));
        }

        [$order, $invoice_id, $client] = self::resolve_order_and_client($order_id);

        try {
            $client->mark_invoice_ready($invoice_id);
        } catch (RuntimeException $e) {
            wp_send_json_error($e->getMessage());
            return;
        }

        $order->update_meta_data('_pazienza_invoice_status',    'ReadyToSend');
        $order->update_meta_data('_pazienza_invoice_synced_at', current_time('mysql'));
        $order->save();

        wp_send_json_success([
            'message' => __("Fattura pronta per l'invio.", 'pazienza-for-woocommerce'),
            'reload'  => true,
        ]);
    }

    // ── AJAX: verifica XML ────────────────────────────────────────────────────

    public static function ajax_validate_xml(): void
    {
        $order_id = absint(wp_unslash($_POST['order_id'] ?? 0));
        check_ajax_referer('pazienza_wc_invoice_validate_xml_' . $order_id, 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(__('Permesso negato.', 'pazienza-for-woocommerce'));
        }

        [, $invoice_id, $client] = self::resolve_order_and_client($order_id);

        try {
            $client->validate_invoice_xml($invoice_id);
        } catch (RuntimeException $e) {
            wp_send_json_error($e->getMessage());
            return;
        }

        wp_send_json_success([
            'message' => __('XML valido.', 'pazienza-for-woocommerce'),
            'reload'  => false,
        ]);
    }

    // ── AJAX: invia allo SDI ──────────────────────────────────────────────────

    public static function ajax_send_sdi(): void
    {
        $order_id = absint(wp_unslash($_POST['order_id'] ?? 0));
        check_ajax_referer('pazienza_wc_invoice_send_sdi_' . $order_id, 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(__('Permesso negato.', 'pazienza-for-woocommerce'));
        }

        [$order, $invoice_id, $client] = self::resolve_order_and_client($order_id);

        try {
            $client->send_invoice_to_sdi($invoice_id);
        } catch (RuntimeException $e) {
            wp_send_json_error($e->getMessage());
            return;
        }

        $order->update_meta_data('_pazienza_invoice_status',    'Sent');
        $order->update_meta_data('_pazienza_invoice_synced_at', current_time('mysql'));
        $order->save();

        wp_send_json_success([
            'message' => __('Fattura inviata allo SDI.', 'pazienza-for-woocommerce'),
            'reload'  => true,
        ]);
    }

    // ── Download PDF (GET link) ───────────────────────────────────────────────

    public static function ajax_download_pdf(): void
    {
        $order_id = absint(wp_unslash($_REQUEST['order_id'] ?? 0));

        if (!wp_verify_nonce(sanitize_key($_REQUEST['nonce'] ?? ''), 'pazienza_wc_download_pdf_' . $order_id)) {
            wp_die(esc_html__('Nonce non valido.', 'pazienza-for-woocommerce'));
        }

        if (!current_user_can('manage_woocommerce')) {
            wp_die(esc_html__('Permesso negato.', 'pazienza-for-woocommerce'));
        }

        $order      = $order_id > 0 ? wc_get_order($order_id) : null;
        $invoice_id = $order instanceof \WC_Order ? $order->get_meta('_pazienza_invoice_id') : '';

        if (!$invoice_id) {
            wp_die(esc_html__('Fattura non trovata.', 'pazienza-for-woocommerce'));
        }

        $store  = new Pazienza_WC_Token_Store();
        $oauth  = new Pazienza_WC_OAuth($store);
        $client = new Pazienza_WC_Client($store, $oauth);

        try {
            $pdf = $client->get_invoice_pdf_bytes($invoice_id);
        } catch (RuntimeException $e) {
            wp_die(esc_html($e->getMessage()));
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="fattura-ordine-' . $order_id . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: no-store');
        echo $pdf; // phpcs:ignore WordPress.Security.EscapeOutput
        exit;
    }

    // ── AJAX: invia PDF via email ─────────────────────────────────────────────

    public static function ajax_send_pdf_email(): void
    {
        $order_id = absint(wp_unslash($_POST['order_id'] ?? 0));
        check_ajax_referer('pazienza_wc_invoice_send_pdf_email_' . $order_id, 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(__('Permesso negato.', 'pazienza-for-woocommerce'));
        }

        $order = $order_id > 0 ? wc_get_order($order_id) : null;
        if (!$order instanceof \WC_Order) {
            wp_send_json_error(__('Ordine non trovato.', 'pazienza-for-woocommerce'));
        }

        $invoice_id    = $order->get_meta('_pazienza_invoice_id');
        $billing_email = $order->get_billing_email();

        if (!$invoice_id) {
            wp_send_json_error(__('Nessuna fattura Pazienza associata a questo ordine.', 'pazienza-for-woocommerce'));
        }
        if (!$billing_email) {
            wp_send_json_error(__("Nessuna email di fatturazione nell'ordine.", 'pazienza-for-woocommerce'));
        }

        $store  = new Pazienza_WC_Token_Store();
        $oauth  = new Pazienza_WC_OAuth($store);
        $client = new Pazienza_WC_Client($store, $oauth);

        try {
            $pdf = $client->get_invoice_pdf_bytes($invoice_id);
        } catch (RuntimeException $e) {
            wp_send_json_error($e->getMessage());
            return;
        }

        $tmp = wp_tempnam('pazienza_invoice_') . '.pdf';
        file_put_contents($tmp, $pdf); // phpcs:ignore WordPress.WP.AlternativeFunctions

        $shop_name = get_bloginfo('name');
        $sent      = wp_mail(
            $billing_email,
            /* translators: %s: shop name */
            sprintf(__('La tua fattura da %s', 'pazienza-for-woocommerce'), $shop_name),
            sprintf(
                /* translators: %s: order number */
                __("In allegato trovi la fattura relativa all'ordine #%s.", 'pazienza-for-woocommerce'),
                $order->get_order_number()
            ),
            ['Content-Type: text/plain; charset=UTF-8'],
            [$tmp]
        );

        wp_delete_file($tmp);

        if (!$sent) {
            wp_send_json_error(__('Invio email fallito. Verifica la configurazione SMTP del negozio.', 'pazienza-for-woocommerce'));
            return;
        }

        wp_send_json_success([
            /* translators: %s: email address */
            'message' => sprintf(__('PDF inviato a %s.', 'pazienza-for-woocommerce'), $billing_email),
            'reload'  => false,
        ]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * Risolve ordine, invoice_id e client per gli handler AJAX.
     * In caso di errore termina la request con wp_send_json_error (esce).
     *
     * @return array{0: \WC_Order, 1: string, 2: Pazienza_WC_Client}
     */
    private static function resolve_order_and_client(int $order_id): array
    {
        $order = $order_id > 0 ? wc_get_order($order_id) : null;
        if (!$order instanceof \WC_Order) {
            wp_send_json_error(__('Ordine non trovato.', 'pazienza-for-woocommerce'));
        }

        $invoice_id = $order->get_meta('_pazienza_invoice_id');
        if (empty($invoice_id)) {
            wp_send_json_error(__('Nessuna fattura Pazienza associata a questo ordine.', 'pazienza-for-woocommerce'));
        }

        $store  = new Pazienza_WC_Token_Store();
        $oauth  = new Pazienza_WC_OAuth($store);
        $client = new Pazienza_WC_Client($store, $oauth);

        return [$order, $invoice_id, $client];
    }

    /**
     * System.Text.Json serializza gli enum C# come interi di default.
     * Converte il valore raw (0…6 o già stringa) nel nome canonico dell'enum.
     */
    public static function normalize_status(mixed $raw): string
    {
        if (is_string($raw) && !is_numeric($raw)) {
            return $raw;
        }
        return match ((int) $raw) {
            0 => 'Draft',
            1 => 'ReadyToSend',
            2 => 'Sent',
            3 => 'Delivered',
            4 => 'Accepted',
            5 => 'Rejected',
            6 => 'Cancelled',
            default => (string) $raw,
        };
    }

    public static function status_label(string $status): string
    {
        return match ($status) {
            'Draft'       => __('Bozza', 'pazienza-for-woocommerce'),
            'ReadyToSend' => __("Pronta per l'invio", 'pazienza-for-woocommerce'),
            'Sent'        => __('Inviata allo SDI', 'pazienza-for-woocommerce'),
            'Delivered'   => __('Consegnata', 'pazienza-for-woocommerce'),
            'Accepted'    => __('Accettata', 'pazienza-for-woocommerce'),
            'Rejected'    => __('Rifiutata', 'pazienza-for-woocommerce'),
            'Cancelled'   => __('Annullata', 'pazienza-for-woocommerce'),
            default       => $status,
        };
    }

    public static function status_color(string $status): string
    {
        return match ($status) {
            'Draft'       => '#646970',
            'ReadyToSend' => '#c07800',
            'Sent',
            'Delivered'   => '#2271b1',
            'Accepted'    => '#007017',
            'Rejected',
            'Cancelled'   => '#d63638',
            default       => '#1d2327',
        };
    }
}
