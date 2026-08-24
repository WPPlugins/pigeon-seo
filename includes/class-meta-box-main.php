<?php
/**
 * Meta Box Main Class
 * 
 * Main orchestrator for SEO Meta Box functionality.
 * Replaces the monolithic meta-box.php file.
 * 
 * @package SEOPigeon
 * @since 1.1.5
 */

if (!defined('ABSPATH')) exit;

class SEOPigeon_Meta_Box_Main {
    
    /**
     * Post types that support SEO meta box
     */
    private static $post_types = ['post', 'page', 'product'];
    
    /**
     * Initialize meta box functionality
     */
    public static function init() {
        add_action('add_meta_boxes', [__CLASS__, 'register_meta_box']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_assets']);

        // Initialize sub-components
        SEOPigeon_Meta_Saver::init();
        SEOPigeon_Meta_Frontend::init();
    }
    
    /**
     * Register meta box for supported post types
     */
    public static function register_meta_box() {
        $default_types = function_exists('seopigeon_get_meta_desc_post_types')
            ? array_values(seopigeon_get_meta_desc_post_types())
            : self::$post_types;
        $post_types = apply_filters('seopigeon_meta_box_post_types', $default_types);
        
        foreach ($post_types as $post_type) {
            add_meta_box(
                'seopigeon_meta_box',
                __('Pigeon SEO', 'pigeon-seo'),
                [__CLASS__, 'render_meta_box'],
                $post_type,
                'normal',
                'high'
            );
        }
    }
    
    /**
     * Render the meta box
     * 
     * @param WP_Post $post
     */
    public static function render_meta_box($post) {
        // Create nonce
        wp_nonce_field('seopigeon_meta_box_nonce', 'seopigeon_nonce');
        
        // Get post data
        $data = self::get_post_data($post);
        
        // Get SEO analysis
        $analysis = SEOPigeon_SEO_Analyzer::analyze(
            $post->ID,
            $data['seo_title'],
            $data['seo_desc'],
            $data['focus_keyword']
        );
        
        // Include template
        include SEOPIGEON_PLUGIN_DIR . 'templates/meta-box-template.php';
    }
    
    /**
     * Get all post data for meta box
     * 
     * @param WP_Post $post
     * @return array
     */
    private static function get_post_data($post) {
        $post_id = $post->ID;
        
        // Get meta values
        $seo_title = get_post_meta($post_id, '_seopigeon_title', true);
        $seo_desc = get_post_meta($post_id, '_seopigeon_description', true);
        $focus_keyword = get_post_meta($post_id, '_seopigeon_focus_keyword', true);
        
        $og_title = get_post_meta($post_id, '_seopigeon_og_title', true);
        $og_desc = get_post_meta($post_id, '_seopigeon_og_description', true);
        $og_image = get_post_meta($post_id, '_seopigeon_og_image', true);
        
        $twitter_title = get_post_meta($post_id, '_seopigeon_twitter_title', true);
        $twitter_desc = get_post_meta($post_id, '_seopigeon_twitter_description', true);
        $twitter_image = get_post_meta($post_id, '_seopigeon_twitter_image', true);
        
        $robots_index = get_post_meta($post_id, '_seopigeon_robots_index', true) ?: 'index';
        $robots_follow = get_post_meta($post_id, '_seopigeon_robots_follow', true) ?: 'follow';
        $canonical_url = get_post_meta($post_id, '_seopigeon_canonical', true);
        
        // Determine default schema type based on post type
        $default_schema = 'WebPage';
        if ($post->post_type === 'product') {
            $default_schema = 'Product';
        }
        $schema_type = get_post_meta($post_id, '_seopigeon_schema_type', true) ?: $default_schema;
        
        // Content analysis
        $content = $post->post_content;
        $word_count = str_word_count(wp_strip_all_tags($content));
        $p_tags = substr_count($content, '</p>');
        $block_paras = preg_match_all('/<!-- wp:paragraph -->/i', $content, $m) ? count($m[0]) : 0;
        $paragraphs = max($p_tags, $block_paras);
        if ($paragraphs === 0 && $word_count > 0) {
            $paragraphs = max(1, substr_count($content, "\n\n") + 1);
        }
        $reading_time = max(1, ceil($word_count / 200));
        
        // Calculate SEO Score
        $seo_analysis = SEOPigeon_SEO_Analyzer::analyze($post_id, $seo_title, $seo_desc, $focus_keyword);
        
        return [
            'post_id' => $post_id,
            'post_title' => $post->post_title,
            'post_url' => get_permalink($post_id),
            'featured_image_url' => has_post_thumbnail($post_id) ? get_the_post_thumbnail_url($post_id, 'medium') : '',
            
            'seo_title' => $seo_title,
            'seo_desc' => $seo_desc,
            'focus_keyword' => $focus_keyword,
            
            'og_title' => $og_title,
            'og_desc' => $og_desc,
            'og_image' => $og_image,
            'og_title_display' => $og_title ?: $seo_title,
            'og_desc_display' => $og_desc ?: $seo_desc,
            
            'twitter_title' => $twitter_title,
            'twitter_desc' => $twitter_desc,
            'twitter_image' => $twitter_image,
            'twitter_title_display' => $twitter_title ?: $og_title ?: $seo_title,
            'twitter_desc_display' => $twitter_desc ?: $og_desc ?: $seo_desc,
            
            'robots_index' => $robots_index,
            'robots_follow' => $robots_follow,
            'canonical_url' => $canonical_url,
            'schema_type' => $schema_type,
            
            'word_count' => $word_count,
            'paragraphs' => $paragraphs,
            'reading_time' => $reading_time,
            
            'site_name' => get_bloginfo('name'),
            'domain' => wp_parse_url(home_url(), PHP_URL_HOST),
            
            'seo_score' => $seo_analysis['score'],
            'seo_status_text' => $seo_analysis['status_text'],
        ];
    }
    
    /**
     * Enqueue admin assets
     * 
     * @param string $hook
     */
    public static function enqueue_assets($hook) {
        global $post;

        $is_taxonomy_page = in_array($hook, ['term.php', 'edit-tags.php']);
        $is_post_page = in_array($hook, ['post.php', 'post-new.php']) && is_object($post);

        if ($is_post_page) {
            $default_types = function_exists('seopigeon_get_meta_desc_post_types')
                ? array_values(seopigeon_get_meta_desc_post_types())
                : self::$post_types;
            $post_types = apply_filters('seopigeon_meta_box_post_types', $default_types);
            if (!in_array($post->post_type, $post_types)) {
                return;
            }
        } elseif (!$is_taxonomy_page) {
            return;
        }
        
        // Enqueue media uploader
        wp_enqueue_media();
        
        // Enqueue meta box CSS
        wp_enqueue_style(
            'seopigeon-meta-box',
            SEOPIGEON_PLUGIN_URL . 'assets/css/meta-box.css',
            [],
            SEOPIGEON_VERSION
        );
        
        // Enqueue meta box JS
        wp_enqueue_script(
            'seopigeon-meta-box',
            SEOPIGEON_PLUGIN_URL . 'assets/js/meta-box.js',
            ['jquery'],
            SEOPIGEON_VERSION,
            true
        );
        
        /*
         * The meta box script reads spMetaTemplateData. It used to be printed
         * next to the script itself, from inside the template — too late for
         * either to survive, which is why the screen rendered unstyled and
         * unresponsive. It belongs on the handle that carries the script.
         */
        wp_localize_script('seopigeon-meta-box', 'spMetaTemplateData', [
            'postId'     => is_object($post) ? (int) $post->ID : 0,
            'postTitle'  => is_object($post) ? $post->post_title : '',
            'siteTitle'  => get_bloginfo('name'),
            'tagline'    => get_bloginfo('description'),
            'year'       => gmdate('Y'),
            'month'      => gmdate('F'),
            'nonce'      => wp_create_nonce('seopigeon_ai_nonce'),
            'aiIconHtml' => '<img src="' . esc_url(SEOPIGEON_PLUGIN_URL . 'assets/seopigeon-ai-icon.svg') . '" alt="" class="seopigeon-ai-icon" width="12" height="12">',

            // The gate that actually decides this lives in inc/ai_gate.php and
            // answers on the server; these three only let the button explain
            // itself before it asks a question it already knows the answer to.
            // wp_localize_script() casts to string, so a bare false would arrive
            // as "" and read as an absent value rather than a decided one.
            'aiEnabled'       => (function_exists('seopigeon_ai_enabled') && seopigeon_ai_enabled()) ? '1' : '',
            'aiUpgradeUrl'    => function_exists('seopigeon_ai_upgrade_url') ? seopigeon_ai_upgrade_url() : '',
            'aiUpgradeLabel'  => __('See Premium', 'pigeon-seo'),
            'aiLockedMessage' => function_exists('seopigeon_ai_locked_message') ? seopigeon_ai_locked_message() : '',
        ]);

        // Localize script
        wp_localize_script('seopigeon-meta-box', 'seopigeonMetaBox', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('seopigeon_ai_nonce'),
            'postId' => is_object($post) ? $post->ID : 0,
            'postTitle' => is_object($post) ? $post->post_title : '',
            'strings' => [
                'generating' => __('Generating...', 'pigeon-seo'),
                'error' => __('Error', 'pigeon-seo'),
                'insufficientCredits' => __('Insufficient credits', 'pigeon-seo'),
            ]
        ]);
    }
}
