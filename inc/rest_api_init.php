<?php
/**
 * Pigeon SEO - rest api init
 */
if (!defined('ABSPATH')) exit;


add_action('rest_api_init', function() {
    // REST API: SEO status for dashboard (with_seo, without_seo counts)
    register_rest_route('seopigeon/v1', '/seo-status', [
        'methods' => 'GET',
        'callback' => 'seopigeon_rest_seo_status',
        'permission_callback' => function() {
            return current_user_can('edit_posts');
        }
    ]);

    register_rest_route('seopigeon/v1', '/internal-links', [
        'methods' => 'POST',
        'callback' => 'seopigeon_rest_internal_links',
        'permission_callback' => function() {
            return current_user_can('edit_posts');
        },
        'args' => [
            'keyword' => [
                'required' => true,
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field'
            ],
            'post_id' => [
                'type' => 'integer',
                'default' => 0
            ]
        ]
    ]);
    
    // REST API: Get posts for Bulk Editor
    register_rest_route('seopigeon/v1', '/posts', [
        'methods' => 'GET',
        'callback' => 'seopigeon_rest_get_posts',
        // The route answers for whichever post type the caller names, so the
        // capability has to come from that type — `edit_posts` is only the
        // capability of the default one. Without this, anyone who may edit a
        // post could read SEO meta out of a custom type they have no access to.
        'permission_callback' => function($request) {
            return seopigeon_rest_can_edit_post_type($request->get_param('post_type'));
        },
        'args' => [
            'post_type' => [
                'type' => 'string',
                'default' => 'post',
                'sanitize_callback' => 'sanitize_key',
                'validate_callback' => 'seopigeon_rest_can_edit_post_type'
            ],
            'per_page' => [
                'type' => 'integer',
                'default' => 50
            ],
            'page' => [
                'type' => 'integer',
                'default' => 1
            ],
            'filter' => [
                'type' => 'string',
                'default' => 'all',
                'sanitize_callback' => 'sanitize_text_field'
            ]
        ]
    ]);
    
    // REST API: Update post SEO data
    register_rest_route('seopigeon/v1', '/posts/(?P<id>\d+)/seo', [
        'methods' => 'POST',
        'callback' => 'seopigeon_rest_update_post_seo',
        'permission_callback' => function($request) {
            // edit_posts alone only says the caller edits *something*; this asks
            // whether they may touch the specific post in the URL.
            return current_user_can('edit_post', (int) $request['id']);
        },
        'args' => [
            'id' => [
                'type' => 'integer',
                'required' => true
            ],
            'seo_title' => [
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field'
            ],
            'seo_description' => [
                'type' => 'string',
                'sanitize_callback' => 'sanitize_textarea_field'
            ]
        ]
    ]);

    // REST API: Bulk update posts SEO
    register_rest_route('seopigeon/v1', '/posts/bulk-seo', [
        'methods' => 'POST',
        'callback' => 'seopigeon_rest_bulk_update_seo',
        'permission_callback' => function($request) {
            // The callback writes to arbitrary IDs from the body, so every one of
            // them is authorised here; a single unauthorised ID fails the request.
            $posts = $request->get_param('posts');
            if (!is_array($posts) || [] === $posts) {
                return current_user_can('edit_posts');
            }
            foreach ($posts as $item) {
                $id = is_array($item) ? (int) ($item['id'] ?? 0) : (int) $item;
                if (!$id || !current_user_can('edit_post', $id)) {
                    return false;
                }
            }
            return true;
        },
        'args' => [
            'posts' => [
                'type' => 'array',
                'required' => true
            ]
        ]
    ]);
    
    // REST API: Get audit data
    register_rest_route('seopigeon/v1', '/audit', [
        'methods' => 'GET',
        'callback' => 'seopigeon_rest_get_audit',
        'permission_callback' => function() {
            return current_user_can('edit_posts');
        }
    ]);
    
    // REST API: Quick fix audit issue
    register_rest_route('seopigeon/v1', '/audit/quick-fix', [
        'methods' => 'POST',
        'callback' => 'seopigeon_rest_quick_fix',
        'permission_callback' => function($request) {
            // The callback writes meta to the post named in the body, so the
            // gate asks about that exact post, not "may edit something".
            return current_user_can('edit_post', (int) $request->get_param('post_id'));
        },
        'args' => [
            'post_id' => [
                'type' => 'integer',
                'required' => true
            ],
            'issue_type' => [
                'type' => 'string',
                'required' => true,
                'sanitize_callback' => 'sanitize_text_field'
            ]
        ]
    ]);
    
    
    // REST API: Generate image metadata (all fields)
    
    // REST API: Get available taxonomies
    register_rest_route('seopigeon/v1', '/taxonomies', [
        'methods' => 'GET',
        'callback' => 'seopigeon_rest_get_taxonomies',
        'permission_callback' => function() {
            return current_user_can('manage_options');
        }
    ]);
    
    // REST API: Get taxonomy settings
    register_rest_route('seopigeon/v1', '/taxonomies/(?P<taxonomy>[a-zA-Z0-9_-]+)/settings', [
        'methods' => 'GET',
        'callback' => 'seopigeon_rest_get_taxonomy_settings',
        'permission_callback' => function() {
            return current_user_can('manage_options');
        }
    ]);
    
    // REST API: Update taxonomy settings
    register_rest_route('seopigeon/v1', '/taxonomies/(?P<taxonomy>[a-zA-Z0-9_-]+)/settings', [
        'methods' => 'POST',
        'callback' => 'seopigeon_rest_update_taxonomy_settings',
        'permission_callback' => function() {
            return current_user_can('manage_options');
        },
        'args' => [
            'showInSearch' => ['type' => 'boolean'],
            'seoTitle' => ['type' => 'string'],
            'metaDescription' => ['type' => 'string'],
            'socialImage' => ['type' => 'string'],
            'socialTitle' => ['type' => 'string'],
            'socialDescription' => ['type' => 'string'],
            'schemaType' => ['type' => 'string'],
            'enableSeoControls' => ['type' => 'boolean']
        ]
    ]);
    
    // REST API: Generate specific image field
    
    // REST API: Bulk generate image metadata
    
    // REST API: Update image metadata
    
    // REST API: Settings - GET
    register_rest_route('seopigeon/v1', '/settings', [
        'methods' => 'GET',
        'callback' => 'seopigeon_rest_get_settings',
        'permission_callback' => function() {
            return current_user_can('manage_options');
        }
    ]);
    
    // REST API: Settings - POST (save)
    register_rest_route('seopigeon/v1', '/settings', [
        'methods' => 'POST',
        'callback' => 'seopigeon_rest_save_settings',
        'permission_callback' => function() {
            return current_user_can('manage_options');
        }
    ]);
    
    // REST API: Get SEO Analysis for a post
    register_rest_route('seopigeon/v1', '/posts/(?P<id>\d+)/analysis', [
        'methods' => 'GET',
        'callback' => 'seopigeon_rest_get_post_analysis',
        'permission_callback' => function($request) {
            // edit_posts alone only says the caller edits *something*; this asks
            // whether they may touch the specific post in the URL.
            return current_user_can('edit_post', (int) $request['id']);
        },
        'args' => [
            'id' => [
                'type' => 'integer',
                'required' => true
            ]
        ]
    ]);
    
    // REST API: Save SEO Analysis for a post
    register_rest_route('seopigeon/v1', '/posts/(?P<id>\d+)/analysis', [
        'methods' => 'POST',
        'callback' => 'seopigeon_rest_save_post_analysis',
        'permission_callback' => function($request) {
            // edit_posts alone only says the caller edits *something*; this asks
            // whether they may touch the specific post in the URL.
            return current_user_can('edit_post', (int) $request['id']);
        },
        'args' => [
            'id' => [
                'type' => 'integer',
                'required' => true
            ],
            'focus_keyword' => [
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field'
            ],
            'seo_title' => [
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field'
            ],
            'seo_description' => [
                'type' => 'string',
                'sanitize_callback' => 'sanitize_textarea_field'
            ],
            'og_title' => [
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field'
            ],
            'og_description' => [
                'type' => 'string',
                'sanitize_callback' => 'sanitize_textarea_field'
            ],
            'og_image' => [
                'type' => 'string',
                'sanitize_callback' => 'esc_url_raw'
            ],
            'twitter_title' => [
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field'
            ],
            'twitter_description' => [
                'type' => 'string',
                'sanitize_callback' => 'sanitize_textarea_field'
            ],
            'twitter_image' => [
                'type' => 'string',
                'sanitize_callback' => 'esc_url_raw'
            ]
        ]
    ]);
    
});

/**
 * Whether the current user may work with SEO data for a given post type.
 *
 * Doubles as the permission gate and the argument validator for routes that
 * take a post type from the request. A permission callback runs before
 * argument sanitising, so the value arriving here is raw input and is treated
 * as such. Types with no admin UI are refused outright: they are internal
 * plumbing (revisions, menu items) rather than content anyone edits.
 *
 * @param mixed $post_type Post type name from the request.
 * @return bool
 */
function seopigeon_rest_can_edit_post_type($post_type) {
    if (!is_string($post_type) || '' === $post_type) {
        return false;
    }

    $post_type_object = get_post_type_object(sanitize_key($post_type));
    if (!$post_type_object || empty($post_type_object->show_ui)) {
        return false;
    }

    return current_user_can($post_type_object->cap->edit_posts);
}

function seopigeon_rest_internal_links($request) {
    $keyword = $request->get_param('keyword');
    $current_post_id = $request->get_param('post_id');
    
    if (strlen($keyword) < 2) {
        return new WP_Error('keyword_too_short', 'Keyword too short', ['status' => 400]);
    }
    
    $args = [
        'post_type' => ['post', 'page', 'product'],
        'post_status' => 'publish',
        'posts_per_page' => 10,
        'post__not_in' => $current_post_id ? [$current_post_id] : [], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_post__not_in,WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
        's' => $keyword,
    ];
    
    $query = new WP_Query($args);
    $suggestions = [];
    
    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $suggestions[] = [
                'id' => get_the_ID(),
                'title' => get_the_title(),
                'url' => get_permalink(),
                'type' => get_post_type(),
                'excerpt' => wp_trim_words(get_the_excerpt(), 15)
            ];
        }
    }
    wp_reset_postdata();
    
    return ['suggestions' => $suggestions];
}

// REST API: Get posts for Bulk Editor
function seopigeon_rest_get_posts($request) {
    $post_type = $request->get_param('post_type');

    // Second gate, after sanitising: the permission callback saw the raw value.
    if (!seopigeon_rest_can_edit_post_type($post_type)) {
        return new WP_Error('forbidden', 'You do not have permission to read SEO data for this post type.', ['status' => 403]);
    }

    $per_page = $request->get_param('per_page');
    $page = $request->get_param('page');
    $filter = $request->get_param('filter');
    
    $args = [
        'post_type' => $post_type,
        'post_status' => 'publish',
        'posts_per_page' => $per_page,
        'paged' => $page,
        'orderby' => 'modified',
        'order' => 'DESC'
    ];
    
    // Apply filters
    if ($filter === 'missing_title') {
        $args['meta_query'] = [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
            [
                'key' => '_seopigeon_title',
                'compare' => 'NOT EXISTS'
            ]
        ];
    } elseif ($filter === 'missing_description') {
        $args['meta_query'] = [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
            [
                'key' => '_seopigeon_description',
                'compare' => 'NOT EXISTS'
            ]
        ];
    }
    
    $query = new WP_Query($args);
    $posts = [];
    
    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $post_id = get_the_ID();
            
            $posts[] = [
                'id' => $post_id,
                'title' => get_the_title(),
                'slug' => get_post_field('post_name', $post_id),
                'type' => get_post_type(),
                'status' => get_post_status(),
                'modified' => get_the_modified_date('Y-m-d H:i:s'),
                'seo_title' => get_post_meta($post_id, '_seopigeon_title', true),
                'seo_description' => get_post_meta($post_id, '_seopigeon_description', true),
                'focus_keyword' => get_post_meta($post_id, '_seopigeon_focus_keyword', true),
                'permalink' => get_permalink($post_id)
            ];
        }
    }
    wp_reset_postdata();
    
    return [
        'posts' => $posts,
        'total' => $query->found_posts,
        'total_pages' => $query->max_num_pages,
        'current_page' => $page
    ];
}

// REST API: Update single post SEO
function seopigeon_rest_update_post_seo($request) {
    $post_id = $request->get_param('id');
    $seo_title = $request->get_param('seo_title');
    $seo_description = $request->get_param('seo_description');
    
    $post = get_post($post_id);
    if (!$post) {
        return new WP_Error('post_not_found', 'Post not found', ['status' => 404]);
    }

    if (!current_user_can('edit_post', $post_id)) {
        return new WP_Error('forbidden', 'You do not have permission to edit this post.', ['status' => 403]);
    }

    // Save SEO title
    if ($seo_title !== null) {
        if (empty($seo_title)) {
            delete_post_meta($post_id, '_seopigeon_title');
        } else {
            update_post_meta($post_id, '_seopigeon_title', sanitize_text_field($seo_title));
        }
    }

    // Save SEO description
    if ($seo_description !== null) {
        if (empty($seo_description)) {
            delete_post_meta($post_id, '_seopigeon_description');
        } else {
            update_post_meta($post_id, '_seopigeon_description', sanitize_textarea_field($seo_description));
        }
    }
    
    return [
        'success' => true,
        'message' => 'SEO data updated successfully',
        'post_id' => $post_id
    ];
}


// REST API: Bulk update posts SEO
function seopigeon_rest_bulk_update_seo($request) {
    $posts = $request->get_param('posts');
    $results = [];
    
    foreach ($posts as $post_data) {
        $post_id = intval($post_data['id'] ?? 0);
        if (!$post_id) continue;
        
        $post = get_post($post_id);
        if (!$post) {
            $results[] = ['id' => $post_id, 'status' => 'error', 'message' => 'Post not found'];
            continue;
        }
        
        // Save SEO title
        if (isset($post_data['seo_title'])) {
            if (empty($post_data['seo_title'])) {
                delete_post_meta($post_id, '_seopigeon_title');
            } else {
                update_post_meta($post_id, '_seopigeon_title', sanitize_text_field($post_data['seo_title']));
            }
        }
        
        // Save SEO description
        if (isset($post_data['seo_description'])) {
            if (empty($post_data['seo_description'])) {
                delete_post_meta($post_id, '_seopigeon_description');
            } else {
                update_post_meta($post_id, '_seopigeon_description', sanitize_textarea_field($post_data['seo_description']));
            }
        }
        
        $results[] = ['id' => $post_id, 'status' => 'success'];
    }
    
    return [
        'success' => true,
        'processed' => count($results),
        'results' => $results
    ];
}

// REST API: Get SEO status for dashboard (with_seo, without_seo)
function seopigeon_rest_seo_status($request) {
    $post_types = ['post', 'page', 'product'];
    $posts = get_posts([
        'post_type' => $post_types,
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'fields' => 'ids',
    ]);
    $with_seo = 0;
    $without_seo = 0;
    foreach ($posts as $post_id) {
        $seo_title = get_post_meta($post_id, '_seopigeon_title', true);
        $seo_desc = get_post_meta($post_id, '_seopigeon_description', true);
        if (!empty($seo_title) && !empty($seo_desc)) {
            $with_seo++;
        } else {
            $without_seo++;
        }
    }
    return rest_ensure_response([
        'with_seo' => $with_seo,
        'without_seo' => $without_seo,
    ]);
}

// REST API: Get SEO Audit data
function seopigeon_rest_get_audit($request) {
    // Check for cached audit data (cache for 1 hour)
    $cache_key = 'seopigeon_audit_data';
    $cached = get_transient($cache_key);
    
    if ($cached !== false) {
        return $cached;
    }
    
    $post_types = ['post', 'page', 'product'];
    $issues = [];
    $stats = [
        'total_posts' => 0,
        'posts_with_title' => 0,
        'posts_with_description' => 0,
        'posts_with_keyword' => 0,
        'seo_score' => 0
    ];
    
    foreach ($post_types as $post_type) {
        // Limit to 500 posts per type to prevent timeout
        $posts = get_posts([
            'post_type' => $post_type,
            'post_status' => 'publish',
            'posts_per_page' => 500,
            'fields' => 'ids',
            'orderby' => 'modified',
            'order' => 'DESC'
        ]);
        
        foreach ($posts as $post_id) {
            $stats['total_posts']++;
            $post = get_post($post_id);
            
            $seo_title = get_post_meta($post_id, '_seopigeon_title', true);
            $seo_desc = get_post_meta($post_id, '_seopigeon_description', true);
            $focus_keyword = get_post_meta($post_id, '_seopigeon_focus_keyword', true);
            
            if (!empty($seo_title)) $stats['posts_with_title']++;
            if (!empty($seo_desc)) $stats['posts_with_description']++;
            if (!empty($focus_keyword)) $stats['posts_with_keyword']++;
            
            // Check for issues
            if (empty($seo_title)) {
                $issues[] = [
                    'post_id' => $post_id,
                    'post_title' => $post->post_title,
                    'post_type' => $post_type,
                    'issue_type' => 'missing_title',
                    'issue_label' => 'Missing SEO Title',
                    'severity' => 'high',
                    'permalink' => get_permalink($post_id)
                ];
            } elseif (strlen($seo_title) < 30 || strlen($seo_title) > 70) {
                $issues[] = [
                    'post_id' => $post_id,
                    'post_title' => $post->post_title,
                    'post_type' => $post_type,
                    'issue_type' => 'title_length',
                    'issue_label' => 'Title length not optimal (' . strlen($seo_title) . ' chars)',
                    'severity' => 'medium',
                    'permalink' => get_permalink($post_id)
                ];
            }
            
            if (empty($seo_desc)) {
                $issues[] = [
                    'post_id' => $post_id,
                    'post_title' => $post->post_title,
                    'post_type' => $post_type,
                    'issue_type' => 'missing_description',
                    'issue_label' => 'Missing Meta Description',
                    'severity' => 'high',
                    'permalink' => get_permalink($post_id)
                ];
            } elseif (strlen($seo_desc) < 120 || strlen($seo_desc) > 170) {
                $issues[] = [
                    'post_id' => $post_id,
                    'post_title' => $post->post_title,
                    'post_type' => $post_type,
                    'issue_type' => 'description_length',
                    'issue_label' => 'Description length not optimal (' . strlen($seo_desc) . ' chars)',
                    'severity' => 'medium',
                    'permalink' => get_permalink($post_id)
                ];
            }
            
            if (empty($focus_keyword)) {
                $issues[] = [
                    'post_id' => $post_id,
                    'post_title' => $post->post_title,
                    'post_type' => $post_type,
                    'issue_type' => 'missing_keyword',
                    'issue_label' => 'Missing Focus Keyword',
                    'severity' => 'low',
                    'permalink' => get_permalink($post_id)
                ];
            }
        }
    }
    
    // Calculate SEO score
    if ($stats['total_posts'] > 0) {
        $title_score = ($stats['posts_with_title'] / $stats['total_posts']) * 100;
        $desc_score = ($stats['posts_with_description'] / $stats['total_posts']) * 100;
        $keyword_score = ($stats['posts_with_keyword'] / $stats['total_posts']) * 100;
        $stats['seo_score'] = round(($title_score + $desc_score + $keyword_score) / 3);
    }
    
    // Group issues by severity
    $issues_by_severity = [
        'high' => array_filter($issues, function($i) { return $i['severity'] === 'high'; }),
        'medium' => array_filter($issues, function($i) { return $i['severity'] === 'medium'; }),
        'low' => array_filter($issues, function($i) { return $i['severity'] === 'low'; })
    ];
    
    $result = [
        'stats' => $stats,
        'issues' => array_values($issues),
        'issues_by_severity' => [
            'high' => count($issues_by_severity['high']),
            'medium' => count($issues_by_severity['medium']),
            'low' => count($issues_by_severity['low'])
        ],
        'issues_count' => count($issues),
        'cached' => false
    ];
    
    // Cache the result for 1 hour
    set_transient($cache_key, $result, HOUR_IN_SECONDS);
    
    return $result;
}

// REST API: Quick fix audit issue
function seopigeon_rest_quick_fix($request) {
    $post_id = $request->get_param('post_id');
    $issue_type = $request->get_param('issue_type');
    
    $post = get_post($post_id);
    if (!$post) {
        return new WP_Error('post_not_found', 'Post not found', ['status' => 404]);
    }

    if (!current_user_can('edit_post', $post_id)) {
        return new WP_Error('forbidden', 'You do not have permission to edit this post.', ['status' => 403]);
    }

    $result = ['post_id' => $post_id, 'issue_type' => $issue_type];

    switch ($issue_type) {
        case 'title':
        case 'missing_title':
            // Generate a basic SEO title from post title
            $title = $post->post_title;
            if (strlen($title) > 60) {
                $title = substr($title, 0, 57) . '...';
            }
            update_post_meta($post_id, '_seopigeon_title', $title);
            $result['applied'] = 'Generated SEO title from post title';
            break;
            
        case 'description':
        case 'missing_description':
            // Generate description from excerpt or content
            $excerpt = $post->post_excerpt ?: wp_trim_words($post->post_content, 30);
            if (strlen($excerpt) > 160) {
                $excerpt = substr($excerpt, 0, 157) . '...';
            }
            update_post_meta($post_id, '_seopigeon_description', $excerpt);
            $result['applied'] = 'Generated meta description from content';
            break;
            
        case 'title_length':
            // Trim or extend title
            $current_title = get_post_meta($post_id, '_seopigeon_title', true) ?: $post->post_title;
            if (strlen($current_title) > 60) {
                $current_title = substr($current_title, 0, 57) . '...';
            }
            update_post_meta($post_id, '_seopigeon_title', $current_title);
            $result['applied'] = 'Adjusted title length';
            break;
            
        case 'description_length':
            // Adjust description length
            $current_desc = get_post_meta($post_id, '_seopigeon_description', true) ?: '';
            if (strlen($current_desc) > 170) {
                $current_desc = substr($current_desc, 0, 167) . '...';
            }
            update_post_meta($post_id, '_seopigeon_description', $current_desc);
            $result['applied'] = 'Adjusted description length';
            break;
            
        default:
            return new WP_Error('unknown_issue', 'Unknown issue type', ['status' => 400]);
    }
    
    $result['success'] = true;
    return $result;
}




/**
 * REST API: Get available taxonomies
 */
function seopigeon_rest_get_taxonomies() {
    $taxonomies = get_taxonomies(['public' => true], 'objects');
    $result = [];
    $indexed = [];
    
    $excluded = ['nav_menu', 'link_category', 'post_format'];
    $saved_settings = get_option('seopigeon_taxonomy_settings', []);
    
    foreach ($taxonomies as $tax) {
        if (in_array($tax->name, $excluded)) {
            continue;
        }
        
        $settings = isset($saved_settings[$tax->name]) ? $saved_settings[$tax->name] : [];
        
        // Get term count - handle both old and new WordPress versions
        $term_count = 0;
        if (function_exists('wp_count_terms')) {
            // WordPress 4.5+ uses array argument
            $term_count = wp_count_terms(['taxonomy' => $tax->name, 'hide_empty' => false]);
            if (is_wp_error($term_count)) {
                $term_count = 0;
            }
        }
        
        $result[] = [
            'name' => $tax->name,
            'label' => $tax->label,
            'count' => intval($term_count),
            'settings' => [
                'showInSearch' => $settings['showInSearch'] ?? true,
                'seoTitle' => $settings['seoTitle'] ?? '%term_name% %sep% %site_name%',
                'metaDescription' => $settings['metaDescription'] ?? '%term_description%',
                'socialImage' => $settings['socialImage'] ?? '',
                'socialTitle' => $settings['socialTitle'] ?? '%term_name%',
                'socialDescription' => $settings['socialDescription'] ?? '%term_description%',
                'schemaType' => $settings['schemaType'] ?? 'CollectionPage',
                'enableSeoControls' => $settings['enableSeoControls'] ?? true
            ]
        ];
        
        if ($settings['showInSearch'] ?? true) {
            $indexed[] = $tax->name;
        }
    }
    
    // Ensure we always have at least category and post_tag
    if (empty($result)) {
        $default_taxonomies = ['category' => 'Categories', 'post_tag' => 'Tags'];
        foreach ($default_taxonomies as $tax_name => $tax_label) {
            if (taxonomy_exists($tax_name)) {
                $term_count = wp_count_terms(['taxonomy' => $tax_name, 'hide_empty' => false]);
                if (is_wp_error($term_count)) {
                    $term_count = 0;
                }
                
                $result[] = [
                    'name' => $tax_name,
                    'label' => $tax_label,
                    'count' => intval($term_count),
                    'settings' => [
                        'showInSearch' => true,
                        'seoTitle' => '%term_name% %sep% %site_name%',
                        'metaDescription' => '%term_description%',
                        'socialImage' => '',
                        'socialTitle' => '%term_name%',
                        'socialDescription' => '%term_description%',
                        'schemaType' => 'CollectionPage',
                        'enableSeoControls' => true
                    ]
                ];
                $indexed[] = $tax_name;
            }
        }
    }
    
    return [
        'availableTaxonomies' => $result,
        'indexedTaxonomies' => $indexed
    ];
}

/**
 * REST API: Get single taxonomy settings
 */
function seopigeon_rest_get_taxonomy_settings($request) {
    $taxonomy = $request->get_param('taxonomy');
    
    $tax_obj = get_taxonomy($taxonomy);
    if (!$tax_obj) {
        return new WP_Error('invalid_taxonomy', 'Taxonomy not found', ['status' => 404]);
    }
    
    $saved_settings = get_option('seopigeon_taxonomy_settings', []);
    $settings = $saved_settings[$taxonomy] ?? [];
    
    return [
        'name' => $taxonomy,
        'label' => $tax_obj->label,
        'showInSearch' => $settings['showInSearch'] ?? true,
        'seoTitle' => $settings['seoTitle'] ?? '%term_name% %sep% %site_name%',
        'metaDescription' => $settings['metaDescription'] ?? '%term_description%',
        'socialImage' => $settings['socialImage'] ?? '',
        'socialTitle' => $settings['socialTitle'] ?? '%term_name%',
        'socialDescription' => $settings['socialDescription'] ?? '%term_description%',
        'schemaType' => $settings['schemaType'] ?? 'CollectionPage',
        'enableSeoControls' => $settings['enableSeoControls'] ?? true
    ];
}

/**
 * REST API: Update taxonomy settings
 */
function seopigeon_rest_update_taxonomy_settings($request) {
    $taxonomy = $request->get_param('taxonomy');
    
    $tax_obj = get_taxonomy($taxonomy);
    if (!$tax_obj) {
        return new WP_Error('invalid_taxonomy', 'Taxonomy not found', ['status' => 404]);
    }
    
    $saved_settings = get_option('seopigeon_taxonomy_settings', []);
    
    if (!isset($saved_settings[$taxonomy])) {
        $saved_settings[$taxonomy] = [];
    }
    
    // Update all settings from request
    $fields = [
        'showInSearch' => 'bool',
        'seoTitle' => 'text',
        'metaDescription' => 'textarea',
        'socialImage' => 'url',
        'socialTitle' => 'text',
        'socialDescription' => 'textarea',
        'schemaType' => 'text',
        'enableSeoControls' => 'bool'
    ];
    
    foreach ($fields as $field => $type) {
        $value = $request->get_param($field);
        if ($value !== null) {
            switch ($type) {
                case 'bool':
                    $saved_settings[$taxonomy][$field] = (bool) $value;
                    break;
                case 'text':
                    $saved_settings[$taxonomy][$field] = sanitize_text_field($value);
                    break;
                case 'textarea':
                    $saved_settings[$taxonomy][$field] = sanitize_textarea_field($value);
                    break;
                case 'url':
                    $saved_settings[$taxonomy][$field] = esc_url_raw($value);
                    break;
            }
        }
    }
    
    update_option('seopigeon_taxonomy_settings', $saved_settings);
    
    return [
        'success' => true,
        'taxonomy' => $taxonomy,
        'settings' => $saved_settings[$taxonomy]
    ];
}

