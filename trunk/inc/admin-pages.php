<?php
/**
 * Pigeon SEO Free - Admin Pages
 * Admin menu and render functions. Redirects are gated behind an upgrade prompt.
 */

if (!defined('ABSPATH')) exit;

// Main Menu
add_action('admin_menu', function() {
    add_menu_page('Pigeon SEO', 'Pigeon SEO', 'manage_options', 'seopigeon-free', 'seopigeon_render_react', 'dashicons-chart-line', 100);
    add_submenu_page('seopigeon-free', 'Dashboard', 'Dashboard', 'manage_options', 'seopigeon-free', 'seopigeon_render_react');
    add_submenu_page('seopigeon-free', 'Import from Yoast', 'Import from Yoast', 'manage_options', 'seopigeon-import-yoast', 'seopigeon_render_import_yoast');
});

function seopigeon_render_audit() {
    include SEOPIGEON_PLUGIN_DIR . 'audit.php';
}

function seopigeon_render_react() {
    $build_dir = SEOPIGEON_PLUGIN_DIR . 'react/build/';
    $has_build_files = false;
    if (is_dir($build_dir . 'assets/')) {
        $files = scandir($build_dir . 'assets/');
        foreach ($files as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) === 'js') {
                $has_build_files = true;
                break;
            }
        }
    }
    if ($has_build_files) {
        include SEOPIGEON_PLUGIN_DIR . 'templates/react-admin.php';
    } else {
        include SEOPIGEON_PLUGIN_DIR . 'templates/dashboard.php';
    }
}

function seopigeon_render_404() {
    ?>
    <div class="wrap">
        <h1><span class="dashicons dashicons-warning"></span> 404 Monitor</h1>
        <div class="notice notice-info">
            <p><strong>Feature Coming Soon</strong></p>
            <p>404 monitoring requires database setup. Please check back later.</p>
        </div>
    </div>
    <?php
}


function seopigeon_render_import_yoast() {
    include SEOPIGEON_PLUGIN_DIR . 'templates/import-yoast.php';
}

function seopigeon_render_robots_txt() {
    include SEOPIGEON_PLUGIN_DIR . 'templates/robots-txt.php';
}


