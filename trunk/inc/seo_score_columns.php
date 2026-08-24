<?php
/**
 * Pigeon SEO - SEO Score column for post lists
 *
 * Adds an SEO Score column to all post types that support the meta box.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Get post types that should have the SEO score column.
 *
 * @return string[]
 */
function seopigeon_get_seo_score_post_types() {
    $post_types = get_post_types(['public' => true, 'show_ui' => true], 'names');
    $excluded = ['attachment', 'revision', 'nav_menu_item', 'custom_css', 'customize_changeset'];
    return array_diff($post_types, $excluded);
}

/**
 * Add SEO Score column to post list.
 */
add_action('admin_init', function () {
    foreach (seopigeon_get_seo_score_post_types() as $post_type) {
        add_filter("manage_{$post_type}_posts_columns", 'seopigeon_add_seo_score_column');
        add_action("manage_{$post_type}_posts_custom_column", 'seopigeon_render_seo_score_column', 10, 2);
    }
});

function seopigeon_add_seo_score_column($columns) {
    $new_columns = [];
    foreach ($columns as $key => $value) {
        $new_columns[$key] = $value;
        if ($key === 'title') {
            $new_columns['seopigeon_seo_score'] = __('SEO Score', 'pigeon-seo');
        }
    }
    return $new_columns;
}

function seopigeon_render_seo_score_column($column, $post_id) {
    if ($column !== 'seopigeon_seo_score') {
        return;
    }

    if (!class_exists('SEOPigeon_SEO_Analyzer')) {
        return;
    }

    $analysis = SEOPigeon_SEO_Analyzer::get_post_score($post_id);
    $score = $analysis['score'];
    $status = $analysis['status'];

    $status_class = $status === 'good' ? 'good' : ($status === 'medium' ? 'medium' : 'poor');
    $color = $status === 'good' ? '#46b450' : ($status === 'medium' ? '#ffb900' : '#dc3232');

    // SVG circle ring with score in center
    $radius = 20;
    $cx = 26;
    $cy = 26;
    $circumference = round(2 * M_PI * $radius, 2);
    $dash = round($circumference * $score / 100, 2);
    $gap  = round($circumference - $dash, 2);

    echo wp_kses(
        sprintf(
            '<span class="seopigeon-score-badge seopigeon-score-%s" style="display:inline-flex;align-items:center;justify-content:center;width:52px;height:52px;position:relative;flex-shrink:0;">
            <svg width="52" height="52" viewBox="0 0 52 52" style="position:absolute;top:0;left:0;transform:rotate(-90deg);">
                <circle cx="%d" cy="%d" r="%d" fill="none" stroke="#E5E7EB" stroke-width="3.5"/>
                <circle cx="%d" cy="%d" r="%d" fill="none" stroke="%s" stroke-width="3.5"
                    stroke-dasharray="%s %s" stroke-linecap="round"/>
            </svg>
            <span style="position:relative;font-size:11px;font-weight:700;color:%s;line-height:1;">%d%%</span>
        </span>',
            esc_attr($status_class),
            (int) $cx, (int) $cy, (int) $radius,
            (int) $cx, (int) $cy, (int) $radius,
            esc_attr($color),
            (float) $dash, (float) $gap,
            esc_attr($color),
            (int) $score
        ),
        [
            'span' => [ 'class' => [], 'style' => [] ],
            'svg'  => [ 'width' => [], 'height' => [], 'viewbox' => [], 'style' => [] ],
            'circle' => [ 'cx' => [], 'cy' => [], 'r' => [], 'fill' => [], 'stroke' => [], 'stroke-width' => [], 'stroke-dasharray' => [], 'stroke-linecap' => [] ],
        ]
    );
}
