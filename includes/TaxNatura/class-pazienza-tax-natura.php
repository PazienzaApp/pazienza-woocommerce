<?php
defined('ABSPATH') || exit;

/**
 * Gestisce la tabella wp_pazienza_tax_natura: mappa le aliquote WooCommerce
 * ai codici Natura IVA richiesti dalla fatturazione elettronica SDI.
 */
class Pazienza_Tax_Natura
{
    // Tutti i codici Natura IVA italiani (SDI).
    // Usati quando il profilo commercialista non restringe le nature disponibili.
    private const ALL_NATURES = [
        'N1'   => 'N1 — Escluse ex art. 15',
        'N2.1' => 'N2.1 — Non soggette artt. 7–7-septies DPR 633/72',
        'N2.2' => 'N2.2 — Non soggette, altri casi',
        'N3.1' => 'N3.1 — Non imponibili: esportazioni',
        'N3.2' => 'N3.2 — Non imponibili: cessioni intracomunitarie',
        'N3.3' => 'N3.3 — Non imponibili: cessioni verso San Marino',
        'N3.4' => 'N3.4 — Non imponibili: operazioni assimilate alle esportazioni',
        'N3.5' => 'N3.5 — Non imponibili: dichiarazioni d\'intento',
        'N3.6' => 'N3.6 — Non imponibili: altre operazioni',
        'N4'   => 'N4 — Esenti',
        'N5'   => 'N5 — Regime del margine / IVA non esposta in fattura',
        'N6.1' => 'N6.1 — Inversione contabile: rottami e recupero',
        'N6.2' => 'N6.2 — Inversione contabile: oro e argento puro',
        'N6.3' => 'N6.3 — Inversione contabile: subappalto edile',
        'N6.4' => 'N6.4 — Inversione contabile: cessione fabbricati',
        'N6.5' => 'N6.5 — Inversione contabile: telefoni cellulari',
        'N6.6' => 'N6.6 — Inversione contabile: prodotti elettronici',
        'N6.7' => 'N6.7 — Inversione contabile: prestazioni edili e connesse',
        'N6.8' => 'N6.8 — Inversione contabile: settore energetico',
        'N6.9' => 'N6.9 — Inversione contabile: altri casi',
        'N7'   => 'N7 — IVA assolta in altro Stato UE',
    ];

    private static function blog_id(): int
    {
        return is_multisite() ? get_current_blog_id() : 1;
    }

    /**
     * Restituisce i codici Natura da mostrare in UI.
     * Se $allowed è vuoto (profilo default / nessuna restrizione), restituisce tutti.
     *
     * @param  string[] $allowed  Valore di AllowedVatNatures dal profilo Pazienza.
     * @return array<string,string>  [code => label]
     */
    public static function get_options(array $allowed): array
    {
        if (empty($allowed)) {
            return self::ALL_NATURES;
        }
        return array_filter(
            self::ALL_NATURES,
            fn($code) => in_array($code, $allowed, true),
            ARRAY_FILTER_USE_KEY
        );
    }

    /**
     * Recupera il mapping Natura per un'aliquota WC specifica.
     *
     * @return array{natura_code: string, used_for_shipping: bool}|null
     */
    public static function get_for_rate(int $wc_tax_rate_id): ?array
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT natura_code, used_for_shipping
               FROM {$wpdb->prefix}pazienza_tax_natura
              WHERE wc_tax_rate_id = %d AND blog_id = %d",
            $wc_tax_rate_id,
            self::blog_id()
        ), ARRAY_A);

        return $row ?: null;
    }

    /**
     * Recupera l'aliquota marcata come "usata per la spedizione" (se presente).
     *
     * @return array{wc_tax_rate_id: int, natura_code: string}|null
     */
    public static function get_shipping_mapping(): ?array
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT wc_tax_rate_id, natura_code
               FROM {$wpdb->prefix}pazienza_tax_natura
              WHERE used_for_shipping = 1 AND blog_id = %d
              LIMIT 1",
            self::blog_id()
        ), ARRAY_A);

        return $row ? ['wc_tax_rate_id' => (int) $row['wc_tax_rate_id'], 'natura_code' => $row['natura_code']] : null;
    }

    /**
     * Salva (insert o update) il mapping Natura per un'aliquota WC.
     * Se $used_for_shipping è true, rimuove il flag da tutte le altre righe.
     */
    public static function save(int $wc_tax_rate_id, string $natura_code, bool $used_for_shipping): void
    {
        global $wpdb;
        $blog_id = self::blog_id();
        $table   = "{$wpdb->prefix}pazienza_tax_natura";

        if ($used_for_shipping) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $wpdb->update($table, ['used_for_shipping' => 0], ['blog_id' => $blog_id], ['%d'], ['%d']);
        }

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table WHERE wc_tax_rate_id = %d AND blog_id = %d",
            $wc_tax_rate_id, $blog_id
        ));
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

        if ($existing) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $wpdb->update(
                $table,
                ['natura_code' => $natura_code, 'used_for_shipping' => (int) $used_for_shipping],
                ['id' => (int) $existing],
                ['%s', '%d'],
                ['%d']
            );
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
            $wpdb->insert(
                $table,
                ['wc_tax_rate_id' => $wc_tax_rate_id, 'natura_code' => $natura_code,
                 'used_for_shipping' => (int) $used_for_shipping, 'blog_id' => $blog_id],
                ['%d', '%s', '%d', '%d']
            );
        }
    }

    /**
     * Assicura che le aliquote importate da Pazienza esistano in WooCommerce.
     * Per ogni aliquota non ancora presente (per IT o globale), crea la tax rate.
     *
     * @param  float[] $rates  Valori percentuali (es. [0, 4, 10, 22]).
     * @return array[]  Tutte le aliquote WC (esistenti + create) con campi: tax_rate_id, tax_rate, tax_rate_name.
     */
    public static function ensure_wc_rates(array $rates): array
    {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $existing = $wpdb->get_results(
            "SELECT tax_rate_id, CAST(tax_rate AS DECIMAL(7,4)) AS tax_rate, tax_rate_name
               FROM {$wpdb->prefix}woocommerce_tax_rates
              WHERE tax_rate_country IN ('IT', '')
              ORDER BY tax_rate",
            ARRAY_A
        );

        $existing_by_rate = [];
        foreach ($existing as $row) {
            $pct = (float) $row['tax_rate'];
            $existing_by_rate[$pct][] = $row;
        }

        $created = 0;
        foreach ($rates as $rate) {
            $rate = (float) $rate;
            if (isset($existing_by_rate[$rate])) {
                continue;
            }

            $name = self::default_rate_name($rate);
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
            $wpdb->insert(
                "{$wpdb->prefix}woocommerce_tax_rates",
                [
                    'tax_rate_country'  => 'IT',
                    'tax_rate_state'    => '',
                    'tax_rate'          => number_format($rate, 4, '.', ''),
                    'tax_rate_name'     => $name,
                    'tax_rate_priority' => 1,
                    'tax_rate_compound' => 0,
                    'tax_rate_shipping' => $rate > 0 ? 1 : 0,
                    'tax_rate_order'    => (int) ($rate * 10),
                    'tax_rate_class'    => $rate === 0.0 ? 'zero-rate' : '',
                ],
                ['%s', '%s', '%s', '%s', '%d', '%d', '%d', '%d', '%s']
            );
            $new_id = (int) $wpdb->insert_id;
            $existing_by_rate[$rate][] = [
                'tax_rate_id'   => $new_id,
                'tax_rate'      => $rate,
                'tax_rate_name' => $name,
            ];
            $created++;
        }

        if ($created > 0) {
            WC_Cache_Helper::invalidate_cache_group('taxes');
            delete_transient('wc_tax_rates');
        }

        // Restituisce solo le aliquote richieste.
        $result = [];
        foreach ($rates as $rate) {
            $rate = (float) $rate;
            foreach ($existing_by_rate[$rate] ?? [] as $row) {
                $result[] = $row;
            }
        }
        usort($result, fn($a, $b) => (float) $a['tax_rate'] <=> (float) $b['tax_rate']);
        return $result;
    }

    private static function default_rate_name(float $rate): string
    {
        return match ($rate) {
            0.0  => __('Esente / Non imponibile', 'pazienza-for-woocommerce'),
            4.0  => __('IVA ridotta 4%', 'pazienza-for-woocommerce'),
            5.0  => __('IVA ridotta 5%', 'pazienza-for-woocommerce'),
            10.0 => __('IVA ridotta 10%', 'pazienza-for-woocommerce'),
            22.0 => __('IVA ordinaria 22%', 'pazienza-for-woocommerce'),
            /* translators: %s: VAT rate percentage */
        default => sprintf(__('IVA %s%%', 'pazienza-for-woocommerce'), rtrim(rtrim(number_format($rate, 2), '0'), '.')),
        };
    }
}
