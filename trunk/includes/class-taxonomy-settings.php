<?php
/**
 * Taxonomy Settings Class
 * 
 * Handles taxonomy specific SEO settings and their application
 * to term archive pages.
 * 
 * @package SEOPigeon
 * @since 1.1.5
 */

if (!defined('ABSPATH')) exit;

class SEOPigeon_Taxonomy_Settings {
    
    /**
     * Default settings for a taxonomy
     */
    private static $default_settings = [
        'showInSearch' => true,
        'seoTitle' => '%term_name% %sep% %site_name%',
        'metaDescription' => '%term_description%',
        'socialImage' => '',
        'socialTitle' => '%term_name%',
        'socialDescription' => '%term_description%',
        'schemaType' => 'CollectionPage',
        'enableSeoControls' => true
    ];
    
    /**
     * Initialize hooks
     */
    public static function init() {
        // Filter meta box display based on taxonomy settings
        add_filter('seopigeon_taxonomy_meta_box_enabled', [__CLASS__, 'filter_meta_box_display'], 10, 2);
        
        // Apply taxonomy title template to document title
        add_filter('pre_get_document_title', [__CLASS__, 'apply_title_template'], 25);
        
        // Apply taxonomy meta description
        add_action('wp_head', [__CLASS__, 'apply_meta_description'], 2);
        
        // Apply robots meta
        add_action('wp_head', [__CLASS__, 'apply_robots_meta'], 1);
        
        // Add noindex to hidden taxonomies
        add_filter('seopigeon_taxonomy_robots', [__CLASS__, 'filter_robots'], 10, 2);
    }
    
    /**
     * Get settings for a taxonomy
     * 
     * @param string $taxonomy
     * @return array
     */
    public static function get_settings($taxonomy) {
        $all_settings = get_option('seopigeon_taxonomy_settings', []);
        $settings = isset($all_settings[$taxonomy]) ? $all_settings[$taxonomy] : [];
        
        return wp_parse_args($settings, self::$default_settings);
    }
    
    /**
     * Check if taxonomy should show meta box
     * 
     * @param bool $enabled
     * @param string $taxonomy
     * @return bool
     */
    public static function filter_meta_box_display($enabled, $taxonomy) {
        $settings = self::get_settings($taxonomy);
        return $settings['enableSeoControls'];
    }
    
    /**
     * Apply title template to taxonomy archive pages
     * 
     * @param string $title
     * @return string
     */
    public static function apply_title_template($title) {
        if (!is_tax() && !is_category() && !is_tag()) {
            return $title;
        }
        
        $term = get_queried_object();
        if (!$term || !is_a($term, 'WP_Term')) {
            return $title;
        }
        
        // Check if term has custom SEO title
        $custom_title = get_term_meta($term->term_id, '_seopigeon_title', true);
        if (!empty($custom_title)) {
            return SEOPigeon_Meta_Frontend::resolve_vars($custom_title);
        }
        
        // Apply taxonomy template
        $settings = self::get_settings($term->taxonomy);
        if (!empty($settings['seoTitle'])) {
            return self::replace_variables($settings['seoTitle'], $term);
        }
        
        return $title;
    }
    
    /**
     * Apply meta description for taxonomy archives
     */
    public static function apply_meta_description() {
        if (!is_tax() && !is_category() && !is_tag()) {
            return;
        }
        
        $term = get_queried_object();
        if (!$term || !is_a($term, 'WP_Term')) {
            return;
        }
        
        // Check if term has custom meta description
        $custom_desc = get_term_meta($term->term_id, '_seopigeon_description', true);
        if (!empty($custom_desc)) {
            echo '<meta name="description" content="' . esc_attr($custom_desc) . '" />' . "\n";
            return;
        }
        
        // Apply taxonomy template
        $settings = self::get_settings($term->taxonomy);
        if (!empty($settings['metaDescription'])) {
            $meta_desc = self::replace_variables($settings['metaDescription'], $term);
            echo '<meta name="description" content="' . esc_attr($meta_desc) . '" />' . "\n";
        }
    }
    
    /**
     * Apply robots meta for taxonomy archives
     */
    public static function apply_robots_meta() {
        if (!is_tax() && !is_category() && !is_tag()) {
            return;
        }
        
        $term = get_queried_object();
        if (!$term || !is_a($term, 'WP_Term')) {
            return;
        }
        
        $settings = self::get_settings($term->taxonomy);
        
        // Check term-specific robots setting
        $robots_index = get_term_meta($term->term_id, '_seopigeon_noindex', true);
        
        if ($robots_index === '1' || !$settings['showInSearch']) {
            echo '<meta name="robots" content="noindex, follow" />' . "\n";
        }
    }
    
    /**
     * Filter robots for taxonomy pages
     * 
     * @param array $robots
     * @param WP_Term $term
     * @return array
     */
    public static function filter_robots($robots, $term) {
        $settings = self::get_settings($term->taxonomy);
        
        if (!$settings['showInSearch']) {
            $robots['index'] = 'noindex';
        }
        
        return $robots;
    }
    
    /**
     * Replace variables in template
     * 
     * @param string $template
     * @param WP_Term $term
     * @return string
     */
    public static function replace_variables($template, $term) {
        if (empty($template) || !$term) {
            return $template;
        }
        
        $taxonomy_obj = get_taxonomy($term->taxonomy);
        
        $replacements = [
            '%term_name%' => $term->name,
            '%term_description%' => $term->description,
            '%site_name%' => get_bloginfo('name'),
            '%sep%' => '-',
            '%taxonomy%' => $taxonomy_obj ? $taxonomy_obj->label : $term->taxonomy,
        ];
        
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
     * Check if taxonomy should be indexed
     * 
     * @param string $taxonomy
     * @return bool
     */
    public static function should_index($taxonomy) {
        $settings = self::get_settings($taxonomy);
        return $settings['showInSearch'];
    }
    
    /**
     * Get social meta for a term
     * 
     * @param int $term_id
     * @param string $taxonomy
     * @return array
     */
    public static function get_social_meta($term_id, $taxonomy) {
        $term = get_term($term_id, $taxonomy);
        if (is_wp_error($term) || !$term) {
            return [];
        }
        
        $settings = self::get_settings($taxonomy);
        
        // Check for custom values first
        $og_title = get_term_meta($term_id, '_seopigeon_og_title', true);
        $og_desc = get_term_meta($term_id, '_seopigeon_og_description', true);
        $og_image = get_term_meta($term_id, '_seopigeon_og_image', true);
        
        // Fall back to templates
        if (empty($og_title) && !empty($settings['socialTitle'])) {
            $og_title = self::replace_variables($settings['socialTitle'], $term);
        }
        
        if (empty($og_desc) && !empty($settings['socialDescription'])) {
            $og_desc = self::replace_variables($settings['socialDescription'], $term);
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
    
    /**
     * Get schema type for taxonomy
     * 
     * @param string $taxonomy
     * @return string
     */
    public static function get_schema_type($taxonomy) {
        $settings = self::get_settings($taxonomy);
        return $settings['schemaType'] ?? 'CollectionPage';
    }
    
    /**
     * Get indexed taxonomies list
     * 
     * @return array
     */
    public static function get_indexed_taxonomies() {
        $all_settings = get_option('seopigeon_taxonomy_settings', []);
        $indexed = [];
        
        foreach ($all_settings as $taxonomy => $settings) {
            if ($settings['showInSearch'] ?? true) {
                $indexed[] = $taxonomy;
            }
        }
        
        // Default taxonomies if not set
        if (empty($indexed)) {
            $indexed = ['category', 'post_tag'];
            
            // Add WooCommerce taxonomies if WooCommerce is active
            if (class_exists('WooCommerce')) {
                $indexed[] = 'product_cat';
                $indexed[] = 'product_tag';
            }
        }
        
        return $indexed;
    }
}

// Initialize
add_action('plugins_loaded', function() {
    SEOPigeon_Taxonomy_Settings::init();
});
