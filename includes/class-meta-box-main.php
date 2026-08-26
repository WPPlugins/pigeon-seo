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
            
            'content_rules' => self::content_rules($post, $seo_title, $seo_desc, $focus_keyword),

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
        
        // The typefaces the panel is drawn in, served from this plugin rather
        // than fetched from a font service.
        wp_enqueue_style(
            'seopigeon-fonts',
            SEOPIGEON_PLUGIN_URL . 'assets/css/fonts.css',
            [],
            SEOPIGEON_VERSION
        );

        // Enqueue meta box CSS
        wp_enqueue_style(
            'seopigeon-meta-box',
            SEOPIGEON_PLUGIN_URL . 'assets/css/meta-box.css',
            ['seopigeon-fonts'],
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
            'aiIconHtml' => '<svg class="seopigeon-ai-icon" width="12" height="12" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4.967 7.748c-.045-.173-.135-.331-.261-.457-.126-.126-.284-.216-.457-.261L1.182 6.239a.5.5 0 0 1-.131-.09.5.5 0 0 1-.051-.15c0-.055.018-.108.051-.152a.5.5 0 0 1 .131-.09l2.067-.79c.173-.045.331-.135.457-.261.126-.126.216-.284.261-.457l.79-2.067a.5.5 0 0 1 .09-.132.5.5 0 0 1 .152-.051c.054 0 .107.018.15.051.044.033.076.079.09.132l.79 2.067c.045.173.135.331.261.457.126.126.284.216.457.261l2.067.79c.053.015.099.047.132.09.033.044.051.097.051.152c0 .054-.018.107-.051.15a.5.5 0 0 1-.132.09l-2.067.79c-.173.045-.331.135-.457.261a1.5 1.5 0 0 1-.457.261l-.79 2.067a.5.5 0 0 1-.09.132.5.5 0 0 1-.152.051.5.5 0 0 1-.15-.051.5.5 0 0 1-.09-.132l-.79-2.067z"/><path d="M10 1.5v2M11 2.5H9M2 8.5v1M2.5 9H1.5"/></svg>',

            // The gate that actually decides this lives in inc/ai_gate.php and
            // answers on the server; these three only let the button explain
            // itself before it asks a question it already knows the answer to.
            // wp_localize_script() casts to string, so a bare false would arrive
            // as "" and read as an absent value rather than a decided one.
            'lockIconHtml'    => '<svg class="seopigeon-lock-icon" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>',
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

    /**
     * The content-analysis rules, as Premium's panel lists them.
     *
     * Free used to show four numbers instead — word count, reading time,
     * paragraphs, and a "keyword density" that was the literal string 0.5%
     * whenever a keyword was set. These say what to do about the post.
     *
     * @param WP_Post $post
     * @param string  $seo_title
     * @param string  $seo_desc
     * @param string  $keyword
     * @return array<int, array{label: string, state: string, result: string}>
     */
    private static function content_rules($post, $seo_title, $seo_desc, $keyword) {
        $content   = (string) $post->post_content;
        $plain     = wp_strip_all_tags($content);
        $keyword   = strtolower(trim((string) $keyword));
        $words     = str_word_count($plain);
        $paragraph = '';

        if (preg_match('#<p[^>]*>(.*?)</p>#is', $content, $m)) {
            $paragraph = strtolower(wp_strip_all_tags($m[1]));
        } else {
            $paragraph = strtolower(substr($plain, 0, 300));
        }

        $uses     = $keyword === '' ? 0 : substr_count(strtolower($plain), $keyword);
        $host     = wp_parse_url(home_url(), PHP_URL_HOST);
        $links    = [];
        preg_match_all('#href="([^"]*)"#i', $content, $links);
        $internal = 0;
        $outbound = 0;

        foreach ($links[1] as $href) {
            if (preg_match('#^https?://#i', $href)) {
                if ($host && false !== strpos($href, (string) $host)) {
                    $internal++;
                } else {
                    $outbound++;
                }
            } elseif ('' !== $href && '#' !== $href[0]) {
                $internal++;
            }
        }

        $images = [];
        preg_match_all('#<img[^>]*>#i', $content, $images);
        $no_alt = 0;

        foreach ($images[0] as $img) {
            if (!preg_match('#alt="[^"]+"#i', $img)) {
                $no_alt++;
            }
        }

        $image_count = count($images[0]);
        $state = function ($ok, $warn = false) {
            return $ok ? 'good' : ($warn ? 'warn' : 'bad');
        };

        $desc_len = strlen($seo_desc);

        return [
            [
                'label'  => __('Focus keyword in the SEO title', 'pigeon-seo'),
                'state'  => $keyword === '' ? 'warn' : $state(false !== strpos(strtolower($seo_title), $keyword)),
                'result' => $keyword === ''
                    ? __('No focus keyword set', 'pigeon-seo')
                    : (false !== strpos(strtolower($seo_title), $keyword) ? __('Found', 'pigeon-seo') : __('Not in the title', 'pigeon-seo')),
            ],
            [
                'label'  => __('Focus keyword in the first paragraph', 'pigeon-seo'),
                'state'  => $keyword === '' ? 'warn' : $state(false !== strpos($paragraph, $keyword)),
                'result' => $keyword === ''
                    ? __('No focus keyword set', 'pigeon-seo')
                    : (false !== strpos($paragraph, $keyword) ? __('Found', 'pigeon-seo') : __('Not in the opening', 'pigeon-seo')),
            ],
            [
                'label'  => __('Focus keyword used in the content', 'pigeon-seo'),
                'state'  => $keyword === '' ? 'warn' : $state($uses > 0, 0 === $uses),
                /* translators: %d: number of times the keyword appears */
                'result' => $keyword === ''
                    ? __('No focus keyword set', 'pigeon-seo')
                    : sprintf(_n('Used %d time', 'Used %d times', $uses, 'pigeon-seo'), $uses),
            ],
            [
                'label'  => __('Meta description length', 'pigeon-seo'),
                'state'  => 0 === $desc_len ? 'bad' : $state($desc_len >= 150 && $desc_len <= 160, true),
                /* translators: %d: character count */
                'result' => 0 === $desc_len
                    ? __('Empty', 'pigeon-seo')
                    : sprintf(__('%d characters, aim for 150–160', 'pigeon-seo'), $desc_len),
            ],
            [
                'label'  => __('Internal links', 'pigeon-seo'),
                'state'  => $state($internal > 0, 0 === $internal),
                /* translators: %d: link count */
                'result' => $internal > 0 ? sprintf(__('%d on the page', 'pigeon-seo'), $internal) : __('None yet', 'pigeon-seo'),
            ],
            [
                'label'  => __('Outbound links', 'pigeon-seo'),
                'state'  => $state($outbound > 0, 0 === $outbound),
                /* translators: %d: link count */
                'result' => $outbound > 0 ? sprintf(__('%d on the page', 'pigeon-seo'), $outbound) : __('None yet', 'pigeon-seo'),
            ],
            [
                'label'  => __('Image alt text', 'pigeon-seo'),
                'state'  => 0 === $image_count ? 'warn' : $state(0 === $no_alt),
                /* translators: %d: number of images without alt text */
                'result' => 0 === $image_count
                    ? __('No images', 'pigeon-seo')
                    : (0 === $no_alt ? __('Every image has alt text', 'pigeon-seo') : sprintf(__('%d without alt text', 'pigeon-seo'), $no_alt)),
            ],
            [
                'label'  => __('Length', 'pigeon-seo'),
                'state'  => $state($words >= 300, $words > 0),
                /* translators: %d: word count */
                'result' => sprintf(__('%d words', 'pigeon-seo'), $words) . ($words < 300 ? __(', under 300 reads as thin', 'pigeon-seo') : ''),
            ],
        ];
    }

}
