<?php
/**
 * Pigeon SEO Free - Admin Pages
 * Admin menu and render functions. Redirects and the other Premium screens are locked: each opens an upgrade screen.
 */

if (!defined('ABSPATH')) exit;

// Main Menu
/*
 * The React screens draw their own sidebar, which sits hard against the admin
 * menu. This class is what lets the stylesheet drop wp-admin's 20px gutter on
 * those screens only, leaving the PHP ones (Import from Yoast, Settings) with
 * the gutter they expect.
 */
/*
 * The PHP-rendered screens (Import from Yoast, Redirects) are ordinary wp-admin
 * pages; this dresses them like the app. The React screens carry their own
 * stylesheet and only need the class, which the shell CSS keys its gutter rule
 * to.
 */
add_action('admin_enqueue_scripts', function () {
    $page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

    if ('' === $page || 0 !== strpos($page, 'seopigeon')) {
        return;
    }

    wp_enqueue_style(
        'seopigeon-fonts',
        SEOPIGEON_PLUGIN_URL . 'assets/css/fonts.css',
        [],
        SEOPIGEON_VERSION
    );

    wp_enqueue_style(
        'seopigeon-admin-branding',
        SEOPIGEON_PLUGIN_URL . 'assets/pigeon-admin.css',
        ['seopigeon-fonts'],
        SEOPIGEON_VERSION
    );
});

add_filter('admin_body_class', function ($classes) {
    $page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

    if ('' !== $page && 0 === strpos($page, 'seopigeon')) {
        $classes .= ' seopigeon-admin';
        $classes .= in_array($page, array_merge(['seopigeon-free', 'seopigeon-redirects', 'seopigeon-image-optimizer'], array_keys(seopigeon_locked_screens())), true) ? ' seopigeon-app' : '';
    }

    return $classes;
});


/*
 * The PRO badge on the Redirects menu item.
 *
 * Printed on every admin screen rather than only ours, because the admin menu
 * is on every admin screen — the plugin's own stylesheet loads on its pages
 * alone and would leave the badge unstyled everywhere else.
 */
add_action('admin_head', function () {
    ?>
    <style>
        #adminmenu .seopigeon-pro-badge {
            display: inline-block;
            margin-left: 6px;
            padding: 1px 6px;
            border-radius: 999px;
            background: #EB6A00;
            color: #fff;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: .04em;
            line-height: 16px;
            vertical-align: middle;
        }
    </style>
    <?php
});

/*
 * A slim brand bar above the PHP-rendered screens (Settings, Import from
 * Yoast), so they open the way the app screens do. The app draws its own, which
 * is why this skips those pages rather than printing a second one.
 */
add_action('in_admin_header', function () {
    $page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

    if ('' === $page || 0 !== strpos($page, 'seopigeon')) {
        return;
    }

    // Only the full app screen draws its own; everything else takes this one,
    // so a plugin page looks the same whichever menu entry opened it.
    if ('seopigeon-free' === $page) {
        return;
    }
    ?>
    <div class="pigeon-brandbar">
        <img src="<?php echo esc_url(SEOPIGEON_PLUGIN_URL . 'assets/logo-square.svg'); ?>" alt="">
        <strong><?php esc_html_e('Pigeon SEO', 'pigeon-seo'); ?></strong>
        <span><?php esc_html_e('Free', 'pigeon-seo'); ?></span>
    </div>
    <?php
});

/**
 * The Premium screens besides Redirects, which Free shows locked, in the order Premium's menu lists them.
 * Same slugs as Premium's, so upgrading does not move them.
 *
 * slug => [menu title, route of the upgrade screen in the app]
 */
function seopigeon_locked_screens() {
    /*
     * Premium that is installed but not licensed runs this plugin as its free features and puts its own
     * activation screens at these slugs; it empties the list so they are not registered twice.
     */
    return apply_filters('seopigeon_locked_screens', [
        'seopigeon-post-generator' => ['Posts Generator', '/post-generator'],
        'seopigeon-image-seo'      => ['Image SEO', '/image-seo'],
        'seopigeon-audit'          => ['SEO Audit', '/seo-audit'],
        'seopigeon-credits'        => ['Tokens', '/tokens'],
    ]);
}

add_action('admin_menu', function() {
    // The same mark Premium puts in the menu — a generic dashicon here made the
    // two tiers look like two unrelated plugins in the one place you always see.
    add_menu_page('Pigeon SEO', 'Pigeon SEO', 'manage_options', 'seopigeon-free', 'seopigeon_render_react', SEOPIGEON_PLUGIN_URL . 'assets/logo-menu.svg', 100);
    add_submenu_page('seopigeon-free', 'Dashboard', 'Dashboard', 'manage_options', 'seopigeon-free', 'seopigeon_render_react');
    /*
     * Redirects sits in the WordPress menu, where Premium puts it, rather than
     * in the plugin's own sidebar. Free cannot do redirects, so the screen
     * explains what Premium adds — but it belongs in the same place either way,
     * so upgrading does not move the furniture.
     */
    /*
     * The badge is part of the menu title, which is the only place WordPress
     * lets us put markup in this list. Kept out of the page title (first
     * argument) so the browser tab and the heading stay plain words.
     */
    add_submenu_page(
        'seopigeon-free',
        'Redirects',
        'Redirects <span class="seopigeon-pro-badge">PRO</span>',
        'manage_options',
        'seopigeon-redirects',
        'seopigeon_render_redirects_upsell'
    );
    $locked = seopigeon_locked_screens();
    $lock = function ($slug) use ($locked) {
        if (!isset($locked[$slug])) {
            return;
        }
        add_submenu_page(
            'seopigeon-free',
            $locked[$slug][0],
            $locked[$slug][0] . ' <span class="seopigeon-pro-badge">PRO</span>',
            'manage_options',
            $slug,
            'seopigeon_render_locked_upsell'
        );
    };
    $lock('seopigeon-post-generator');
    /*
     * Image Optimizer is part of Free: WebP conversion runs on the site, and so does everything
     * it needs, up to the daily limit (inc/image-optimizer-limit.php). Same menu slug as Premium's,
     * so upgrading does not move it.
     */
    add_submenu_page('seopigeon-free', 'Image Optimizer', 'Image Optimizer', 'manage_options', 'seopigeon-image-optimizer', 'seopigeon_render_image_optimizer');
    $lock('seopigeon-image-seo');
    $lock('seopigeon-audit');
    $lock('seopigeon-credits');
    /*
     * Registered without a parent: the screen still answers at
     * ?page=seopigeon-import-yoast, and is linked from the Dashboard, but it does not
     * take a permanent slot in the menu. Importing from Yoast is something you
     * do once, on the day you switch.
     */
    add_submenu_page(null, 'Import from Yoast', 'Import from Yoast', 'manage_options', 'seopigeon-import-yoast', 'seopigeon_render_import_yoast');
});

function seopigeon_render_react() {
    $build_dir = SEOPIGEON_PLUGIN_DIR . 'react/build/';
    $has_build_files = false;
    if (is_dir($build_dir . 'assets/')) {
        $files = scandir($build_dir . 'assets/');
        foreach ($files as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) === 'js') {
                $has_build_files = true;
                break;
            }
        }
    }
    if ($has_build_files) {
        include SEOPIGEON_PLUGIN_DIR . 'templates/react-admin.php';
    } else {
        include SEOPIGEON_PLUGIN_DIR . 'templates/dashboard.php';
    }
}

function seopigeon_render_404() {
    ?>
    <div class="wrap">
        <h1><span class="dashicons dashicons-warning"></span> 404 Monitor</h1>
        <div class="notice notice-info">
            <p><strong>Feature Coming Soon</strong></p>
            <p>404 monitoring requires database setup. Please check back later.</p>
        </div>
    </div>
    <?php
}


function seopigeon_render_import_yoast() {
    include SEOPIGEON_PLUGIN_DIR . 'templates/import-yoast.php';
}

function seopigeon_render_robots_txt() {
    include SEOPIGEON_PLUGIN_DIR . 'templates/robots-txt.php';
}

/**
 * Redirects — Premium's screen, opened at its own route in the app.
 *
 * Rendering a standalone wp-admin panel here meant the one page advertising
 * Premium was the one page without the plugin's sidebar. Premium maps this
 * same menu entry onto its React route; so does this.
 */
function seopigeon_render_image_optimizer() {
    ?>
    <script>
        // HashRouter reads this on mount, so the page opens where the menu says.
        window.location.hash = '/image-optimizer';
    </script>
    <?php
    seopigeon_render_react();
}

function seopigeon_render_redirects_upsell() {
    ?>
    <script>
        // HashRouter reads this on mount, so the page opens where the menu says.
        window.location.hash = '/redirects';
    </script>
    <?php
    seopigeon_render_react();
}

/**
 * The other locked Premium screens: each opens the same upgrade screen Redirects does, at its own
 * route in the app, so the page is the plugin's page rather than a bare wp-admin panel.
 */
function seopigeon_render_locked_upsell() {
    $page   = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $screen = seopigeon_locked_screens()[$page] ?? null;
    ?>
    <script>
        // HashRouter reads this on mount, so the page opens where the menu says.
        window.location.hash = <?php echo wp_json_encode($screen ? $screen[1] : '/'); ?>;
    </script>
    <?php
    seopigeon_render_react();
}
