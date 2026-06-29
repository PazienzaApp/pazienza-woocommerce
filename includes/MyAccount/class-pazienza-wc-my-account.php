<?php
defined('ABSPATH') || exit;

/**
 * Sezione "Dati di fatturazione" nell'area clienti WooCommerce.
 *
 * Mostra e permette la modifica di tipo cliente, CF, P.IVA e consenso.
 * I dati vengono salvati come user meta e usati per pre-compilare il checkout.
 * Nessuna comunicazione con Pazienza: il collegamento avviene solo all'ordine completato.
 */
class Pazienza_WC_My_Account
{
    private const ENDPOINT  = 'pazienza-billing';
    private const NONCE     = 'pazienza_billing_save';

    public function register(): void
    {
        add_action('init',                                                 [$this, 'add_endpoint'], 0);
        add_filter('woocommerce_account_menu_items',                      [$this, 'add_menu_item']);
        add_action('woocommerce_account_' . self::ENDPOINT . '_endpoint', [$this, 'render']);
        add_action('wp_enqueue_scripts',                                   [$this, 'enqueue_assets']);
    }

    public function enqueue_assets(): void
    {
        if (!is_account_page()) {
            return;
        }
        wp_enqueue_script(
            'pazienza-wc-my-account',
            plugin_dir_url(dirname(__DIR__)) . 'assets/js/pazienza-wc-my-account.js',
            [],
            PAZIENZA_WC_VERSION,
            true
        );
    }

    public function add_endpoint(): void
    {
        add_rewrite_endpoint(self::ENDPOINT, EP_ROOT | EP_PAGES);
    }

    public function add_menu_item(array $items): array
    {
        $logout = $items['customer-logout'] ?? null;
        unset($items['customer-logout']);
        $items[self::ENDPOINT] = __('Dati di fatturazione', 'pazienza-for-woocommerce');
        if ($logout !== null) {
            $items['customer-logout'] = $logout;
        }
        return $items;
    }

    public function render(): void
    {
        $user_id = get_current_user_id();
        $saved   = false;
        $errors  = [];

        // ── Gestione salvataggio ─────────────────────────────────────────────

        if (
            isset($_POST['pazienza_billing_nonce'])
            && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['pazienza_billing_nonce'])), self::NONCE)
        ) {
            $type    = sanitize_text_field(wp_unslash($_POST['pazienza_customer_type'] ?? ''));
            $vat     = strtoupper(sanitize_text_field(wp_unslash($_POST['pazienza_vat_number']  ?? '')));
            $cf      = strtoupper(sanitize_text_field(wp_unslash($_POST['pazienza_fiscal_code'] ?? '')));
            $consent = !empty($_POST['pazienza_data_consent']) ? '1' : '';

            // Validazione
            if (!in_array($type, ['person', 'company'], true)) {
                $errors[] = __('Seleziona il tipo cliente.', 'pazienza-for-woocommerce');
            }
            if ($type === 'company' && empty($vat)) {
                $errors[] = __('La Partita IVA è obbligatoria per le aziende.', 'pazienza-for-woocommerce');
            }
            if ($type === 'person' && empty($cf)) {
                $errors[] = __('Il Codice Fiscale è obbligatorio per i privati.', 'pazienza-for-woocommerce');
            }
            if (!empty($vat) && !self::is_valid_vat($vat)) {
                $errors[] = __('La Partita IVA non è valida (deve essere di 11 cifre).', 'pazienza-for-woocommerce');
            }
            if (!empty($cf) && !self::is_valid_fiscal_code($cf)) {
                $errors[] = __('Il Codice Fiscale non è nel formato corretto.', 'pazienza-for-woocommerce');
            }

            if (empty($errors)) {
                if ($type)    update_user_meta($user_id, 'pazienza_customer_type', $type);
                if ($vat)     update_user_meta($user_id, 'pazienza_vat_number',    $vat);
                elseif ($type === 'person') delete_user_meta($user_id, 'pazienza_vat_number');
                if ($cf)      update_user_meta($user_id, 'pazienza_fiscal_code',   $cf);
                update_user_meta($user_id, 'pazienza_data_consent', $consent);
                $saved = true;
            }
        }

        // ── Lettura valori correnti ──────────────────────────────────────────

        $type    = get_user_meta($user_id, 'pazienza_customer_type', true) ?: '';
        $vat     = get_user_meta($user_id, 'pazienza_vat_number',    true) ?: '';
        $cf      = get_user_meta($user_id, 'pazienza_fiscal_code',   true) ?: '';
        $consent = get_user_meta($user_id, 'pazienza_data_consent',  true) === '1';
        ?>

        <?php if ($saved): ?>
            <div class="woocommerce-message"><?php esc_html_e('Dati aggiornati con successo.', 'pazienza-for-woocommerce'); ?></div>
        <?php endif; ?>

        <?php foreach ($errors as $error): ?>
            <div class="woocommerce-error"><?php echo esc_html($error); ?></div>
        <?php endforeach; ?>

        <form method="post" class="woocommerce-EditAccountForm edit-account">
            <?php wp_nonce_field(self::NONCE, 'pazienza_billing_nonce'); ?>

            <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
                <label for="pazienza_customer_type"><?php esc_html_e('Tipo cliente', 'pazienza-for-woocommerce'); ?> <abbr class="required" title="obbligatorio">*</abbr></label>
                <select name="pazienza_customer_type" id="pazienza_customer_type"
                        class="woocommerce-Input input-text">
                    <option value=""><?php esc_html_e('— seleziona —', 'pazienza-for-woocommerce'); ?></option>
                    <option value="person"  <?php echo selected($type, 'person',  false); ?>><?php esc_html_e('Privato', 'pazienza-for-woocommerce'); ?></option>
                    <option value="company" <?php echo selected($type, 'company', false); ?>><?php esc_html_e('Azienda / Professionista', 'pazienza-for-woocommerce'); ?></option>
                </select>
            </p>

            <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide pazienza-cf-row">
                <label for="pazienza_fiscal_code"><?php esc_html_e('Codice Fiscale', 'pazienza-for-woocommerce'); ?></label>
                <input type="text" name="pazienza_fiscal_code" id="pazienza_fiscal_code"
                       class="woocommerce-Input woocommerce-Input--text input-text"
                       value="<?php echo esc_attr($cf); ?>"
                       placeholder="RSSMRA80A01H501T"
                       maxlength="16">
            </p>

            <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide pazienza-vat-row"<?php echo $type === 'person' ? ' style="display:none"' : ''; ?>>
                <label for="pazienza_vat_number"><?php esc_html_e('Partita IVA', 'pazienza-for-woocommerce'); ?></label>
                <input type="text" name="pazienza_vat_number" id="pazienza_vat_number"
                       class="woocommerce-Input woocommerce-Input--text input-text"
                       value="<?php echo esc_attr($vat); ?>"
                       placeholder="12345678901"
                       maxlength="11">
            </p>

            <fieldset class="woocommerce-form-row form-row form-row-wide" style="border:none;padding:0;margin:0 0 1em">
                <label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox">
                    <input class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox"
                           type="checkbox" name="pazienza_data_consent" value="1" <?php echo checked($consent); ?>>
                    <span><?php esc_html_e('Acconsento alla condivisione dei miei dati per la gestione della fatturazione elettronica.', 'pazienza-for-woocommerce'); ?></span>
                </label>
            </fieldset>

            <p>
                <button type="submit" class="woocommerce-Button button<?php echo esc_attr(wc_wp_theme_get_element_class_name('button') ? ' ' . wc_wp_theme_get_element_class_name('button') : ''); ?>">
                    <?php esc_html_e('Salva', 'pazienza-for-woocommerce'); ?>
                </button>
            </p>
        </form>

        <?php
    }

    // ── Validatori (mirror di Pazienza_WC_Checkout_Fields) ───────────────────

    private static function is_valid_vat(string $vat): bool
    {
        $vat = preg_replace('/\s+/', '', $vat);
        $vat = preg_replace('/^IT/i', '', $vat);
        if (!preg_match('/^\d{11}$/', $vat)) return false;
        $sum = 0;
        for ($i = 0; $i < 10; $i++) {
            $d = (int) $vat[$i];
            $sum += ($i % 2 === 0) ? $d : ($d < 5 ? $d * 2 : $d * 2 - 9);
        }
        return (10 - ($sum % 10)) % 10 === (int) $vat[10];
    }

    private static function is_valid_fiscal_code(string $cf): bool
    {
        $cf = strtoupper(preg_replace('/\s+/', '', $cf));
        if (preg_match('/^\d{11}$/', $cf)) return true;
        return (bool) preg_match('/^[A-Z]{6}\d{2}[ABCDEHLMPRST]\d{2}[A-Z]\d{3}[A-Z]$/', $cf);
    }
}
