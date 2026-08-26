<?php
/**
 * Pigeon SEO — 404 log.
 *
 * What this used to do, on every 404, on every site running the plugin: write
 * the requested URL, the referer, the visitor's full user-agent string and an
 * HMAC of their IP address into a table. Nothing read any of it — the class that
 * would display it has never been loaded — and the readme told people the plugin
 * "does not collect or transmit any visitor data".
 *
 * A hashed IP is not anonymous. The same visitor hashes to the same value every
 * time, so it identifies them across requests; with a user-agent beside it, it
 * identifies them fairly precisely. Under the GDPR that is personal data, and it
 * was being kept indefinitely, with no way to see it, export it or delete it.
 *
 * So this now records what a 404 report actually needs — which URL was missed,
 * how often, and when — and nothing about who asked for it. Logging is off until
 * someone turns it on, old rows are dropped after a month, and the personal
 * columns from previous versions are emptied on upgrade.
 */

if (!defined('ABSPATH')) exit;

const SEOPIGEON_404_RETENTION_DAYS = 30;

function seopigeon_404_table_name() {
    global $wpdb;

    return $wpdb->prefix . 'seopigeon_404_log';
}

/**
 * Is 404 logging switched on? Off unless the site owner says otherwise.
 */
function seopigeon_404_logging_enabled() {
    return (bool) get_option('seopigeon_404_logging', false);
}

function seopigeon_create_404_table() {
    global $wpdb;

    $table_name = seopigeon_404_table_name();
    $charset_collate = $wpdb->get_charset_collate();

    /*
     * No referrer, user_agent or ip_address column. A hit counter instead: the
     * old code wrote a fresh row per URL per hour, so "how often" was only ever
     * answerable by counting rows.
     */
    /*
     * Plain CREATE TABLE, not CREATE TABLE IF NOT EXISTS: dbDelta reads the table
     * name with /CREATE TABLE ([^ ]*)/ and would take "IF" for the name, so it
     * would never see an existing table and never add the columns below to it.
     * It is already a create-or-alter; the guard was doing nothing but harm.
     */
    $sql = "CREATE TABLE {$table_name} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        url varchar(500) NOT NULL,
        hits bigint(20) unsigned NOT NULL DEFAULT 1,
        fixed tinyint(1) DEFAULT 0,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        last_seen_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY url (url(191)),
        KEY created_at (created_at),
        KEY fixed (fixed)
    ) {$charset_collate};";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}
add_action('plugins_loaded', 'seopigeon_create_404_table');

/**
 * Empty the personal columns left by earlier versions.
 *
 * dbDelta will not drop a column, and dropping them outright on someone else's
 * database is not this plugin's call — but leaving referers, user-agents and IP
 * hashes sitting there is not either. They are blanked once, and the marker
 * stops it running again.
 */
function seopigeon_404_purge_legacy_personal_data() {
    if (get_option('seopigeon_404_personal_data_purged')) {
        return;
    }

    global $wpdb;

    $table = seopigeon_404_table_name();
    $safe_table = '`' . esc_sql($table) . '`';

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
    $exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table));

    if ($exists) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        $columns = $wpdb->get_col("SHOW COLUMNS FROM {$safe_table}"); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

        foreach (['referrer', 'user_agent', 'ip_address'] as $column) {
            if (in_array($column, (array) $columns, true)) {
                $safe_column = '`' . esc_sql($column) . '`';
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                $wpdb->query("UPDATE {$safe_table} SET {$safe_column} = NULL");
            }
        }

        /*
         * The pruner measures against last_seen_at, which the ALTER above just
         * filled with today's date — that would hand every row left over from
         * the old code another 30 days. This runs once, before anything new can
         * be logged, so every row present is an old one: date them by when they
         * were actually recorded and let the next prune take the stale ones.
         */
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $wpdb->query("UPDATE {$safe_table} SET last_seen_at = created_at WHERE created_at IS NOT NULL");
    }

    update_option('seopigeon_404_personal_data_purged', 1, false);
}
add_action('plugins_loaded', 'seopigeon_404_purge_legacy_personal_data', 11);

/**
 * Drop rows older than the retention window. A 404 from two months ago is not
 * a to-do item, it is a record of someone's browsing.
 */
function seopigeon_404_prune() {
    global $wpdb;

    $safe_table = '`' . esc_sql(seopigeon_404_table_name()) . '`';

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
    $wpdb->query($wpdb->prepare(
        "DELETE FROM {$safe_table} WHERE last_seen_at < DATE_SUB(NOW(), INTERVAL %d DAY)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        SEOPIGEON_404_RETENTION_DAYS
    ));
}
add_action('seopigeon_404_prune_event', 'seopigeon_404_prune');

add_action('init', function () {
    if (!wp_next_scheduled('seopigeon_404_prune_event')) {
        wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', 'seopigeon_404_prune_event');
    }
});

// Log 404s — the URL and how often, nothing about the visitor.
add_action('template_redirect', function () {
    if (!is_404() || !seopigeon_404_logging_enabled()) {
        return;
    }

    global $wpdb;

    $table = seopigeon_404_table_name();
    $safe_table = '`' . esc_sql($table) . '`';

    $path = isset($_SERVER['REQUEST_URI']) ? esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
    $url = home_url($path);

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
    $existing = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM {$safe_table} WHERE url = %s LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $url
    ));

    if ($existing) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->query($wpdb->prepare(
            "UPDATE {$safe_table} SET hits = hits + 1, last_seen_at = %s WHERE id = %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            current_time('mysql'),
            $existing
        ));

        return;
    }

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
    $wpdb->insert($table, [
        'url' => sanitize_text_field($url),
        'hits' => 1,
        'fixed' => 0,
        'created_at' => current_time('mysql'),
        'last_seen_at' => current_time('mysql'),
    ]);
});
