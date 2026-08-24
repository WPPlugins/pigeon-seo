<?php
/**
 * Pigeon SEO - Robots.txt Admin Page
 */
if (!defined('ABSPATH')) exit;
if (!current_user_can('manage_options')) wp_die(esc_html__('Access denied.', 'pigeon-seo'));

// Handle save
$seopigeon_saved   = false;
$seopigeon_save_msg = '';
if (isset($_POST['seopigeon_robots_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['seopigeon_robots_nonce'])), 'seopigeon_save_robots')) {
    $seopigeon_content = isset($_POST['robots_content']) ? sanitize_textarea_field(wp_unslash($_POST['robots_content'])) : '';
    $seopigeon_result  = SEOPigeon_Robots_Txt_Handler::save_robots_txt($seopigeon_content);
    $seopigeon_saved   = $seopigeon_result['success'];
    $seopigeon_save_msg = $seopigeon_result['message'];
}

// Load current content
$seopigeon_info    = SEOPigeon_Robots_Txt_Handler::get_content();
$seopigeon_content = $seopigeon_info['content'];
$seopigeon_source  = $seopigeon_info['source'];
$seopigeon_path    = $seopigeon_info['path'];

// Validate
$seopigeon_validation = SEOPigeon_Robots_Txt_Handler::validate_content($seopigeon_content);
$seopigeon_robots_url = home_url('/robots.txt');
?>
<div class="wrap seopigeon-robots-wrap">
    <h1 style="display:flex;align-items:center;gap:10px;">
        <span class="dashicons dashicons-shield" style="font-size:28px;width:28px;height:28px;color:#615fff;"></span>
        Robots.txt Editor
    </h1>
    <p class="description">
        Edit your site's <code>robots.txt</code> file to control how search engine crawlers access your content.
        <a href="<?php echo esc_url($seopigeon_robots_url); ?>" target="_blank">View current robots.txt &rarr;</a>
    </p>

    <?php if ($seopigeon_saved): ?>
    <div class="notice notice-success is-dismissible"><p><strong>Saved!</strong> <?php echo esc_html($seopigeon_save_msg); ?></p></div>
    <?php endif; ?>

    <div class="seopigeon-robots-layout">
        <!-- Editor -->
        <div class="seopigeon-robots-editor">
            <form method="post">
                <?php wp_nonce_field('seopigeon_save_robots', 'seopigeon_robots_nonce'); ?>

                <div class="sp-robots-source-badge">
                    <?php if ($seopigeon_source === 'physical' && $seopigeon_path): ?>
                        <span class="sp-badge sp-badge-file">&#128196; Saved to file: <code><?php echo esc_html($seopigeon_path); ?></code></span>
                    <?php else: ?>
                        <span class="sp-badge sp-badge-db">&#128451; Saved in database (no physical file found)</span>
                    <?php endif; ?>
                </div>

                <textarea
                    name="robots_content"
                    id="robots-content"
                    rows="20"
                    spellcheck="false"
                    style="width:100%;font-family:monospace;font-size:13px;padding:12px;border:1px solid #c3c4c7;border-radius:4px;resize:vertical;line-height:1.6;"
                ><?php echo esc_textarea($seopigeon_content); ?></textarea>

                <div style="margin-top:12px;display:flex;align-items:center;gap:12px;">
                    <button type="submit" class="button button-primary button-large">Save Robots.txt</button>
                    <button type="button" id="sp-robots-reset" class="button">Reset to Default</button>
                </div>
            </form>
        </div>

        <!-- Sidebar -->
        <div class="seopigeon-robots-sidebar">

            <!-- Validation -->
            <div class="sp-robots-card">
                <h3>&#9989; Validation</h3>
                <?php if (empty($seopigeon_validation['errors']) && empty($seopigeon_validation['warnings'])): ?>
                    <p style="color:#16a34a;font-weight:600;">Looks good — no issues found.</p>
                <?php else: ?>
                    <?php foreach ($seopigeon_validation['errors'] as $seopigeon_err): ?>
                        <div class="sp-robots-issue sp-issue-error">&#10060; <?php echo esc_html($seopigeon_err); ?></div>
                    <?php endforeach; ?>
                    <?php foreach ($seopigeon_validation['warnings'] as $seopigeon_warn): ?>
                        <div class="sp-robots-issue sp-issue-warn">&#9888;&#65039; <?php echo esc_html($seopigeon_warn); ?></div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Quick Snippets -->
            <div class="sp-robots-card">
                <h3>&#128203; Quick Snippets</h3>
                <p style="font-size:12px;color:#6b7280;margin-top:0;">Click to insert at cursor.</p>

                <?php
                // Built from admin_url() rather than a literal path: on a site whose
                // admin directory has been moved, the pasted snippet would otherwise
                // allow a URL that does not exist.
                $seopigeon_ajax_path = wp_parse_url(admin_url('admin-ajax.php'), PHP_URL_PATH);
                $seopigeon_default_robots = "User-agent: *\nDisallow: /wp-admin/\nAllow: " . $seopigeon_ajax_path . "\n";
                ?>
                <button type="button" class="sp-snippet-btn" data-snippet="<?php echo esc_attr($seopigeon_default_robots); ?>">
                    Default WordPress
                </button>
                <button type="button" class="sp-snippet-btn" data-snippet="<?php echo esc_attr("\nSitemap: " . home_url('/sitemap.xml') . "\n"); ?>">
                    + Sitemap URL
                </button>
                <button type="button" class="sp-snippet-btn" data-snippet="<?php echo esc_attr("\nUser-agent: GPTBot\nDisallow: /\n"); ?>">
                    Block GPTBot (OpenAI)
                </button>
                <button type="button" class="sp-snippet-btn" data-snippet="<?php echo esc_attr("\nUser-agent: CCBot\nDisallow: /\n"); ?>">
                    Block CCBot
                </button>
                <button type="button" class="sp-snippet-btn" data-snippet="<?php echo esc_attr("\nUser-agent: Googlebot\nCrawl-delay: 1\n"); ?>">
                    Crawl-delay: Googlebot
                </button>
                <button type="button" class="sp-snippet-btn" data-snippet="<?php echo esc_attr("\nUser-agent: *\nDisallow: /wp-content/uploads/\n"); ?>">
                    Disallow uploads dir
                </button>
            </div>

            <!-- Tips -->
            <div class="sp-robots-card">
                <h3>&#128161; Tips</h3>
                <ul style="font-size:12px;color:#374151;padding-left:16px;margin:0;">
                    <li>Use <code>Disallow: /</code> only to block all crawlers.</li>
                    <li>Always include a <code>Sitemap:</code> line.</li>
                    <li><code>Allow:</code> overrides <code>Disallow:</code> for specific paths.</li>
                    <li>Google ignores <code>Crawl-delay</code> — use Search Console instead.</li>
                    <li>Test with <a href="https://search.google.com/search-console/robots-testing-tool" target="_blank">Google's robots.txt tester</a>.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php
wp_add_inline_style('wp-admin', '.seopigeon-robots-wrap { max-width: 1200px; }
.seopigeon-robots-layout { display: flex; gap: 24px; align-items: flex-start; margin-top: 20px; }
.seopigeon-robots-editor { flex: 1; min-width: 0; }
.seopigeon-robots-sidebar { width: 280px; flex-shrink: 0; }
.sp-robots-source-badge { margin-bottom: 8px; font-size: 12px; }
.sp-badge { display: inline-block; padding: 4px 10px; border-radius: 4px; font-size: 12px; }
.sp-badge-file { background: #d1fae5; color: #065f46; }
.sp-badge-db  { background: #fef3c7; color: #92400e; }
.sp-robots-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; margin-bottom: 16px; }
.sp-robots-card h3 { margin: 0 0 12px; font-size: 14px; font-weight: 600; }
.sp-robots-issue { font-size: 12px; padding: 6px 8px; border-radius: 4px; margin-bottom: 6px; }
.sp-issue-error { background: #fee2e2; color: #991b1b; }
.sp-issue-warn  { background: #fef9c3; color: #713f12; }
.sp-snippet-btn {
    display: block; width: 100%; text-align: left; margin-bottom: 6px;
    padding: 6px 10px; font-size: 12px; background: #f8fafc; border: 1px solid #e2e8f0;
    border-radius: 4px; cursor: pointer; transition: background 0.15s;
}
.sp-snippet-btn:hover { background: #f1f5f9; border-color: #615fff; color: #615fff; }
@media (max-width: 900px) {
    .seopigeon-robots-layout { flex-direction: column; }
    .seopigeon-robots-sidebar { width: 100%; }
}');
?>

<?php
wp_enqueue_script('jquery');
$seopigeon_robots_default = wp_json_encode(SEOPigeon_Robots_Txt_Handler::get_default_robots_txt());
wp_add_inline_script('jquery', 'var spRobotsDefault = ' . $seopigeon_robots_default . ';
(function() {
    var textarea = document.getElementById("robots-content");

    // Reset to default
    document.getElementById("sp-robots-reset").addEventListener("click", function() {
        if (!confirm("Reset to the default WordPress robots.txt content?")) return;
        textarea.value = spRobotsDefault;
    });

    // Insert snippets at cursor
    document.querySelectorAll(".sp-snippet-btn").forEach(function(btn) {
        btn.addEventListener("click", function() {
            var snippet = btn.dataset.snippet;
            var start = textarea.selectionStart;
            var end   = textarea.selectionEnd;
            textarea.value = textarea.value.substring(0, start) + snippet + textarea.value.substring(end);
            textarea.selectionStart = textarea.selectionEnd = start + snippet.length;
            textarea.focus();
        });
    });
})();');
?>
