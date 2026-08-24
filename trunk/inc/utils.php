<?php
/**
 * Pigeon SEO - Utility Functions
 */
if (!defined('ABSPATH')) exit;

function seopigeon_normalize_url($url) {
    $url = trim($url);
    if (strlen($url) > 1 && substr($url, -1) === '/') {
        $url = rtrim($url, '/');
    }
    return $url;
}
