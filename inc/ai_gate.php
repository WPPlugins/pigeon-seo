<?php
/**
 * Pigeon SEO - AI availability
 *
 * AI generation is a Premium feature, and this download does not carry the code
 * for it: no provider, no handlers, no endpoints. What remains here is the
 * answer the meta box needs in order to explain that — the buttons stay on
 * screen because they are the honest place to say what Premium adds.
 *
 * Premium ships its own generation code and defines SEOPIGEON_PREMIUM, at which
 * point seopigeon_ai_enabled() answers true and the buttons behave normally.
 */
if (!defined('ABSPATH')) exit;

/**
 * Whether AI generation is available on this install.
 *
 * @return bool
 */
function seopigeon_ai_enabled() {
    $enabled = defined('SEOPIGEON_PREMIUM') && SEOPIGEON_PREMIUM;

    /**
     * Filters whether AI generation is available.
     *
     * @param bool $enabled Whether AI generation may run.
     */
    return (bool) apply_filters('seopigeon_ai_enabled', $enabled);
}

/**
 * Where to send someone who wants the feature.
 *
 * @return string
 */
function seopigeon_ai_upgrade_url() {
    return (string) apply_filters('seopigeon_ai_upgrade_url', 'https://seopigeon.com/pricing');
}

/**
 * @return string
 */
function seopigeon_ai_locked_message() {
    return __('AI generation is a Pigeon SEO Premium feature.', 'pigeon-seo');
}
