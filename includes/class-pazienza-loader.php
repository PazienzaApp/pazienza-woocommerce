<?php
defined('ABSPATH') || exit;

/**
 * Bootstrap del plugin: carica i moduli e registra gli hook WordPress/WooCommerce.
 * I moduli vengono inclusi qui ma implementati nei rispettivi file in includes/.
 */
class Pazienza_WC_Loader
{
    private array $actions = [];
    private array $filters = [];

    public function run(): void
    {
        if (!class_exists('WooCommerce')) {
            return;
        }

        $this->load_dependencies();
        $this->register_hooks();
    }

    private function load_dependencies(): void
    {
        require_once PAZIENZA_WC_PLUGIN_DIR . 'includes/Auth/class-pazienza-token-store.php';
        require_once PAZIENZA_WC_PLUGIN_DIR . 'includes/Auth/class-pazienza-oauth.php';
        require_once PAZIENZA_WC_PLUGIN_DIR . 'includes/Api/class-pazienza-client.php';
        require_once PAZIENZA_WC_PLUGIN_DIR . 'includes/Admin/class-pazienza-settings-page.php';
        require_once PAZIENZA_WC_PLUGIN_DIR . 'includes/Admin/class-pazienza-order-meta-box.php';
        require_once PAZIENZA_WC_PLUGIN_DIR . 'includes/Checkout/class-pazienza-checkout-fields.php';
        require_once PAZIENZA_WC_PLUGIN_DIR . 'includes/Sync/class-pazienza-order-sync.php';
        require_once PAZIENZA_WC_PLUGIN_DIR . 'includes/MyAccount/class-pazienza-wc-my-account.php';
    }

    private function register_hooks(): void
    {
        $settings = new Pazienza_WC_Settings_Page();
        $this->add_action('admin_menu', $settings, 'register_menu');
        $this->add_action('admin_init', $settings, 'handle_oauth_callback');

        $checkout_fields = new Pazienza_WC_Checkout_Fields();
        $checkout_fields->register();

        // Meta box nella pagina ordine: sempre visibile se ci sono dati salvati.
        $meta_box = new Pazienza_WC_Order_Meta_Box();
        $meta_box->register();

        // Sincronizzazione ordini → Pazienza.
        // Il sync viene registrato solo se il plugin è connesso, per evitare
        // errori di token mancante su siti non ancora configurati.
        $store = new Pazienza_WC_Token_Store();
        if ($store->has_credentials()) {
            $oauth  = new Pazienza_WC_OAuth($store);
            $client = new Pazienza_WC_Client($store, $oauth);
            $sync   = new Pazienza_WC_Order_Sync($client);
            $this->add_action('woocommerce_order_status_completed', $sync, 'on_order_completed', 20, 1);
        }

        (new Pazienza_WC_My_Account())->register();

        foreach ($this->actions as [$hook, $obj, $method, $priority, $args]) {
            add_action($hook, [$obj, $method], $priority, $args);
        }
        foreach ($this->filters as [$hook, $obj, $method, $priority, $args]) {
            add_filter($hook, [$obj, $method], $priority, $args);
        }
    }

    private function add_action(string $hook, object $obj, string $method, int $priority = 10, int $args = 1): void
    {
        $this->actions[] = [$hook, $obj, $method, $priority, $args];
    }
}
