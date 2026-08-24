<?php
/**
 * Meta Saver Class
 * 
 * Handles saving of SEO meta box data.
 * 
 * @package SEOPigeon
 * @since 1.1.5
 */

if (!defined('ABSPATH')) exit;

class SEOPigeon_Meta_Saver {
    
    /**
     * Meta fields configuration
     */
    private static $fields = [
        'seopigeon_title' => [
            'meta_key' => '_seopigeon_title', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
            'sanitize' => 'sanitize_text_field',
        ],
        'seopigeon_description' => [
            'meta_key' => '_seopigeon_description', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
            'sanitize' => 'sanitize_textarea_field',
        ],
        'seopigeon_focus_keyword' => [
            'meta_key' => '_seopigeon_focus_keyword', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
            'sanitize' => 'sanitize_text_field',
        ],
        'seopigeon_og_title' => [
            'meta_key' => '_seopigeon_og_title', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
            'sanitize' => 'sanitize_text_field',
        ],
        'seopigeon_og_description' => [
            'meta_key' => '_seopigeon_og_description', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
            'sanitize' => 'sanitize_textarea_field',
        ],
        'seopigeon_og_image' => [
            'meta_key' => '_seopigeon_og_image', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
            'sanitize' => 'esc_url_raw',
        ],
        'seopigeon_twitter_title' => [
            'meta_key' => '_seopigeon_twitter_title', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
            'sanitize' => 'sanitize_text_field',
        ],
        'seopigeon_twitter_description' => [
            'meta_key' => '_seopigeon_twitter_description', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
            'sanitize' => 'sanitize_textarea_field',
        ],
        'seopigeon_twitter_image' => [
            'meta_key' => '_seopigeon_twitter_image', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
            'sanitize' => 'esc_url_raw',
        ],
        'seopigeon_canonical' => [
            'meta_key' => '_seopigeon_canonical', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
            'sanitize' => 'esc_url_raw',
        ],
        'seopigeon_schema_type' => [
            'meta_key' => '_seopigeon_schema_type', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
            'sanitize' => 'sanitize_text_field',
            'default' => 'WebPage',
        ],
    ];
    
    /**
     * Robots fields with special handling
     */
    private static $robots_fields = [
        'seopigeon_robots_index' => '_seopigeon_robots_index',
        'seopigeon_robots_follow' => '_seopigeon_robots_follow',
    ];
    
    /**
     * Initialize save handler
     */
    public static function init() {
        add_action('save_post', [__CLASS__, 'save'], 10, 2);
    }
    
    /**
     * Save meta box data
     * 
     * @param int $post_id
     * @param WP_Post $post
     */
    public static function save($post_id, $post) {
        // Check nonce
        if (!isset($_POST['seopigeon_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['seopigeon_nonce'])), 'seopigeon_meta_box_nonce')) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
            return;
        }
        
        // Check autosave
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        // Check permissions
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        // Save regular fields
        foreach (self::$fields as $field_name => $config) {
            if (isset($_POST[$field_name])) {
                $value = call_user_func($config['sanitize'], wp_unslash($_POST[$field_name])); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash

                if (empty($value)) {
                    delete_post_meta($post_id, $config['meta_key']);
                } else {
                    update_post_meta($post_id, $config['meta_key'], $value);
                }
            }
        }

        // Save schema checkboxes
        foreach (['seopigeon_has_faq', 'seopigeon_has_service', 'seopigeon_has_reviews'] as $cb) {
            $meta_key = '_' . $cb;
            if (!empty($_POST[$cb])) {
                update_post_meta($post_id, $meta_key, '1');
            } else {
                delete_post_meta($post_id, $meta_key);
            }
        }

        // Save robots fields with special handling
        self::save_robots_fields($post_id);
    }

    /**
     * Save robots meta fields
     * 
     * @param int $post_id
     */
    private static function save_robots_fields($post_id) {
        // Index
        if (isset($_POST['seopigeon_robots_index'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
            $value = sanitize_text_field(wp_unslash($_POST['seopigeon_robots_index'])); // phpcs:ignore WordPress.Security.NonceVerification.Missing
            if ($value === 'noindex') {
                update_post_meta($post_id, '_seopigeon_robots_index', 'noindex');
            } else {
                delete_post_meta($post_id, '_seopigeon_robots_index');
            }
        }
        
        // Follow
        if (isset($_POST['seopigeon_robots_follow'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
            $value = sanitize_text_field(wp_unslash($_POST['seopigeon_robots_follow'])); // phpcs:ignore WordPress.Security.NonceVerification.Missing
            if ($value === 'nofollow') {
                update_post_meta($post_id, '_seopigeon_robots_follow', 'nofollow');
            } else {
                delete_post_meta($post_id, '_seopigeon_robots_follow');
            }
        }
    }
    
    /**
     * Get meta value for a post
     * 
     * @param int $post_id
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public static function get_meta($post_id, $key, $default = '') {
        $value = get_post_meta($post_id, $key, true);
        return $value !== '' ? $value : $default;
    }
    
    /**
     * Delete all SEO meta for a post
     * 
     * @param int $post_id
     */
    public static function delete_all_meta($post_id) {
        foreach (self::$fields as $config) {
            delete_post_meta($post_id, $config['meta_key']);
        }
        
        foreach (self::$robots_fields as $meta_key) {
            delete_post_meta($post_id, $meta_key);
        }
    }
}
