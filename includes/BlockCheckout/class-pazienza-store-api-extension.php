<?php
defined('ABSPATH') || exit;

use Automattic\WooCommerce\StoreApi\StoreApi;
use Automattic\WooCommerce\StoreApi\Schemas\ExtendSchema;
use Automattic\WooCommerce\StoreApi\Schemas\V1\CheckoutSchema;

class Pazienza_WC_Store_Api_Extension
{
    const NS = 'pazienza-for-woocommerce';

    public static function init(): void
    {
        $extend = StoreApi::container()->get(ExtendSchema::class);

        if (!is_callable([$extend, 'register_endpoint_data'])) {
            return;
        }

        $extend->register_endpoint_data([
            'endpoint'        => CheckoutSchema::IDENTIFIER,
            'namespace'       => self::NS,
            'schema_callback' => [self::class, 'schema'],
            'schema_type'     => ARRAY_A,
        ]);

        add_action(
            'woocommerce_store_api_checkout_update_order_from_request',
            [self::class, 'save'],
            10, 2
        );
    }

    public static function schema(): array
    {
        return [
            'customer_type' => ['description' => 'person | company', 'type' => ['string', 'null'], 'readonly' => true],
            'vat_number'    => ['description' => 'Partita IVA',       'type' => ['string', 'null'], 'readonly' => true],
            'fiscal_code'   => ['description' => 'Codice Fiscale',    'type' => ['string', 'null'], 'readonly' => true],
        ];
    }

    public static function save(\WC_Order $order, \WP_REST_Request $request): void
    {
        $data = $request['extensions'][self::NS] ?? [];
        if (empty($data)) {
            return;
        }

        $type = sanitize_text_field($data['customer_type'] ?? '');
        $vat  = strtoupper(sanitize_text_field($data['vat_number']  ?? ''));
        $cf   = strtoupper(sanitize_text_field($data['fiscal_code'] ?? ''));

        if ($type) $order->update_meta_data('_pazienza_customer_type', $type);
        if ($vat)  $order->update_meta_data('_pazienza_vat_number',    $vat);
        if ($cf)   $order->update_meta_data('_pazienza_fiscal_code',   $cf);
        $order->save();

        // Salva nell'account del cliente per pre-compilare gli ordini successivi.
        $user_id = get_current_user_id();
        if ($user_id) {
            if ($type) update_user_meta($user_id, 'pazienza_customer_type', $type);
            if ($vat)  update_user_meta($user_id, 'pazienza_vat_number',    $vat);
            if ($cf)   update_user_meta($user_id, 'pazienza_fiscal_code',   $cf);
        }
    }
}
