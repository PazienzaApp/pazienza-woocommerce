<?php
/**
 * Plugin Name: Pazienza for WooCommerce
 * Plugin URI:  https://www.pazienza.app/integrazioni/wordpress/pazienza-for-woocommerce
 * Description: Connect WooCommerce to Pazienza: sync customers and orders, generate electronic invoices, add Italian fiscal fields to checkout.
 * Version:     0.1.0
 * Author:      Pazienza
 * Author URI:  https://www.pazienza.app
 * License:     GPL-2.0+
 * Text Domain: pazienza-for-woocommerce
 * Domain Path: /languages
 * Requires at least:   6.4
 * Requires PHP:        8.1
 * Requires Plugins:    woocommerce
 * WC requires at least: 8.0
 * WC tested up to:      9.x
 */

defined('ABSPATH') || exit;

define('PAZIENZA_WC_VERSION',    '0.1.0');
define('PAZIENZA_WC_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('PAZIENZA_WC_PLUGIN_URL', plugin_dir_url(__FILE__));

if (!defined('PAZIENZA_APP_ID')) {
    define('PAZIENZA_APP_ID', 'd47b6f3a-1c2e-4f8a-9b0c-2d3e4f5a6b7c');
}

if (!defined('PAZIENZA_SERVER_URL')) {
    define('PAZIENZA_SERVER_URL',
        getenv('PAZIENZA_SERVER_URL') ?: get_option('pazienza_wc_server_url', 'https://api.pazienza.app')
    );
}

if (!defined('PAZIENZA_AUTH_BASE_URL')) {
    define('PAZIENZA_AUTH_BASE_URL',
        getenv('PAZIENZA_AUTH_BASE_URL') ?: PAZIENZA_SERVER_URL
    );
}

if (!defined('PAZIENZA_INSTALLATION_TOKEN')) {
    define('PAZIENZA_INSTALLATION_TOKEN',
        getenv('PAZIENZA_INSTALLATION_TOKEN') ?: 'REPLACE_WITH_PRODUCTION_TOKEN'
    );
}

require_once PAZIENZA_WC_PLUGIN_DIR . 'includes/class-pazienza-activator.php';
require_once PAZIENZA_WC_PLUGIN_DIR . 'includes/class-pazienza-loader.php';
require_once PAZIENZA_WC_PLUGIN_DIR . 'includes/TaxNatura/class-pazienza-tax-natura.php';

register_activation_hook(__FILE__,   ['Pazienza_WC_Activator', 'activate']);
register_deactivation_hook(__FILE__, ['Pazienza_WC_Activator', 'deactivate']);

function pazienza_wc(): Pazienza_WC_Loader
{
    static $instance = null;
    if ($instance === null) {
        $instance = new Pazienza_WC_Loader();
        $instance->run();
    }
    return $instance;
}

add_action('plugins_loaded', 'pazienza_wc');

// Migrazione DB per installazioni già attive: crea wp_pazienza_tax_natura se mancante.
add_action('plugins_loaded', function (): void {
    if (version_compare((string) get_option('pazienza_wc_db_version', '0'), '1.1', '<')) {
        Pazienza_WC_Activator::create_tables();
    }
});

// AJAX: importa aliquote da Pazienza (solo utenti autenticati con manage_options)
add_action('wp_ajax_pazienza_wc_import_tax_rates',       ['Pazienza_WC_Settings_Page',   'ajax_import_tax_rates']);
add_action('wp_ajax_pazienza_wc_import_company',          ['Pazienza_WC_Settings_Page',   'ajax_import_company']);
add_action('wp_ajax_pazienza_wc_import_privacy',          ['Pazienza_WC_Settings_Page',   'ajax_import_privacy']);
add_action('wp_ajax_pazienza_wc_refresh_invoice_status',  ['Pazienza_WC_Order_Meta_Box', 'ajax_refresh_status']);
add_action('wp_ajax_pazienza_wc_invoice_ready',           ['Pazienza_WC_Order_Meta_Box', 'ajax_invoice_ready']);
add_action('wp_ajax_pazienza_wc_invoice_validate_xml',    ['Pazienza_WC_Order_Meta_Box', 'ajax_validate_xml']);
add_action('wp_ajax_pazienza_wc_invoice_send_sdi',        ['Pazienza_WC_Order_Meta_Box', 'ajax_send_sdi']);
add_action('wp_ajax_pazienza_wc_download_invoice_pdf',    ['Pazienza_WC_Order_Meta_Box', 'ajax_download_pdf']);
add_action('wp_ajax_pazienza_wc_invoice_send_pdf_email',  ['Pazienza_WC_Order_Meta_Box', 'ajax_send_pdf_email']);

add_action('before_woocommerce_init', function (): void {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', __FILE__, true);
    }
});

// Block checkout: registra la block integration
// require_once qui (non a top-level) perché IntegrationInterface è disponibile solo dopo WC Blocks
add_action('woocommerce_blocks_checkout_block_registration', function ($registry): void {
    require_once PAZIENZA_WC_PLUGIN_DIR . 'includes/BlockCheckout/class-pazienza-blocks-integration.php';
    $registry->register(new Pazienza_WC_Blocks_Integration());
});

// Block checkout: estende lo Store API per salvare i campi dell'ordine
add_action('woocommerce_blocks_loaded', function (): void {
    require_once PAZIENZA_WC_PLUGIN_DIR . 'includes/BlockCheckout/class-pazienza-store-api-extension.php';
    Pazienza_WC_Store_Api_Extension::init();
});
