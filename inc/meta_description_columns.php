<?php
/**
 * Pigeon SEO - Meta Description column and filter for post lists
 *
 * Adds a column showing exist/not exist meta description for all post types,
 * and a filter dropdown to filter by meta description status.
 */

if (!defined('ABSPATH')) {
    exit;
}

define('SEOPIGEON_META_DESC_KEY', '_seopigeon_description');
define('SEOPIGEON_META_DESC_FILTER', 'seopigeon_meta_desc');

/**
 * Get post types that should have the meta description column.
 *
 * @return string[]
 */
function seopigeon_get_meta_desc_post_types() {
    $post_types = get_post_types(['public' => true, 'show_ui' => true], 'names');
    $excluded = ['attachment', 'revision', 'nav_menu_item', 'custom_css', 'customize_changeset'];

    return array_diff($post_types, $excluded);
}

/**
 * Add Meta Description column to post list.
 */
add_action('admin_init', function () {
    foreach (seopigeon_get_meta_desc_post_types() as $post_type) {
        add_filter("manage_{$post_type}_posts_columns", 'seopigeon_add_meta_desc_column');
        add_action("manage_{$post_type}_posts_custom_column", 'seopigeon_render_meta_desc_column', 10, 2);
    }
});

function seopigeon_add_meta_desc_column($columns) {
    $new_columns = [];
    foreach ($columns as $key => $value) {
        $new_columns[$key] = $value;
        if ($key === 'title') {
            $new_columns['seopigeon_meta_desc'] = __('Meta Description', 'pigeon-seo');
        }
    }
    return $new_columns;
}

function seopigeon_render_meta_desc_column($column, $post_id) {
    if ($column !== 'seopigeon_meta_desc') {
        return;
    }

    $desc = get_post_meta($post_id, SEOPIGEON_META_DESC_KEY, true);
    $has_desc = !empty(trim((string) $desc));

    if ($has_desc) {
        echo '<span class="dashicons dashicons-yes-alt" style="color: #46b450; font-size: 20px; width: 20px; height: 20px;" title="' . esc_attr__('Meta description exists', 'pigeon-seo') . '"></span>';
    } else {
        echo '<span class="dashicons dashicons-dismiss" style="color: #999; font-size: 20px; width: 20px; height: 20px;" title="' . esc_attr__('Meta description not set', 'pigeon-seo') . '"></span>';
    }
}

/**
 * Add filter dropdown above the post list.
 */
add_action('restrict_manage_posts', function ($post_type, $which) {
    if ($which !== 'top') {
        return;
    }
    if (!in_array($post_type, seopigeon_get_meta_desc_post_types(), true)) {
        return;
    }

    $current = isset($_GET[SEOPIGEON_META_DESC_FILTER]) ? sanitize_text_field(wp_unslash($_GET[SEOPIGEON_META_DESC_FILTER])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    ?>
    <select name="<?php echo esc_attr(SEOPIGEON_META_DESC_FILTER); ?>">
        <option value=""><?php esc_html_e('All Meta Descriptions', 'pigeon-seo'); ?></option>
        <option value="exists" <?php selected($current, 'exists'); ?>><?php esc_html_e('Exists', 'pigeon-seo'); ?></option>
        <option value="not_exists" <?php selected($current, 'not_exists'); ?>><?php esc_html_e('Not exists', 'pigeon-seo'); ?></option>
    </select>
    <?php
}, 10, 2);

/**
 * Apply filter to the query.
 */
add_action('pre_get_posts', function ($query) {
    global $pagenow;

    if (!is_admin() || $pagenow !== 'edit.php') {
        return;
    }
    if (!$query->is_main_query()) {
        return;
    }
    if (!isset($_GET[SEOPIGEON_META_DESC_FILTER]) || $_GET[SEOPIGEON_META_DESC_FILTER] === '') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        return;
    }

    $filter = sanitize_text_field(wp_unslash($_GET[SEOPIGEON_META_DESC_FILTER])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $post_type = $query->get('post_type');
    if (is_array($post_type)) {
        $post_type = $post_type[0] ?? 'post';
    }
    if (!in_array($post_type, seopigeon_get_meta_desc_post_types(), true)) {
        return;
    }

    if ($filter === 'exists') {
        $query->set('meta_query', [
            'relation' => 'AND',
            [
                'key'     => SEOPIGEON_META_DESC_KEY,
                'compare' => 'EXISTS',
            ],
            [
                'key'     => SEOPIGEON_META_DESC_KEY,
                'value'   => '',
                'compare' => '!=',
            ],
        ]);
    } elseif ($filter === 'not_exists') {
        $query->set('meta_query', [
            'relation' => 'OR',
            [
                'key'     => SEOPIGEON_META_DESC_KEY,
                'compare' => 'NOT EXISTS',
            ],
            [
                'key'     => SEOPIGEON_META_DESC_KEY,
                'value'   => '',
                'compare' => '=',
            ],
        ]);
    }
});
