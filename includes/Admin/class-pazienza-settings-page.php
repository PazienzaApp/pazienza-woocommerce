<?php
defined('ABSPATH') || exit;

/**
 * Pagina di impostazioni nel pannello admin di WordPress.
 * Organizzata in tab: Connessione | Azienda | Checkout | Aliquote IVA | Privacy (se modulo attivo).
 */
class Pazienza_WC_Settings_Page
{
    private Pazienza_WC_Token_Store $store;
    private Pazienza_WC_OAuth       $oauth;

    public function __construct()
    {
        $this->store = new Pazienza_WC_Token_Store();
        $this->oauth = new Pazienza_WC_OAuth($this->store);
    }

    public function register_menu(): void
    {
        add_submenu_page(
            'woocommerce',
            __('Pazienza', 'pazienza-for-woocommerce'),
            __('Pazienza', 'pazienza-for-woocommerce'),
            'manage_options',
            'pazienza-settings',
            [$this, 'render_page']
        );
    }

    /**
     * Gestisce il callback dopo che l'utente ha autorizzato il plugin su Pazienza.
     * Deve essere chiamato su admin_init (prima di qualsiasi output).
     */
    // phpcs:disable WordPress.Security.NonceVerification.Recommended
    public function handle_oauth_callback(): void
    {
        if (!isset($_GET['page'], $_GET['installation_code'])
            || $_GET['page'] !== 'pazienza-settings') {
            return;
        }

        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Permesso negato.', 'pazienza-for-woocommerce'));
        }

        if (isset($_GET['error'])) {
            add_settings_error(
                'pazienza_wc',
                'install_denied',
                esc_html(sanitize_text_field(wp_unslash($_GET['error_description'] ?? $_GET['error']))),
                'error'
            );
            return;
        }

        try {
            $this->oauth->handle_install_callback(
                sanitize_text_field(wp_unslash($_GET['installation_code'] ?? '')),
                sanitize_text_field(wp_unslash($_GET['client_id']         ?? '')),
                sanitize_text_field(wp_unslash($_GET['state']             ?? ''))
            );
            wp_safe_redirect(admin_url('admin.php?page=pazienza-settings&tab=connection&connected=1'));
            exit;
        } catch (RuntimeException $e) {
            add_settings_error('pazienza_wc', 'callback_error', esc_html($e->getMessage()), 'error');
        }
    }
    // phpcs:enable WordPress.Security.NonceVerification.Recommended

    // ── Pagina principale ─────────────────────────────────────────────────────

    public function render_page(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $connect_error = null;

        // ── POST: avvia connessione ───────────────────────────────────────────
        if (isset($_POST['pazienza_connect']) && check_admin_referer('pazienza_wc_connect')) {
            try {
                $scopes = [
                    'openid', 'offline_access',
                    'pazienza:customers:read',  'pazienza:customers:write',
                    'pazienza:appointments:read',
                    'pazienza:invoices:read',   'pazienza:invoices:write',
                ];
                $callback_uri = admin_url('admin.php?page=pazienza-settings');
                wp_redirect($this->oauth->get_plugin_install_url($scopes, $callback_uri)); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
                exit;
            } catch (RuntimeException $e) {
                $connect_error = $e->getMessage();
            }
        }

        // ── POST: disconnessione ─────────────────────────────────────────────
        if (isset($_POST['pazienza_disconnect']) && check_admin_referer('pazienza_wc_disconnect')) {
            $this->store->disconnect();
            wp_safe_redirect(admin_url('admin.php?page=pazienza-settings&tab=connection'));
            exit;
        }

        // ── POST: impostazioni sincronizzazione ──────────────────────────────
        if (isset($_POST['pazienza_save_sync']) && check_admin_referer('pazienza_wc_sync_settings')) {
            $action = sanitize_key($_POST['pazienza_wc_invoice_action'] ?? 'draft');
            if (!in_array($action, ['draft', 'ready', 'send'], true)) {
                $action = 'draft';
            }
            update_option('pazienza_wc_invoice_action', $action);
            wp_safe_redirect(admin_url('admin.php?page=pazienza-settings&tab=sync&saved=1'));
            exit;
        }

        // ── POST: impostazioni checkout ──────────────────────────────────────
        if (isset($_POST['pazienza_save_checkout']) && check_admin_referer('pazienza_wc_checkout_settings')) {
            update_option('pazienza_wc_fiscal_code_required', isset($_POST['pazienza_wc_fiscal_code_required']) ? '1' : '0');
            update_option('pazienza_wc_vat_required',         isset($_POST['pazienza_wc_vat_required'])         ? '1' : '0');
            wp_safe_redirect(admin_url('admin.php?page=pazienza-settings&tab=checkout&saved=1'));
            exit;
        }

        // ── POST: codici Natura IVA ──────────────────────────────────────────
        if (isset($_POST['pazienza_save_tax_naturas']) && check_admin_referer('pazienza_wc_tax_naturas')) {
            $mappings         = (array) wp_unslash($_POST['pazienza_natura']          ?? []); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
            $shipping_rate_id = absint(wp_unslash($_POST['pazienza_shipping_natura']  ?? 0));

            foreach ($mappings as $rate_id => $natura_code) {
                $rate_id     = (int) $rate_id;
                $natura_code = sanitize_text_field($natura_code);
                if ($rate_id <= 0) continue;
                Pazienza_Tax_Natura::save($rate_id, $natura_code, $rate_id === $shipping_rate_id);
            }

            if ($shipping_rate_id > 0 && !isset($mappings[$shipping_rate_id])) {
                global $wpdb;
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $wpdb->update(
                    "{$wpdb->prefix}pazienza_tax_natura",
                    ['used_for_shipping' => 0],
                    ['blog_id' => is_multisite() ? get_current_blog_id() : 1],
                    ['%d'], ['%d']
                );
            }

            wp_safe_redirect(admin_url('admin.php?page=pazienza-settings&tab=tax&saved=1'));
            exit;
        }

        // ── Stato ─────────────────────────────────────────────────────────────
        $is_connected = $this->store->has_valid_token();
        $modules      = $this->store->get_modules_from_token();
        $tabs = [
            'connection' => __('Connessione', 'pazienza-for-woocommerce'),
            'sync'       => __('Sincronizzazione', 'pazienza-for-woocommerce'),
            'company'    => __('Azienda', 'pazienza-for-woocommerce'),
            'checkout'   => __('Checkout', 'pazienza-for-woocommerce'),
            'tax'        => __('Aliquote IVA', 'pazienza-for-woocommerce'),
        ];

        $current_tab = sanitize_key($_GET['tab'] ?? 'connection');
        if (!array_key_exists($current_tab, $tabs)) {
            $current_tab = 'connection';
        }

        $this->render_styles();
        ?>
        <div class="wrap pazienza-wrap">
            <h1 class="pazienza-page-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 512 512" aria-hidden="true" style="vertical-align:middle;margin-right:8px;flex-shrink:0">
                    <rect width="512" height="512" rx="112" fill="#1B7B8A"/>
                    <g transform="translate(56, 96) scale(0.625)">
                        <path fill="white" d="M272 191.91c-17.6 0-32 14.4-32 32v80c0 8.84-7.16 16-16 16s-16-7.16-16-16v-76.55c0-17.39 4.72-34.47 13.69-49.39l77.75-129.59c9.09-15.16 4.19-34.81-10.97-43.91-14.45-8.67-32.72-4.3-42.3 9.21-.2.23-.62.21-.79.48l-117.26 175.9C117.56 205.9 112 224.31 112 243.29v80.23l-90.12 30.04A31.974 31.974 0 0 0 0 383.91v96c0 10.82 8.52 32 32 32 2.69 0 5.41-.34 8.06-1.03l179.19-46.62C269.16 449.99 304 403.8 304 351.91v-128c0-17.6-14.4-32-32-32zm346.12 161.73L528 323.6v-80.23c0-18.98-5.56-37.39-16.12-53.23L394.62 14.25c-.18-.27-.59-.24-.79-.48-9.58-13.51-27.85-17.88-42.3-9.21-15.16 9.09-20.06 28.75-10.97 43.91l77.75 129.59c8.97 14.92 13.69 32 13.69 49.39V304c0 8.84-7.16 16-16 16s-16-7.16-16-16v-80c0-17.6-14.4-32-32-32s-32 14.4-32 32v128c0 51.89 34.84 98.08 84.75 112.34l179.19 46.62c2.66.69 5.38 1.03 8.06 1.03 23.48 0 32-21.18 32-32v-96c0-13.77-8.81-25.99-21.88-30.35z"/>
                    </g>
                </svg>
                <?php esc_html_e('Pazienza per WooCommerce', 'pazienza-for-woocommerce'); ?>
                <?php if ($is_connected): ?>
                    <span class="pazienza-badge pazienza-badge-ok"><?php esc_html_e('Connesso', 'pazienza-for-woocommerce'); ?></span>
                <?php else: ?>
                    <span class="pazienza-badge pazienza-badge-err"><?php esc_html_e('Non connesso', 'pazienza-for-woocommerce'); ?></span>
                <?php endif; ?>
            </h1>

            <?php if (isset($_GET['saved'])): ?>
                <div class="notice notice-success is-dismissible"><p>
                    <?php esc_html_e('Impostazioni salvate.', 'pazienza-for-woocommerce'); ?>
                </p></div>
            <?php endif; ?>

            <?php settings_errors('pazienza_wc'); ?>

            <nav class="nav-tab-wrapper pazienza-tab-nav">
                <?php foreach ($tabs as $slug => $label): ?>
                <a href="<?php echo esc_url(admin_url("admin.php?page=pazienza-settings&tab={$slug}")); ?>"
                   class="nav-tab <?php echo $current_tab === $slug ? 'nav-tab-active' : ''; ?>">
                    <?php echo esc_html($label); ?>
                </a>
                <?php endforeach; ?>
            </nav>

            <div class="pazienza-panel">
                <?php
                match ($current_tab) {
                    'sync'     => $this->render_tab_sync(),
                    'company'  => $this->render_tab_company($is_connected),
                    'checkout' => $this->render_tab_checkout(),
                    'tax'      => $this->render_tab_tax($is_connected),
                    default    => $this->render_tab_connection($is_connected, $connect_error),
                };
                ?>
            </div>
        </div>
        <?php
    }

    // ── Stili ─────────────────────────────────────────────────────────────────

    private function render_styles(): void
    {
        ?>
        <style>
        .pazienza-wrap { max-width: 900px; }
        .pazienza-page-title { display: flex; align-items: center; }
        .pazienza-badge {
            font-size: 12px; font-weight: 500; border-radius: 4px;
            padding: 3px 10px; vertical-align: middle; margin-left: 10px;
        }
        .pazienza-badge-ok  { background: #edfaef; color: #007017; border: 1px solid #007017; }
        .pazienza-badge-err { background: #fff0f0; color: #d63638; border: 1px solid #d63638; }
        .pazienza-tab-nav { margin-bottom: 0 !important; }
        .pazienza-panel {
            background: #fff;
            border: 1px solid #c3c4c7;
            border-top: none;
            padding: 28px 32px;
            box-sizing: border-box;
        }
        .pazienza-section { margin-bottom: 32px; }
        .pazienza-section:last-child { margin-bottom: 0; }
        .pazienza-section h2 { margin-top: 0; padding-top: 0; font-size: 1.1em; color: #1d2327; border-bottom: 1px solid #f0f0f1; padding-bottom: 10px; }
        .pazienza-section h3 { font-size: 1em; margin-bottom: 8px; }
        .pazienza-import-bar { display: flex; align-items: center; gap: 8px; margin-bottom: 12px; }
        .pazienza-source-badge {
            display: inline-block; font-size: 11px; font-weight: 500;
            border-radius: 3px; padding: 2px 8px; vertical-align: middle;
        }
        .pazienza-source-accountant { background: #e8f5e9; color: #1b5e20; border: 1px solid #4caf50; }
        .pazienza-source-default    { background: #e3f2fd; color: #0d47a1; border: 1px solid #1976d2; }
        .pazienza-status-row { display: flex; align-items: center; gap: 24px; padding: 16px 20px; border: 1px solid #c3c4c7; border-radius: 4px; background: #f9f9f9; margin-bottom: 20px; }
        .pazienza-status-indicator { font-size: 15px; font-weight: 600; display: flex; align-items: center; gap: 6px; }
        .pazienza-status-indicator.ok  { color: #007017; }
        .pazienza-status-indicator.err { color: #d63638; }
        .pazienza-server-label { font-size: 12px; color: #646970; }
        .pazienza-server-label code { font-size: 12px; }
        .pazienza-preview-box {
            background: #f9f9f9; border: 1px solid #ddd; border-radius: 3px;
            padding: 10px 14px; font-size: 13px; line-height: 1.6; max-width: 600px;
        }
        </style>
        <?php
    }

    // ── Tab: Connessione ──────────────────────────────────────────────────────

    private function render_tab_connection(bool $is_connected, ?string $connect_error = null): void
    {
        $just_connected = isset($_GET['connected']); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        ?>
        <div class="pazienza-section">
            <?php if ($just_connected): ?>
                <div class="notice notice-success inline" style="margin-bottom:16px"><p>
                    <?php esc_html_e('Connessione a Pazienza completata con successo.', 'pazienza-for-woocommerce'); ?>
                </p></div>
            <?php endif; ?>
            <?php if ($connect_error): ?>
                <div class="notice notice-error inline" style="margin-bottom:16px"><p>
                    <?php echo esc_html($connect_error); ?>
                </p></div>
            <?php endif; ?>

            <h2><?php esc_html_e('Stato connessione', 'pazienza-for-woocommerce'); ?></h2>

            <div class="pazienza-status-row">
                <?php if ($is_connected): ?>
                    <span class="pazienza-status-indicator ok">
                        <svg width="16" height="16" viewBox="0 0 20 20" fill="#007017" aria-hidden="true"><path d="M10 2a8 8 0 1 0 0 16A8 8 0 0 0 10 2zm3.71 6.29-4 4a1 1 0 0 1-1.42 0l-2-2a1 1 0 1 1 1.42-1.42L9 10.17l3.29-3.3a1 1 0 0 1 1.42 1.42z"/></svg>
                        <?php esc_html_e('Connesso a Pazienza', 'pazienza-for-woocommerce'); ?>
                    </span>
                <?php else: ?>
                    <span class="pazienza-status-indicator err">
                        <svg width="16" height="16" viewBox="0 0 20 20" fill="#d63638" aria-hidden="true"><path d="M10 2a8 8 0 1 0 0 16A8 8 0 0 0 10 2zm1 11H9v-2h2v2zm0-4H9V6h2v3z"/></svg>
                        <?php esc_html_e('Non connesso', 'pazienza-for-woocommerce'); ?>
                    </span>
                <?php endif; ?>
                <span class="pazienza-server-label">
                    <?php esc_html_e('Server:', 'pazienza-for-woocommerce'); ?>
                    <code><?php echo esc_html(PAZIENZA_SERVER_URL); ?></code>
                </span>
            </div>

            <?php if (!$is_connected): ?>
                <form method="post">
                    <?php wp_nonce_field('pazienza_wc_connect'); ?>
                    <button type="submit" name="pazienza_connect" class="button button-primary button-large">
                        <?php esc_html_e('Connetti a Pazienza', 'pazienza-for-woocommerce'); ?>
                    </button>
                    <p class="description" style="margin-top:8px">
                        <?php esc_html_e('Verrai reindirizzato su Pazienza per autenticarti e autorizzare il plugin.', 'pazienza-for-woocommerce'); ?>
                    </p>
                </form>
            <?php else: ?>
                <form method="post">
                    <?php wp_nonce_field('pazienza_wc_disconnect'); ?>
                    <button type="submit" name="pazienza_disconnect" class="button button-secondary"
                            onclick="return confirm('<?php esc_attr_e('Disconnettere il plugin da Pazienza? Le impostazioni salvate saranno mantenute ma la sincronizzazione si interromperà.', 'pazienza-for-woocommerce'); ?>')">
                        <?php esc_html_e('Disconnetti da Pazienza', 'pazienza-for-woocommerce'); ?>
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <?php if ($is_connected): ?>
        <div class="pazienza-section">
            <h2><?php esc_html_e('Ordini con errore di sincronizzazione', 'pazienza-for-woocommerce'); ?></h2>
            <?php
            $failed_orders = wc_get_orders([
                'limit'      => 10,
                'status'     => ['completed'],
                'meta_query' => [[ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
                    'key'     => '_pazienza_sync_error',
                    'compare' => 'EXISTS',
                ]],
            ]);

            if (!empty($failed_orders)): ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th style="width:80px"><?php esc_html_e('Ordine', 'pazienza-for-woocommerce'); ?></th>
                            <th style="width:110px"><?php esc_html_e('Data', 'pazienza-for-woocommerce'); ?></th>
                            <th><?php esc_html_e('Errore', 'pazienza-for-woocommerce'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($failed_orders as $o): /** @var WC_Order $o */ ?>
                        <tr>
                            <td><a href="<?php echo esc_url($o->get_edit_order_url()); ?>">#<?php echo esc_html($o->get_order_number()); ?></a></td>
                            <td><?php echo esc_html($o->get_date_created()?->date_i18n(get_option('date_format')) ?? '—'); ?></td>
                            <td style="color:#c00"><?php echo esc_html($o->get_meta('_pazienza_sync_error')); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="color:#007017;margin:0">&#10003; <?php esc_html_e('Nessun errore di sincronizzazione.', 'pazienza-for-woocommerce'); ?></p>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <?php
    }

    // ── Tab: Sincronizzazione ─────────────────────────────────────────────────

    private function render_tab_sync(): void
    {
        $current_action = get_option('pazienza_wc_invoice_action', 'draft');
        ?>
        <div class="pazienza-section">
            <h2><?php esc_html_e('Fatturazione elettronica', 'pazienza-for-woocommerce'); ?></h2>
            <p class="description">
                <?php esc_html_e('Scegli cosa fare con la fattura Pazienza al completamento di un ordine WooCommerce.', 'pazienza-for-woocommerce'); ?>
            </p>
            <form method="post">
                <?php wp_nonce_field('pazienza_wc_sync_settings'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="pazienza_wc_invoice_action">
                                <?php esc_html_e('Azione alla creazione', 'pazienza-for-woocommerce'); ?>
                            </label>
                        </th>
                        <td>
                            <select id="pazienza_wc_invoice_action" name="pazienza_wc_invoice_action" style="min-width:260px">
                                <option value="draft" <?php selected($current_action, 'draft'); ?>>
                                    <?php esc_html_e('Solo bozza', 'pazienza-for-woocommerce'); ?>
                                </option>
                                <option value="ready" <?php selected($current_action, 'ready'); ?>>
                                    <?php esc_html_e("Pronta per l'invio", 'pazienza-for-woocommerce'); ?>
                                </option>
                                <option value="send" <?php selected($current_action, 'send'); ?>>
                                    <?php esc_html_e('Invia allo SDI', 'pazienza-for-woocommerce'); ?>
                                </option>
                            </select>
                            <p class="description" style="margin-top:6px;max-width:520px">
                                <strong><?php esc_html_e('Solo bozza:', 'pazienza-for-woocommerce'); ?></strong>
                                <?php esc_html_e('Crea la fattura in Pazienza senza altre azioni. Dovrai inviarla manualmente.', 'pazienza-for-woocommerce'); ?><br>
                                <strong><?php esc_html_e("Pronta per l'invio:", 'pazienza-for-woocommerce'); ?></strong>
                                <?php esc_html_e('Crea la fattura e la segna come pronta. Invio allo SDI manuale.', 'pazienza-for-woocommerce'); ?><br>
                                <strong><?php esc_html_e('Invia allo SDI:', 'pazienza-for-woocommerce'); ?></strong>
                                <?php esc_html_e('Crea la fattura, la segna pronta e la trasmette automaticamente al Sistema di Interscambio.', 'pazienza-for-woocommerce'); ?>
                            </p>
                        </td>
                    </tr>
                </table>
                <p>
                    <button type="submit" name="pazienza_save_sync" class="button button-primary">
                        <?php esc_html_e('Salva impostazioni', 'pazienza-for-woocommerce'); ?>
                    </button>
                </p>
            </form>
        </div>
        <?php
    }

    // ── Tab: Azienda ──────────────────────────────────────────────────────────

    private function render_tab_company(bool $is_connected): void
    {
        ?>
        <div class="pazienza-section">
            <h2><?php esc_html_e('Importa dati azienda da Pazienza', 'pazienza-for-woocommerce'); ?></h2>
            <p class="description">
                <?php esc_html_e('Sincronizza nome, indirizzo, contatti e paese dalle impostazioni Pazienza direttamente nel profilo negozio WooCommerce.', 'pazienza-for-woocommerce'); ?>
            </p>

            <?php if (!$is_connected): ?>
                <p><em><?php esc_html_e('Connetti il plugin a Pazienza per abilitare questa funzione.', 'pazienza-for-woocommerce'); ?></em></p>
            <?php else: ?>
                <div class="pazienza-import-bar">
                    <button type="button" id="pazienza_import_company" class="button button-primary">
                        <?php esc_html_e('Importa da Pazienza', 'pazienza-for-woocommerce'); ?>
                    </button>
                    <span id="pazienza_import_company_spinner" class="spinner" style="float:none;vertical-align:middle"></span>
                    <span id="pazienza_import_company_result" style="font-weight:500"></span>
                </div>

                <table class="form-table" style="margin-top:8px">
                    <tr>
                        <th style="width:200px"><?php esc_html_e('Cosa viene importato', 'pazienza-for-woocommerce'); ?></th>
                        <td>
                            <ul style="margin:0;list-style:disc;padding-left:20px;line-height:1.9">
                                <li><?php esc_html_e('Nome studio → Nome del negozio', 'pazienza-for-woocommerce'); ?></li>
                                <li><?php esc_html_e('Indirizzo, città, CAP, provincia, paese → Indirizzo negozio WooCommerce', 'pazienza-for-woocommerce'); ?></li>
                                <li><?php esc_html_e('Telefono → Telefono negozio', 'pazienza-for-woocommerce'); ?></li>
                                <li><?php esc_html_e('Email → Email amministratore e mittente WooCommerce', 'pazienza-for-woocommerce'); ?></li>
                            </ul>
                        </td>
                    </tr>
                </table>

                <script>
                (function($){
                    $('#pazienza_import_company').on('click', function(){
                        var $btn = $(this), $spin = $('#pazienza_import_company_spinner'), $res = $('#pazienza_import_company_result');
                        $btn.prop('disabled', true);
                        $spin.addClass('is-active');
                        $res.text('');
                        $.post(ajaxurl, {
                            action: 'pazienza_wc_import_company',
                            nonce:  '<?php echo esc_js(wp_create_nonce('pazienza_wc_import_company')); ?>'
                        }, function(r){
                            $spin.removeClass('is-active');
                            $btn.prop('disabled', false);
                            if (r.success) {
                                $res.css('color', '#007017').text(r.data.message);
                            } else {
                                $res.css('color', '#d63638').text(r.data || '<?php esc_js(__('Errore durante l\'importazione.', 'pazienza-for-woocommerce')); ?>');
                            }
                        }).fail(function(){
                            $spin.removeClass('is-active');
                            $btn.prop('disabled', false);
                            $res.css('color', '#d63638').text('<?php esc_js(__('Errore di rete.', 'pazienza-for-woocommerce')); ?>');
                        });
                    });
                })(jQuery);
                </script>
            <?php endif; ?>
        </div>
        <?php
    }

    // ── Tab: Checkout ─────────────────────────────────────────────────────────

    private function render_tab_checkout(): void
    {
        ?>
        <div class="pazienza-section">
            <h2><?php esc_html_e('Impostazioni checkout', 'pazienza-for-woocommerce'); ?></h2>
            <form method="post">
                <?php wp_nonce_field('pazienza_wc_checkout_settings'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php esc_html_e('Codice Fiscale obbligatorio', 'pazienza-for-woocommerce'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="pazienza_wc_fiscal_code_required" value="1"
                                    <?php checked(get_option('pazienza_wc_fiscal_code_required', '0'), '1'); ?> />
                                <?php esc_html_e('Rendi il Codice Fiscale obbligatorio per tutti i clienti', 'pazienza-for-woocommerce'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Partita IVA obbligatoria', 'pazienza-for-woocommerce'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="pazienza_wc_vat_required" value="1"
                                    <?php checked(get_option('pazienza_wc_vat_required', '0'), '1'); ?> />
                                <?php esc_html_e('Rendi la Partita IVA obbligatoria per Aziende/Professionisti', 'pazienza-for-woocommerce'); ?>
                            </label>
                        </td>
                    </tr>
                </table>
                <p>
                    <button type="submit" name="pazienza_save_checkout" class="button button-primary">
                        <?php esc_html_e('Salva impostazioni checkout', 'pazienza-for-woocommerce'); ?>
                    </button>
                </p>
            </form>
        </div>
        <?php
    }

    // ── Tab: Aliquote IVA ─────────────────────────────────────────────────────

    private function render_tab_tax(bool $is_connected): void
    {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $zero_rates = $wpdb->get_results(
            "SELECT tax_rate_id, tax_rate_name
               FROM {$wpdb->prefix}woocommerce_tax_rates
              WHERE CAST(tax_rate AS DECIMAL(7,4)) = 0.0000
              ORDER BY tax_rate_name",
            ARRAY_A
        );

        $allowed_natures = get_option('pazienza_wc_allowed_natures', []);
        if (!is_array($allowed_natures)) $allowed_natures = [];
        $natura_options = Pazienza_Tax_Natura::get_options($allowed_natures);
        $profile_source = get_option('pazienza_wc_profile_source', '');
        ?>
        <div class="pazienza-section">
            <h2><?php esc_html_e('Aliquote IVA', 'pazienza-for-woocommerce'); ?></h2>
            <p class="description">
                <?php esc_html_e('Importa le aliquote IVA dal profilo fiscale configurato in Pazienza. L\'importazione abilita automaticamente la gestione delle tasse in WooCommerce.', 'pazienza-for-woocommerce'); ?>
            </p>

            <?php if ($is_connected): ?>
                <div class="pazienza-import-bar">
                    <button type="button" id="pazienza_import_rates" class="button button-primary">
                        <?php esc_html_e('Importa aliquote da Pazienza', 'pazienza-for-woocommerce'); ?>
                    </button>
                    <span id="pazienza_import_spinner" class="spinner" style="float:none;vertical-align:middle"></span>
                    <span id="pazienza_import_result" style="font-weight:500"></span>

                    <?php if (!empty($profile_source)): ?>
                        <?php if ($profile_source === 'AccountantProfile'): ?>
                            <span class="pazienza-source-badge pazienza-source-accountant">
                                &#10003; <?php esc_html_e('Profilo commercialista', 'pazienza-for-woocommerce'); ?>
                            </span>
                        <?php else: ?>
                            <span class="pazienza-source-badge pazienza-source-default">
                                &#9432; <?php esc_html_e('Profilo standard', 'pazienza-for-woocommerce'); ?>
                            </span>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <script>
                (function($){
                    $('#pazienza_import_rates').on('click', function(){
                        var $btn = $(this), $spin = $('#pazienza_import_spinner'), $res = $('#pazienza_import_result');
                        $btn.prop('disabled', true);
                        $spin.addClass('is-active');
                        $res.text('');
                        $.post(ajaxurl, {
                            action: 'pazienza_wc_import_tax_rates',
                            nonce:  '<?php echo esc_js(wp_create_nonce('pazienza_wc_import_rates')); ?>'
                        }, function(r){
                            $spin.removeClass('is-active');
                            $btn.prop('disabled', false);
                            if (r.success) {
                                $res.css('color', '#007017').text(r.data.message);
                                setTimeout(function(){ location.reload(); }, 1200);
                            } else {
                                $res.css('color', '#d63638').text(r.data || '<?php esc_js(__('Errore durante l\'importazione.', 'pazienza-for-woocommerce')); ?>');
                            }
                        }).fail(function(){
                            $spin.removeClass('is-active');
                            $btn.prop('disabled', false);
                            $res.css('color', '#d63638').text('<?php esc_js(__('Errore di rete.', 'pazienza-for-woocommerce')); ?>');
                        });
                    });
                })(jQuery);
                </script>
            <?php endif; ?>
        </div>

        <?php if (!empty($zero_rates)): ?>
        <div class="pazienza-section">
            <h2><?php esc_html_e('Codici Natura per aliquote a zero', 'pazienza-for-woocommerce'); ?></h2>
            <p class="description">
                <?php esc_html_e('La fattura elettronica SDI richiede un codice Natura per le righe con aliquota 0%. Associa il codice corretto a ciascuna aliquota.', 'pazienza-for-woocommerce'); ?>
            </p>
            <form method="post">
                <?php wp_nonce_field('pazienza_wc_tax_naturas'); ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th style="width:35%"><?php esc_html_e('Aliquota WooCommerce', 'pazienza-for-woocommerce'); ?></th>
                            <th style="width:50%"><?php esc_html_e('Codice Natura (SDI)', 'pazienza-for-woocommerce'); ?></th>
                            <th style="width:15%;text-align:center"><?php esc_html_e('Spedizione', 'pazienza-for-woocommerce'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $shipping_mapping = Pazienza_Tax_Natura::get_shipping_mapping();
                    $shipping_rate_id = $shipping_mapping ? $shipping_mapping['wc_tax_rate_id'] : 0;
                    foreach ($zero_rates as $row):
                        $rate_id        = (int) $row['tax_rate_id'];
                        $mapping        = Pazienza_Tax_Natura::get_for_rate($rate_id);
                        $current_natura = $mapping['natura_code'] ?? '';
                    ?>
                    <tr>
                        <td>
                            <?php echo esc_html($row['tax_rate_name']); ?>
                            <small style="color:#888">(#<?php echo esc_html($rate_id); ?>)</small>
                        </td>
                        <td>
                            <select name="pazienza_natura[<?php echo esc_attr($rate_id); ?>]" style="width:100%;max-width:360px">
                                <option value="">— <?php esc_html_e('Non configurato', 'pazienza-for-woocommerce'); ?></option>
                                <?php foreach ($natura_options as $code => $label): ?>
                                <option value="<?php echo esc_attr($code); ?>" <?php selected($current_natura, $code); ?>>
                                    <?php echo esc_html($label); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td style="text-align:center">
                            <input type="radio" name="pazienza_shipping_natura" value="<?php echo esc_attr($rate_id); ?>"
                                title="<?php esc_attr_e('Usa questa aliquota per le righe di spedizione a zero IVA', 'pazienza-for-woocommerce'); ?>"
                                <?php checked($shipping_rate_id, $rate_id); ?> />
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <p class="description" style="margin-top:8px">
                    <?php esc_html_e('La colonna Spedizione indica quale aliquota usare per le righe di trasporto a IVA zero.', 'pazienza-for-woocommerce'); ?>
                </p>
                <p>
                    <button type="submit" name="pazienza_save_tax_naturas" class="button button-primary">
                        <?php esc_html_e('Salva codici Natura', 'pazienza-for-woocommerce'); ?>
                    </button>
                </p>
            </form>
        </div>
        <?php elseif ($is_connected): ?>
        <div class="pazienza-section">
            <p class="description">
                <?php esc_html_e('Nessuna aliquota a zero trovata. Importa le aliquote da Pazienza per configurare i codici Natura.', 'pazienza-for-woocommerce'); ?>
            </p>
        </div>
        <?php endif; ?>
        <?php
    }


    // ── AJAX: importa aliquote ────────────────────────────────────────────────

    public static function ajax_import_tax_rates(): void
    {
        check_ajax_referer('pazienza_wc_import_rates', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Permesso negato.', 'pazienza-for-woocommerce'));
        }

        $store  = new Pazienza_WC_Token_Store();
        $oauth  = new Pazienza_WC_OAuth($store);
        $client = new Pazienza_WC_Client($store, $oauth);

        try {
            $profile = $client->get_invoicing_profile();
        } catch (RuntimeException $e) {
            wp_send_json_error($e->getMessage());
        }

        $vat_rates = array_map('floatval', $profile['allowedVatRates'] ?? [0, 4, 5, 10, 22]);
        $natures   = (array) ($profile['allowedVatNatures'] ?? []);
        $source    = sanitize_text_field($profile['source'] ?? 'Default');

        Pazienza_Tax_Natura::ensure_wc_rates($vat_rates);

        update_option('woocommerce_calc_taxes',  'yes');
        update_option('woocommerce_tax_based_on', 'billing');

        update_option('pazienza_wc_allowed_natures', $natures);
        update_option('pazienza_wc_profile_source',  $source);

        $zero_count  = count(array_filter($vat_rates, fn($r) => $r == 0.0));
        $total_count = count($vat_rates);

        wp_send_json_success([
            'message' => sprintf(
                /* translators: 1: total tax rates count, 2: zero-rate count */
                _n('%1$d aliquota sincronizzata (%2$d a zero).', '%1$d aliquote sincronizzate (%2$d a zero).', $total_count, 'pazienza-for-woocommerce'),
                $total_count, $zero_count
            ),
            'source' => $source,
        ]);
    }

    // ── AJAX: importa dati azienda ────────────────────────────────────────────

    public static function ajax_import_company(): void
    {
        check_ajax_referer('pazienza_wc_import_company', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Permesso negato.', 'pazienza-for-woocommerce'));
        }

        $store  = new Pazienza_WC_Token_Store();
        $oauth  = new Pazienza_WC_OAuth($store);
        $client = new Pazienza_WC_Client($store, $oauth);

        try {
            $data = $client->get_company_settings();
        } catch (RuntimeException $e) {
            wp_send_json_error($e->getMessage());
        }

        $imported = [];

        if (!empty($data['name'])) {
            update_option('blogname', sanitize_text_field($data['name']));
            $imported[] = __('Nome studio', 'pazienza-for-woocommerce');
        }
        if (!empty($data['address'])) {
            update_option('woocommerce_store_address', sanitize_text_field($data['address']));
            $imported[] = __('Indirizzo', 'pazienza-for-woocommerce');
        }
        if (!empty($data['city'])) {
            update_option('woocommerce_store_city', sanitize_text_field($data['city']));
            $imported[] = __('Città', 'pazienza-for-woocommerce');
        }
        if (!empty($data['zipCode'])) {
            update_option('woocommerce_store_postcode', sanitize_text_field($data['zipCode']));
            $imported[] = __('CAP', 'pazienza-for-woocommerce');
        }

        $country  = sanitize_text_field($data['country']  ?? 'IT');
        $province = sanitize_text_field($data['province'] ?? '');
        update_option('woocommerce_default_country', !empty($province) ? "{$country}:{$province}" : $country);
        $imported[] = __('Paese/Provincia', 'pazienza-for-woocommerce');

        if (!empty($data['phone'])) {
            update_option('woocommerce_store_phone', sanitize_text_field($data['phone']));
            $imported[] = __('Telefono', 'pazienza-for-woocommerce');
        }
        if (!empty($data['email'])) {
            $email = sanitize_email($data['email']);
            if (is_email($email)) {
                update_option('admin_email', $email);
                update_option('woocommerce_email_from_address', $email);
                $imported[] = __('Email', 'pazienza-for-woocommerce');
            }
        }

        wp_send_json_success([
            /* translators: %s: comma-separated list of imported fields */
            'message' => sprintf(__('Importati: %s.', 'pazienza-for-woocommerce'), implode(', ', $imported)),
        ]);
    }

}
