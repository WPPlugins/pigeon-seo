<?php
/**
 * Pigeon SEO - init sitemap save post
 */
if (!defined('ABSPATH')) exit;


add_action('init', function() {
    // Register sitemap rewrite rules (Yoast style) - without trailing slash
    add_rewrite_rule('^sitemap_index\.xml$', 'index.php?seopigeon_sitemap=index', 'top');
    add_rewrite_rule('^sitemap\.xml$', 'index.php?seopigeon_sitemap=index', 'top');
    add_rewrite_rule('^([a-z_]+)-sitemap([0-9]+)?\.xml$', 'index.php?seopigeon_sitemap=$matches[1]&seopigeon_page=$matches[2]', 'top');
}, 20);

add_filter('query_vars', function($vars) {
    $vars[] = 'seopigeon_sitemap';
    $vars[] = 'seopigeon_page';
    return $vars;
});

add_action('template_redirect', function() {
    $raw_uri = isset($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])) : '';
    $uri = preg_replace('#\?.*$#', '', $raw_uri);
    $uri = trim($uri, '/');

    // Remove trailing slash from sitemap URLs
    if (preg_match('#/(sitemap.*\.xml)/$#', $raw_uri, $m)) {
        wp_safe_redirect(home_url('/' . $m[1]), 301);
        exit;
    }

    // Match sitemap request (works even if rewrite rules not flushed)
    $sitemap_type = get_query_var('seopigeon_sitemap');
    if (!$sitemap_type && preg_match('#^sitemap(_index)?\.xml$#', $uri)) {
        $sitemap_type = 'index';
    }
    if (!$sitemap_type && preg_match('#^([a-z_]+)-sitemap([0-9]+)?\.xml$#', $uri, $m)) {
        $sitemap_type = $m[1];
    }

    if ($sitemap_type) {
        if ($sitemap_type === 'index') {
            seopigeon_generateSitemapIndex();
        } else {
            // Check if it's a taxonomy or post type
            $taxonomy = get_taxonomy($sitemap_type);
            if ($taxonomy) {
                seopigeon_generateSitemapForTaxonomy($sitemap_type);
            } else {
                seopigeon_generateSitemapForType($sitemap_type);
            }
        }
        exit;
    }
}, 1);

/**
 * Check if a post type should be included in sitemap
 * Respects both WordPress exclude_from_search and Pigeon SEO settings
 */
function seopigeon_should_include_post_type($post_type) {
    $post_type_obj = get_post_type_object($post_type);
    if (!$post_type_obj || !$post_type_obj->public) {
        return false;
    }
    
    // Check WordPress native setting
    if ($post_type_obj->exclude_from_search) {
        return false;
    }
    
    // Check excluded types
    $excluded_types = ['attachment', 'revision', 'nav_menu_item', 'custom_css', 'customize_changeset'];
    if (in_array($post_type, $excluded_types)) {
        return false;
    }
    
    return true;
}

/**
 * Check if a taxonomy should be included in sitemap
 * Respects both WordPress publicly_queryable and Pigeon SEO showInSearch setting
 */
function seopigeon_should_include_taxonomy($taxonomy) {
    $tax_obj = get_taxonomy($taxonomy);
    if (!$tax_obj || !$tax_obj->public) {
        return false;
    }
    
    // Check WordPress native setting
    if (!$tax_obj->publicly_queryable) {
        return false;
    }
    
    // Check excluded taxonomies
    $excluded_taxonomies = ['nav_menu', 'link_category', 'post_format'];
    if (in_array($taxonomy, $excluded_taxonomies)) {
        return false;
    }
    
    // Check Pigeon SEO taxonomy settings
    $saved_settings = get_option('seopigeon_taxonomy_settings', []);
    if (isset($saved_settings[$taxonomy]['showInSearch']) && $saved_settings[$taxonomy]['showInSearch'] === false) {
        return false;
    }
    
    return true;
}

function seopigeon_generateSitemapIndex() {
    header('Content-Type: application/xml; charset=UTF-8');
    
    $settings = get_option('seopigeon_settings', []);
    $enabled = $settings['enableSitemap'] ?? $settings['enable_sitemap'] ?? true;
    if (!$enabled) {
        wp_die('Sitemap is disabled.');
    }

    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<?xml-stylesheet type="text/xsl" href="' . esc_url(plugins_url('assets/sitemap.xsl', dirname(__FILE__))) . '"?>' . "\n";
    echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    
    // === POST TYPE SITEMAPS ===
    $post_types = get_post_types(['public' => true], 'names');
    
    foreach ($post_types as $post_type) {
        if (!seopigeon_should_include_post_type($post_type)) continue;
        
        // Check if there are any posts of this type
        $count = wp_count_posts($post_type);
        if ($count->publish == 0) continue;
        
        echo '<sitemap>' . "\n";
        echo '<loc>' . esc_url(home_url("/{$post_type}-sitemap.xml")) . '</loc>' . "\n";
        echo '<lastmod>' . esc_html( gmdate('Y-m-d') ) . '</lastmod>' . "\n";
        echo '</sitemap>' . "\n";
    }

    // === TAXONOMY SITEMAPS ===
    $taxonomies = get_taxonomies(['public' => true], 'names');

    foreach ($taxonomies as $taxonomy) {
        if (!seopigeon_should_include_taxonomy($taxonomy)) continue;

        // Check if there are any terms in this taxonomy
        $term_count = wp_count_terms(['taxonomy' => $taxonomy, 'hide_empty' => true]);
        if ($term_count == 0 || is_wp_error($term_count)) continue;

        echo '<sitemap>' . "\n";
        echo '<loc>' . esc_url(home_url("/{$taxonomy}-sitemap.xml")) . '</loc>' . "\n";
        echo '<lastmod>' . esc_html( gmdate('Y-m-d') ) . '</lastmod>' . "\n";
        echo '</sitemap>' . "\n";
    }
    
    echo '</sitemapindex>';
}

function seopigeon_generateSitemapForType($post_type) {
    header('Content-Type: application/xml; charset=UTF-8');
    
    $settings = get_option('seopigeon_settings', []);
    $enabled = $settings['enableSitemap'] ?? $settings['enable_sitemap'] ?? true;
    if (!$enabled) {
        wp_die('Sitemap is disabled.');
    }

    // Check if post type should be included
    if (!seopigeon_should_include_post_type($post_type)) {
        wp_die('Sitemap is disabled for this post type.');
    }
    
    // Get posts
    $posts = get_posts([
        'post_type' => $post_type,
        'posts_per_page' => -1,
        'post_status' => 'publish',
        'orderby' => 'modified',
        'order' => 'DESC'
    ]);
    
    // Set priority and changefreq based on post type
    switch ($post_type) {
        case 'page':
            $priority = '0.8';
            $changefreq = 'monthly';
            break;
        case 'product':
            $priority = '0.7';
            $changefreq = 'weekly';
            break;
        case 'post':
            $priority = '0.6';
            $changefreq = 'weekly';
            break;
        default:
            $priority = '0.5';
            $changefreq = 'monthly';
    }
    
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<?xml-stylesheet type="text/xsl" href="' . esc_url(plugins_url('assets/sitemap.xsl', dirname(__FILE__))) . '"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    
    foreach ($posts as $post) {
        // Skip noindex posts
        if (get_post_meta($post->ID, '_seopigeon_robots_index', true) === 'noindex') {
            continue;
        }
        
        echo '<url>' . "\n";
        echo '<loc>' . esc_url(get_permalink($post)) . '</loc>' . "\n";
        echo '<lastmod>' . esc_html( get_the_modified_date('Y-m-d', $post) ) . '</lastmod>' . "\n";
        echo '<changefreq>' . esc_html( $changefreq ) . '</changefreq>' . "\n";
        echo '<priority>' . esc_html( $priority ) . '</priority>' . "\n";
        echo '</url>' . "\n";
    }

    echo '</urlset>';
}

function seopigeon_generateSitemapForTaxonomy($taxonomy) {
    header('Content-Type: application/xml; charset=UTF-8');
    
    $settings = get_option('seopigeon_settings', []);
    $enabled = $settings['enableSitemap'] ?? $settings['enable_sitemap'] ?? true;
    if (!$enabled) {
        wp_die('Sitemap is disabled.');
    }

    // Check if taxonomy should be included
    if (!seopigeon_should_include_taxonomy($taxonomy)) {
        wp_die('Sitemap is disabled for this taxonomy.');
    }
    
    // Get terms
    $terms = get_terms([
        'taxonomy' => $taxonomy,
        'hide_empty' => true,
        'orderby' => 'count',
        'order' => 'DESC'
    ]);
    
    if (is_wp_error($terms) || empty($terms)) {
        wp_die('No terms found for this taxonomy.');
    }
    
    // Set priority and changefreq based on taxonomy
    switch ($taxonomy) {
        case 'category':
            $priority = '0.6';
            $changefreq = 'weekly';
            break;
        case 'product_cat':
            $priority = '0.6';
            $changefreq = 'weekly';
            break;
        case 'post_tag':
        case 'product_tag':
            $priority = '0.4';
            $changefreq = 'weekly';
            break;
        default:
            $priority = '0.5';
            $changefreq = 'monthly';
    }
    
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<?xml-stylesheet type="text/xsl" href="' . esc_url(plugins_url('assets/sitemap.xsl', dirname(__FILE__))) . '"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    
    foreach ($terms as $term) {
        // Skip noindex terms (check term meta if we store noindex there)
        $term_meta = get_term_meta($term->term_id, 'seopigeon_meta', true);
        if (is_array($term_meta) && !empty($term_meta['noindex'])) {
            continue;
        }
        
        echo '<url>' . "\n";
        echo '<loc>' . esc_url(get_term_link($term)) . '</loc>' . "\n";
        echo '<lastmod>' . esc_html( gmdate('Y-m-d') ) . '</lastmod>' . "\n";
        echo '<changefreq>' . esc_html( $changefreq ) . '</changefreq>' . "\n";
        echo '<priority>' . esc_html( $priority ) . '</priority>' . "\n";
        echo '</url>' . "\n";
    }

    echo '</urlset>';
}

// Legacy function for backwards compatibility
function seopigeon_generateXMLSitemapLegacy() {
    seopigeon_generateSitemapIndex();
}

function seopigeon_generateXMLSitemap() {
    seopigeon_generateSitemapIndex();
}

// Auto-update sitemap on post save
add_action('save_post', function($post_id) {
    if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) return;
    // Sitemap will be regenerated on next request
}, 10, 1);
