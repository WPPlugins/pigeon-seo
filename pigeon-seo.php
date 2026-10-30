<?php
/**
 * Plugin Name: Pigeon SEO
 * Description: SEO plugin. Edit meta titles, descriptions, image alt text, and keywords in bulk. Includes sitemap, robots.txt, 404 monitor, and schema output.
 * Version: 1.5.24
 * Requires at least: 5.9
 * Requires PHP: 7.4
 * Author: Clickwebstudio Technologies Inc.
 * Author URI: https://clickwebstudio.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: pigeon-seo
 */

if (!defined('ABSPATH')) exit;

// ── Conflict guard ────────────────────────────────────────────────────────────
// If Premium is already active OR is being activated right now, skip loading
// the Free plugin entirely to prevent fatal "Cannot redeclare" errors.
// Premium's admin_init hook will formally deactivate Free afterwards.
$seopigeon_activating_premium = (
    isset($_GET['action'], $_GET['plugin']) && // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    sanitize_text_field(wp_unslash($_GET['action'])) === 'activate' && // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    strpos(urldecode(sanitize_text_field(wp_unslash($_GET['plugin']))), 'seopigeon-premium') !== false // phpcs:ignore WordPress.Security.NonceVerification.Recommended
);
/*
 * WP-CLI has no $_GET, so the check above cannot see an activation there, and
 * this file loads before the one that would define SEOPIGEON_PREMIUM. The
 * command line carries the same intent.
 *
 * This matters more here than for the plugins that carry their core as a copy:
 * Premium requires files that exist only in its own directory, so if this file
 * defines SEOPIGEON_PLUGIN_DIR first, Premium fatals and WordPress refuses the
 * activation outright.
 *
 * `wp plugin install <url> --activate` is not covered and cannot be — Premium's
 * directory does not exist yet when this file loads. Premium's own guard is
 * what catches that one.
 */
$seopigeon_cli_activating_premium = false;

if (defined('WP_CLI') && WP_CLI && !empty($GLOBALS['argv']) && is_array($GLOBALS['argv'])) {
    $seopigeon_argv = array_map('strval', $GLOBALS['argv']);

    $seopigeon_cli_activating_premium = in_array('activate', $seopigeon_argv, true) && (
        // --all sweeps Premium up with everything else.
        in_array('--all', $seopigeon_argv, true) ||
        (bool) preg_grep('#(^|/)seopigeon-premium(/|\.php|$)#', $seopigeon_argv)
    );

    unset($seopigeon_argv);
}

if (
    $seopigeon_activating_premium ||
    $seopigeon_cli_activating_premium ||
    defined('SEOPIGEON_PREMIUM') ||
    file_exists(WP_PLUGIN_DIR . '/seopigeon-premium/seopigeon.php') &&
    in_array('seopigeon-premium/seopigeon.php', (array) get_option('active_plugins', []), true)
) {
    return;
}
unset($seopigeon_activating_premium, $seopigeon_cli_activating_premium);
// ─────────────────────────────────────────────────────────────────────────────

// Deactivate free version if Premium is also active
add_action('admin_init', function() {
    if (!function_exists('is_plugin_active')) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }
    if (is_plugin_active('seopigeon-premium/seopigeon.php')) {
        deactivate_plugins('pigeon-seo/pigeon-seo.php');
        add_action('admin_notices', function() {
            echo '<div class="notice notice-warning"><p>Pigeon SEO Free was deactivated because Pigeon SEO Premium is active.</p></div>';
        });
    }
}, 5);

define('SEOPIGEON_VERSION', '1.5.24');
define('SEOPIGEON_PREMIUM', false);
define('SEOPIGEON_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('SEOPIGEON_PLUGIN_URL', plugin_dir_url(__FILE__));
define('SEOPIGEON_PLUGIN_FILE', __FILE__);

// Core
require_once SEOPIGEON_PLUGIN_DIR . 'inc/class-settings.php';
require_once SEOPIGEON_PLUGIN_DIR . 'meta-box.php';

// Utils (must load before redirects)
require_once SEOPIGEON_PLUGIN_DIR . 'inc/utils.php';
// Answers whether AI generation is available, which the meta box asks in
// order to explain the Premium buttons it renders.
require_once SEOPIGEON_PLUGIN_DIR . 'inc/ai_gate.php';


add_action('plugins_loaded', function() {
    // Initialize Taxonomy Meta (singleton)
    if (class_exists('SEOPigeon_Taxonomy_Meta')) {
        SEOPigeon_Taxonomy_Meta::get_instance();
    }
});

register_activation_hook(__FILE__, 'seopigeon_activate_free');
/*
 * Conditional on purpose. PHP declares an unconditional top-level function when the file is compiled,
 * before the guard at the top can return, so with this plugin and Premium both active the copy of this
 * file that an unlicensed Premium loads from free-mode/ declared it a second time and fataled.
 */
if (!function_exists('seopigeon_activate_free')) {
    function seopigeon_activate_free() {
        seopigeon_create_404_table();
        flush_rewrite_rules();
    }
}

// CORS: ensure X-WP-Nonce is allowed for seopigeon REST API
add_filter('rest_allowed_cors_headers', function($headers) {
    if (!in_array('X-WP-Nonce', $headers, true)) {
        $headers[] = 'X-WP-Nonce';
    }
    return $headers;
});

// Admin & Meta Boxes
require_once SEOPIGEON_PLUGIN_DIR . 'inc/admin-pages.php';
require_once SEOPIGEON_PLUGIN_DIR . 'inc/meta-boxes.php';
require_once SEOPIGEON_PLUGIN_DIR . 'includes/class-taxonomy-meta.php';

// AJAX & Admin Assets
require_once SEOPIGEON_PLUGIN_DIR . 'inc/ajax_handlers.php';
require_once SEOPIGEON_PLUGIN_DIR . 'inc/admin_bar_menu.php';
require_once SEOPIGEON_PLUGIN_DIR . 'inc/wp_head_meta_generator.php';
require_once SEOPIGEON_PLUGIN_DIR . 'includes/class-robots-txt-handler.php';
require_once SEOPIGEON_PLUGIN_DIR . 'inc/admin_footer_bulk.php';

// REST API
require_once SEOPIGEON_PLUGIN_DIR . 'inc/rest_api_init.php';
require_once SEOPIGEON_PLUGIN_DIR . 'inc/second_rest_api_init.php';
require_once SEOPIGEON_PLUGIN_DIR . 'inc/rest_get_settings_ai_enhanced.php';
require_once SEOPIGEON_PLUGIN_DIR . 'inc/site-representation-api.php';

// Frontend & Schema
require_once SEOPIGEON_PLUGIN_DIR . 'inc/init_sitemap_save_post.php';
require_once SEOPIGEON_PLUGIN_DIR . 'inc/indexnow.php';
require_once SEOPIGEON_PLUGIN_DIR . 'inc/wp_head_schema.php';

// Media
require_once SEOPIGEON_PLUGIN_DIR . 'inc/media_columns_bulk_actions.php';
require_once SEOPIGEON_PLUGIN_DIR . 'inc/meta_description_columns.php';
require_once SEOPIGEON_PLUGIN_DIR . 'inc/seo_score_columns.php';
require_once SEOPIGEON_PLUGIN_DIR . 'inc/image-optimizer.php';
// Free's daily limit on it; Premium has the same engine and none of this.
require_once SEOPIGEON_PLUGIN_DIR . 'inc/image-optimizer-limit.php';

// 404 (no Redirects in Free — handled by upgrade prompt in admin-pages.php)
require_once SEOPIGEON_PLUGIN_DIR . 'inc/404_table_template_redirect.php';

