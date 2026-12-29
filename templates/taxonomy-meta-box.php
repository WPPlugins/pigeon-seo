<?php
/**
 * SEO Taxonomy Meta Box Template
 * 
 * @package SEOPigeon
 * @var array $data Term and SEO data
 */

if (!defined('ABSPATH')) exit;

// Extract data for easier access
$seopigeon_term_id = $data['term_id'];
$seopigeon_term_name = $data['term_name'];
$seopigeon_term_description = $data['term_description'];
$seopigeon_term_url = $data['term_url'];
$seopigeon_taxonomy = $data['taxonomy'];
$seopigeon_taxonomy_label = $data['taxonomy_label'];

$seopigeon_seo_title = $data['seo_title'];
$seopigeon_seo_desc = $data['seo_desc'];
$seopigeon_focus_keyword = $data['focus_keyword'];

$seopigeon_og_title = $data['og_title'];
$seopigeon_og_desc = $data['og_desc'];
$seopigeon_og_image = $data['og_image'];

$seopigeon_twitter_title = $data['twitter_title'];
$seopigeon_twitter_desc = $data['twitter_desc'];
$seopigeon_twitter_image = $data['twitter_image'];

$seopigeon_robots_index = $data['robots_index'];
$seopigeon_robots_follow = $data['robots_follow'];
$seopigeon_canonical_url = $data['canonical_url'];
$seopigeon_schema_type = $data['schema_type'];

$seopigeon_site_name = $data['site_name'];
$seopigeon_domain = $data['domain'];

$seopigeon_seo_score = $data['seo_score'];
$seopigeon_seo_status_text = $data['seo_status_text'];

// Calculate field statuses
$seopigeon_title_len = strlen($seopigeon_seo_title);
$seopigeon_title_status = $seopigeon_title_len >= 50 && $seopigeon_title_len <= 60 ? 'success' : ($seopigeon_title_len > 60 ? 'error' : ($seopigeon_title_len === 0 ? 'error' : 'warning'));
$seopigeon_desc_len = strlen($seopigeon_seo_desc);
$seopigeon_desc_status = $seopigeon_desc_len >= 120 && $seopigeon_desc_len <= 160 ? 'success' : ($seopigeon_desc_len > 160 ? 'error' : ($seopigeon_desc_len === 0 ? 'error' : 'warning'));
?>

<!-- ============================================ -->
<!-- TAXONOMY META BOX HTML -->
<!-- ============================================ -->
<tr class="form-field seopigeon-taxonomy-meta-box-row">
    <td colspan="2" style="padding: 0; background: #f0f0f1;">
        <div class="seopigeon-taxonomy-meta-box" id="seopigeon-taxonomy-meta-box" data-term-id="<?php echo esc_attr($seopigeon_term_id); ?>">

            <?php wp_nonce_field('seopigeon_save_taxonomy_meta', 'seopigeon_taxonomy_nonce', false); ?>

    <!-- Header with SEO Score -->
    <div class="seopigeon-taxonomy-header">
        <div class="seopigeon-taxonomy-header-left">
            <img src="<?php echo esc_url(plugin_dir_url(dirname(__FILE__)) . 'assets/logo-light.svg'); ?>" alt="Pigeon SEO" style="height: 32px;" />
        </div>
        <div class="seopigeon-taxonomy-seo-score">
            <span class="seopigeon-taxonomy-score-label">SEO Score</span>
            <div class="seopigeon-taxonomy-score-bar-wrap">
                <div class="seopigeon-taxonomy-score-track">
                    <div class="seopigeon-taxonomy-score-fill <?php echo $seopigeon_seo_score >= 80 ? 'good' : ($seopigeon_seo_score >= 50 ? 'medium' : 'poor'); ?>" id="seo-score-fill" style="width: <?php echo esc_attr($seopigeon_seo_score); ?>%;"></div>
                </div>
                <span class="seopigeon-taxonomy-score-badge <?php echo $seopigeon_seo_score >= 80 ? 'good' : 'poor'; ?>" id="seo-score-badge">
                    <?php echo esc_html($seopigeon_seo_status_text); ?> (<?php echo esc_html($seopigeon_seo_score); ?>%)
                </span>
            </div>
        </div>
    </div>

    <!-- Tabs -->
    <div class="seopigeon-taxonomy-tabs">
        <button type="button" class="seopigeon-taxonomy-tab active" data-tab="general">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="3"/>
                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>
            </svg>
            General
        </button>
        <button type="button" class="seopigeon-taxonomy-tab" data-tab="social">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="18" cy="5" r="3"/>
                <circle cx="6" cy="12" r="3"/>
                <circle cx="18" cy="19" r="3"/>
                <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/>
                <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>
            </svg>
            Social
        </button>
        <button type="button" class="seopigeon-taxonomy-tab" data-tab="advanced">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
            </svg>
            Advanced
        </button>
    </div>

    <!-- Tab Content: General -->
    <div class="seopigeon-taxonomy-tab-content active" id="tab-general">
        <div class="seopigeon-taxonomy-layout">
            <div class="seopigeon-taxonomy-sidebar">
                <!-- Google Preview Card -->
                <div class="seopigeon-taxonomy-preview-card">
                    <div class="seopigeon-taxonomy-preview-label">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8"/>
                            <path d="m21 21-4.3-4.3"/>
                        </svg>
                        GOOGLE PREVIEW
                    </div>
                    <div class="seopigeon-taxonomy-google-preview">
                        <a href="<?php echo esc_url($seopigeon_term_url); ?>" class="seopigeon-taxonomy-preview-title" id="preview-title">
                            <?php echo esc_html($seopigeon_seo_title ?: $seopigeon_term_name); ?>
                        </a>
                        <div class="seopigeon-taxonomy-preview-url">
                            <?php echo esc_html($seopigeon_domain); ?> › <?php echo esc_html(trim(str_replace(home_url(), '', $seopigeon_term_url), '/')); ?>
                        </div>
                        <div class="seopigeon-taxonomy-preview-description" id="preview-description">
                            <?php echo esc_html($seopigeon_seo_desc ?: 'Enter a meta description to see how it will appear in search results...'); ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="seopigeon-taxonomy-main">
                <!-- Focus Keywords -->
                <div class="seopigeon-taxonomy-field" id="focus-keyword-field">
                    <div class="seopigeon-taxonomy-field-header">
                        <div class="seopigeon-taxonomy-label-group">
                            <label class="seopigeon-taxonomy-label">Focus Keywords <small style="font-size: 11px; opacity: 0.7;">(green = primary)</small></label>
                        </div>
                        <button type="button" class="seopigeon-taxonomy-ai-btn" data-action="generate-keyword" data-target="seopigeon-focus-keyword">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                            </svg>
                            Generate with AI
                        </button>
                    </div>
                    <div class="seopigeon-taxonomy-input-wrapper">
                        <div class="seopigeon-keyword-tags-wrapper" id="keyword-tags-wrapper">
                            <div class="seopigeon-keyword-tags-container" id="keyword-tags-container"></div>
                            <input type="text"
                                   class="seopigeon-keyword-input"
                                   id="keyword-manual-input"
                                   placeholder="Type keyword and press Enter...">
                        </div>
                        <input type="hidden"
                               name="seopigeon_focus_keyword"
                               id="seopigeon-focus-keyword"
                               value="<?php echo esc_attr($seopigeon_focus_keyword); ?>">
                    </div>
                </div>

                <!-- SEO Title -->
                <div class="seopigeon-taxonomy-field">
                    <div class="seopigeon-taxonomy-field-header">
                        <div class="seopigeon-taxonomy-label-group">
                            <label class="seopigeon-taxonomy-label" for="seopigeon-title">SEO Title</label>
                            <span id="title-badge" class="seopigeon-taxonomy-badge <?php echo $seopigeon_title_len >= 50 && $seopigeon_title_len <= 60 ? 'success' : ($seopigeon_title_len > 0 ? 'warning' : 'error'); ?>">
                                <?php echo $seopigeon_title_len >= 50 && $seopigeon_title_len <= 60 ? '✓ Perfect' : ($seopigeon_title_len > 0 ? '⚠ Needs Work' : '✗ Missing'); ?>
                            </span>
                        </div>
                        <button type="button" class="seopigeon-taxonomy-ai-btn" data-action="generate-title" data-target="seopigeon-title">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                            </svg>
                            Generate with AI
                        </button>
                    </div>
                    <div class="seopigeon-taxonomy-input-wrapper">
                        <input type="text" 
                               name="seopigeon_title" 
                               id="seopigeon-title"
                               class="seopigeon-taxonomy-input"
                               value="<?php echo esc_attr($seopigeon_seo_title); ?>"
                               placeholder="Enter SEO title..."
                               data-min="50" data-max="60" data-preview="preview-title">
                        <div class="seopigeon-taxonomy-progress-row">
                            <div class="seopigeon-taxonomy-progress-bar">
                                <div class="seopigeon-taxonomy-progress-fill <?php echo esc_attr( $seopigeon_title_status ); ?>" id="title-progress" style="width: <?php echo (float) min(100, ($seopigeon_title_len / 60) * 100); ?>%;"></div>
                            </div>
                            <span class="seopigeon-taxonomy-char-counter">
                                <span class="current" id="title-counter"><?php echo (int) $seopigeon_title_len; ?></span>
                                <span class="recommended"> / 60 characters</span>
                            </span>
                        </div>
                    </div>
                    <div class="seopigeon-taxonomy-field-footer">
                        <span id="title-status" class="seopigeon-taxonomy-field-status <?php echo esc_attr( $seopigeon_title_status ); ?>">
                            <?php if ($seopigeon_title_len >= 50 && $seopigeon_title_len <= 60) : ?>
                            ✓ Title length is optimal
                            <?php elseif ($seopigeon_title_len > 60) : ?>
                            ⚠ Title is too long
                            <?php elseif ($seopigeon_title_len === 0) : ?>
                            ⚠ Title is missing
                            <?php else : ?>
                            ⚠ Title is too short
                            <?php endif; ?>
                        </span>
                    </div>
                </div>

                <!-- Meta Description -->
                <div class="seopigeon-taxonomy-field">
                    <div class="seopigeon-taxonomy-field-header">
                        <div class="seopigeon-taxonomy-label-group">
                            <label class="seopigeon-taxonomy-label" for="seopigeon-description">Meta Description</label>
                            <span id="desc-badge" class="seopigeon-taxonomy-badge <?php echo $seopigeon_desc_len >= 120 && $seopigeon_desc_len <= 160 ? 'success' : ($seopigeon_desc_len > 0 ? 'warning' : 'error'); ?>">
                                <?php echo $seopigeon_desc_len >= 120 && $seopigeon_desc_len <= 160 ? '✓ Perfect' : ($seopigeon_desc_len > 0 ? '⚠ Needs Work' : '✗ Missing'); ?>
                            </span>
                        </div>
                        <button type="button" class="seopigeon-taxonomy-ai-btn" data-action="generate-description" data-target="seopigeon-description">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                            </svg>
                            Generate with AI
                        </button>
                    </div>
                    <div class="seopigeon-taxonomy-input-wrapper">
                        <textarea name="seopigeon_description" 
                                  id="seopigeon-description"
                                  class="seopigeon-taxonomy-textarea"
                                  placeholder="Enter meta description..."
                                  data-min="120" data-max="160" data-preview="preview-description"><?php echo esc_textarea($seopigeon_seo_desc); ?></textarea>
                        <div class="seopigeon-taxonomy-progress-row">
                            <div class="seopigeon-taxonomy-progress-bar">
                                <div class="seopigeon-taxonomy-progress-fill <?php echo esc_attr( $seopigeon_desc_status ); ?>" id="desc-progress" style="width: <?php echo (float) min(100, ($seopigeon_desc_len / 160) * 100); ?>%;"></div>
                            </div>
                            <span class="seopigeon-taxonomy-char-counter">
                                <span class="current" id="desc-counter"><?php echo (int) $seopigeon_desc_len; ?></span>
                                <span class="recommended"> / 160 characters</span>
                            </span>
                        </div>
                    </div>
                    <div class="seopigeon-taxonomy-field-footer">
                        <span id="desc-status" class="seopigeon-taxonomy-field-status <?php echo esc_attr( $seopigeon_desc_status ); ?>">
                            <?php if ($seopigeon_desc_len >= 120 && $seopigeon_desc_len <= 160) : ?>
                            ✓ Description length is optimal
                            <?php elseif ($seopigeon_desc_len > 160) : ?>
                            ⚠ Description is too long
                            <?php elseif ($seopigeon_desc_len === 0) : ?>
                            ⚠ Description is missing
                            <?php else : ?>
                            ⚠ Description is too short
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab Content: Social -->
    <div class="seopigeon-taxonomy-tab-content" id="tab-social">
        <!-- Facebook / Open Graph Block -->
        <div class="seopigeon-taxonomy-social-block">
            <div class="seopigeon-taxonomy-social-header">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="#1447e6">
                    <path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>
                </svg>
                <span class="seopigeon-taxonomy-social-title">Facebook / Open Graph</span>
            </div>
            <div class="seopigeon-taxonomy-layout">
                <div class="seopigeon-taxonomy-main">
                    <!-- OG Title -->
                    <div class="seopigeon-taxonomy-field">
                        <div class="seopigeon-taxonomy-field-header">
                            <div class="seopigeon-taxonomy-label-group">
                                <label class="seopigeon-taxonomy-label" for="seopigeon-og-title">Title</label>
                                <span class="seopigeon-taxonomy-helper">Uses General tab if empty</span>
                            </div>
                            <button type="button" class="seopigeon-taxonomy-ai-btn" data-action="generate-og-title" data-target="seopigeon-og-title">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                                </svg>
                                Generate with AI
                            </button>
                        </div>
                        <div class="seopigeon-taxonomy-input-wrapper">
                            <input type="text" 
                                   name="seopigeon_og_title" 
                                   id="seopigeon-og-title"
                                   class="seopigeon-taxonomy-input"
                                   value="<?php echo esc_attr($seopigeon_og_title); ?>"
                                   placeholder="Open Graph title">
                        </div>
                    </div>

                    <!-- OG Description -->
                    <div class="seopigeon-taxonomy-field">
                        <div class="seopigeon-taxonomy-field-header">
                            <div class="seopigeon-taxonomy-label-group">
                                <label class="seopigeon-taxonomy-label" for="seopigeon-og-description">Description</label>
                                <span class="seopigeon-taxonomy-helper">Uses General tab if empty</span>
                            </div>
                            <button type="button" class="seopigeon-taxonomy-ai-btn" data-action="generate-og-description" data-target="seopigeon-og-description">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                                </svg>
                                Generate with AI
                            </button>
                        </div>
                        <div class="seopigeon-taxonomy-input-wrapper">
                            <textarea name="seopigeon_og_description" 
                                      id="seopigeon-og-description"
                                      class="seopigeon-taxonomy-textarea"
                                      style="min-height: 80px;"
                                      placeholder="Open Graph description"><?php echo esc_textarea($seopigeon_og_desc); ?></textarea>
                        </div>
                    </div>

                    <!-- OG Image -->
                    <div class="seopigeon-taxonomy-field">
                        <div class="seopigeon-taxonomy-image-upload-block">
                            <div class="seopigeon-taxonomy-image-upload-label">Image</div>
                            <input type="hidden" name="seopigeon_og_image" id="seopigeon-og-image" value="<?php echo esc_attr($seopigeon_og_image); ?>">
                            <button type="button" class="seopigeon-taxonomy-image-upload-btn" id="upload-og-image">
                                <svg class="seopigeon-taxonomy-image-icon" viewBox="0 0 24 24" fill="none" stroke="#155dfc" stroke-width="1.5">
                                    <rect x="3" y="3" width="18" height="18" rx="2"/>
                                    <circle cx="8.5" cy="8.5" r="1.5"/>
                                    <path d="M21 15l-5-5L5 21"/>
                                </svg>
                                Select Image
                            </button>
                            <span class="seopigeon-taxonomy-image-remove" id="remove-og-image" style="<?php echo $seopigeon_og_image ? '' : 'display:none;' ?>">Remove</span>
                        </div>
                    </div>
                </div>

                <!-- OG Preview Sidebar -->
                <div class="seopigeon-taxonomy-sidebar">
                    <div class="seopigeon-taxonomy-preview-card">
                        <div class="seopigeon-taxonomy-preview-label">PREVIEW</div>
                        <div class="seopigeon-taxonomy-og-preview">
                            <div class="seopigeon-taxonomy-og-image" id="og-preview-image" style="<?php echo $seopigeon_og_image ? 'background-image: url(' . esc_url($seopigeon_og_image) . ')' : ''; ?>">
                                <?php if (!$seopigeon_og_image) : ?>
                                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#D1D5DB" stroke-width="1.5">
                                    <rect x="3" y="3" width="18" height="18" rx="2"/>
                                    <circle cx="8.5" cy="8.5" r="1.5"/>
                                    <path d="M21 15l-5-5L5 21"/>
                                </svg>
                                <?php endif; ?>
                            </div>
                            <div class="seopigeon-taxonomy-og-content">
                                <div class="seopigeon-taxonomy-og-url"><?php echo esc_html($seopigeon_domain); ?></div>
                                <div class="seopigeon-taxonomy-og-title" id="og-preview-title"><?php echo esc_html($seopigeon_og_title ?: $seopigeon_seo_title ?: $seopigeon_term_name); ?></div>
                                <div class="seopigeon-taxonomy-og-desc" id="og-preview-desc"><?php echo esc_html($seopigeon_og_desc ?: $seopigeon_seo_desc ?: 'Description will appear here...'); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Twitter / X Card Section -->
        <div class="seopigeon-taxonomy-twitter-block" style="margin-top: 24px;">
            <div class="seopigeon-taxonomy-twitter-header">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="#1d293d">
                    <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
                </svg>
                <span class="seopigeon-taxonomy-twitter-title">Twitter / X Card</span>
            </div>
            <div class="seopigeon-taxonomy-layout">
                <div class="seopigeon-taxonomy-main">
                    <!-- Twitter Title -->
                    <div class="seopigeon-taxonomy-field">
                        <div class="seopigeon-taxonomy-field-header">
                            <div class="seopigeon-taxonomy-label-group">
                                <label class="seopigeon-taxonomy-label" for="seopigeon-twitter-title">Title</label>
                                <span class="seopigeon-taxonomy-helper">Uses Social tab if empty</span>
                            </div>
                            <button type="button" class="seopigeon-taxonomy-ai-btn" data-action="generate-twitter-title" data-target="seopigeon-twitter-title">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                                </svg>
                                Generate with AI
                            </button>
                        </div>
                        <div class="seopigeon-taxonomy-input-wrapper">
                            <input type="text" 
                                   name="seopigeon_twitter_title" 
                                   id="seopigeon-twitter-title"
                                   class="seopigeon-taxonomy-input"
                                   value="<?php echo esc_attr($seopigeon_twitter_title); ?>"
                                   placeholder="Twitter card title">
                        </div>
                    </div>

                    <!-- Twitter Description -->
                    <div class="seopigeon-taxonomy-field">
                        <div class="seopigeon-taxonomy-field-header">
                            <div class="seopigeon-taxonomy-label-group">
                                <label class="seopigeon-taxonomy-label" for="seopigeon-twitter-description">Description</label>
                                <span class="seopigeon-taxonomy-helper">Uses Social tab if empty</span>
                            </div>
                            <button type="button" class="seopigeon-taxonomy-ai-btn" data-action="generate-twitter-description" data-target="seopigeon-twitter-description">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                                </svg>
                                Generate with AI
                            </button>
                        </div>
                        <div class="seopigeon-taxonomy-input-wrapper">
                            <textarea name="seopigeon_twitter_description" 
                                      id="seopigeon-twitter-description"
                                      class="seopigeon-taxonomy-textarea"
                                      style="min-height: 80px;"
                                      placeholder="Twitter card description"><?php echo esc_textarea($seopigeon_twitter_desc); ?></textarea>
                        </div>
                    </div>

                    <!-- Twitter Image -->
                    <div class="seopigeon-taxonomy-field">
                        <div class="seopigeon-taxonomy-image-upload-block">
                            <div class="seopigeon-taxonomy-image-upload-label">Image</div>
                            <input type="hidden" name="seopigeon_twitter_image" id="seopigeon-twitter-image" value="<?php echo esc_attr($seopigeon_twitter_image); ?>">
                            <button type="button" class="seopigeon-taxonomy-image-upload-btn" id="upload-twitter-image">
                                <svg class="seopigeon-taxonomy-image-icon" viewBox="0 0 24 24" fill="none" stroke="#155dfc" stroke-width="1.5">
                                    <rect x="3" y="3" width="18" height="18" rx="2"/>
                                    <circle cx="8.5" cy="8.5" r="1.5"/>
                                    <path d="M21 15l-5-5L5 21"/>
                                </svg>
                                Select Image
                            </button>
                            <span class="seopigeon-taxonomy-image-remove" id="remove-twitter-image" style="<?php echo $seopigeon_twitter_image ? '' : 'display:none;' ?>">Remove</span>
                        </div>
                    </div>
                </div>

                <!-- Twitter Preview Sidebar -->
                <div class="seopigeon-taxonomy-sidebar">
                    <div class="seopigeon-taxonomy-preview-card">
                        <div class="seopigeon-taxonomy-preview-label">PREVIEW</div>
                        <div class="seopigeon-taxonomy-og-preview">
                            <?php $seopigeon_tw_display_image = $seopigeon_twitter_image ?: $seopigeon_og_image; ?>
                            <div class="seopigeon-taxonomy-og-image" id="twitter-preview-image" style="<?php echo $seopigeon_tw_display_image ? 'background-image: url(' . esc_url($seopigeon_tw_display_image) . ')' : ''; ?>">
                                <?php if (!$seopigeon_tw_display_image) : ?>
                                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#D1D5DB" stroke-width="1.5">
                                    <rect x="3" y="3" width="18" height="18" rx="2"/>
                                    <circle cx="8.5" cy="8.5" r="1.5"/>
                                    <path d="M21 15l-5-5L5 21"/>
                                </svg>
                                <?php endif; ?>
                            </div>
                            <div class="seopigeon-taxonomy-og-content">
                                <div class="seopigeon-taxonomy-og-title" id="twitter-preview-title"><?php echo esc_html($seopigeon_twitter_title ?: $seopigeon_og_title ?: $seopigeon_seo_title ?: $seopigeon_term_name); ?></div>
                                <div class="seopigeon-taxonomy-og-desc" id="twitter-preview-desc"><?php echo esc_html($seopigeon_twitter_desc ?: $seopigeon_og_desc ?: $seopigeon_seo_desc ?: 'Description will appear here...'); ?></div>
                                <div class="seopigeon-taxonomy-og-url"><?php echo esc_html($seopigeon_domain); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab Content: Advanced -->
    <div class="seopigeon-taxonomy-tab-content" id="tab-advanced">
        <!-- Schema Type -->
        <div class="seopigeon-taxonomy-field" style="margin: 0 0 16px 0;">
            <label class="seopigeon-taxonomy-label" for="seopigeon-schema-type">Schema Type</label>
            <select name="seopigeon_schema_type" id="seopigeon-schema-type" class="seopigeon-taxonomy-select">
                <?php
                $seopigeon_schema_types = [
                    'CollectionPage' => 'Collection Page (default for archives)',
                    'WebPage' => 'Web Page',
                    'ItemList' => 'Item List',
                    'FAQPage' => 'FAQ Page',
                    'QAPage' => 'QA Page',
                    'AboutPage' => 'About Page',
                ];
                foreach ($seopigeon_schema_types as $seopigeon_value => $seopigeon_label) {
                    printf('<option value="%s" %s>%s</option>', esc_attr($seopigeon_value), selected($seopigeon_schema_type, $seopigeon_value, false), esc_html($seopigeon_label));
                }
                ?>
            </select>
        </div>

        <div class="seopigeon-taxonomy-field-row">
            <!-- Robots Index -->
            <div class="seopigeon-taxonomy-field" style="margin: 0;">
                <label class="seopigeon-taxonomy-label" for="seopigeon-robots-index">
                    Robots Index
                    <span class="seopigeon-taxonomy-helper">— Allow search engines to index this archive?</span>
                </label>
                <select name="seopigeon_robots_index" id="seopigeon-robots-index" class="seopigeon-taxonomy-select">
                    <option value="index" <?php selected($seopigeon_robots_index, 'index'); ?>>Index (Yes, show in search)</option>
                    <option value="noindex" <?php selected($seopigeon_robots_index, 'noindex'); ?>>NoIndex (Hide from search)</option>
                </select>
            </div>

            <!-- Robots Follow -->
            <div class="seopigeon-taxonomy-field" style="margin: 0;">
                <label class="seopigeon-taxonomy-label" for="seopigeon-robots-follow">
                    Robots Follow
                    <span class="seopigeon-taxonomy-helper">— Follow links on this archive?</span>
                </label>
                <select name="seopigeon_robots_follow" id="seopigeon-robots-follow" class="seopigeon-taxonomy-select">
                    <option value="follow" <?php selected($seopigeon_robots_follow, 'follow'); ?>>Follow (Yes, follow links)</option>
                    <option value="nofollow" <?php selected($seopigeon_robots_follow, 'nofollow'); ?>>NoFollow (Don't follow links)</option>
                </select>
            </div>
        </div>

        <!-- Canonical URL -->
        <div class="seopigeon-taxonomy-field" style="margin-top: 16px;">
            <label class="seopigeon-taxonomy-label" for="seopigeon-canonical">
                Canonical URL
                <span class="seopigeon-taxonomy-helper">— Original source if this is duplicate content</span>
            </label>
            <input type="url" 
                   name="seopigeon_canonical" 
                   id="seopigeon-canonical"
                   class="seopigeon-taxonomy-input"
                   value="<?php echo esc_attr($seopigeon_canonical_url); ?>"
                   placeholder="https://example.com/original-archive/">
            <p class="seopigeon-taxonomy-helper">Leave empty to use the current archive URL as canonical.</p>
        </div>
    </div>
</div>

<?php
ob_start();
?>
/* Taxonomy Meta Box Styles */
.seopigeon-taxonomy-meta-box {
    background: #FFF;
    border-radius: 16px;
    padding: 24px;
    margin: 20px 0;
    box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.08), 0 8px 32px 0 rgba(0, 0, 0, 0.06);
}

.seopigeon-taxonomy-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 20px;
}

.seopigeon-taxonomy-header-left {
    display: flex;
    align-items: center;
    gap: 12px;
}

.seopigeon-taxonomy-logo {
    width: 32px;
    height: 32px;
    background: linear-gradient(135deg, #6366F1, #7C3AED);
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 700;
    font-size: 14px;
}

.seopigeon-taxonomy-brand {
    font-size: 18px;
    font-weight: 600;
    color: #1D2327;
}

/* SEO Score */
.seopigeon-taxonomy-seo-score {
    display: flex;
    align-items: center;
    gap: 12px;
}

.seopigeon-taxonomy-score-label {
    font-size: 14px;
    font-weight: 400;
    color: #62748e;
}

.seopigeon-taxonomy-score-bar-wrap {
    display: flex;
    align-items: center;
    gap: 8px;
}

.seopigeon-taxonomy-score-track {
    flex: 1;
    width: 96px;
    height: 8px;
    background: #f1f5f9;
    border-radius: 9999px;
    overflow: hidden;
}

.seopigeon-taxonomy-score-fill {
    height: 100%;
    border-radius: 9999px;
    transition: width 0.3s ease;
}

.seopigeon-taxonomy-score-fill.good { background: linear-gradient(90deg, #10b981, #059669); }
.seopigeon-taxonomy-score-fill.medium { background: linear-gradient(90deg, #f59e0b, #d97706); }
.seopigeon-taxonomy-score-fill.poor { background: linear-gradient(90deg, #ff6467, #ff8904); }

.seopigeon-taxonomy-score-badge {
    padding: 3px 11px;
    font-size: 12px;
    font-weight: 400;
    border-radius: 9999px;
    border: 1.111px solid #ffe2e2;
    background: #fef2f2;
    color: #e7000b;
}

.seopigeon-taxonomy-score-badge.good {
    border-color: #d1fae5;
    background: #ecfdf5;
    color: #047857;
}

/* Tabs */
.seopigeon-taxonomy-tabs {
    display: flex;
    background: #f8fafc;
    border-radius: 14px;
    padding: 4px;
    gap: 4px;
    margin-bottom: 20px;
}

.seopigeon-taxonomy-tab {
    flex: 1;
    padding: 10px 16px;
    border: none;
    background: transparent;
    border-radius: 10px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 500;
    color: #62748e;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: all 0.2s ease;
}

.seopigeon-taxonomy-tab:hover { color: #0f172b; }

.seopigeon-taxonomy-tab.active {
    background: #fff;
    color: #0f172b;
    box-shadow: 0px 1px 3px 0px rgba(0, 0, 0, 0.1);
}

.seopigeon-taxonomy-tab svg {
    width: 14px;
    height: 14px;
}

.seopigeon-taxonomy-tab-content { display: none; }
.seopigeon-taxonomy-tab-content.active { display: block; }

/* Layout */
.seopigeon-taxonomy-layout {
    display: flex;
    flex-direction: column;
    gap: 24px;
}

.seopigeon-taxonomy-main {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

/* Preview Card */
.seopigeon-taxonomy-preview-card {
    background: #FFFFFF;
    border-radius: 14px;
    padding: 16px;
    border: 1.111px solid #E2E8F0;
    background: rgba(248, 250, 252, 0.50);
}

.seopigeon-taxonomy-preview-label {
    font-size: 12px;
    font-weight: 400;
    color: #90a1b9;
    letter-spacing: 0.6px;
    text-transform: uppercase;
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    gap: 6px;
}

.seopigeon-taxonomy-google-preview {
    font-family: Inter, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}

.seopigeon-taxonomy-preview-title {
    font-size: 18px;
    font-weight: 500;
    line-height: 24.75px;
    letter-spacing: -0.44px;
    color: #1a0dab;
    margin-bottom: 8px;
    text-decoration: none;
    display: block;
}

.seopigeon-taxonomy-preview-url {
    font-size: 14px;
    color: #007a55;
    letter-spacing: -0.15px;
    line-height: 20px;
    margin-bottom: 8px;
}

.seopigeon-taxonomy-preview-description {
    font-size: 14px;
    color: #45556c;
    line-height: 22.75px;
    letter-spacing: -0.15px;
}

/* Fields */
.seopigeon-taxonomy-field {
    border-radius: 12px;
    padding: 16px;
    border: 1px solid #E5E7EB;
    background: #fff;
}

.seopigeon-taxonomy-field-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
}

.seopigeon-taxonomy-label-group {
    display: flex;
    align-items: center;
    gap: 8px;
}

.seopigeon-taxonomy-label {
    font-size: 14px;
    font-weight: 500;
    color: #314158;
}

.seopigeon-taxonomy-helper {
    font-size: 12px;
    color: #6B7280;
    margin-left: 8px;
}

/* Badge */
.seopigeon-taxonomy-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 4px 10px;
    font-size: 12px;
    font-weight: 600;
    border-radius: 20px;
}

.seopigeon-taxonomy-badge.success { background: #d0fae5; color: #007a55; }
.seopigeon-taxonomy-badge.warning { background: #FEF3C7; color: #F59E0B; }
.seopigeon-taxonomy-badge.error { background: #FFE5E8; color: #FF1744; }
.seopigeon-taxonomy-badge.default { background: #E5E7EB; color: #6B7280; }

/* AI Button */
.seopigeon-taxonomy-ai-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
    border: none;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s ease;
    white-space: nowrap;
}

.seopigeon-taxonomy-ai-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
}

.seopigeon-taxonomy-ai-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
}

.seopigeon-taxonomy-ai-btn .spinner {
    width: 14px;
    height: 14px;
    border: 2px solid rgba(255,255,255,0.3);
    border-top-color: #fff;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

/* Twitter Block */
.seopigeon-taxonomy-twitter-block {
    background: rgba(248, 250, 252, 0.3);
    border: 1.111px solid #e2e8f0;
    border-radius: 14px;
    padding: 17px;
    margin-bottom: 24px;
}

.seopigeon-taxonomy-twitter-header {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 16px;
}

.seopigeon-taxonomy-twitter-title {
    font-size: 14px;
    font-weight: 500;
    color: #1d293d;
}

.seopigeon-taxonomy-twitter-preview {
    margin-top: 20px;
    padding: 16px;
    background: #fff;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
}

.seopigeon-taxonomy-twitter-card {
    border-radius: 12px;
    overflow: hidden;
    border: 1px solid #e2e8f0;
}

.seopigeon-taxonomy-twitter-image {
    width: 100%;
    height: 160px;
    background: #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: center;
    background-size: cover;
    background-position: center;
}

.seopigeon-taxonomy-twitter-content {
    padding: 12px 16px;
    background: #fff;
}

.seopigeon-taxonomy-twitter-card-title {
    font-size: 15px;
    font-weight: 600;
    color: #0f172a;
    margin-bottom: 4px;
    line-height: 1.4;
}

.seopigeon-taxonomy-twitter-card-desc {
    font-size: 13px;
    color: #64748b;
    margin-bottom: 8px;
    line-height: 1.4;
}

.seopigeon-taxonomy-twitter-card-url {
    font-size: 12px;
    color: #94a3b8;
}

/* OG Preview */
.seopigeon-taxonomy-og-preview {
    background: #FFFFFF;
    border: 1px solid #E5E7EB;
    border-radius: 8px;
    overflow: hidden;
}

.seopigeon-taxonomy-og-image {
    width: 100%;
    height: 160px;
    background: #F3F4F6;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #9CA3AF;
    font-size: 14px;
    background-size: cover;
    background-position: center;
}

.seopigeon-taxonomy-og-content {
    padding: 12px 16px;
    background: #F3F4F6;
}

.seopigeon-taxonomy-og-url {
    font-size: 12px;
    color: #6B7280;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    margin-bottom: 4px;
}

.seopigeon-taxonomy-og-title {
    font-size: 16px;
    font-weight: 600;
    color: #1D2327;
    line-height: 1.4;
    margin-bottom: 4px;
}

.seopigeon-taxonomy-og-desc {
    font-size: 14px;
    color: #6B7280;
    line-height: 1.4;
}

/* Input */
.seopigeon-taxonomy-input-wrapper { display: flex; flex-direction: column; gap: 0; }

.seopigeon-taxonomy-input {
    width: 100%;
    min-height: 42px;
    padding: 10px 16px !important;
    font-size: 14px;
    color: #314158;
    background: #FFF !important;
    border: 1.111px solid #E2E8F0 !important;
    border-radius: 14px !important;
    box-sizing: border-box;
    transition: all 0.2s ease;
}

.seopigeon-taxonomy-input:focus {
    outline: none !important;
    border-color: #615fff !important;
    box-shadow: 0 0 0 3px rgba(97, 95, 255, 0.15) !important;
}

.seopigeon-taxonomy-textarea {
    width: 100%;
    min-height: 100px;
    padding: 10px 16px !important;
    font-size: 14px;
    color: #314158;
    background: #FFF !important;
    border: 1.111px solid #E2E8F0 !important;
    border-radius: 14px !important;
    box-sizing: border-box;
    resize: vertical;
    transition: all 0.2s ease;
    font-family: inherit;
}

.seopigeon-taxonomy-textarea:focus {
    outline: none !important;
    border-color: #615fff !important;
    box-shadow: 0 0 0 3px rgba(97, 95, 255, 0.15) !important;
}

/* Progress bar */
.seopigeon-taxonomy-progress-row {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-top: 8px;
}

.seopigeon-taxonomy-progress-bar {
    flex: 1;
    max-width: 200px;
    height: 6px;
    background: #f1f5f9;
    border-radius: 9999px;
    overflow: hidden;
}

.seopigeon-taxonomy-progress-fill {
    height: 100%;
    background: #00bc7d;
    border-radius: 9999px;
    transition: width 0.3s ease, background 0.3s ease;
}

.seopigeon-taxonomy-progress-fill.warning { background: #F59E0B; }
.seopigeon-taxonomy-progress-fill.error { background: #FF1744; }

.seopigeon-taxonomy-char-counter {
    font-size: 12px;
    color: #90a1b9;
}

.seopigeon-taxonomy-char-counter .current { color: #314158; font-weight: 500; }

/* Field Footer */
.seopigeon-taxonomy-field-footer {
    display: flex;
    justify-content: flex-start;
    align-items: center;
    margin-top: 8px;
    width: 100%;
}

.seopigeon-taxonomy-field-status {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    color: #00bc7d;
    font-weight: 400;
}

.seopigeon-taxonomy-field-status.warning { color: #EAB308; }
.seopigeon-taxonomy-field-status.error { color: #FF1744; }

/* Social Block */
.seopigeon-taxonomy-social-block {
    background: rgba(239, 246, 255, 0.3);
    border: 1.111px solid #bedbff;
    border-radius: 14px;
    padding: 17px;
}

.seopigeon-taxonomy-social-header {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 16px;
}

.seopigeon-taxonomy-social-title {
    font-size: 14px;
    font-weight: 500;
    color: #1447e6;
}

/* Image Upload */
.seopigeon-taxonomy-image-upload-block { margin-top: 8px; }

.seopigeon-taxonomy-image-upload-label {
    font-size: 12px;
    font-weight: 500;
    color: #62748e;
    margin-bottom: 4px;
}

.seopigeon-taxonomy-image-upload-btn {
    width: 100%;
    height: 46px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    background: #FFFFFF;
    border: 1.111px solid #8ec5ff;
    border-radius: 10px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 500;
    color: #155dfc;
    transition: all 0.2s ease;
}

.seopigeon-taxonomy-image-upload-btn:hover {
    background: #f8fbff;
    border-color: #5aa3ff;
}

.seopigeon-taxonomy-image-remove {
    display: inline-block;
    margin-top: 8px;
    font-size: 12px;
    color: #6B7280;
    cursor: pointer;
    text-decoration: underline;
}

.seopigeon-taxonomy-image-remove:hover { color: #374151; }

.seopigeon-taxonomy-image-icon {
    width: 20px;
    height: 20px;
    flex-shrink: 0;
}

.seopigeon-taxonomy-image-preview {
    margin-top: 10px;
    max-width: 100%;
}

.seopigeon-taxonomy-image-preview img {
    max-width: 100%;
    max-height: 200px;
    border-radius: 4px;
    display: block;
}

/* Select */
.seopigeon-taxonomy-select {
    width: 100%;
    height: 44px;
    padding: 0 14px;
    font-size: 14px;
    color: #1D2327;
    background: #FFFFFF;
    border: 1px solid #D1D5DB;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.2s ease;
}

.seopigeon-taxonomy-select:focus {
    outline: none;
    border-color: #7B61FF;
    box-shadow: 0 0 0 3px rgba(123, 97, 255, 0.1);
}

/* Field Row */
.seopigeon-taxonomy-field-row {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 16px;
}

@media (max-width: 600px) {
    .seopigeon-taxonomy-field-row { grid-template-columns: 1fr; }
}

/* Focus Keyword Field */
#focus-keyword-field {
    border-color: #ffc9c9;
    background: rgba(254, 242, 242, 0.5);
}

#focus-keyword-field .seopigeon-taxonomy-label {
    color: #e7000b;
}

#focus-keyword-field.has-value {
    border-color: #c7d2fe;
    background: rgba(238, 242, 255, 0.5);
}

#focus-keyword-field.has-value .seopigeon-taxonomy-label {
    color: #4f46e5;
}

/* Keyword Tags */
.seopigeon-keyword-tags-wrapper {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    min-height: 36px;
    padding: 6px 8px;
    background: #fff;
    border: 1.111px solid #e2e8f0;
    border-radius: 8px;
    align-items: center;
    cursor: text;
}

#focus-keyword-field .seopigeon-keyword-tags-wrapper {
    border-color: #ffc9c9;
}

#focus-keyword-field.has-value .seopigeon-keyword-tags-wrapper {
    border-color: #c7d2fe;
}

.seopigeon-keyword-tags-container {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    align-items: center;
}

.seopigeon-keyword-tag {
    display: inline-flex;
    align-items: center;
    gap: 2px;
    padding: 3px 8px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 500;
    transition: all 0.2s ease;
    line-height: 1.3;
}

.seopigeon-keyword-tag.primary {
    background: #10b981;
    color: #fff;
    border: 1px solid #059669;
}

.seopigeon-keyword-tag.secondary {
    background: #e5e7eb;
    color: #374151;
    border: 1px solid #d1d5db;
}

.seopigeon-keyword-tag .tag-remove {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 14px;
    height: 14px;
    border-radius: 50%;
    cursor: pointer;
    transition: all 0.2s ease;
    margin-left: 2px;
}

.seopigeon-keyword-tag.primary .tag-remove {
    background: rgba(255,255,255,0.2);
}

.seopigeon-keyword-tag.primary .tag-remove:hover {
    background: rgba(255,255,255,0.3);
}

.seopigeon-keyword-tag.secondary .tag-remove {
    background: rgba(0,0,0,0.1);
}

.seopigeon-keyword-tag.secondary .tag-remove:hover {
    background: rgba(0,0,0,0.2);
}

.seopigeon-keyword-tag .tag-remove svg {
    width: 8px;
    height: 8px;
}

.seopigeon-keyword-tag.primary .tag-remove svg {
    stroke: #fff;
}

.seopigeon-keyword-tag.secondary .tag-remove svg {
    stroke: #6b7280;
}

.seopigeon-keyword-input {
    flex: 1;
    min-width: 150px;
    padding: 2px 4px;
    border: none !important;
    background: transparent;
    font-size: 13px;
    color: #314158;
    outline: none !important;
    box-shadow: none !important;
}

.seopigeon-keyword-input:focus {
    border: none !important;
    outline: none !important;
    box-shadow: none !important;
}
<?php
wp_add_inline_style('wp-admin', ob_get_clean());
$seopigeon_taxonomy_data = [
    'termName'        => $seopigeon_term_name,
    'termDescription' => $seopigeon_term_description,
    'nonce'           => wp_create_nonce('seopigeon_ai_nonce'),
];
wp_enqueue_script('jquery');
wp_add_inline_script('jquery', 'var spTaxonomyData = ' . wp_json_encode($seopigeon_taxonomy_data) . ';');
ob_start();
?>
(function($) {
    'use strict';

    // Tab Switching
    var metaBox = document.getElementById('seopigeon-taxonomy-meta-box');
    if (metaBox) {
        var tabs = metaBox.querySelectorAll('.seopigeon-taxonomy-tab');
        var contents = metaBox.querySelectorAll('.seopigeon-taxonomy-tab-content');
        
        tabs.forEach(function(tab) {
            tab.addEventListener('click', function() {
                var targetTab = this.dataset.tab;
                var targetContent = document.getElementById('tab-' + targetTab);
                
                if (!targetContent) return;
                
                tabs.forEach(function(t) { t.classList.remove('active'); });
                contents.forEach(function(c) { c.classList.remove('active'); });
                
                this.classList.add('active');
                targetContent.classList.add('active');
            });
        });
        
        // Character Counters & Progress Bars
        function updateField(input, counterId, progressId, statusId, badgeId, min, max) {
            var length = input.value.length;
            var counter = document.getElementById(counterId);
            var progress = document.getElementById(progressId);
            var statusEl = document.getElementById(statusId);
            var badgeEl = badgeId ? document.getElementById(badgeId) : null;
            
            if (counter) counter.textContent = length;
            if (progress) {
                progress.style.width = Math.min(100, (length / max) * 100) + '%';
                progress.className = 'seopigeon-taxonomy-progress-fill';
                if (length >= min && length <= max) {
                    progress.classList.add('success');
                } else if (length > max) {
                    progress.classList.add('error');
                }
            }
            
            if (statusEl) {
                statusEl.className = 'seopigeon-taxonomy-field-status';
                if (length >= min && length <= max) {
                    statusEl.classList.add('success');
                    statusEl.textContent = '✓ Length is optimal';
                } else if (length > max) {
                    statusEl.classList.add('error');
                    statusEl.textContent = '⚠ Too long';
                } else if (length === 0) {
                    statusEl.classList.add('error');
                    statusEl.textContent = '⚠ Required';
                } else {
                    statusEl.classList.add('warning');
                    statusEl.textContent = '⚠ Too short';
                }
            }
            
            if (badgeEl) {
                badgeEl.className = 'seopigeon-taxonomy-badge';
                if (length >= min && length <= max) {
                    badgeEl.classList.add('success');
                    badgeEl.textContent = '✓ Perfect';
                } else if (length > 0) {
                    badgeEl.classList.add('warning');
                    badgeEl.textContent = '⚠ Needs Work';
                } else {
                    badgeEl.classList.add('error');
                    badgeEl.textContent = '✗ Missing';
                }
            }
            
            // Update preview
            var previewId = input.dataset.preview;
            if (previewId) {
                var previewEl = document.getElementById(previewId);
                if (previewEl) {
                    previewEl.textContent = input.value || (previewId === 'preview-title' ? spTaxonomyData.termName : 'Enter a meta description to see how it will appear in search results...');
                }
            }
        }
        
        // Attach listeners
        var titleInput = document.getElementById('seopigeon-title');
        var descInput = document.getElementById('seopigeon-description');
        var focusKeywordInput = document.getElementById('seopigeon-focus-keyword');
        
        // Social fields sync tracking
        var socialTitleSynced = true;
        var socialDescSynced = true;
        var ogTitleInput = document.getElementById('seopigeon-og-title');
        var ogDescInput = document.getElementById('seopigeon-og-description');
        
        // Check initial sync state
        if (ogTitleInput && ogTitleInput.value && ogTitleInput.value !== titleInput.value) {
            socialTitleSynced = false;
        }
        if (ogDescInput && ogDescInput.value && ogDescInput.value !== descInput.value) {
            socialDescSynced = false;
        }
        
        // Note: titleInput and descInput listeners are now defined in the SEO score section
        
        // Break sync when user manually edits social fields
        if (ogTitleInput) {
            ogTitleInput.addEventListener('input', function() {
                socialTitleSynced = false;
                updateField(this, 'og-title-counter', null, null, 'og-title-badge', 50, 60);
            });
        }
        
        if (ogDescInput) {
            ogDescInput.addEventListener('input', function() {
                socialDescSynced = false;
                updateField(this, 'og-desc-counter', null, null, 'og-desc-badge', 120, 160);
            });
        }
        
        // ── Keyword Tags Management ──
        var keywordTagsContainer = document.getElementById('keyword-tags-container');
        var keywordManualInput = document.getElementById('keyword-manual-input');
        var keywordField = document.getElementById('focus-keyword-field');

        function renderKeywordTags() {
            if (!keywordTagsContainer || !focusKeywordInput) return;
            var keywords = focusKeywordInput.value.split(',').map(function(k){ return k.trim(); }).filter(function(k){ return k.length > 0; });

            if (keywords.length > 0) {
                keywordField && keywordField.classList.add('has-value');
            } else {
                keywordField && keywordField.classList.remove('has-value');
            }

            keywordTagsContainer.innerHTML = '';
            keywords.forEach(function(keyword, index) {
                var isPrimary = index === 0;
                var tag = document.createElement('div');
                tag.className = 'seopigeon-keyword-tag ' + (isPrimary ? 'primary' : 'secondary');

                var text = document.createElement('span');
                text.className = 'tag-text';
                text.textContent = keyword;

                var removeBtn = document.createElement('span');
                removeBtn.className = 'tag-remove';
                removeBtn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>';
                removeBtn.addEventListener('click', function() { removeKeyword(index); });

                tag.appendChild(text);
                tag.appendChild(removeBtn);
                keywordTagsContainer.appendChild(tag);
            });
        }

        function removeKeyword(index) {
            if (!focusKeywordInput) return;
            var keywords = focusKeywordInput.value.split(',').map(function(k){ return k.trim(); }).filter(function(k){ return k.length > 0; });
            keywords.splice(index, 1);
            focusKeywordInput.value = keywords.join(', ');
            renderKeywordTags();
            focusKeywordInput.dispatchEvent(new Event('input'));
        }

        function addKeywords(inputText) {
            if (!focusKeywordInput || !inputText.trim()) return;
            var newKws = inputText.split(',').map(function(k){ return k.trim(); }).filter(function(k){ return k.length > 0; });
            if (newKws.length === 0) return;
            var existing = focusKeywordInput.value.split(',').map(function(k){ return k.trim(); }).filter(function(k){ return k.length > 0; });
            newKws.forEach(function(kw) {
                if (existing.indexOf(kw) === -1) existing.push(kw);
            });
            focusKeywordInput.value = existing.join(', ');
            renderKeywordTags();
            focusKeywordInput.dispatchEvent(new Event('input'));
        }

        // setKeywords — used by AI generate callback
        function setKeywords(keywordsText) {
            if (!focusKeywordInput) return;
            focusKeywordInput.value = keywordsText;
            renderKeywordTags();
            focusKeywordInput.dispatchEvent(new Event('input'));
        }

        if (keywordManualInput) {
            keywordManualInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    addKeywords(this.value);
                    this.value = '';
                }
            });
        }

        var keywordTagsWrapper = document.getElementById('keyword-tags-wrapper');
        if (keywordTagsWrapper) {
            keywordTagsWrapper.addEventListener('click', function(e) {
                if (e.target === this || e.target === keywordTagsContainer) {
                    keywordManualInput && keywordManualInput.focus();
                }
            });
        }

        renderKeywordTags();
        
        // Image Upload
        var uploadBtn = document.getElementById('upload-og-image');
        var removeBtn = document.getElementById('remove-og-image');
        var imageInput = document.getElementById('seopigeon-og-image');
        
        if (uploadBtn && typeof wp !== 'undefined' && wp.media) {
            uploadBtn.addEventListener('click', function(e) {
                e.preventDefault();
                
                var mediaUploader = wp.media({
                    title: 'Select Social Image',
                    button: { text: 'Use this image' },
                    multiple: false
                });
                
                mediaUploader.on('select', function() {
                    var attachment = mediaUploader.state().get('selection').first().toJSON();
                    imageInput.value = attachment.url;
                    removeBtn.style.display = 'inline-block';
                    
                    // Update OG preview image
                    var ogPreviewImage = document.getElementById('og-preview-image');
                    if (ogPreviewImage) {
                        ogPreviewImage.style.backgroundImage = 'url(' + attachment.url + ')';
                        ogPreviewImage.innerHTML = '';
                    }
                    
                    // Also update Twitter preview if Twitter image is empty
                    var twitterPreviewImage = document.getElementById('twitter-preview-image');
                    var twitterImageInput = document.getElementById('seopigeon-twitter-image');
                    if (twitterPreviewImage && twitterImageInput && !twitterImageInput.value) {
                        twitterPreviewImage.style.backgroundImage = 'url(' + attachment.url + ')';
                        twitterPreviewImage.innerHTML = '';
                    }
                });
                
                mediaUploader.open();
            });
        }
        
        if (removeBtn) {
            removeBtn.addEventListener('click', function() {
                imageInput.value = '';
                removeBtn.style.display = 'none';
                
                // Reset OG preview image
                var ogPreviewImage = document.getElementById('og-preview-image');
                if (ogPreviewImage) {
                    ogPreviewImage.style.backgroundImage = '';
                    ogPreviewImage.innerHTML = '<svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#D1D5DB" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>';
                }
                
                // Also reset Twitter preview if Twitter image is empty
                var twitterPreviewImage = document.getElementById('twitter-preview-image');
                var twitterImageInput = document.getElementById('seopigeon-twitter-image');
                if (twitterPreviewImage && twitterImageInput && !twitterImageInput.value) {
                    twitterPreviewImage.style.backgroundImage = '';
                    twitterPreviewImage.innerHTML = '<svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#D1D5DB" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>';
                }
            });
        }
        
        // Twitter Image Upload
        var twitterUploadBtn = document.getElementById('upload-twitter-image');
        var twitterRemoveBtn = document.getElementById('remove-twitter-image');
        var twitterImageInput = document.getElementById('seopigeon-twitter-image');
        
        if (twitterUploadBtn && typeof wp !== 'undefined' && wp.media) {
            twitterUploadBtn.addEventListener('click', function(e) {
                e.preventDefault();
                
                var mediaUploader = wp.media({
                    title: 'Select Twitter Image',
                    button: { text: 'Use this image' },
                    multiple: false
                });
                
                mediaUploader.on('select', function() {
                    var attachment = mediaUploader.state().get('selection').first().toJSON();
                    twitterImageInput.value = attachment.url;
                    twitterRemoveBtn.style.display = 'inline-block';
                    
                    // Update Twitter preview image
                    var twitterPreviewImage = document.getElementById('twitter-preview-image');
                    if (twitterPreviewImage) {
                        twitterPreviewImage.style.backgroundImage = 'url(' + attachment.url + ')';
                        twitterPreviewImage.innerHTML = '';
                    }
                });
                
                mediaUploader.open();
            });
        }
        
        if (twitterRemoveBtn) {
            twitterRemoveBtn.addEventListener('click', function() {
                twitterImageInput.value = '';
                twitterRemoveBtn.style.display = 'none';
                
                // Reset Twitter preview image
                var twitterPreviewImage = document.getElementById('twitter-preview-image');
                if (twitterPreviewImage) {
                    // Fall back to OG image if available
                    var ogImageInput = document.getElementById('seopigeon-og-image');
                    if (ogImageInput && ogImageInput.value) {
                        twitterPreviewImage.style.backgroundImage = 'url(' + ogImageInput.value + ')';
                        twitterPreviewImage.innerHTML = '';
                    } else {
                        twitterPreviewImage.style.backgroundImage = '';
                        twitterPreviewImage.innerHTML = '<svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#D1D5DB" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>';
                    }
                }
            });
        }
        
        // OG preview sync
        var ogPreviewTitle = document.getElementById('og-preview-title');
        var ogPreviewDesc = document.getElementById('og-preview-desc');
        var ogPreviewImage = document.getElementById('og-preview-image');
        
        if (ogTitleInput) {
            ogTitleInput.addEventListener('input', function() {
                if (ogPreviewTitle) {
                    ogPreviewTitle.textContent = this.value || titleInput.value || spTaxonomyData.termName;
                }
                // Also update Twitter preview if Twitter title is empty
                if (twitterPreviewTitle && !twitterTitleInput.value) {
                    twitterPreviewTitle.textContent = this.value || titleInput.value || spTaxonomyData.termName;
                }
            });
        }
        
        if (ogDescInput) {
            ogDescInput.addEventListener('input', function() {
                if (ogPreviewDesc) {
                    ogPreviewDesc.textContent = this.value || descInput.value || 'Description will appear here...';
                }
                // Also update Twitter preview if Twitter desc is empty
                if (twitterPreviewDesc && !twitterDescInput.value) {
                    twitterPreviewDesc.textContent = this.value || descInput.value || 'Description will appear here...';
                }
            });
        }
        
        // Update OG image upload handler to update preview
        if (uploadBtn && typeof wp !== 'undefined' && wp.media) {
            var originalOgOnSelect = wp.media;
        }
        
        // Twitter fields sync and preview updates
        var twitterTitleInput = document.getElementById('seopigeon-twitter-title');
        var twitterDescInput = document.getElementById('seopigeon-twitter-description');
        var twitterPreviewTitle = document.getElementById('twitter-preview-title');
        var twitterPreviewDesc = document.getElementById('twitter-preview-desc');
        
        if (twitterTitleInput) {
            twitterTitleInput.addEventListener('input', function() {
                if (twitterPreviewTitle) {
                    twitterPreviewTitle.textContent = this.value || ogTitleInput.value || titleInput.value || spTaxonomyData.termName;
                }
            });
        }
        
        if (twitterDescInput) {
            twitterDescInput.addEventListener('input', function() {
                if (twitterPreviewDesc) {
                    twitterPreviewDesc.textContent = this.value || ogDescInput.value || descInput.value || 'Description will appear here...';
                }
            });
        }
        
        // AI Generate buttons
        var aiButtons = document.querySelectorAll('.seopigeon-taxonomy-ai-btn');
        
        aiButtons.forEach(function(btn) {
            btn.addEventListener('click', function() {
                var action = this.dataset.action;
                var targetId = this.dataset.target;
                var targetInput = document.getElementById(targetId);
                
                if (!targetInput) return;
                
                // Show loading state
                var originalText = this.innerHTML;
                this.disabled = true;
                this.innerHTML = '<span class="spinner"></span> Generating...';
                
                // Prepare data for AI request
                var termName = spTaxonomyData.termName;
                var termDescription = spTaxonomyData.termDescription;
                var focusKeyword = document.getElementById('seopigeon-focus-keyword')?.value || '';
                
                // Make AJAX request
                jQuery.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'seopigeon_ai_generate_taxonomy',
                        generate_action: action,
                        term_name: termName,
                        term_description: termDescription,
                        focus_keyword: focusKeyword,
                        nonce: spTaxonomyData.nonce
                    },
                    success: function(response) {
                        if (response.success && response.data) {
                            if (action === 'generate-keyword' && typeof setKeywords === 'function') {
                                setKeywords(response.data);
                            } else {
                                targetInput.value = response.data;
                                targetInput.dispatchEvent(new Event('input'));
                            }
                        } else {
                            alert('Failed to generate content. Please try again.');
                        }
                    },
                    error: function() {
                        alert('Failed to generate content. Please try again.');
                    },
                    complete: function() {
                        btn.disabled = false;
                        btn.innerHTML = originalText;
                    }
                });
            });
        });
        
        // Real-time SEO Score Calculator
        var seoScoreFill = document.getElementById('seo-score-fill');
        var seoScoreBadge = document.getElementById('seo-score-badge');
        
        function calculateSEOScore() {
            var score = 0;
            var maxScore = 100;
            var focusKeyword = focusKeywordInput ? focusKeywordInput.value.trim().toLowerCase() : '';
            
            // Focus keyword (25 points)
            if (focusKeyword.length > 0) {
                score += 25;
            }
            
            // SEO Title (35 points base + 10 bonus for keyword)
            if (titleInput) {
                var titleLen = titleInput.value.length;
                var titleText = titleInput.value.toLowerCase();
                
                if (titleLen >= 50 && titleLen <= 60) {
                    score += 35;
                } else if (titleLen > 0) {
                    score += 15;
                }
                
                // Bonus: Focus keyword in title (+10 points)
                if (focusKeyword && titleText.indexOf(focusKeyword) !== -1) {
                    score += 10;
                }
            }
            
            // Meta Description (40 points base + 10 bonus for keyword)
            if (descInput) {
                var descLen = descInput.value.length;
                var descText = descInput.value.toLowerCase();
                
                if (descLen >= 120 && descLen <= 160) {
                    score += 40;
                } else if (descLen > 0) {
                    score += 15;
                }
                
                // Bonus: Focus keyword in description (+10 points)
                if (focusKeyword && descText.indexOf(focusKeyword) !== -1) {
                    score += 10;
                }
            }
            
            // Cap score at 100
            score = Math.min(score, 100);
            
            // Update the score display
            updateSEOScoreDisplay(score);
            return score;
        }
        
        function updateSEOScoreDisplay(score) {
            if (!seoScoreFill || !seoScoreBadge) return;
            
            // Update fill bar
            seoScoreFill.style.width = score + '%';
            seoScoreFill.className = 'seopigeon-taxonomy-score-fill';
            if (score >= 80) {
                seoScoreFill.classList.add('good');
            } else if (score >= 50) {
                seoScoreFill.classList.add('medium');
            } else {
                seoScoreFill.classList.add('poor');
            }
            
            // Update badge
            var statusText = 'Needs Improvement';
            if (score >= 80) {
                statusText = 'Good';
            } else if (score >= 50) {
                statusText = 'Needs Work';
            }
            seoScoreBadge.textContent = statusText + ' (' + score + '%)';
            seoScoreBadge.className = 'seopigeon-taxonomy-score-badge';
            if (score >= 80) {
                seoScoreBadge.classList.add('good');
            } else {
                seoScoreBadge.classList.add('poor');
            }
        }
        
        // Attach listeners to update score in real-time
        if (focusKeywordInput) {
            focusKeywordInput.addEventListener('input', calculateSEOScore);
        }
        if (titleInput) {
            titleInput.addEventListener('input', function() {
                updateField(this, 'title-counter', 'title-progress', 'title-status', 'title-badge', 50, 60);
                // Sync to social title if still synced
                if (socialTitleSynced && ogTitleInput) {
                    ogTitleInput.value = this.value;
                    updateField(ogTitleInput, 'og-title-counter', null, null, 'og-title-badge', 50, 60);
                }
                calculateSEOScore();
            });
        }
        if (descInput) {
            descInput.addEventListener('input', function() {
                updateField(this, 'desc-counter', 'desc-progress', 'desc-status', 'desc-badge', 120, 160);
                // Sync to social description if still synced
                if (socialDescSynced && ogDescInput) {
                    ogDescInput.value = this.value;
                    updateField(ogDescInput, 'og-desc-counter', null, null, 'og-desc-badge', 120, 160);
                }
                calculateSEOScore();
            });
        }
        
        // Initial score calculation
        calculateSEOScore();
    }
})(jQuery);
<?php
wp_add_inline_script('jquery', ob_get_clean());
?>

        </div><!-- .seopigeon-taxonomy-meta-box -->
    </td>
</tr>
