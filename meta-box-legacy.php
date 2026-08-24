<?php
/**
 * SEO Meta Box - Pixel Perfect Implementation based on Figma specs
 * 
 * Figma Design Structure:
 * 1. Header: "Pigeon SEO" + SEO Score (progress bar + "Needs Improvement 33%")
 * 2. Tabs: General (active) | Social | Advanced — with icons
 * 3. Google Preview Card (shadow): GOOGLE PREVIEW label, blue title, green URL, gray description
 * 4. Focus Keyword: red border if empty, full width, error message
 * 5. SEO Title: label + "Perfect" badge, AI button, progress bar, character counter, check icon
 * 6. Meta Description: similar to title, textarea instead of input
 * 7. Content Analysis: 4 cards (Word Count, Reading Ease, Keyword Density, Paragraphs)
 * 
 * Colors:
 * - Green: #00C853 (Perfect, progress bar)
 * - Red: #FF1744 (errors, warning)
 * - Purple: #7B61FF (AI buttons)
 * - Blue: #2962FF (Google title)
 * - Green URL: #188038
 * 
 * Spacing:
 * - Padding: 24px
 * - Border radius: 12px
 * - Gap: 16px
 */

if (!defined('ABSPATH')) exit;

// ============================================
// ADD META BOX TO POST TYPES
// ============================================

add_action('add_meta_boxes', 'seopigeon_register_meta_box');
function seopigeon_register_meta_box() {
    $post_types = apply_filters('seopigeon_meta_box_post_types', ['post', 'page', 'product']);
    
    foreach ($post_types as $post_type) {
        add_meta_box(
            'seopigeon_meta_box',
            __('Pigeon SEO', 'pigeon-seo'),
            'seopigeon_render_meta_box',
            $post_type,
            'normal',
            'high'
        );
    }
}

// ============================================
// RENDER META BOX (Pixel Perfect from Figma)
// ============================================

function seopigeon_render_meta_box($post) {
    wp_nonce_field('seopigeon_meta_box_nonce', 'seopigeon_nonce');

    // Get existing values
    $seo_title = get_post_meta($post->ID, '_seopigeon_title', true);
    $seo_desc = get_post_meta($post->ID, '_seopigeon_description', true);
    $focus_keyword = get_post_meta($post->ID, '_seopigeon_focus_keyword', true);
    $og_title = get_post_meta($post->ID, '_seopigeon_og_title', true);
    $og_desc = get_post_meta($post->ID, '_seopigeon_og_description', true);
    $og_image = get_post_meta($post->ID, '_seopigeon_og_image', true);
    $twitter_title = get_post_meta($post->ID, '_seopigeon_twitter_title', true);
    $twitter_desc = get_post_meta($post->ID, '_seopigeon_twitter_description', true);
    $twitter_image = get_post_meta($post->ID, '_seopigeon_twitter_image', true);
    $robots_index = get_post_meta($post->ID, '_seopigeon_robots_index', true);
    $robots_follow = get_post_meta($post->ID, '_seopigeon_robots_follow', true);
    $canonical_url = get_post_meta($post->ID, '_seopigeon_canonical', true);
    $schema_type = get_post_meta($post->ID, '_seopigeon_schema_type', true) ?: 'WebPage';

    // Defaults
    if (empty($robots_index)) $robots_index = 'index';
    if (empty($robots_follow)) $robots_follow = 'follow';

    // Effective values for Social progress bars (use General fallback when Social is empty)
    $og_title_display = $og_title ?: $seo_title;
    $og_desc_display = $og_desc ?: $seo_desc;
    $twitter_title_display = $twitter_title ?: $og_title ?: $seo_title;
    $twitter_desc_display = $twitter_desc ?: $og_desc ?: $seo_desc;

    // Calculate SEO Score based on actual field values (no fallback - empty title = lower score)
    $seo_analysis = seopigeon_analyze_seo($post->ID, $seo_title, $seo_desc, $focus_keyword);
    $seo_score = $seo_analysis['score'];
    $seo_status = $seo_analysis['status'];
    $seo_status_text = $seo_analysis['status_text'];

    // Post data for preview
    $post_title = $post->post_title;
    $post_url = get_permalink($post->ID);
    $site_name = get_bloginfo('name');
    $domain = wp_parse_url(home_url(), PHP_URL_HOST);
    $featured_image_url = has_post_thumbnail($post->ID) ? get_the_post_thumbnail_url($post->ID, 'medium') : '';

    // Content analysis
    $content = $post->post_content;
    $word_count = str_word_count(wp_strip_all_tags($content));
    // Paragraphs: handle Block Editor (<!-- wp:paragraph -->) and Classic Editor (</p>)
    $p_tags = substr_count($content, '</p>');
    $block_paras = preg_match_all('/<!-- wp:paragraph -->/i', $content, $m) ? count($m[0]) : 0;
    $paragraphs = max($p_tags, $block_paras);
    if ($paragraphs === 0 && $word_count > 0) {
        $paragraphs = max(1, substr_count($content, "\n\n") + 1);
    }
    $reading_time = max(1, ceil($word_count / 200));
    ?>

    <?php
    // ============================================
    // INLINE STYLES via WP enqueue API
    // ============================================
    ob_start();
    ?>
/* SEO Meta Box Styles - Converted from GitHub */
.seopigeon-meta-box {
  background: #FFF;
  border-radius: 16px;
  padding: 24px;
  max-width: 672px;
  margin: 0 auto;
  box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.08), 0 8px 32px 0 rgba(0, 0, 0, 0.06);
}

.seopigeon-meta-box .header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 20px;
}

.seopigeon-meta-box .header-left {
  display: flex;
  align-items: center;
  gap: 12px;
}

.seopigeon-meta-box .logo {
  width: 32px;
  height: 32px;
  background: linear-gradient(135deg, #6366F1, #7C3AED);
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
}

/* Tabs - Figma design */
.seopigeon-meta-box .tabs {
  display: flex;
  background: #f8fafc;
  border-radius: 14px;
  padding: 4px;
  gap: 4px;
  margin-bottom: 20px;
}

.seopigeon-meta-box .tab {
  flex: 1;
  padding: 10px 16px;
  border: none;
  background: transparent;
  border-radius: 10px;
  cursor: pointer;
  font-size: 14px;
  font-weight: 500;
  line-height: 20px;
  color: #62748e;
  letter-spacing: -0.15px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  transition: all 0.2s ease;
}

.seopigeon-meta-box .tab:hover {
  color: #0f172b;
}

.seopigeon-meta-box .tab.active {
  background: #fff;
  color: #0f172b;
  box-shadow: 0px 1px 3px 0px rgba(0, 0, 0, 0.1), 0px 1px 2px 0px rgba(0, 0, 0, 0.1);
}

.seopigeon-meta-box .tab svg {
  width: 14px;
  height: 14px;
  flex-shrink: 0;
}

.seopigeon-meta-box .content {
  background: white;
  border-radius: 12px;
  padding: 0;
}

.seopigeon-meta-box .content.tab-content {
  display: none;
}

.seopigeon-meta-box .content.tab-content.active {
  display: block;
}

.seopigeon-meta-box .field {
  margin-bottom: 16px;
}

.seopigeon-meta-box .field label {
  display: block;
  font-size: 13px;
  font-weight: 500;
  color: #374151;
  margin-bottom: 6px;
}

.seopigeon-meta-box .field input,
.seopigeon-meta-box .field textarea {
  width: 100%;
  padding: 10px 12px;
  border: 1px solid #E5E7EB;
  border-radius: 8px;
  font-size: 14px;
  box-sizing: border-box;
}

.seopigeon-meta-box .field input:focus,
.seopigeon-meta-box .field textarea:focus {
  outline: none;
  border-color: #7C3AED;
}

.seopigeon-meta-box .ai-btn {
  background: #7C3AED;
  color: white;
  border: none;
  padding: 8px 16px;
  border-radius: 6px;
  cursor: pointer;
  font-size: 13px;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  white-space: nowrap;
}

.seopigeon-meta-box .ai-btn:hover {
  background: #6D28D9;
}

.seopigeon-meta-box .field-row {
  display: flex;
  gap: 12px;
  align-items: flex-start;
}

.seopigeon-meta-box .field-row .field {
  flex: 1;
}

.seopigeon-meta-box .field-row .ai-btn {
  margin-top: 24px;
}

.seopigeon-meta-box .score-display {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 14px;
  font-weight: 600;
  color: #374151;
}

.seopigeon-meta-box .preview-card {
  background: white;
  border-radius: 8px;
  padding: 16px;
  margin-top: 16px;
  border: 1px solid #E5E7EB;
}

.seopigeon-meta-box .preview-title {
  color: #1D4ED8;
  font-size: 16px;
  text-decoration: none;
  display: block;
  margin-bottom: 4px;
}

.seopigeon-meta-box .preview-url {
  color: #15803D;
  font-size: 12px;
  margin-bottom: 4px;
}

.seopigeon-meta-box .preview-desc {
  color: #6B7280;
  font-size: 13px;
  line-height: 1.5;
}

/* Legacy styles for compatibility */
        /* ===== Container ===== */
        .seopigeon-meta-box {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #FFF;
            border-radius: 16px;
            padding: 16px;
            box-sizing: border-box;
            color: #1D2327;
            max-width: 600px;
            margin: 0 auto;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.08), 0 8px 32px 0 rgba(0, 0, 0, 0.06);
        }
        
        /* ===== Header: Pigeon SEO + Score ===== */
        .seopigeon-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 16px;
            border-bottom: 1px solid #E5E7EB;
        }
        
        .seopigeon-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .seopigeon-logo {
            width: 32px;
            height: 32px;
            background: linear-gradient(135deg, #7B61FF 0%, #5A4DB0 100%);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 14px;
        }
        
        .seopigeon-title {
            font-size: 18px;
            font-weight: 600;
            color: #1D2327;
            margin: 0;
        }
        
        /* SEO Score */
        .seopigeon-score {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .seopigeon-score-info {
            text-align: right;
        }
        
        .seopigeon-score-text {
            font-size: 13px;
            font-weight: 500;
            color: #6B7280;
            display: block;
        }
        
        .seopigeon-score-percent {
            font-size: 14px;
            font-weight: 600;
            color: #1D2327;
        }
        
        .seopigeon-score-bar {
            width: 80px;
            height: 6px;
            background: #E5E7EB;
            border-radius: 3px;
            overflow: hidden;
            margin-top: 4px;
        }
        
        .seopigeon-score-progress {
            height: 100%;
            background: #00C853;
            border-radius: 3px;
            transition: width 0.3s ease;
        }
        
        .seopigeon-score-progress.warning {
            background: #F59E0B;
        }
        
        .seopigeon-score-progress.danger {
            background: #FF1744;
        }
        
        /* ===== Tabs: General | Social | Advanced ===== */
        .seopigeon-tabs {
            display: flex;
            gap: 4px;
            margin-bottom: 24px;
            border-bottom: 1px solid #E5E7EB;
        }
        
        .seopigeon-tab {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            font-size: 14px;
            font-weight: 500;
            color: #6B7280;
            background: transparent;
            border: none;
            border-bottom: 2px solid transparent;
            cursor: pointer;
            transition: all 0.2s ease;
            margin-bottom: -1px;
        }
        
        .seopigeon-tab:hover {
            color: #374151;
            background: #F9FAFB;
        }
        
        .seopigeon-tab.active {
            color: #7B61FF;
            border-bottom-color: #7B61FF;
            background: transparent;
        }
        
        .seopigeon-tab svg {
            width: 16px;
            height: 16px;
        }
        
        /* Tab Content */
        .seopigeon-tab-content {
            display: none;
        }
        
        .seopigeon-tab-content.active {
            display: block;
            animation: fadeIn 0.2s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(4px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* ===== Layout: One Column ===== */
        .seopigeon-layout {
            display: flex;
            flex-direction: column;
            gap: 24px;
        }
        
        .seopigeon-main {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        
        .seopigeon-sidebar {
            width: 100%;
        }
        
        /* ===== Field Groups ===== */
        .seopigeon-field {
            border-radius: 12px;
            padding: 16px;
            border: 1px solid #E5E7EB;
        }
        
        .seopigeon-field.error {
            border-color: #FF1744;
        }
        
        .seopigeon-field-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }
        .seopigeon-field-header .seopigeon-ai-btn {
            flex-shrink: 0;
        }
        
        .seopigeon-label-group {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .seopigeon-label {
            font-size: 14px;
            font-weight: 400;
            color: #314158;
        }
        
        .seopigeon-field.error .seopigeon-label {
            color: #FF1744;
        }
        
        /* Focus Keyword field - button above input, right-aligned */
        .seopigeon-focus-keyword-field {
            display: flex;
            flex-direction: column;
            gap: 12px;
            padding: 16px;
            border-radius: 14px;
            border: 1.111px solid #ffc9c9;
            background: rgba(254, 242, 242, 0.5);
        }
        
        .seopigeon-focus-keyword-field.set {
            border-color: #c7d2fe;
            background: rgba(238, 242, 255, 0.5);
        }
        
        .seopigeon-focus-keyword-field-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        
        .seopigeon-focus-keyword-field .seopigeon-focus-keyword-label {
            flex-shrink: 0;
            font-size: 14px;
            font-weight: 400;
            color: #e7000b;
            letter-spacing: -0.15px;
        }
        
        .seopigeon-focus-keyword-field.set .seopigeon-focus-keyword-label {
            color: #4f46e5;
        }
        
        .seopigeon-focus-keyword-field .seopigeon-ai-btn-row {
            margin-bottom: 0;
            flex-shrink: 0;
        }
        
        .seopigeon-focus-keyword-field .seopigeon-input {
            width: 100%;
            border-color: #ffc9c9 !important;
            border-radius: 10px !important;
        }
        
        .seopigeon-focus-keyword-field.set .seopigeon-input {
            border-color: #c7d2fe !important;
        }
        
        /* Focus keyword error message - Figma design */
        .seopigeon-focus-keyword-error {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 8px;
            font-size: 12px;
            font-weight: 400;
            color: #fb2c36;
        }
        
        .seopigeon-focus-keyword-error svg {
            width: 14px;
            height: 14px;
            flex-shrink: 0;
            color: #fb2c36;
        }
        
        .seopigeon-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 20px;
        }
        
        .seopigeon-badge.success {
            background: #d0fae5;
            color: #007a55;
        }
        
        .seopigeon-badge.warning {
            background: #FEF3C7;
            color: #F59E0B;
        }
        
        .seopigeon-badge.error {
            background: #FFE5E8;
            color: #FF1744;
        }
        
        /* ===== AI Button Row (above input) ===== */
        .seopigeon-ai-btn-row {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 12px;
        }
        
        /* ===== Input Wrapper ===== */
        .seopigeon-input-wrapper {
            display: flex;
            flex-direction: column;
            gap: 0;
        }
        
        .seopigeon-input-group {
            flex: 1;
            position: relative;
        }
        
        .seopigeon-input {
            width: 100%;
            min-height: 42px;
            padding: 10px 16px !important;
            font-size: 14px;
            line-height: 1 !important;
            letter-spacing: -0.15px;
            color: #314158;
            background: #FFF !important;
            border: 1.111px solid #E2E8F0 !important;
            border-radius: 14px !important;
            box-sizing: border-box;
            transition: all 0.2s ease;
        }
        
        .seopigeon-field.error .seopigeon-input,
        .seopigeon-field.error .seopigeon-textarea,
        .seopigeon-input.seopigeon-input-error,
        .seopigeon-textarea.seopigeon-input-error {
            border-color: #FF1744 !important;
        }
        
        .seopigeon-input::placeholder {
            color: #90a1b9 !important;
        }
        
        .seopigeon-input:hover {
            border-color: #cbd5e1 !important;
        }
        
        .seopigeon-input:focus {
            outline: none !important;
            border-color: #615fff !important;
            box-shadow: 0 0 0 3px rgba(97, 95, 255, 0.15) !important;
        }
        
        .seopigeon-field.error .seopigeon-input:focus,
        .seopigeon-field.error .seopigeon-textarea:focus,
        .seopigeon-input.seopigeon-input-error:focus,
        .seopigeon-textarea.seopigeon-input-error:focus {
            border-color: #FF1744 !important;
            box-shadow: 0 0 0 3px rgba(255, 23, 68, 0.1) !important;
        }
        
        .seopigeon-textarea {
            width: 100%;
            min-height: 100px;
            padding: 10px 16px !important;
            font-size: 14px;
            line-height: 1 !important;
            letter-spacing: -0.15px;
            color: #314158;
            background: #FFF !important;
            border: 1.111px solid #E2E8F0 !important;
            border-radius: 14px !important;
            box-sizing: border-box;
            resize: vertical;
            transition: all 0.2s ease;
            font-family: inherit;
        }
        
        .seopigeon-textarea::placeholder {
            color: #90a1b9 !important;
        }
        
        .seopigeon-textarea:hover {
            border-color: #cbd5e1 !important;
        }
        
        .seopigeon-textarea:focus {
            outline: none !important;
            border-color: #615fff !important;
            box-shadow: 0 0 0 3px rgba(97, 95, 255, 0.15) !important;
        }
        
        /* Progress bar row: bar + char counter side by side */
        .seopigeon-progress-row {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 8px;
        }
        
        .seopigeon-progress-bar {
            flex: 1;
            max-width: 200px;
            height: 6px;
            background: #f1f5f9;
            border-radius: 9999px;
            overflow: hidden;
        }
        
        .seopigeon-progress-fill {
            height: 100%;
            background: #00bc7d;
            border-radius: 9999px;
            transition: width 0.3s ease, background 0.3s ease;
        }
        
        .seopigeon-progress-fill.warning {
            background: #F59E0B;
        }
        
        .seopigeon-progress-fill.error {
            background: #FF1744;
        }
        
        /* Field Footer with status */
        .seopigeon-field-footer {
            display: flex;
            justify-content: flex-start;
            align-items: center;
            margin-top: 8px;
            width: 100%;
        }
        
        .seopigeon-char-counter {
            font-size: 12px;
            color: #90a1b9;
            font-weight: 400;
        }
        
        .seopigeon-char-counter .current {
            color: #314158;
            font-weight: 500;
        }
        
        .seopigeon-char-counter .recommended {
            color: #90a1b9;
        }
        
        .seopigeon-field-status {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            color: #00bc7d;
            font-weight: 400;
            margin-right: auto;
        }
        
        .seopigeon-field-status.error {
            color: #FF1744;
        }
        
        .seopigeon-field-status svg {
            width: 14px;
            height: 14px;
        }
        
        /* Error message */
        .seopigeon-error-message {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 8px;
            font-size: 12px;
            color: #FF1744;
            font-weight: 500;
        }
        
        .seopigeon-error-message svg {
            width: 14px;
            height: 14px;
            flex-shrink: 0;
        }
        
        /* ===== AI Generate Button (Figma design) ===== */
        .seopigeon-ai-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 6px 12px;
            font-size: 12px;
            font-weight: 500;
            color: #fff;
            background: linear-gradient(90deg, #615fff, #9810fa);
            border: none;
            border-radius: 10px;
            box-shadow: 0px 1px 3px 0px rgba(0,0,0,0.1), 0px 1px 2px 0px rgba(0,0,0,0.1);
            cursor: pointer;
            transition: opacity 0.2s ease, box-shadow 0.2s ease;
            white-space: nowrap;
            flex-shrink: 0;
        }
        
        .seopigeon-ai-btn:hover {
            opacity: 0.95;
            box-shadow: 0px 2px 6px 0px rgba(0,0,0,0.15), 0px 2px 4px 0px rgba(0,0,0,0.1);
        }
        
        .seopigeon-ai-btn:active {
            opacity: 1;
        }
        
        .seopigeon-ai-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        .seopigeon-ai-btn.spinning .sparkle {
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        
        /* ===== Google Preview Card ===== */
        .seopigeon-preview-card {
            background: #FFFFFF;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
            border: 1px solid #E5E7EB;
        }
        
        /* Google Preview block - Figma design (node 19-47) */
        .seopigeon-sidebar .seopigeon-preview-card {
            border-radius: 14px;
            border: 1.111px solid #E2E8F0;
            background: rgba(248, 250, 252, 0.50);
            box-shadow: none;
            padding: 16px;
        }
        
        .seopigeon-sidebar .seopigeon-preview-card .seopigeon-preview-label {
            font-size: 12px;
            font-weight: 400;
            color: #90a1b9;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            margin-bottom: 12px;
        }
        
        .seopigeon-sidebar .seopigeon-preview-card .seopigeon-google-preview {
            font-family: Inter, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        .seopigeon-google-preview-inner {
            display: flex;
            gap: 16px;
            align-items: flex-start;
        }
        .seopigeon-google-preview-text {
            flex: 1;
            min-width: 0;
        }
        .seopigeon-google-preview-image-wrap {
            flex-shrink: 0;
            width: 150px;
            height: 120px;
            border-radius: 8px;
            overflow: hidden;
            background: #f1f5f9;
        }
        .seopigeon-google-preview-image-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .seopigeon-sidebar .seopigeon-preview-card .seopigeon-preview-title {
            font-size: 18px;
            font-weight: 500;
            line-height: 24.75px;
            letter-spacing: -0.44px;
            color: #1a0dab;
            margin-bottom: 8px;
        }
        
        .seopigeon-sidebar .seopigeon-preview-card .seopigeon-preview-url {
            font-size: 14px;
            color: #007a55;
            letter-spacing: -0.15px;
            line-height: 20px;
            margin-bottom: 8px;
        }
        
        .seopigeon-sidebar .seopigeon-preview-card .seopigeon-preview-description {
            font-size: 14px;
            color: #45556c;
            line-height: 22.75px;
            letter-spacing: -0.15px;
        }
        
        /* SEO Score - Figma design (above tabs) */
        .seopigeon-seo-score {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
        }
        
        .seopigeon-seo-score-label {
            font-size: 14px;
            font-weight: 400;
            color: #62748e;
            letter-spacing: -0.15px;
            flex-shrink: 0;
        }
        
        .seopigeon-seo-score-bar-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
            flex: 1;
            min-width: 0;
        }
        
        .seopigeon-seo-score-track {
            flex: 1;
            max-width: 96px;
            height: 8px;
            background: #f1f5f9;
            border-radius: 9999px;
            overflow: hidden;
        }
        
        .seopigeon-seo-score-fill {
            height: 100%;
            border-radius: 9999px;
            transition: width 0.3s ease;
        }
        
        .seopigeon-seo-score-fill.good {
            background: linear-gradient(90deg, #10b981, #059669);
        }
        
        .seopigeon-seo-score-fill.medium {
            background: linear-gradient(90deg, #f59e0b, #d97706);
        }
        
        .seopigeon-seo-score-fill.poor {
            background: linear-gradient(90deg, #ff6467, #ff8904);
        }
        
        .seopigeon-seo-score-badge {
            padding: 3px 11px;
            font-size: 12px;
            font-weight: 400;
            line-height: 16px;
            border-radius: 9999px;
            border: 1.111px solid #ffe2e2;
            background: #fef2f2;
            color: #e7000b;
            flex-shrink: 0;
        }
        
        .seopigeon-seo-score-badge.good {
            border-color: #d1fae5;
            background: #ecfdf5;
            color: #047857;
        }
        
        .seopigeon-preview-label {
            font-size: 11px;
            font-weight: 600;
            color: #9CA3AF;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .seopigeon-google-preview {
            font-family: arial, sans-serif;
        }
        
        .seopigeon-preview-title {
            font-size: 20px;
            font-weight: 400;
            color: #2962FF;
            line-height: 1.3;
            margin-bottom: 8px;
            cursor: pointer;
            text-decoration: none;
            display: block;
        }
        
        .seopigeon-preview-title:hover {
            text-decoration: underline;
        }
        
        .seopigeon-preview-url {
            font-size: 14px;
            color: #188038;
            line-height: 1.4;
            margin-bottom: 8px;
        }
        
        .seopigeon-preview-description {
            font-size: 14px;
            color: #5F6368;
            line-height: 1.58;
        }
        
        /* ===== Content Analysis Section ===== */
        .seopigeon-analysis {
            margin-top: 24px;
            padding-top: 24px;
            border-top: 1px solid #E5E7EB;
        }
        
        .seopigeon-analysis-header {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 16px;
            font-size: 14px;
            font-weight: 600;
            color: #374151;
        }
        
        .seopigeon-analysis-header svg {
            width: 18px;
            height: 18px;
            color: #7B61FF;
        }
        
        .seopigeon-analysis-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
        }
        
        /* Content Analysis cards - Figma design */
        .seopigeon-analysis-card {
            background: #f8fafc;
            border-radius: 14px;
            padding: 14px;
            text-align: left;
        }
        
        .seopigeon-analysis-label {
            font-size: 12px;
            font-weight: 400;
            color: #90a1b9;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            margin-bottom: 8px;
        }
        
        .seopigeon-analysis-value {
            font-size: 20px;
            font-weight: 400;
            line-height: 28px;
            letter-spacing: -0.45px;
            color: #1d293d;
        }
        
        .seopigeon-analysis-empty {
            grid-column: 1 / -1;
            text-align: center;
            padding: 32px;
            color: #9CA3AF;
            font-size: 14px;
        }
        
        /* ===== Social Tab Styles (Facebook / Open Graph - Figma) ===== */
        .seopigeon-facebook-block {
            background: rgba(239, 246, 255, 0.3);
            border: 1.111px solid #bedbff;
            border-radius: 14px;
            padding: 17px;
            margin-bottom: 24px;
        }
        .seopigeon-facebook-block-header {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 12px;
        }
        .seopigeon-facebook-block-header svg {
            flex-shrink: 0;
        }
        .seopigeon-facebook-block-title {
            font-size: 14px;
            font-weight: 400;
            color: #1447e6;
            letter-spacing: -0.15px;
        }
        .seopigeon-facebook-block .seopigeon-preview-label {
            color: #51a2ff;
            font-size: 12px;
            letter-spacing: 0.6px;
        }
        .seopigeon-twitter-block {
            background: rgba(248, 250, 252, 0.3);
            border: 1.111px solid #e2e8f0;
            border-radius: 14px;
            padding: 17px;
            margin-bottom: 24px;
        }
        .seopigeon-twitter-block-header {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 12px;
        }
        .seopigeon-twitter-block-title {
            font-size: 14px;
            font-weight: 400;
            color: #1d293d;
            letter-spacing: -0.15px;
        }
        .seopigeon-twitter-block .seopigeon-preview-label {
            color: #90a1b9;
            font-size: 12px;
            letter-spacing: 0.6px;
        }
        .seopigeon-og-preview {
            background: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 8px;
            overflow: hidden;
        }
        
        .seopigeon-og-image {
            width: 100%;
            height: 200px;
            background: #F3F4F6;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #9CA3AF;
            font-size: 14px;
            background-size: cover;
            background-position: center;
        }
        
        .seopigeon-og-content {
            padding: 16px;
            background: #F3F4F6;
        }
        
        .seopigeon-og-url {
            font-size: 12px;
            color: #6B7280;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin-bottom: 4px;
        }
        
        .seopigeon-og-title {
            font-size: 16px;
            font-weight: 600;
            color: #1D2327;
            line-height: 1.4;
            margin-bottom: 4px;
        }
        
        .seopigeon-og-desc {
            font-size: 14px;
            color: #6B7280;
            line-height: 1.4;
        }
        
        /* ===== Advanced Tab Styles ===== */
        .seopigeon-select {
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
        
        .seopigeon-select:hover {
            border-color: #9CA3AF;
        }
        
        .seopigeon-select:focus {
            outline: none;
            border-color: #7B61FF;
            box-shadow: 0 0 0 3px rgba(123, 97, 255, 0.1);
        }
        
        .seopigeon-helper {
            font-size: 12px;
            color: #6B7280;
            margin-top: 6px;
            line-height: 1.4;
        }
        
        .seopigeon-field-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
        }
        
        @media (max-width: 600px) {
            .seopigeon-field-row {
                grid-template-columns: 1fr;
            }
        }
        
        /* ===== Image Upload (Figma 86-1284) ===== */
        .seopigeon-image-upload-block {
            margin-top: 8px;
        }
        .seopigeon-image-upload-label {
            font-size: 12px;
            font-weight: 500;
            color: #62748e;
            line-height: 16px;
            margin-bottom: 4px;
        }
        .seopigeon-image-upload-btn {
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
            letter-spacing: -0.15px;
            transition: all 0.2s ease;
        }
        .seopigeon-image-upload-btn:hover {
            background: #f8fbff;
            border-color: #5aa3ff;
        }
        .seopigeon-image-upload-btn .seopigeon-image-icon {
            width: 16px;
            height: 16px;
            flex-shrink: 0;
        }
        .seopigeon-image-remove {
            display: inline-block;
            margin-top: 8px;
            font-size: 12px;
            color: #6B7280;
            cursor: pointer;
            text-decoration: underline;
        }
        .seopigeon-image-remove:hover {
            color: #374151;
        }
    <?php
    wp_add_inline_style('wp-admin', ob_get_clean());
    ?>

    <!-- ============================================ -->
    <!-- META BOX HTML STRUCTURE -->
    <!-- ============================================ -->
    <div class="seopigeon-meta-box" id="seopigeon-meta-box" data-post-id="<?php echo esc_attr($post->ID); ?>" data-featured-image="<?php echo esc_attr($featured_image_url); ?>">

        <!-- Header: Pigeon SEO + Score -->
        <div class="header">
            <div class="header-left">
                <img src="<?php echo esc_url(plugin_dir_url(__FILE__) . 'assets/logo-light.svg'); ?>" alt="Pigeon SEO" style="height: 32px;" />

            </div>
        </div>

        <!-- SEO Score - Figma design (above tabs) -->
        <div class="seopigeon-seo-score" id="seopigeon-seo-score">
            <span class="seopigeon-seo-score-label">SEO Score</span>
            <div class="seopigeon-seo-score-bar-wrap">
                <div class="seopigeon-seo-score-track">
                    <div class="seopigeon-seo-score-fill <?php echo $seo_score >= 80 ? 'good' : ($seo_score >= 50 ? 'medium' : 'poor'); ?>" id="seo-score-fill" style="width: <?php echo esc_attr($seo_score); ?>%;"></div>
                </div>
                <span class="seopigeon-seo-score-badge <?php echo $seo_score >= 80 ? 'good' : 'poor'; ?>" id="seo-score-badge">
                    <?php echo esc_html($seo_status_text); ?> (<?php echo esc_html($seo_score); ?>%)
                </span>
            </div>
        </div>

        <!-- Tabs Navigation -->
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
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
                </svg>
                Advanced
            </button>
        </div>

        <!-- Tab Content: General -->
        <div class="content tab-content active" id="tab-general">
            <div class="seopigeon-layout">
                <div class="seopigeon-sidebar">
                    <!-- Google Preview Card -->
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
                                    <a href="<?php echo esc_url($post_url); ?>" class="seopigeon-preview-title" id="preview-title">
                                        <?php echo esc_html($seo_title ?: $post_title); ?>
                                    </a>
                                    <div class="seopigeon-preview-url">
                                        <?php echo esc_html($domain); ?> › <?php echo esc_html(trim(str_replace(home_url(), '', $post_url), '/')); ?>
                                    </div>
                                    <div class="seopigeon-preview-description" id="preview-description">
                                        <?php echo esc_html($seo_desc ?: 'Enter a meta description to see how it will appear in search results...'); ?>
                                    </div>
                                </div>
                                <?php if ($featured_image_url) : ?>
                                <div class="seopigeon-google-preview-image-wrap" id="google-preview-image-wrap">
                                    <img src="<?php echo esc_url($featured_image_url); ?>" alt="" id="google-preview-image">
                                </div>
                                <?php else : ?>
                                <div class="seopigeon-google-preview-image-wrap" id="google-preview-image-wrap" style="display:none;">
                                    <img src="" alt="" id="google-preview-image">
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="seopigeon-main">
                    <!-- Focus Keyword (Figma design - above SEO Title) -->
                    <div class="seopigeon-focus-keyword-field <?php echo !empty($focus_keyword) ? 'set' : ''; ?>" id="focus-keyword-field">
                        <div class="seopigeon-focus-keyword-field-header">
                            <span class="seopigeon-focus-keyword-label">Focus Keyword</span>
                            <div class="seopigeon-ai-btn-row">
                                <button type="button" class="seopigeon-ai-btn seopigeon-ai-btn-figma" data-action="generate-keyword" data-target="seopigeon-focus-keyword">
                                    <img src="<?php echo esc_url(SEOPIGEON_PLUGIN_URL . 'assets/seopigeon-ai-icon.svg'); ?>" alt="" class="seopigeon-ai-icon" width="12" height="12">
                                    Generate with AI
                                </button>
                            </div>
                        </div>
                        <div class="seopigeon-input-wrapper">
                            <div class="seopigeon-input-group">
                                <input type="text" 
                                       name="seopigeon_focus_keyword" 
                                       id="seopigeon-focus-keyword"
                                       class="seopigeon-input"
                                       value="<?php echo esc_attr($focus_keyword); ?>"
                                       placeholder="Enter your main keyword phrase">
                            </div>
                        </div>
                    </div>
                    <div id="focus-keyword-helper" class="seopigeon-focus-keyword-error" style="<?php echo !empty($focus_keyword) ? 'display: none;' : ''; ?>">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
                            <circle cx="12" cy="12" r="10"/>
                            <path d="M15 9l-6 6M9 9l6 6"/>
                        </svg>
                        <span>Focus keyword not set</span>
                    </div>
                    
                    <!-- SEO Title -->
                    <div class="seopigeon-field">
                        <div class="seopigeon-field-header">
                            <div class="seopigeon-label-group">
                                <label class="seopigeon-label" for="seopigeon-title">SEO Title</label>
                                <?php 
                                $title_len = strlen($seo_title);
                                $title_status = $title_len >= 50 && $title_len <= 60 ? 'success' : ($title_len > 60 ? 'error' : 'warning');
                                ?>
                                <span id="title-badge" class="seopigeon-badge <?php echo $title_len >= 50 && $title_len <= 60 ? 'success' : ($title_len > 0 ? 'warning' : 'error'); ?>">
                                    <?php echo $title_len >= 50 && $title_len <= 60 ? '✓ Perfect' : ($title_len > 0 ? '⚠ Needs Work' : '✗ Missing'); ?>
                                </span>
                            </div>
                            <button type="button" class="seopigeon-ai-btn seopigeon-ai-btn-figma" data-action="generate-title" data-target="seopigeon-title">
                                <img src="<?php echo esc_url(SEOPIGEON_PLUGIN_URL . 'assets/seopigeon-ai-icon.svg'); ?>" alt="" class="seopigeon-ai-icon" width="12" height="12">
                                Generate with AI
                            </button>
                        </div>
                        <div class="seopigeon-input-wrapper">
                            <div class="seopigeon-input-group">
                                <input type="text" 
                                       name="seopigeon_title" 
                                       id="seopigeon-title"
                                       class="seopigeon-input"
                                       value="<?php echo esc_attr($seo_title); ?>"
                                       placeholder="Enter SEO title..."
                                       data-min="50"
                                       data-max="60"
                                       data-preview="preview-title">
                                <div class="seopigeon-progress-row">
                                    <div class="seopigeon-progress-bar">
                                        <div class="seopigeon-progress-fill <?php echo esc_attr( $title_status ); ?>" id="title-progress" style="width: <?php echo (float) min(100, ($title_len / 60) * 100); ?>%;"></div>
                                    </div>
                                    <span class="seopigeon-char-counter">
                                        <span class="current" id="title-counter"><?php echo (int) $title_len; ?></span>
                                        <span class="recommended"> / 60 characters (recommended)</span>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="seopigeon-field-footer">
                            <span id="title-status" class="seopigeon-field-status <?php echo esc_attr( $title_status ); ?>">
                                <?php if ($title_len >= 50 && $title_len <= 60) : ?>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                                    <polyline points="22 4 12 14.01 9 11.01"/>
                                </svg>
                                Title length is optimal
                                <?php elseif ($title_len > 60) : ?>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="10"/>
                                    <line x1="12" y1="8" x2="12" y2="12"/>
                                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                                </svg>
                                Title is too long
                                <?php elseif ($title_len === 0) : ?>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="10"/>
                                    <line x1="12" y1="8" x2="12" y2="12"/>
                                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                                </svg>
                                Title is missing
                                <?php else : ?>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="10"/>
                                    <line x1="12" y1="8" x2="12" y2="12"/>
                                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                                </svg>
                                Title is too short
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                    
                    <!-- Meta Description -->
                    <div class="seopigeon-field">
                        <div class="seopigeon-field-header">
                            <div class="seopigeon-label-group">
                                <label class="seopigeon-label" for="seopigeon-description">Meta Description</label>
                                <?php 
                                $desc_len = strlen($seo_desc);
                                $desc_status = $desc_len >= 120 && $desc_len <= 160 ? 'success' : ($desc_len > 160 ? 'error' : 'warning');
                                ?>
                                <span id="desc-badge" class="seopigeon-badge <?php echo $desc_len >= 120 && $desc_len <= 160 ? 'success' : ($desc_len > 0 ? 'warning' : 'error'); ?>">
                                    <?php echo $desc_len >= 120 && $desc_len <= 160 ? '✓ Perfect' : ($desc_len > 0 ? '⚠ Needs Work' : '✗ Missing'); ?>
                                </span>
                            </div>
                            <button type="button" class="seopigeon-ai-btn seopigeon-ai-btn-figma" data-action="generate-description" data-target="seopigeon-description">
                                <img src="<?php echo esc_url(SEOPIGEON_PLUGIN_URL . 'assets/seopigeon-ai-icon.svg'); ?>" alt="" class="seopigeon-ai-icon" width="12" height="12">
                                Generate with AI
                            </button>
                        </div>
                        <div class="seopigeon-input-wrapper">
                            <div class="seopigeon-input-group">
                                <textarea name="seopigeon_description" 
                                          id="seopigeon-description"
                                          class="seopigeon-textarea"
                                          placeholder="Enter meta description..."
                                          data-min="120"
                                          data-max="160"
                                          data-preview="preview-description"><?php echo esc_textarea($seo_desc); ?></textarea>
                                <div class="seopigeon-progress-row">
                                    <div class="seopigeon-progress-bar">
                                        <div class="seopigeon-progress-fill <?php echo esc_attr( $desc_status ); ?>" id="desc-progress" style="width: <?php echo (float) min(100, ($desc_len / 160) * 100); ?>%;"></div>
                                    </div>
                                    <span class="seopigeon-char-counter">
                                        <span class="current" id="desc-counter"><?php echo (int) $desc_len; ?></span>
                                        <span class="recommended"> / 160 characters</span>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="seopigeon-field-footer">
                            <span id="desc-status" class="seopigeon-field-status <?php echo esc_attr( $desc_status ); ?>">
                                <?php if ($desc_len >= 120 && $desc_len <= 160) : ?>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                                    <polyline points="22 4 12 14.01 9 11.01"/>
                                </svg>
                                Description length is optimal
                                <?php elseif ($desc_len > 160) : ?>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="10"/>
                                    <line x1="12" y1="8" x2="12" y2="12"/>
                                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                                </svg>
                                Description is too long
                                <?php elseif ($desc_len === 0) : ?>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="10"/>
                                    <line x1="12" y1="8" x2="12" y2="12"/>
                                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                                </svg>
                                Description is missing
                                <?php else : ?>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="10"/>
                                    <line x1="12" y1="8" x2="12" y2="12"/>
                                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                                </svg>
                                Description is too short
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                    
                    <!-- Content Analysis -->
                    <div class="seopigeon-analysis">
                        <div class="seopigeon-analysis-header">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                <polyline points="14 2 14 8 20 8"/>
                                <line x1="16" y1="13" x2="8" y2="13"/>
                                <line x1="16" y1="17" x2="8" y2="17"/>
                                <polyline points="10 9 9 9 8 9"/>
                            </svg>
                            CONTENT ANALYSIS
                        </div>
                        <div class="seopigeon-analysis-grid" id="seopigeon-analysis-grid">
                            <div id="analysis-cards-wrap" style="display: <?php echo $word_count > 0 ? 'contents' : 'none'; ?>">
                                <div class="seopigeon-analysis-card">
                                    <div class="seopigeon-analysis-label">Word Count</div>
                                    <div class="seopigeon-analysis-value" id="analysis-word-count"><?php echo esc_html( number_format($word_count) ); ?></div>
                                </div>
                                <div class="seopigeon-analysis-card">
                                    <div class="seopigeon-analysis-label">Reading Time</div>
                                    <div class="seopigeon-analysis-value" id="analysis-reading-time"><?php echo (int) $reading_time; ?>m</div>
                                </div>
                                <div class="seopigeon-analysis-card">
                                    <div class="seopigeon-analysis-label">Keyword Density</div>
                                    <div class="seopigeon-analysis-value" id="analysis-keyword-density">
                                        <?php 
                                        if (!empty($focus_keyword) && $word_count > 0) {
                                            $keyword_count = substr_count(strtolower(wp_strip_all_tags($content)), strtolower($focus_keyword));
                                            $density = round(($keyword_count / $word_count) * 100, 1);
                                            echo esc_html( $density ) . '%';
                                        } else {
                                            echo '&#8212;';
                                        }
                                        ?>
                                    </div>
                                </div>
                                <div class="seopigeon-analysis-card">
                                    <div class="seopigeon-analysis-label">Paragraphs</div>
                                    <div class="seopigeon-analysis-value" id="analysis-paragraphs"><?php echo (int) max(1, $paragraphs); ?></div>
                                </div>
                            </div>
                            <div class="seopigeon-analysis-empty" id="analysis-empty" style="display: <?php echo $word_count > 0 ? 'none' : 'block'; ?>">
                                Enter content to see readability analysis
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
                            <button type="button" class="seopigeon-ai-btn seopigeon-ai-btn-figma" data-action="generate-og-title" data-target="seopigeon-og-title">
                                <img src="<?php echo esc_url(SEOPIGEON_PLUGIN_URL . 'assets/seopigeon-ai-icon.svg'); ?>" alt="" class="seopigeon-ai-icon" width="12" height="12">
                                Generate with AI
                            </button>
                        </div>
                        <div class="seopigeon-input-wrapper">
                            <div class="seopigeon-input-group">
                                <input type="text" 
                                       name="seopigeon_og_title" 
                                       id="seopigeon-og-title"
                                       class="seopigeon-input"
                                       value="<?php echo esc_attr($og_title); ?>"
                                       placeholder="Open Graph title"
                                       data-preview="og-preview-title"
                                       data-min="50"
                                       data-max="60">
                            </div>
                        </div>
                        <div class="seopigeon-progress-row">
                            <div class="seopigeon-progress-bar">
                                <div class="seopigeon-progress-fill <?php echo esc_attr( (strlen($og_title_display) >= 50 && strlen($og_title_display) <= 60) ? 'success' : (strlen($og_title_display) > 0 ? 'warning' : 'error') ); ?>" id="og-title-progress" style="width: <?php echo (float) min(100, (strlen($og_title_display) / 60) * 100); ?>%;"></div>
                            </div>
                            <span class="seopigeon-char-counter">
                                <span class="current" id="og-title-counter"><?php echo (int) strlen($og_title_display); ?></span>
                                <span class="recommended"> / 60 characters</span>
                            </span>
                        </div>
                    </div>
                    
                    <!-- OG Description -->
                    <div class="seopigeon-field">
                        <div class="seopigeon-field-header">
                            <div class="seopigeon-label-group">
                                <label class="seopigeon-label" for="seopigeon-og-description">Description</label>
                                <span class="seopigeon-helper">Uses General tab if empty</span>
                            </div>
                            <button type="button" class="seopigeon-ai-btn seopigeon-ai-btn-figma" data-action="generate-og-desc" data-target="seopigeon-og-description">
                                <img src="<?php echo esc_url(SEOPIGEON_PLUGIN_URL . 'assets/seopigeon-ai-icon.svg'); ?>" alt="" class="seopigeon-ai-icon" width="12" height="12">
                                Generate with AI
                            </button>
                        </div>
                        <div class="seopigeon-input-wrapper">
                            <div class="seopigeon-input-group">
                                <textarea name="seopigeon_og_description" 
                                          id="seopigeon-og-description"
                                          class="seopigeon-textarea"
                                          style="min-height: 80px;"
                                          placeholder="Open Graph description"
                                          data-preview="og-preview-desc"
                                          data-min="120"
                                          data-max="155"><?php echo esc_textarea($og_desc); ?></textarea>
                            </div>
                        </div>
                        <div class="seopigeon-progress-row">
                            <div class="seopigeon-progress-bar">
                                <div class="seopigeon-progress-fill <?php echo esc_attr( (strlen($og_desc_display) >= 120 && strlen($og_desc_display) <= 155) ? 'success' : (strlen($og_desc_display) > 0 ? 'warning' : 'error') ); ?>" id="og-desc-progress" style="width: <?php echo (float) min(100, (strlen($og_desc_display) / 155) * 100); ?>%;"></div>
                            </div>
                            <span class="seopigeon-char-counter">
                                <span class="current" id="og-desc-counter"><?php echo (int) strlen($og_desc_display); ?></span>
                                <span class="recommended"> / 155 characters</span>
                            </span>
                        </div>
                    </div>
                    
                    <!-- OG Image (Figma 86-1284) -->
                    <div class="seopigeon-field">
                        <div class="seopigeon-image-upload-block">
                            <div class="seopigeon-image-upload-label">Image</div>
                            <input type="hidden" name="seopigeon_og_image" id="seopigeon-og-image" value="<?php echo esc_attr($og_image); ?>">
                            <button type="button" class="seopigeon-image-upload-btn" id="upload-og-image">
                                <svg class="seopigeon-image-icon" viewBox="0 0 24 24" fill="none" stroke="#155dfc" stroke-width="1.5">
                                    <rect x="3" y="3" width="18" height="18" rx="2"/>
                                    <circle cx="8.5" cy="8.5" r="1.5"/>
                                    <path d="M21 15l-5-5L5 21"/>
                                </svg>
                                Select Image
                            </button>
                            <span class="seopigeon-image-remove" id="remove-og-image" style="<?php echo $og_image ? '' : 'display:none;'; ?>">Remove</span>
                        </div>
                    </div>
                    
                </div>
                
                <div class="seopigeon-sidebar">
                    <!-- Social Preview -->
                    <div class="seopigeon-preview-card">
                        <div class="seopigeon-preview-label">
                            PREVIEW
                        </div>
                        <div class="seopigeon-og-preview">
                            <?php $og_display_image = $og_image ?: $featured_image_url; ?>
                            <div class="seopigeon-og-image" id="og-preview-image" style="<?php echo $og_display_image ? 'background-image: url(' . esc_url($og_display_image) . ')' : ''; ?>">
                                <?php if (!$og_display_image) : ?>
                                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#D1D5DB" stroke-width="1.5">
                                    <rect x="3" y="3" width="18" height="18" rx="2"/>
                                    <circle cx="8.5" cy="8.5" r="1.5"/>
                                    <path d="M21 15l-5-5L5 21"/>
                                </svg>
                                <?php endif; ?>
                            </div>
                            <div class="seopigeon-og-content">
                                <div class="seopigeon-og-url"><?php echo esc_html($domain); ?></div>
                                <div class="seopigeon-og-title" id="og-preview-title">
                                    <?php echo esc_html($og_title ?: $seo_title ?: $post_title); ?>
                                </div>
                                <div class="seopigeon-og-desc" id="og-preview-desc">
                                    <?php echo esc_html($og_desc ?: $seo_desc ?: 'Description will appear here when you add one...'); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            </div>
            
            <!-- Twitter / X Block -->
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
                            <button type="button" class="seopigeon-ai-btn seopigeon-ai-btn-figma" data-action="generate-twitter-title" data-target="seopigeon-twitter-title">
                                <img src="<?php echo esc_url(SEOPIGEON_PLUGIN_URL . 'assets/seopigeon-ai-icon.svg'); ?>" alt="" class="seopigeon-ai-icon" width="12" height="12">
                                Generate with AI
                            </button>
                        </div>
                        <div class="seopigeon-input-wrapper">
                            <div class="seopigeon-input-group">
                                <input type="text" 
                                       name="seopigeon_twitter_title" 
                                       id="seopigeon-twitter-title"
                                       class="seopigeon-input"
                                       value="<?php echo esc_attr($twitter_title); ?>"
                                       placeholder="Twitter card title"
                                       data-preview="twitter-preview-title"
                                       data-min="50"
                                       data-max="70">
                            </div>
                        </div>
                        <div class="seopigeon-progress-row">
                            <div class="seopigeon-progress-bar">
                                <div class="seopigeon-progress-fill <?php echo esc_attr( (strlen($twitter_title_display) >= 50 && strlen($twitter_title_display) <= 70) ? 'success' : (strlen($twitter_title_display) > 0 ? 'warning' : 'error') ); ?>" id="twitter-title-progress" style="width: <?php echo (float) min(100, (strlen($twitter_title_display) / 70) * 100); ?>%;"></div>
                            </div>
                            <span class="seopigeon-char-counter">
                                <span class="current" id="twitter-title-counter"><?php echo (int) strlen($twitter_title_display); ?></span>
                                <span class="recommended"> / 70 characters</span>
                            </span>
                        </div>
                    </div>
                    
                    <!-- Twitter Description -->
                    <div class="seopigeon-field">
                        <div class="seopigeon-field-header">
                            <div class="seopigeon-label-group">
                                <label class="seopigeon-label" for="seopigeon-twitter-description">Description</label>
                                <span class="seopigeon-helper">Uses General tab if empty</span>
                            </div>
                            <button type="button" class="seopigeon-ai-btn seopigeon-ai-btn-figma" data-action="generate-twitter-desc" data-target="seopigeon-twitter-description">
                                <img src="<?php echo esc_url(SEOPIGEON_PLUGIN_URL . 'assets/seopigeon-ai-icon.svg'); ?>" alt="" class="seopigeon-ai-icon" width="12" height="12">
                                Generate with AI
                            </button>
                        </div>
                        <div class="seopigeon-input-wrapper">
                            <div class="seopigeon-input-group">
                                <textarea name="seopigeon_twitter_description" 
                                          id="seopigeon-twitter-description"
                                          class="seopigeon-textarea"
                                          style="min-height: 80px;"
                                          placeholder="Twitter card description"
                                          data-preview="twitter-preview-desc"
                                          data-min="120"
                                          data-max="200"><?php echo esc_textarea($twitter_desc); ?></textarea>
                            </div>
                        </div>
                        <div class="seopigeon-progress-row">
                            <div class="seopigeon-progress-bar">
                                <div class="seopigeon-progress-fill <?php echo esc_attr( (strlen($twitter_desc_display) >= 120 && strlen($twitter_desc_display) <= 200) ? 'success' : (strlen($twitter_desc_display) > 0 ? 'warning' : 'error') ); ?>" id="twitter-desc-progress" style="width: <?php echo (float) min(100, (strlen($twitter_desc_display) / 200) * 100); ?>%;"></div>
                            </div>
                            <span class="seopigeon-char-counter">
                                <span class="current" id="twitter-desc-counter"><?php echo (int) strlen($twitter_desc_display); ?></span>
                                <span class="recommended"> / 200 characters</span>
                            </span>
                        </div>
                    </div>
                    
                    <!-- Twitter Image (Figma 86-1284) -->
                    <div class="seopigeon-field">
                        <div class="seopigeon-image-upload-block">
                            <div class="seopigeon-image-upload-label">Image</div>
                            <input type="hidden" name="seopigeon_twitter_image" id="seopigeon-twitter-image" value="<?php echo esc_attr($twitter_image); ?>">
                            <button type="button" class="seopigeon-image-upload-btn" id="upload-twitter-image">
                                <svg class="seopigeon-image-icon" viewBox="0 0 24 24" fill="none" stroke="#155dfc" stroke-width="1.5">
                                    <rect x="3" y="3" width="18" height="18" rx="2"/>
                                    <circle cx="8.5" cy="8.5" r="1.5"/>
                                    <path d="M21 15l-5-5L5 21"/>
                                </svg>
                                Select Image
                            </button>
                            <span class="seopigeon-image-remove" id="remove-twitter-image" style="<?php echo $twitter_image ? '' : 'display:none;'; ?>">Remove</span>
                        </div>
                    </div>
                    
                </div>
                
                <div class="seopigeon-sidebar">
                    <div class="seopigeon-preview-card">
                        <div class="seopigeon-preview-label">
                            PREVIEW
                        </div>
                        <div class="seopigeon-og-preview">
                            <?php $tw_display_image = $twitter_image ?: $og_image ?: $featured_image_url; ?>
                            <div class="seopigeon-og-image" id="twitter-preview-image" style="<?php echo $tw_display_image ? 'background-image: url(' . esc_url($tw_display_image) . ')' : ''; ?>">
                                <?php if (!$tw_display_image) : ?>
                                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#D1D5DB" stroke-width="1.5">
                                    <rect x="3" y="3" width="18" height="18" rx="2"/>
                                    <circle cx="8.5" cy="8.5" r="1.5"/>
                                    <path d="M21 15l-5-5L5 21"/>
                                </svg>
                                <?php endif; ?>
                            </div>
                            <div class="seopigeon-og-content">
                                <div class="seopigeon-og-title" id="twitter-preview-title">
                                    <?php echo esc_html($twitter_title ?: $og_title ?: $seo_title ?: $post_title); ?>
                                </div>
                                <div class="seopigeon-og-desc" id="twitter-preview-desc">
                                    <?php echo esc_html($twitter_desc ?: $og_desc ?: $seo_desc ?: 'Description will appear here when you add one...'); ?>
                                </div>
                                <div class="seopigeon-og-url"><?php echo esc_html($domain); ?></div>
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
                    $schema_types = [
                        '' => 'Default for Pages (Web Page)',
                        'WebPage' => 'Web Page',
                        'ItemPage' => 'Item Page',
                        'AboutPage' => 'About Page',
                        'FAQPage' => 'FAQ Page',
                        'QAPage' => 'QA Page',
                        'ProfilePage' => 'Profile Page',
                        'ContactPage' => 'Contact Page',
                        'MedicalWebPage' => 'Medical Web Page',
                        'CollectionPage' => 'Collection Page',
                        'CheckoutPage' => 'Checkout Page',
                        'RealEstateListing' => 'Real Estate Listing',
                        'SearchResultsPage' => 'Search Results Page',
                    ];
                    foreach ($schema_types as $value => $label) {
                        printf('<option value="%s" %s>%s</option>', esc_attr($value), selected($schema_type, $value, false), esc_html($label));
                    }
                    ?>
                </select>
            </div>

            <div class="seopigeon-field-row">
                <!-- Robots Index -->
                <div class="seopigeon-field" style="margin: 0;">
                    <label class="seopigeon-label" for="seopigeon-robots-index">
                        Robots Index
                        <span class="seopigeon-helper">— Allow search engines to index this page?</span>
                    </label>
                    <select name="seopigeon_robots_index" id="seopigeon-robots-index" class="seopigeon-select">
                        <option value="index" <?php selected($robots_index, 'index'); ?>>Index (Yes, show in search)</option>
                        <option value="noindex" <?php selected($robots_index, 'noindex'); ?>>NoIndex (Hide from search)</option>
                    </select>
                </div>
                
                <!-- Robots Follow -->
                <div class="seopigeon-field" style="margin: 0;">
                    <label class="seopigeon-label" for="seopigeon-robots-follow">
                        Robots Follow
                        <span class="seopigeon-helper">— Follow links on this page?</span>
                    </label>
                    <select name="seopigeon_robots_follow" id="seopigeon-robots-follow" class="seopigeon-select">
                        <option value="follow" <?php selected($robots_follow, 'follow'); ?>>Follow (Yes, follow links)</option>
                        <option value="nofollow" <?php selected($robots_follow, 'nofollow'); ?>>NoFollow (Don't follow links)</option>
                    </select>
                </div>
            </div>
            
            <!-- Canonical URL -->
            <div class="seopigeon-field" style="margin-top: 16px;">
                <label class="seopigeon-label" for="seopigeon-canonical">
                    Canonical URL
                    <span class="seopigeon-helper">— Original source if this is duplicate content</span>
                </label>
                <input type="url" 
                       name="seopigeon_canonical" 
                       id="seopigeon-canonical"
                       class="seopigeon-input"
                       value="<?php echo esc_attr($canonical_url); ?>"
                       placeholder="https://example.com/original-page/">
                <p class="seopigeon-helper">Leave empty to use the current page URL as canonical.</p>
            </div>
        </div>
    </div>
    
    <?php
    // ============================================
    // JAVASCRIPT via WP enqueue API
    // ============================================
    wp_enqueue_script('jquery');
    $sp_legacy_data = [
        'pluginUrl' => SEOPIGEON_PLUGIN_URL,
        'ajaxUrl'   => admin_url('admin-ajax.php'),
        'nonce'     => wp_create_nonce('seopigeon_ai_nonce'),
        'postTitle' => $post_title,
    ];
    wp_add_inline_script('jquery', 'var spLegacyData = ' . wp_json_encode($sp_legacy_data) . ';');
    ob_start();
    ?>
    (function() {
        'use strict';
        
        // ========================================
        // TAB SWITCHING
        // ========================================
        const metaBox = document.getElementById('seopigeon-meta-box');
        const tabs = metaBox ? metaBox.querySelectorAll('.tabs .tab') : [];
        const contents = metaBox ? metaBox.querySelectorAll('.content.tab-content, .seopigeon-tab-content') : [];
        
        tabs.forEach(tab => {
            tab.addEventListener('click', function() {
                const targetTab = this.dataset.tab;
                const targetContent = document.getElementById('tab-' + targetTab);
                
                if (!targetContent) return;
                
                tabs.forEach(t => t.classList.remove('active'));
                contents.forEach(c => c.classList.remove('active'));
                
                this.classList.add('active');
                targetContent.classList.add('active');
            });
        });
        
        // ========================================
        // TOAST NOTIFICATION
        // ========================================
        function showToast(message, type, purchaseUrl) {
            const existing = document.getElementById('seopigeon-toast');
            if (existing) existing.remove();
            
            const toast = document.createElement('div');
            toast.id = 'seopigeon-toast';
            toast.style.cssText = 'position:fixed;bottom:24px;right:24px;padding:14px 24px;border-radius:8px;box-shadow:0 4px 12px rgba(0,0,0,0.15);display:flex;align-items:center;gap:10px;z-index:100001;animation:seopigeon-toast-in 0.3s ease;background:' + (type === 'error' ? '#dc3232' : '#46b450') + ';color:#fff;font-size:14px;max-width:400px;';
            
            let html = '<span>' + (message || 'Error') + '</span>';
            if (purchaseUrl) {
                html += ' <a href="' + purchaseUrl + '" style="color:#fff;text-decoration:underline;font-weight:600;margin-left:8px;">Purchase Tokens</a>';
            }
            toast.innerHTML = html;
            
            const style = document.createElement('style');
            style.textContent = '@keyframes seopigeon-toast-in{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}';
            document.head.appendChild(style);
            document.body.appendChild(toast);
            
            setTimeout(function() {
                toast.style.opacity = '0';
                toast.style.transition = 'opacity 0.3s';
                setTimeout(function() { toast.remove(); style.remove(); }, 300);
            }, 5000);
        }
        
        // ========================================
        // CHARACTER COUNTERS & PROGRESS BARS
        // ========================================
        function updateFieldStatus(input, counterId, progressId, statusId, min, max, badgeId) {
            const length = input.value.length;
            const counter = document.getElementById(counterId);
            const progress = document.getElementById(progressId);
            const statusEl = document.getElementById(statusId);
            const badgeEl = badgeId ? document.getElementById(badgeId) : null;
            
            if (counter) counter.textContent = length;
            
            const percentage = Math.min(100, (length / max) * 100);
            if (progress) progress.style.width = percentage + '%';
            
            let status = 'warning';
            let statusHtml = '';
            let badgeText = '';
            
            if (length >= min && length <= max) {
                status = 'success';
                statusHtml = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg> ${input.name === 'seopigeon_title' ? 'Title' : 'Description'} length is optimal`;
                badgeText = '✓ Perfect';
            } else if (length > max) {
                status = 'error';
                statusHtml = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg> ${input.name === 'seopigeon_title' ? 'Title' : 'Description'} is too long`;
                badgeText = '⚠ Needs Work';
            } else {
                status = length > 0 ? 'warning' : 'error';
                const fieldLabel = input.name === 'seopigeon_title' ? 'Title' : 'Description';
                statusHtml = length > 0
                    ? `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg> ${fieldLabel} is too short`
                    : `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg> ${fieldLabel} is missing`;
                badgeText = length > 0 ? '⚠ Needs Work' : '✗ Missing';
            }
            
            if (progress) {
                progress.classList.remove('success', 'warning', 'error');
                progress.classList.add(status);
            }
            
            if (statusEl) {
                statusEl.classList.remove('success', 'warning', 'error');
                statusEl.classList.add(status);
                statusEl.innerHTML = statusHtml;
            }
            
            if (badgeEl) {
                badgeEl.classList.remove('success', 'warning', 'error');
                badgeEl.classList.add(status);
                badgeEl.textContent = badgeText;
            }
            
            // Update preview
            const previewId = input.dataset.preview;
            if (previewId) {
                const preview = document.getElementById(previewId);
                if (preview) {
                    preview.textContent = input.value || preview.dataset.default || '...';
                }
            }
        }
        
        // ========================================
        // SEO SCORE (real-time update)
        // ========================================
        function updateSeoScore() {
            const titleInput = document.getElementById('seopigeon-title');
            const descInput = document.getElementById('seopigeon-description');
            const keywordInput = document.getElementById('seopigeon-focus-keyword');
            const fillEl = document.getElementById('seo-score-fill');
            const badgeEl = document.getElementById('seo-score-badge');
            
            if (!titleInput || !descInput || !keywordInput || !fillEl || !badgeEl) return;
            
            // Use actual field value - empty title = lower score
            const title = (titleInput.value || '').trim();
            const desc = descInput.value || '';
            const keyword = (keywordInput.value || '').trim();
            
            let score = 0;
            if (keyword) score += 20;
            const titleLen = title.length;
            if (titleLen >= 50 && titleLen <= 60) score += 30;
            else if (titleLen >= 30 && titleLen < 50) score += 20;
            else if (titleLen > 0) score += 10;
            if (keyword && title.toLowerCase().includes(keyword.toLowerCase())) score += 10;
            const descLen = desc.length;
            if (descLen >= 120 && descLen <= 160) score += 30;
            else if (descLen >= 80 && descLen < 120) score += 20;
            else if (descLen > 0) score += 10;
            if (keyword && desc.toLowerCase().includes(keyword.toLowerCase())) score += 10;
            
            score = Math.min(score, 100);
            
            const statusText = score >= 100 ? 'Perfect' : (score >= 80 ? 'Good' : 'Needs Improvement');
            fillEl.style.width = score + '%';
            fillEl.classList.remove('good', 'medium', 'poor');
            fillEl.classList.add(score >= 80 ? 'good' : (score >= 50 ? 'medium' : 'poor'));
            badgeEl.textContent = statusText + ' (' + score + '%)';
            badgeEl.classList.remove('good', 'poor');
            badgeEl.classList.add(score >= 80 ? 'good' : 'poor');
        }
        
        // SEO Title
        const titleInput = document.getElementById('seopigeon-title');
        if (titleInput) {
            titleInput.addEventListener('input', function() {
                updateFieldStatus(this, 'title-counter', 'title-progress', 'title-status', 50, 60, 'title-badge');
                updateSeoScore();
            });
        }
        
        // Meta Description
        const descInput = document.getElementById('seopigeon-description');
        if (descInput) {
            descInput.addEventListener('input', function() {
                updateFieldStatus(this, 'desc-counter', 'desc-progress', 'desc-status', 120, 160, 'desc-badge');
                updateSeoScore();
            });
        }
        
        // Helper: update Social field progress with General fallback when Social is empty
        function updateSocialProgress(socialInput, counterId, progressId, min, max, fallbackInput, fallbackDefault) {
            const effectiveValue = socialInput.value || (fallbackInput?.value || fallbackDefault || '');
            const length = effectiveValue.length;
            const counter = document.getElementById(counterId);
            const progress = document.getElementById(progressId);
            if (counter) counter.textContent = length;
            const percentage = Math.min(100, (length / max) * 100);
            if (progress) {
                progress.style.width = percentage + '%';
                progress.classList.remove('success', 'warning', 'error');
                progress.classList.add(length >= min && length <= max ? 'success' : (length > max ? 'error' : (length > 0 ? 'warning' : 'error')));
            }
        }
        
        const defaultTitle = spLegacyData.postTitle;
        const defaultDesc = 'Enter a meta description to see how it will appear in search results...';
        
        // OG Title (Facebook) - uses General title when empty
        const ogTitleInput = document.getElementById('seopigeon-og-title');
        if (ogTitleInput) {
            ogTitleInput.addEventListener('input', function() {
                if (this.value) {
                    updateFieldStatus(this, 'og-title-counter', 'og-title-progress', '', 50, 60, '');
                } else if (titleInput) {
                    updateSocialProgress(ogTitleInput, 'og-title-counter', 'og-title-progress', 50, 60, titleInput, defaultTitle);
                }
            });
            if (titleInput) {
                titleInput.addEventListener('input', function() {
                    if (!ogTitleInput.value) updateSocialProgress(ogTitleInput, 'og-title-counter', 'og-title-progress', 50, 60, titleInput, defaultTitle);
                });
            }
        }
        
        // OG Description (Facebook) - uses General desc when empty
        const ogDescInput = document.getElementById('seopigeon-og-description');
        if (ogDescInput) {
            ogDescInput.addEventListener('input', function() {
                if (this.value) {
                    updateFieldStatus(this, 'og-desc-counter', 'og-desc-progress', '', 120, 155, '');
                } else if (descInput) {
                    updateSocialProgress(ogDescInput, 'og-desc-counter', 'og-desc-progress', 120, 155, descInput, defaultDesc);
                }
            });
            if (descInput) {
                descInput.addEventListener('input', function() {
                    if (!ogDescInput.value) updateSocialProgress(ogDescInput, 'og-desc-counter', 'og-desc-progress', 120, 155, descInput, defaultDesc);
                });
            }
        }
        
        // Twitter Title - uses OG then General when empty
        const twitterTitleInput = document.getElementById('seopigeon-twitter-title');
        if (twitterTitleInput) {
            twitterTitleInput.addEventListener('input', function() {
                if (this.value) {
                    updateFieldStatus(this, 'twitter-title-counter', 'twitter-title-progress', '', 50, 70, '');
                } else {
                    const fallback = (ogTitleInput?.value || titleInput?.value || defaultTitle || '');
                    updateSocialProgress(twitterTitleInput, 'twitter-title-counter', 'twitter-title-progress', 50, 70, null, fallback);
                }
            });
            const updateTwitterTitleProgress = function() {
                if (!twitterTitleInput.value) {
                    const fallback = (ogTitleInput?.value || titleInput?.value || defaultTitle || '');
                    updateSocialProgress(twitterTitleInput, 'twitter-title-counter', 'twitter-title-progress', 50, 70, null, fallback);
                }
            };
            if (ogTitleInput) ogTitleInput.addEventListener('input', updateTwitterTitleProgress);
            if (titleInput) titleInput.addEventListener('input', updateTwitterTitleProgress);
        }
        
        // Twitter Description - uses OG then General when empty
        const twitterDescInput = document.getElementById('seopigeon-twitter-description');
        if (twitterDescInput) {
            twitterDescInput.addEventListener('input', function() {
                if (this.value) {
                    updateFieldStatus(this, 'twitter-desc-counter', 'twitter-desc-progress', '', 120, 200, '');
                } else {
                    const fallback = (ogDescInput?.value || descInput?.value || defaultDesc || '');
                    updateSocialProgress(twitterDescInput, 'twitter-desc-counter', 'twitter-desc-progress', 120, 200, null, fallback);
                }
            });
            const updateTwitterDescProgress = function() {
                if (!twitterDescInput.value) {
                    const fallback = (ogDescInput?.value || descInput?.value || defaultDesc || '');
                    updateSocialProgress(twitterDescInput, 'twitter-desc-counter', 'twitter-desc-progress', 120, 200, null, fallback);
                }
            };
            if (ogDescInput) ogDescInput.addEventListener('input', updateTwitterDescProgress);
            if (descInput) descInput.addEventListener('input', updateTwitterDescProgress);
        }
        
        // ========================================
        // REAL-TIME PREVIEW UPDATES
        // ========================================
        const previewTitle = document.getElementById('preview-title');
        const previewDesc = document.getElementById('preview-description');
        const ogPreviewTitle = document.getElementById('og-preview-title');
        const ogPreviewDesc = document.getElementById('og-preview-desc');
        const twitterPreviewTitle = document.getElementById('twitter-preview-title');
        const twitterPreviewDesc = document.getElementById('twitter-preview-desc');
        
        if (titleInput && previewTitle) {
            titleInput.addEventListener('input', function() {
                previewTitle.textContent = this.value || defaultTitle;
                if (ogPreviewTitle && (!ogTitleInput || !ogTitleInput.value)) {
                    ogPreviewTitle.textContent = this.value || defaultTitle;
                }
                if (twitterPreviewTitle && (!twitterTitleInput || !twitterTitleInput.value)) {
                    twitterPreviewTitle.textContent = (ogTitleInput?.value || '') || this.value || defaultTitle;
                }
            });
        }
        
        if (descInput && previewDesc) {
            descInput.addEventListener('input', function() {
                previewDesc.textContent = this.value || defaultDesc;
                if (ogPreviewDesc && (!ogDescInput || !ogDescInput.value)) {
                    ogPreviewDesc.textContent = this.value || defaultDesc;
                }
                if (twitterPreviewDesc && (!twitterDescInput || !twitterDescInput.value)) {
                    twitterPreviewDesc.textContent = (ogDescInput?.value || '') || this.value || defaultDesc;
                }
            });
        }
        
        // OG fields (reuse vars from above)
        if (ogTitleInput && ogPreviewTitle) {
            ogTitleInput.addEventListener('input', function() {
                ogPreviewTitle.textContent = this.value || titleInput?.value || defaultTitle;
            });
        }
        
        if (ogDescInput && ogPreviewDesc) {
            ogDescInput.addEventListener('input', function() {
                ogPreviewDesc.textContent = this.value || descInput?.value || defaultDesc;
            });
        }
        
        if (twitterTitleInput && twitterPreviewTitle) {
            twitterTitleInput.addEventListener('input', function() {
                twitterPreviewTitle.textContent = this.value || ogTitleInput?.value || titleInput?.value || defaultTitle;
            });
        }
        if (twitterDescInput && twitterPreviewDesc) {
            twitterDescInput.addEventListener('input', function() {
                twitterPreviewDesc.textContent = this.value || ogDescInput?.value || descInput?.value || defaultDesc;
            });
        }
        
        // Block Editor: live featured image updates in Google preview
        const googlePreviewImageWrap = document.getElementById('google-preview-image-wrap');
        const googlePreviewImage = document.getElementById('google-preview-image');
        if (googlePreviewImageWrap && googlePreviewImage && typeof wp !== 'undefined' && wp.data && wp.data.select) {
            const select = wp.data.select('core/editor');
            if (select) {
                const updateFeaturedImage = function() {
                    const mediaId = select.getEditedPostAttribute('featured_media');
                    if (mediaId && wp.apiFetch) {
                        wp.apiFetch({ path: '/wp/v2/media/' + mediaId }).then(function(media) {
                            const url = media.source_url || media.media_details?.sizes?.medium?.source_url || '';
                            if (url) {
                                googlePreviewImage.src = url;
                                googlePreviewImageWrap.style.display = '';
                            } else {
                                googlePreviewImage.src = '';
                                googlePreviewImageWrap.style.display = 'none';
                            }
                        }).catch(function() {
                            googlePreviewImage.src = '';
                            googlePreviewImageWrap.style.display = 'none';
                        });
                    } else {
                        googlePreviewImage.src = '';
                        googlePreviewImageWrap.style.display = 'none';
                    }
                };
                updateFeaturedImage();
                wp.data.subscribe(updateFeaturedImage);
            }
        }
        
        // Focus keyword - toggle 'set' class and helper visibility
        const focusKeywordInput = document.getElementById('seopigeon-focus-keyword');
        const focusKeywordField = document.getElementById('focus-keyword-field');
        const focusKeywordHelper = document.getElementById('focus-keyword-helper');
        
        if (focusKeywordInput && focusKeywordField) {
            focusKeywordInput.addEventListener('input', function() {
                if (this.value.trim()) {
                    focusKeywordField.classList.add('set');
                    if (focusKeywordHelper) focusKeywordHelper.style.display = 'none';
                } else {
                    focusKeywordField.classList.remove('set');
                    if (focusKeywordHelper) focusKeywordHelper.style.display = 'flex';
                }
                updateSeoScore();
                updateContentAnalysis();
            });
        }
        
        // ========================================
        // CONTENT ANALYSIS (real-time)
        // ========================================
        function stripHtml(html) {
            if (!html) return '';
            const div = document.createElement('div');
            div.innerHTML = html;
            return div.textContent || div.innerText || '';
        }
        function countWords(text) {
            if (!text || !text.trim()) return 0;
            return text.trim().split(/\s+/).filter(Boolean).length;
        }
        function countParagraphs(html) {
            if (!html || !html.trim()) return 0;
            const pTags = (html.match(/<\/p>/gi) || []).length;
            const blockParas = (html.match(/wp:paragraph/gi) || []).length;
            let count = Math.max(pTags, blockParas);
            if (count === 0) {
                count = Math.max(1, (html.match(/\n\n+/g) || []).length + 1);
            }
            return Math.max(1, count);
        }
        function updateContentAnalysis() {
            let content = '';
            const classicContent = document.getElementById('content');
            if (classicContent && classicContent.tagName === 'TEXTAREA') {
                content = classicContent.value || '';
            } else if (typeof wp !== 'undefined' && wp.data && wp.data.select('core/editor')) {
                try {
                    content = wp.data.select('core/editor').getEditedPostContent() || '';
                } catch (e) { content = ''; }
            }
            const plainText = stripHtml(content);
            const wordCount = countWords(plainText);
            const paragraphs = countParagraphs(content);
            const readingTime = wordCount > 0 ? Math.max(1, Math.ceil(wordCount / 200)) : 1;
            const focusKeyword = (document.getElementById('seopigeon-focus-keyword')?.value || '').trim();
            let density = '—';
            if (focusKeyword && wordCount > 0) {
                const kwCount = (plainText.toLowerCase().match(new RegExp(focusKeyword.toLowerCase().replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'g')) || []).length;
                density = (Math.round((kwCount / wordCount) * 1000) / 10) + '%';
            }
            const cardsWrap = document.getElementById('analysis-cards-wrap');
            const emptyEl = document.getElementById('analysis-empty');
            const wcEl = document.getElementById('analysis-word-count');
            const rtEl = document.getElementById('analysis-reading-time');
            const kdEl = document.getElementById('analysis-keyword-density');
            const pgEl = document.getElementById('analysis-paragraphs');
            if (wordCount > 0) {
                if (cardsWrap) cardsWrap.style.display = 'contents';
                if (emptyEl) emptyEl.style.display = 'none';
                if (wcEl) wcEl.textContent = wordCount.toLocaleString();
                if (rtEl) rtEl.textContent = readingTime + 'm';
                if (kdEl) kdEl.textContent = density;
                if (pgEl) pgEl.textContent = paragraphs;
            } else {
                if (cardsWrap) cardsWrap.style.display = 'none';
                if (emptyEl) emptyEl.style.display = 'block';
            }
        }
        // Wire content analysis: Classic Editor
        const contentTextarea = document.getElementById('content');
        if (contentTextarea && contentTextarea.tagName === 'TEXTAREA') {
            contentTextarea.addEventListener('input', updateContentAnalysis);
            contentTextarea.addEventListener('change', updateContentAnalysis);
        }
        // Block Editor: subscribe when wp.data is ready (debounced)
        if (typeof wp !== 'undefined' && wp.domReady) {
            wp.domReady(function() {
                if (wp.data && wp.data.subscribe) {
                    let debounceTimer;
                    wp.data.subscribe(function() {
                        clearTimeout(debounceTimer);
                        debounceTimer = setTimeout(updateContentAnalysis, 300);
                    });
                    updateContentAnalysis();
                }
            });
        }
        
        // ========================================
        // AI GENERATION BUTTONS
        // ========================================
        const aiButtons = document.querySelectorAll('.seopigeon-ai-btn');
        const postId = document.getElementById('seopigeon-meta-box')?.dataset.postId;
        
        aiButtons.forEach(btn => {
            btn.addEventListener('click', async function() {
                const action = this.dataset.action;
                const targetId = this.dataset.target;
                const targetInput = document.getElementById(targetId);
                
                if (!targetInput) return;
                
                this.disabled = true;
                this.classList.add('spinning');
                const originalText = this.innerHTML;
                this.innerHTML = '<img src="' + spLegacyData.pluginUrl + 'assets/seopigeon-ai-icon.svg" alt="" class="seopigeon-ai-icon" width="12" height="12"> Generating...';
                
                try {
                    const focusKeyword = document.getElementById('seopigeon-focus-keyword')?.value || '';
                    
                    const requestData = {
                        action: 'seopigeon_ai_generate',
                        nonce: spLegacyData.nonce,
                        post_id: postId,
                        generate_action: action,
                        focus_keyword: focusKeyword,
                        post_title: spLegacyData.postTitle
                    };

                    const response = await fetch(spLegacyData.ajaxUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: new URLSearchParams(requestData)
                    });
                    
                    const data = await response.json();
                    
                    if (data.success && data.data) {
                        targetInput.value = data.data;
                        targetInput.dispatchEvent(new Event('input'));
                        
                        targetInput.style.borderColor = '#00C853';
                        setTimeout(() => {
                            targetInput.style.borderColor = '';
                        }, 1000);
                    } else {
                        const msg = data.data?.message || data.message || 'Generation failed';
                        const code = data.data?.code || data.code;
                        const purchaseUrl = data.data?.purchase_url || data.purchase_url;
                        if (code === 'insufficient_credits') {
                            showToast(msg, 'error', purchaseUrl);
                        } else {
                            showToast(msg, 'error');
                        }
                    }
                } catch (error) {
                    console.error('AI Generation error:', error);
                    showToast(error.message || 'Failed to generate content. Please try again.', 'error');
                } finally {
                    this.disabled = false;
                    this.classList.remove('spinning');
                    this.innerHTML = originalText;
                }
            });
        });
        
        // ========================================
        // OG IMAGE UPLOAD
        // ========================================
        const uploadBtn = document.getElementById('upload-og-image');
        const removeBtn = document.getElementById('remove-og-image');
        const ogImageInput = document.getElementById('seopigeon-og-image');
        const ogPreviewImage = document.getElementById('og-preview-image');
        
        if (uploadBtn && typeof wp !== 'undefined' && wp.media) {
            uploadBtn.addEventListener('click', function(e) {
                e.preventDefault();
                const mediaFrame = wp.media({
                    title: 'Select Social Image',
                    button: { text: 'Use this image' },
                    multiple: false,
                    library: { type: 'image' }
                });
                mediaFrame.on('select', function() {
                    const attachment = mediaFrame.state().get('selection').first().toJSON();
                    const imageUrl = attachment.url;
                    ogImageInput.value = imageUrl;
                    ogPreviewImage.style.backgroundImage = 'url(' + imageUrl + ')';
                    ogPreviewImage.innerHTML = '';
                    if (removeBtn) removeBtn.style.display = 'inline-block';
                });
                mediaFrame.open();
            });
        }
        
        if (removeBtn) {
            removeBtn.addEventListener('click', function() {
                ogImageInput.value = '';
                const featuredUrl = document.getElementById('seopigeon-meta-box')?.dataset.featuredImage || '';
                if (featuredUrl) {
                    ogPreviewImage.style.backgroundImage = 'url(' + featuredUrl + ')';
                    ogPreviewImage.innerHTML = '';
                } else {
                    ogPreviewImage.style.backgroundImage = '';
                    ogPreviewImage.innerHTML = '<svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#D1D5DB" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>';
                }
                this.style.display = 'none';
            });
        }
        
        // Twitter image upload
        const uploadTwitterBtn = document.getElementById('upload-twitter-image');
        const removeTwitterBtn = document.getElementById('remove-twitter-image');
        const twitterImageInput = document.getElementById('seopigeon-twitter-image');
        const twitterPreviewImage = document.getElementById('twitter-preview-image');
        
        if (uploadTwitterBtn && typeof wp !== 'undefined' && wp.media) {
            uploadTwitterBtn.addEventListener('click', function(e) {
                e.preventDefault();
                const mediaFrame = wp.media({
                    title: 'Select Twitter Image',
                    button: { text: 'Use this image' },
                    multiple: false,
                    library: { type: 'image' }
                });
                mediaFrame.on('select', function() {
                    const attachment = mediaFrame.state().get('selection').first().toJSON();
                    const imageUrl = attachment.url;
                    twitterImageInput.value = imageUrl;
                    twitterPreviewImage.style.backgroundImage = 'url(' + imageUrl + ')';
                    twitterPreviewImage.innerHTML = '';
                    if (removeTwitterBtn) removeTwitterBtn.style.display = 'inline-block';
                });
                mediaFrame.open();
            });
        }
        
        if (removeTwitterBtn) {
            removeTwitterBtn.addEventListener('click', function() {
                twitterImageInput.value = '';
                const ogUrl = ogImageInput ? ogImageInput.value : '';
                const featuredUrl = document.getElementById('seopigeon-meta-box')?.dataset.featuredImage || '';
                const fallbackUrl = ogUrl || featuredUrl;
                if (fallbackUrl) {
                    twitterPreviewImage.style.backgroundImage = 'url(' + fallbackUrl + ')';
                    twitterPreviewImage.innerHTML = '';
                } else {
                    twitterPreviewImage.style.backgroundImage = '';
                    twitterPreviewImage.innerHTML = '<svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#D1D5DB" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>';
                }
                this.style.display = 'none';
            });
        }
        
        // Block Editor: update social previews when featured image changes
        if (typeof wp !== 'undefined' && wp.data && wp.data.select) {
            const select = wp.data.select('core/editor');
            if (select && wp.apiFetch) {
                const updateSocialPreviewsFromFeatured = function(url) {
                    if (!ogPreviewImage || !twitterPreviewImage) return;
                    if (!ogImageInput.value && url) {
                        ogPreviewImage.style.backgroundImage = 'url(' + url + ')';
                        ogPreviewImage.innerHTML = '';
                    } else if (!ogImageInput.value && !url) {
                        ogPreviewImage.style.backgroundImage = '';
                        ogPreviewImage.innerHTML = '<svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#D1D5DB" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>';
                    }
                    if (!twitterImageInput.value) {
                        const twUrl = ogImageInput.value || url;
                        if (twUrl) {
                            twitterPreviewImage.style.backgroundImage = 'url(' + twUrl + ')';
                            twitterPreviewImage.innerHTML = '';
                        } else {
                            twitterPreviewImage.style.backgroundImage = '';
                            twitterPreviewImage.innerHTML = '<svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#D1D5DB" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>';
                        }
                    }
                };
                const syncFeaturedToSocial = function() {
                    const mediaId = select.getEditedPostAttribute('featured_media');
                    if (mediaId) {
                        wp.apiFetch({ path: '/wp/v2/media/' + mediaId }).then(function(media) {
                            const url = media.source_url || media.media_details?.sizes?.medium?.source_url || '';
                            const metaBox = document.getElementById('seopigeon-meta-box');
                            if (metaBox) metaBox.dataset.featuredImage = url;
                            updateSocialPreviewsFromFeatured(url);
                        }).catch(function() {
                            const metaBox = document.getElementById('seopigeon-meta-box');
                            if (metaBox) metaBox.dataset.featuredImage = '';
                            updateSocialPreviewsFromFeatured('');
                        });
                    } else {
                        const metaBox = document.getElementById('seopigeon-meta-box');
                        if (metaBox) metaBox.dataset.featuredImage = '';
                        updateSocialPreviewsFromFeatured('');
                    }
                };
                syncFeaturedToSocial();
                wp.data.subscribe(syncFeaturedToSocial);
            }
        }
    })();
    <?php
    wp_add_inline_script('jquery', ob_get_clean());
}


// ============================================
// SEO ANALYSIS FUNCTION
// ============================================

function seopigeon_analyze_seo($post_id, $title, $desc, $keyword) {
    $score = 0;
    $issues = [];
    
    // Title checks (30 points)
    $title_len = strlen($title);
    if ($title_len >= 50 && $title_len <= 60) {
        $score += 30;
    } elseif ($title_len >= 30 && $title_len < 50) {
        $score += 20;
    } elseif ($title_len > 0) {
        $score += 10;
    } else {
        $issues[] = 'Missing SEO title';
    }
    
    // Title contains keyword (10 points)
    if ($keyword && stripos($title, $keyword) !== false) {
        $score += 10;
    }
    
    // Description checks (30 points)
    $desc_len = strlen($desc);
    if ($desc_len >= 120 && $desc_len <= 160) {
        $score += 30;
    } elseif ($desc_len >= 80 && $desc_len < 120) {
        $score += 20;
    } elseif ($desc_len > 0) {
        $score += 10;
    } else {
        $issues[] = 'Missing meta description';
    }
    
    // Description contains keyword (10 points)
    if ($keyword && stripos($desc, $keyword) !== false) {
        $score += 10;
    }
    
    // Focus keyword present (20 points)
    if (!empty($keyword)) {
        $score += 20;
    } else {
        $issues[] = 'Focus keyword not set';
    }
    
    $final_score = min($score, 100);
    
    // Determine status
    if ($final_score >= 100) {
        $status = 'good';
        $status_text = 'Perfect';
    } elseif ($final_score >= 80) {
        $status = 'good';
        $status_text = 'Good';
    } elseif ($final_score >= 50) {
        $status = 'medium';
        $status_text = 'Needs Improvement';
    } else {
        $status = 'poor';
        $status_text = 'Needs Improvement';
    }
    
    return [
        'score' => $final_score,
        'status' => $status,
        'status_text' => $status_text,
        'issues' => $issues
    ];
}

// ============================================
// SAVE META BOX DATA
// ============================================

add_action('save_post', 'seopigeon_save_meta_box', 10, 2);
function seopigeon_save_meta_box($post_id, $post) {
    // Check nonce
    if (!isset($_POST['seopigeon_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['seopigeon_nonce'])), 'seopigeon_meta_box_nonce')) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        return;
    }
    
    // Check autosave
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    
    // Check permissions
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    
    // Save SEO Title
    if (isset($_POST['seopigeon_title'])) {
        $title = sanitize_text_field(wp_unslash($_POST['seopigeon_title']));
        if (empty($title)) {
            delete_post_meta($post_id, '_seopigeon_title');
        } else {
            update_post_meta($post_id, '_seopigeon_title', $title);
        }
    }
    
    // Save Meta Description
    if (isset($_POST['seopigeon_description'])) {
        $description = sanitize_textarea_field(wp_unslash($_POST['seopigeon_description']));
        if (empty($description)) {
            delete_post_meta($post_id, '_seopigeon_description');
        } else {
            update_post_meta($post_id, '_seopigeon_description', $description);
        }
    }
    
    // Save Focus Keyword
    if (isset($_POST['seopigeon_focus_keyword'])) {
        $keyword = sanitize_text_field(wp_unslash($_POST['seopigeon_focus_keyword']));
        if (empty($keyword)) {
            delete_post_meta($post_id, '_seopigeon_focus_keyword');
        } else {
            update_post_meta($post_id, '_seopigeon_focus_keyword', $keyword);
        }
    }
    
    // Save OG Title
    if (isset($_POST['seopigeon_og_title'])) {
        $og_title = sanitize_text_field(wp_unslash($_POST['seopigeon_og_title']));
        if (empty($og_title)) {
            delete_post_meta($post_id, '_seopigeon_og_title');
        } else {
            update_post_meta($post_id, '_seopigeon_og_title', $og_title);
        }
    }
    
    // Save OG Description
    if (isset($_POST['seopigeon_og_description'])) {
        $og_desc = sanitize_textarea_field(wp_unslash($_POST['seopigeon_og_description']));
        if (empty($og_desc)) {
            delete_post_meta($post_id, '_seopigeon_og_description');
        } else {
            update_post_meta($post_id, '_seopigeon_og_description', $og_desc);
        }
    }
    
    // Save OG Image
    if (isset($_POST['seopigeon_og_image'])) {
        $og_image = esc_url_raw(wp_unslash($_POST['seopigeon_og_image']));
        if (empty($og_image)) {
            delete_post_meta($post_id, '_seopigeon_og_image');
        } else {
            update_post_meta($post_id, '_seopigeon_og_image', $og_image);
        }
    }
    
    // Save Twitter Title
    if (isset($_POST['seopigeon_twitter_title'])) {
        $twitter_title = sanitize_text_field(wp_unslash($_POST['seopigeon_twitter_title']));
        if (empty($twitter_title)) {
            delete_post_meta($post_id, '_seopigeon_twitter_title');
        } else {
            update_post_meta($post_id, '_seopigeon_twitter_title', $twitter_title);
        }
    }
    
    // Save Twitter Description
    if (isset($_POST['seopigeon_twitter_description'])) {
        $twitter_desc = sanitize_textarea_field(wp_unslash($_POST['seopigeon_twitter_description']));
        if (empty($twitter_desc)) {
            delete_post_meta($post_id, '_seopigeon_twitter_description');
        } else {
            update_post_meta($post_id, '_seopigeon_twitter_description', $twitter_desc);
        }
    }
    
    // Save Twitter Image
    if (isset($_POST['seopigeon_twitter_image'])) {
        $twitter_image = esc_url_raw(wp_unslash($_POST['seopigeon_twitter_image']));
        if (empty($twitter_image)) {
            delete_post_meta($post_id, '_seopigeon_twitter_image');
        } else {
            update_post_meta($post_id, '_seopigeon_twitter_image', $twitter_image);
        }
    }
    
    // Save Robots Index
    if (isset($_POST['seopigeon_robots_index'])) {
        $robots_index = sanitize_text_field(wp_unslash($_POST['seopigeon_robots_index']));
        if ($robots_index === 'noindex') {
            update_post_meta($post_id, '_seopigeon_robots_index', 'noindex');
        } else {
            delete_post_meta($post_id, '_seopigeon_robots_index');
        }
    }
    
    // Save Robots Follow
    if (isset($_POST['seopigeon_robots_follow'])) {
        $robots_follow = sanitize_text_field(wp_unslash($_POST['seopigeon_robots_follow']));
        if ($robots_follow === 'nofollow') {
            update_post_meta($post_id, '_seopigeon_robots_follow', 'nofollow');
        } else {
            delete_post_meta($post_id, '_seopigeon_robots_follow');
        }
    }
    
    // Save Canonical URL
    if (isset($_POST['seopigeon_canonical'])) {
        $canonical = esc_url_raw(wp_unslash($_POST['seopigeon_canonical']));
        if (empty($canonical)) {
            delete_post_meta($post_id, '_seopigeon_canonical');
        } else {
            update_post_meta($post_id, '_seopigeon_canonical', $canonical);
        }
    }

    // Save Schema Type
    if (isset($_POST['seopigeon_schema_type'])) {
        $schema_type = sanitize_text_field(wp_unslash($_POST['seopigeon_schema_type']));
        $allowed = ['', 'WebPage', 'ItemPage', 'AboutPage', 'FAQPage', 'QAPage', 'ProfilePage', 'ContactPage', 'MedicalWebPage', 'CollectionPage', 'CheckoutPage', 'RealEstateListing', 'SearchResultsPage'];
        if (in_array($schema_type, $allowed, true)) {
            if (empty($schema_type)) {
                delete_post_meta($post_id, '_seopigeon_schema_type');
            } else {
                update_post_meta($post_id, '_seopigeon_schema_type', $schema_type);
            }
        }
    }
    
    do_action('seopigeon_after_save_meta', $post_id, $post);
}

// ============================================
// AJAX HANDLER FOR AI GENERATION
// ============================================

// ============================================
// OUTPUT META TAGS IN HEAD
// ============================================

add_action('wp_head', 'seopigeon_output_meta_tags', 1);
function seopigeon_output_meta_tags() {
    if (!is_singular()) return;
    
    $post_id = get_the_ID();
    if (!$post_id) return;
    
    $seo_title = get_post_meta($post_id, '_seopigeon_title', true);
    $seo_desc = get_post_meta($post_id, '_seopigeon_description', true);
    $focus_keyword = get_post_meta($post_id, '_seopigeon_focus_keyword', true);
    $og_title = get_post_meta($post_id, '_seopigeon_og_title', true);
    $og_desc = get_post_meta($post_id, '_seopigeon_og_description', true);
    $og_image = get_post_meta($post_id, '_seopigeon_og_image', true);
    $twitter_title = get_post_meta($post_id, '_seopigeon_twitter_title', true);
    $twitter_desc = get_post_meta($post_id, '_seopigeon_twitter_description', true);
    $twitter_image = get_post_meta($post_id, '_seopigeon_twitter_image', true);
    $robots_index = get_post_meta($post_id, '_seopigeon_robots_index', true);
    $robots_follow = get_post_meta($post_id, '_seopigeon_robots_follow', true);
    $canonical = get_post_meta($post_id, '_seopigeon_canonical', true);
    
    $robots = [];
    if ($robots_index === 'noindex') $robots[] = 'noindex';
    else $robots[] = 'index';
    if ($robots_follow === 'nofollow') $robots[] = 'nofollow';
    else $robots[] = 'follow';
    
    echo "\n<!-- Pigeon SEO Meta Tags -->\n";
    echo '<meta name="robots" content="' . esc_attr(implode(', ', $robots)) . '" />' . "\n";
    
    if ($seo_desc) {
        echo '<meta name="description" content="' . esc_attr($seo_desc) . '" />' . "\n";
    }
    
    if ($focus_keyword) {
        echo '<meta name="keywords" content="' . esc_attr($focus_keyword) . '" />' . "\n";
    }
    
    $canonical_url = $canonical ?: get_permalink($post_id);
    echo '<link rel="canonical" href="' . esc_url($canonical_url) . '" />' . "\n";
    
    echo '<meta property="og:title" content="' . esc_attr($og_title ?: $seo_title ?: get_the_title()) . '" />' . "\n";
    echo '<meta property="og:description" content="' . esc_attr($og_desc ?: $seo_desc ?: get_the_excerpt()) . '" />' . "\n";
    echo '<meta property="og:url" content="' . esc_url(get_permalink($post_id)) . '" />' . "\n";
    echo '<meta property="og:type" content="article" />' . "\n";
    if ($og_image) {
        echo '<meta property="og:image" content="' . esc_url($og_image) . '" />' . "\n";
    }
    
    $tw_title = $twitter_title ?: $og_title ?: $seo_title ?: get_the_title();
    $tw_desc = $twitter_desc ?: $og_desc ?: $seo_desc ?: get_the_excerpt();
    $tw_image = $twitter_image ?: $og_image;
    echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
    echo '<meta name="twitter:title" content="' . esc_attr($tw_title) . '" />' . "\n";
    echo '<meta name="twitter:description" content="' . esc_attr($tw_desc) . '" />' . "\n";
    if ($tw_image) {
        echo '<meta name="twitter:image" content="' . esc_url($tw_image) . '" />' . "\n";
    }
    
    echo "<!-- /Pigeon SEO Meta Tags -->\n\n";
}

// ============================================
// FILTER DOCUMENT TITLE
// ============================================

add_filter('pre_get_document_title', 'seopigeon_filter_document_title');
function seopigeon_filter_document_title($title) {
    if (!is_singular()) return $title;
    
    $post_id = get_the_ID();
    $seo_title = get_post_meta($post_id, '_seopigeon_title', true);
    
    if ($seo_title) {
        return $seo_title;
    }
    
    return $title;
}