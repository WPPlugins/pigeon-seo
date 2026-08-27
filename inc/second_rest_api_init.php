<?php
/**
 * Pigeon SEO - Second REST API Init
 * Additional REST API endpoints for advanced features
 */

if (!defined('ABSPATH')) exit;

if (!function_exists('seopigeon_site_has_sitemap')) {
    /**
     * Does this site serve a sitemap?
     *
     * This used to be file_exists(ABSPATH . 'sitemap.xml'), which is false on
     * essentially every install: the sitemap is produced on the fly by a rewrite
     * rule, no file is ever written, and ABSPATH is not always the web root. So
     * llms.txt quietly left out the sitemap index line for everybody.
     *
     * Both /sitemap.xml and /sitemap_index.xml are answered by the same rewrite
     * (see inc/init_sitemap_save_post.php), so the real question is whether the
     * feature is switched on. A physical file still counts, for sites where
     * something else writes one.
     *
     * @return bool
     */
    function seopigeon_site_has_sitemap() {
        $settings = get_option('seopigeon_settings', []);

        if (is_array($settings)) {
            $enabled = $settings['enableSitemap'] ?? $settings['enable_sitemap'] ?? null;

            if (null !== $enabled) {
                return (bool) $enabled;
            }
        }

        // Same default as the generator: on unless turned off.
        return true;
    }
}

if (!function_exists('seopigeon_site_has_static_sitemap_file')) {
    /**
     * A sitemap written to disk by something other than this plugin.
     *
     * @return bool
     */
    function seopigeon_site_has_static_sitemap_file() {
        return file_exists(ABSPATH . 'sitemap.xml') || file_exists(ABSPATH . 'sitemap_index.xml');
    }
}

if (!function_exists('seopigeon_count_sitemap_urls')) {
    /**
     * Counts the URLs in the site's sitemap.
     *
     * Reads it over HTTP from the sitemap's own address rather than assuming a
     * physical sitemap.xml sits in ABSPATH. The sitemap may be generated on the
     * fly by a rewrite rule, and ABSPATH is not writable — or not the web root —
     * on plenty of installs, so the file check silently reported zero.
     *
     * /sitemap.xml is an index: it lists post-sitemap.xml, page-sitemap.xml and
     * the rest, and contains no <url> element at all. Counting <url> in it alone
     * therefore reported 0 on every site, however many pages were in the
     * sitemap — so the children are followed and their counts added up.
     *
     * @return int Number of <url> entries, or 0 when the sitemap is unreachable.
     */
    function seopigeon_count_sitemap_urls() {
        return seopigeon_count_sitemap_urls_at(home_url('/sitemap.xml'));
    }
}

if (!function_exists('seopigeon_count_sitemap_urls_at')) {
    /**
     * Counts <url> entries at one sitemap address, following an index one level.
     *
     * @param string $url          Sitemap address.
     * @param bool   $follow_index Whether to add up the sitemaps an index lists.
     * @return int
     */
    function seopigeon_count_sitemap_urls_at($url, $follow_index = true) {
        $response = wp_remote_get($url, ['timeout' => 10]);

        if (is_wp_error($response) || 200 !== (int) wp_remote_retrieve_response_code($response)) {
            return 0;
        }

        $body  = wp_remote_retrieve_body($response);
        $count = (int) preg_match_all('/<url>/', $body);

        if ($count || !$follow_index) {
            return $count;
        }

        // No <url> anywhere: this is an index, so add up what it points at. The
        // children are plain sitemaps, so they are not followed any further.
        if (!preg_match_all('#<sitemap>.*?<loc>\s*(.*?)\s*</loc>.*?</sitemap>#s', $body, $matches)) {
            return 0;
        }

        foreach ($matches[1] as $child) {
            $child = html_entity_decode($child, ENT_QUOTES, 'UTF-8');

            // Only follow this site's own sitemaps.
            if (0 !== strpos($child, home_url())) {
                continue;
            }

            $count += seopigeon_count_sitemap_urls_at($child, false);
        }

        return $count;
    }
}

// ============================================
// REST API INIT
// ============================================

add_action('rest_api_init', function() {
    
    // ============================================
    // SITEMAP REST API ENDPOINTS
    // ============================================
    
    // REST API: Get sitemap settings
    register_rest_route('seopigeon/v1', '/sitemap', [
        'methods' => 'GET',
        'callback' => 'seopigeon_rest_get_sitemap_settings',
        'permission_callback' => function() {
            return current_user_can('manage_options');
        }
    ]);
    
    // REST API: Save sitemap settings
    register_rest_route('seopigeon/v1', '/sitemap', [
        'methods' => 'POST',
        'callback' => 'seopigeon_rest_save_sitemap_settings',
        'permission_callback' => function() {
            return current_user_can('manage_options');
        },
        'args' => [
            'priorities' => ['type' => 'object'],
            'exclusions' => ['type' => 'array']
        ]
    ]);
    
    // REST API: Regenerate sitemap
    register_rest_route('seopigeon/v1', '/sitemap/regenerate', [
        'methods' => 'POST',
        'callback' => 'seopigeon_rest_regenerate_sitemap',
        'permission_callback' => function() {
            return current_user_can('manage_options');
        }
    ]);

    // ============================================
    // ROBOTS.TXT REST API ENDPOINTS
    // ============================================

    // REST API: Get robots.txt content
    register_rest_route('seopigeon/v1', '/robots-txt', [
        'methods' => 'GET',
        'callback' => 'seopigeon_rest_get_robots_txt',
        'permission_callback' => function() {
            return current_user_can('manage_options');
        }
    ]);

    // REST API: Save robots.txt content
    register_rest_route('seopigeon/v1', '/robots-txt', [
        'methods' => 'POST',
        'callback' => 'seopigeon_rest_save_robots_txt',
        'permission_callback' => function() {
            return current_user_can('manage_options');
        },
        'args' => [
            'content' => [
                'type' => 'string',
                'required' => true,
                'sanitize_callback' => 'sanitize_textarea_field'
            ]
        ]
    ]);

    // REST API: Test/Validate robots.txt
    register_rest_route('seopigeon/v1', '/robots-txt/test', [
        'methods' => 'POST',
        'callback' => 'seopigeon_rest_test_robots_txt',
        'permission_callback' => function() {
            return current_user_can('manage_options');
        },
        'args' => [
            'content' => [
                'type' => 'string',
                'required' => true
            ]
        ]
    ]);

    // ============================================
    // LLMS.TXT REST API ENDPOINTS
    // ============================================

    // REST API: Get llms.txt content
    register_rest_route('seopigeon/v1', '/llms-txt', [
        'methods' => 'GET',
        'callback' => 'seopigeon_rest_get_llms_txt',
        'permission_callback' => function() {
            return current_user_can('manage_options');
        }
    ]);

    // REST API: Save llms.txt content
    register_rest_route('seopigeon/v1', '/llms-txt', [
        'methods' => 'POST',
        'callback' => 'seopigeon_rest_save_llms_txt',
        'permission_callback' => function() {
            return current_user_can('manage_options');
        },
        'args' => [
            'content' => [
                'type' => 'string',
                'required' => true,
                'sanitize_callback' => 'sanitize_textarea_field'
            ]
        ]
    ]);

    // REST API: Test/Validate llms.txt
    register_rest_route('seopigeon/v1', '/llms-txt/test', [
        'methods' => 'POST',
        'callback' => 'seopigeon_rest_test_llms_txt',
        'permission_callback' => function() {
            return current_user_can('manage_options');
        },
        'args' => [
            'content' => [
                'type' => 'string',
                'required' => true
            ]
        ]
    ]);

    // REST API: Get site content for auto-generation
    register_rest_route('seopigeon/v1', '/llms-txt/content', [
        'methods' => 'GET',
        'callback' => 'seopigeon_rest_get_llms_content',
        'permission_callback' => function() {
            return current_user_can('manage_options');
        }
    ]);

    // ============================================
    // POST TYPES LIST ENDPOINT
    // ============================================

    // REST API: Get list of post types for sidebar
    register_rest_route('seopigeon/v1', '/post-types-list', [
        'methods' => 'GET',
        'callback' => 'seopigeon_rest_get_post_types_list',
        'permission_callback' => function() {
            return current_user_can('manage_options');
        }
    ]);

    // REST API: Get list of taxonomies for sidebar
    register_rest_route('seopigeon/v1', '/taxonomies-list', [
        'methods' => 'GET',
        'callback' => 'seopigeon_rest_get_taxonomies_list',
        'permission_callback' => function() {
            return current_user_can('manage_options');
        }
    ]);

    // ============================================
    // POST TYPES MANAGEMENT ENDPOINTS
    // ============================================

    // REST API: Get post types with settings for management page
    register_rest_route('seopigeon/v1', '/post-types', [
        'methods' => 'GET',
        'callback' => 'seopigeon_rest_get_post_types',
        'permission_callback' => function() {
            return current_user_can('manage_options');
        }
    ]);

    // REST API: Get settings for a specific post type
    register_rest_route('seopigeon/v1', '/post-types/(?P<post_type>[a-zA-Z0-9_-]+)/settings', [
        'methods' => 'GET',
        'callback' => 'seopigeon_rest_get_post_type_settings',
        'permission_callback' => function() {
            return current_user_can('manage_options');
        }
    ]);

    // REST API: Save settings for a specific post type
    register_rest_route('seopigeon/v1', '/post-types/(?P<post_type>[a-zA-Z0-9_-]+)/settings', [
        'methods' => 'POST',
        'callback' => 'seopigeon_rest_save_post_type_settings',
        'permission_callback' => function() {
            return current_user_can('manage_options');
        }
    ]);
});

// ============================================
// SITEMAP FUNCTIONS
// ============================================

if (!function_exists('seopigeon_rest_get_sitemap_settings')) {
    /**
     * REST API: Get sitemap settings
     */
    function seopigeon_rest_get_sitemap_settings() {
        $settings = get_option('seopigeon_sitemap_settings', []);
        
        // Get post types
        $post_types = get_post_types(['public' => true], 'objects');
        $excluded = ['attachment', 'revision', 'nav_menu_item'];
        
        $postTypes = [];
        $customPostTypes = [];
        
        foreach ($post_types as $pt) {
            if (in_array($pt->name, $excluded)) continue;
            
            // Check if indexed from post type settings
            $pt_settings = SEOPigeon_Post_Type_Settings::get_settings($pt->name);
            
            if (in_array($pt->name, ['post', 'page'])) {
                $postTypes[$pt->name] = $pt_settings['showInSearch'] ?? true;
            } else {
                $customPostTypes[] = [
                    'name' => $pt->name,
                    'label' => $pt->label,
                    'enabled' => $pt_settings['showInSearch'] ?? true
                ];
            }
        }
        
        // Get taxonomies
        $taxonomies = get_taxonomies(['public' => true], 'objects');
        $tax_excluded = ['nav_menu', 'link_category', 'post_format'];
        
        $taxonomiesList = [];
        foreach ($taxonomies as $tax) {
            if (in_array($tax->name, $tax_excluded)) continue;
            
            $tax_settings = SEOPigeon_Taxonomy_Settings::get_settings($tax->name);
            $taxonomiesList[$tax->name] = $tax_settings['showInSearch'] ?? true;
        }
        
        return [
            'url' => home_url('/sitemap.xml'),
            'lastGenerated' => $settings['last_generated'] ?? null,
            'urlCount' => $settings['url_count'] ?? 0,
            'postTypes' => $postTypes,
            'customPostTypes' => $customPostTypes,
            'taxonomies' => $taxonomiesList,
            'priorities' => $settings['priorities'] ?? [
                'homepage' => 1.0,
                'post' => 0.8,
                'page' => 0.8,
                'category' => 0.6
            ],
            'exclusions' => $settings['exclusions'] ?? [],
            'regenerationFrequency' => $settings['regeneration_frequency'] ?? 'manual'
        ];
    }
}

if (!function_exists('seopigeon_rest_save_sitemap_settings')) {
    /**
     * REST API: Save sitemap settings
     */
    function seopigeon_rest_save_sitemap_settings($request) {
        $settings = get_option('seopigeon_sitemap_settings', []);

        $priorities = $request->get_param('priorities');
        $exclusions = $request->get_param('exclusions');
        $frequency  = $request->get_param('regenerationFrequency');

        if (is_array($priorities)) {
            $clean = [];
            foreach ($priorities as $key => $val) {
                $clean[sanitize_text_field($key)] = max(0.0, min(1.0, floatval($val)));
            }
            $settings['priorities'] = $clean;
        }

        if ($exclusions !== null) {
            $settings['exclusions'] = array_map('sanitize_text_field', $exclusions);
        }

        // Handle auto-regeneration frequency
        $allowed_frequencies = ['manual', 'daily', 'weekly', 'monthly'];
        if ($frequency && in_array($frequency, $allowed_frequencies, true)) {
            $settings['regeneration_frequency'] = $frequency;
            seopigeon_schedule_sitemap_cron($frequency);
        }

        update_option('seopigeon_sitemap_settings', $settings);

        return [
            'success' => true,
            'message' => 'Sitemap settings saved successfully'
        ];
    }
}

if (!function_exists('seopigeon_schedule_sitemap_cron')) {
    /**
     * Schedule (or unschedule) the sitemap regeneration cron job.
     *
     * @param string $frequency  'manual' | 'daily' | 'weekly' | 'monthly'
     */
    function seopigeon_schedule_sitemap_cron($frequency) {
        $hook = 'seopigeon_scheduled_sitemap_regeneration';

        // Always clear the existing scheduled event first
        $timestamp = wp_next_scheduled($hook);
        if ($timestamp) {
            wp_unschedule_event($timestamp, $hook);
        }

        if ($frequency === 'manual') {
            // No automatic schedule — user triggers manually only
            return;
        }

        // Map our frequency names to WP-Cron recurrence names
        $recurrence_map = [
            'daily'   => 'daily',
            'weekly'  => 'weekly',
            'monthly' => 'seopigeon_monthly',
        ];

        $recurrence = $recurrence_map[$frequency] ?? 'weekly';
        wp_schedule_event(time(), $recurrence, $hook);
    }
}

// Register 'seopigeon_monthly' cron interval if not already defined
if (!function_exists('seopigeon_add_cron_intervals')) {
    function seopigeon_add_cron_intervals($schedules) {
        if (!isset($schedules['seopigeon_monthly'])) {
            $schedules['seopigeon_monthly'] = [
                'interval' => 30 * DAY_IN_SECONDS,
                'display'  => 'Once every 30 days',
            ];
        }
        return $schedules;
    }
}
add_filter('cron_schedules', 'seopigeon_add_cron_intervals');

// Cron callback: regenerate the sitemap automatically
if (!function_exists('seopigeon_run_scheduled_sitemap_regeneration')) {
    function seopigeon_run_scheduled_sitemap_regeneration() {
        do_action('seopigeon_generate_sitemap');

        $settings = get_option('seopigeon_sitemap_settings', []);
        $settings['last_generated'] = current_time('mysql');

        // Count URLs
        $url_count = seopigeon_count_sitemap_urls();
        $settings['url_count'] = $url_count;
        update_option('seopigeon_sitemap_settings', $settings);
    }
}
add_action('seopigeon_scheduled_sitemap_regeneration', 'seopigeon_run_scheduled_sitemap_regeneration');

if (!function_exists('seopigeon_rest_regenerate_sitemap')) {
    /**
     * REST API: Regenerate sitemap
     */
    function seopigeon_rest_regenerate_sitemap() {
        // Trigger sitemap generation
        do_action('seopigeon_generate_sitemap');

        $settings = get_option('seopigeon_sitemap_settings', []);
        $settings['last_generated'] = current_time('mysql');

        // Count URLs in sitemap
        $url_count = seopigeon_count_sitemap_urls();

        $settings['url_count'] = $url_count;
        update_option('seopigeon_sitemap_settings', $settings);

        return [
            'success' => true,
            'lastGenerated' => $settings['last_generated'],
            'urlCount' => $url_count,
            'message' => 'Sitemap regenerated successfully'
        ];
    }
}

// ============================================
// ROBOTS.TXT FUNCTIONS
// ============================================

if (!function_exists('seopigeon_rest_get_robots_txt')) {
    /**
     * REST API: Get robots.txt content
     */
    function seopigeon_rest_get_robots_txt() {
        // First check for physical file
        $physical_file = ABSPATH . 'robots.txt';
        
        if (file_exists($physical_file) && is_readable($physical_file)) {
            $content = file_get_contents($physical_file);
            return [
                'content' => $content,
                'source' => 'physical',
                'path' => $physical_file
            ];
        }
        
        // Otherwise return from option
        $content = get_option('seopigeon_robots_txt', '');
        
        return [
            'content' => $content,
            'source' => 'database',
            'path' => null
        ];
    }
}

if (!function_exists('seopigeon_rest_save_robots_txt')) {
    /**
     * REST API: Save robots.txt content
     */
    function seopigeon_rest_save_robots_txt($request) {
        $content = $request->get_param('content');
        
        // Validate content - only allow valid robots.txt characters
        if (!is_string($content)) {
            return new WP_Error('invalid_content', 'Content must be a string', ['status' => 400]);
        }
        
        // Basic validation: allow alphanumeric, common symbols, newlines
        // This prevents PHP code injection and other malicious content
        /*
         * Reject what is actually dangerous rather than allow-listing characters.
         *
         * The old allow-list was written for ASCII robots.txt and rejected
         * anything outside it — including the brackets and parentheses of a URL
         * comment, and every non-English character. It called itself protection
         * against PHP injection, but a .txt file is not executed; what matters
         * is that nobody can talk the server into treating it as PHP.
         */
        if (preg_match('/<\\?(?:php|=)/i', $content)) {
            return new WP_Error('invalid_content', 'Content may not contain PHP tags', ['status' => 400]);
        }

        // Control characters other than tab, newline and carriage return.
        if (preg_match('/[\\x00-\\x08\\x0B\\x0C\\x0E-\\x1F]/', $content)) {
            return new WP_Error('invalid_content', 'Content contains control characters', ['status' => 400]);
        }
        
        // Limit content size (10KB max)
        if (strlen($content) > 10240) {
            return new WP_Error('content_too_large', 'Content exceeds maximum size of 10KB', ['status' => 400]);
        }
        
        // Try to save to physical file first
        $physical_file = ABSPATH . 'robots.txt';

        global $wp_filesystem;
        if ( empty( $wp_filesystem ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            WP_Filesystem();
        }

        if ( $wp_filesystem->is_writable( ABSPATH ) ) {
            // Written through WP_Filesystem, which is already set up to answer
            // the is_writable question above: a direct file_put_contents()
            // ignores the credentials and the FTP/SSH transports a host may
            // have configured, and only ever works when PHP owns the file.
            $result = $wp_filesystem->put_contents($physical_file, $content, FS_CHMOD_FILE);
            
            if ($result !== false) {
                return [
                    'success' => true,
                    'message' => 'robots.txt saved to file',
                    'source' => 'physical',
                    'path' => $physical_file
                ];
            }
        }
        
        // Fall back to database
        update_option('seopigeon_robots_txt', wp_kses_post($content));
        
        return [
            'success' => true,
            'message' => 'robots.txt saved to database (file not writable)',
            'source' => 'database',
            'path' => null
        ];
    }
}

if (!function_exists('seopigeon_rest_test_robots_txt')) {
    /**
     * REST API: Test/Validate robots.txt
     */
    function seopigeon_rest_test_robots_txt($request) {
        $content = $request->get_param('content');
        
        $errors = [];
        $warnings = [];
        
        // Basic syntax checks
        $lines = explode("\n", $content);
        $has_user_agent = false;
        $has_sitemap = false;
        $in_user_agent_block = false;
        
        foreach ($lines as $line_num => $line) {
            $line = trim($line);
            
            // Skip empty lines and comments
            if (empty($line) || strpos($line, '#') === 0) {
                continue;
            }
            
            // Check for valid directives
            if (preg_match('/^user-agent:\s*(.+)$/i', $line, $matches)) {
                $has_user_agent = true;
                $in_user_agent_block = true;
                
                if (empty(trim($matches[1]))) {
                    $errors[] = "Line " . ($line_num + 1) . ": User-agent value is empty";
                }
            }
            elseif (preg_match('/^disallow:\s*(.*)$/i', $line, $matches)) {
                if (!$in_user_agent_block) {
                    $warnings[] = "Line " . ($line_num + 1) . ": Disallow without User-agent";
                }
            }
            elseif (preg_match('/^allow:\s*(.*)$/i', $line)) {
                if (!$in_user_agent_block) {
                    $warnings[] = "Line " . ($line_num + 1) . ": Allow without User-agent";
                }
            }
            elseif (preg_match('/^sitemap:\s*(.+)$/i', $line, $matches)) {
                $has_sitemap = true;
                $url = trim($matches[1]);
                
                if (!filter_var($url, FILTER_VALIDATE_URL)) {
                    $warnings[] = "Line " . ($line_num + 1) . ": Sitemap URL may be invalid";
                }
            }
            elseif (preg_match('/^crawl-delay:\s*(.+)$/i', $line, $matches)) {
                $delay = trim($matches[1]);
                if (!is_numeric($delay) || $delay < 0) {
                    $errors[] = "Line " . ($line_num + 1) . ": Crawl-delay must be a positive number";
                }
            }
            elseif (preg_match('/^host:\s*(.+)$/i', $line)) {
                // Host directive is valid but rarely used
            }
            else {
                // Unknown directive
                $warnings[] = "Line " . ($line_num + 1) . ": Unknown directive '" . strtok($line, ':') . "'";
            }
        }
        
        // Check for common issues
        if (!$has_user_agent) {
            $errors[] = "No User-agent directive found";
        }
        
        if (!$has_sitemap) {
            $warnings[] = "No Sitemap directive found (recommended for SEO)";
        }
        
        // Check for potential issues
        if (strpos($content, 'Disallow: /') !== false) {
            $warnings[] = "You have 'Disallow: /' which blocks all crawlers";
        }
        
        $valid = empty($errors);
        
        return [
            'valid' => $valid,
            'errors' => $errors,
            'warnings' => $warnings,
            'message' => $valid ? 
                (empty($warnings) ? 'robots.txt looks good!' : 'Valid with warnings') : 
                'Found ' . count($errors) . ' error(s)',
            'has_user_agent' => $has_user_agent,
            'has_sitemap' => $has_sitemap
        ];
    }
}

// ============================================
// SERP Preview & Analysis Functions
// ============================================

if (!function_exists('seopigeon_rest_analyze_serp')) {
    /**
     * REST API: Analyze SERP preview
     */
    function seopigeon_rest_analyze_serp($request) {
        $title = $request->get_param('title');
        $description = $request->get_param('description');
        $url = $request->get_param('url');
        
        $analysis = [
            'title' => [
                'length' => strlen($title),
                'status' => 'good',
                'message' => ''
            ],
            'description' => [
                'length' => strlen($description),
                'status' => 'good', 
                'message' => ''
            ]
        ];
        
        // Title analysis
        if (strlen($title) < 30) {
            $analysis['title']['status'] = 'warning';
            $analysis['title']['message'] = 'Title is too short (recommended: 50-60 chars)';
        } elseif (strlen($title) > 60) {
            $analysis['title']['status'] = 'warning';
            $analysis['title']['message'] = 'Title may be truncated (recommended: 50-60 chars)';
        }
        
        // Description analysis
        if (strlen($description) < 120) {
            $analysis['description']['status'] = 'warning';
            $analysis['description']['message'] = 'Description is too short (recommended: 150-160 chars)';
        } elseif (strlen($description) > 160) {
            $analysis['description']['status'] = 'warning';
            $analysis['description']['message'] = 'Description may be truncated (recommended: 150-160 chars)';
        }
        
        return [
            'success' => true,
            'analysis' => $analysis
        ];
    }
}

// ============================================
// LLMS.TXT FUNCTIONS
// ============================================

/**
 * Give /llms.txt a real rewrite rule, the same way inc/init_sitemap_save_post.php
 * backs /sitemap.xml. Without a rule WordPress resolves /llms.txt to a 404 long
 * before template_redirect runs, so the file was served with a full body but an
 * HTTP 404 status and crawlers discarded it.
 */
if (!function_exists('seopigeon_register_llms_txt_rewrite')) {
    function seopigeon_register_llms_txt_rewrite() {
        add_rewrite_rule('^llms\.txt$', 'index.php?seopigeon_llms_txt=1', 'top');
    }
}
add_action('init', 'seopigeon_register_llms_txt_rewrite', 20);

if (!function_exists('seopigeon_register_llms_txt_query_var')) {
    function seopigeon_register_llms_txt_query_var($vars) {
        $vars[] = 'seopigeon_llms_txt';
        return $vars;
    }
}
add_filter('query_vars', 'seopigeon_register_llms_txt_query_var');

/**
 * Rewrite rules are stored in the database and plugin *updates* do not fire the
 * activation hook, so flush once per shipped version. Runs on wp_loaded so every
 * rule registered during init (ours, core's, other plugins') is already present.
 */
if (!function_exists('seopigeon_maybe_flush_llms_txt_rewrite')) {
    function seopigeon_maybe_flush_llms_txt_rewrite() {
        if (get_option('seopigeon_rewrite_version') !== SEOPIGEON_VERSION) {
            update_option('seopigeon_rewrite_version', SEOPIGEON_VERSION);
            flush_rewrite_rules(false);
        }
    }
}
add_action('wp_loaded', 'seopigeon_maybe_flush_llms_txt_rewrite');

/**
 * Handle llms.txt request via template_redirect.
 *
 * Priority 1 is deliberate and mirrors the sitemap handler: core's
 * redirect_canonical() runs on this same hook at priority 10, and once is_404()
 * is false it appends a trailing slash to any non-front-page path — it would
 * 301 /llms.txt to /llms.txt/ before the body is ever emitted. Emitting and
 * exiting at priority 1 preempts it entirely, on both flushed and stale sites.
 */
add_action('template_redirect', 'seopigeon_handle_llms_txt_request', 1);

if (!function_exists('seopigeon_handle_llms_txt_request')) {
    function seopigeon_handle_llms_txt_request() {
        $request_uri = esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) );

        // Check if request is for llms.txt. The URI match is kept as a fallback
        // so the endpoint keeps working on sites whose rewrites are not flushed.
        $is_llms_txt = '' !== (string) get_query_var('seopigeon_llms_txt')
            || preg_match('#^/llms\.txt$#', $request_uri)
            || preg_match('#^/llms\.txt\?#', $request_uri);

        if ($is_llms_txt) {
            // Get llms.txt content
            $physical_file = ABSPATH . 'llms.txt';

            if (file_exists($physical_file) && is_readable($physical_file)) {
                $content = file_get_contents($physical_file);
            } else {
                $content = get_option('seopigeon_llms_txt', '');
            }

            // If no content, generate default
            if (empty($content)) {
                $content = seopigeon_generate_default_llms_txt();
            }

            // Belt and braces for sites whose rewrite rules have not been
            // flushed yet: WordPress has already flagged the request 404, and
            // without this the body goes out with a 404 status.
            global $wp_query;
            if ($wp_query instanceof WP_Query) {
                $wp_query->is_404 = false;
            }
            status_header(200);

            // Set headers for plain text
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: public, max-age=3600');

            echo wp_kses( $content, [] ); // Plain text - no HTML allowed
            exit;
        }
    }
}

/**
 * Generate default llms.txt content with rich format like Yoast SEO
 */
if (!function_exists('seopigeon_generate_default_llms_txt')) {
    function seopigeon_generate_default_llms_txt() {
        $site_url = home_url();
        $site_name = get_bloginfo('name');
        $site_description = get_bloginfo('description');
        $sitemap_url = home_url('/sitemap.xml');
        $sitemap_index = home_url('/sitemap_index.xml');
        
        // Header section
        $content = "# {$site_name}:\n";
        $content .= "> {$site_description}\n\n";
        
        $content .= "Generated by Pigeon SEO, this is an llms.txt file, meant for consumption by LLMs.\n\n";

        // Key facts block from Site Representation — the entity details LLMs
        // quote directly (name, contact, address, social profiles). Emitted
        // only when Site Representation has been configured. Handles both the
        // nested (`address` => [...]) and flat address storage shapes.
        $site = get_option('seopigeon_site_representation', []);
        if (is_array($site) && !empty($site['name'])) {
            $facts = ["- Name: {$site['name']}"];
            if (!empty($site['description'])) $facts[] = "- Description: {$site['description']}";
            if (!empty($site['url']))         $facts[] = "- Website: {$site['url']}";
            if (!empty($site['telephone']))   $facts[] = "- Phone: {$site['telephone']}";
            if (!empty($site['email']))       $facts[] = "- Email: {$site['email']}";

            $a = (!empty($site['address']) && is_array($site['address'])) ? $site['address'] : $site;
            $addr = trim(implode(', ', array_filter([
                $a['streetAddress']   ?? '',
                $a['addressLocality'] ?? '',
                $a['addressRegion']   ?? '',
                $a['postalCode']      ?? '',
                $a['addressCountry']  ?? '',
            ])));
            if ($addr) $facts[] = "- Address: {$addr}";

            if (!empty($site['sameAs']) && is_array($site['sameAs'])) {
                $links = array_values(array_filter($site['sameAs']));
                if ($links) $facts[] = "- Profiles: " . implode(', ', $links);
            }

            $content .= "## Key facts\n" . implode("\n", $facts) . "\n\n";
        }

        // Pages section
        $pages = get_posts([
            'post_type' => 'page',
            'posts_per_page' => 10,
            'post_status' => 'publish',
            'orderby' => 'menu_order title',
            'order' => 'ASC'
        ]);
        
        if (!empty($pages)) {
            $content .= "## Pages\n";
            foreach ($pages as $page) {
                $page_title = $page->post_title;
                $page_url = get_permalink($page->ID);
                $content .= "- [{$page_title}]({$page_url})\n";
            }
            $content .= "\n";
        }
        
        // Posts section
        $posts = get_posts([
            'post_type' => 'post',
            'posts_per_page' => 10,
            'post_status' => 'publish',
            'orderby' => 'date',
            'order' => 'DESC'
        ]);
        
        if (!empty($posts)) {
            $content .= "## Posts\n";
            foreach ($posts as $post) {
                $post_title = $post->post_title;
                $post_url = get_permalink($post->ID);
                $excerpt = wp_trim_words($post->post_content, 20, '');
                if (!empty($excerpt)) {
                    $content .= "- [{$post_title}]({$post_url}): {$excerpt}\n";
                } else {
                    $content .= "- [{$post_title}]({$post_url})\n";
                }
            }
            $content .= "\n";
        }
        
        // Get public taxonomies for sections
        $taxonomies = get_taxonomies(['public' => true], 'objects');
        $excluded_taxonomies = ['nav_menu', 'link_category', 'post_format', 'product_type', 'product_visibility', 'product_shipping_class'];
        
        foreach ($taxonomies as $taxonomy) {
            if (in_array($taxonomy->name, $excluded_taxonomies)) continue;
            
            $terms = get_terms([
                'taxonomy' => $taxonomy->name,
                'hide_empty' => true,
                'number' => 10
            ]);
            
            if (!empty($terms) && !is_wp_error($terms)) {
                $content .= "## {$taxonomy->label}\n";
                foreach ($terms as $term) {
                    $term_url = get_term_link($term);
                    if (is_wp_error($term_url)) continue;
                    
                    $description = '';
                    if (!empty($term->description)) {
                        $description = ': ' . wp_trim_words($term->description, 15, '');
                    }
                    $content .= "- [{$term->name}]({$term_url}){$description}\n";
                }
                $content .= "\n";
            }
        }
        
        // Custom post types (excluding default)
        $custom_post_types = get_post_types(['public' => true, '_builtin' => false], 'objects');
        foreach ($custom_post_types as $cpt) {
            if (in_array($cpt->name, ['attachment', 'revision', 'nav_menu_item'])) continue;
            
            $cpt_items = get_posts([
                'post_type' => $cpt->name,
                'posts_per_page' => 5,
                'post_status' => 'publish'
            ]);
            
            if (!empty($cpt_items)) {
                $content .= "## {$cpt->label}\n";
                foreach ($cpt_items as $item) {
                    $item_title = $item->post_title;
                    $item_url = get_permalink($item->ID);
                    $content .= "- [{$item_title}]({$item_url})\n";
                }
                $content .= "\n";
            }
        }
        
        // Optional section with sitemap
        $content .= "## Optional\n";
        if (seopigeon_site_has_sitemap() || seopigeon_site_has_static_sitemap_file()) {
            $content .= "- [Sitemap index]({$sitemap_index})\n";
        }
        $content .= "- [Sitemap]({$sitemap_url})\n";
        
        return $content;
    }
}

if (!function_exists('seopigeon_rest_get_llms_txt')) {
    /**
     * REST API: Get llms.txt content
     */
    function seopigeon_rest_get_llms_txt() {
        // First check for physical file
        $physical_file = ABSPATH . 'llms.txt';
        
        if (file_exists($physical_file) && is_readable($physical_file)) {
            $content = file_get_contents($physical_file);
            return [
                'content' => $content,
                'source' => 'physical',
                'path' => $physical_file,
                'url' => home_url('/llms.txt')
            ];
        }
        
        // Otherwise return from option
        $content = get_option('seopigeon_llms_txt', '');
        
        // If no content in database, generate default
        if (empty($content)) {
            $content = seopigeon_generate_default_llms_txt();
        }
        
        return [
            'content' => $content,
            'source' => 'database',
            'path' => null,
            'url' => home_url('/llms.txt')
        ];
    }
}

if (!function_exists('seopigeon_rest_save_llms_txt')) {
    /**
     * REST API: Save llms.txt content
     */
    function seopigeon_rest_save_llms_txt($request) {
        $content = $request->get_param('content');
        
        // Validate content
        if (!is_string($content)) {
            return new WP_Error('invalid_content', 'Content must be a string', ['status' => 400]);
        }
        
        /*
         * llms.txt is markdown, so it needs brackets, parentheses and quotes —
         * none of which the old allow-list permitted. The file this plugin
         * generates could not be saved back: every link it writes, of the form
         * - [Title](https://…), failed validation with a 400.
         *
         * Non-English site names failed for the same reason. What is checked
         * now is the thing that would actually matter: that the file cannot
         * carry PHP, and that it holds text rather than binary.
         */
        if (preg_match('/<\\?(?:php|=)/i', $content)) {
            return new WP_Error('invalid_content', 'Content may not contain PHP tags', ['status' => 400]);
        }

        if (preg_match('/[\\x00-\\x08\\x0B\\x0C\\x0E-\\x1F]/', $content)) {
            return new WP_Error('invalid_content', 'Content contains control characters', ['status' => 400]);
        }
        
        // Limit content size (50KB max for llms.txt)
        if (strlen($content) > 51200) {
            return new WP_Error('content_too_large', 'Content exceeds maximum size of 50KB', ['status' => 400]);
        }
        
        // Try to save to physical file first
        $physical_file = ABSPATH . 'llms.txt';

        global $wp_filesystem;
        if ( empty( $wp_filesystem ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            WP_Filesystem();
        }

        if ( $wp_filesystem->is_writable( ABSPATH ) ) {
            // See the robots.txt writer above: WP_Filesystem is already
            // initialised here, so the write goes through it too.
            $result = $wp_filesystem->put_contents($physical_file, $content, FS_CHMOD_FILE);
            
            if ($result !== false) {
                return [
                    'success' => true,
                    'message' => 'llms.txt saved to file',
                    'source' => 'physical',
                    'path' => $physical_file
                ];
            }
        }
        
        // Fall back to database
        update_option('seopigeon_llms_txt', wp_kses_post($content));
        
        return [
            'success' => true,
            'message' => 'llms.txt saved to database (file not writable)',
            'source' => 'database',
            'path' => null
        ];
    }
}

if (!function_exists('seopigeon_rest_test_llms_txt')) {
    /**
     * REST API: Test/Validate llms.txt (supports both old and rich formats)
     */
    function seopigeon_rest_test_llms_txt($request) {
        $content = $request->get_param('content');
        
        $errors = [];
        $warnings = [];
        
        // Check for rich format indicators
        $has_markdown_links = preg_match('/\[.+\]\(.+\)/', $content);
        $has_sections = preg_match('/^##\s+/m', $content);
        $has_site_header = preg_match('/^#\s+.+:\s*$/m', $content);
        
        // Check for old format directives
        $lines = explode("\n", $content);
        $has_description = false;
        $has_sitemap = false;
        $has_allow = false;
        
        foreach ($lines as $line_num => $line) {
            $line = trim($line);
            
            // Skip empty lines and comments (lines starting with #)
            if (empty($line) || (strpos($line, '#') === 0 && !preg_match('/^#\s+.+:\s*$/', $line))) {
                continue;
            }
            
            // Check for old format directives
            if (preg_match('/^description:\s*(.+)$/i', $line, $matches)) {
                $has_description = true;
                
                if (empty(trim($matches[1]))) {
                    $warnings[] = "Line " . ($line_num + 1) . ": Description is empty";
                }
            }
            elseif (preg_match('/^sitemap:\s*(.+)$/i', $line, $matches)) {
                $has_sitemap = true;
                $url = trim($matches[1]);
                
                if (!filter_var($url, FILTER_VALIDATE_URL)) {
                    $warnings[] = "Line " . ($line_num + 1) . ": Sitemap URL may be invalid";
                }
            }
            elseif (preg_match('/^allow:\s*(.+)$/i', $line)) {
                $has_allow = true;
            }
            elseif (preg_match('/^disallow:\s*(.+)$/i', $line)) {
                // Disallow is valid
            }
        }
        
        // Check for sitemap in markdown format (rich format)
        if (preg_match('/\[.*sitemap.*\]\((.+)\)/i', $content, $matches)) {
            $has_sitemap = true;
        }
        
        // Rich format checks
        if ($has_sections && !$has_markdown_links) {
            $warnings[] = "Sections found but no markdown links detected";
        }
        
        // Check for recommended items (only for old format)
        if (!$has_sections && !$has_description) {
            $warnings[] = "No Description directive found (recommended)";
        }
        
        if (!$has_sitemap) {
            $warnings[] = "No Sitemap found (recommended)";
        }
        
        $valid = empty($errors);
        
        return [
            'valid' => $valid,
            'errors' => $errors,
            'warnings' => $warnings,
            'message' => $valid ? 
                (empty($warnings) ? 'llms.txt looks good!' : 'Valid with warnings') : 
                'Found ' . count($errors) . ' error(s)',
            'has_description' => $has_description,
            'has_sitemap' => $has_sitemap,
            'has_allow' => $has_allow,
            'format' => ($has_sections || $has_markdown_links) ? 'rich' : 'standard'
        ];
    }
}

if (!function_exists('seopigeon_rest_get_llms_content')) {
    /**
     * REST API: Get site content for llms.txt auto-generation (rich format)
     */
    function seopigeon_rest_get_llms_content() {
        $content = [];
        
        // Get site info
        $content['site_name'] = get_bloginfo('name');
        $content['site_description'] = get_bloginfo('description');
        $content['site_url'] = home_url();
        $content['sitemap_url'] = home_url('/sitemap.xml');
        $content['sitemap_index'] = home_url('/sitemap_index.xml');
        
        // Get Pages
        $pages = get_posts([
            'post_type' => 'page',
            'posts_per_page' => 10,
            'post_status' => 'publish',
            'orderby' => 'menu_order title',
            'order' => 'ASC'
        ]);
        $content['pages'] = [];
        foreach ($pages as $page) {
            $content['pages'][] = [
                'title' => $page->post_title,
                'url' => get_permalink($page->ID)
            ];
        }
        
        // Get Posts
        $posts = get_posts([
            'post_type' => 'post',
            'posts_per_page' => 10,
            'post_status' => 'publish',
            'orderby' => 'date',
            'order' => 'DESC'
        ]);
        $content['posts'] = [];
        foreach ($posts as $post) {
            $post_excerpt = wp_trim_words($post->post_content, 20, '');
            $content['posts'][] = [
                'title' => $post->post_title,
                'url' => get_permalink($post->ID),
                'excerpt' => $post_excerpt
            ];
        }
        
        // Get Taxonomies with Terms
        $taxonomies = get_taxonomies(['public' => true], 'objects');
        $excluded_taxonomies = ['nav_menu', 'link_category', 'post_format', 'product_type', 'product_visibility', 'product_shipping_class'];
        
        $content['taxonomy_sections'] = [];
        foreach ($taxonomies as $taxonomy) {
            if (in_array($taxonomy->name, $excluded_taxonomies)) continue;
            
            $terms = get_terms([
                'taxonomy' => $taxonomy->name,
                'hide_empty' => true,
                'number' => 10
            ]);
            
            if (!empty($terms) && !is_wp_error($terms)) {
                $term_data = [];
                foreach ($terms as $term) {
                    $term_url = get_term_link($term);
                    if (is_wp_error($term_url)) continue;
                    
                    $term_data[] = [
                        'name' => $term->name,
                        'url' => $term_url,
                        'description' => $term->description
                    ];
                }
                
                if (!empty($term_data)) {
                    $content['taxonomy_sections'][] = [
                        'label' => $taxonomy->label,
                        'terms' => $term_data
                    ];
                }
            }
        }
        
        // Get Custom Post Types
        $custom_post_types = get_post_types(['public' => true, '_builtin' => false], 'objects');
        $content['custom_post_types'] = [];
        foreach ($custom_post_types as $cpt) {
            if (in_array($cpt->name, ['attachment', 'revision', 'nav_menu_item'])) continue;
            
            $cpt_items = get_posts([
                'post_type' => $cpt->name,
                'posts_per_page' => 5,
                'post_status' => 'publish'
            ]);
            
            if (!empty($cpt_items)) {
                $items = [];
                foreach ($cpt_items as $item) {
                    $items[] = [
                        'title' => $item->post_title,
                        'url' => get_permalink($item->ID)
                    ];
                }
                $content['custom_post_types'][] = [
                    'label' => $cpt->label,
                    'items' => $items
                ];
            }
        }
        
        // Check for sitemap files
        $has_sitemap = seopigeon_site_has_sitemap() || seopigeon_site_has_static_sitemap_file();
        $content['has_sitemap_index'] = $has_sitemap;
        $content['has_sitemap'] = $has_sitemap;
        
        return $content;
    }
}

// ============================================
// POST TYPES LIST FUNCTIONS
// ============================================

if (!function_exists('seopigeon_rest_get_post_types_list')) {
    /**
     * REST API: Get list of post types for sidebar
     */
    function seopigeon_rest_get_post_types_list() {
        $post_types = get_post_types(['public' => true], 'objects');
        $excluded = ['attachment', 'revision', 'nav_menu_item', 'custom_css', 'customize_changeset'];
        
        $result = [];
        
        foreach ($post_types as $pt) {
            if (in_array($pt->name, $excluded)) {
                continue;
            }
            
            $result[] = [
                'name' => $pt->name,
                'label' => $pt->label,
                'singular_label' => $pt->labels->singular_name ?? $pt->label,
                'has_archive' => $pt->has_archive,
                'menu_icon' => $pt->menu_icon
            ];
        }
        
        return $result;
    }
}

if (!function_exists('seopigeon_rest_get_taxonomies_list')) {
    /**
     * REST API: Get list of taxonomies for sidebar
     */
    function seopigeon_rest_get_taxonomies_list() {
        $taxonomies = get_taxonomies(['public' => true], 'objects');
        $excluded = ['nav_menu', 'link_category', 'post_format'];
        
        $result = [];
        
        foreach ($taxonomies as $tax) {
            if (in_array($tax->name, $excluded)) {
                continue;
            }
            
            $result[] = [
                'name' => $tax->name,
                'label' => $tax->label,
                'singular_label' => $tax->labels->singular_name ?? $tax->label,
                'object_type' => $tax->object_type
            ];
        }
        
        return $result;
    }
}

// ============================================
// POST TYPES MANAGEMENT FUNCTIONS
// ============================================

if (!function_exists('seopigeon_rest_get_post_types')) {
    /**
     * REST API: Get post types with settings for management page
     */
    function seopigeon_rest_get_post_types() {
        $post_types = get_post_types(['public' => true], 'objects');
        $excluded = ['attachment', 'revision', 'nav_menu_item', 'custom_css', 'customize_changeset'];
        
        $result = [];
        
        foreach ($post_types as $pt) {
            if (in_array($pt->name, $excluded)) {
                continue;
            }
            
            // Get post count
            $count = wp_count_posts($pt->name);
            $published_count = isset($count->publish) ? intval($count->publish) : 0;
            
            // Get saved settings
            $settings = get_option('seopigeon_post_type_' . $pt->name, []);
            
            $result[] = [
                'name' => $pt->name,
                'label' => $pt->label,
                'singular_label' => $pt->labels->singular_name ?? $pt->label,
                'count' => $published_count,
                'settings' => [
                    'showInSearch' => $settings['showInSearch'] ?? true,
                    'seoTitle' => $settings['seoTitle'] ?? '%post_title% %sep% %site_name%',
                    'metaDescription' => $settings['metaDescription'] ?? '',
                    'socialImage' => $settings['socialImage'] ?? '',
                    'socialTitle' => $settings['socialTitle'] ?? '%post_title%',
                    'socialDescription' => $settings['socialDescription'] ?? '%post_excerpt%',
                    'schemaType' => $settings['schemaType'] ?? 'WebPage',
                    'articleType' => $settings['articleType'] ?? 'Article',
                    'enableSeoControls' => $settings['enableSeoControls'] ?? true
                ]
            ];
        }
        
        return $result;
    }
}

if (!function_exists('seopigeon_rest_get_post_type_settings')) {
    /**
     * REST API: Get settings for a specific post type
     */
    function seopigeon_rest_get_post_type_settings($request) {
        $post_type = $request->get_param('post_type');
        
        // Validate post type exists
        if (!post_type_exists($post_type)) {
            return new WP_Error('invalid_post_type', 'Post type does not exist', ['status' => 404]);
        }
        
        $settings = get_option('seopigeon_post_type_' . $post_type, []);
        
        return [
            'showInSearch' => $settings['showInSearch'] ?? true,
            'seoTitle' => $settings['seoTitle'] ?? '%post_title% %sep% %site_name%',
            'metaDescription' => $settings['metaDescription'] ?? '',
            'socialImage' => $settings['socialImage'] ?? '',
            'socialTitle' => $settings['socialTitle'] ?? '%post_title%',
            'socialDescription' => $settings['socialDescription'] ?? '%post_excerpt%',
            'schemaType' => $settings['schemaType'] ?? 'WebPage',
            'articleType' => $settings['articleType'] ?? 'Article',
            'enableSeoControls' => $settings['enableSeoControls'] ?? true
        ];
    }
}

if (!function_exists('seopigeon_rest_save_post_type_settings')) {
    /**
     * REST API: Save settings for a specific post type
     */
    function seopigeon_rest_save_post_type_settings($request) {
        $post_type = $request->get_param('post_type');
        
        // Validate post type exists
        if (!post_type_exists($post_type)) {
            return new WP_Error('invalid_post_type', 'Post type does not exist', ['status' => 404]);
        }
        
        $body = $request->get_json_params();
        
        $settings = [
            'showInSearch' => isset($body['showInSearch']) ? (bool) $body['showInSearch'] : true,
            'seoTitle' => sanitize_text_field($body['seoTitle'] ?? '%post_title% %sep% %site_name%'),
            'metaDescription' => sanitize_textarea_field($body['metaDescription'] ?? ''),
            'socialImage' => esc_url_raw($body['socialImage'] ?? ''),
            'socialTitle' => sanitize_text_field($body['socialTitle'] ?? '%post_title%'),
            'socialDescription' => sanitize_textarea_field($body['socialDescription'] ?? '%post_excerpt%'),
            'schemaType' => sanitize_text_field($body['schemaType'] ?? 'WebPage'),
            'articleType' => sanitize_text_field($body['articleType'] ?? 'Article'),
            'enableSeoControls' => isset($body['enableSeoControls']) ? (bool) $body['enableSeoControls'] : true
        ];
        
        update_option('seopigeon_post_type_' . $post_type, $settings);
        
        return ['success' => true, 'message' => 'Settings saved successfully'];
    }
}
