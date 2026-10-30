<?php
/**
 * Pigeon SEO Free - the Image Optimizer's daily limit.
 *
 * Free converts SEOPIGEON_WEBP_FREE_DAILY_LIMIT images a day, per site; Premium has no limit. The
 * conversion code is the same in both (inc/image-optimizer.php): it asks the filters below before it
 * converts, and only this file answers them, so the limit is enforced wherever a conversion starts,
 * not just on the screen: the Convert button, the bulk job, and the upload hook.
 *
 * One image is one conversion: its thumbnails come with it.
 */

if (!defined('ABSPATH')) exit;

define('SEOPIGEON_WEBP_FREE_DAILY_LIMIT', 5);

/*
 * The day's count lives in one option row per day, named for the date in the site's own timezone,
 * so "a day" is the one the site owner sees on their clock and the count starts again at their
 * midnight. Not autoloaded: it changes on every conversion and nothing needs it on every request.
 */
function seopigeon_webp_usage_option_name() {
    return 'seopigeon_webp_used_' . wp_date('Ymd');
}

/** How many images were converted today. Read straight from the table: a cached copy could be stale. */
function seopigeon_webp_used_today() {
    global $wpdb;

    $used = $wpdb->get_var($wpdb->prepare(
        "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s",
        seopigeon_webp_usage_option_name()
    ));

    return null === $used ? 0 : max(0, (int) $used);
}

/** Conversions left today. */
function seopigeon_webp_remaining_today() {
    return max(0, SEOPIGEON_WEBP_FREE_DAILY_LIMIT - seopigeon_webp_used_today());
}

/**
 * Take one of today's conversions, or fail if there are none left.
 *
 * The check and the increment are one UPDATE, so two requests converting at the same moment (the
 * bulk job and a click, say) cannot both take the last one.
 *
 * @return string|false The name of the row the conversion was counted in (to give it back to), or false.
 */
function seopigeon_webp_claim_slot() {
    global $wpdb;

    $name = seopigeon_webp_usage_option_name();

    // A new day: start its row, and drop the earlier days'. IGNORE makes this a no-op when it exists.
    $created = $wpdb->query($wpdb->prepare(
        "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, '0', 'no')",
        $name
    ));
    if ($created) {
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s AND option_name <> %s",
            $wpdb->esc_like('seopigeon_webp_used_') . '%',
            $name
        ));
    }

    $taken = $wpdb->query($wpdb->prepare(
        "UPDATE {$wpdb->options} SET option_value = option_value + 1 WHERE option_name = %s AND CAST(option_value AS UNSIGNED) < %d",
        $name,
        SEOPIGEON_WEBP_FREE_DAILY_LIMIT
    ));

    return 1 === (int) $taken ? $name : false;
}

/** Give back a conversion that did not happen. */
function seopigeon_webp_release_slot($name) {
    global $wpdb;

    $wpdb->query($wpdb->prepare(
        "UPDATE {$wpdb->options} SET option_value = option_value - 1 WHERE option_name = %s AND CAST(option_value AS UNSIGNED) > 0",
        $name
    ));
}

function seopigeon_webp_limit_error() {
    return new WP_Error(
        'webp_limit_reached',
        sprintf(
            'Pigeon SEO Free converts %d images a day, and today\'s are used. Try again tomorrow, or upgrade to Premium for no daily limit.',
            SEOPIGEON_WEBP_FREE_DAILY_LIMIT
        ),
        ['status' => 429]
    );
}

/*
 * Before a conversion: take one of today's, or refuse. The names of what was taken are kept by
 * attachment, so a conversion that fails gives back the row it took from, even if midnight has
 * passed in between.
 */
$seopigeon_webp_claims = [];

add_filter('seopigeon_webp_before_convert', function ($allowed, $attachment_id) use (&$seopigeon_webp_claims) {
    if (is_wp_error($allowed)) {
        return $allowed;
    }

    $name = seopigeon_webp_claim_slot();
    if (false === $name) {
        return seopigeon_webp_limit_error();
    }

    $seopigeon_webp_claims[(int) $attachment_id] = $name;

    return $allowed;
}, 10, 2);

add_action('seopigeon_webp_convert_failed', function ($attachment_id) use (&$seopigeon_webp_claims) {
    $attachment_id = (int) $attachment_id;

    if (isset($seopigeon_webp_claims[$attachment_id])) {
        seopigeon_webp_release_slot($seopigeon_webp_claims[$attachment_id]);
        unset($seopigeon_webp_claims[$attachment_id]);
    }
});

/** What the screen shows: the limit, what is used, and when it starts again. */
add_filter('seopigeon_webp_limit_status', function () {
    $used = min(SEOPIGEON_WEBP_FREE_DAILY_LIMIT, seopigeon_webp_used_today());

    return [
        'limit'      => SEOPIGEON_WEBP_FREE_DAILY_LIMIT,
        'used'       => $used,
        'remaining'  => SEOPIGEON_WEBP_FREE_DAILY_LIMIT - $used,
        'resets_at'  => (new DateTimeImmutable('tomorrow', wp_timezone()))->getTimestamp(),
        'upgrade_url' => 'https://seopigeon.com/pricing',
    ];
});

/*
 * A bulk run is cut to what is left today. With nothing left it is refused up front, rather than
 * reporting a run of hundreds that would stop at the first image.
 */
add_filter('seopigeon_webp_bulk_ids', function ($ids) {
    $remaining = seopigeon_webp_remaining_today();

    if ($remaining < 1) {
        return seopigeon_webp_limit_error();
    }

    return array_slice((array) $ids, 0, $remaining);
});
