<?php
/**
 * Meta Frontend Class
 * 
 * Outputs SEO meta tags in the frontend.
 * 
 * @package SEOPigeon
 * @since 1.1.5
 */

if (!defined('ABSPATH')) exit;

class SEOPigeon_Meta_Frontend {
    
    /**
     * Initialize frontend hooks
     */
    public static function init() {
        // Remove WordPress core canonical to prevent duplicates
        remove_action('wp_head', 'rel_canonical');

        add_action('wp_head', [__CLASS__, 'output_meta_tags'], 1);
        add_filter('pre_get_document_title', [__CLASS__, 'filter_document_title']);
    }

    /**
     * Output meta tags in head
     */
    public static function output_meta_tags() {
        // Output meta tags on non-singular pages (archives, home, etc.)
        if (!is_singular()) {
            echo "\n<!-- Pigeon SEO Meta Tags -->\n";
            echo '<link rel="canonical" href="' . esc_url(self::get_current_canonical()) . '" />' . "\n";
            echo self::get_non_singular_og_tags(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- all values escaped inside function
            echo "<!-- /Pigeon SEO Meta Tags -->\n\n";
            return;
        }

        $post_id = get_the_ID();
        if (!$post_id) {
            return;
        }

        $meta = self::get_post_meta($post_id);

        echo "\n<!-- Pigeon SEO Meta Tags -->\n";

        // Robots
        echo self::get_robots_tag($meta); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- all values escaped inside function

        // Description
        if ($meta['description']) {
            echo '<meta name="description" content="' . esc_attr(self::resolve_vars($meta['description'], $post_id)) . '" />' . "\n";
        }

        // Keywords
        if ($meta['focus_keyword']) {
            echo '<meta name="keywords" content="' . esc_attr($meta['focus_keyword']) . '" />' . "\n";
        }

        // Canonical
        $canonical_url = $meta['canonical'] ?: get_permalink($post_id);
        echo '<link rel="canonical" href="' . esc_url($canonical_url) . '" />' . "\n";

        // Open Graph
        echo self::get_open_graph_tags($meta, $post_id); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- all values escaped inside function

        // Twitter Card
        echo self::get_twitter_tags($meta, $post_id); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- all values escaped inside function

        echo "<!-- /Pigeon SEO Meta Tags -->\n\n";
    }

    /**
     * Get canonical URL for non-singular pages (archives, home, etc.)
     */
    private static function get_current_canonical() {
        if (is_front_page()) {
            return home_url('/');
        }
        if (is_home()) {
            return get_permalink(get_option('page_for_posts')) ?: home_url('/');
        }
        if (is_category() || is_tag() || is_tax()) {
            $term = get_queried_object();
            return $term ? get_term_link($term) : home_url('/');
        }
        if (is_post_type_archive()) {
            return get_post_type_archive_link(get_query_var('post_type')) ?: home_url('/');
        }
        if (is_author()) {
            return get_author_posts_url(get_queried_object_id());
        }
        if (is_date()) {
            if (is_year()) return get_year_link(get_query_var('year'));
            if (is_month()) return get_month_link(get_query_var('year'), get_query_var('monthnum'));
            if (is_day()) return get_day_link(get_query_var('year'), get_query_var('monthnum'), get_query_var('day'));
        }
        $request_uri = isset($_SERVER['REQUEST_URI']) ? esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        return home_url(add_query_arg([], $request_uri));
    }

    /**
     * Get OG/Twitter tags for non-singular pages (home, archives, taxonomies).
     */
    private static function get_non_singular_og_tags(): string {
        $site_name   = get_bloginfo('name');
        $description = get_bloginfo('description');
        $url         = self::get_current_canonical();
        $og_type     = 'website';
        $title       = $site_name;
        $image       = '';

        if (is_front_page() || is_home()) {
            $front_id = (int) get_option('page_on_front');
            if ($front_id) {
                $seo_title = get_post_meta($front_id, '_seopigeon_title', true);
                $seo_desc  = get_post_meta($front_id, '_seopigeon_description', true);
                $og_title  = get_post_meta($front_id, '_seopigeon_og_title', true);
                $og_desc   = get_post_meta($front_id, '_seopigeon_og_description', true);
                $og_img    = get_post_meta($front_id, '_seopigeon_og_image', true);

                $title       = self::resolve_vars($og_title ?: $seo_title ?: $site_name, $front_id);
                $description = self::resolve_vars($og_desc ?: $seo_desc ?: $description, $front_id);
                if ($og_img) {
                    $image = $og_img;
                } elseif (has_post_thumbnail($front_id)) {
                    $image = get_the_post_thumbnail_url($front_id, 'large');
                }
            }
        } elseif (is_category() || is_tag() || is_tax()) {
            $term = get_queried_object();
            if ($term) {
                $title       = $term->name . ' - ' . $site_name;
                // Saved description, else the taxonomy template, else the term's own, else the tagline.
                $tax_title = get_term_meta($term->term_id, '_seopigeon_title', true);
                $tax_desc  = get_term_meta($term->term_id, '_seopigeon_description', true);
                if ($tax_title) $title = $tax_title;
                if (!$tax_desc && class_exists('SEOPigeon_Taxonomy_Settings')) {
                    $settings = SEOPigeon_Taxonomy_Settings::get_settings($term->taxonomy);
                    $tax_desc = SEOPigeon_Taxonomy_Settings::replace_variables($settings['metaDescription'], $term);
                }
                $description = wp_strip_all_tags($tax_desc ?: $term->description ?: $description, true);
            }
        } elseif (is_post_type_archive()) {
            $pto = get_post_type_object(get_query_var('post_type'));
            if ($pto) {
                $title = $pto->labels->name . ' - ' . $site_name;
            }
        } elseif (is_author()) {
            $author = get_queried_object();
            if ($author) {
                $title = $author->display_name . ' - ' . $site_name;
            }
        }

        if (empty($image)) {
            $logo_id = get_theme_mod('custom_logo');
            if ($logo_id) {
                $image = wp_get_attachment_image_url($logo_id, 'full');
            }
        }

        $html  = '';
        $html .= '<meta property="og:title" content="' . esc_attr($title) . '" />' . "\n";
        $html .= '<meta property="og:description" content="' . esc_attr($description) . '" />' . "\n";
        $html .= '<meta property="og:url" content="' . esc_url($url) . '" />' . "\n";
        $html .= '<meta property="og:type" content="' . esc_attr($og_type) . '" />' . "\n";
        $html .= '<meta property="og:site_name" content="' . esc_attr($site_name) . '" />' . "\n";
        if ($image) {
            $html .= '<meta property="og:image" content="' . esc_url($image) . '" />' . "\n";
        }
        $html .= '<meta name="twitter:card" content="summary_large_image" />' . "\n";
        $html .= '<meta name="twitter:title" content="' . esc_attr($title) . '" />' . "\n";
        $html .= '<meta name="twitter:description" content="' . esc_attr($description) . '" />' . "\n";
        if ($image) {
            $html .= '<meta name="twitter:image" content="' . esc_url($image) . '" />' . "\n";
        }
        if ($description) {
            $html .= '<meta name="description" content="' . esc_attr($description) . '" />' . "\n";
        }

        return $html;
    }

    /**
     * Get all meta for a post
     *
     * @param int $post_id
     * @return array
     */
    private static function get_post_meta($post_id) {
        $post = get_post($post_id);
        $meta = [
            'title' => get_post_meta($post_id, '_seopigeon_title', true),
            'description' => get_post_meta($post_id, '_seopigeon_description', true),
            'focus_keyword' => get_post_meta($post_id, '_seopigeon_focus_keyword', true),
            'og_title' => get_post_meta($post_id, '_seopigeon_og_title', true),
            'og_description' => get_post_meta($post_id, '_seopigeon_og_description', true),
            'og_image' => get_post_meta($post_id, '_seopigeon_og_image', true),
            'twitter_title' => get_post_meta($post_id, '_seopigeon_twitter_title', true),
            'twitter_description' => get_post_meta($post_id, '_seopigeon_twitter_description', true),
            'twitter_image' => get_post_meta($post_id, '_seopigeon_twitter_image', true),
            'robots_index' => get_post_meta($post_id, '_seopigeon_robots_index', true),
            'robots_follow' => get_post_meta($post_id, '_seopigeon_robots_follow', true),
            'canonical' => get_post_meta($post_id, '_seopigeon_canonical', true),
        ];
        
        // Apply post type settings for social meta if individual values are empty
        if (class_exists('SEOPigeon_Post_Type_Settings') && $post) {
            $social_meta = SEOPigeon_Post_Type_Settings::get_social_meta($post_id);
            
            if (empty($meta['og_title']) && !empty($social_meta['title'])) {
                $meta['og_title'] = $social_meta['title'];
            }
            if (empty($meta['og_description']) && !empty($social_meta['description'])) {
                $meta['og_description'] = $social_meta['description'];
            }
            if (empty($meta['og_image']) && !empty($social_meta['image'])) {
                $meta['og_image'] = $social_meta['image'];
            }
        }
        
        return $meta;
    }
    
    /**
     * Get robots meta tag
     * 
     * @param array $meta
     * @return string
     */
    private static function get_robots_tag($meta) {
        $robots = [];
        $robots[] = $meta['robots_index'] === 'noindex' ? 'noindex' : 'index';
        $robots[] = $meta['robots_follow'] === 'nofollow' ? 'nofollow' : 'follow';
        
        return '<meta name="robots" content="' . esc_attr(implode(', ', $robots)) . '" />' . "\n";
    }
    
    /**
     * Get Open Graph tags
     * 
     * @param array $meta
     * @param int $post_id
     * @return string
     */
    private static function get_og_type($post_id) {
        if (is_front_page()) return 'website';
        $post_type = get_post_type($post_id);
        if ($post_type === 'product') return 'product';
        return 'article';
    }

    private static function get_open_graph_tags($meta, $post_id) {
        $og_title = self::resolve_vars($meta['og_title'] ?: $meta['title'] ?: get_the_title($post_id), $post_id);
        $og_desc  = self::resolve_vars($meta['og_description'] ?: $meta['description'] ?: get_the_excerpt($post_id), $post_id);
        $og_type  = self::get_og_type($post_id);

        $html = '';
        $html .= '<meta property="og:title" content="' . esc_attr($og_title) . '" />' . "\n";
        $html .= '<meta property="og:description" content="' . esc_attr($og_desc) . '" />' . "\n";
        $html .= '<meta property="og:url" content="' . esc_url(get_permalink($post_id)) . '" />' . "\n";
        $html .= '<meta property="og:type" content="' . esc_attr($og_type) . '" />' . "\n";
        $html .= '<meta property="og:site_name" content="' . esc_attr(get_bloginfo('name')) . '" />' . "\n";

        if ($meta['og_image']) {
            $html .= '<meta property="og:image" content="' . esc_url($meta['og_image']) . '" />' . "\n";
            // Add image dimensions if available
            $img_id = attachment_url_to_postid($meta['og_image']);
            if ($img_id) {
                $img_meta = wp_get_attachment_metadata($img_id);
                if (!empty($img_meta['width']))  $html .= '<meta property="og:image:width" content="' . (int) $img_meta['width'] . '" />' . "\n";
                if (!empty($img_meta['height'])) $html .= '<meta property="og:image:height" content="' . (int) $img_meta['height'] . '" />' . "\n";
            }
        } elseif (has_post_thumbnail($post_id)) {
            $thumb = get_the_post_thumbnail_url($post_id, 'large');
            if ($thumb) $html .= '<meta property="og:image" content="' . esc_url($thumb) . '" />' . "\n";
        }

        // Article-specific tags
        if ($og_type === 'article') {
            $author_id = get_post_field('post_author', $post_id);
            $html .= '<meta property="article:published_time" content="' . esc_attr(get_the_date('c', $post_id)) . '" />' . "\n";
            $html .= '<meta property="article:modified_time" content="' . esc_attr(get_the_modified_date('c', $post_id)) . '" />' . "\n";
            $html .= '<meta property="article:author" content="' . esc_attr(get_the_author_meta('display_name', $author_id)) . '" />' . "\n";
            // Primary category as section
            $cats = get_the_category($post_id);
            if (!empty($cats)) {
                $html .= '<meta property="article:section" content="' . esc_attr($cats[0]->name) . '" />' . "\n";
            }
        }

        return $html;
    }
    
    /**
     * Get Twitter Card tags
     * 
     * @param array $meta
     * @param int $post_id
     * @return string
     */
    private static function get_twitter_tags($meta, $post_id) {
        $tw_title = self::resolve_vars($meta['twitter_title'] ?: $meta['og_title'] ?: $meta['title'] ?: get_the_title($post_id), $post_id);
        $tw_desc  = self::resolve_vars($meta['twitter_description'] ?: $meta['og_description'] ?: $meta['description'] ?: get_the_excerpt($post_id), $post_id);
        $tw_image = $meta['twitter_image'] ?: $meta['og_image'];
        if (empty($tw_image) && has_post_thumbnail($post_id)) {
            $tw_image = get_the_post_thumbnail_url($post_id, 'large');
        }

        $html = '';
        $html .= '<meta name="twitter:card" content="summary_large_image" />' . "\n";
        $html .= '<meta name="twitter:title" content="' . esc_attr($tw_title) . '" />' . "\n";
        $html .= '<meta name="twitter:description" content="' . esc_attr($tw_desc) . '" />' . "\n";

        if ($tw_image) {
            $html .= '<meta name="twitter:image" content="' . esc_url($tw_image) . '" />' . "\n";
        }

        // twitter:site — site-level Twitter handle from settings
        $site_twitter = get_option('seopigeon_twitter_handle', '');
        if ($site_twitter) {
            $site_twitter = '@' . ltrim($site_twitter, '@');
            $html .= '<meta name="twitter:site" content="' . esc_attr($site_twitter) . '" />' . "\n";
        }

        // twitter:creator — author's Twitter handle from user profile
        $author_id      = get_post_field('post_author', $post_id);
        $author_twitter = get_user_meta($author_id, 'twitter', true) ?: get_user_meta($author_id, 'seopigeon_twitter', true);
        if ($author_twitter) {
            $author_twitter = '@' . ltrim($author_twitter, '@');
            $html .= '<meta name="twitter:creator" content="' . esc_attr($author_twitter) . '" />' . "\n";
        }

        return $html;
    }
    
    /**
     * Filter document title
     *
     * @param string $title
     * @return string
     */
    public static function filter_document_title($title) {
        if (!is_singular()) {
            return $title;
        }

        $post_id = get_the_ID();
        $seo_title = get_post_meta($post_id, '_seopigeon_title', true);

        if ($seo_title) {
            return self::resolve_vars($seo_title, $post_id);
        }

        return $title;
    }

    /**
     * Resolve {variable} placeholders in a meta string.
     * Supported: {site_title}, {page_title}, {sep}, {tagline}, {year}, {month}
     *
     * @param string $text
     * @param int    $post_id
     * @return string
     */
    public static function resolve_vars($text, $post_id = 0) {
        if (strpos($text, '{') === false) {
            return $text; // fast path — no variables present
        }

        $post = $post_id ? get_post($post_id) : null;

        $map = [
            '{site_title}' => get_bloginfo('name'),
            '{page_title}' => $post ? $post->post_title : get_the_title($post_id),
            '{tagline}'    => get_bloginfo('description'),
            '{sep}'        => '|',
            '{year}'       => gmdate('Y'),
            '{month}'      => gmdate('F'),
        ];

        return str_replace(array_keys($map), array_values($map), $text);
    }
}
