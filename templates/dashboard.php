<?php
/**
 * Pigeon SEO - Dashboard Template
 */
if (!defined('ABSPATH')) exit;

$seopigeon_current_user = wp_get_current_user();
$seopigeon_settings = SEOPigeon_Settings::get_settings();
$seopigeon_sitemap_enabled = $seopigeon_settings['enable_sitemap'] ?? true;
$seopigeon_current_page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : 'seopigeon'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
?>

<?php
ob_start();
?>
/* ── Reset & base ── */
.sp-app *,
.sp-app *::before,
.sp-app *::after { box-sizing: border-box; }

.sp-app {
    display: flex;
    min-height: calc(100vh - 32px);
    margin: -10px -20px 0 -2px;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    background: #F5F5F7;
    color: #1E293B;
}

/* ── Sidebar ── */
.sp-sidebar {
    width: 220px;
    min-width: 220px;
    background: #1E293B;
    display: flex;
    flex-direction: column;
    padding: 24px 0;
    min-height: 100%;
}

.sp-logo {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 0 20px 24px 20px;
}

.sp-logo-circle {
    width: 32px;
    height: 32px;
    border-radius: 16px;
    background: #3B82F6;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.sp-logo-circle svg {
    width: 18px;
    height: 18px;
    color: #fff;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.sp-logo-text {
    font-size: 15px;
    font-weight: 700;
    color: #FFFFFF;
    text-decoration: none;
}

/* ── Nav ── */
.sp-nav {
    display: flex;
    flex-direction: column;
    gap: 2px;
    padding: 8px;
}

.sp-nav-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    border-radius: 6px;
    font-size: 14px;
    font-weight: 500;
    color: #94A3B8;
    text-decoration: none;
    transition: background 0.15s, color 0.15s;
    cursor: pointer;
}

.sp-nav-item:hover {
    background: #263248;
    color: #E2E8F0;
}

.sp-nav-item.active {
    background: #334155;
    color: #FFFFFF;
}

.sp-nav-item svg {
    width: 16px;
    height: 16px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
    flex-shrink: 0;
}

.sp-nav-item .sp-nav-chevron {
    margin-left: auto;
    width: 14px;
    height: 14px;
    opacity: 0.6;
}

/* ── Main content ── */
.sp-main {
    flex: 1;
    background: #F8F9FB;
    padding: 40px 48px;
    display: flex;
    flex-direction: column;
    gap: 32px;
    overflow-y: auto;
}

/* ── Welcome heading ── */
.sp-welcome-heading {
    font-size: 26px;
    font-weight: 700;
    color: #1E1E2E;
    margin: 0 0 8px 0;
    line-height: 1.2;
}

.sp-welcome-subtitle {
    font-size: 15px;
    font-weight: 400;
    color: #64748B;
    margin: 0;
    line-height: 1.5;
}

/* ── Section titles ── */
.sp-section-title {
    font-size: 18px;
    font-weight: 600;
    color: #1E1E2E;
    margin: 0 0 16px 0;
}

/* ── Quick links cards ── */
.sp-cards-row {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}

.sp-card {
    background: #FFFFFF;
    border-radius: 12px;
    padding: 24px;
    border: 1px solid #F0F0F5;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    display: flex;
    flex-direction: column;
    gap: 16px;
    text-decoration: none;
    color: inherit;
    transition: box-shadow 0.2s, transform 0.15s;
}

.sp-card:hover {
    box-shadow: 0 4px 16px rgba(0,0,0,0.10);
    transform: translateY(-1px);
    color: inherit;
    text-decoration: none;
}

.sp-card-icon-wrap {
    width: 44px;
    height: 44px;
    border-radius: 22px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.sp-card-icon-wrap svg {
    width: 22px;
    height: 22px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.sp-card-icon-wrap.purple  { background: #EDE9FE; color: #7C3AED; }
.sp-card-icon-wrap.amber   { background: #FEF3C7; color: #D97706; }
.sp-card-icon-wrap.green   { background: #DCFCE7; color: #16A34A; }
.sp-card-icon-wrap.blue    { background: #DBEAFE; color: #2563EB; }
.sp-card-icon-wrap.indigo  { background: #EEF2FF; color: #6366F1; }
.sp-card-icon-wrap.red     { background: #FEE2E2; color: #DC2626; }

.sp-card-body {}

.sp-card-title {
    font-size: 16px;
    font-weight: 600;
    color: #1E293B;
    margin: 0 0 6px 0;
}

.sp-card-desc {
    font-size: 13px;
    color: #64748B;
    margin: 0;
    line-height: 1.5;
}

/* ── Getting started steps ── */
.sp-steps-card {
    background: #FFFFFF;
    border-radius: 12px;
    padding: 24px;
    border: 1px solid #F0F0F5;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.sp-step {
    display: flex;
    align-items: flex-start;
    gap: 16px;
}

.sp-step-badge {
    width: 28px;
    height: 28px;
    border-radius: 14px;
    background: #6366F1;
    color: #fff;
    font-size: 13px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    margin-top: 1px;
}

.sp-step-title {
    font-size: 14px;
    font-weight: 600;
    color: #1E293B;
    margin: 0 0 4px 0;
}

.sp-step-desc {
    font-size: 13px;
    color: #64748B;
    margin: 0;
    line-height: 1.5;
}

/* ── Responsive ── */
@media screen and (max-width: 960px) {
    .sp-sidebar { display: none; }
    .sp-main { padding: 24px 20px; }
    .sp-cards-row { grid-template-columns: 1fr; }
}

@media screen and (min-width: 961px) and (max-width: 1200px) {
    .sp-cards-row { grid-template-columns: repeat(2, 1fr); }
}
<?php
wp_add_inline_style('wp-admin', ob_get_clean());
?>

<div class="sp-app">
<!-- ═══ SIDEBAR ═══ -->
<aside class="sp-sidebar">
    <div class="sp-logo">
        <img src="<?php echo esc_url(plugin_dir_url(dirname(__FILE__)) . 'assets/logo-dark.svg'); ?>" alt="Pigeon SEO" style="height: 32px;" />
    </div>

    <nav class="sp-nav">
        <!-- Dashboard -->
        <a href="<?php echo esc_url(admin_url('admin.php?page=seopigeon')); ?>"
           class="sp-nav-item <?php echo ($seopigeon_current_page === 'seopigeon') ? 'active' : ''; ?>">
            <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
            Dashboard
        </a>

        <!-- Sitemap -->
        <a href="<?php echo esc_url(home_url('/sitemap_index.xml')); ?>" target="_blank"
           class="sp-nav-item <?php echo ($seopigeon_current_page === 'seopigeon-sitemap') ? 'active' : ''; ?>">
            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
            Sitemap
        </a>

        <!-- Post Types -->
        <a href="<?php echo esc_url(admin_url('admin.php?page=seopigeon-post-types')); ?>"
           class="sp-nav-item <?php echo ($seopigeon_current_page === 'seopigeon-post-types') ? 'active' : ''; ?>">
            <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
            Post Types
            <svg class="sp-nav-chevron" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
        </a>

        <!-- Categories & Tags -->
        <a href="<?php echo esc_url(admin_url('admin.php?page=seopigeon-categories')); ?>"
           class="sp-nav-item <?php echo (in_array($seopigeon_current_page, ['seopigeon-categories', 'seopigeon-tags'])) ? 'active' : ''; ?>">
            <svg viewBox="0 0 24 24"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
            Categories &amp; tags
            <svg class="sp-nav-chevron" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
        </a>

        <!-- Redirects -->
        <a href="<?php echo esc_url(admin_url('admin.php?page=seopigeon-redirects')); ?>"
           class="sp-nav-item <?php echo ($seopigeon_current_page === 'seopigeon-redirects') ? 'active' : ''; ?>">
            <svg viewBox="0 0 24 24"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
            Redirects
        </a>

        <!-- AI Features -->
        <a href="<?php echo esc_url('https://seopigeon.com/pricing'); ?>"
           class="sp-nav-item <?php echo ($seopigeon_current_page === 'seopigeon-credits') ? 'active' : ''; ?>">
            <svg viewBox="0 0 24 24"><path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"/></svg>
            AI Features
        </a>
    </nav>
</aside>

<!-- ═══ MAIN CONTENT ═══ -->
<main class="sp-main">

    <!-- Welcome heading -->
    <div>
        <h1 class="sp-welcome-heading">Welcome to Pigeon SEO! 👋</h1>
        <p class="sp-welcome-subtitle">Your WordPress SEO toolkit is ready. Explore the features below to get started optimizing your site.</p>
    </div>

    <!-- Quick Links -->
    <div>
        <h2 class="sp-section-title">Quick Links</h2>
        <div class="sp-cards-row">

            <!-- Sitemap card -->
            <a href="<?php echo esc_url(admin_url('admin.php?page=seopigeon-settings')); ?>" class="sp-card">
                <div class="sp-card-icon-wrap purple">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                </div>
                <div class="sp-card-body">
                    <p class="sp-card-title">Sitemap</p>
                    <p class="sp-card-desc">Generate and manage your XML sitemap for better search engine crawling.</p>
                </div>
            </a>

            <!-- Post Types card -->
            <a href="<?php echo esc_url(admin_url('admin.php?page=seopigeon-post-types')); ?>" class="sp-card">
                <div class="sp-card-icon-wrap amber">
                    <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                </div>
                <div class="sp-card-body">
                    <p class="sp-card-title">Post Types</p>
                    <p class="sp-card-desc">Configure SEO settings for each post type including titles and meta descriptions.</p>
                </div>
            </a>

            <!-- Redirects card -->
            <a href="<?php echo esc_url(admin_url('admin.php?page=seopigeon-redirects')); ?>" class="sp-card">
                <div class="sp-card-icon-wrap green">
                    <svg viewBox="0 0 24 24"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
                </div>
                <div class="sp-card-body">
                    <p class="sp-card-title">Redirects</p>
                    <p class="sp-card-desc">Set up 301 redirects to manage broken links and preserve your SEO rankings.</p>
                </div>
            </a>

        </div>
    </div>

    <!-- Getting Started -->
    <div>
        <h2 class="sp-section-title">Getting Started</h2>
        <div class="sp-steps-card">

            <div class="sp-step">
                <div class="sp-step-badge">1</div>
                <div>
                    <p class="sp-step-title">Generate your Sitemap</p>
                    <p class="sp-step-desc">Head to Sitemap settings to create your XML sitemap and submit it to search engines.</p>
                </div>
            </div>

            <div class="sp-step">
                <div class="sp-step-badge">2</div>
                <div>
                    <p class="sp-step-title">Configure Post Types</p>
                    <p class="sp-step-desc">Set default SEO titles and meta descriptions for your posts, pages, and custom post types.</p>
                </div>
            </div>

            <div class="sp-step">
                <div class="sp-step-badge">3</div>
                <div>
                    <p class="sp-step-title">Set up Redirects</p>
                    <p class="sp-step-desc">Create 301 redirects for any changed URLs to maintain your search rankings and fix broken links.</p>
                </div>
            </div>

        </div>
    </div>

</main>
</div>
