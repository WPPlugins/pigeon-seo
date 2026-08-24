<?php
/**
 * Pigeon SEO - IndexNow
 *
 * Instantly notifies IndexNow-participating search engines (Bing, Yandex,
 * Seznam, Naver and others — note: NOT Google) when content is published,
 * updated, or removed.
 *
 * How it works:
 *   1. A per-site key is generated once and stored in the plugin settings.
 *   2. The key is served as a virtual file at /{key}.txt for verification
 *      (mirrors how the XML sitemap is served — no filesystem writes).
 *   3. When a public post/page is published, updated, unpublished, trashed,
 *      or deleted, its URL is queued and submitted to the IndexNow API on
 *      `shutdown` (batched + non-blocking, so the editor is never slowed).
 *
 * @package SEO_Pigeon
 * @since 1.3.0
 */

if (!defined('ABSPATH')) exit;

/** IndexNow generic submission endpoint (shared by all participating engines). */
if (!defined('SEOPIGEON_INDEXNOW_ENDPOINT')) {
    define('SEOPIGEON_INDEXNOW_ENDPOINT', 'https://api.indexnow.org/indexnow');
}

/**
 * Dedicated option for IndexNow state.
 *
 * Kept separate from the shared `seopigeon_settings` blob on purpose: several
 * handlers (e.g. the REST settings endpoint) rebuild that blob from scratch and
 * full-replace it, which would otherwise wipe the enabled flag and the key.
 */
if (!defined('SEOPIGEON_INDEXNOW_OPTION')) {
    define('SEOPIGEON_INDEXNOW_OPTION', 'seopigeon_indexnow');
}

/**
 * Read the IndexNow option, normalised.
 *
 * @return array{enabled:bool,key:string}
 */
function seopigeon_indexnow_get_option() {
    $opt = get_option(SEOPIGEON_INDEXNOW_OPTION, []);
    if (!is_array($opt)) {
        $opt = [];
    }

    return [
        'enabled' => !empty($opt['enabled']),
        'key'     => isset($opt['key']) ? (string) $opt['key'] : '',
    ];
}

/**
 * Persist a partial update to the IndexNow option (merges, never clobbers).
 *
 * @param array $changes
 * @return void
 */
function seopigeon_indexnow_update_option($changes) {
    update_option(SEOPIGEON_INDEXNOW_OPTION, array_merge(seopigeon_indexnow_get_option(), $changes));
}

/**
 * Whether the IndexNow feature toggle is on (before runtime guards).
 *
 * @return bool
 */
function seopigeon_indexnow_feature_on() {
    return seopigeon_indexnow_get_option()['enabled'];
}

/**
 * Turn the IndexNow feature on or off.
 *
 * @param bool $on
 * @return void
 */
function seopigeon_indexnow_set_enabled($on) {
    seopigeon_indexnow_update_option(['enabled' => (bool) $on]);
}

/**
 * Whether a string is a valid IndexNow key (8–128 chars: a–z, A–Z, 0–9, dash).
 *
 * @param mixed $key
 * @return bool
 */
function seopigeon_indexnow_is_valid_key($key) {
    return is_string($key) && (bool) preg_match('/^[a-zA-Z0-9-]{8,128}$/', $key);
}

/**
 * Get the site's IndexNow key, optionally generating one if missing.
 *
 * @param bool $create Generate and persist a key when none exists yet.
 * @return string The key, or '' when none exists and $create is false.
 */
function seopigeon_indexnow_get_key($create = false) {
    $key = seopigeon_indexnow_get_option()['key'];

    if (seopigeon_indexnow_is_valid_key($key)) {
        return $key;
    }

    if (!$create) {
        return '';
    }

    // 32 hex chars — always a valid IndexNow key.
    try {
        $key = bin2hex(random_bytes(16));
    } catch (Exception $e) {
        $key = md5(uniqid((string) wp_rand(), true));
    }

    seopigeon_indexnow_update_option(['key' => $key]);

    return $key;
}

/**
 * The host IndexNow submissions are scoped to (the site's domain).
 *
 * @return string
 */
function seopigeon_indexnow_host() {
    return strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
}

/**
 * Is the given host a real, publicly reachable host (not local/dev/private IP)?
 *
 * @param string $host
 * @return bool
 */
function seopigeon_indexnow_is_public_host($host) {
    $host = strtolower((string) $host);

    if ($host === '' || $host === 'localhost' || $host === '127.0.0.1' || $host === '::1') {
        return false;
    }

    // Common local / staging TLDs.
    foreach (['.local', '.test', '.localhost', '.example', '.invalid'] as $suffix) {
        if (substr($host, -strlen($suffix)) === $suffix) {
            return false;
        }
    }

    // Reject private / reserved IP addresses.
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        return (bool) filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }

    // A real domain needs at least one dot.
    return strpos($host, '.') !== false;
}

/**
 * Public URL of the key verification file (/{key}.txt).
 *
 * @param string|null $key
 * @return string Empty string when no key is available.
 */
function seopigeon_indexnow_key_location($key = null) {
    if ($key === null) {
        $key = seopigeon_indexnow_get_key(false);
    }

    return $key ? home_url('/' . $key . '.txt') : '';
}

/**
 * Is IndexNow submission active? (feature on, key present, site indexable,
 * host publicly reachable).
 *
 * @return bool
 */
function seopigeon_indexnow_enabled() {
    if (!seopigeon_indexnow_feature_on()) {
        return false;
    }

    // Respect Settings → Reading → "Discourage search engines".
    if (!get_option('blog_public')) {
        return false;
    }

    if (!seopigeon_indexnow_is_public_host(seopigeon_indexnow_host())) {
        return false;
    }

    return seopigeon_indexnow_is_valid_key(seopigeon_indexnow_get_key(false));
}

/**
 * Serve the key verification file at /{key}.txt (virtual — no filesystem
 * writes, resilient to permissions, mirrors the sitemap approach).
 */
add_action('template_redirect', function () {
    if (empty($_SERVER['REQUEST_URI'])) {
        return;
    }

    $uri  = sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI']));
    $path = wp_parse_url($uri, PHP_URL_PATH);

    // Cheap early-out: only ".txt" requests can match.
    if (!$path || substr($path, -4) !== '.txt') {
        return;
    }

    $key = seopigeon_indexnow_get_key(false);
    if (!seopigeon_indexnow_is_valid_key($key)) {
        return;
    }

    // Search engines request the key file at this exact path (URLs with a file
    // extension are never given a trailing slash), so an exact match is right.
    $expected = wp_parse_url(seopigeon_indexnow_key_location($key), PHP_URL_PATH);
    if ($expected && $path === $expected) {
        // This path resolves to no query, so WordPress has already set a 404
        // via handle_404(); force 200 or IndexNow treats verification as failed.
        status_header(200);
        nocache_headers();
        header('Content-Type: text/plain; charset=utf-8');
        header('X-Robots-Tag: noindex');
        echo esc_html($key); // key is [a-zA-Z0-9-] only; body must equal the key
        exit;
    }
}, 1);

/**
 * In-request queue of URLs to submit. Deduped by URL.
 *
 * @param string|null $url Add a URL, or null to just read the queue.
 * @return string[]
 */
function seopigeon_indexnow_queue($url = null) {
    static $queue = [];

    if ($url !== null) {
        $queue[$url] = true;
    }

    return array_keys($queue);
}

/**
 * Compute the public permalink for a post as if it were published.
 *
 * A raw get_permalink() on a draft/trashed post returns a preview or
 * "__trashed" URL; forcing publish + the "sample" filter yields the real
 * front-end URL so unpublish/trash events resolve correctly.
 *
 * @param WP_Post $post
 * @return string
 */
function seopigeon_indexnow_public_permalink($post) {
    if (!($post instanceof WP_Post)) {
        $post = get_post($post);
    }
    if (!$post) {
        return '';
    }

    if ($post->post_status === 'publish') {
        return (string) get_permalink($post);
    }

    $sample                = clone $post;
    $sample->post_status   = 'publish';
    $sample->filter        = 'sample'; // tells get_permalink() to trust our fields

    // Trashing appends "__trashed" to the slug *before* transition_post_status
    // fires, so strip it to recover the URL the post actually had when public.
    if (is_string($sample->post_name) && substr($sample->post_name, -9) === '__trashed') {
        $sample->post_name = substr($sample->post_name, 0, -9);
    }

    return (string) get_permalink($sample);
}

/**
 * Decide whether a post's URL should be submitted, and queue it if so.
 *
 * @param WP_Post|int $post
 * @return void
 */
function seopigeon_indexnow_maybe_queue($post) {
    if (!seopigeon_indexnow_enabled()) {
        return;
    }

    $post = get_post($post);
    if (!$post) {
        return;
    }

    // Skip revisions and autosaves.
    if (wp_is_post_revision($post->ID) || wp_is_post_autosave($post->ID)) {
        return;
    }

    // Only public, sitemap-eligible post types.
    if (function_exists('seopigeon_should_include_post_type')) {
        if (!seopigeon_should_include_post_type($post->post_type)) {
            return;
        }
    } else {
        $pt = get_post_type_object($post->post_type);
        if (!$pt || empty($pt->public) || !empty($pt->exclude_from_search)) {
            return;
        }
    }

    // Respect per-post noindex (stored by the meta box as _seopigeon_robots_index).
    if (get_post_meta($post->ID, '_seopigeon_robots_index', true) === 'noindex') {
        return;
    }

    $url = seopigeon_indexnow_public_permalink($post);
    if (!$url) {
        return;
    }

    // Only submit URLs on our own host.
    $url_host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
    if ($url_host !== seopigeon_indexnow_host()) {
        return;
    }

    // Debounce: skip a URL already submitted within the dedupe window.
    $ttl = (int) apply_filters('seopigeon_indexnow_dedupe_ttl', 5 * MINUTE_IN_SECONDS);
    if ($ttl > 0 && get_transient('seopigeon_in_' . md5($url))) {
        return;
    }

    // Final opt-out hook for developers.
    if (!apply_filters('seopigeon_indexnow_should_submit', true, $post, $url)) {
        return;
    }

    seopigeon_indexnow_queue($url);
}

// Publish, update, unpublish and trash all pass through here.
add_action('transition_post_status', function ($new_status, $old_status, $post) {
    if (!($post instanceof WP_Post)) {
        return;
    }

    // Ignore auto-drafts and attachment/revision "inherit" noise.
    if ($new_status === 'auto-draft' || $new_status === 'inherit') {
        return;
    }

    // Submit when a URL becomes public (publish/update) or leaves public
    // (unpublish/trash). Private↔private changes are ignored.
    if ($new_status === 'publish' || $old_status === 'publish') {
        seopigeon_indexnow_maybe_queue($post);
    }
}, 10, 3);

// Hard delete of a still-published post (bypasses trash).
add_action('before_delete_post', function ($post_id) {
    $post = get_post($post_id);
    if ($post && $post->post_status === 'publish') {
        seopigeon_indexnow_maybe_queue($post);
    }
}, 10, 1);

// Flush the queue after the response is sent.
add_action('shutdown', function () {
    $urls = seopigeon_indexnow_queue();
    if (empty($urls) || !seopigeon_indexnow_enabled()) {
        return;
    }
    seopigeon_indexnow_submit($urls);
});

/**
 * Submit a batch of URLs to IndexNow. Fire-and-forget (non-blocking).
 *
 * @param string[] $urls
 * @return void
 */
function seopigeon_indexnow_submit($urls) {
    $urls = array_values(array_unique(array_filter((array) $urls)));
    $urls = (array) apply_filters('seopigeon_indexnow_submit_urls', $urls);
    if (empty($urls)) {
        return;
    }

    $key = seopigeon_indexnow_get_key(true);
    if (!seopigeon_indexnow_is_valid_key($key)) {
        return;
    }

    $host         = seopigeon_indexnow_host();
    $key_location = seopigeon_indexnow_key_location($key);
    $endpoint     = (string) apply_filters('seopigeon_indexnow_endpoint', SEOPIGEON_INDEXNOW_ENDPOINT);
    $ttl          = (int) apply_filters('seopigeon_indexnow_dedupe_ttl', 5 * MINUTE_IN_SECONDS);

    // IndexNow accepts up to 10,000 URLs per request; chunk defensively.
    foreach (array_chunk($urls, 10000) as $chunk) {
        $payload = [
            'host'        => $host,
            'key'         => $key,
            'keyLocation' => $key_location,
            'urlList'     => array_values($chunk),
        ];

        $response = wp_remote_post($endpoint, [
            'timeout'    => 5,
            'blocking'   => false,
            'headers'    => [
                'Content-Type' => 'application/json; charset=utf-8',
                'Accept'       => 'application/json',
            ],
            'body'       => wp_json_encode($payload),
            'user-agent' => 'Pigeon SEO/' . (defined('SEOPIGEON_VERSION') ? SEOPIGEON_VERSION : '1.0') . '; ' . home_url('/'),
        ]);

        if (is_wp_error($response)) {
            error_log('Pigeon SEO IndexNow error: ' . $response->get_error_message()); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
        }
    }

    // Debounce future submissions of these URLs.
    if ($ttl > 0) {
        foreach ($urls as $u) {
            set_transient('seopigeon_in_' . md5($u), time(), $ttl);
        }
    }

    // Surface a status line for the settings page.
    set_transient('seopigeon_indexnow_last', [
        'time'  => time(),
        'count' => count($urls),
    ], WEEK_IN_SECONDS);

    do_action('seopigeon_indexnow_submitted', $urls);
}
