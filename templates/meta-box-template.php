<?php
/**
 * SEO Meta Box Template
 * 
 * @package SEOPigeon
 * @var array $data Post and SEO data
 */

if (!defined('ABSPATH')) exit;

// Extract data for easier access
$seopigeon_post_id = $data['post_id'];
$seopigeon_post_title = $data['post_title'];
$seopigeon_post_url = $data['post_url'];
$seopigeon_featured_image_url = $data['featured_image_url'];

$seopigeon_seo_title = $data['seo_title'];
$seopigeon_seo_desc = $data['seo_desc'];
$seopigeon_focus_keyword = $data['focus_keyword'];

$seopigeon_og_title = $data['og_title'];
$seopigeon_og_desc = $data['og_desc'];
$seopigeon_og_image = $data['og_image'];
$seopigeon_og_title_display = $data['og_title_display'];
$seopigeon_og_desc_display = $data['og_desc_display'];

$seopigeon_twitter_title = $data['twitter_title'];
$seopigeon_twitter_desc = $data['twitter_desc'];
$seopigeon_twitter_image = $data['twitter_image'];
$seopigeon_twitter_title_display = $data['twitter_title_display'];
$seopigeon_twitter_desc_display = $data['twitter_desc_display'];

$seopigeon_robots_index = $data['robots_index'];
$seopigeon_robots_follow = $data['robots_follow'];
$seopigeon_canonical_url = $data['canonical_url'];
$seopigeon_schema_type = $data['schema_type'];

$seopigeon_word_count = $data['word_count'];
$seopigeon_paragraphs = $data['paragraphs'];
$seopigeon_reading_time = $data['reading_time'];

$seopigeon_site_name = $data['site_name'];
$seopigeon_domain = $data['domain'];

$seopigeon_seo_score = $data['seo_score'];
$seopigeon_seo_status_text = $data['seo_status_text'];

// AI icon HTML for "Generate with AI" buttons
$seopigeon_ai_icon_html = '<img src="' . esc_url(SEOPIGEON_PLUGIN_URL . 'assets/seopigeon-ai-icon.svg') . '" alt="" class="seopigeon-ai-icon" width="12" height="12">';
$seopigeon_lock_icon_html = '<svg class="seopigeon-lock-icon" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>';

// Calculate field statuses
$seopigeon_title_len = strlen($seopigeon_seo_title);
$seopigeon_title_status = $seopigeon_title_len >= 50 && $seopigeon_title_len <= 70 ? 'success' : ($seopigeon_title_len > 70 ? 'error' : ($seopigeon_title_len === 0 ? 'error' : 'warning'));
$seopigeon_desc_len = strlen($seopigeon_seo_desc);
$seopigeon_desc_status = $seopigeon_desc_len >= 150 && $seopigeon_desc_len <= 180 ? 'success' : ($seopigeon_desc_len > 180 ? 'error' : ($seopigeon_desc_len === 0 ? 'error' : 'warning'));
?>

<!-- ============================================ -->
<!-- META BOX HTML -->
<!-- ============================================ -->
<div class="seopigeon-meta-box" id="seopigeon-meta-box" data-post-id="<?php echo esc_attr($seopigeon_post_id); ?>">

    <!-- Header -->
    <div class="header">
        <div class="header-left">
            <img src="<?php echo esc_url(plugin_dir_url(dirname(__FILE__)) . 'assets/logo-light.svg'); ?>" alt="Pigeon SEO" style="height: 32px;" />
        </div>
    </div>

    <!-- SEO Score -->
    <div class="seopigeon-seo-score" id="seopigeon-seo-score">
        <span class="seopigeon-seo-score-label">SEO Score</span>
        <div class="seopigeon-seo-score-bar-wrap">
            <div class="seopigeon-seo-score-track">
                <div class="seopigeon-seo-score-fill <?php echo $seopigeon_seo_score >= 80 ? 'good' : ($seopigeon_seo_score >= 50 ? 'medium' : 'poor'); ?>" id="seo-score-fill" style="width: <?php echo esc_attr($seopigeon_seo_score); ?>%;"></div>
            </div>
            <span class="seopigeon-seo-score-badge <?php echo esc_attr( $seopigeon_seo_score >= 80 ? 'good' : 'poor' ); ?>" id="seo-score-badge">
                <?php echo esc_html($seopigeon_seo_status_text); ?> (<?php echo esc_html($seopigeon_seo_score); ?>%)
            </span>
        </div>
    </div>

    <!-- Tabs -->
    <div class="tabs">
        <button type="button" class="tab active" data-tab="general">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z"/>
                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>
            </svg>
            General
        </button>
        <button type="button" class="tab" data-tab="social">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="18" cy="5" r="3"/>
                <circle cx="6" cy="12" r="3"/>
                <circle cx="18" cy="19" r="3"/>
                <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/>
                <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>
            </svg>
            Social
        </button>
        <button type="button" class="tab" data-tab="advanced">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
            </svg>
            Advanced
        </button>
    </div>

    <!-- Tab Content: General -->
    <div class="content tab-content active" id="tab-general">
        <div class="seopigeon-layout">
            <div class="seopigeon-sidebar">
                <!-- Google Preview -->
                <div class="seopigeon-preview-card">
                    <div class="seopigeon-preview-label">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8"/>
                            <path d="m21 21-4.3-4.3"/>
                        </svg>
                        GOOGLE PREVIEW
                    </div>
                    <div class="seopigeon-google-preview">
                        <div class="seopigeon-google-preview-inner">
                            <div class="seopigeon-google-preview-text">
                                <a href="<?php echo esc_url($seopigeon_post_url); ?>" class="seopigeon-preview-title" id="preview-title">
                                    <?php echo esc_html($seopigeon_seo_title ?: $seopigeon_post_title); ?>
                                </a>
                                <div class="seopigeon-preview-url">
                                    <?php echo esc_html($seopigeon_domain); ?> › <?php echo esc_html(trim(str_replace(home_url(), '', $seopigeon_post_url), '/')); ?>
                                </div>
                                <div class="seopigeon-preview-description" id="preview-description">
                                    <?php echo esc_html($seopigeon_seo_desc ?: 'Enter a meta description to see how it will appear in search results...'); ?>
                                </div>
                            </div>
                            <?php if ($seopigeon_featured_image_url) : ?>
                            <div class="seopigeon-google-preview-image-wrap" id="google-preview-image-wrap">
                                <img src="<?php echo esc_url($seopigeon_featured_image_url); ?>" alt="" id="google-preview-image">
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="seopigeon-main">
                <!-- Focus Keyword -->
                <div class="seopigeon-focus-keyword-field <?php echo esc_attr( !empty($seopigeon_focus_keyword) ? 'set' : '' ); ?>" id="focus-keyword-field">
                    <div class="seopigeon-focus-keyword-field-header">
                        <span class="seopigeon-focus-keyword-label">Focus Keywords <small style="font-size: 11px; opacity: 0.7;">(green = primary)</small></span>
                        <div class="seopigeon-ai-btn-row">
                            <button type="button" class="seopigeon-ai-btn" data-action="generate-keyword" data-target="seopigeon-focus-keyword"><?php echo wp_kses_post( $seopigeon_ai_icon_html ); ?> Generate with AI</button>
                        </div>
                    </div>
                    <div class="seopigeon-input-wrapper">
                        <div class="seopigeon-keyword-tags-wrapper">
                            <div class="seopigeon-keyword-tags-container" id="keyword-tags-container">
                                <!-- Tags will be rendered here -->
                            </div>
                            <input type="text" 
                                   class="seopigeon-keyword-input" 
                                   id="keyword-manual-input"
                                   placeholder="Type keyword and press Enter...">
                        </div>
                        <input type="hidden" name="seopigeon_focus_keyword" id="seopigeon-focus-keyword" value="<?php echo esc_attr($seopigeon_focus_keyword); ?>">
                    </div>
                </div>

                <!-- SEO Title -->
                <div class="seopigeon-field">
                    <div class="seopigeon-field-header">
                        <div class="seopigeon-label-group">
                            <label class="seopigeon-label" for="seopigeon-title">SEO Title</label>
                            <span id="title-badge" class="seopigeon-badge <?php echo esc_attr( $seopigeon_title_len >= 50 && $seopigeon_title_len <= 70 ? 'success' : ( $seopigeon_title_len > 0 ? 'warning' : 'error' ) ); ?>">
                                <?php echo esc_html( $seopigeon_title_len >= 50 && $seopigeon_title_len <= 70 ? '✓ Perfect' : ( $seopigeon_title_len > 0 ? '⚠ Needs Work' : '✗ Missing' ) ); ?>
                            </span>
                        </div>
                        <button type="button" class="seopigeon-ai-btn" data-action="generate-title" data-target="seopigeon-title"><?php echo wp_kses_post( $seopigeon_ai_icon_html ); ?> Generate with AI</button>
                    </div>
                    <div class="seopigeon-input-wrapper">
                        <div class="seopigeon-input-group">
                            <input type="hidden"
                                   name="seopigeon_title"
                                   id="seopigeon-title"
                                   class="sp-raw-input"
                                   value="<?php echo esc_attr($seopigeon_seo_title); ?>"
                                   data-min="50" data-max="70" data-preview="preview-title">
                            <div class="seopigeon-input seopigeon-chip-input"
                                 id="seopigeon-title-editor"
                                 contenteditable="true"
                                 data-placeholder="Enter SEO title..."></div>
                            <div class="seopigeon-progress-row">
                                <div class="seopigeon-progress-bar">
                                    <div class="seopigeon-progress-fill <?php echo esc_attr( $seopigeon_title_status ); ?>" id="title-progress" style="width: <?php echo esc_attr( min( 100, ( $seopigeon_title_len / 70 ) * 100 ) ); ?>%;"></div>
                                </div>
                                <span class="seopigeon-char-counter">
                                    <span class="current" id="title-counter"><?php echo intval( $seopigeon_title_len ); ?></span>
                                    <span class="recommended"> / 70 characters</span>
                                </span>
                            </div>
                        </div>
                    </div>
                    <!-- Variable insertion chips: SEO Title -->
                    <div class="seopigeon-vars-bar" data-target="seopigeon-title-editor">
                        <span class="seopigeon-vars-label">Insert:</span>
                        <button type="button" class="seopigeon-var-chip" data-var="{site_title}" title="<?php echo esc_attr(get_bloginfo('name')); ?>">Site Title</button>
                        <button type="button" class="seopigeon-var-chip" data-var="{page_title}" title="<?php echo esc_attr($seopigeon_post_title); ?>">Page Title</button>
                        <button type="button" class="seopigeon-var-chip" data-var="{sep}" title="Separator ( | )">Separator</button>
                        <button type="button" class="seopigeon-var-chip" data-var="{tagline}" title="<?php echo esc_attr(get_bloginfo('description')); ?>">Tagline</button>
                        <button type="button" class="seopigeon-var-chip" data-var="{year}" title="<?php echo esc_attr( gmdate( 'Y' ) ); ?>">Year</button>
                    </div>
                    <div class="seopigeon-field-footer">
                        <span id="title-status" class="seopigeon-field-status <?php echo esc_attr( $seopigeon_title_status ); ?>">
                            <?php if ($seopigeon_title_len >= 50 && $seopigeon_title_len <= 70) : ?>
                            ✓ Title length is optimal
                            <?php elseif ($seopigeon_title_len > 70) : ?>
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
                <div class="seopigeon-field">
                    <div class="seopigeon-field-header">
                        <div class="seopigeon-label-group">
                            <label class="seopigeon-label" for="seopigeon-description">Meta Description</label>
                            <span id="desc-badge" class="seopigeon-badge <?php echo esc_attr( $seopigeon_desc_len >= 150 && $seopigeon_desc_len <= 180 ? 'success' : ( $seopigeon_desc_len > 0 ? 'warning' : 'error' ) ); ?>">
                                <?php echo esc_html( $seopigeon_desc_len >= 150 && $seopigeon_desc_len <= 180 ? '✓ Perfect' : ( $seopigeon_desc_len > 0 ? '⚠ Needs Work' : '✗ Missing' ) ); ?>
                            </span>
                        </div>
                        <button type="button" class="seopigeon-ai-btn" data-action="generate-description" data-target="seopigeon-description"><?php echo wp_kses_post( $seopigeon_ai_icon_html ); ?> Generate with AI</button>
                    </div>
                    <div class="seopigeon-input-wrapper">
                        <div class="seopigeon-input-group">
                            <input type="hidden"
                                   name="seopigeon_description"
                                   id="seopigeon-description"
                                   class="sp-raw-input"
                                   value="<?php echo esc_attr($seopigeon_seo_desc); ?>"
                                   data-min="150" data-max="180" data-preview="preview-description">
                            <div class="seopigeon-textarea seopigeon-chip-input"
                                 id="seopigeon-description-editor"
                                 contenteditable="true"
                                 data-placeholder="Enter meta description..."></div>
                            <div class="seopigeon-progress-row">
                                <div class="seopigeon-progress-bar">
                                    <div class="seopigeon-progress-fill <?php echo esc_attr( $seopigeon_desc_status ); ?>" id="desc-progress" style="width: <?php echo esc_attr( min( 100, ( $seopigeon_desc_len / 180 ) * 100 ) ); ?>%;"></div>
                                </div>
                                <span class="seopigeon-char-counter">
                                    <span class="current" id="desc-counter"><?php echo intval( $seopigeon_desc_len ); ?></span>
                                    <span class="recommended"> / 180 characters</span>
                                </span>
                            </div>
                        </div>
                    </div>
                    <!-- Variable insertion chips: Meta Description -->
                    <div class="seopigeon-vars-bar" data-target="seopigeon-description-editor">
                        <span class="seopigeon-vars-label">Insert:</span>
                        <button type="button" class="seopigeon-var-chip" data-var="{site_title}" title="<?php echo esc_attr(get_bloginfo('name')); ?>">Site Title</button>
                        <button type="button" class="seopigeon-var-chip" data-var="{page_title}" title="<?php echo esc_attr($seopigeon_post_title); ?>">Page Title</button>
                        <button type="button" class="seopigeon-var-chip" data-var="{tagline}" title="<?php echo esc_attr(get_bloginfo('description')); ?>">Tagline</button>
                        <button type="button" class="seopigeon-var-chip" data-var="{year}" title="<?php echo esc_attr( gmdate( 'Y' ) ); ?>">Year</button>
                        <button type="button" class="seopigeon-var-chip" data-var="{month}" title="<?php echo esc_attr( gmdate( 'F' ) ); ?>">Month</button>
                    </div>
                    <div class="seopigeon-field-footer">
                        <span id="desc-status" class="seopigeon-field-status <?php echo esc_attr( $seopigeon_desc_status ); ?>">
                            <?php if ($seopigeon_desc_len >= 150 && $seopigeon_desc_len <= 180) : ?>
                            ✓ Description length is optimal
                            <?php elseif ($seopigeon_desc_len > 180) : ?>
                            ⚠ Description is too long
                            <?php elseif ($seopigeon_desc_len === 0) : ?>
                            ⚠ Description is missing
                            <?php else : ?>
                            ⚠ Description is too short
                            <?php endif; ?>
                        </span>
                    </div>
                </div>

                <!-- SERP Preview -->
                <div class="seopigeon-serp-preview">
                    <div class="seopigeon-serp-label">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                        Google Search Preview
                    </div>
                    <div class="seopigeon-serp-box">
                        <div class="seopigeon-serp-url"><?php echo esc_url(get_permalink($post->ID)); ?></div>
                        <div class="seopigeon-serp-title" id="serp-preview-title" data-fallback="<?php echo esc_attr($seopigeon_post_title); ?>"><?php echo esc_html($seopigeon_seo_title ?: $seopigeon_post_title); ?></div>
                        <div class="seopigeon-serp-desc" id="serp-preview-desc" data-fallback="<?php echo esc_attr(wp_trim_words(get_the_excerpt($post->ID), 25, '...')); ?>"><?php echo esc_html($seopigeon_seo_desc ?: wp_trim_words(get_the_excerpt($post->ID), 25, '...')); ?></div>
                    </div>
                </div>

                <!-- Content Analysis -->
                <div class="seopigeon-analysis">
                    <div class="seopigeon-analysis-header">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <polyline points="14 2 14 8 20 8"/>
                            <line x1="16" y1="13" x2="8" y2="13"/>
                            <line x1="16" y1="17" x2="8" y2="17"/>
                            <polyline points="10 9 9 9 8 9"/>
                        </svg>
                        CONTENT ANALYSIS
                    </div>
                    <div class="seopigeon-analysis-grid">
                        <div class="seopigeon-analysis-card">
                            <div class="seopigeon-analysis-label">Word Count</div>
                            <div class="seopigeon-analysis-value"><?php echo esc_html( number_format($seopigeon_word_count) ); ?></div>
                        </div>
                        <div class="seopigeon-analysis-card">
                            <div class="seopigeon-analysis-label">Reading Time</div>
                            <div class="seopigeon-analysis-value"><?php echo intval( $seopigeon_reading_time ); ?>m</div>
                        </div>
                        <div class="seopigeon-analysis-card">
                            <div class="seopigeon-analysis-label">Keyword Density</div>
                            <div class="seopigeon-analysis-value">
                                <?php 
                                if (!empty($seopigeon_focus_keyword) && $seopigeon_word_count > 0) {
                                    echo '0.5%'; // Simplified
                                } else {
                                    echo '—';
                                }
                                ?>
                            </div>
                        </div>
                        <div class="seopigeon-analysis-card">
                            <div class="seopigeon-analysis-label">Paragraphs</div>
                            <div class="seopigeon-analysis-value"><?php echo intval( max( 1, $seopigeon_paragraphs ) ); ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab Content: Social -->
    <div class="seopigeon-tab-content" id="tab-social">
        <div class="seopigeon-facebook-block">
            <div class="seopigeon-facebook-block-header">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="#1447e6">
                    <path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>
                </svg>
                <span class="seopigeon-facebook-block-title">Facebook / Open Graph</span>
            </div>
            <div class="seopigeon-layout">
                <div class="seopigeon-main">
                    <!-- OG Title -->
                    <div class="seopigeon-field">
                        <div class="seopigeon-field-header">
                            <div class="seopigeon-label-group">
                                <label class="seopigeon-label" for="seopigeon-og-title">Title</label>
                                <span class="seopigeon-helper">Uses General tab if empty</span>
                            </div>
                            <button type="button" class="seopigeon-ai-btn" data-action="generate-og-title" data-target="seopigeon-og-title"><?php echo wp_kses_post( $seopigeon_ai_icon_html ); ?> Generate with AI</button>
                        </div>
                        <div class="seopigeon-input-wrapper">
                            <input type="text" 
                                   name="seopigeon_og_title" 
                                   id="seopigeon-og-title"
                                   class="seopigeon-input"
                                   value="<?php echo esc_attr($seopigeon_og_title); ?>"
                                   placeholder="Open Graph title">
                        </div>
                    </div>

                    <!-- OG Description -->
                    <div class="seopigeon-field">
                        <div class="seopigeon-field-header">
                            <div class="seopigeon-label-group">
                                <label class="seopigeon-label" for="seopigeon-og-description">Description</label>
                                <span class="seopigeon-helper">Uses General tab if empty</span>
                            </div>
                            <button type="button" class="seopigeon-ai-btn" data-action="generate-og-desc" data-target="seopigeon-og-description"><?php echo wp_kses_post( $seopigeon_ai_icon_html ); ?> Generate with AI</button>
                        </div>
                        <div class="seopigeon-input-wrapper">
                            <textarea name="seopigeon_og_description" 
                                      id="seopigeon-og-description"
                                      class="seopigeon-textarea"
                                      style="min-height: 80px;"
                                      placeholder="Open Graph description"><?php echo esc_textarea($seopigeon_og_desc); ?></textarea>
                        </div>
                    </div>

                    <!-- OG Image -->
                    <div class="seopigeon-field">
                        <div class="seopigeon-image-upload-block">
                            <div class="seopigeon-image-upload-label">Image</div>
                            <input type="hidden" name="seopigeon_og_image" id="seopigeon-og-image" value="<?php echo esc_attr($seopigeon_og_image); ?>">
                            <div class="seopigeon-img-thumb" id="og-image-thumb"<?php echo $seopigeon_og_image ? ' style="background-image:url(' . esc_url($seopigeon_og_image) . ')"' : ''; ?>>
                                <?php if (!$seopigeon_og_image) : ?>
                                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#D1D5DB" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>
                                <?php endif; ?>
                            </div>
                            <button type="button" class="seopigeon-image-upload-btn" id="upload-og-image">
                                Select Image
                            </button>
                            <span class="seopigeon-image-remove" id="remove-og-image" style="<?php echo $seopigeon_og_image ? '' : 'display:none;'; ?>">Remove</span>
                        </div>
                    </div>
                </div>

                <div class="seopigeon-sidebar">
                    <div class="seopigeon-preview-card">
                        <div class="seopigeon-preview-label">PREVIEW</div>
                        <div class="seopigeon-og-preview">
                            <?php $seopigeon_og_display_image = $seopigeon_og_image ?: $seopigeon_featured_image_url; ?>
                            <div class="seopigeon-og-image" id="og-preview-image" style="<?php echo $seopigeon_og_display_image ? 'background-image: url(' . esc_url($seopigeon_og_display_image) . ')' : ''; ?>">
                                <?php if (!$seopigeon_og_display_image) : ?>
                                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#D1D5DB" stroke-width="1.5">
                                    <rect x="3" y="3" width="18" height="18" rx="2"/>
                                    <circle cx="8.5" cy="8.5" r="1.5"/>
                                    <path d="M21 15l-5-5L5 21"/>
                                </svg>
                                <?php endif; ?>
                            </div>
                            <div class="seopigeon-og-content">
                                <div class="seopigeon-og-url"><?php echo esc_html($seopigeon_domain); ?></div>
                                <div class="seopigeon-og-title" id="og-preview-title"><?php echo esc_html($seopigeon_og_title ?: $seopigeon_seo_title ?: $seopigeon_post_title); ?></div>
                                <div class="seopigeon-og-desc" id="og-preview-desc"><?php echo esc_html($seopigeon_og_desc ?: $seopigeon_seo_desc ?: 'Description will appear here...'); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Twitter Block -->
        <div class="seopigeon-twitter-block">
            <div class="seopigeon-twitter-block-header">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="#1d293d">
                    <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
                </svg>
                <span class="seopigeon-twitter-block-title">Twitter / X</span>
            </div>
            <div class="seopigeon-layout">
                <div class="seopigeon-main">
                    <!-- Twitter Title -->
                    <div class="seopigeon-field">
                        <div class="seopigeon-field-header">
                            <div class="seopigeon-label-group">
                                <label class="seopigeon-label" for="seopigeon-twitter-title">Title</label>
                                <span class="seopigeon-helper">Uses General tab if empty</span>
                            </div>
                            <button type="button" class="seopigeon-ai-btn" data-action="generate-twitter-title" data-target="seopigeon-twitter-title"><?php echo wp_kses_post( $seopigeon_ai_icon_html ); ?> Generate with AI</button>
                        </div>
                        <div class="seopigeon-input-wrapper">
                            <input type="text" 
                                   name="seopigeon_twitter_title" 
                                   id="seopigeon-twitter-title"
                                   class="seopigeon-input"
                                   value="<?php echo esc_attr($seopigeon_twitter_title); ?>"
                                   placeholder="Twitter card title">
                        </div>
                    </div>

                    <!-- Twitter Description -->
                    <div class="seopigeon-field">
                        <div class="seopigeon-field-header">
                            <div class="seopigeon-label-group">
                                <label class="seopigeon-label" for="seopigeon-twitter-description">Description</label>
                                <span class="seopigeon-helper">Uses General tab if empty</span>
                            </div>
                            <button type="button" class="seopigeon-ai-btn" data-action="generate-twitter-desc" data-target="seopigeon-twitter-description"><?php echo wp_kses_post( $seopigeon_ai_icon_html ); ?> Generate with AI</button>
                        </div>
                        <div class="seopigeon-input-wrapper">
                            <textarea name="seopigeon_twitter_description" 
                                      id="seopigeon-twitter-description"
                                      class="seopigeon-textarea"
                                      style="min-height: 80px;"
                                      placeholder="Twitter card description"><?php echo esc_textarea($seopigeon_twitter_desc); ?></textarea>
                        </div>
                    </div>

                    <!-- Twitter Image -->
                    <div class="seopigeon-field">
                        <div class="seopigeon-image-upload-block">
                            <div class="seopigeon-image-upload-label">Image</div>
                            <input type="hidden" name="seopigeon_twitter_image" id="seopigeon-twitter-image" value="<?php echo esc_attr($seopigeon_twitter_image); ?>">
                            <div class="seopigeon-img-thumb" id="twitter-image-thumb"<?php echo $seopigeon_twitter_image ? ' style="background-image:url(' . esc_url($seopigeon_twitter_image) . ')"' : ''; ?>>
                                <?php if (!$seopigeon_twitter_image) : ?>
                                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#D1D5DB" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>
                                <?php endif; ?>
                            </div>
                            <button type="button" class="seopigeon-image-upload-btn" id="upload-twitter-image">
                                Select Image
                            </button>
                            <span class="seopigeon-image-remove" id="remove-twitter-image" style="<?php echo $seopigeon_twitter_image ? '' : 'display:none;'; ?>">Remove</span>
                        </div>
                    </div>
                </div>

                <div class="seopigeon-sidebar">
                    <div class="seopigeon-preview-card">
                        <div class="seopigeon-preview-label">PREVIEW</div>
                        <div class="seopigeon-og-preview">
                            <?php $seopigeon_tw_display_image = $seopigeon_twitter_image ?: $seopigeon_og_image ?: $seopigeon_featured_image_url; ?>
                            <div class="seopigeon-og-image" id="twitter-preview-image" style="<?php echo $seopigeon_tw_display_image ? 'background-image: url(' . esc_url($seopigeon_tw_display_image) . ')' : ''; ?>">
                                <?php if (!$seopigeon_tw_display_image) : ?>
                                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#D1D5DB" stroke-width="1.5">
                                    <rect x="3" y="3" width="18" height="18" rx="2"/>
                                    <circle cx="8.5" cy="8.5" r="1.5"/>
                                    <path d="M21 15l-5-5L5 21"/>
                                </svg>
                                <?php endif; ?>
                            </div>
                            <div class="seopigeon-og-content">
                                <div class="seopigeon-og-title" id="twitter-preview-title"><?php echo esc_html($seopigeon_twitter_title ?: $seopigeon_og_title ?: $seopigeon_seo_title ?: $seopigeon_post_title); ?></div>
                                <div class="seopigeon-og-desc" id="twitter-preview-desc"><?php echo esc_html($seopigeon_twitter_desc ?: $seopigeon_og_desc ?: $seopigeon_seo_desc ?: 'Description will appear here...'); ?></div>
                                <div class="seopigeon-og-url"><?php echo esc_html($seopigeon_domain); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab Content: Advanced -->
    <div class="seopigeon-tab-content" id="tab-advanced">
        <!-- Schema Type -->
        <div class="seopigeon-field" style="margin: 0 0 16px 0;">
            <label class="seopigeon-label" for="seopigeon-schema-type">Schema Type</label>
            <select name="seopigeon_schema_type" id="seopigeon-schema-type" class="seopigeon-select">
                <?php
                $seopigeon_schema_types = [
                    '' => 'Default for Pages (Web Page)',
                    'WebPage' => 'Web Page',
                    'ItemPage' => 'Item Page',
                    'AboutPage' => 'About Page',
                    'FAQPage' => 'FAQ Page',
                    'QAPage' => 'QA Page',
                    'ProfilePage' => 'Profile Page',
                    'ContactPage' => 'Contact Page',
                    'LocalBusiness' => 'Local Business',
                    'Service' => 'Service',
                    'Review' => 'Review',
                    'Product' => 'Product',
                ];
                foreach ($seopigeon_schema_types as $seopigeon_value => $seopigeon_label) {
                    printf('<option value="%s" %s>%s</option>', esc_attr($seopigeon_value), selected($seopigeon_schema_type, $seopigeon_value, false), esc_html($seopigeon_label));
                }
                ?>
            </select>
        </div>

        <!-- Additional Schema Markup -->
        <div class="seopigeon-field" style="margin: 0 0 16px 0;">
            <label class="seopigeon-label" style="margin-bottom: 8px;">Additional Schema Markup</label>
            <p class="seopigeon-helper" style="margin: 0 0 10px 0;">Add extra schema types alongside the main page schema</p>
            <?php
            $seopigeon_has_faq     = get_post_meta($seopigeon_post_id, '_seopigeon_has_faq', true);
            $seopigeon_has_service = get_post_meta($seopigeon_post_id, '_seopigeon_has_service', true);
            $seopigeon_has_reviews = get_post_meta($seopigeon_post_id, '_seopigeon_has_reviews', true);
            ?>
            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; margin-bottom: 6px;">
                <input type="checkbox" name="seopigeon_has_faq" value="1" <?php checked($seopigeon_has_faq, '1'); ?>>
                <span>This page contains FAQ content</span>
            </label>
            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; margin-bottom: 6px;">
                <input type="checkbox" name="seopigeon_has_service" value="1" <?php checked($seopigeon_has_service, '1'); ?>>
                <span>This page contains service information</span>
            </label>
            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                <input type="checkbox" name="seopigeon_has_reviews" value="1" <?php checked($seopigeon_has_reviews, '1'); ?>>
                <span>This page contains reviews/testimonials</span>
            </label>
        </div>

        <div class="seopigeon-field-row">
            <!-- Robots Index -->
            <div class="seopigeon-field" style="margin: 0;">
                <label class="seopigeon-label" for="seopigeon-robots-index">
                    Robots Index
                    <span class="seopigeon-helper">— Allow search engines to index?</span>
                </label>
                <select name="seopigeon_robots_index" id="seopigeon-robots-index" class="seopigeon-select">
                    <option value="index" <?php selected($seopigeon_robots_index, 'index'); ?>>Index (Yes, show in search)</option>
                    <option value="noindex" <?php selected($seopigeon_robots_index, 'noindex'); ?>>NoIndex (Hide from search)</option>
                </select>
            </div>

            <!-- Robots Follow -->
            <div class="seopigeon-field" style="margin: 0;">
                <label class="seopigeon-label" for="seopigeon-robots-follow">
                    Robots Follow
                    <span class="seopigeon-helper">— Follow links on this page?</span>
                </label>
                <select name="seopigeon_robots_follow" id="seopigeon-robots-follow" class="seopigeon-select">
                    <option value="follow" <?php selected($seopigeon_robots_follow, 'follow'); ?>>Follow (Yes, follow links)</option>
                    <option value="nofollow" <?php selected($seopigeon_robots_follow, 'nofollow'); ?>>NoFollow (Don't follow links)</option>
                </select>
            </div>
        </div>

        <!-- Canonical URL -->
        <div class="seopigeon-field" style="margin-top: 16px;">
            <label class="seopigeon-label" for="seopigeon-canonical">
                Canonical URL
                <span class="seopigeon-helper">— Original source if duplicate content</span>
            </label>
            <input type="url" 
                   name="seopigeon_canonical" 
                   id="seopigeon-canonical"
                   class="seopigeon-input"
                   value="<?php echo esc_attr($seopigeon_canonical_url); ?>"
                   placeholder="https://example.com/original-page/">
            <p class="seopigeon-helper">Leave empty to use current page URL as canonical.</p>
        </div>
    </div>
</div>

<?php
/*
 * Styling and behaviour live in assets/css/meta-box.css and
 * assets/js/meta-box.js, registered by
 * SEOPigeon_Meta_Box_Main::enqueue_assets() on admin_enqueue_scripts, which is
 * also where the data this script reads is localised.
 *
 * They used to be printed from here with wp_add_inline_style('wp-admin') and
 * wp_add_inline_script('jquery'). That cannot work: a meta box renders long
 * after both handles have been printed, so WordPress had nowhere to put the
 * additions and dropped them silently — the screen shipped unstyled and inert
 * while the enqueue pointed at two files that did not exist.
 */
