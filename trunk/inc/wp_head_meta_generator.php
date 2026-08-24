<?php
/**
 * Pigeon SEO - wp head meta generator
 */
if (!defined('ABSPATH')) exit;


add_action('wp_head', function() {
    echo '<meta name="generator" content="Pigeon SEO" />' . "\n";
    // Robots meta is handled by SEOPigeon_Meta_Frontend::output_meta_tags()
});

