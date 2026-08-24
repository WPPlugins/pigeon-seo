<?php
/**
 * Pigeon SEO - Taxonomy Meta
 * 
 * @package SEO_Pigeon
 * @since 1.2.0
 */

if (!defined('ABSPATH')) exit;

/**
 * Taxonomy Meta Class
 */
class SEOPigeon_Taxonomy_Meta {
    
    private static $instance = null;
    
    // Meta keys mapping
    private $meta_keys = [
        'title' => '_seopigeon_title',
        'description' => '_seopigeon_description',
        'focus_keyword' => '_seopigeon_focus_keyword',
        'og_title' => '_seopigeon_og_title',
        'og_description' => '_seopigeon_og_description',
        'og_image' => '_seopigeon_og_image',
        'twitter_title' => '_seopigeon_twitter_title',
        'twitter_description' => '_seopigeon_twitter_description',
        'twitter_image' => '_seopigeon_twitter_image',
        'canonical' => '_seopigeon_canonical',
        'robots_index' => '_seopigeon_robots_index',
        'robots_follow' => '_seopigeon_robots_follow',
        'schema_type' => '_seopigeon_schema_type',
        'noindex' => '_seopigeon_noindex',
    ];
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->init();
    }
    
    private function init() {
        // Register hooks on admin_init to ensure we're in admin
        add_action('admin_init', [$this, 'register_hooks'], 10);
    }
    
    /**
     * Register hooks for enabled taxonomies
     */
    public function register_hooks() {
        // Get all public taxonomies so SEO fields appear everywhere
        $all_public = get_taxonomies(['public' => true], 'names');
        $indexed = class_exists('SEOPigeon_Settings') ? SEOPigeon_Settings::get_indexed_taxonomies() : [];
        $taxonomies = array_unique(array_merge($indexed, array_values($all_public)));

        // Ensure we have at least the default taxonomies
        if (empty($taxonomies)) {
            $taxonomies = ['category', 'post_tag'];
        }
        
        foreach ($taxonomies as $taxonomy) {
            if (!taxonomy_exists($taxonomy)) {
                continue;
            }
            
            // Check if SEO controls are enabled for this taxonomy
            if (class_exists('SEOPigeon_Taxonomy_Settings')) {
                $settings = SEOPigeon_Taxonomy_Settings::get_settings($taxonomy);
                if (!$settings['enableSeoControls']) {
                    continue;
                }
            }
            
            // Add form fields - use higher priority to avoid conflicts
            add_action("{$taxonomy}_add_form_fields", [$this, 'add_form_fields'], 99, 1);
            add_action("{$taxonomy}_edit_form_fields", [$this, 'edit_form_fields'], 99, 2);
            
            // Save fields
            add_action("created_{$taxonomy}", [$this, 'save_term_meta'], 10, 3);
            add_action("edited_{$taxonomy}", [$this, 'save_term_meta'], 10, 3);
            
            // Add columns to taxonomy list
            add_filter("manage_edit-{$taxonomy}_columns", [$this, 'add_columns'], 10);
            add_filter("manage_{$taxonomy}_custom_column", [$this, 'render_columns'], 10, 3);
        }
    }
    
    /**
     * Add form fields (new term)
     */
    public function add_form_fields($taxonomy) {
        // Prepare data for new term
        $data = [
            'term_id' => 0,
            'term_name' => '',
            'term_description' => '',
            'term_url' => '#',
            'taxonomy' => $taxonomy,
            'taxonomy_label' => $this->get_taxonomy_label($taxonomy),
            'seo_title' => '',
            'seo_desc' => '',
            'focus_keyword' => '',
            'og_title' => '',
            'og_desc' => '',
            'og_image' => '',
            'twitter_title' => '',
            'twitter_desc' => '',
            'twitter_image' => '',
            'robots_index' => 'index',
            'robots_follow' => 'follow',
            'canonical_url' => '',
            'schema_type' => 'CollectionPage',
            'site_name' => get_bloginfo('name'),
            'domain' => wp_parse_url(home_url(), PHP_URL_HOST),
            'seo_score' => 0,
            'seo_status_text' => 'Needs Improvement',
        ];
        
        // Include the template
        $template_file = SEOPIGEON_PLUGIN_DIR . 'templates/taxonomy-meta-box.php';
        if (file_exists($template_file)) {
            include $template_file;
        }
    }
    
    /**
     * Edit form fields (existing term)
     */
    public function edit_form_fields($term, $taxonomy) {
        $term_id = $term->term_id;
        $meta = $this->get_term_meta($term_id);
        $term_url = get_term_link($term);
        
        // Prepare data for existing term
        $data = [
            'term_id' => $term_id,
            'term_name' => $term->name,
            'term_description' => $term->description,
            'term_url' => !is_wp_error($term_url) ? $term_url : '',
            'taxonomy' => $taxonomy,
            'taxonomy_label' => $this->get_taxonomy_label($taxonomy),
            'seo_title' => $meta['title'],
            'seo_desc' => $meta['description'],
            'focus_keyword' => $meta['focus_keyword'],
            'og_title' => $meta['og_title'],
            'og_desc' => $meta['og_description'],
            'og_image' => $meta['og_image'],
            'twitter_title' => $meta['twitter_title'],
            'twitter_desc' => $meta['twitter_description'],
            'twitter_image' => $meta['twitter_image'],
            'robots_index' => $meta['robots_index'] ?: 'index',
            'robots_follow' => $meta['robots_follow'] ?: 'follow',
            'canonical_url' => $meta['canonical'],
            'schema_type' => $meta['schema_type'] ?: 'CollectionPage',
            'site_name' => get_bloginfo('name'),
            'domain' => wp_parse_url(home_url(), PHP_URL_HOST),
        ];
        
        // Calculate SEO score
        $analysis = SEOPigeon_SEO_Analyzer::analyze(0, $data['seo_title'], $data['seo_desc'], $data['focus_keyword']);
        $data['seo_score'] = $analysis['score'];
        $data['seo_status_text'] = $analysis['status_text'];
        
        // Include the template
        $template_file = SEOPIGEON_PLUGIN_DIR . 'templates/taxonomy-meta-box.php';
        if (file_exists($template_file)) {
            include $template_file;
        }
    }
    
    /**
     * Get taxonomy label
     */
    private function get_taxonomy_label($taxonomy) {
        $tax_obj = get_taxonomy($taxonomy);
        return $tax_obj ? $tax_obj->label : $taxonomy;
    }
    
    /**
     * Save term meta
     */
    public function save_term_meta($term_id, $tt_id, $taxonomy) {
        // Verify nonce
        if (!isset($_POST['seopigeon_taxonomy_nonce']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['seopigeon_taxonomy_nonce'])), 'seopigeon_save_taxonomy_meta')) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
            return;
        }

        // Check capability
        $tax_obj = get_taxonomy($taxonomy);
        $cap = $tax_obj ? $tax_obj->cap->edit_terms : 'manage_categories';
        if (!current_user_can($cap)) {
            return;
        }

        // Check if taxonomy is enabled
        if (!SEOPigeon_Settings::is_taxonomy_indexed($taxonomy)) {
            return;
        }
        
        // Save all fields
        $fields = [
            'title' => ['key' => 'seopigeon_title', 'sanitize' => 'sanitize_text_field'],
            'description' => ['key' => 'seopigeon_description', 'sanitize' => 'sanitize_textarea_field'],
            'focus_keyword' => ['key' => 'seopigeon_focus_keyword', 'sanitize' => 'sanitize_text_field'],
            'og_title' => ['key' => 'seopigeon_og_title', 'sanitize' => 'sanitize_text_field'],
            'og_description' => ['key' => 'seopigeon_og_description', 'sanitize' => 'sanitize_textarea_field'],
            'og_image' => ['key' => 'seopigeon_og_image', 'sanitize' => 'esc_url_raw'],
            'twitter_title' => ['key' => 'seopigeon_twitter_title', 'sanitize' => 'sanitize_text_field'],
            'twitter_description' => ['key' => 'seopigeon_twitter_description', 'sanitize' => 'sanitize_textarea_field'],
            'twitter_image' => ['key' => 'seopigeon_twitter_image', 'sanitize' => 'esc_url_raw'],
            'canonical' => ['key' => 'seopigeon_canonical', 'sanitize' => 'esc_url_raw'],
            'robots_index' => ['key' => 'seopigeon_robots_index', 'sanitize' => 'sanitize_text_field'],
            'robots_follow' => ['key' => 'seopigeon_robots_follow', 'sanitize' => 'sanitize_text_field'],
            'schema_type' => ['key' => 'seopigeon_schema_type', 'sanitize' => 'sanitize_text_field'],
        ];
        
        foreach ($fields as $meta_key => $field) {
            if (isset($_POST[$field['key']])) {
                $value = call_user_func($field['sanitize'], wp_unslash($_POST[$field['key']])); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash
                update_term_meta($term_id, $this->meta_keys[$meta_key], $value);
            }
        }
        
        // Legacy noindex field
        update_term_meta($term_id, $this->meta_keys['noindex'], isset($_POST['seopigeon_robots_index']) && $_POST['seopigeon_robots_index'] === 'noindex' ? '1' : '');
        
        do_action('seopigeon_after_save_taxonomy_meta', $term_id, $taxonomy);
    }
    
    /**
     * Get term meta
     */
    public function get_term_meta($term_id) {
        $meta = [];
        
        foreach ($this->meta_keys as $key => $meta_key) {
            $meta[$key] = get_term_meta($term_id, $meta_key, true);
        }
        
        return $meta;
    }
    
    /**
     * Add columns to taxonomy list
     */
    public function add_columns($columns) {
        $new_columns = [];
        
        foreach ($columns as $key => $value) {
            $new_columns[$key] = $value;
            if ($key === 'name') {
                $new_columns['seopigeon_title'] = 'SEO Title';
                $new_columns['seopigeon_noindex'] = 'No Index';
            }
        }
        
        return $new_columns;
    }
    
    /**
     * Render column content
     */
    public function render_columns($content, $column_name, $term_id) {
        if ($column_name === 'seopigeon_title') {
            $title = get_term_meta($term_id, $this->meta_keys['title'], true);
            if (empty($title)) {
                return '<span style="color: #999; font-style: italic;">—</span>';
            }
            return esc_html(wp_trim_words($title, 10));
        }
        
        if ($column_name === 'seopigeon_noindex') {
            $noindex = get_term_meta($term_id, $this->meta_keys['noindex'], true);
            $robots_index = get_term_meta($term_id, $this->meta_keys['robots_index'], true);
            $is_noindex = $noindex || $robots_index === 'noindex';
            return $is_noindex ? '<span style="color: #dc3232;">●</span> Yes' : '<span style="color: #999;">—</span>';
        }
        
        return $content;
    }
    
    /**
     * Get SEO title for term
     */
    public function get_term_title($term_id, $default = '') {
        $title = get_term_meta($term_id, $this->meta_keys['title'], true);
        return $title ?: $default;
    }
    
    /**
     * Get meta description for term
     */
    public function get_term_description($term_id, $default = '') {
        $description = get_term_meta($term_id, $this->meta_keys['description'], true);
        return $description ?: $default;
    }
    
    /**
     * Check if term is set to noindex
     */
    public function is_term_noindex($term_id) {
        $noindex = get_term_meta($term_id, $this->meta_keys['noindex'], true);
        $robots_index = get_term_meta($term_id, $this->meta_keys['robots_index'], true);
        return $noindex === '1' || $robots_index === 'noindex';
    }
    
    /**
     * Get social meta for term
     */
    public function get_social_meta($term_id) {
        return [
            'title' => get_term_meta($term_id, $this->meta_keys['og_title'], true),
            'description' => get_term_meta($term_id, $this->meta_keys['og_description'], true),
            'image' => get_term_meta($term_id, $this->meta_keys['og_image'], true),
        ];
    }
}
