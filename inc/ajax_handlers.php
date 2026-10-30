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
    // seopigeon-redirects and seopigeon-image-optimizer are the same app at other routes, so they load the same bundle.
    // The locked Premium screens are the same app too, at routes of their own.
    $app_pages = array_merge(['seopigeon-free', 'seopigeon-redirects', 'seopigeon-image-optimizer'], array_keys(seopigeon_locked_screens()));
    $is_app_screen = false;
    foreach ($app_pages as $app_page) {
        if (strpos($hook, $app_page) !== false || strpos($screen->id, $app_page) !== false) {
            $is_app_screen = true;
            break;
        }
    }

    if ($is_app_screen) {
        $build_dir = SEOPIGEON_PLUGIN_DIR . 'react/build/';
        $build_url = SEOPIGEON_PLUGIN_URL . 'react/build/';
        
        // Find the JS file in build/assets/
        /*
         * Newest wins, not last-in-the-directory. scandir returns names in
         * alphabetical order, so a leftover bundle from an earlier build could
         * sort after the current one and be the file served — which is exactly
         * what happened on a test install that had not been cleaned: the app
         * rendered a route that no longer existed in the bundle it loaded.
         */
        $js_file  = '';
        $css_file = '';
        $js_time  = 0;
        $css_time = 0;

        if (is_dir($build_dir . 'assets/')) {
            foreach ((array) scandir($build_dir . 'assets/') as $file) {
                $path = $build_dir . 'assets/' . $file;

                if (substr($file, -3) === '.js' && substr($file, -7) !== '.js.map') {
                    $time = (int) filemtime($path);
                    if ($time >= $js_time) {
                        $js_time = $time;
                        $js_file = $file;
                    }
                }

                if (substr($file, -4) === '.css' && substr($file, -8) !== '.css.map') {
                    $time = (int) filemtime($path);
                    if ($time >= $css_time) {
                        $css_time = $time;
                        $css_file = $file;
                    }
                }
            }
        }
        
        /*
         * The shell stylesheet and the fonts, enqueued here rather than from
         * templates/react-admin.php: that file is included while the page is
         * being rendered, so anything it hooks to admin_enqueue_scripts runs
         * after the hook has fired and never reaches the page. This callback is
         * registered when the plugin loads, which is why the bundle below has
         * always arrived.
         */
        wp_enqueue_style(
            'seopigeon-fonts',
            SEOPIGEON_PLUGIN_URL . 'assets/css/fonts.css',
            [],
            SEOPIGEON_VERSION
        );

        wp_enqueue_style(
            'seopigeon-admin-shell',
            SEOPIGEON_PLUGIN_URL . 'assets/css/admin-shell.css',
            ['seopigeon-fonts'],
            SEOPIGEON_VERSION
        );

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
                'ajaxUrl' => admin_url('admin-ajax.php'),
                // The Image Optimizer's single-image convert is an admin-ajax call with its own nonce.
                'ajaxNonce' => wp_create_nonce('seopigeon_nonce'),
                'pluginUrl' => SEOPIGEON_PLUGIN_URL,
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

