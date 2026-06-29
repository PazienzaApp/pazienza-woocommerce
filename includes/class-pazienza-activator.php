<?php
defined('ABSPATH') || exit;

/**
 * Gestisce attivazione e disattivazione del plugin.
 * All'attivazione: se l'installazione non è ancora connessa a Pazienza,
 * avvia il flusso di registrazione (InstallationToken → client_id/secret).
 */
class Pazienza_WC_Activator
{
    public static function activate(): void
    {
        // Versione minima WooCommerce
        if (!class_exists('WooCommerce')) {
            deactivate_plugins(plugin_basename(PAZIENZA_WC_PLUGIN_DIR . 'pazienza-for-woocommerce.php'));
            wp_die(
                esc_html__(
                    'Pazienza per WooCommerce richiede WooCommerce attivo.',
                    'pazienza-for-woocommerce'
                )
            );
        }

        // Crea le tabelle di supporto (log di sync, coda eventi, ecc.)
        self::create_tables();

        // Schedula il cron di sincronizzazione se non già presente
        if (!wp_next_scheduled('pazienza_wc_sync_cron')) {
            wp_schedule_event(time(), 'hourly', 'pazienza_wc_sync_cron');
        }

        flush_rewrite_rules();
    }

    public static function deactivate(): void
    {
        wp_clear_scheduled_hook('pazienza_wc_sync_cron');
        flush_rewrite_rules();
    }

    public static function create_tables(): void
    {
        global $wpdb;
        $charset = $wpdb->get_charset_collate();

        $tables = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}pazienza_sync_log (
            id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            entity_type VARCHAR(64)     NOT NULL,
            entity_id   VARCHAR(128)    NOT NULL,
            direction   ENUM('push','pull') NOT NULL,
            status      ENUM('ok','error') NOT NULL,
            message     TEXT,
            synced_at   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY entity (entity_type, entity_id)
        ) $charset;

        CREATE TABLE IF NOT EXISTS {$wpdb->prefix}pazienza_tax_natura (
            id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            wc_tax_rate_id    BIGINT UNSIGNED NOT NULL,
            natura_code       VARCHAR(8)      NOT NULL DEFAULT '',
            used_for_shipping TINYINT(1)      NOT NULL DEFAULT 0,
            blog_id           BIGINT UNSIGNED NOT NULL DEFAULT 1,
            PRIMARY KEY (id),
            UNIQUE KEY wc_rate_blog (wc_tax_rate_id, blog_id)
        ) $charset;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($tables);

        update_option('pazienza_wc_db_version', '1.1');
    }
}
