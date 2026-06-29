<?php
defined('ABSPATH') || exit;

/**
 * Inietta i campi aggiuntivi necessari per la fatturazione italiana nel checkout WooCommerce.
 *
 * Supporta entrambe le modalità:
 *   - Classic checkout (shortcode [woocommerce_checkout]): filtri PHP + jQuery
 *   - Block checkout  (WooCommerce >= 8.6): woocommerce_register_additional_checkout_fields + JS
 *
 * Campi aggiunti:
 *   - Tipo cliente     (Privato / Azienda)         → determina obbligatorietà CF e P.IVA
 *   - Partita IVA      (obbligatoria per Azienda)
 *   - Codice Fiscale   (obbligatorio per Privato)
 *   - Consenso dati    (checkbox, solo per Privato) → permette a Pazienza di vedere il cliente
 */
class Pazienza_WC_Checkout_Fields
{
    // ── Chiavi meta ordine ──────────────────────────────────────────────────

    const META_CUSTOMER_TYPE  = '_pazienza_customer_type';   // 'person' | 'company'
    const META_VAT_NUMBER     = '_pazienza_vat_number';
    const META_FISCAL_CODE    = '_pazienza_fiscal_code';

    // ── ID campi per il Block checkout (namespace/nome obbligatorio) ────────

    const BLOCK_CUSTOMER_TYPE = 'pazienza-for-woocommerce/customer-type';
    const BLOCK_VAT_NUMBER    = 'pazienza-for-woocommerce/vat-number';
    const BLOCK_FISCAL_CODE   = 'pazienza-for-woocommerce/fiscal-code';

    public function register(): void
    {
        // ── Classic checkout ────────────────────────────────────────────────
        add_filter('woocommerce_billing_fields',             [$this, 'add_classic_address_fields'], 20);
        add_filter('woocommerce_checkout_get_value',         [$this, 'prefill_classic_field'], 10, 2);
        add_action('woocommerce_checkout_process',           [$this, 'validate_classic_fields']);
        add_action('woocommerce_checkout_update_order_meta', [$this, 'save_classic_fields']);

        // Il block checkout è gestito da Pazienza_WC_Blocks_Integration
        // e Pazienza_WC_Store_Api_Extension (includes/BlockCheckout/).

        // ── JS (classic + block) ────────────────────────────────────────────
        add_action('wp_enqueue_scripts', [$this, 'enqueue_scripts']);

        // ── Admin ───────────────────────────────────────────────────────────
        add_action('woocommerce_admin_order_data_after_billing_address',
                   [$this, 'display_in_admin']);
    }

    // =========================================================================
    // Classic checkout
    // =========================================================================

    /**
     * Aggiunge tipo cliente, P.IVA e CF ai campi di fatturazione del checkout classic.
     */
    public function add_classic_address_fields(array $fields): array
    {
        // Tipo cliente — prima di tutto (priority 5, prima di billing_first_name=10)
        $fields['billing_customer_type'] = [
            'type'     => 'select',
            'label'    => __('Tipo cliente', 'pazienza-for-woocommerce'),
            'options'  => [
                ''        => __('— seleziona —', 'pazienza-for-woocommerce'),
                'person'  => __('Privato', 'pazienza-for-woocommerce'),
                'company' => __('Azienda / Professionista', 'pazienza-for-woocommerce'),
            ],
            'required'  => true,
            'class'     => ['form-row-wide', 'pazienza-field', 'pazienza-customer-type-field'],
            'clear'     => true,
            'priority'  => 5,
        ];

        // Partita IVA — dopo billing_company (priority 35)
        $fields['billing_vat_number'] = [
            'type'        => 'text',
            'label'       => __('Partita IVA', 'pazienza-for-woocommerce'),
            'placeholder' => '12345678901',
            'required'    => false,
            'class'       => ['form-row-wide', 'pazienza-field', 'pazienza-vat-field'],
            'clear'       => true,
            'priority'    => 35,
        ];

        // Codice Fiscale — subito dopo la P.IVA (priority 36)
        $fields['billing_fiscal_code'] = [
            'type'        => 'text',
            'label'       => __('Codice Fiscale', 'pazienza-for-woocommerce'),
            'placeholder' => 'RSSMRA80A01H501T',
            'required'    => false,
            'class'       => ['form-row-wide', 'pazienza-field', 'pazienza-cf-field'],
            'clear'       => true,
            'priority'    => 36,
        ];

        return $fields;
    }

    /**
     * Pre-compila i campi custom del classic checkout dai dati salvati nell'account del cliente.
     */
    public function prefill_classic_field(mixed $value, string $input): mixed
    {
        if ($value !== null || !is_user_logged_in()) {
            return $value;
        }
        $user_id = get_current_user_id();
        return match ($input) {
            'billing_customer_type' => get_user_meta($user_id, 'pazienza_customer_type', true) ?: null,
            'billing_vat_number'    => get_user_meta($user_id, 'pazienza_vat_number', true)    ?: null,
            'billing_fiscal_code'   => get_user_meta($user_id, 'pazienza_fiscal_code', true)   ?: null,
            default                 => null,
        };
    }

    public function validate_classic_fields(): void
    {
        // phpcs:disable WordPress.Security.NonceVerification.Missing
        $type    = sanitize_text_field(wp_unslash($_POST['billing_customer_type'] ?? ''));
        $vat     = sanitize_text_field(wp_unslash($_POST['billing_vat_number']     ?? ''));
        $cf      = sanitize_text_field(wp_unslash($_POST['billing_fiscal_code']    ?? ''));
        // phpcs:enable WordPress.Security.NonceVerification.Missing

        if (empty($type)) {
            wc_add_notice(__('Seleziona il tipo cliente (Privato / Azienda).', 'pazienza-for-woocommerce'), 'error');
            return;
        }

        if ($type === 'company') {
            if (empty($vat)) {
                wc_add_notice(__('La Partita IVA è obbligatoria per le aziende.', 'pazienza-for-woocommerce'), 'error');
            } elseif (!$this->is_valid_vat($vat)) {
                wc_add_notice(__('La Partita IVA non è valida (11 cifre).', 'pazienza-for-woocommerce'), 'error');
            }
        }

        if ($type === 'person') {
            if (empty($cf)) {
                wc_add_notice(__('Il Codice Fiscale è obbligatorio per i privati.', 'pazienza-for-woocommerce'), 'error');
            } elseif (!$this->is_valid_fiscal_code($cf)) {
                wc_add_notice(__('Il Codice Fiscale non è nel formato corretto.', 'pazienza-for-woocommerce'), 'error');
            }
        }

        if (!empty($cf) && !$this->is_valid_fiscal_code($cf)) {
            wc_add_notice(__('Il Codice Fiscale non è nel formato corretto.', 'pazienza-for-woocommerce'), 'error');
        }

        if (!empty($vat) && !$this->is_valid_vat($vat)) {
            wc_add_notice(__('La Partita IVA non è valida (11 cifre).', 'pazienza-for-woocommerce'), 'error');
        }
    }

    public function save_classic_fields(int $order_id): void
    {
        $order = wc_get_order($order_id);
        if (!$order) {
            return;
        }

        // phpcs:disable WordPress.Security.NonceVerification.Missing
        $type = sanitize_text_field(wp_unslash($_POST['billing_customer_type']    ?? ''));
        $vat  = strtoupper(sanitize_text_field(wp_unslash($_POST['billing_vat_number']  ?? '')));
        $cf   = strtoupper(sanitize_text_field(wp_unslash($_POST['billing_fiscal_code'] ?? '')));
        // phpcs:enable WordPress.Security.NonceVerification.Missing

        if ($type) $order->update_meta_data(self::META_CUSTOMER_TYPE, $type);
        if ($vat)  $order->update_meta_data(self::META_VAT_NUMBER,    $vat);
        if ($cf)   $order->update_meta_data(self::META_FISCAL_CODE,   $cf);
        $order->save();

        // Salva nell'account del cliente per pre-compilare gli ordini successivi.
        if (is_user_logged_in()) {
            $user_id = get_current_user_id();
            if ($type) update_user_meta($user_id, 'pazienza_customer_type', $type);
            if ($vat)  update_user_meta($user_id, 'pazienza_vat_number',    $vat);
            if ($cf)   update_user_meta($user_id, 'pazienza_fiscal_code',   $cf);
        }
    }

    // =========================================================================
    // Block checkout (WooCommerce ≥ 8.6)
    // =========================================================================

    public function register_block_fields(): void
    {
        if (!function_exists('woocommerce_register_additional_checkout_fields')) {
            return;
        }

        // Tipo cliente — sezione "contact" (prima dell'indirizzo)
        woocommerce_register_additional_checkout_fields([
            'id'       => self::BLOCK_CUSTOMER_TYPE,
            'label'    => __('Tipo cliente', 'pazienza-for-woocommerce'),
            'location' => 'contact',
            'type'     => 'select',
            'options'  => [
                ['value' => 'person',  'label' => __('Privato',                  'pazienza-for-woocommerce')],
                ['value' => 'company', 'label' => __('Azienda / Professionista', 'pazienza-for-woocommerce')],
            ],
            'required' => true,
        ]);

        // P.IVA — sezione "address"
        woocommerce_register_additional_checkout_fields([
            'id'         => self::BLOCK_VAT_NUMBER,
            'label'      => __('Partita IVA', 'pazienza-for-woocommerce'),
            'location'   => 'address',
            'type'       => 'text',
            'required'   => false,
            'attributes' => ['placeholder' => '12345678901', 'autocomplete' => 'off'],
        ]);

        // Codice Fiscale — sezione "address"
        woocommerce_register_additional_checkout_fields([
            'id'         => self::BLOCK_FISCAL_CODE,
            'label'      => __('Codice Fiscale', 'pazienza-for-woocommerce'),
            'location'   => 'address',
            'type'       => 'text',
            'required'   => false,
            'attributes' => ['placeholder' => 'RSSMRA80A01H501T', 'autocomplete' => 'off'],
        ]);

    }

    /**
     * Validazione lato server per il Block checkout.
     *
     * @param WP_Error|true $result
     */
    public function validate_block_field($result, string $field_id, $value)
    {
        // WooCommerce chiama questo filtro per ogni campo aggiuntivo registrato.
        // $value è già il valore validato dal tipo (stringa per text/select, bool per checkbox).

        // Recuperiamo il tipo cliente per le validazioni incrociate.
        // Nota: in questo hook non abbiamo accesso diretto agli altri campi del request,
        // ma WooCommerce li passa comunque uno per uno — la validazione incrociata va
        // fatta in woocommerce_store_api_checkout_update_order_from_request.
        if ($field_id === self::BLOCK_VAT_NUMBER && !empty($value)) {
            if (!$this->is_valid_vat((string) $value)) {
                if (!is_wp_error($result)) {
                    $result = new WP_Error();
                }
                $result->add(
                    'pazienza_invalid_vat',
                    __('La Partita IVA non è valida (11 cifre).', 'pazienza-for-woocommerce')
                );
            }
        }

        if ($field_id === self::BLOCK_FISCAL_CODE && !empty($value)) {
            if (!$this->is_valid_fiscal_code((string) $value)) {
                if (!is_wp_error($result)) {
                    $result = new WP_Error();
                }
                $result->add(
                    'pazienza_invalid_cf',
                    __('Il Codice Fiscale non è nel formato corretto.', 'pazienza-for-woocommerce')
                );
            }
        }

        return $result;
    }

    /**
     * Dopo che WC ha salvato i campi aggiuntivi, normalizza le chiavi verso _pazienza_*.
     * WC salva i campi block con chiave = field ID (es. "pazienza-for-woocommerce/vat-number").
     * Noi vogliamo _pazienza_vat_number per uniformità con il classic checkout.
     *
     * Fa anche la validazione incrociata tipo-cliente ↔ P.IVA/CF.
     *
     * @param \WC_Order                                        $order
     * @param \WP_REST_Request                                 $request
     */
    public function normalize_block_fields_to_meta($order, $request): void
    {
        $type = $order->get_meta(self::BLOCK_CUSTOMER_TYPE) ?: '';
        $vat  = strtoupper((string) ($order->get_meta(self::BLOCK_VAT_NUMBER) ?: ''));
        $cf   = strtoupper((string) ($order->get_meta(self::BLOCK_FISCAL_CODE) ?: ''));

        // Validazione incrociata (lancia eccezione → WC risponde 400)
        if ($type === 'company' && empty($vat)) {
            throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException(
                'pazienza_missing_vat',
                __('La Partita IVA è obbligatoria per le aziende.', 'pazienza-for-woocommerce'), // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                400
            );
        }
        if ($type === 'person' && empty($cf)) {
            throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException(
                'pazienza_missing_cf',
                __('Il Codice Fiscale è obbligatorio per i privati.', 'pazienza-for-woocommerce'), // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                400
            );
        }

        // Scrivi nelle chiavi normalizzate
        if ($type) $order->update_meta_data(self::META_CUSTOMER_TYPE, $type);
        if ($vat)  $order->update_meta_data(self::META_VAT_NUMBER,    $vat);
        if ($cf)   $order->update_meta_data(self::META_FISCAL_CODE,   $cf);
        $order->save();
    }

    // =========================================================================
    // JS
    // =========================================================================

    public function enqueue_scripts(): void
    {
        if (!is_checkout()) {
            return;
        }

        wp_enqueue_script(
            'pazienza-checkout-visibility',
            PAZIENZA_WC_PLUGIN_URL . 'assets/js/checkout-visibility.js',
            ['jquery'],
            PAZIENZA_WC_VERSION,
            true
        );

        wp_localize_script('pazienza-checkout-visibility', 'pazienzaCheckout', [
            'blockFieldCustomerType' => self::BLOCK_CUSTOMER_TYPE,
            'blockFieldVat'          => self::BLOCK_VAT_NUMBER,
            'blockFieldCf'           => self::BLOCK_FISCAL_CODE,
            'i18n' => [
                'vatLabel' => __('Partita IVA', 'pazienza-for-woocommerce'),
                'cfLabel'  => __('Codice Fiscale', 'pazienza-for-woocommerce'),
            ],
        ]);
    }

    // =========================================================================
    // Admin
    // =========================================================================

    public function display_in_admin(\WC_Order $order): void
    {
        $type = $order->get_meta(self::META_CUSTOMER_TYPE);
        $vat  = $order->get_meta(self::META_VAT_NUMBER);
        $cf   = $order->get_meta(self::META_FISCAL_CODE);

        if (!$type && !$vat && !$cf) {
            return;
        }

        echo '<div class="pazienza-order-meta" style="margin-top:12px">';
        echo '<strong>Pazienza</strong><br>';
        if ($type) printf('<b>%s</b>: %s<br>', esc_html__('Tipo', 'pazienza-for-woocommerce'), esc_html($type === 'company' ? 'Azienda' : 'Privato'));
        if ($vat)  printf('<b>%s</b>: %s<br>', esc_html__('P.IVA', 'pazienza-for-woocommerce'), esc_html($vat));
        if ($cf)   printf('<b>%s</b>: %s<br>', esc_html__('C.F.', 'pazienza-for-woocommerce'), esc_html($cf));
        echo '</div>';
    }

    // =========================================================================
    // Validatori
    // =========================================================================

    private function is_valid_vat(string $vat): bool
    {
        $vat = preg_replace('/\s+/', '', $vat);
        $vat = ltrim($vat, 'IT'); // rimuovi prefisso IT se presente
        if (!preg_match('/^\d{11}$/', $vat)) {
            return false;
        }
        // Checksum Luhn P.IVA italiana
        $sum = 0;
        for ($i = 0; $i < 10; $i++) {
            $d = (int) $vat[$i];
            if ($i % 2 === 0) {
                $sum += $d;
            } else {
                $sum += $d < 5 ? $d * 2 : $d * 2 - 9;
            }
        }
        return (10 - ($sum % 10)) % 10 === (int) $vat[10];
    }

    private function is_valid_fiscal_code(string $cf): bool
    {
        $cf = strtoupper(preg_replace('/\s+/', '', $cf));
        // Formato standard 16 caratteri o partita IVA (11 cifre) per soggetti non fisici
        if (preg_match('/^\d{11}$/', $cf)) {
            return true; // P.IVA come CF per ditte individuali
        }
        return (bool) preg_match(
            '/^[A-Z]{6}\d{2}[ABCDEHLMPRST]\d{2}[A-Z]\d{3}[A-Z]$/',
            $cf
        );
    }
}
