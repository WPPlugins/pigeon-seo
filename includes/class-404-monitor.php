<?php
/**
 * 404 Monitor REST API
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action('rest_api_init', 'seopigeon_404_monitor_register_routes');

function seopigeon_404_monitor_register_routes() {
    register_rest_route('seopigeon/v1', '/404-monitor', [
        'methods' => 'GET',
        'callback' => 'seopigeon_rest_get_404_logs',
        'permission_callback' => function() {
            // Reading the log is the same site-wide business as fixing entries
            // in it, and the screen that shows it is an options screen: the
            // list carries every requested URL, referrer and IP on the site.
            return current_user_can('manage_options');
        },
        'args' => [
            'filter' => [
                'type' => 'string',
                'default' => 'today',
                'sanitize_callback' => 'sanitize_text_field'
            ],
            'page' => [
                'type' => 'integer',
                'default' => 1
            ],
            'per_page' => [
                'type' => 'integer',
                'default' => 25
            ]
        ]
    ]);
    
    register_rest_route('seopigeon/v1', '/404-monitor/fix', [
        'methods' => 'POST',
        'callback' => 'seopigeon_rest_fix_404',
        'permission_callback' => function() {
            // The 404 log is site-wide plumbing, not post content: an author who
            // may edit their own posts has no business rewriting it.
            return current_user_can('manage_options');
        },
        'args' => [
            'id' => [
                'type' => 'integer',
                'required' => true
            ]
        ]
    ]);
}

function seopigeon_rest_get_404_logs($request) {
    global $wpdb;
    
    $filter = $request->get_param('filter');
    $page = $request->get_param('page');
    $per_page = $request->get_param('per_page');
    
    $table_name = $wpdb->prefix . 'seopigeon_404_log';
    
    // Check if table exists
    $safe_table = '`' . esc_sql($table_name) . '`';
    if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table_name)) != $table_name) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        // Return empty data with stats
        return [
            'logs' => [],
            'total' => 0,
            'stats' => [
                'errors_today' => 0,
                'errors_week' => 0,
                'unique_urls' => 0,
                'top_referrer' => 'None'
            ],
            'pages' => 0
        ];
    }
    
    // Date filter
    $date_where = '';
    switch ($filter) {
        case 'today':
            $date_where = "WHERE created_at >= CURDATE()";
            break;
        case 'week':
            $date_where = "WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
            break;
        case 'month':
            $date_where = "WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
            break;
    }
    
    // Get total count — $safe_table is esc_sql'd above; $date_where is built from a switch with no user input
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $total = $wpdb->get_var("SELECT COUNT(*) FROM {$safe_table} {$date_where}"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter

    // Get logs
    $offset = ($page - 1) * $per_page;
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $logs = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter
        $wpdb->prepare(
            "SELECT * FROM {$safe_table} {$date_where} ORDER BY created_at DESC LIMIT %d OFFSET %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $per_page,
            $offset
        ),
        ARRAY_A
    );

    // Calculate stats
    $stats = [
        'errors_today'  => $wpdb->get_var("SELECT COUNT(*) FROM {$safe_table} WHERE created_at >= CURDATE()"), // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter
        'errors_week'   => $wpdb->get_var("SELECT COUNT(*) FROM {$safe_table} WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)"), // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter
        'unique_urls'   => $wpdb->get_var("SELECT COUNT(DISTINCT url) FROM {$safe_table} WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)"), // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter
        'top_referrer'  => $wpdb->get_var("SELECT referrer FROM {$safe_table} WHERE referrer != '' GROUP BY referrer ORDER BY COUNT(*) DESC LIMIT 1") ?: 'None', // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter
    ];
    
    return [
        'logs' => $logs,
        'total' => intval($total),
        'stats' => $stats,
        'pages' => ceil($total / $per_page)
    ];
}

function seopigeon_rest_fix_404($request) {
    global $wpdb;
    
    $id = $request->get_param('id');
    $table_name = $wpdb->prefix . 'seopigeon_404_log';
    
    $result = $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        $table_name,
        ['fixed' => 1],
        ['id' => $id],
        ['%d'],
        ['%d']
    );
    
    if ($result === false) {
        return new WP_Error('update_failed', 'Failed to mark as fixed', ['status' => 500]);
    }
    
    return ['success' => true, 'message' => 'Marked as fixed'];
}
