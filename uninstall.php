<?php
/**
 * Uninstall.
 *
 * Runs when the plugin is deleted, not when it is deactivated.
 *
 * Two kinds of thing are stored here and they are not treated the same.
 *
 * Settings, state and logs are the plugin's own: its options, its transients,
 * its scheduled jobs and its 404 log. Those go, always. A site that deliberately
 * deleted the plugin should not find its switches waiting to come back on if it
 * is ever reinstalled, and the 404 log has no reason to outlive the code that
 * wrote it.
 *
 * The titles, descriptions, keywords and robots choices saved against posts and
 * terms are not the plugin's — they are work somebody typed, often hundreds of
 * entries of it, and deleting a plugin is an easy thing to do by accident.
 * They are left alone unless the site asks for them to go by defining
 * SEOPIGEON_REMOVE_ALL_DATA as true in wp-config.php.
 *
 * @package SEOPigeon
 */

defined('WP_UNINSTALL_PLUGIN') || exit;

/**
 * Remove everything this plugin stored on the current site.
 */
function seopigeon_uninstall_site() {
    global $wpdb;

    $remove_content = defined('SEOPIGEON_REMOVE_ALL_DATA') && SEOPIGEON_REMOVE_ALL_DATA;

    /*
     * Options are matched by prefix rather than listed one by one: several are
     * named after the thing they configure (seopigeon_post_type_page,
     * seopigeon_indexnow_*), so a hand-written list goes stale the first time
     * somebody registers a new post type.
     */
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
    $options = $wpdb->get_col(
        $wpdb->prepare(
            "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $wpdb->esc_like('seopigeon_') . '%'
        )
    );

    foreach ((array) $options as $option) {
        delete_option($option);
    }

    // Transients live in the options table too, each with a companion timeout row.
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
    $transients = $wpdb->get_col(
        $wpdb->prepare(
            "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $wpdb->esc_like('_transient_seopigeon_') . '%',
            $wpdb->esc_like('_site_transient_seopigeon_') . '%'
        )
    );

    foreach ((array) $transients as $transient) {
        delete_option($transient);
        delete_option(str_replace('_transient_', '_transient_timeout_', (string) $transient));
    }

    wp_clear_scheduled_hook('seopigeon_404_prune_event');

    // The 404 log is a record of requests, kept to be acted on. Deleting the
    // plugin ends the reason to hold it.
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}seopigeon_404_log");

    if (!$remove_content) {
        return;
    }

    /*
     * Only past this point, and only on an explicit SEOPIGEON_REMOVE_ALL_DATA.
     *
     * Direct queries rather than delete_metadata(): that takes one exact key,
     * and the keys here are a family (_seopigeon_title, _seopigeon_description,
     * _seopigeon_og_image and a couple of dozen more) that grows with features.
     */
    $like = $wpdb->esc_like('_seopigeon_') . '%';

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
    $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $like)); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
    $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->termmeta} WHERE meta_key LIKE %s OR meta_key = %s", $like, 'seopigeon_meta')); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

    delete_metadata('user', 0, 'seopigeon_twitter', '', true);
}

if (is_multisite()) {
    /*
     * Options and tables are per-site, and uninstall.php runs once for the
     * network — without this loop every site but the current one keeps its rows.
     */
    foreach (get_sites(['fields' => 'ids', 'number' => 0]) as $seopigeon_site_id) {
        switch_to_blog((int) $seopigeon_site_id);
        seopigeon_uninstall_site();
        restore_current_blog();
    }
} else {
    seopigeon_uninstall_site();
}
