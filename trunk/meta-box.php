<?php
/**
 * SEO Meta Box - Refactored
 * 
 * This file is now a thin orchestrator that loads class files.
 * The actual logic has been split into:
 * - includes/class-meta-box-main.php - Main orchestrator
 * - includes/class-meta-saver.php - Save handlers
 * - includes/class-meta-frontend.php - Frontend output
 * - includes/class-seo-analyzer.php - SEO analysis
 * - templates/meta-box-template.php - HTML template
 * 
 * Legacy backup: meta-box-legacy.php
 * 
 * @package SEOPigeon
 * @version 1.1.5
 */

if (!defined('ABSPATH')) exit;

// ============================================
// DEFINE CONSTANTS
// ============================================

if (!defined('SEOPIGEON_PLUGIN_DIR')) {
    define('SEOPIGEON_PLUGIN_DIR', plugin_dir_path(__FILE__));
}

if (!defined('SEOPIGEON_PLUGIN_URL')) {
    define('SEOPIGEON_PLUGIN_URL', plugin_dir_url(__FILE__));
}

if (!defined('SEOPIGEON_VERSION')) {
    define('SEOPIGEON_VERSION', '1.2.6');
}

// ============================================
// LOAD REQUIRED CLASS FILES
// ============================================

$seopigeon_required_classes = [
    'class-seo-analyzer.php',
    'class-meta-saver.php',
    'class-meta-frontend.php',
    'class-meta-box-main.php',
    'class-post-type-settings.php',
    'class-taxonomy-settings.php',
    'class-taxonomy-meta.php',
];

foreach ($seopigeon_required_classes as $seopigeon_class_file) {
    $seopigeon_file_path = SEOPIGEON_PLUGIN_DIR . 'includes/' . $seopigeon_class_file;
    if (file_exists($seopigeon_file_path)) {
        require_once $seopigeon_file_path;
    }
}

// ============================================
// INITIALIZE META BOX SYSTEM
// ============================================

add_action('plugins_loaded', function() {
    // Check if main class exists and initialize
    if (class_exists('SEOPigeon_Meta_Box_Main')) {
        SEOPigeon_Meta_Box_Main::init();
    }

    // Initialize taxonomy meta (SEO fields on category/tag edit pages)
    if (class_exists('SEOPigeon_Taxonomy_Meta')) {
        SEOPigeon_Taxonomy_Meta::get_instance();
    }
});

// ============================================
// LEGACY FUNCTION WRAPPERS (for backward compatibility)
// ============================================

/**
 * Legacy wrapper for SEO analysis
 * @deprecated Use SEOPigeon_SEO_Analyzer::analyze()
 */
if (!function_exists('seopigeon_analyze_seo')) {
    function seopigeon_analyze_seo($post_id, $title, $desc, $keyword) {
        if (class_exists('SEOPigeon_SEO_Analyzer')) {
            return SEOPigeon_SEO_Analyzer::analyze($post_id, $title, $desc, $keyword);
        }
        return ['score' => 0, 'status' => 'poor', 'status_text' => 'Needs Improvement', 'issues' => []];
    }
}

/**
 * Legacy wrapper for meta box rendering
 * @deprecated Use SEOPigeon_Meta_Box_Main::render_meta_box()
 */
if (!function_exists('seopigeon_render_meta_box')) {
    function seopigeon_render_meta_box($post) {
        if (class_exists('SEOPigeon_Meta_Box_Main')) {
            SEOPigeon_Meta_Box_Main::render_meta_box($post);
        }
    }
}

/**
 * Legacy wrapper for saving meta box
 * @deprecated Use SEOPigeon_Meta_Saver::save()
 */
if (!function_exists('seopigeon_save_meta_box')) {
    function seopigeon_save_meta_box($post_id, $post) {
        if (class_exists('SEOPigeon_Meta_Saver')) {
            SEOPigeon_Meta_Saver::save($post_id, $post);
        }
    }
}

/**
 * Legacy wrapper for outputting meta tags
 * @deprecated Use SEOPigeon_Meta_Frontend::output_meta_tags()
 */
if (!function_exists('seopigeon_output_meta_tags')) {
    function seopigeon_output_meta_tags() {
        if (class_exists('SEOPigeon_Meta_Frontend')) {
            SEOPigeon_Meta_Frontend::output_meta_tags();
        }
    }
}

/**
 * Legacy wrapper for filtering document title
 * @deprecated Use SEOPigeon_Meta_Frontend::filter_document_title()
 */
if (!function_exists('seopigeon_filter_document_title')) {
    function seopigeon_filter_document_title($title) {
        if (class_exists('SEOPigeon_Meta_Frontend')) {
            return SEOPigeon_Meta_Frontend::filter_document_title($title);
        }
        return $title;
    }
}

