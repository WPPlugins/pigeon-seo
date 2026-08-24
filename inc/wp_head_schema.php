<?php
/**
 * Pigeon SEO - wp head schema
 */
if (!defined('ABSPATH')) exit;

/**
 * Print one JSON-LD block.
 *
 * Every schema generator in this file returns an array and nothing else; this
 * is the single place a <script> tag reaches the page. wp_print_inline_script_tag()
 * is the escaping boundary — core builds the tag and its attributes, so no
 * hand-assembled markup is echoed here. JSON_HEX_TAG stays on as well, so the
 * encoded payload cannot contain a closing tag to begin with.
 *
 * @param array $schema Schema.org structure.
 * @return void
 */
function seopigeon_print_schema($schema) {
    if (!is_array($schema) || empty($schema)) {
        return;
    }

    $json = wp_json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
    if (false === $json) {
        return;
    }

    wp_print_inline_script_tag($json, ['type' => 'application/ld+json']);
}

add_action('wp_head', function() {
    // Try is_singular() first, fall back to queried object for CPTs with custom routing
    if (!is_singular()) {
        $obj = get_queried_object();
        if (!($obj instanceof WP_Post) || $obj->post_status !== 'publish') {
            return;
        }
    }

    $post_id = get_the_ID();
    $post_type = get_post_type($post_id);
    $schema_type = get_post_meta($post_id, '_seopigeon_schema_type', true);
    if (empty($schema_type)) {
        $schema_type = ($post_type === 'post') ? 'Article' : 'WebPage';
    }

    // Product schema for WooCommerce
    if ($post_type === 'product' && function_exists('wc_get_product')) {
        seopigeon_print_schema(seopigeon_generateProductSchema($post_id));
        return;
    }

    // Article schema for posts
    if ($post_type === 'post') {
        $schema_type = 'Article';
    }

    // Generate schema based on type
    $webpage_subtypes = ['WebPage', 'ItemPage', 'AboutPage', 'QAPage', 'ProfilePage', 'ContactPage', 'MedicalWebPage', 'CollectionPage', 'CheckoutPage', 'RealEstateListing', 'SearchResultsPage'];
    switch ($schema_type) {
        case 'Article':
        case 'BlogPosting':
            seopigeon_print_schema(seopigeon_generateArticleSchema($post_id, $schema_type));
            break;
        case 'LocalBusiness':
            seopigeon_print_schema(seopigeon_generateLocalBusinessSchema($post_id));
            break;
        case 'FAQPage':
            seopigeon_print_schema(seopigeon_generateFAQSchema($post_id));
            break;
        case 'Review':
            seopigeon_print_schema(seopigeon_generateReviewSchema($post_id));
            break;
        case 'Service':
            seopigeon_print_schema(seopigeon_generateServiceSchema($post_id));
            break;
        default:
            $type = in_array($schema_type, $webpage_subtypes, true) ? $schema_type : 'WebPage';
            seopigeon_print_schema(seopigeon_generateWebPageSchema($post_id, $type));
    }

    // Output additional schema from checkboxes (alongside main schema)
    if ($schema_type !== 'FAQPage' && get_post_meta($post_id, '_seopigeon_has_faq', true) === '1') {
        seopigeon_print_schema(seopigeon_generateFAQSchema($post_id));
    }
    if ($schema_type !== 'Service' && get_post_meta($post_id, '_seopigeon_has_service', true) === '1') {
        seopigeon_print_schema(seopigeon_generateServiceSchema($post_id));
    }
    if ($schema_type !== 'Review' && get_post_meta($post_id, '_seopigeon_has_reviews', true) === '1') {
        seopigeon_print_schema(seopigeon_generateReviewSchema($post_id));
    }
}, 5);

/* ── BreadcrumbList — output on every singular page ── */
add_action('wp_head', 'seopigeon_output_breadcrumb_schema', 6);
function seopigeon_output_breadcrumb_schema() {
    if (!is_singular()) return;

    $post_id    = get_the_ID();
    $post_type  = get_post_type($post_id);
    $items      = [];
    $position   = 1;

    // Home
    $items[] = [
        '@type'    => 'ListItem',
        'position' => $position++,
        'name'     => get_bloginfo('name'),
        'item'     => home_url('/'),
    ];

    if ($post_type === 'post') {
        // Primary category (or first category)
        $categories = get_the_category($post_id);
        if (!empty($categories)) {
            $cat = $categories[0];
            // Walk up to root category
            $cat_chain = [];
            $c = $cat;
            while ($c) {
                array_unshift($cat_chain, $c);
                $c = $c->parent ? get_category($c->parent) : null;
            }
            foreach ($cat_chain as $c) {
                $items[] = [
                    '@type'    => 'ListItem',
                    'position' => $position++,
                    'name'     => $c->name,
                    'item'     => get_category_link($c->term_id),
                ];
            }
        }
    } elseif ($post_type === 'page') {
        // Walk up page ancestors
        $ancestors = array_reverse(get_post_ancestors($post_id));
        foreach ($ancestors as $ancestor_id) {
            $items[] = [
                '@type'    => 'ListItem',
                'position' => $position++,
                'name'     => get_the_title($ancestor_id),
                'item'     => get_permalink($ancestor_id),
            ];
        }
    } else {
        // Custom post type — try its archive
        $pto = get_post_type_object($post_type);
        if ($pto && $pto->has_archive) {
            $archive_url = get_post_type_archive_link($post_type);
            if ($archive_url) {
                $items[] = [
                    '@type'    => 'ListItem',
                    'position' => $position++,
                    'name'     => $pto->labels->name,
                    'item'     => $archive_url,
                ];
            }
        }
    }

    // Current page (no 'item' property on the last node per Google's recommendation)
    $items[] = [
        '@type'    => 'ListItem',
        'position' => $position,
        'name'     => get_the_title($post_id),
    ];

    if (count($items) <= 1) return; // nothing useful to output

    $schema = [
        '@context'        => 'https://schema.org',
        '@type'           => 'BreadcrumbList',
        'itemListElement' => $items,
    ];

    seopigeon_print_schema($schema);
}

function seopigeon_generateWebPageSchema($post_id, $schema_type = 'WebPage') {
    $description = get_post_meta($post_id, '_seopigeon_description', true);
    if (empty($description)) {
        $description = get_the_excerpt($post_id);
    }

    $schema = [
        '@context'      => 'https://schema.org',
        '@type'         => $schema_type,
        '@id'           => get_permalink($post_id),
        'url'           => get_permalink($post_id),
        'name'          => get_the_title($post_id),
        'description'   => $description,
        'datePublished' => get_the_date('c', $post_id),
        'dateModified'  => get_the_modified_date('c', $post_id),
    ];

    return $schema;
}

function seopigeon_generateArticleSchema($post_id, $type = 'Article') {
    $author = get_the_author_meta('display_name', get_post_field('post_author', $post_id));
    $description = get_post_meta($post_id, '_seopigeon_description', true);
    if (empty($description)) $description = get_the_excerpt($post_id);

    $site = get_option('seopigeon_site_representation', []);

    // Publisher references the canonical site entity by @id (so all Articles
    // attribute to one entity) and carries an inline name + logo, which Google
    // requires for Article rich results. Article.publisher must be an
    // Organization or a Person; use Person only when the site entity is a
    // Person, otherwise Organization — so the @type stays compatible with the
    // entity node that shares this @id (never a disjoint Person/Organization).
    $entity_type    = function_exists('seopigeon_site_entity_type') ? seopigeon_site_entity_type() : 'Organization';
    $publisher_type = ($entity_type === 'Person') ? 'Person' : 'Organization';
    $publisher = [
        '@type' => $publisher_type,
        '@id'   => function_exists('seopigeon_site_entity_id') ? seopigeon_site_entity_id() : home_url('/#organization'),
        'name'  => !empty($site['name']) ? $site['name'] : get_bloginfo('name'),
        'url'   => !empty($site['url'])  ? $site['url']  : home_url(),
    ];
    // `logo` is an Organization property (a Person uses `image`), so only
    // attach it for organization-type publishers.
    if ($publisher_type !== 'Person') {
        $publisher_logo = function_exists('seopigeon_site_entity_logo') ? seopigeon_site_entity_logo() : '';
        if ($publisher_logo) {
            $publisher['logo'] = ['@type' => 'ImageObject', 'url' => $publisher_logo];
        }
    }

    $schema = [
        '@context'      => 'https://schema.org',
        '@type'         => $type,
        '@id'           => get_permalink($post_id),
        'headline'      => get_the_title($post_id),
        'description'   => $description,
        'url'           => get_permalink($post_id),
        'datePublished' => get_the_date('c', $post_id),
        'dateModified'  => get_the_modified_date('c', $post_id),
        'author'        => [
            '@type' => 'Person',
            'name'  => $author,
        ],
        'publisher'     => $publisher,
    ];

    if (has_post_thumbnail($post_id)) {
        $schema['image'] = get_the_post_thumbnail_url($post_id, 'full');
    }

    return $schema;
}

function seopigeon_generateProductSchema($post_id) {
    $product = wc_get_product($post_id);
    if (!$product) return [];

    $schema = [
        '@context'    => 'https://schema.org',
        '@type'       => 'Product',
        '@id'         => get_permalink($post_id),
        'name'        => $product->get_name(),
        'description' => $product->get_short_description() ?: $product->get_description(),
        'url'         => get_permalink($post_id),
        'sku'         => $product->get_sku(),
        'offers'      => [
            '@type'        => 'Offer',
            'price'        => $product->get_price(),
            'priceCurrency'=> get_woocommerce_currency(),
            'availability' => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'url'          => get_permalink($post_id),
        ],
    ];

    $sale_end = $product->get_date_on_sale_to();
    if ($sale_end) {
        $schema['offers']['priceValidUntil'] = $sale_end->format('Y-m-d');
    }

    if ($product->get_image_id()) {
        $schema['image'] = wp_get_attachment_image_url($product->get_image_id(), 'full');
    }

    if ($product->get_review_count() > 0) {
        $schema['aggregateRating'] = [
            '@type'       => 'AggregateRating',
            'ratingValue' => $product->get_average_rating(),
            'reviewCount' => $product->get_review_count(),
        ];
    }

    return $schema;
}

function seopigeon_generateLocalBusinessSchema($post_id) {
    // Prefer site-level LocalBusiness data saved in site representation settings
    $site = get_option('seopigeon_site_representation', []);

    $name        = !empty($site['name'])  ? $site['name']  : get_the_title($post_id);
    $description = get_post_meta($post_id, '_seopigeon_description', true) ?: get_the_excerpt($post_id);
    $url         = !empty($site['url'])   ? $site['url']   : get_permalink($post_id);

    // Stable, site-wide @id so every LocalBusiness page resolves to ONE
    // business entity (not a new one per URL) — matches the @id used by
    // Article.publisher / Service.provider references. Only share the entity
    // @id when the configured site entity is organization-family; if it's a
    // Person, fall back to a per-page @id so we don't type one identifier as
    // both Person and LocalBusiness (disjoint).
    $lb_entity_type = function_exists('seopigeon_site_entity_type') ? seopigeon_site_entity_type() : 'Organization';
    $lb_id = ($lb_entity_type === 'Person')
        ? get_permalink($post_id)
        : (function_exists('seopigeon_site_entity_id') ? seopigeon_site_entity_id() : get_permalink($post_id));

    $schema = [
        '@context'    => 'https://schema.org',
        '@type'       => 'LocalBusiness',
        '@id'         => $lb_id,
        'name'        => $name,
        'description' => $description,
        'url'         => $url,
    ];

    // Logo
    $logo = $site['logo'] ?? '';
    if (empty($logo)) {
        $custom_logo_id = get_theme_mod('custom_logo');
        if ($custom_logo_id) $logo = wp_get_attachment_image_url($custom_logo_id, 'full');
    }
    if ($logo) $schema['image'] = $logo;

    // Contact
    if (!empty($site['telephone'])) $schema['telephone']     = $site['telephone'];
    if (!empty($site['email']))     $schema['email']          = $site['email'];

    // Address
    $street   = $site['streetAddress']   ?? '';
    $city     = $site['addressLocality'] ?? '';
    $region   = $site['addressRegion']   ?? '';
    $postal   = $site['postalCode']      ?? '';
    $country  = $site['addressCountry']  ?? '';
    if ($street || $city || $postal) {
        $schema['address'] = array_filter([
            '@type'           => 'PostalAddress',
            'streetAddress'   => $street,
            'addressLocality' => $city,
            'addressRegion'   => $region,
            'postalCode'      => $postal,
            'addressCountry'  => $country,
        ]);
    }

    // Geo
    $lat = $site['latitude']  ?? '';
    $lng = $site['longitude'] ?? '';
    if ($lat && $lng) {
        $schema['geo'] = [
            '@type'     => 'GeoCoordinates',
            'latitude'  => (float) $lat,
            'longitude' => (float) $lng,
        ];
    }

    // Opening hours
    if (!empty($site['openingHours']) && is_array($site['openingHours'])) {
        $schema['openingHoursSpecification'] = $site['openingHours'];
    }

    // SameAs social links
    if (!empty($site['sameAs']) && is_array($site['sameAs'])) {
        $sameAs = array_values(array_filter($site['sameAs']));
        if ($sameAs) $schema['sameAs'] = $sameAs;
    }

    return $schema;
}

function seopigeon_generateFAQSchema($post_id) {
    $content = get_post_field('post_content', $post_id);
    $entities = [];

    // ── Strategy 1: Yoast/Rank Math FAQ Gutenberg block ──────────────────
    if (preg_match_all('/"question"\s*:\s*"([^"]+)".*?"answer"\s*:\s*\{[^}]*"text"\s*:\s*"([^"]+)"/s', $content, $m)) {
        foreach ($m[1] as $i => $q) {
            $entities[] = [
                '@type'          => 'Question',
                'name'           => wp_strip_all_tags($q),
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => wp_strip_all_tags($m[2][$i])],
            ];
        }
    }

    // ── Strategy 2: <details><summary>Question</summary>Answer</details> ─
    if (empty($entities) && preg_match_all('/<details[^>]*>.*?<summary[^>]*>(.*?)<\/summary>(.*?)<\/details>/si', $content, $m)) {
        foreach ($m[1] as $i => $q) {
            $answer = trim(wp_strip_all_tags($m[2][$i]));
            if ($q && $answer) {
                $entities[] = [
                    '@type'          => 'Question',
                    'name'           => trim(wp_strip_all_tags($q)),
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer],
                ];
            }
        }
    }

    // ── Strategy 3: Heading (h2/h3) ending with "?" + following paragraph(s) ─
    if (empty($entities)) {
        $html = do_shortcode($content);
        $parts = preg_split('/(<h[23][^>]*>.*?<\/h[23]>)/si', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        $question = null;
        foreach ($parts as $part) {
            if (preg_match('/^<h[23][^>]*>(.*?)<\/h[23]>$/si', $part, $hm)) {
                $heading = trim(wp_strip_all_tags($hm[1]));
                // Only treat headings ending with "?" as questions
                $question = str_ends_with($heading, '?') ? $heading : null;
            } elseif ($question !== null) {
                preg_match_all('/<p[^>]*>(.*?)<\/p>/si', $part, $pm);
                $answer = trim(implode(' ', array_map('wp_strip_all_tags', $pm[1] ?? [])));
                if ($answer) {
                    $entities[] = [
                        '@type'          => 'Question',
                        'name'           => $question,
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer],
                    ];
                }
                $question = null;
            }
        }
    }

    if (empty($entities)) {
        // No FAQ content found — fall back to WebPage schema
        return seopigeon_generateWebPageSchema($post_id, 'WebPage');
    }

    $schema = [
        '@context'   => 'https://schema.org',
        '@type'      => 'FAQPage',
        '@id'        => get_permalink($post_id),
        'mainEntity' => $entities,
    ];

    return $schema;
}

function seopigeon_generateReviewSchema($post_id) {
    // Pull rating from post meta (set in the SEO meta box)
    $rating      = get_post_meta($post_id, '_seopigeon_review_rating', true);
    $best_rating = get_post_meta($post_id, '_seopigeon_review_best_rating', true) ?: '5';
    $item_name   = get_post_meta($post_id, '_seopigeon_review_item_name', true) ?: get_the_title($post_id);
    $author      = get_the_author_meta('display_name', get_post_field('post_author', $post_id));
    $description = get_post_meta($post_id, '_seopigeon_description', true) ?: get_the_excerpt($post_id);

    if (empty($rating) || !is_numeric($rating)) $rating = '5';

    $schema = [
        '@context'     => 'https://schema.org',
        '@type'        => 'Review',
        '@id'          => get_permalink($post_id),
        'name'         => get_the_title($post_id),
        'description'  => $description,
        'url'          => get_permalink($post_id),
        'datePublished'=> get_the_date('c', $post_id),
        'author'       => [
            '@type' => 'Person',
            'name'  => $author,
        ],
        'reviewRating' => [
            '@type'       => 'Rating',
            'ratingValue' => (string) $rating,
            'bestRating'  => (string) $best_rating,
            'worstRating' => '1',
        ],
        'itemReviewed' => [
            '@type' => 'Thing',
            'name'  => $item_name,
        ],
    ];

    return $schema;
}

function seopigeon_generateServiceSchema($post_id) {
    $description = get_post_meta($post_id, '_seopigeon_description', true);
    if (empty($description)) {
        $description = get_the_excerpt($post_id);
    }

    $site = get_option('seopigeon_site_representation', []);

    $schema = [
        '@context'    => 'https://schema.org',
        '@type'       => 'Service',
        '@id'         => get_permalink($post_id),
        'name'        => get_the_title($post_id),
        'description' => $description,
        'url'         => get_permalink($post_id),
    ];

    $provider_name = !empty($site['name']) ? $site['name'] : get_bloginfo('name');
    $provider_url  = !empty($site['url'])  ? $site['url']  : home_url();
    // Service.provider must be an Organization or Person. Keep the specific
    // LocalBusiness type for organization-family sites (compatible with an
    // Organization/LocalBusiness entity node via subclassing); use Person only
    // when the site entity is a Person, so the shared @id never carries a
    // disjoint type.
    $entity_type   = function_exists('seopigeon_site_entity_type') ? seopigeon_site_entity_type() : 'Organization';
    $provider_type = ($entity_type === 'Person') ? 'Person' : 'LocalBusiness';
    $schema['provider'] = [
        '@type' => $provider_type,
        '@id'   => function_exists('seopigeon_site_entity_id') ? seopigeon_site_entity_id() : home_url('/#organization'),
        'name'  => $provider_name,
        'url'   => $provider_url,
    ];

    if (!empty($site['telephone'])) {
        $schema['provider']['telephone'] = $site['telephone'];
    }

    $city   = $site['addressLocality'] ?? '';
    $region = $site['addressRegion']   ?? '';
    if ($city || $region) {
        $schema['areaServed'] = [
            '@type' => 'Place',
            'name'  => trim($city . ($city && $region ? ', ' : '') . $region),
        ];
    }

    if (has_post_thumbnail($post_id)) {
        $schema['image'] = get_the_post_thumbnail_url($post_id, 'full');
    }

    return $schema;
}

// ============================================================
// BREADCRUMB HTML — template tag + optional auto-inject
// ============================================================

/**
 * Build breadcrumb items array for the current singular post.
 * Returns an empty array when there's nothing useful to show.
 *
 * @return array  [ ['name'=>'...','url'=>'...'], ... ]  last item has no 'url'.
 */
function seopigeon_get_breadcrumb_items() {
    if (!is_singular()) return [];

    $post_id   = get_the_ID();
    $post_type = get_post_type($post_id);
    $items     = [];

    // Home
    $items[] = ['name' => get_bloginfo('name'), 'url' => home_url('/')];

    if ($post_type === 'post') {
        $categories = get_the_category($post_id);
        if (!empty($categories)) {
            $cat_chain = [];
            $c = $categories[0];
            while ($c) {
                array_unshift($cat_chain, $c);
                $c = $c->parent ? get_category($c->parent) : null;
            }
            foreach ($cat_chain as $c) {
                $items[] = ['name' => $c->name, 'url' => get_category_link($c->term_id)];
            }
        }
    } elseif ($post_type === 'page') {
        foreach (array_reverse(get_post_ancestors($post_id)) as $ancestor_id) {
            $items[] = ['name' => get_the_title($ancestor_id), 'url' => get_permalink($ancestor_id)];
        }
    } else {
        $pto = get_post_type_object($post_type);
        if ($pto && $pto->has_archive) {
            $archive_url = get_post_type_archive_link($post_type);
            if ($archive_url) {
                $items[] = ['name' => $pto->labels->name, 'url' => $archive_url];
            }
        }
    }

    // Current page (no URL — it's the active crumb)
    $items[] = ['name' => get_the_title($post_id)];

    return count($items) > 1 ? $items : [];
}

/**
 * Output a breadcrumb nav element.
 *
 * Usage in a theme template:
 *   <?php if (function_exists('seopigeon_breadcrumbs')) seopigeon_breadcrumbs(); ?>
 *
 * Customize via CSS classes:
 *   .seopigeon-breadcrumbs, .seopigeon-breadcrumbs__list,
 *   .seopigeon-breadcrumbs__item, .seopigeon-breadcrumbs__link,
 *   .seopigeon-breadcrumbs__sep, .seopigeon-breadcrumbs__current
 *
 * @param array $args {
 *   @type string $separator  Separator HTML. Default '›'.
 *   @type string $before     HTML before the nav. Default ''.
 *   @type string $after      HTML after the nav. Default ''.
 *   @type bool   $echo       Whether to echo or return. Default true.
 * }
 * @return string|void
 */
function seopigeon_breadcrumbs($args = []) {
    $args = wp_parse_args($args, [
        'separator' => '›',
        'before'    => '',
        'after'     => '',
        'echo'      => true,
    ]);

    $items = seopigeon_get_breadcrumb_items();
    if (empty($items)) {
        return $args['echo'] ? null : '';
    }

    $sep = '<span class="seopigeon-breadcrumbs__sep" aria-hidden="true">' . esc_html($args['separator']) . '</span>';

    $html  = $args['before'];
    $html .= '<nav class="seopigeon-breadcrumbs" aria-label="' . esc_attr__('Breadcrumb', 'pigeon-seo') . '">';
    $html .= '<ol class="seopigeon-breadcrumbs__list" itemscope itemtype="https://schema.org/BreadcrumbList">';

    $last = count($items) - 1;
    foreach ($items as $i => $item) {
        $pos  = $i + 1;
        $html .= '<li class="seopigeon-breadcrumbs__item" itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">';
        if (isset($item['url'])) {
            $html .= '<a class="seopigeon-breadcrumbs__link" href="' . esc_url($item['url']) . '" itemprop="item"><span itemprop="name">' . esc_html($item['name']) . '</span></a>';
        } else {
            $html .= '<span class="seopigeon-breadcrumbs__current" itemprop="name" aria-current="page">' . esc_html($item['name']) . '</span>';
        }
        $html .= '<meta itemprop="position" content="' . $pos . '">';
        if ($i < $last) {
            $html .= $sep;
        }
        $html .= '</li>';
    }

    $html .= '</ol></nav>';
    $html .= $args['after'];

    // Escaped late, at the point of output. Every value above is already escaped
    // individually, but `before` and `after` arrive from the caller, so the whole
    // string is filtered rather than trusted. The allow-list extends the usual
    // post set with the microdata attributes the breadcrumb markup depends on —
    // wp_kses_post alone would strip itemscope/itemprop and silently break the
    // structured data this function exists to emit.
    $seopigeon_allowed = array_merge(
        wp_kses_allowed_html('post'),
        [
            'nav'  => ['class' => true, 'aria-label' => true],
            'ol'   => ['class' => true, 'itemscope' => true, 'itemtype' => true],
            'li'   => ['class' => true, 'itemprop' => true, 'itemscope' => true, 'itemtype' => true],
            'a'    => ['class' => true, 'href' => true, 'itemprop' => true],
            'span' => ['class' => true, 'itemprop' => true, 'aria-current' => true, 'aria-hidden' => true],
            'meta' => ['itemprop' => true, 'content' => true],
        ]
    );

    if ($args['echo']) {
        echo wp_kses($html, $seopigeon_allowed);
    } else {
        return wp_kses($html, $seopigeon_allowed);
    }
}

/**
 * Optional: auto-inject breadcrumbs before the post content.
 * Enabled by adding this to wp-config.php or a theme:
 *   add_filter('seopigeon_auto_breadcrumbs', '__return_true');
 */
add_filter('the_content', function($content) {
    if (!apply_filters('seopigeon_auto_breadcrumbs', false)) return $content;
    if (!is_singular()) return $content;

    $breadcrumbs = seopigeon_breadcrumbs(['echo' => false]);
    if (!$breadcrumbs) return $content;

    return $breadcrumbs . $content;
});

/**
 * Breadcrumb styles.
 *
 * Registered on the style queue rather than printed as a <style> block inside
 * the_content: a raw tag in post content cannot be dequeued, deduplicated or
 * combined by a caching plugin, and lands in the middle of the document.
 */
add_action('wp_enqueue_scripts', function() {
    if (!apply_filters('seopigeon_auto_breadcrumbs', false)) {
        return;
    }

    $seopigeon_breadcrumb_css =
          '.seopigeon-breadcrumbs{font-size:13px;margin-bottom:1em;color:#6b7280;}'
        . '.seopigeon-breadcrumbs__list{list-style:none;margin:0;padding:0;display:flex;flex-wrap:wrap;align-items:center;gap:4px;}'
        . '.seopigeon-breadcrumbs__item{display:flex;align-items:center;gap:4px;}'
        . '.seopigeon-breadcrumbs__link{color:#615fff;text-decoration:none;}'
        . '.seopigeon-breadcrumbs__link:hover{text-decoration:underline;}'
        . '.seopigeon-breadcrumbs__sep{color:#d1d5db;}'
        . '.seopigeon-breadcrumbs__current{color:#374151;font-weight:500;}';

    // No stylesheet of our own to attach to, so it rides on a handle that is
    // always present and always printed.
    wp_register_style('seopigeon-breadcrumbs', false, [], SEOPIGEON_VERSION);
    wp_enqueue_style('seopigeon-breadcrumbs');
    wp_add_inline_style('seopigeon-breadcrumbs', $seopigeon_breadcrumb_css);
});

// ============================================================
// MEDIA LIBRARY - Alt Text Column & Bulk Actions
// ============================================================


