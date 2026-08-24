<?php
/**
 * Pigeon SEO - Import from Yoast SEO Template
 */
if (!defined('ABSPATH')) exit;

function seopigeon_import_yoast_meta_data($import_type, $post_types) {
    global $wpdb;
    
    $results = [
        'processed' => 0, 'titles' => 0, 'descriptions' => 0,
        'keywords' => 0, 'social' => 0, 'canonical' => 0,
        'schema' => 0, 'skipped' => 0,
    ];
    
    $posts = get_posts([
        'post_type' => $post_types,
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'fields' => 'ids',
    ]);
    
    foreach ($posts as $post_id) {
        $has_yoast_data = false;
        $results['processed']++;
        
        // SEO Title - Use Yoast's actual rendered value
        if (in_array($import_type, ['all', 'titles'])) {
            $yoast_title = '';
            $post = get_post($post_id);
            
            // First try to get raw meta value (custom title set by user)
            $yoast_title = get_post_meta($post_id, '_yoast_wpseo_title', true);
            
            // If no custom title, try WPSEO_Meta to get with template processing
            if (empty($yoast_title) && class_exists('WPSEO_Meta') && $post) {
                $meta_title = WPSEO_Meta::get_value('title', $post_id);
                
                // If we got a value with variables, process it
                if (!empty($meta_title)) {
                    if (strpos($meta_title, '%%') !== false && function_exists('wpseo_replace_vars')) {
                        $yoast_title = wpseo_replace_vars($meta_title, $post);
                    } else {
                        $yoast_title = $meta_title;
                    }
                }
                
                // If still empty, Yoast is using default template - build it manually
                if (empty($yoast_title)) {
                    // Get default title template from Yoast options
                    $yoast_options = get_option('wpseo_titles', []);
                    $default_template = isset($yoast_options['title-' . $post->post_type]) 
                        ? $yoast_options['title-' . $post->post_type] 
                        : '%%title%% %%sep%% %%sitename%%';
                    
                    if (function_exists('wpseo_replace_vars')) {
                        $yoast_title = wpseo_replace_vars($default_template, $post);
                    } else {
                        // Manual fallback: use post title
                        $yoast_title = $post->post_title;
                    }
                }
            }
            
            // Fallback to other meta keys
            if (empty($yoast_title)) {
                $yoast_title = get_post_meta($post_id, '_wpseo_edit_title', true);
            }
            
            // Final fallback: use post title
            if (empty($yoast_title) && $post) {
                $yoast_title = $post->post_title;
            }
            
            // Clean up - remove Yoast variables if any remain and normalize
            if (!empty($yoast_title)) {
                $yoast_title = preg_replace('/%%[a-z_]+%%/i', '', $yoast_title);
                $yoast_title = preg_replace('/\s+/u', ' ', $yoast_title); // Normalize whitespace
                $yoast_title = trim($yoast_title);
            }
            
            // Save the title
            if (!empty($yoast_title)) {
                update_post_meta($post_id, '_seopigeon_title', sanitize_text_field($yoast_title));
                $results['titles']++;
                $has_yoast_data = true;
            }
        }
        
        // Meta Description - Use Yoast's actual rendered value
        if (in_array($import_type, ['all', 'descriptions'])) {
            $yoast_desc = '';
            if (!$post) {
                $post = get_post($post_id);
            }
            
            // First try to get raw meta value (custom description set by user)
            $yoast_desc = get_post_meta($post_id, '_yoast_wpseo_metadesc', true);
            
            // If no custom description, try WPSEO_Meta to get with template processing
            if (empty($yoast_desc) && class_exists('WPSEO_Meta') && $post) {
                $meta_desc = WPSEO_Meta::get_value('metadesc', $post_id);
                
                // If we got a value with variables, process it
                if (!empty($meta_desc)) {
                    if (strpos($meta_desc, '%%') !== false && function_exists('wpseo_replace_vars')) {
                        $yoast_desc = wpseo_replace_vars($meta_desc, $post);
                    } else {
                        $yoast_desc = $meta_desc;
                    }
                }
                
                // If still empty, Yoast is using default template - build it manually
                if (empty($yoast_desc)) {
                    // Get default meta description template from Yoast options
                    $yoast_options = get_option('wpseo_titles', []);
                    $default_template = isset($yoast_options['metadesc-' . $post->post_type]) 
                        ? $yoast_options['metadesc-' . $post->post_type] 
                        : '';
                    
                    if (!empty($default_template) && function_exists('wpseo_replace_vars')) {
                        $yoast_desc = wpseo_replace_vars($default_template, $post);
                    }
                }
            }
            
            // Fallback to other meta keys
            if (empty($yoast_desc)) {
                $yoast_desc = get_post_meta($post_id, '_wpseo_edit_metadesc', true);
            }
            
            // Final fallback: generate from excerpt or content
            if (empty($yoast_desc) && $post) {
                if (!empty($post->post_excerpt)) {
                    $yoast_desc = wp_trim_words($post->post_excerpt, 30, '');
                } else {
                    $yoast_desc = wp_trim_words(strip_shortcodes($post->post_content), 30, '');
                }
            }
            
            // Clean up - remove Yoast variables if any remain
            if (!empty($yoast_desc)) {
                $yoast_desc = preg_replace('/%%[a-z_]+%%/i', '', $yoast_desc);
                $yoast_desc = preg_replace('/\s+/u', ' ', $yoast_desc); // Normalize whitespace
                $yoast_desc = trim($yoast_desc);
            }
            
            if (!empty($yoast_desc)) {
                update_post_meta($post_id, '_seopigeon_description', sanitize_textarea_field($yoast_desc));
                $results['descriptions']++;
                $has_yoast_data = true;
            }
        }
        
        // Focus Keyword
        if (in_array($import_type, ['all', 'keywords'])) {
            $yoast_keyword = get_post_meta($post_id, '_yoast_wpseo_focuskw', true);
            
            // Try alternative keys
            if (empty($yoast_keyword)) {
                $yoast_keyword = get_post_meta($post_id, '_wpseo_edit_focuskw', true);
            }
            if (empty($yoast_keyword)) {
                $yoast_keyword = get_post_meta($post_id, 'wpseo_focuskw', true);
            }
            if (empty($yoast_keyword)) {
                $yoast_keyword = get_post_meta($post_id, '_yoast_wpseo_focus_keywords', true);
            }
            
            if (!empty($yoast_keyword)) {
                update_post_meta($post_id, '_seopigeon_focus_keyword', sanitize_text_field($yoast_keyword));
                $results['keywords']++;
                $has_yoast_data = true;
            }
        }
        
        // Canonical & Robots
        if (in_array($import_type, ['all', 'advanced'])) {
            $yoast_canonical = get_post_meta($post_id, '_yoast_wpseo_canonical', true);
            if (!empty($yoast_canonical)) {
                update_post_meta($post_id, '_seopigeon_canonical', esc_url_raw($yoast_canonical));
                $results['canonical']++;
                $has_yoast_data = true;
            }
            
            $noindex = get_post_meta($post_id, '_yoast_wpseo_meta-robots-noindex', true);
            $nofollow = get_post_meta($post_id, '_yoast_wpseo_meta-robots-nofollow', true);
            
            update_post_meta($post_id, '_seopigeon_robots_index', $noindex === '1' ? 'noindex' : 'index');
            update_post_meta($post_id, '_seopigeon_robots_follow', $nofollow === '1' ? 'nofollow' : 'follow');
            
            if ($noindex !== '' || $nofollow !== '') {
                $has_yoast_data = true;
            }
        }
        
        // Social Meta
        if (in_array($import_type, ['all', 'social'])) {
            $social_fields = [
                '_yoast_wpseo_opengraph-title' => '_seopigeon_og_title',
                '_yoast_wpseo_opengraph-description' => '_seopigeon_og_description',
                '_yoast_wpseo_opengraph-image' => '_seopigeon_og_image',
                '_yoast_wpseo_twitter-title' => '_seopigeon_twitter_title',
                '_yoast_wpseo_twitter-description' => '_seopigeon_twitter_description',
                '_yoast_wpseo_twitter-image' => '_seopigeon_twitter_image',
            ];
            
            foreach ($social_fields as $yoast_key => $sp_key) {
                $value = get_post_meta($post_id, $yoast_key, true);
                if (!empty($value)) {
                    $sanitized = strpos($sp_key, 'image') !== false ? esc_url_raw($value) : 
                        (strpos($sp_key, 'description') !== false ? sanitize_textarea_field($value) : sanitize_text_field($value));
                    update_post_meta($post_id, $sp_key, $sanitized);
                    $results['social']++;
                    $has_yoast_data = true;
                }
            }
        }
        
        // Schema
        if (in_array($import_type, ['all', 'schema'])) {
            $schema = get_post_meta($post_id, '_yoast_wpseo_schema_article_type', true);
            if (empty($schema)) {
                $schema = get_post_meta($post_id, '_yoast_wpseo_schema_page_type', true);
            }
            if (!empty($schema)) {
                update_post_meta($post_id, '_seopigeon_schema_type', $schema);
                $results['schema']++;
                $has_yoast_data = true;
            }
        }
        
        if (!$has_yoast_data) {
            $results['skipped']++;
        }
    }
    
    return $results;
}

/**
 * Import Yoast taxonomy (category/tag) meta data
 */
function seopigeon_import_yoast_taxonomy_meta($import_type, $taxonomies) {
    $results = [
        'processed' => 0, 'titles' => 0, 'descriptions' => 0,
        'keywords' => 0, 'social' => 0, 'canonical' => 0,
        'robots' => 0, 'skipped' => 0,
    ];

    foreach ($taxonomies as $taxonomy) {
        $terms = get_terms([
            'taxonomy' => $taxonomy,
            'hide_empty' => false,
            'fields' => 'ids',
        ]);

        if (is_wp_error($terms)) continue;

        foreach ($terms as $term_id) {
            $has_data = false;
            $results['processed']++;
            $term = get_term($term_id, $taxonomy);

            // Yoast stores taxonomy meta as term_meta with keys like wpseo_title, wpseo_metadesc
            // (no leading underscore, no _yoast_ prefix — different from post meta)

            // SEO Title
            if (in_array($import_type, ['all', 'titles'])) {
                $yoast_title = get_term_meta($term_id, 'wpseo_title', true);

                // Process Yoast variables
                if (!empty($yoast_title) && strpos($yoast_title, '%%') !== false) {
                    if (function_exists('wpseo_replace_vars') && $term) {
                        $yoast_title = wpseo_replace_vars($yoast_title, $term);
                    } else {
                        $yoast_title = preg_replace('/%%[a-z_]+%%/i', '', $yoast_title);
                    }
                }

                // Fallback to term name
                if (empty($yoast_title) && $term) {
                    $yoast_title = $term->name;
                }

                if (!empty($yoast_title)) {
                    $yoast_title = preg_replace('/\s+/u', ' ', trim($yoast_title));
                    update_term_meta($term_id, '_seopigeon_title', sanitize_text_field($yoast_title));
                    $results['titles']++;
                    $has_data = true;
                }
            }

            // Meta Description
            if (in_array($import_type, ['all', 'descriptions'])) {
                $yoast_desc = get_term_meta($term_id, 'wpseo_metadesc', true);

                if (!empty($yoast_desc) && strpos($yoast_desc, '%%') !== false) {
                    if (function_exists('wpseo_replace_vars') && $term) {
                        $yoast_desc = wpseo_replace_vars($yoast_desc, $term);
                    } else {
                        $yoast_desc = preg_replace('/%%[a-z_]+%%/i', '', $yoast_desc);
                    }
                }

                // Fallback to term description
                if (empty($yoast_desc) && $term && !empty($term->description)) {
                    $yoast_desc = wp_trim_words($term->description, 30, '');
                }

                if (!empty($yoast_desc)) {
                    $yoast_desc = preg_replace('/\s+/u', ' ', trim($yoast_desc));
                    update_term_meta($term_id, '_seopigeon_description', sanitize_textarea_field($yoast_desc));
                    $results['descriptions']++;
                    $has_data = true;
                }
            }

            // Focus Keyword
            if (in_array($import_type, ['all', 'keywords'])) {
                $kw = get_term_meta($term_id, 'wpseo_focuskw', true);
                if (!empty($kw)) {
                    update_term_meta($term_id, '_seopigeon_focus_keyword', sanitize_text_field($kw));
                    $results['keywords']++;
                    $has_data = true;
                }
            }

            // Social Meta
            if (in_array($import_type, ['all', 'social'])) {
                $social_map = [
                    'wpseo_opengraph-title'       => '_seopigeon_og_title',
                    'wpseo_opengraph-description'  => '_seopigeon_og_description',
                    'wpseo_opengraph-image'        => '_seopigeon_og_image',
                    'wpseo_twitter-title'          => '_seopigeon_twitter_title',
                    'wpseo_twitter-description'    => '_seopigeon_twitter_description',
                    'wpseo_twitter-image'          => '_seopigeon_twitter_image',
                ];
                foreach ($social_map as $yoast_key => $sp_key) {
                    $val = get_term_meta($term_id, $yoast_key, true);
                    if (!empty($val)) {
                        $sanitized = strpos($sp_key, 'image') !== false ? esc_url_raw($val) :
                            (strpos($sp_key, 'description') !== false ? sanitize_textarea_field($val) : sanitize_text_field($val));
                        update_term_meta($term_id, $sp_key, $sanitized);
                        $results['social']++;
                        $has_data = true;
                    }
                }
            }

            // Canonical & Robots
            if (in_array($import_type, ['all', 'advanced'])) {
                $canonical = get_term_meta($term_id, 'wpseo_canonical', true);
                if (!empty($canonical)) {
                    update_term_meta($term_id, '_seopigeon_canonical', esc_url_raw($canonical));
                    $results['canonical']++;
                    $has_data = true;
                }

                $noindex = get_term_meta($term_id, 'wpseo_noindex', true);
                update_term_meta($term_id, '_seopigeon_robots_index', $noindex === 'noindex' ? 'noindex' : 'index');
                update_term_meta($term_id, '_seopigeon_noindex', $noindex === 'noindex' ? '1' : '');
                if ($noindex !== '') {
                    $results['robots']++;
                    $has_data = true;
                }
            }

            if (!$has_data) {
                $results['skipped']++;
            }
        }
    }

    return $results;
}

// Handle post import
if (isset($_POST['seopigeon_import_yoast_meta']) && check_admin_referer('seopigeon_import_yoast_meta_nonce')) {
    $seopigeon_import_type = sanitize_text_field(wp_unslash($_POST['import_type'] ?? 'all'));
    $seopigeon_post_types = isset($_POST['post_types']) ? array_map('sanitize_text_field', array_map('wp_unslash', wp_unslash((array) $_POST['post_types']))) : ['post', 'page']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
    $seopigeon_results = seopigeon_import_yoast_meta_data($seopigeon_import_type, $seopigeon_post_types);

    // Debug: Show sample meta keys from first post
    $seopigeon_sample_post = get_posts(['post_type' => $seopigeon_post_types, 'posts_per_page' => 1, 'fields' => 'ids']);
    $seopigeon_debug_info = '';
    if (!empty($seopigeon_sample_post)) {
        $seopigeon_sample_id = $seopigeon_sample_post[0];
        $seopigeon_yoast_title = get_post_meta($seopigeon_sample_id, '_yoast_wpseo_title', true);
        $seopigeon_yoast_desc = get_post_meta($seopigeon_sample_id, '_yoast_wpseo_metadesc', true);
        $seopigeon_sp_title = get_post_meta($seopigeon_sample_id, '_seopigeon_title', true);
        $seopigeon_sp_desc = get_post_meta($seopigeon_sample_id, '_seopigeon_description', true);
        $seopigeon_all_meta = get_post_meta($seopigeon_sample_id);
        $seopigeon_yoast_keys = array_filter(array_keys($seopigeon_all_meta), function($k) { return strpos($k, 'yoast') !== false || strpos($k, 'wpseo') !== false; });

        $seopigeon_debug_info = '<details style="margin-top: 10px;"><summary>Debug Info (Sample Post: ' . $seopigeon_sample_id . ')</summary>';
        $seopigeon_debug_info .= '<p>Yoast Title (_yoast_wpseo_title): ' . (empty($seopigeon_yoast_title) ? 'EMPTY (will be generated from post title)' : esc_html($seopigeon_yoast_title)) . '</p>';
        $seopigeon_debug_info .= '<p>Yoast Desc (_yoast_wpseo_metadesc): ' . (empty($seopigeon_yoast_desc) ? 'EMPTY (will be generated from excerpt)' : esc_html($seopigeon_yoast_desc)) . '</p>';
        $seopigeon_debug_info .= '<p>Imported Pigeon SEO Title: ' . (empty($seopigeon_sp_title) ? 'EMPTY' : esc_html($seopigeon_sp_title)) . '</p>';
        $seopigeon_debug_info .= '<p>Imported Pigeon SEO Desc: ' . (empty($seopigeon_sp_desc) ? 'EMPTY' : esc_html($seopigeon_sp_desc)) . '</p>';
        $seopigeon_debug_info .= '<p>All Yoast/WPSEO keys: ' . esc_html(implode(', ', $seopigeon_yoast_keys)) . '</p>';
        $seopigeon_debug_info .= '</details>';
    }

    echo '<div class="notice notice-success">
        <p><strong>Import Complete!</strong></p>
        <ul style="margin: 10px 0;">
            <li>Posts processed: ' . esc_html($seopigeon_results['processed']) . '</li>
            <li>Titles imported: ' . esc_html($seopigeon_results['titles']) . '</li>
            <li>Descriptions imported: ' . esc_html($seopigeon_results['descriptions']) . '</li>
            <li>Keywords imported: ' . esc_html($seopigeon_results['keywords']) . '</li>
            <li>Social meta imported: ' . esc_html($seopigeon_results['social']) . '</li>
            <li>Canonical/robots imported: ' . esc_html($seopigeon_results['canonical']) . '</li>
            <li>Schema imported: ' . esc_html($seopigeon_results['schema']) . '</li>
            <li>Skipped: ' . esc_html($seopigeon_results['skipped']) . '</li>
        </ul>
        ' . wp_kses_post( $seopigeon_debug_info ) . '
    </div>';
}

// Handle taxonomy import
if (isset($_POST['seopigeon_import_yoast_taxonomy']) && check_admin_referer('seopigeon_import_yoast_taxonomy_nonce')) {
    $seopigeon_import_type = sanitize_text_field(wp_unslash($_POST['taxonomy_import_type'] ?? 'all'));
    $seopigeon_taxonomies = isset($_POST['taxonomies']) ? array_map('sanitize_text_field', array_map('wp_unslash', wp_unslash((array) $_POST['taxonomies']))) : ['category']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
    $seopigeon_results = seopigeon_import_yoast_taxonomy_meta($seopigeon_import_type, $seopigeon_taxonomies);

    echo '<div class="notice notice-success">
        <p><strong>Taxonomy Import Complete!</strong></p>
        <ul style="margin: 10px 0;">
            <li>Terms processed: ' . esc_html($seopigeon_results['processed']) . '</li>
            <li>Titles imported: ' . esc_html($seopigeon_results['titles']) . '</li>
            <li>Descriptions imported: ' . esc_html($seopigeon_results['descriptions']) . '</li>
            <li>Keywords imported: ' . esc_html($seopigeon_results['keywords']) . '</li>
            <li>Social meta imported: ' . esc_html($seopigeon_results['social']) . '</li>
            <li>Canonical/robots imported: ' . esc_html($seopigeon_results['canonical'] + $seopigeon_results['robots']) . '</li>
            <li>Skipped (no Yoast data): ' . esc_html($seopigeon_results['skipped']) . '</li>
        </ul>
    </div>';
}

$seopigeon_post_types = get_post_types(['public' => true], 'objects');
$seopigeon_available_post_types = [];
foreach ($seopigeon_post_types as $seopigeon_pt) {
    if (!in_array($seopigeon_pt->name, ['attachment', 'revision', 'nav_menu_item'])) {
        $seopigeon_available_post_types[$seopigeon_pt->name] = $seopigeon_pt->label;
    }
}
?>
<div class="wrap">
    <h1><span class="dashicons dashicons-migrate"></span> Import from Yoast SEO</h1>
    
    <div style="max-width: 800px; margin-top: 20px;">
        <div class="postbox">
            <h2 style="padding: 15px 20px; margin: 0; border-bottom: 1px solid #c3c4c7;">Import SEO Meta Data</h2>
            <div class="inside" style="padding: 20px;">
                <p>Import all SEO meta data from Yoast SEO including titles, descriptions, keywords, social meta, and more.</p>
                
                <form method="post" action="" onsubmit="return confirm('Start importing? This may take a few minutes.');">
                    <?php wp_nonce_field('seopigeon_import_yoast_meta_nonce'); ?>
                    
                    <table class="form-table">
                        <tr>
                            <th><label for="import_type">What to Import</label></th>
                            <td>
                                <select name="import_type" id="import_type">
                                    <option value="all">Everything</option>
                                    <option value="titles">Titles Only</option>
                                    <option value="descriptions">Descriptions Only</option>
                                    <option value="keywords">Keywords Only</option>
                                    <option value="social">Social Meta Only</option>
                                    <option value="advanced">Canonical & Robots</option>
                                    <option value="schema">Schema Only</option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th>Post Types</th>
                            <td>
                                <?php foreach ($seopigeon_available_post_types as $seopigeon_slug => $seopigeon_label): ?>
                                <label style="display: block; margin-bottom: 8px;">
                                    <input type="checkbox" name="post_types[]" value="<?php echo esc_attr($seopigeon_slug); ?>"
                                        <?php checked(in_array($seopigeon_slug, ['post', 'page'])); ?> />
                                    <?php echo esc_html($seopigeon_label); ?>
                                </label>
                                <?php endforeach; ?>
                            </td>
                        </tr>
                    </table>
                    
                    <p class="submit">
                        <button type="submit" name="seopigeon_import_yoast_meta" class="button button-primary">
                            <span class="dashicons dashicons-migrate" style="vertical-align: middle;"></span>
                            Start Import
                        </button>
                    </p>
                </form>
            </div>
        </div>
        
        <?php
        // Gather available taxonomies for the taxonomy import section
        $seopigeon_available_taxonomies = [];
        $seopigeon_all_taxonomies = get_taxonomies(['public' => true], 'objects');
        foreach ($seopigeon_all_taxonomies as $seopigeon_tax) {
            if (!in_array($seopigeon_tax->name, ['post_format', 'nav_menu'])) {
                $seopigeon_count = wp_count_terms(['taxonomy' => $seopigeon_tax->name, 'hide_empty' => false]);
                $seopigeon_available_taxonomies[$seopigeon_tax->name] = $seopigeon_tax->label . ' (' . intval($seopigeon_count) . ')';
            }
        }
        ?>

        <div class="postbox" style="margin-top: 20px;">
            <h2 style="padding: 15px 20px; margin: 0; border-bottom: 1px solid #c3c4c7;">
                <span class="dashicons dashicons-category" style="vertical-align: middle;"></span>
                Import Taxonomy Meta (Categories, Tags, etc.)
            </h2>
            <div class="inside" style="padding: 20px;">
                <p>Import Yoast SEO meta data from taxonomy terms (categories, tags, WooCommerce product categories, etc.).</p>

                <form method="post" action="" onsubmit="return confirm('Start taxonomy import? This will overwrite existing Pigeon SEO taxonomy meta.');">
                    <?php wp_nonce_field('seopigeon_import_yoast_taxonomy_nonce'); ?>

                    <table class="form-table">
                        <tr>
                            <th><label for="taxonomy_import_type">What to Import</label></th>
                            <td>
                                <select name="taxonomy_import_type" id="taxonomy_import_type">
                                    <option value="all">Everything</option>
                                    <option value="titles">Titles Only</option>
                                    <option value="descriptions">Descriptions Only</option>
                                    <option value="keywords">Keywords Only</option>
                                    <option value="social">Social Meta Only</option>
                                    <option value="advanced">Canonical & Robots</option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th>Taxonomies</th>
                            <td>
                                <?php foreach ($seopigeon_available_taxonomies as $seopigeon_slug => $seopigeon_label): ?>
                                <label style="display: block; margin-bottom: 8px;">
                                    <input type="checkbox" name="taxonomies[]" value="<?php echo esc_attr($seopigeon_slug); ?>"
                                        <?php checked(in_array($seopigeon_slug, ['category', 'post_tag', 'product_cat', 'product_tag'])); ?> />
                                    <?php echo esc_html($seopigeon_label); ?>
                                </label>
                                <?php endforeach; ?>
                            </td>
                        </tr>
                    </table>

                    <p class="submit">
                        <button type="submit" name="seopigeon_import_yoast_taxonomy" class="button button-primary">
                            <span class="dashicons dashicons-category" style="vertical-align: middle;"></span>
                            Import Taxonomy Meta
                        </button>
                    </p>
                </form>
            </div>
        </div>

        <div class="postbox" style="margin-top: 20px;">
            <h2 style="padding: 15px 20px; margin: 0; border-bottom: 1px solid #c3c4c7;">Field Mapping</h2>
            <div class="inside" style="padding: 20px;">
                <table class="widefat">
                    <thead><tr><th>Yoast SEO</th><th>Pigeon SEO</th></tr></thead>
                    <tbody>
                        <tr><td>SEO Title</td><td>SEO Title</td></tr>
                        <tr><td>Meta Description</td><td>Meta Description</td></tr>
                        <tr><td>Focus Keyword</td><td>Focus Keywords</td></tr>
                        <tr><td>Open Graph (Facebook)</td><td>Social Meta</td></tr>
                        <tr><td>Twitter Cards</td><td>Twitter Meta</td></tr>
                        <tr><td>Canonical URL</td><td>Canonical URL</td></tr>
                        <tr><td>Robots Settings</td><td>Robots Index/Follow</td></tr>
                        <tr><td>Schema Type</td><td>Schema Type</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
