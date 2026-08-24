<?php
/**
 * Pigeon SEO - Site Representation REST API
 * Handles Organization and Person schema markup for Google's Knowledge Graph
 */

if (!defined('ABSPATH')) exit;

// Register REST API routes
add_action('rest_api_init', function() {
    register_rest_route('seopigeon/v1', '/site-representation', [
        'methods' => 'GET',
        'callback' => 'seopigeon_rest_get_site_representation',
        'permission_callback' => function() {
            return current_user_can('manage_options');
        }
    ]);
    
    register_rest_route('seopigeon/v1', '/site-representation', [
        'methods' => 'POST',
        'callback' => 'seopigeon_rest_save_site_representation',
        'permission_callback' => function() {
            return current_user_can('manage_options');
        }
    ]);
});

/**
 * Get site representation schema
 */
function seopigeon_rest_get_site_representation() {
    $schema = get_option('seopigeon_site_representation', null);
    
    if (!$schema) {
        // Return default schema based on site settings
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => get_bloginfo('name'),
            'alternateName' => '',
            'url' => home_url(),
            'logo' => '',
            'email' => get_bloginfo('admin_email'),
            'description' => get_bloginfo('description'),
            'legalName' => '',
            'foundingDate' => '',
            'leiCode' => '',
            'naics' => '',
            'sameAs' => ['', '', '', '', '', '', '', '']
        ];
        
        // Try to get logo from theme
        $custom_logo_id = get_theme_mod('custom_logo');
        if ($custom_logo_id) {
            $schema['logo'] = wp_get_attachment_image_url($custom_logo_id, 'full');
        }
    }
    
    return rest_ensure_response(['schema' => $schema]);
}

/**
 * Save site representation schema
 */
function seopigeon_rest_save_site_representation($request) {
    $params = $request->get_json_params();
    $schema = $params['schema'] ?? null;
    
    if (!$schema || !is_array($schema)) {
        return new WP_Error('invalid_schema', 'Invalid schema data', ['status' => 400]);
    }
    
    // Validate required fields
    if (empty($schema['@context']) || $schema['@context'] !== 'https://schema.org') {
        return new WP_Error('invalid_context', 'Schema must have @context: https://schema.org', ['status' => 400]);
    }
    
    // Validate entity type
    $allowed_types = ['Organization', 'Person', 'Corporation', 'NGO', 'GovernmentOrganization', 'LocalBusiness'];
    if (empty($schema['@type']) || !in_array($schema['@type'], $allowed_types)) {
        $schema['@type'] = 'Organization';
    }
    
    // Sanitize text fields
    $text_fields = ['name', 'alternateName', 'legalName', 'leiCode', 'naics'];
    foreach ($text_fields as $field) {
        $schema[$field] = sanitize_text_field($schema[$field] ?? '');
    }
    
    // Sanitize URLs
    $schema['url'] = esc_url_raw($schema['url'] ?? '');
    $schema['logo'] = esc_url_raw($schema['logo'] ?? '');
    
    // Sanitize email
    $schema['email'] = sanitize_email($schema['email'] ?? '');
    
    // Sanitize description
    $schema['description'] = sanitize_textarea_field($schema['description'] ?? '');
    
    // Validate founding date (YYYY-MM-DD format)
    $schema['foundingDate'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $schema['foundingDate'] ?? '') 
        ? $schema['foundingDate'] 
        : '';
    
    // Sanitize sameAs URLs
    if (!empty($schema['sameAs']) && is_array($schema['sameAs'])) {
        $schema['sameAs'] = array_map('esc_url_raw', array_filter($schema['sameAs']));
    } else {
        $schema['sameAs'] = [];
    }
    
    // Save to database
    update_option('seopigeon_site_representation', $schema);
    
    return rest_ensure_response([
        'success' => true,
        'message' => 'Site representation saved successfully',
        'schema' => $schema
    ]);
}

/**
 * Stable @id for the site's primary entity (Organization / LocalBusiness).
 *
 * A single canonical identifier lets every other schema node on the site —
 * Article.publisher, Service.provider, per-page LocalBusiness — reference the
 * SAME entity instead of minting an anonymous, page-specific one. This is what
 * lets Google's Knowledge Graph and AI answer engines consolidate the brand
 * across all pages rather than treating each page as its own business.
 */
if (!function_exists('seopigeon_site_entity_id')) {
    function seopigeon_site_entity_id() {
        $schema = get_option('seopigeon_site_representation', null);
        $base   = (!empty($schema['url'])) ? $schema['url'] : home_url();
        return untrailingslashit($base) . '/#organization';
    }
}

/**
 * The site entity's schema.org @type (Organization / LocalBusiness / Person /
 * …), as configured in Site Representation. Used so that every node sharing the
 * entity @id (Article.publisher, Service.provider, per-page LocalBusiness)
 * asserts a type that is compatible with the entity node — never a disjoint
 * type (e.g. Person vs Organization) at the same identifier.
 */
if (!function_exists('seopigeon_site_entity_type')) {
    function seopigeon_site_entity_type() {
        $schema = get_option('seopigeon_site_representation', null);
        return !empty($schema['@type']) ? $schema['@type'] : 'Organization';
    }
}

/**
 * Resolve the site logo URL from Site Representation, falling back to the
 * theme's custom logo. Returns '' when none is configured.
 */
if (!function_exists('seopigeon_site_entity_logo')) {
    function seopigeon_site_entity_logo() {
        $schema = get_option('seopigeon_site_representation', null);
        $logo   = !empty($schema['logo']) ? $schema['logo'] : '';
        if (empty($logo)) {
            $custom_logo_id = get_theme_mod('custom_logo');
            if ($custom_logo_id) {
                $logo = wp_get_attachment_image_url($custom_logo_id, 'full');
            }
        }
        return $logo ?: '';
    }
}

/**
 * Output schema JSON-LD in site header
 */
add_action('wp_head', 'seopigeon_output_site_representation_schema', 1);
function seopigeon_output_site_representation_schema() {
    // Emit the entity node on the homepage AND all singular content, so the
    // stable @id referenced by Article.publisher / Service.provider / per-page
    // LocalBusiness actually resolves to a node ON the page (better entity
    // consolidation for Google's Knowledge Graph and AI answer engines).
    // Themes that emit their own Organization/LocalBusiness node can opt out
    // with:  add_filter('seopigeon_emit_entity_node', '__return_false');
    if (!apply_filters('seopigeon_emit_entity_node', true)) {
        return;
    }
    if (!is_front_page() && !is_singular()) {
        return;
    }

    $schema = get_option('seopigeon_site_representation', null);
    
    if (!$schema || empty($schema['name'])) {
        return;
    }
    
    // Build output schema
    $output = [
        '@context' => 'https://schema.org',
        '@type' => $schema['@type'] ?? 'Organization',
        '@id' => seopigeon_site_entity_id(),
        'name' => $schema['name']
    ];
    
    // Add optional fields only if they have values
    if (!empty($schema['alternateName'])) {
        $output['alternateName'] = $schema['alternateName'];
    }
    
    if (!empty($schema['url'])) {
        $output['url'] = $schema['url'];
    } else {
        $output['url'] = home_url();
    }
    
    if (!empty($schema['logo'])) {
        $output['logo'] = $schema['logo'];
    } else {
        // Try to get logo from theme
        $custom_logo_id = get_theme_mod('custom_logo');
        if ($custom_logo_id) {
            $output['logo'] = wp_get_attachment_image_url($custom_logo_id, 'full');
        }
    }
    
    if (!empty($schema['email'])) {
        $output['email'] = $schema['email'];
    }
    
    if (!empty($schema['description'])) {
        $output['description'] = $schema['description'];
    }
    
    if (!empty($schema['legalName'])) {
        $output['legalName'] = $schema['legalName'];
    }
    
    if (!empty($schema['foundingDate'])) {
        $output['foundingDate'] = $schema['foundingDate'];
    }
    
    if (!empty($schema['leiCode'])) {
        $output['leiCode'] = $schema['leiCode'];
    }
    
    if (!empty($schema['naics'])) {
        $output['naics'] = $schema['naics'];
    }
    
    // Add sameAs (social profiles)
    if (!empty($schema['sameAs'])) {
        $sameAs = array_filter($schema['sameAs']);
        if (!empty($sameAs)) {
            $output['sameAs'] = array_values($sameAs);
        }
    }
    
    // Add telephone for Organization types
    if (!empty($schema['telephone']) && in_array($output['@type'], ['Organization', 'LocalBusiness', 'Corporation'])) {
        $output['telephone'] = sanitize_text_field($schema['telephone']);
    }
    
    // Add address for LocalBusiness
    if ($output['@type'] === 'LocalBusiness' && !empty($schema['address'])) {
        $output['address'] = [
            '@type' => 'PostalAddress',
            'streetAddress' => sanitize_text_field($schema['address']['streetAddress'] ?? ''),
            'addressLocality' => sanitize_text_field($schema['address']['addressLocality'] ?? ''),
            'addressRegion' => sanitize_text_field($schema['address']['addressRegion'] ?? ''),
            'postalCode' => sanitize_text_field($schema['address']['postalCode'] ?? ''),
            'addressCountry' => sanitize_text_field($schema['address']['addressCountry'] ?? 'US')
        ];
    }
    
    // Add opening hours for LocalBusiness
    if ($output['@type'] === 'LocalBusiness' && !empty($schema['openingHoursSpecification'])) {
        $hours = array_filter($schema['openingHoursSpecification'], function($h) {
            return !empty($h['dayOfWeek']);
        });
        if (!empty($hours)) {
            $output['openingHoursSpecification'] = array_map(function($h) {
                return [
                    '@type' => 'OpeningHoursSpecification',
                    'dayOfWeek' => $h['dayOfWeek'],
                    'opens' => $h['opens'] ?? '09:00',
                    'closes' => $h['closes'] ?? '17:00'
                ];
            }, $hours);
        }
    }
    
    // Output JSON-LD. seopigeon_print_schema() (inc/wp_head_schema.php) owns
    // the escaping: core assembles the tag, nothing is echoed by hand here.
    seopigeon_print_schema($output);
}

/**
 * Add site name meta tag for Google
 */
add_action('wp_head', 'seopigeon_output_site_name_meta', 1);
function seopigeon_output_site_name_meta() {
    $schema = get_option('seopigeon_site_representation', null);
    
    if (!empty($schema['name'])) {
        echo '<meta name="application-name" content="' . esc_attr($schema['name']) . '">' . "\n";
    }
    
    // Add WebSite schema for site name in Google
    if (is_front_page()) {
        $website_schema = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $schema['name'] ?? get_bloginfo('name'),
            'url' => home_url()
        ];
        
        // Add potential action for search
        $website_schema['potentialAction'] = [
            '@type' => 'SearchAction',
            'target' => [
                '@type' => 'EntryPoint',
                'urlTemplate' => home_url('/?s={search_term_string}')
            ],
            'query-input' => 'required name=search_term_string'
        ];
        
        seopigeon_print_schema($website_schema);
    }
}
