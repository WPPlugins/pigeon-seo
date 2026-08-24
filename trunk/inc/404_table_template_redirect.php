<?php
/**
 * Pigeon SEO - 404 table template redirect
 */
if (!defined('ABSPATH')) exit;


function seopigeon_create_404_table() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'seopigeon_404_log';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE IF NOT EXISTS {$table_name} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        url varchar(500) NOT NULL,
        referrer varchar(500) DEFAULT NULL,
        user_agent varchar(500) DEFAULT NULL,
        ip_address varchar(100) DEFAULT NULL,
        fixed tinyint(1) DEFAULT 0,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY url (url(191)),
        KEY created_at (created_at),
        KEY fixed (fixed)
    ) {$charset_collate};";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}
add_action('plugins_loaded', 'seopigeon_create_404_table');

// Log 404 errors
add_action('template_redirect', function() {
    if (!is_404()) return;

    global $wpdb;
    $table_name = $wpdb->prefix . 'seopigeon_404_log';

    $url = home_url(isset($_SERVER['REQUEST_URI']) ? esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])) : '/'); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
    $referrer = isset($_SERVER['HTTP_REFERER']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_REFERER'])) : '';
    $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '';
    $ip_address = wp_hash(sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'] ?? '')));

    // Check if this exact URL was logged in the last hour (prevent duplicates)
    $safe_table = '`' . esc_sql($table_name) . '`';
    $recent = $wpdb->get_var($wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter
        "SELECT id FROM {$safe_table} WHERE url = %s AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR) LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $url
    ));

    if (!$recent) {
        $wpdb->insert($table_name, [ // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
            'url' => sanitize_text_field($url),
            'referrer' => sanitize_text_field($referrer),
            'user_agent' => sanitize_text_field($user_agent),
            'ip_address' => $ip_address,
            'fixed' => 0,
            'created_at' => current_time('mysql')
        ]);
    }
});
