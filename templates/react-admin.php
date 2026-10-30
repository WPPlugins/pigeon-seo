<?php
/**
 * Pigeon SEO - React Admin Template
 */
if (!defined('ABSPATH')) exit;

// Enqueue WordPress media library for logo upload
wp_enqueue_media();


// Add React styles and scripts
add_action('admin_enqueue_scripts', function() {
    $build_url = SEOPIGEON_PLUGIN_URL . 'react/build/assets/';
    $js_file   = '';
    $css_file  = '';

    $build_dir = SEOPIGEON_PLUGIN_DIR . 'react/build/assets/';
    if (is_dir($build_dir)) {
        $files = scandir($build_dir);
        foreach ($files as $file) {
            if (strpos($file, '.js') !== false && strpos($file, '.map') === false) {
                $js_file = $file;
            }
            if (strpos($file, '.css') !== false) {
                $css_file = $file;
            }
        }
    }

    // React CSS (dynamic build filename)
    if ($css_file) {
        wp_enqueue_style(
            'seopigeon-react',
            $build_url . $css_file,
            [],
            SEOPIGEON_VERSION
        );
    }

    // Data for React app
    $sp_data = [
        'restUrl'   => rest_url('seopigeon/v1/'),
        'nonce'     => wp_create_nonce('wp_rest'),
        'ajaxUrl'   => admin_url('admin-ajax.php'),
        // The Image Optimizer's single-image convert is an admin-ajax call with its own nonce.
        'ajaxNonce' => wp_create_nonce('seopigeon_nonce'),
        'userId'    => (int) get_current_user_id(),
        'pluginUrl' => SEOPIGEON_PLUGIN_URL,
    ];

    // React JS (dynamic build filename — type=module, no WP handle dependency)
    if ($js_file) {
        wp_enqueue_script(
            'seopigeon-react',
            $build_url . $js_file,
            [],
            SEOPIGEON_VERSION,
            true
        );
        wp_add_inline_script('seopigeon-react', 'window.seopigeonData = ' . wp_json_encode($sp_data) . ';', 'before');
    } else {
        // Fallback: attach data to jquery if React JS not found yet
        wp_enqueue_script('jquery');
        wp_add_inline_script('jquery', 'window.seopigeonData = ' . wp_json_encode($sp_data) . ';');
    }
}, 100);
?>
<div id="seopigeon-root"></div>
