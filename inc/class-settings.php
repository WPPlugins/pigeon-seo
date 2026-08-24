<?php
/**
 * Pigeon SEO Settings API
 * Handles Google OAuth credentials and other plugin settings
 *
 * @package SEO_Pigeon
 * @since 1.2.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class SEOPigeon_Settings
 * Manages plugin settings stored in WordPress options
 */
class SEOPigeon_Settings {
    
    /**
     * Option name for storing all plugin settings
     */
    const OPTION_NAME = 'seopigeon_settings';
    
    /**
     * Legacy constants removed for security
     * Users must configure their own Google OAuth credentials
     */
    
    /**
     * Get plugin settings with defaults
     *
     * @return array Plugin settings
     */
    public static function get_settings() {
        $defaults = [
            'enable_sitemap'        => true,
            'enable_title_generation' => true,
            'enable_meta_generation'  => true,
            'enable_alt_text_generation' => false,
            'title_separator'       => '|',
            'seopigeon_website_key' => '',
        ];
        
        $settings = get_option(self::OPTION_NAME, []);
        
        // Merge with defaults
        $settings = wp_parse_args($settings, $defaults);
        
        return $settings;
    }
    
    /**
     * Save plugin settings
     *
     * @param array $settings Settings to save
     * @return bool True on success, false on failure
     */
    public static function save_settings($settings) {
        // Sanitize settings before saving
        $sanitized = self::sanitize_settings($settings);
        
        return update_option(self::OPTION_NAME, $sanitized);
    }
    
    /**
     * Get Pigeon SEO website key (for API calls to seopigeon.com).
     *
     * @return string Website API key
     */
    public static function get_website_key() {
        return self::get('seopigeon_website_key', '');
    }

    /**
     * Get a specific setting value
     *
     * @param string $key     Setting key
     * @param mixed  $default Default value if not found
     * @return mixed Setting value
     */
    public static function get($key, $default = '') {
        $settings = self::get_settings();
        
        return isset($settings[$key]) ? $settings[$key] : $default;
    }
    
    /**
     * Update a specific setting
     *
     * @param string $key   Setting key
     * @param mixed  $value Setting value
     * @return bool True on success, false on failure
     */
    public static function update($key, $value) {
        $settings = self::get_settings();
        $settings[$key] = $value;
        
        return self::save_settings($settings);
    }
    
    /**
     * Delete a specific setting
     *
     * @param string $key Setting key
     * @return bool True on success, false on failure
     */
    public static function delete($key) {
        $settings = self::get_settings();
        
        if (isset($settings[$key])) {
            unset($settings[$key]);
            return self::save_settings($settings);
        }
        
        return true;
    }
    
    /**
     * Sanitize settings array
     *
     * @param array $settings Raw settings
     * @return array Sanitized settings
     */
    private static function sanitize_settings($settings) {
        $sanitized = [];
        
        foreach ($settings as $key => $value) {
            switch ($key) {
                case 'seopigeon_website_key':
                    $sanitized[$key] = sanitize_text_field($value);
                    break;

                case 'enable_sitemap':
                case 'enable_title_generation':
                case 'enable_meta_generation':
                case 'enable_alt_text_generation':
                case 'title_separator':
                    $sanitized[$key] = sanitize_text_field($value);
                    if (strlen($sanitized[$key]) > 5) {
                        $sanitized[$key] = substr($sanitized[$key], 0, 5);
                    }
                    break;
                    
                default:
                    // For any other keys, sanitize as text
                    $sanitized[$key] = sanitize_text_field($value);
                    break;
            }
        }
        
        return $sanitized;
    }
    
    /**
     * Register settings page
     * Adds Pigeon SEO settings to WordPress admin
     */
    public static function register_settings_page() {
        add_submenu_page(
            'seopigeon-free',
            __('Pigeon SEO Settings', 'pigeon-seo'),
            __('Settings', 'pigeon-seo'),
            'manage_options',
            'seopigeon-settings',
            [__CLASS__, 'render_settings_page']
        );
    }
    
    /**
     * Render settings page
     */
    public static function render_settings_page() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have sufficient permissions.', 'pigeon-seo'));
        }
        
        $settings = self::get_settings();
        $message = '';
        $message_type = '';
        
        // Handle form submission
        if (isset($_POST['seopigeon_settings_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['seopigeon_settings_nonce'])), 'seopigeon_save_settings')) {
            $new_website_key = isset($_POST['seopigeon_website_key']) ? sanitize_text_field(wp_unslash($_POST['seopigeon_website_key'])) : '';
            // Preserve existing key when field is empty (password fields may not submit masked values)
            if (empty($new_website_key) && !empty($settings['seopigeon_website_key'])) {
                $new_website_key = $settings['seopigeon_website_key'];
            }
            $new_settings = array_merge($settings, [
                'enable_sitemap'        => isset($_POST['enable_sitemap']),
                'seopigeon_website_key' => $new_website_key,
            ]);

            // IndexNow is stored in its own option (see inc/indexnow.php) so it
            // survives full-replace saves of the main settings blob.
            if (function_exists('seopigeon_indexnow_set_enabled')) {
                $indexnow_on = isset($_POST['enable_indexnow']);
                seopigeon_indexnow_set_enabled($indexnow_on);
                if ($indexnow_on) {
                    seopigeon_indexnow_get_key(true); // ensure key + verification file exist
                }
            }

            if (self::save_settings($new_settings)) {
                if (!empty($new_website_key) && empty($settings['seopigeon_website_key'])) {
                    seopigeon_activate_license_and_grant_bonus($new_website_key);
                }
                $message = __('Settings saved successfully.', 'pigeon-seo');
                $message_type = 'success';
            } else {
                $message = __('Failed to save settings.', 'pigeon-seo');
                $message_type = 'error';
            }

            // Refresh settings
            $settings = self::get_settings();
        }
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            
            <?php if ($message): ?>
                <div class="notice notice-<?php echo esc_attr($message_type); ?> is-dismissible">
                    <p><?php echo esc_html($message); ?></p>
                </div>
            <?php endif; ?>
            
            <form method="post" action="">
                <?php wp_nonce_field('seopigeon_save_settings', 'seopigeon_settings_nonce'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="seopigeon_website_key"><?php esc_html_e('Pigeon SEO Website Key', 'pigeon-seo'); ?></label></th>
                        <td>
                            <input type="password" name="seopigeon_website_key" id="seopigeon_website_key" value="<?php echo esc_attr($settings['seopigeon_website_key'] ?? ''); ?>" class="regular-text" autocomplete="off">
                            <p class="description"><?php esc_html_e('API key from your Pigeon SEO account dashboard (Website Key). Required for token purchases and sync. Leave blank to keep current key.', 'pigeon-seo'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php esc_html_e('XML Sitemap', 'pigeon-seo'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="enable_sitemap" <?php checked($settings['enable_sitemap']); ?>>
                                <?php esc_html_e('Enable XML sitemap generation', 'pigeon-seo'); ?>
                            </label>
                        </td>
                    </tr>

                    <?php
                    $indexnow_on  = function_exists('seopigeon_indexnow_feature_on') && seopigeon_indexnow_feature_on();
                    $indexnow_key = function_exists('seopigeon_indexnow_get_key') ? seopigeon_indexnow_get_key(false) : '';
                    ?>
                    <tr>
                        <th scope="row"><?php esc_html_e('IndexNow', 'pigeon-seo'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="enable_indexnow" <?php checked($indexnow_on); ?>>
                                <?php esc_html_e('Notify search engines instantly when content changes', 'pigeon-seo'); ?>
                            </label>
                            <p class="description">
                                <?php esc_html_e('Pings Bing, Yandex, Seznam and Naver the moment you publish, update or remove a post or page. Note: Google does not use IndexNow.', 'pigeon-seo'); ?>
                            </p>
                            <?php
                            if ($indexnow_on && $indexnow_key) :
                                $key_url = function_exists('seopigeon_indexnow_key_location')
                                    ? seopigeon_indexnow_key_location($indexnow_key)
                                    : '';
                                $last = get_transient('seopigeon_indexnow_last');
                                ?>
                                <?php if ($key_url) : ?>
                                    <p class="description" style="margin-top:8px;">
                                        <?php esc_html_e('Verification key file:', 'pigeon-seo'); ?>
                                        <a href="<?php echo esc_url($key_url); ?>" target="_blank" rel="noopener"><code><?php echo esc_html($key_url); ?></code></a>
                                    </p>
                                <?php endif; ?>
                                <?php if (is_array($last) && !empty($last['time'])) : ?>
                                    <p class="description">
                                        <?php
                                        printf(
                                            /* translators: 1: number of URLs submitted, 2: human-readable time difference */
                                            esc_html__('Last submitted %1$d URL(s) %2$s ago.', 'pigeon-seo'),
                                            (int) $last['count'],
                                            esc_html(human_time_diff((int) $last['time'], time()))
                                        );
                                        ?>
                                    </p>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
                
                <?php submit_button(__('Save Settings', 'pigeon-seo')); ?>
            </form>
        </div>
        <?php
    }
    
    /**
     * Get indexed taxonomies
     *
     * @return array List of taxonomy names with SEO meta enabled
     */
    public static function get_indexed_taxonomies() {
        $indexed = get_option('seopigeon_taxonomy_index');
        
        // If option doesn't exist or is empty, set default and return it
        if (false === $indexed || !is_array($indexed) || empty($indexed)) {
            $default = ['category', 'post_tag'];
            
            // Add WooCommerce taxonomies if WooCommerce is active
            if (class_exists('WooCommerce')) {
                $default[] = 'product_cat';
                $default[] = 'product_tag';
            }
            
            update_option('seopigeon_taxonomy_index', $default);
            return $default;
        }
        
        // If WooCommerce is active but product_cat/product_tag not in list, add them
        if (class_exists('WooCommerce')) {
            $added_wc = false;
            if (!in_array('product_cat', $indexed)) {
                $indexed[] = 'product_cat';
                $added_wc = true;
            }
            if (!in_array('product_tag', $indexed)) {
                $indexed[] = 'product_tag';
                $added_wc = true;
            }
            if ($added_wc) {
                update_option('seopigeon_taxonomy_index', $indexed);
            }
        }
        
        return $indexed;
    }
    
    /**
     * Check if taxonomy is indexed
     *
     * @param string $taxonomy Taxonomy name
     * @return bool True if enabled
     */
    public static function is_taxonomy_indexed($taxonomy) {
        $indexed = self::get_indexed_taxonomies();
        return in_array($taxonomy, $indexed);
    }
    
    /**
     * Get available taxonomies
     *
     * @return array List of available taxonomies
     */
    public static function get_available_taxonomies() {
        $taxonomies = get_taxonomies(['public' => true], 'objects');
        $result = [];
        
        $excluded = ['nav_menu', 'link_category', 'post_format'];
        
        foreach ($taxonomies as $tax) {
            if (in_array($tax->name, $excluded)) {
                continue;
            }
            
            $result[] = [
                'name' => $tax->name,
                'label' => $tax->label,
                'count' => wp_count_terms($tax->name)
            ];
        }
        
        return $result;
    }
}

// Register settings page
add_action('admin_menu', ['SEOPigeon_Settings', 'register_settings_page'], 20);
