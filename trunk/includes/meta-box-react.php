<?php
/**
 * Pigeon SEO Meta Box with React
 * Modern React-based meta box for WordPress
 */
if ( ! defined( 'ABSPATH' ) ) exit;

// Get build files
function seopigeon_get_build_files() {
    $build_dir = SEOPIGEON_PLUGIN_DIR . 'react/build/assets/';
    $js_file = '';
    $css_file = '';
    
    if (is_dir($build_dir)) {
        $files = scandir($build_dir);
        foreach ($files as $file) {
            // Match .js files but not .js.map files
            if (substr($file, -3) === '.js' && substr($file, -7) !== '.js.map') {
                $js_file = $file;
            }
            // Match .css files but not .css.map files
            if (substr($file, -4) === '.css' && substr($file, -8) !== '.css.map') {
                $css_file = $file;
            }
        }
    }
    
    return ['js' => $js_file, 'css' => $css_file];
}

// Enqueue scripts on post/page edit (Classic and Block Editor)
add_action('admin_enqueue_scripts', 'seopigeon_enqueue_meta_box_assets');
function seopigeon_enqueue_meta_box_assets($hook) {
    if (!in_array($hook, ['post.php', 'post-new.php'])) {
        return;
    }

    seopigeon_enqueue_meta_box_scripts();
}

// Also enqueue when Block Editor loads (ensures meta box works in Gutenberg)
add_action('enqueue_block_editor_assets', 'seopigeon_enqueue_meta_box_block_editor');
function seopigeon_enqueue_meta_box_block_editor() {
    $screen = get_current_screen();
    $supported = function_exists('seopigeon_get_meta_desc_post_types')
        ? array_values(seopigeon_get_meta_desc_post_types())
        : ['post', 'page', 'product'];
    if (!$screen || !in_array($screen->id, $supported, true)) {
        return;
    }

    global $post;
    // Allow loading for new posts (post_id can be 0)
    if (!$post) {
        return;
    }

    // PluginSidebar: always visible icon in editor toolbar
    wp_register_script(
        'seopigeon-block-editor-sidebar',
        SEOPIGEON_PLUGIN_URL . 'assets/block-editor-sidebar.js',
        ['wp-plugins', 'wp-edit-post', 'wp-editor', 'wp-element'],
        SEOPIGEON_VERSION,
        true
    );
    wp_enqueue_script('seopigeon-block-editor-sidebar');

    // Pass post data for MetaBox (same structure as meta box render)
    $post_id = $post->ID ?: 0;
    $post_meta = [
        'post_id' => $post_id,
        'title' => $post_id ? get_post_meta($post_id, '_seopigeon_title', true) : '',
        'description' => $post_id ? get_post_meta($post_id, '_seopigeon_description', true) : '',
        'focus_keyword' => $post_id ? get_post_meta($post_id, '_seopigeon_focus_keyword', true) : '',
        'post_title' => $post->post_title ?? '',
        'post_content' => wp_strip_all_tags($post->post_content ?? ''),
        'permalink' => $post_id ? get_permalink($post_id) : '',
        'featured_image' => $post_id && has_post_thumbnail($post_id) ? get_the_post_thumbnail_url($post_id, 'medium') : '',
    ];
    wp_localize_script('seopigeon-block-editor-sidebar', 'seopigeonMetaData', [
        'restUrl' => rest_url('seopigeon/v1/'),
        'nonce' => wp_create_nonce('wp_rest'),
        'postMeta' => $post_meta,
        'ajaxUrl' => admin_url('admin-ajax.php'),
    ]);

    seopigeon_enqueue_meta_box_scripts();
}

function seopigeon_enqueue_meta_box_scripts() {
    static $enqueued = false;
    if ($enqueued) {
        return;
    }

    $build_url = SEOPIGEON_PLUGIN_URL . 'react/build/';
    $files = seopigeon_get_build_files();

    if (empty($files['js'])) {
        return;
    }

    wp_enqueue_script('seopigeon-meta-react', $build_url . 'assets/' . $files['js'], [], SEOPIGEON_VERSION, true);

    if (!empty($files['css'])) {
        wp_enqueue_style('seopigeon-meta-react-css', $build_url . 'assets/' . $files['css'], [], SEOPIGEON_VERSION);
    }

    $enqueued = true;
}

add_action('add_meta_boxes', 'seopigeon_add_react_meta_box', 5);
function seopigeon_add_react_meta_box() {
    $screens = function_exists('seopigeon_get_meta_desc_post_types')
        ? array_values(seopigeon_get_meta_desc_post_types())
        : ['post', 'page', 'product'];
    foreach ($screens as $screen) {
        add_meta_box(
            'seopigeon_meta_box',
            __('Pigeon SEO', 'pigeon-seo'),
            'seopigeon_render_react_meta_box',
            $screen,
            'normal',
            5
        );
    }
}

/**
 * Render React meta box
 */
function seopigeon_render_react_meta_box($post) {
    wp_nonce_field('seopigeon_save_meta', 'seopigeon_meta_nonce');
    
    // Pass data to React via inline script BEFORE the container
    $post_meta = [
        'post_id' => $post->ID,
        'title' => get_post_meta($post->ID, '_seopigeon_title', true),
        'description' => get_post_meta($post->ID, '_seopigeon_description', true),
        'focus_keyword' => get_post_meta($post->ID, '_seopigeon_focus_keyword', true),
        'post_title' => $post->post_title,
        'post_content' => wp_strip_all_tags($post->post_content),
        'permalink' => get_permalink($post->ID),
        'featured_image' => has_post_thumbnail($post->ID) ? get_the_post_thumbnail_url($post->ID, 'medium') : '',
    ];
    
    $meta_data = [
        'restUrl' => rest_url('seopigeon/v1/'),
        'nonce' => wp_create_nonce('wp_rest'),
        'postMeta' => $post_meta,
        'ajaxUrl' => admin_url('admin-ajax.php'),
    ];
    
    wp_add_inline_script('seopigeon-meta-react', 'window.seopigeonMetaData = ' . wp_json_encode($meta_data) . ';', 'before');
    ?>
    <div id="seopigeon-meta-root" style="min-height: 400px;">
        <div style="padding:20px;color:#666;">Loading Pigeon SEO...</div>
    </div>
    <?php
}

/**
 * REST API endpoint for saving meta
 */
add_action('rest_api_init', function() {
    register_rest_route('seopigeon/v1', '/meta/(?P<id>\d+)', [
        'methods' => 'POST',
        'callback' => 'seopigeon_rest_save_meta',
        // The route writes meta to whichever post ID is in the URL, so it has
        // to ask about that post. `edit_posts` only says the caller edits
        // something of their own — it would let a contributor rewrite the SEO
        // title of anybody's published page.
        'permission_callback' => function($request) {
            return current_user_can('edit_post', (int) $request['id']);
        },
        'args' => [
            'id' => [
                'type' => 'integer',
                'required' => true
            ]
        ],
    ]);
});

function seopigeon_rest_save_meta($request) {
    $post_id = (int) $request->get_param('id');
    $params = $request->get_json_params();

    if (!$post_id || !get_post($post_id)) {
        return new WP_Error('post_not_found', 'Post not found', ['status' => 404]);
    }

    if (!current_user_can('edit_post', $post_id)) {
        return new WP_Error('forbidden', 'You do not have permission to edit this post.', ['status' => 403]);
    }

    if (!is_array($params)) {
        return new WP_Error('invalid_body', 'Expected a JSON object body.', ['status' => 400]);
    }

    if (isset($params['title'])) {
        update_post_meta($post_id, '_seopigeon_title', sanitize_text_field($params['title']));
    }
    if (isset($params['description'])) {
        update_post_meta($post_id, '_seopigeon_description', sanitize_textarea_field($params['description']));
    }
    if (isset($params['focus_keyword'])) {
        update_post_meta($post_id, '_seopigeon_focus_keyword', sanitize_text_field($params['focus_keyword']));
    }
    
    return ['success' => true];
}
