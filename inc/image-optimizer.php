<?php
/**
 * Pigeon SEO - Image Optimizer
 * WebP conversion, auto-convert on upload, bulk conversion, delivery via htaccess
 */
if (!defined('ABSPATH')) exit;

// ============================================
// CORE CONVERSION
// ============================================

/**
 * Convert an image file to WebP format.
 *
 * @param string $source_path Absolute path to source image.
 * @param int    $quality     WebP quality 1-100.
 * @return string|WP_Error    Path to created .webp file or WP_Error.
 */
function seopigeon_convert_file_to_webp($source_path, $quality = 80) {
    if (!file_exists($source_path)) {
        return new WP_Error('file_not_found', 'Source file not found.');
    }

    $mime = wp_check_filetype(basename($source_path));
    $type = $mime['type'] ?? '';

    if (!in_array($type, ['image/jpeg', 'image/png', 'image/jpg'], true)) {
        return new WP_Error('unsupported_type', 'Only JPEG and PNG images can be converted to WebP.');
    }

    $webp_path = $source_path . '.webp';

    // Try Imagick first
    if (extension_loaded('imagick') && class_exists('Imagick')) {
        try {
            $imagick = new Imagick($source_path);
            $imagick->setImageFormat('webp');
            $imagick->setImageCompressionQuality($quality);
            // Strip metadata to reduce size
            $imagick->stripImage();
            $imagick->writeImage($webp_path);
            $imagick->destroy();
            return $webp_path;
        } catch (Exception $e) {
            // Fall through to GD
        }
    }

    // Fallback to GD
    if (!function_exists('imagewebp')) {
        return new WP_Error('no_webp_support', 'Server does not support WebP conversion. Install Imagick or GD with WebP support.');
    }

    $image = null;
    if ($type === 'image/png') {
        $image = imagecreatefrompng($source_path);
        if ($image) {
            // Preserve transparency
            imagepalettetotruecolor($image);
            imagealphablending($image, true);
            imagesavealpha($image, true);
        }
    } else {
        $image = imagecreatefromjpeg($source_path);
    }

    if (!$image) {
        return new WP_Error('gd_failed', 'Failed to load image with GD.');
    }

    $result = imagewebp($image, $webp_path, $quality);
    imagedestroy($image);

    if (!$result || !file_exists($webp_path)) {
        return new WP_Error('conversion_failed', 'WebP conversion failed.');
    }

    return $webp_path;
}

/**
 * Convert attachment (full size + all thumbnails) to WebP.
 *
 * @param int $attachment_id
 * @param int $quality
 * @return array|WP_Error  Summary with total_saved bytes or WP_Error.
 */
function seopigeon_convert_attachment_to_webp($attachment_id, $quality = null) {
    if ($quality === null) {
        $quality = seopigeon_image_optimizer_setting('webp_quality', 80);
    }

    $file = get_attached_file($attachment_id);
    if (!$file || !file_exists($file)) {
        return new WP_Error('file_missing', 'Attachment file not found.');
    }

    $mime = get_post_mime_type($attachment_id);
    if (!in_array($mime, ['image/jpeg', 'image/png'], true)) {
        return new WP_Error('unsupported', 'Only JPEG/PNG images can be converted.');
    }

    /*
     * The one place every conversion passes through (the screen, the bulk job, the
     * upload hook), so it is where a site can say "not now". A filter that returns a
     * WP_Error stops the conversion before any file is written. Free uses it for its
     * daily limit (inc/image-optimizer-limit.php); nothing hooks it in Premium.
     */
    $allowed = apply_filters('seopigeon_webp_before_convert', true, $attachment_id);
    if (is_wp_error($allowed)) {
        return $allowed;
    }

    $upload_dir = dirname($file);
    $converted  = [];
    $total_saved = 0;

    // Convert full-size image
    $webp = seopigeon_convert_file_to_webp($file, $quality);
    if (is_wp_error($webp)) {
        // Whatever the filter above took for this conversion goes back: nothing was converted.
        do_action('seopigeon_webp_convert_failed', $attachment_id);
        return $webp;
    }

    $original_size = filesize($file);
    $webp_size     = filesize($webp);
    $saved         = max(0, $original_size - $webp_size);
    $total_saved  += $saved;
    $converted[]   = basename($webp);

    // Convert thumbnails
    $metadata = wp_get_attachment_metadata($attachment_id);
    if (!empty($metadata['sizes'])) {
        foreach ($metadata['sizes'] as $size_name => $size_data) {
            $thumb_path = $upload_dir . '/' . $size_data['file'];
            if (!file_exists($thumb_path)) continue;

            $thumb_webp = seopigeon_convert_file_to_webp($thumb_path, $quality);
            if (!is_wp_error($thumb_webp)) {
                $thumb_original_size = filesize($thumb_path);
                $thumb_webp_size     = filesize($thumb_webp);
                $total_saved        += max(0, $thumb_original_size - $thumb_webp_size);
                $converted[]         = basename($thumb_webp);
            }
        }
    }

    // Store metadata
    update_post_meta($attachment_id, '_seopigeon_webp_converted', 1);
    update_post_meta($attachment_id, '_seopigeon_webp_savings', $total_saved);
    update_post_meta($attachment_id, '_seopigeon_webp_original_size', $original_size);
    update_post_meta($attachment_id, '_seopigeon_webp_size', $webp_size);

    return [
        'attachment_id' => $attachment_id,
        'files_converted' => count($converted),
        'total_saved' => $total_saved,
        'original_size' => $original_size,
        'webp_size' => $webp_size,
    ];
}

/**
 * Delete WebP files for an attachment.
 */
function seopigeon_delete_webp_files($attachment_id) {
    $file = get_attached_file($attachment_id);
    if (!$file) return;

    $webp = $file . '.webp';
    if (file_exists($webp)) {
        wp_delete_file($webp);
    }

    $upload_dir = dirname($file);
    $metadata   = wp_get_attachment_metadata($attachment_id);
    if (!empty($metadata['sizes'])) {
        foreach ($metadata['sizes'] as $size_data) {
            $thumb_webp = $upload_dir . '/' . $size_data['file'] . '.webp';
            if (file_exists($thumb_webp)) {
                wp_delete_file($thumb_webp);
            }
        }
    }

    delete_post_meta($attachment_id, '_seopigeon_webp_converted');
    delete_post_meta($attachment_id, '_seopigeon_webp_savings');
    delete_post_meta($attachment_id, '_seopigeon_webp_original_size');
    delete_post_meta($attachment_id, '_seopigeon_webp_size');
}

// Clean up WebP files when attachment is deleted
add_action('delete_attachment', 'seopigeon_delete_webp_files');

// ============================================
// SETTINGS HELPER
// ============================================

function seopigeon_image_optimizer_setting($key, $default = null) {
    $settings = get_option('seopigeon_image_optimizer', []);
    return $settings[$key] ?? $default;
}

function seopigeon_image_optimizer_settings() {
    $defaults = [
        'auto_convert'    => true,
        'webp_quality'    => 80,
        'delivery_method' => 'htaccess', // 'htaccess' or 'picture'
    ];
    return wp_parse_args(get_option('seopigeon_image_optimizer', []), $defaults);
}

// ============================================
// AUTO-CONVERT ON UPLOAD
// ============================================

add_filter('wp_generate_attachment_metadata', function($metadata, $attachment_id) {
    if (!seopigeon_image_optimizer_setting('auto_convert', true)) {
        return $metadata;
    }

    $mime = get_post_mime_type($attachment_id);
    if (!in_array($mime, ['image/jpeg', 'image/png'], true)) {
        return $metadata;
    }

    // Convert in background-safe manner
    seopigeon_convert_attachment_to_webp($attachment_id);

    return $metadata;
}, 99, 2);

// ============================================
// AJAX HANDLERS
// ============================================

// Convert single image
add_action('wp_ajax_seopigeon_convert_single_webp', function() {
    check_ajax_referer('seopigeon_nonce', 'nonce');

    if (!current_user_can('upload_files')) {
        wp_send_json_error(['message' => 'Permission denied']);
    }

    $attachment_id = intval(wp_unslash($_POST['attachment_id'] ?? 0));
    if ($attachment_id && !current_user_can('edit_post', $attachment_id)) {
        wp_send_json_error(['message' => 'Permission denied'], 403);
    }
    if (!$attachment_id) {
        wp_send_json_error(['message' => 'Invalid attachment ID']);
    }

    $result = seopigeon_convert_attachment_to_webp($attachment_id);
    if (is_wp_error($result)) {
        wp_send_json_error(['message' => $result->get_error_message()]);
    }

    wp_send_json_success($result);
});

// Bulk convert (processes one at a time, called repeatedly from JS)
add_action('wp_ajax_seopigeon_bulk_convert_webp', function() {
    check_ajax_referer('seopigeon_nonce', 'nonce');

    if (!current_user_can('upload_files')) {
        wp_send_json_error(['message' => 'Permission denied']);
    }

    $attachment_id = intval(wp_unslash($_POST['attachment_id'] ?? 0));
    if ($attachment_id && !current_user_can('edit_post', $attachment_id)) {
        wp_send_json_error(['message' => 'Permission denied'], 403);
    }
    if (!$attachment_id) {
        wp_send_json_error(['message' => 'Invalid attachment ID']);
    }

    $result = seopigeon_convert_attachment_to_webp($attachment_id);
    if (is_wp_error($result)) {
        wp_send_json_success([
            'attachment_id' => $attachment_id,
            'skipped' => true,
            // The caller stops asking when the day's allowance is spent, rather than failing every image after it.
            'limit_reached' => 'webp_limit_reached' === $result->get_error_code(),
            'error' => $result->get_error_message(),
        ]);
        return;
    }

    wp_send_json_success($result);
});

// Get stats
add_action('wp_ajax_seopigeon_image_optimizer_stats', function() {
    check_ajax_referer('seopigeon_nonce', 'nonce');

    if (!current_user_can('upload_files')) {
        wp_send_json_error(['message' => 'Permission denied']);
    }

    wp_send_json_success(seopigeon_get_image_optimizer_stats());
});

function seopigeon_get_image_optimizer_stats() {
    global $wpdb;

    $total_images = (int) $wpdb->get_var(
        "SELECT COUNT(*) FROM {$wpdb->posts}
         WHERE post_type = 'attachment'
         AND post_mime_type IN ('image/jpeg', 'image/png')"
    );

    $converted = (int) $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->postmeta}
         WHERE meta_key = %s AND meta_value = '1'",
        '_seopigeon_webp_converted'
    ));

    $total_savings = (int) $wpdb->get_var($wpdb->prepare(
        "SELECT COALESCE(SUM(meta_value), 0) FROM {$wpdb->postmeta}
         WHERE meta_key = %s",
        '_seopigeon_webp_savings'
    ));

    return [
        'total_images' => $total_images,
        'converted'    => $converted,
        'not_converted' => max(0, $total_images - $converted),
        'total_savings' => $total_savings,
        // null where nothing limits conversion (Premium); Free answers with today's allowance.
        'limit'        => apply_filters('seopigeon_webp_limit_status', null),
    ];
}

// ============================================
// BACKGROUND BULK JOB (server-side WP Cron)
// ============================================

define('SEOPIGEON_WEBP_BULK_OPTION', 'seopigeon_webp_bulk_job');
define('SEOPIGEON_WEBP_BULK_BATCH_SIZE', 5);

function seopigeon_webp_get_job() {
    return wp_parse_args(get_option(SEOPIGEON_WEBP_BULK_OPTION, []), [
        'status'     => 'idle',
        'pending'    => [],
        'total'      => 0,
        'done'       => 0,
        'errors'     => 0,
        'left'       => 0,
        'started_at' => 0,
    ]);
}

function seopigeon_webp_save_job($job) {
    update_option(SEOPIGEON_WEBP_BULK_OPTION, $job, false);
}

// Cron handler — processes one batch then reschedules itself
add_action('seopigeon_webp_bulk_process', function() {
    $job = seopigeon_webp_get_job();

    if ($job['status'] !== 'running' || empty($job['pending'])) {
        $job['status'] = empty($job['pending']) && $job['done'] > 0 ? 'done' : 'idle';
        $job['pending'] = [];
        seopigeon_webp_save_job($job);
        return;
    }

    $batch = array_splice($job['pending'], 0, SEOPIGEON_WEBP_BULK_BATCH_SIZE);

    foreach ($batch as $attachment_id) {
        $result = seopigeon_convert_attachment_to_webp((int) $attachment_id);

        // The day's allowance is spent: stop the run here instead of failing every image still waiting.
        if (is_wp_error($result) && 'webp_limit_reached' === $result->get_error_code()) {
            $job['status']  = 'limit';
            $job['left']    = max(0, $job['total'] - $job['done']);
            $job['pending'] = [];
            seopigeon_webp_save_job($job);
            return;
        }

        $job['done']++;
        if (is_wp_error($result)) {
            $job['errors']++;
        }
    }

    if (!empty($job['pending'])) {
        seopigeon_webp_save_job($job);
        wp_schedule_single_event(time(), 'seopigeon_webp_bulk_process');
        if (function_exists('spawn_cron')) {
            spawn_cron();
        }
    } else {
        $job['status'] = 'done';
        seopigeon_webp_save_job($job);
    }
});

// REST endpoints for bulk-job management
add_action('rest_api_init', function() {
    register_rest_route('seopigeon/v1', '/image-optimizer/bulk-job', [
        // GET — job status
        [
            'methods'             => 'GET',
            'callback'            => function() {
                return rest_ensure_response(seopigeon_webp_get_job());
            },
            'permission_callback' => function() { return current_user_can('upload_files'); },
        ],
        // POST — start job
        [
            'methods'             => 'POST',
            'callback'            => function() {
                global $wpdb;

                $job = seopigeon_webp_get_job();
                if ($job['status'] === 'running') {
                    return rest_ensure_response($job);
                }

                $ids = $wpdb->get_col(
                    "SELECT p.ID FROM {$wpdb->posts} p
                     LEFT JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_seopigeon_webp_converted'
                     WHERE p.post_type = 'attachment'
                     AND p.post_mime_type IN ('image/jpeg', 'image/png')
                     AND (pm.meta_value IS NULL OR pm.meta_value != '1')
                     ORDER BY p.ID DESC"
                );

                if (empty($ids)) {
                    $job = ['status' => 'idle', 'pending' => [], 'total' => 0, 'done' => 0, 'errors' => 0, 'left' => 0, 'started_at' => 0];
                    seopigeon_webp_save_job($job);
                    return rest_ensure_response($job);
                }

                // A site that limits conversion (Free) trims the run to what is left today, or refuses it.
                $ids = apply_filters('seopigeon_webp_bulk_ids', $ids);
                if (is_wp_error($ids)) {
                    return $ids;
                }

                $job = [
                    'status'     => 'running',
                    'pending'    => array_map('intval', $ids),
                    'total'      => count($ids),
                    'done'       => 0,
                    'errors'     => 0,
                    'left'       => 0,
                    'started_at' => time(),
                ];
                seopigeon_webp_save_job($job);

                // Clear any previously scheduled event first
                $ts = wp_next_scheduled('seopigeon_webp_bulk_process');
                if ($ts) {
                    wp_unschedule_event($ts, 'seopigeon_webp_bulk_process');
                }
                wp_schedule_single_event(time(), 'seopigeon_webp_bulk_process');
                if (function_exists('spawn_cron')) {
                    spawn_cron();
                }

                return rest_ensure_response($job);
            },
            'permission_callback' => function() { return current_user_can('upload_files'); },
        ],
        // DELETE — stop job
        [
            'methods'             => 'DELETE',
            'callback'            => function() {
                $job = seopigeon_webp_get_job();
                $job['status']  = 'stopped';
                $job['pending'] = [];
                seopigeon_webp_save_job($job);

                $ts = wp_next_scheduled('seopigeon_webp_bulk_process');
                if ($ts) {
                    wp_unschedule_event($ts, 'seopigeon_webp_bulk_process');
                }

                return rest_ensure_response($job);
            },
            'permission_callback' => function() { return current_user_can('upload_files'); },
        ],
    ]);
});

// ============================================
// REST API ENDPOINTS
// ============================================

add_action('rest_api_init', function() {
    // Settings
    register_rest_route('seopigeon/v1', '/image-optimizer/settings', [
        [
            'methods' => 'GET',
            'callback' => function() {
                return rest_ensure_response(seopigeon_image_optimizer_settings());
            },
            'permission_callback' => function() {
                return current_user_can('manage_options');
            },
        ],
        [
            'methods' => 'POST',
            'callback' => function(WP_REST_Request $request) {
                $body = $request->get_json_params();
                $settings = seopigeon_image_optimizer_settings();

                if (isset($body['auto_convert'])) {
                    $settings['auto_convert'] = (bool) $body['auto_convert'];
                }
                if (isset($body['webp_quality'])) {
                    $settings['webp_quality'] = max(1, min(100, intval($body['webp_quality'])));
                }
                if (isset($body['delivery_method'])) {
                    $settings['delivery_method'] = in_array($body['delivery_method'], ['htaccess', 'picture'], true)
                        ? $body['delivery_method'] : 'htaccess';
                }

                update_option('seopigeon_image_optimizer', $settings);

                // Update htaccess rules
                seopigeon_update_webp_htaccess($settings['delivery_method'] === 'htaccess');

                return rest_ensure_response($settings);
            },
            'permission_callback' => function() {
                return current_user_can('manage_options');
            },
        ],
    ]);

    // Stats
    register_rest_route('seopigeon/v1', '/image-optimizer/stats', [
        'methods' => 'GET',
        'callback' => function() {
            return rest_ensure_response(seopigeon_get_image_optimizer_stats());
        },
        'permission_callback' => function() {
            return current_user_can('upload_files');
        },
    ]);

    // Paginated image list
    register_rest_route('seopigeon/v1', '/image-optimizer/images', [
        'methods' => 'GET',
        'callback' => 'seopigeon_rest_image_optimizer_images',
        'permission_callback' => function() {
            return current_user_can('upload_files');
        },
        'args' => [
            'page'     => ['type' => 'integer', 'default' => 1],
            'per_page' => ['type' => 'integer', 'default' => 20],
            'filter'   => ['type' => 'string', 'default' => 'all', 'sanitize_callback' => 'sanitize_text_field'],
        ],
    ]);

    // Unconverted IDs (for bulk convert)
    register_rest_route('seopigeon/v1', '/image-optimizer/unconverted-ids', [
        'methods' => 'GET',
        'callback' => function() {
            global $wpdb;
            $ids = $wpdb->get_col(
                "SELECT p.ID FROM {$wpdb->posts} p
                 LEFT JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_seopigeon_webp_converted'
                 WHERE p.post_type = 'attachment'
                 AND p.post_mime_type IN ('image/jpeg', 'image/png')
                 AND (pm.meta_value IS NULL OR pm.meta_value != '1')
                 ORDER BY p.ID DESC"
            );
            return rest_ensure_response(array_map('intval', $ids));
        },
        'permission_callback' => function() {
            return current_user_can('upload_files');
        },
    ]);
});

function seopigeon_rest_image_optimizer_images(WP_REST_Request $request) {
    $page     = max(1, $request->get_param('page'));
    $per_page = max(1, min(100, $request->get_param('per_page')));
    $filter   = $request->get_param('filter');

    $args = [
        'post_type'      => 'attachment',
        'post_mime_type'  => ['image/jpeg', 'image/png'],
        'post_status'     => 'inherit',
        'posts_per_page'  => $per_page,
        'paged'           => $page,
        'orderby'         => 'ID',
        'order'           => 'DESC',
    ];

    if ($filter === 'converted') {
        $args['meta_query'] = [['key' => '_seopigeon_webp_converted', 'value' => '1']];
    } elseif ($filter === 'not_converted') {
        $args['meta_query'] = [[
            'relation' => 'OR',
            ['key' => '_seopigeon_webp_converted', 'compare' => 'NOT EXISTS'],
            ['key' => '_seopigeon_webp_converted', 'value' => '1', 'compare' => '!='],
        ]];
    }

    $query = new WP_Query($args);
    $items = [];

    foreach ($query->posts as $post) {
        $file = get_attached_file($post->ID);
        $original_size = $file && file_exists($file) ? filesize($file) : 0;
        $converted = get_post_meta($post->ID, '_seopigeon_webp_converted', true) === '1';
        $webp_size = $converted ? (int) get_post_meta($post->ID, '_seopigeon_webp_size', true) : 0;
        $savings   = $converted ? (int) get_post_meta($post->ID, '_seopigeon_webp_savings', true) : 0;

        $items[] = [
            'id'            => $post->ID,
            'title'         => $post->post_title,
            'filename'      => basename($file ?: ''),
            'thumbnail'     => wp_get_attachment_image_url($post->ID, 'thumbnail') ?: '',
            'mime_type'     => $post->post_mime_type,
            'original_size' => $original_size,
            'webp_size'     => $webp_size,
            'savings'       => $savings,
            'converted'     => $converted,
        ];
    }

    return rest_ensure_response([
        'items'       => $items,
        'total'       => (int) $query->found_posts,
        'total_pages' => (int) $query->max_num_pages,
        'page'        => $page,
    ]);
}

// ============================================
// HTACCESS WEBP DELIVERY
// ============================================

function seopigeon_update_webp_htaccess($enable = true) {
    $htaccess_path = ABSPATH . '.htaccess';
    if (!file_exists($htaccess_path) || !is_writable($htaccess_path)) {
        return false;
    }

    $contents = file_get_contents($htaccess_path);
    $marker_start = '# BEGIN Pigeon SEO WebP';
    $marker_end   = '# END Pigeon SEO WebP';

    // Remove existing block
    $pattern = '/' . preg_quote($marker_start, '/') . '.*?' . preg_quote($marker_end, '/') . '\s*/s';
    $contents = preg_replace($pattern, '', $contents);

    if ($enable) {
        $rules = <<<HTACCESS
{$marker_start}
<IfModule mod_rewrite.c>
  RewriteEngine On
  # Serve WebP images to browsers that support it
  RewriteCond %{HTTP_ACCEPT} image/webp
  RewriteCond %{REQUEST_FILENAME} \.(jpe?g|png)$
  RewriteCond %{REQUEST_FILENAME}\.webp -f
  RewriteRule ^(.+)\.(jpe?g|png)$ $1.$2.webp [T=image/webp,L]
</IfModule>

<IfModule mod_headers.c>
  <FilesMatch "\.(jpe?g|png)\.webp$">
    Header set Content-Type "image/webp"
  </FilesMatch>
  # Vary header so caches serve correct version
  <FilesMatch "\.(jpe?g|png)$">
    Header append Vary Accept
  </FilesMatch>
</IfModule>
{$marker_end}

HTACCESS;
        $contents = $rules . $contents;
    }

    return file_put_contents($htaccess_path, $contents, LOCK_EX) !== false;
}

// ============================================
// PICTURE TAG DELIVERY (alternative to htaccess)
// ============================================

add_filter('the_content', function($content) {
    if (is_admin() || seopigeon_image_optimizer_setting('delivery_method', 'htaccess') !== 'picture') {
        return $content;
    }

    // Replace <img> tags with <picture> tags when WebP exists
    return preg_replace_callback('/<img\b([^>]*)\bsrc=["\']([^"\']+\.(jpe?g|png))["\']([^>]*)>/i', function($matches) {
        $full_tag  = $matches[0];
        $before    = $matches[1];
        $src       = $matches[2];
        $ext       = $matches[3];
        $after     = $matches[4];

        // Build WebP URL
        $webp_url = $src . '.webp';

        // Try to check if WebP file exists (for local URLs)
        $upload_dir = wp_get_upload_dir();
        if (strpos($src, $upload_dir['baseurl']) === 0) {
            $relative  = str_replace($upload_dir['baseurl'], '', $src);
            $webp_path = $upload_dir['basedir'] . $relative . '.webp';
            if (!file_exists($webp_path)) {
                return $full_tag; // No WebP version, keep original
            }
        }

        return '<picture>'
            . '<source srcset="' . esc_attr($webp_url) . '" type="image/webp">'
            . $full_tag
            . '</picture>';
    }, $content);
}, 99);
