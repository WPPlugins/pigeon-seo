<?php
/**
 * SEO Audit Scanner Template
 */

if (!defined('ABSPATH')) exit;

// Get audit data
$seopigeon_posts_without_title = [];
$seopigeon_posts_without_desc = [];
$seopigeon_posts_short_title = [];
$seopigeon_posts_long_title = [];
$seopigeon_images_without_alt = [];
$seopigeon_broken_links = [];

// Scan posts
$seopigeon_all_posts = get_posts([
    'post_type' => ['post', 'page', 'product'],
    'posts_per_page' => -1,
    'post_status' => 'publish'
]);

foreach ($seopigeon_all_posts as $post) {
    $seopigeon_seo_title = get_post_meta($post->ID, '_seopigeon_title', true);
    $seopigeon_seo_desc = get_post_meta($post->ID, '_seopigeon_description', true);
    
    // Check missing title
    if (empty($seopigeon_seo_title)) {
        $seopigeon_posts_without_title[] = $post;
    }
    // Check missing description  
    if (empty($seopigeon_seo_desc)) {
        $seopigeon_posts_without_desc[] = $post;
    }
    // Check title length
    if (!empty($seopigeon_seo_title)) {
        $seopigeon_title_len = strlen($seopigeon_seo_title);
        if ($seopigeon_title_len < 50) {
            $seopigeon_posts_short_title[] = ['post' => $post, 'length' => $seopigeon_title_len];
        } elseif ($seopigeon_title_len > 70) {
            $seopigeon_posts_long_title[] = ['post' => $post, 'length' => $seopigeon_title_len];
        }
    }
}

// Scan images without alt
$seopigeon_images = get_posts([
    'post_type' => 'attachment',
    'posts_per_page' => -1,
    'post_status' => 'inherit',
    'post_mime_type' => 'image'
]);

foreach ($seopigeon_images as $seopigeon_image) {
    $seopigeon_alt = get_post_meta($seopigeon_image->ID, '_wp_attachment_image_alt', true);
    if (empty($seopigeon_alt)) {
        $seopigeon_images_without_alt[] = $seopigeon_image;
    }
}

// Calculate scores
$seopigeon_total_posts = count($seopigeon_all_posts);
$seopigeon_total_images = count($seopigeon_images);
$seopigeon_seo_score = $seopigeon_total_posts > 0 ? round((($seopigeon_total_posts - count($seopigeon_posts_without_title) - count($seopigeon_posts_without_desc)) / $seopigeon_total_posts) * 100) : 0;
$seopigeon_image_score = $seopigeon_total_images > 0 ? round((($seopigeon_total_images - count($seopigeon_images_without_alt)) / $seopigeon_total_images) * 100) : 0;
?>

<?php
wp_add_inline_style('wp-admin', '.seopigeon-audit { max-width: 1200px; }
        .sp-audit-header { margin-bottom: 30px; }
        .sp-score-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .sp-score-card {
            background: #fff;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            border-left: 4px solid #ddd;
        }
        .sp-score-card.good { border-left-color: #46b450; }
        .sp-score-card.warning { border-left-color: #ffb900; }
        .sp-score-card.danger { border-left-color: #dc3232; }
        .sp-score-number { font-size: 36px; font-weight: bold; margin-bottom: 5px; }
        .sp-score-card.good .sp-score-number { color: #46b450; }
        .sp-score-card.warning .sp-score-number { color: #ffb900; }
        .sp-score-card.danger .sp-score-number { color: #dc3232; }
        .sp-score-label { color: #666; font-size: 14px; }
        .sp-audit-section { background: #fff; border-radius: 8px; margin-bottom: 20px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .sp-audit-section-header {
            padding: 15px 20px;
            background: #f6f7f7;
            border-bottom: 1px solid #c3c4c7;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .sp-audit-section-header h3 { margin: 0; font-size: 16px; }
        .sp-audit-count {
            background: #dc3232;
            color: white;
            padding: 2px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        .sp-audit-count.warning { background: #ffb900; color: #333; }
        .sp-audit-count.success { background: #46b450; }
        .sp-audit-content { padding: 20px; }
        .sp-audit-table { width: 100%; border-collapse: collapse; }
        .sp-audit-table th { text-align: left; padding: 10px; border-bottom: 1px solid #c3c4c7; background: #f6f7f7; font-weight: 600; }
        .sp-audit-table td { padding: 10px; border-bottom: 1px solid #f0f0f0; }
        .sp-audit-table tr:hover { background: #f6f7f7; }
        .sp-fix-btn {
            background: #2271b1;
            color: white;
            border: none;
            padding: 5px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            text-decoration: none;
            display: inline-block;
        }
        .sp-fix-btn:hover { background: #135e96; }
        .sp-fix-all-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
        }
        .sp-fix-all-btn:hover { opacity: 0.9; }
        .sp-audit-empty { text-align: center; padding: 40px; color: #666; }
        .sp-audit-empty .dashicons { font-size: 48px; width: 48px; height: 48px; color: #46b450; margin-bottom: 10px; }');
?>

<div class="wrap seopigeon-audit">
    <div class="sp-audit-header">
        <h1><span class="dashicons dashicons-search"></span> SEO Audit Scanner</h1>
        <p>Comprehensive analysis of your site's SEO health</p>
    </div>

    <!-- Score Cards -->
    <div class="sp-score-cards">
        <div class="sp-score-card <?php echo $seopigeon_seo_score >= 80 ? 'good' : ($seopigeon_seo_score >= 50 ? 'warning' : 'danger'); ?>">
            <div class="sp-score-number"><?php echo (int) $seopigeon_seo_score; ?>%</div>
            <div class="sp-score-label">SEO Score</div>
        </div>
        <div class="sp-score-card <?php echo $seopigeon_image_score >= 80 ? 'good' : ($seopigeon_image_score >= 50 ? 'warning' : 'danger'); ?>">
            <div class="sp-score-number"><?php echo (int) $seopigeon_image_score; ?>%</div>
            <div class="sp-score-label">Image Alt Score</div>
        </div>
        
        <div class="sp-score-card <?php echo count($seopigeon_posts_without_title) === 0 ? 'good' : 'danger'; ?>">
            <div class="sp-score-number"><?php echo count($seopigeon_posts_without_title); ?></div>
            <div class="sp-score-label">Missing SEO Titles</div>
        </div>
        
        <div class="sp-score-card <?php echo count($seopigeon_posts_without_desc) === 0 ? 'good' : 'danger'; ?>">
            <div class="sp-score-number"><?php echo count($seopigeon_posts_without_desc); ?></div>
            <div class="sp-score-label">Missing Meta Descriptions</div>
        </div>
    </div>

    <!-- Posts without SEO Title -->
    <div class="sp-audit-section">
        <div class="sp-audit-section-header">
            <h3>❌ Posts Without SEO Title</h3>
            <span class="sp-audit-count <?php echo count($seopigeon_posts_without_title) === 0 ? 'success' : ''; ?>"><?php echo count($seopigeon_posts_without_title); ?></span>
        </div>
        <div class="sp-audit-content">
            <?php if (count($seopigeon_posts_without_title) > 0): ?>
                <a href="<?php echo esc_url( admin_url('admin.php?page=seopigeon-bulk&filter=no_title') ); ?>" class="sp-fix-all-btn" style="margin-bottom: 15px; display: inline-block;">
                    Fix All in Bulk Editor →
                </a>
                <table class="sp-audit-table">
                    <thead>
                        <tr>
                            <th>Post Title</th>
                            <th>Type</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($seopigeon_posts_without_title, 0, 10) as $post): ?>
                        <tr>
                            <td><strong><?php echo esc_html($post->post_title); ?></strong></td>
                            <td><?php echo esc_html($post->post_type); ?></td>
                            <td><?php echo esc_html( get_the_date('Y-m-d', $post) ); ?></td>
                            <td>
                                <a href="<?php echo esc_url( get_edit_post_link($post->ID) ); ?>" class="sp-fix-btn">Edit</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if (count($seopigeon_posts_without_title) > 10): ?>
                    <p style="text-align: center; margin-top: 10px; color: #666;">...and <?php echo (int) ( count($seopigeon_posts_without_title) - 10 ); ?> more</p>
                <?php endif; ?>
            <?php else: ?>
                <div class="sp-audit-empty">
                    <span class="dashicons dashicons-yes-alt"></span>
                    <p>All posts have SEO titles! ✅</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Posts without Meta Description -->
    <div class="sp-audit-section">
        <div class="sp-audit-section-header">
            <h3>❌ Posts Without Meta Description</h3>
            <span class="sp-audit-count <?php echo count($seopigeon_posts_without_desc) === 0 ? 'success' : ''; ?>"><?php echo count($seopigeon_posts_without_desc); ?></span>
        </div>
        <div class="sp-audit-content">
            <?php if (count($seopigeon_posts_without_desc) > 0): ?>
                <a href="<?php echo esc_url( admin_url('admin.php?page=seopigeon-bulk&filter=no_description') ); ?>" class="sp-fix-all-btn" style="margin-bottom: 15px; display: inline-block;">
                    Fix All in Bulk Editor →
                </a>
                <table class="sp-audit-table">
                    <thead>
                        <tr>
                            <th>Post Title</th>
                            <th>Type</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($seopigeon_posts_without_desc, 0, 10) as $post): ?>
                        <tr>
                            <td><strong><?php echo esc_html($post->post_title); ?></strong></td>
                            <td><?php echo esc_html($post->post_type); ?></td>
                            <td><?php echo esc_html( get_the_date('Y-m-d', $post) ); ?></td>
                            <td>
                                <a href="<?php echo esc_url( get_edit_post_link($post->ID) ); ?>" class="sp-fix-btn">Edit</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="sp-audit-empty">
                    <span class="dashicons dashicons-yes-alt"></span>
                    <p>All posts have meta descriptions! ✅</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Short SEO Titles -->
    <div class="sp-audit-section">
        <div class="sp-audit-section-header">
            <h3>⚠️ Short SEO Titles (< 50 chars)</h3>
            <span class="sp-audit-count warning"><?php echo count($seopigeon_posts_short_title); ?></span>
        </div>
        <div class="sp-audit-content">
            <?php if (count($seopigeon_posts_short_title) > 0): ?>
                <table class="sp-audit-table">
                    <thead>
                        <tr>
                            <th>Post Title</th>
                            <th>Current SEO Title</th>
                            <th>Length</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($seopigeon_posts_short_title, 0, 10) as $seopigeon_item):
                            $post = $seopigeon_item['post'];
                            $seopigeon_seo_title = get_post_meta($post->ID, '_seopigeon_title', true);
                        ?>
                        <tr>
                            <td><strong><?php echo esc_html($post->post_title); ?></strong></td>
                            <td><?php echo esc_html($seopigeon_seo_title); ?></td>
                            <td><span style="color: #ffb900; font-weight: bold;"><?php echo (int) $seopigeon_item['length']; ?> chars</span></td>
                            <td>
                                <a href="<?php echo esc_url( get_edit_post_link($post->ID) ); ?>" class="sp-fix-btn">Edit</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="sp-audit-empty">
                    <span class="dashicons dashicons-yes-alt"></span>
                    <p>All titles are optimal length! ✅</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Images without Alt -->
    <div class="sp-audit-section">
        <div class="sp-audit-section-header">
            <h3>🖼️ Images Without Alt Text</h3>
            <span class="sp-audit-count <?php echo count($seopigeon_images_without_alt) === 0 ? 'success' : 'warning'; ?>"><?php echo count($seopigeon_images_without_alt); ?></span>
        </div>
        <div class="sp-audit-content">
            <?php if (count($seopigeon_images_without_alt) > 0): ?>
                <a href="<?php echo esc_url( admin_url('upload.php') ); ?>" class="sp-fix-all-btn" style="margin-bottom: 15px; display: inline-block;">
                    Go to Media Library →
                </a>
                <p style="margin-bottom: 15px; color: #666;">Use "Generate Alt Text with AI" bulk action in Media Library to fix these.</p>
                
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 10px;">
                    <?php foreach (array_slice($seopigeon_images_without_alt, 0, 20) as $seopigeon_image):
                        $seopigeon_thumb = wp_get_attachment_image_src($seopigeon_image->ID, 'thumbnail');
                    ?>
                    <div style="text-align: center;">
                        <?php if ($seopigeon_thumb): ?>
                            <img src="<?php echo esc_url($seopigeon_thumb[0]); ?>" style="width: 100px; height: 100px; object-fit: cover; border-radius: 4px;">
                        <?php else: ?>
                            <div style="width: 100px; height: 100px; background: #f0f0f0; border-radius: 4px; display: flex; align-items: center; justify-content: center;">📷</div>
                        <?php endif; ?>
                        <p style="font-size: 11px; margin-top: 5px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?php echo esc_html($seopigeon_image->post_title); ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <?php if (count($seopigeon_images_without_alt) > 20): ?>
                    <p style="text-align: center; margin-top: 15px; color: #666;">...and <?php echo count($seopigeon_images_without_alt) - 20; ?> more images</p>
                <?php endif; ?>
            <?php else: ?>
                <div class="sp-audit-empty">
                    <span class="dashicons dashicons-yes-alt"></span>
                    <p>All images have alt text! ✅</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>
