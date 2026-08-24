<?php
/**
 * Post Type Settings Class
 * 
 * Handles post type specific SEO settings and their application
 * to individual posts.
 * 
 * @package SEOPigeon
 * @since 1.1.5
 */

if (!defined('ABSPATH')) exit;

class SEOPigeon_Post_Type_Settings {
    
    /**
     * Default settings for a post type
     */
    private static $default_settings = [
        'enabled' => true,
        'enableMetaBox' => true,
        'enableSitemap' => true,
        'titleTemplate' => '%post_title% | %site_name%',
        'descriptionTemplate' => '',
        'autoGenerate' => false,
        'showInSearch' => true,
        'seoTitle' => '%post_title% %sep% %site_name%',
        'metaDescription' => '',
        'socialImage' => '',
        'socialTitle' => '%post_title%',
        'socialDescription' => '%post_excerpt%',
        'schemaType' => 'WebPage',
        'articleType' => 'Article',
        'enableSeoControls' => true
    ];
    
    /**
     * Initialize hooks
     */
    public static function init() {
        // Filter meta box display based on post type settings
        add_filter('seopigeon_show_meta_box', [__CLASS__, 'filter_meta_box_display'], 10, 2);
        
        // Auto-populate SEO fields on post save if empty
        add_action('save_post', [__CLASS__, 'auto_populate_seo_fields'], 20, 2);
        
        // Apply post type title template to document title
        add_filter('pre_get_document_title', [__CLASS__, 'apply_title_template'], 20);
        
        // Apply post type meta description
        add_action('wp_head', [__CLASS__, 'apply_meta_description'], 1);
        
        // Apply post type schema
        add_filter('seopigeon_schema_type', [__CLASS__, 'apply_schema_type'], 10, 2);
    }
    
    /**
     * Get settings for a post type
     * 
     * @param string $post_type
     * @return array
     */
    public static function get_settings($post_type) {
        $all_settings = get_option('seopigeon_post_types', []);
        $settings = isset($all_settings[$post_type]) ? $all_settings[$post_type] : [];
        
        return wp_parse_args($settings, self::$default_settings);
    }
    
    /**
     * Check if post type should show meta box
     * 
     * @param bool $show
     * @param string $post_type
     * @return bool
     */
    public static function filter_meta_box_display($show, $post_type) {
        $settings = self::get_settings($post_type);
        
        // Don't show if SEO controls are disabled for this post type
        if (!$settings['enableSeoControls']) {
            return false;
        }
        
        // Don't show if post type is not enabled
        if (!$settings['enabled']) {
            return false;
        }
        
        return $show;
    }
    
    /**
     * Auto-populate SEO fields based on post type templates
     * 
     * @param int $post_id
     * @param WP_Post $post
     */
    public static function auto_populate_seo_fields($post_id, $post) {
        // Skip autosaves
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        // Skip revisions
        if (wp_is_post_revision($post_id)) {
            return;
        }
        
        // Get post type settings
        $settings = self::get_settings($post->post_type);
        
        // Skip if auto-generate is not enabled
        if (!$settings['autoGenerate']) {
            return;
        }
        
        // Only process published posts
        if ($post->post_status !== 'publish') {
            return;
        }
        
        // Generate SEO title if empty
        $current_title = get_post_meta($post_id, '_seopigeon_title', true);
        if (empty($current_title) && !empty($settings['seoTitle'])) {
            $seo_title = self::replace_variables($settings['seoTitle'], $post);
            update_post_meta($post_id, '_seopigeon_title', $seo_title);
        }
        
        // Generate meta description if empty
        $current_desc = get_post_meta($post_id, '_seopigeon_description', true);
        if (empty($current_desc) && !empty($settings['metaDescription'])) {
            $meta_desc = self::replace_variables($settings['metaDescription'], $post);
            update_post_meta($post_id, '_seopigeon_description', $meta_desc);
        }
        
        // Generate social title if empty
        $current_social_title = get_post_meta($post_id, '_seopigeon_og_title', true);
        if (empty($current_social_title) && !empty($settings['socialTitle'])) {
            $social_title = self::replace_variables($settings['socialTitle'], $post);
            update_post_meta($post_id, '_seopigeon_og_title', $social_title);
        }
        
        // Generate social description if empty
        $current_social_desc = get_post_meta($post_id, '_seopigeon_og_description', true);
        if (empty($current_social_desc) && !empty($settings['socialDescription'])) {
            $social_desc = self::replace_variables($settings['socialDescription'], $post);
            update_post_meta($post_id, '_seopigeon_og_description', $social_desc);
        }
        
        // Set social image if configured and empty
        $current_social_image = get_post_meta($post_id, '_seopigeon_og_image', true);
        if (empty($current_social_image) && !empty($settings['socialImage'])) {
            update_post_meta($post_id, '_seopigeon_og_image', $settings['socialImage']);
        }
        
        // Set schema type if configured
        if (!empty($settings['schemaType'])) {
            update_post_meta($post_id, '_seopigeon_schema_type', $settings['schemaType']);
        }
    }
    
    /**
     * Apply title template to document title
     * 
     * @param string $title
     * @return string
     */
    public static function apply_title_template($title) {
        if (!is_singular()) {
            return $title;
        }
        
        $post = get_queried_object();
        if (!$post || !is_a($post, 'WP_Post')) {
            return $title;
        }
        
        // If post has custom SEO title, use it
        $custom_title = get_post_meta($post->ID, '_seopigeon_title', true);
        if (!empty($custom_title)) {
            return SEOPigeon_Meta_Frontend::resolve_vars($custom_title, $post->ID);
        }
        
        // Otherwise apply post type template
        $settings = self::get_settings($post->post_type);
        if (!empty($settings['seoTitle'])) {
            return self::replace_variables($settings['seoTitle'], $post);
        }
        
        return $title;
    }
    
    /**
     * Apply meta description from post type settings
     */
    public static function apply_meta_description() {
        if (!is_singular()) {
            return;
        }
        
        $post = get_queried_object();
        if (!$post || !is_a($post, 'WP_Post')) {
            return;
        }
        
        // If post already has meta description, don't override
        $current_desc = get_post_meta($post->ID, '_seopigeon_description', true);
        if (!empty($current_desc)) {
            return;
        }
        
        // Apply post type meta description template
        $settings = self::get_settings($post->post_type);
        if (!empty($settings['metaDescription'])) {
            $meta_desc = self::replace_variables($settings['metaDescription'], $post);
            echo '<meta name="description" content="' . esc_attr($meta_desc) . '" />' . "\n";
        }
    }
    
    /**
     * Apply schema type from post type settings
     * 
     * @param string $schema_type
     * @param int $post_id
     * @return string
     */
    public static function apply_schema_type($schema_type, $post_id) {
        $post = get_post($post_id);
        if (!$post) {
            return $schema_type;
        }
        
        // If post has custom schema type, use it
        $custom_schema = get_post_meta($post_id, '_seopigeon_schema_type', true);
        if (!empty($custom_schema)) {
            return $custom_schema;
        }
        
        // Otherwise apply post type schema
        $settings = self::get_settings($post->post_type);
        if (!empty($settings['schemaType'])) {
            return $settings['schemaType'];
        }
        
        return $schema_type;
    }
    
    /**
     * Replace variables in template
     * 
     * @param string $template
     * @param WP_Post $post
     * @return string
     */
    public static function replace_variables($template, $post) {
        if (empty($template) || !$post) {
            return $template;
        }
        
        $replacements = [
            '%post_title%' => $post->post_title,
            '%site_name%' => get_bloginfo('name'),
            '%sep%' => '-',
            '%post_date%' => get_the_date('', $post),
            '%post_excerpt%' => wp_trim_words($post->post_content, 30, ''),
            '%author%' => get_the_author_meta('display_name', $post->post_author),
        ];
        
        // Add category if exists
        $categories = get_the_category($post->ID);
        if (!empty($categories)) {
            $replacements['%category%'] = $categories[0]->name;
        } else {
            $replacements['%category%'] = '';
        }
        
        // Apply replacements
        $result = str_replace(
            array_keys($replacements),
            array_values($replacements),
            $template
        );
        
        // Clean up extra spaces
        $result = preg_replace('/\s+/', ' ', $result);
        $result = trim($result);
        
        return $result;
    }
    
    /**
     * Check if post type should be indexed
     * 
     * @param string $post_type
     * @return bool
     */
    public static function should_index($post_type) {
        $settings = self::get_settings($post_type);
        return $settings['showInSearch'];
    }
    
    /**
     * Get social meta for a post
     * 
     * @param int $post_id
     * @return array
     */
    public static function get_social_meta($post_id) {
        $post = get_post($post_id);
        if (!$post) {
            return [];
        }
        
        $settings = self::get_settings($post->post_type);
        
        // Check for custom values first
        $og_title = get_post_meta($post_id, '_seopigeon_og_title', true);
        $og_desc = get_post_meta($post_id, '_seopigeon_og_description', true);
        $og_image = get_post_meta($post_id, '_seopigeon_og_image', true);
        
        // Fall back to templates
        if (empty($og_title) && !empty($settings['socialTitle'])) {
            $og_title = self::replace_variables($settings['socialTitle'], $post);
        }
        
        if (empty($og_desc) && !empty($settings['socialDescription'])) {
            $og_desc = self::replace_variables($settings['socialDescription'], $post);
        }
        
        if (empty($og_image) && !empty($settings['socialImage'])) {
            $og_image = $settings['socialImage'];
        }
        
        return [
            'title' => $og_title,
            'description' => $og_desc,
            'image' => $og_image
        ];
    }
}

// Initialize
add_action('plugins_loaded', function() {
    SEOPigeon_Post_Type_Settings::init();
});
