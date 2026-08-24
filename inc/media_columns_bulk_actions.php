<?php
/**
 * Pigeon SEO - media columns bulk actions
 */
if (!defined('ABSPATH')) exit;

define('SEOPIGEON_ALT_FILTER', 'seopigeon_alt');

add_filter('manage_media_columns', function($columns) {
    $new_columns = [];
    foreach ($columns as $key => $value) {
        $new_columns[$key] = $value;
        if ($key === 'title') {
            $new_columns['seopigeon_alt'] = 'Alt Text';
            $new_columns['seopigeon_keywords'] = 'Keywords';
            $new_columns['seopigeon_resolution'] = 'Resolution';
        }
    }
    return $new_columns;
});

// Populate Alt Text column
add_action('manage_media_custom_column', function($column_name, $post_id) {
    if ($column_name === 'seopigeon_alt') {
        $alt_text = get_post_meta($post_id, '_wp_attachment_image_alt', true);
        if (empty($alt_text)) {
            echo '<span class="dashicons dashicons-dismiss" style="color: #999; font-size: 20px; width: 20px; height: 20px;" title="' . esc_attr__('Alt text not set', 'pigeon-seo') . '"></span>';
        } else {
            echo '<span class="dashicons dashicons-yes-alt" style="color: #46b450; font-size: 20px; width: 20px; height: 20px;" title="' . esc_attr($alt_text) . '"></span>';
        }
    }
    if ($column_name === 'seopigeon_resolution') {
        $meta = wp_get_attachment_metadata($post_id);
        if (!empty($meta['width']) && !empty($meta['height'])) {
            echo '<span style="white-space:nowrap;color:#3c434a;">' . (int) $meta['width'] . ' × ' . (int) $meta['height'] . '</span>';
        } else {
            echo '<span style="color:#999;">—</span>';
        }
    }
    if ($column_name === 'seopigeon_keywords') {
        $kw = get_post_meta($post_id, '_seopigeon_image_keywords', true);
        if (empty($kw)) {
            echo '<span class="dashicons dashicons-minus" style="color: #999; font-size: 20px; width: 20px; height: 20px;" title="' . esc_attr__('No keywords', 'pigeon-seo') . '"></span>';
        } else {
            $keywords = json_decode($kw, true);
            $keywords = is_array($keywords) ? $keywords : [];
            if (empty($keywords)) {
                echo '<span class="dashicons dashicons-minus" style="color: #999; font-size: 20px; width: 20px; height: 20px;"></span>';
            } else {
                $tags = array_map(function($k) {
                    return '<span class="seopigeon-keyword-tag-display" style="display:inline-block;padding:2px 8px;margin:1px 2px 1px 0;background:#e8f0fe;border:1px solid #a8c7fa;border-radius:12px;font-size:11px;color:#1a73e8;">' . esc_html($k) . '</span>';
                }, $keywords);
                echo wp_kses_post( implode( ' ', $tags ) );
            }
        }
    }
}, 10, 2);

// Add Alt Text filter dropdown to Media Library
add_action('restrict_manage_posts', function($post_type, $which) {
    if ($post_type !== 'attachment') {
        return;
    }
    // Media Library uses 'bar' for the filter area
    if ($which !== 'bar') {
        return;
    }

    $current = isset($_GET[SEOPIGEON_ALT_FILTER]) ? sanitize_text_field(wp_unslash($_GET[SEOPIGEON_ALT_FILTER])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    ?>
    <select name="<?php echo esc_attr(SEOPIGEON_ALT_FILTER); ?>">
        <option value=""><?php esc_html_e('All Alt Text', 'pigeon-seo'); ?></option>
        <option value="exists" <?php selected($current, 'exists'); ?>><?php esc_html_e('With Alt', 'pigeon-seo'); ?></option>
        <option value="not_exists" <?php selected($current, 'not_exists'); ?>><?php esc_html_e('Without Alt', 'pigeon-seo'); ?></option>
    </select>
    <?php
}, 10, 2);

// Apply Alt Text filter to Media Library query
add_action('pre_get_posts', function($query) {
    global $pagenow;

    if (!is_admin() || $pagenow !== 'upload.php') {
        return;
    }
    if (!$query->is_main_query()) {
        return;
    }
    if ($query->get('post_type') !== 'attachment') {
        return;
    }
    if (!isset($_GET[SEOPIGEON_ALT_FILTER]) || $_GET[SEOPIGEON_ALT_FILTER] === '') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        return;
    }

    $filter = sanitize_text_field(wp_unslash($_GET[SEOPIGEON_ALT_FILTER])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

    if ($filter === 'exists') {
        $query->set('meta_query', [
            'relation' => 'AND',
            [
                'key'     => '_wp_attachment_image_alt',
                'compare' => 'EXISTS',
            ],
            [
                'key'     => '_wp_attachment_image_alt',
                'value'   => '',
                'compare' => '!=',
            ],
        ]);
    } elseif ($filter === 'not_exists') {
        $query->set('meta_query', [
            'relation' => 'OR',
            [
                'key'     => '_wp_attachment_image_alt',
                'compare' => 'NOT EXISTS',
            ],
            [
                'key'     => '_wp_attachment_image_alt',
                'value'   => '',
                'compare' => '=',
            ],
        ]);
    }
});

