<?php
/**
 * Pigeon SEO - ajax handlers
 */
if (!defined('ABSPATH')) exit;


add_action('wp_ajax_seopigeon_get_settings', function() {
    check_ajax_referer('seopigeon_nonce', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => 'Permission denied']);
    }
    
    $settings = SEOPigeon_Settings::get_settings();
    
    // Add post types
    $pts = get_post_types(['public' => true], 'objects');
    $settings['availablePostTypes'] = [];
    foreach ($pts as $pt) {
        if (!in_array($pt->name, ['attachment', 'revision', 'nav_menu_item'])) {
            $settings['availablePostTypes'][] = [
                'name' => $pt->name,
                'label' => $pt->label
            ];
        }
    }
    
    wp_send_json_success($settings);
});

add_action('wp_ajax_seopigeon_save_settings', function() {
    check_ajax_referer('seopigeon_nonce', 'nonce');

    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => 'Permission denied']);
    }

    $settings = [
        'enableSitemap' => (sanitize_text_field(wp_unslash($_POST['enableSitemap'] ?? 'true'))) === 'true',
        'enableTitleGeneration' => (sanitize_text_field(wp_unslash($_POST['enableTitleGeneration'] ?? 'true'))) === 'true',
        'enableMetaGeneration' => (sanitize_text_field(wp_unslash($_POST['enableMetaGeneration'] ?? 'true'))) === 'true',
        'enableAltTextGeneration' => (sanitize_text_field(wp_unslash($_POST['enableAltTextGeneration'] ?? 'false'))) === 'true',
        'titleSeparator' => sanitize_text_field(wp_unslash($_POST['titleSeparator'] ?? '|')),
    ];

    SEOPigeon_Settings::save_settings($settings);
    wp_send_json_success('Saved');
});

add_action('wp_ajax_seopigeon_get_post_types', function() {
    check_ajax_referer('seopigeon_nonce', 'nonce');
    
    $pts = get_post_types(['public' => true], 'objects');
    $result = [];
    foreach ($pts as $pt) {
        if (!in_array($pt->name, ['attachment', 'revision', 'nav_menu_item', 'custom_css', 'customize_changeset'])) {
            $result[] = [
                'name' => $pt->name,
                'label' => $pt->label,
                'count' => wp_count_posts($pt->name)->publish
            ];
        }
    }
    wp_send_json_success($result);
});



// Inject AJAX object using wp_add_inline_script to avoid inline <script> violation
add_action('admin_enqueue_scripts', function() {
    $screen = get_current_screen();
    if (!$screen) return;

    $is_seopigeon = strpos($screen->id, 'seopigeon-free') !== false;
    $is_media = $screen->id === 'upload' || $screen->base === 'upload' || $screen->id === 'attachment';

    if (!$is_seopigeon && !$is_media) return;

    // Ensure jQuery is loaded so we can attach inline script to it
    wp_enqueue_script('jquery');
    wp_add_inline_script('jquery', 'if (!window.seopigeon_ajax) { window.seopigeon_ajax = { ajax_url: ' . wp_json_encode(admin_url('admin-ajax.php')) . ', nonce: ' . wp_json_encode(wp_create_nonce('seopigeon_nonce')) . ' }; }');
});

// Enqueue media alt text script on media pages
add_action('admin_enqueue_scripts', function($hook) {
    $screen = get_current_screen();
    if (!$screen) return;
    
    // Load React app on Pigeon SEO pages
    if (strpos($hook, 'seopigeon-free') !== false || ($screen && strpos($screen->id, 'seopigeon-free') !== false)) {
        $build_dir = SEOPIGEON_PLUGIN_DIR . 'react/build/';
        $build_url = SEOPIGEON_PLUGIN_URL . 'react/build/';
        
        // Find the JS file in build/assets/
        $js_file = '';
        $css_file = '';
        if (is_dir($build_dir . 'assets/')) {
            $files = scandir($build_dir . 'assets/');
            foreach ($files as $file) {
                if (strpos($file, '.js') !== false && strpos($file, '.map') === false) {
                    $js_file = $file;
                }
                if (strpos($file, '.css') !== false) {
                    $css_file = $file;
                }
            }
        }
        
        if ($js_file) {
            wp_enqueue_script(
                'seopigeon-react',
                $build_url . 'assets/' . $js_file,
                [],
                SEOPIGEON_VERSION,
                true
            );
            
            // Add type="module" to script tag
            add_filter('script_loader_tag', function($tag, $handle) {
                if ($handle === 'seopigeon-react') {
                    return str_replace('<script', '<script type="module"', $tag);
                }
                return $tag;
            }, 10, 2);
            
            wp_localize_script('seopigeon-react', 'seopigeonData', [
                'restUrl' => rest_url('seopigeon/v1/'),
                'nonce' => wp_create_nonce('wp_rest'),
                'ajaxUrl' => admin_url('admin-ajax.php')
            ]);
        }
        
        if ($css_file) {
            wp_enqueue_style(
                'seopigeon-react-css',
                $build_url . 'assets/' . $css_file,
                [],
                SEOPIGEON_VERSION
            );
        }
    }
    
    // Load on media library and attachment edit pages (post.php?post=X&action=edit for attachments)
    global $post;
    $is_media = $hook === 'upload.php' || $screen->base === 'upload';
    $is_attachment_edit = ($hook === 'post.php' && $post && $post->post_type === 'attachment');
    /* Generate with AI button styles (Figma) - post edit, media, attachment, Pigeon SEO pages */
    $is_post_edit = in_array($hook, ['post.php', 'post-new.php'], true);
    $is_seopigeon_page = strpos($hook, 'seopigeon-free') !== false || strpos($screen->id, 'seopigeon-free') !== false;
    if ($is_media || $screen->id === 'attachment' || $is_attachment_edit || $is_post_edit || $is_seopigeon_page) {
        wp_enqueue_style(
            'seopigeon-ai-button',
            SEOPIGEON_PLUGIN_URL . 'assets/seopigeon-ai-button.css',
            [],
            SEOPIGEON_VERSION . '.2'
        );
    }
});

// Internal linking: Block Editor only (avoids white screen from early script load)
add_action('enqueue_block_editor_assets', function() {
    $screen = get_current_screen();
    if (!$screen || !in_array($screen->id, ['post', 'page'], true)) {
        return;
    }
    
    wp_enqueue_script(
        'seopigeon-internal-linking',
        SEOPIGEON_PLUGIN_URL . 'assets/internal-linking.js',
        ['wp-edit-post', 'wp-block-editor', 'wp-plugins', 'wp-data', 'wp-api-fetch', 'jquery'],
        SEOPIGEON_VERSION,
        true
    );
    
    wp_localize_script('seopigeon-internal-linking', 'seopigeon_ajax', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('seopigeon_nonce')
    ]);
}, 20);

