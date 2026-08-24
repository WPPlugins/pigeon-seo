<?php
/**
 * Pigeon SEO - Robots.txt Handler
 * 
 * Handles robots.txt output and custom rules
 *
 * @package SEO_Pigeon_Premium
 */

if (!defined('ABSPATH')) exit;

/**
 * Class SEOPigeon_Robots_Txt_Handler
 */
class SEOPigeon_Robots_Txt_Handler {

    /**
     * Initialize the handler
     */
    public static function init() {
        add_filter('robots_txt', [__CLASS__, 'filter_robots_txt'], 100, 2);
        add_action('do_robots', [__CLASS__, 'maybe_override_robots_txt'], 5);
    }

    /**
     * Filter robots.txt content
     *
     * @param string $output Current robots.txt content
     * @param string $public Whether site is public
     * @return string Modified content
     */
    public static function filter_robots_txt($output, $public) {
        // Check for physical file first
        $physical_file = ABSPATH . 'robots.txt';
        
        if (file_exists($physical_file) && is_readable($physical_file)) {
            // Physical file exists, let it serve normally
            return $output;
        }
        
        // Get custom content from database
        $custom_content = get_option('seopigeon_robots_txt', '');
        
        if (!empty($custom_content)) {
            return $custom_content;
        }
        
        // Return default WordPress robots.txt with sitemap
        return self::get_default_robots_txt($public);
    }

    /**
     * Maybe override robots.txt output completely
     */
    public static function maybe_override_robots_txt() {
        $physical_file = ABSPATH . 'robots.txt';
        
        // If physical file exists, let WordPress handle it normally
        if (file_exists($physical_file)) {
            return;
        }
        
        // Get custom content
        $custom_content = get_option('seopigeon_robots_txt', '');
        
        if (!empty($custom_content)) {
            // Output custom robots.txt
            header('Content-Type: text/plain; charset=utf-8');
            echo esc_textarea($custom_content);
            exit;
        }
        
        // Otherwise, let default WordPress robots.txt handler run
    }

    /**
     * Get default robots.txt content
     *
     * @param string $public Whether site is public
     * @return string Default robots.txt content
     */
    public static function get_default_robots_txt($public = '1') {
        $output = '';
        
        if ('0' == $public) {
            $output .= "User-agent: *\n";
            $output .= "Disallow: /\n";
        } else {
            $site_url = wp_parse_url(site_url());
            $path = (!empty($site_url['path'])) ? $site_url['path'] : '';
            
            $output .= "User-agent: *\n";
            // admin-ajax.php is not guaranteed to live under /wp-admin/ — the
            // admin directory can be moved — so the real address is asked for
            // rather than assembled from the site path.
            $admin_ajax_path = wp_parse_url(admin_url('admin-ajax.php'), PHP_URL_PATH);
            $output .= "Disallow: {$path}/wp-admin/\n";
            $output .= "Allow: " . $admin_ajax_path . "\n";
        }
        
        // Add sitemap
        $sitemap_url = home_url('/sitemap.xml');
        $output .= "\nSitemap: {$sitemap_url}\n";
        
        return $output;
    }

    /**
     * Check if robots.txt file is writable
     *
     * @return bool
     */
    public static function is_file_writable() {
        global $wp_filesystem;
        if ( empty( $wp_filesystem ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            WP_Filesystem();
        }

        $physical_file = ABSPATH . 'robots.txt';

        if ( file_exists( $physical_file ) ) {
            return $wp_filesystem->is_writable( $physical_file );
        }

        return $wp_filesystem->is_writable( ABSPATH );
    }

    /**
     * Save robots.txt content
     *
     * @param string $content Content to save
     * @return array Result array with success status and message
     */
    public static function save_robots_txt($content) {
        $physical_file = ABSPATH . 'robots.txt';
        
        // Sanitize content
        $content = sanitize_textarea_field($content);
        
        // Try to save to physical file. is_file_writable() answers through
        // WP_Filesystem, so the write uses it as well — a direct write would
        // ask one thing and do another, and would fail on any host whose
        // filesystem is reached over FTP or SSH rather than by PHP directly.
        if (self::is_file_writable()) {
            global $wp_filesystem;

            $result = $wp_filesystem->put_contents($physical_file, $content, FS_CHMOD_FILE);
            
            if ($result !== false) {
                // Clear database option since we're using file
                delete_option('seopigeon_robots_txt');
                
                return [
                    'success' => true,
                    'source' => 'physical',
                    'message' => 'Saved to robots.txt file'
                ];
            }
        }
        
        // Fall back to database
        update_option('seopigeon_robots_txt', $content);
        
        return [
            'success' => true,
            'source' => 'database',
            'message' => 'Saved to database (file not writable)'
        ];
    }

    /**
     * Get current robots.txt content
     *
     * @return array Content info with source
     */
    public static function get_content() {
        $physical_file = ABSPATH . 'robots.txt';
        
        if (file_exists($physical_file) && is_readable($physical_file)) {
            return [
                'content' => file_get_contents($physical_file),
                'source' => 'physical',
                'path' => $physical_file
            ];
        }
        
        $content = get_option('seopigeon_robots_txt', '');
        
        if (empty($content)) {
            $content = self::get_default_robots_txt();
        }
        
        return [
            'content' => $content,
            'source' => 'database',
            'path' => null
        ];
    }

    /**
     * Validate robots.txt content
     *
     * @param string $content Content to validate
     * @return array Validation results
     */
    public static function validate_content($content) {
        $errors = [];
        $warnings = [];
        
        $lines = explode("\n", $content);
        $has_user_agent = false;
        $has_sitemap = false;
        $in_user_agent_block = false;
        
        foreach ($lines as $line_num => $line) {
            $line = trim($line);
            
            if (empty($line) || strpos($line, '#') === 0) {
                continue;
            }
            
            if (preg_match('/^user-agent:\s*(.+)$/i', $line, $matches)) {
                $has_user_agent = true;
                $in_user_agent_block = true;
                
                if (empty(trim($matches[1]))) {
                    $errors[] = 'Line ' . ($line_num + 1) . ': User-agent value is empty';
                }
            }
            elseif (preg_match('/^(disallow|allow):\s*(.*)$/i', $line)) {
                if (!$in_user_agent_block) {
                    $warnings[] = 'Line ' . ($line_num + 1) . ': ' . ucfirst(strtolower($matches[1])) . ' without User-agent';
                }
            }
            elseif (preg_match('/^sitemap:\s*(.+)$/i', $line, $matches)) {
                $has_sitemap = true;
                $url = trim($matches[1]);
                
                if (!filter_var($url, FILTER_VALIDATE_URL)) {
                    $warnings[] = 'Line ' . ($line_num + 1) . ': Sitemap URL may be invalid';
                }
            }
            elseif (preg_match('/^crawl-delay:\s*(.+)$/i', $line, $matches)) {
                $delay = trim($matches[1]);
                if (!is_numeric($delay) || $delay < 0) {
                    $errors[] = 'Line ' . ($line_num + 1) . ': Crawl-delay must be a positive number';
                }
            }
        }
        
        if (!$has_user_agent) {
            $errors[] = 'No User-agent directive found';
        }
        
        if (!$has_sitemap) {
            $warnings[] = 'No Sitemap directive found (recommended for SEO)';
        }
        
        if (strpos($content, 'Disallow: /') !== false) {
            $warnings[] = "You have 'Disallow: /' which blocks all crawlers";
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'warnings' => $warnings
        ];
    }
}

// Initialize
SEOPigeon_Robots_Txt_Handler::init();
