<?php
/**
 * Pigeon SEO - rest get settings ai enhanced
 */
if (!defined('ABSPATH')) exit;


function seopigeon_rest_get_settings() {
    if (!current_user_can('manage_options')) {
        return new WP_Error('unauthorized', 'Unauthorized', ['status' => 401]);
    }
    
    // Get settings from SEOPigeon_Settings class
    $settings = SEOPigeon_Settings::get_settings();
    
    // Stripe API keys are configured on seopigeon.com, not in plugin settings
    
    // Ensure all expected fields exist
    $defaults = [
        'defaultTitleTemplate' => '%post_title% | %site_name%',
        'defaultMetaDescriptionLength' => 160,
        'autoGenerateSitemap' => true,
        'enableAiForAllPosts' => false,
        'postTypes' => [
            'post' => ['enabled' => true, 'showMetaBox' => true],
            'page' => ['enabled' => true, 'showMetaBox' => true],
            'product' => ['enabled' => true, 'showMetaBox' => true]
        ]
    ];
    
    $settings = array_merge($defaults, $settings);
    
    // Add available taxonomies
    $settings['availableTaxonomies'] = SEOPigeon_Settings::get_available_taxonomies();
    
    // Add indexed taxonomies
    $settings['indexedTaxonomies'] = SEOPigeon_Settings::get_indexed_taxonomies();
    
    return rest_ensure_response($settings);
}

/**
 * REST API: Save Settings
 */
function seopigeon_rest_save_settings($request) {
    if (!current_user_can('manage_options')) {
        return new WP_Error('unauthorized', 'Unauthorized', ['status' => 401]);
    }
    
    $params = $request->get_json_params();

    /*
     * Merge, never replace. save_settings() writes the whole option, so building
     * a fresh array here dropped every key this endpoint does not know about —
     * including enable_sitemap, which the Settings screen owns. The two screens
     * wrote the same option in different key styles and quietly undid each
     * other.
     */
    $settings = SEOPigeon_Settings::get_settings();

    if (isset($params['autoGenerateSitemap'])) {
        $settings['enable_sitemap'] = (bool) $params['autoGenerateSitemap'];
    }

    SEOPigeon_Settings::save_settings($settings);
    
    // Save indexed taxonomies if provided
    if (isset($params['indexedTaxonomies'])) {
        update_option('seopigeon_taxonomy_index', array_map('sanitize_text_field', $params['indexedTaxonomies']));
    }
    
    // Stripe API keys are configured on seopigeon.com, not in plugin settings
    
    return rest_ensure_response(['success' => true, 'message' => 'Settings saved']);
}

// ============================================================
// SEO ANALYSIS REST API CALLBACKS
// ============================================================

/**
 * REST API: Get SEO Analysis for a post
 */
function seopigeon_rest_get_post_analysis($request) {
    $post_id = $request->get_param('id');
    
    $post = get_post($post_id);
    if (!$post) {
        return new WP_Error('post_not_found', 'Post not found', ['status' => 404]);
    }
    
    // Get all SEO meta data
    $seo_title = get_post_meta($post_id, '_seopigeon_title', true);
    $seo_description = get_post_meta($post_id, '_seopigeon_description', true);
    $focus_keyword = get_post_meta($post_id, '_seopigeon_focus_keyword', true);
    
    // Get social meta
    $og_title = get_post_meta($post_id, '_seopigeon_og_title', true);
    $og_description = get_post_meta($post_id, '_seopigeon_og_description', true);
    $og_image = get_post_meta($post_id, '_seopigeon_og_image', true);
    $twitter_title = get_post_meta($post_id, '_seopigeon_twitter_title', true);
    $twitter_description = get_post_meta($post_id, '_seopigeon_twitter_description', true);
    $twitter_image = get_post_meta($post_id, '_seopigeon_twitter_image', true);
    
    // Get content for analysis
    $content = $post->post_content;
    $word_count = str_word_count(wp_strip_all_tags($content));
    
    // Calculate basic score
    $score = 0;
    if (!empty($seo_title) && strlen($seo_title) >= 50 && strlen($seo_title) <= 60) $score += 25;
    elseif (!empty($seo_title)) $score += 15;
    
    if (!empty($seo_description) && strlen($seo_description) >= 150 && strlen($seo_description) <= 160) $score += 25;
    elseif (!empty($seo_description)) $score += 15;
    
    if (!empty($focus_keyword)) {
        if (stripos($seo_title, $focus_keyword) !== false) $score += 15;
        if (stripos($seo_description, $focus_keyword) !== false) $score += 15;
        if (stripos($content, $focus_keyword) !== false) $score += 20;
    }
    
    return [
        'post_id' => $post_id,
        'post_title' => $post->post_title,
        'permalink' => get_permalink($post_id),
        'content' => $content,
        'word_count' => $word_count,
        'seo_title' => $seo_title,
        'seo_description' => $seo_description,
        'focus_keyword' => $focus_keyword,
        'og_title' => $og_title,
        'og_description' => $og_description,
        'og_image' => $og_image,
        'twitter_title' => $twitter_title,
        'twitter_description' => $twitter_description,
        'twitter_image' => $twitter_image,
        'score' => min($score, 100),
        'title_length' => strlen($seo_title),
        'description_length' => strlen($seo_description)
    ];
}

/**
 * REST API: Save SEO Analysis for a post
 */
function seopigeon_rest_save_post_analysis($request) {
    $post_id = $request->get_param('id');

    $post = get_post($post_id);
    if (!$post) {
        return new WP_Error('post_not_found', 'Post not found', ['status' => 404]);
    }

    if (!current_user_can('edit_post', $post_id)) {
        return new WP_Error('forbidden', 'You do not have permission to edit this post.', ['status' => 403]);
    }

    // Save focus keyword
    $focus_keyword = $request->get_param('focus_keyword');
    if ($focus_keyword !== null) {
        if (empty($focus_keyword)) {
            delete_post_meta($post_id, '_seopigeon_focus_keyword');
        } else {
            update_post_meta($post_id, '_seopigeon_focus_keyword', sanitize_text_field($focus_keyword));
        }
    }
    
    // Save SEO title
    $seo_title = $request->get_param('seo_title');
    if ($seo_title !== null) {
        if (empty($seo_title)) {
            delete_post_meta($post_id, '_seopigeon_title');
        } else {
            update_post_meta($post_id, '_seopigeon_title', sanitize_text_field($seo_title));
        }
    }
    
    // Save SEO description
    $seo_description = $request->get_param('seo_description');
    if ($seo_description !== null) {
        if (empty($seo_description)) {
            delete_post_meta($post_id, '_seopigeon_description');
        } else {
            update_post_meta($post_id, '_seopigeon_description', sanitize_textarea_field($seo_description));
        }
    }
    
    // Save Open Graph data
    $og_title = $request->get_param('og_title');
    if ($og_title !== null) {
        if (empty($og_title)) {
            delete_post_meta($post_id, '_seopigeon_og_title');
        } else {
            update_post_meta($post_id, '_seopigeon_og_title', sanitize_text_field($og_title));
        }
    }
    
    $og_description = $request->get_param('og_description');
    if ($og_description !== null) {
        if (empty($og_description)) {
            delete_post_meta($post_id, '_seopigeon_og_description');
        } else {
            update_post_meta($post_id, '_seopigeon_og_description', sanitize_textarea_field($og_description));
        }
    }
    
    $og_image = $request->get_param('og_image');
    if ($og_image !== null) {
        if (empty($og_image)) {
            delete_post_meta($post_id, '_seopigeon_og_image');
        } else {
            update_post_meta($post_id, '_seopigeon_og_image', esc_url_raw($og_image));
        }
    }
    
    // Save Twitter Card data
    $twitter_title = $request->get_param('twitter_title');
    if ($twitter_title !== null) {
        if (empty($twitter_title)) {
            delete_post_meta($post_id, '_seopigeon_twitter_title');
        } else {
            update_post_meta($post_id, '_seopigeon_twitter_title', sanitize_text_field($twitter_title));
        }
    }
    
    $twitter_description = $request->get_param('twitter_description');
    if ($twitter_description !== null) {
        if (empty($twitter_description)) {
            delete_post_meta($post_id, '_seopigeon_twitter_description');
        } else {
            update_post_meta($post_id, '_seopigeon_twitter_description', sanitize_textarea_field($twitter_description));
        }
    }
    
    $twitter_image = $request->get_param('twitter_image');
    if ($twitter_image !== null) {
        if (empty($twitter_image)) {
            delete_post_meta($post_id, '_seopigeon_twitter_image');
        } else {
            update_post_meta($post_id, '_seopigeon_twitter_image', esc_url_raw($twitter_image));
        }
    }
    
    return [
        'success' => true,
        'message' => 'SEO analysis saved successfully',
        'post_id' => $post_id
    ];
}
