<?php
defined('ABSPATH') || exit;

/**
 * Sincronizza gli ordini WooCommerce completati con Pazienza.
 *
 * Flusso su woocommerce_order_status_completed:
 *   1. Skip se già sincronizzato (_pazienza_invoice_id presente)
 *   2. Cerca cliente Pazienza per email — se non trovato, lo crea
 *   3. Crea fattura in Pazienza con le righe dell'ordine
 *   4. Salva _pazienza_customer_id e _pazienza_invoice_id nell'ordine
 *
 * In caso di errore, salva _pazienza_sync_error per ispezione admin
 * e non blocca il completamento dell'ordine.
 */
class Pazienza_WC_Order_Sync
{
    public function __construct(private readonly Pazienza_WC_Client $client) {}

    public function on_order_completed(int $order_id): void
    {
        $order = wc_get_order($order_id);
        if (!$order) {
            return;
        }

        // Dedup: se già sincronizzato, non fare nulla.
        if ($order->get_meta('_pazienza_invoice_id')) {
            return;
        }

        try {
            $customer_id    = $this->ensure_customer($order);
            $invoice_id     = $this->create_invoice($order, $customer_id);
            $invoice_status = $this->apply_invoice_action($invoice_id);

            $order->update_meta_data('_pazienza_customer_id',       $customer_id);
            $order->update_meta_data('_pazienza_invoice_id',        $invoice_id);
            $order->update_meta_data('_pazienza_invoice_status',    $invoice_status);
            $order->update_meta_data('_pazienza_invoice_synced_at', current_time('mysql'));
            $order->delete_meta_data('_pazienza_sync_error');
            $order->save();
        } catch (RuntimeException $e) {
            $order->update_meta_data('_pazienza_sync_error', $e->getMessage());
            $order->save();
        }
    }

    // ── Azione post-creazione ─────────────────────────────────────────────────

    /**
     * Applica l'azione configurata (draft / ready / send) dopo la creazione della fattura.
     * Restituisce il nome dello stato raggiunto.
     */
    private function apply_invoice_action(string $invoice_id): string
    {
        $action = get_option('pazienza_wc_invoice_action', 'draft');

        if ($action === 'ready' || $action === 'send') {
            $this->client->mark_invoice_ready($invoice_id);

            if ($action === 'send') {
                $this->client->send_invoice_to_sdi($invoice_id);
                return 'Sent';
            }

            return 'ReadyToSend';
        }

        return 'Draft';
    }

    // ── Customer ──────────────────────────────────────────────────────────────

    /**
     * Cerca il cliente Pazienza corrispondente all'ordine.
     * Se non esiste, lo crea. Restituisce il pazienza_customer_id.
     */
    private function ensure_customer(\WC_Order $order): string
    {
        // Se già abbinato a una sincronizzazione precedente (es. ordine precedente
        // dello stesso acquirente), usalo direttamente.
        $existing = $order->get_meta('_pazienza_customer_id');
        if (!empty($existing)) {
            return $existing;
        }

        $email = $order->get_billing_email();

        // Cerca per email
        if (!empty($email)) {
            $found = $this->client->find_customer_by_email($email);
            if ($found) {
                return (string) ($found['id'] ?? '');
            }
        }

        // Non trovato: crea nuovo cliente
        $type = $order->get_meta(Pazienza_WC_Checkout_Fields::META_CUSTOMER_TYPE) ?: 'person';

        if ($type === 'company') {
            return $this->create_company_customer($order);
        }

        return $this->create_person_customer($order);
    }

    private function create_person_customer(\WC_Order $order): string
    {
        $first_name = $order->get_billing_first_name();
        $last_name  = $order->get_billing_last_name();

        if (empty($first_name) && empty($last_name)) {
            $first_name = $order->get_billing_company() ?: 'Cliente';
            $last_name  = '';
        }

        $data = [
            'firstName'  => $first_name,
            'lastName'   => $last_name,
            'fiscalCode' => $order->get_meta(Pazienza_WC_Checkout_Fields::META_FISCAL_CODE) ?: null,
            'vatNumber'  => $order->get_meta(Pazienza_WC_Checkout_Fields::META_VAT_NUMBER)  ?: null,
        ];

        $customer = $this->client->create_person_customer(array_filter($data));
        $id       = (string) ($customer['id'] ?? '');

        $this->add_contacts_and_address($id, $order);
        return $id;
    }

    private function create_company_customer(\WC_Order $order): string
    {
        $company_name = $order->get_billing_company()
            ?: ($order->get_billing_first_name() . ' ' . $order->get_billing_last_name());

        $data = [
            'companyName' => trim($company_name),
            'vatNumber'   => $order->get_meta(Pazienza_WC_Checkout_Fields::META_VAT_NUMBER)  ?: null,
            'fiscalCode'  => $order->get_meta(Pazienza_WC_Checkout_Fields::META_FISCAL_CODE) ?: null,
        ];

        $customer = $this->client->create_company_customer(array_filter($data));
        $id       = (string) ($customer['id'] ?? '');

        $this->add_contacts_and_address($id, $order);
        return $id;
    }

    private function add_contacts_and_address(string $customer_id, \WC_Order $order): void
    {
        $email = $order->get_billing_email();
        if (!empty($email)) {
            try {
                $this->client->add_customer_contact($customer_id, 'Email', $email, true);
            } catch (RuntimeException) {
                // Contatto già presente o non critico: ignora.
            }
        }

        $phone = $order->get_billing_phone();
        if (!empty($phone)) {
            try {
                $this->client->add_customer_contact($customer_id, 'Phone', $phone);
            } catch (RuntimeException) {
                // Non critico.
            }
        }

        $street = trim(
            $order->get_billing_address_1()
            . ($order->get_billing_address_2() ? ', ' . $order->get_billing_address_2() : '')
        );

        if (!empty($street) && !empty($order->get_billing_city())) {
            try {
                $this->client->add_customer_address($customer_id, [
                    'addressType'  => 'Billing',
                    'street'       => $street,
                    'streetNumber' => '',
                    'city'         => $order->get_billing_city(),
                    'province'     => $order->get_billing_state() ?: '',
                    'postalCode'   => $order->get_billing_postcode() ?: '',
                    'country'      => $order->get_billing_country() ?: 'IT',
                ]);
            } catch (RuntimeException) {
                // Non critico.
            }
        }
    }

    // ── Invoice ───────────────────────────────────────────────────────────────

    /**
     * Crea la fattura Pazienza corrispondente all'ordine WooCommerce.
     * Restituisce l'ID della fattura creata.
     */
    private function create_invoice(\WC_Order $order, string $customer_id): string
    {
        $issue_date = $order->get_date_created()
            ? $order->get_date_created()->date('Y-m-d')
            : current_time('Y-m-d');

        $invoice = $this->client->create_invoice($customer_id, $issue_date, 'Invoice');
        $invoice_id = (string) ($invoice['id'] ?? '');

        if (empty($invoice_id)) {
            throw new RuntimeException('La creazione della fattura non ha restituito un ID valido.');
        }

        $line_number = 1;

        // Righe prodotto
        foreach ($order->get_items() as $item) {
            /** @var \WC_Order_Item_Product $item */
            $quantity   = (float) $item->get_quantity();
            $subtotal   = (float) $item->get_subtotal();          // IVA esclusa
            $unit_price = $quantity > 0 ? $subtotal / $quantity : $subtotal;
            $vat_rate   = $this->get_item_vat_rate($item, $order);
            $vat_nature = $vat_rate == 0.0 ? $this->get_item_natura($item) : null;

            $this->client->add_invoice_line(
                $invoice_id,
                $line_number++,
                $item->get_name() ?: __('Prodotto', 'pazienza-for-woocommerce'),
                $quantity,
                round($unit_price, 6),
                $vat_rate,
                $vat_nature
            );
        }

        // Spedizione (se presente)
        $shipping_total = (float) $order->get_shipping_total();
        if ($shipping_total > 0) {
            $shipping_vat    = $this->get_shipping_vat_rate($order);
            $shipping_natura = $shipping_vat == 0.0 ? $this->get_shipping_natura($order) : null;
            $this->client->add_invoice_line(
                $invoice_id,
                $line_number++,
                __('Spedizione', 'pazienza-for-woocommerce'),
                1,
                $shipping_total,
                $shipping_vat,
                $shipping_natura
            );
        }

        return $invoice_id;
    }

    // ── Codici Natura IVA ─────────────────────────────────────────────────────

    /**
     * Ricava il codice Natura per una riga prodotto a zero IVA.
     * Usa il rate_id memorizzato nell'item per cercare il mapping in wp_pazienza_tax_natura.
     */
    private function get_item_natura(\WC_Order_Item_Product $item): ?string
    {
        $taxes   = $item->get_taxes();
        $rate_ids = array_keys($taxes['total'] ?? []);
        if (empty($rate_ids)) {
            return null;
        }

        foreach ($rate_ids as $rate_id) {
            $mapping = Pazienza_Tax_Natura::get_for_rate((int) $rate_id);
            if (!empty($mapping['natura_code'])) {
                return $mapping['natura_code'];
            }
        }

        return null;
    }

    /**
     * Ricava il codice Natura per le righe di spedizione a zero IVA.
     * Prima cerca il rate_id effettivo degli item di spedizione dell'ordine;
     * se non trovato, usa l'aliquota marcata come "per spedizione" nelle impostazioni.
     */
    private function get_shipping_natura(\WC_Order $order): ?string
    {
        foreach ($order->get_items('shipping') as $item) {
            /** @var \WC_Order_Item_Shipping $item */
            $taxes   = $item->get_taxes();
            $rate_ids = array_keys($taxes['total'] ?? []);
            foreach ($rate_ids as $rate_id) {
                $mapping = Pazienza_Tax_Natura::get_for_rate((int) $rate_id);
                if (!empty($mapping['natura_code'])) {
                    return $mapping['natura_code'];
                }
            }
        }

        // Fallback: aliquota flaggata come "per spedizione" nelle impostazioni del plugin.
        $shipping_mapping = Pazienza_Tax_Natura::get_shipping_mapping();
        return $shipping_mapping ? $shipping_mapping['natura_code'] : null;
    }

    // ── Aliquote IVA ──────────────────────────────────────────────────────────

    /**
     * Ricava l'aliquota IVA effettiva di una riga ordine.
     * WooCommerce memorizza le tasse nella riga: le sommiamo per ottenere
     * l'aliquota percentuale sulla base imponibile.
     */
    private function get_item_vat_rate(\WC_Order_Item_Product $item, \WC_Order $order): float
    {
        $subtotal     = (float) $item->get_subtotal();
        $subtotal_tax = (float) $item->get_subtotal_tax();

        if ($subtotal > 0 && $subtotal_tax > 0) {
            return round(($subtotal_tax / $subtotal) * 100, 2);
        }

        // Fallback: aliquota dalla tax class del prodotto
        return $this->get_vat_rate_from_tax_class($item->get_tax_class(), $order);
    }

    private function get_shipping_vat_rate(\WC_Order $order): float
    {
        $shipping_total = (float) $order->get_shipping_total();
        $shipping_tax   = (float) $order->get_shipping_tax();

        if ($shipping_total > 0 && $shipping_tax > 0) {
            return round(($shipping_tax / $shipping_total) * 100, 2);
        }

        return 22.0; // aliquota ordinaria come fallback
    }

    private function get_vat_rate_from_tax_class(string $tax_class, \WC_Order $order): float
    {
        $country  = $order->get_billing_country() ?: get_option('woocommerce_default_country', 'IT');
        $state    = $order->get_billing_state()   ?: '';
        $postcode = $order->get_billing_postcode() ?: '';
        $city     = $order->get_billing_city()     ?: '';

        $rates = \WC_Tax::find_rates([
            'country'    => $country,
            'state'      => $state,
            'postcode'   => $postcode,
            'city'       => $city,
            'tax_class'  => $tax_class,
        ]);

        if (!empty($rates)) {
            $rate = reset($rates);
            return (float) ($rate['rate'] ?? 22.0);
        }

        return 22.0;
    }
}
