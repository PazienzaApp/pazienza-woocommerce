<?php
defined('ABSPATH') || exit;

use Automattic\WooCommerce\Blocks\Integrations\IntegrationInterface;

class Pazienza_WC_Blocks_Integration implements IntegrationInterface
{
    public function get_name(): string
    {
        return 'pazienza-for-woocommerce';
    }

    public function initialize(): void
    {
        $asset_file = PAZIENZA_WC_PLUGIN_DIR . 'block-checkout/build/index.asset.php';
        $asset      = file_exists($asset_file)
            ? require $asset_file
            : ['dependencies' => [], 'version' => PAZIENZA_WC_VERSION];

        wp_register_script(
            'pazienza-wc-checkout-block',
            PAZIENZA_WC_PLUGIN_URL . 'block-checkout/build/index.js',
            $asset['dependencies'],
            $asset['version'],
            true
        );
    }

    public function get_script_handles(): array
    {
        return ['pazienza-wc-checkout-block'];
    }

    public function get_editor_script_handles(): array
    {
        return ['pazienza-wc-checkout-block'];
    }

    public function get_script_data(): array
    {
        $user_id = is_user_logged_in() ? get_current_user_id() : 0;

        return [
            'fiscalCodeRequired' => get_option('pazienza_wc_fiscal_code_required', '0') === '1',
            'vatRequired'        => get_option('pazienza_wc_vat_required',         '0') === '1',
            'savedCustomerType'  => $user_id ? (string) get_user_meta($user_id, 'pazienza_customer_type', true) : '',
            'savedVatNumber'     => $user_id ? (string) get_user_meta($user_id, 'pazienza_vat_number',    true) : '',
            'savedFiscalCode'    => $user_id ? (string) get_user_meta($user_id, 'pazienza_fiscal_code',   true) : '',
        ];
    }
}
