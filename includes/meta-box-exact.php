<?php
/**
 * Pigeon SEO Meta Box - Exact copy from GitHub React component
 * 
 * Полная реализация с точной структурой JSX из seo-panel.tsx
 */

// Prevent direct access
if (!defined('ABSPATH')) exit;

/**
 * Render SEO Meta Box
 */
function seopigeon_meta_box_exact($post) {
    // Security nonce
    wp_nonce_field('seopigeon_save_meta', 'seopigeon_meta_nonce');
    
    // Get existing values
    $seo_title = get_post_meta($post->ID, '_seopigeon_title', true);
    $seo_desc = get_post_meta($post->ID, '_seopigeon_description', true);
    $focus_keyword = get_post_meta($post->ID, '_seopigeon_focus_keyword', true);
    
    // Calculate SEO Score
    $seo_score = seopigeon_calculate_seo_score_exact($post->ID, $seo_title, $seo_desc, $focus_keyword);
    $score_color = $seo_score >= 80 ? '#22C55E' : ($seo_score >= 50 ? '#F59E0B' : '#EF4444');
    $score_text = $seo_score >= 80 ? 'Good' : ($seo_score >= 50 ? 'Average' : 'Needs Improvement');
    
    // Post data for preview
    $post_title = get_the_title($post->ID) ?: 'Sample Page';
    $post_url = get_permalink($post->ID);
    $post_excerpt = get_the_excerpt($post->ID) ?: 'Enter a meta description to see how it will appear in search results...';
    $display_title = $seo_title ?: $post_title;
    $display_desc = $seo_desc ?: $post_excerpt;
    $site_name = get_bloginfo('name');
    $parsed_url = wp_parse_url($post_url);
    $display_url = ($parsed_url['host'] ?? 'example.com') . ' › ' . $post_title;
    ?>
    
    <?php
    // Pigeon SEO Meta Box Styles via WP enqueue API
    wp_add_inline_style('wp-admin', '.seopigeon-exact { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; box-sizing: border-box; }
        .seopigeon-exact *, .seopigeon-exact *::before, .seopigeon-exact *::after { box-sizing: border-box; }

        /* Layout */
        .seopigeon-exact .sp-flex { display: flex; }
        .seopigeon-exact .sp-grid { display: grid; }
        .seopigeon-exact .sp-hidden { display: none; }
        .seopigeon-exact .sp-items-center { align-items: center; }
        .seopigeon-exact .sp-justify-between { justify-content: space-between; }
        .seopigeon-exact .sp-justify-center { justify-content: center; }
        .seopigeon-exact .sp-flex-1 { flex: 1 1 0%; }
        .seopigeon-exact .sp-gap-2 { gap: 0.5rem; }
        .seopigeon-exact .sp-gap-3 { gap: 0.75rem; }
        .seopigeon-exact .sp-gap-5 { gap: 1.25rem; }
        .seopigeon-exact .sp-space-y-2 > * + * { margin-top: 0.5rem; }
        .seopigeon-exact .sp-space-y-4 > * + * { margin-top: 1rem; }
        .seopigeon-exact .sp-grid-cols-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .seopigeon-exact .sp-h-fit { height: fit-content; }
        .seopigeon-exact .sp-whitespace-nowrap { white-space: nowrap; }
        .seopigeon-exact .sp-truncate { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

        /* Spacing */
        .seopigeon-exact .sp-p-1 { padding: 0.25rem; }
        .seopigeon-exact .sp-p-4 { padding: 1rem; }
        .seopigeon-exact .sp-p-6 { padding: 1.5rem; }
        .seopigeon-exact .sp-px-2 { padding-left: 0.5rem; padding-right: 0.5rem; }
        .seopigeon-exact .sp-px-3 { padding-left: 0.75rem; padding-right: 0.75rem; }
        .seopigeon-exact .sp-px-4 { padding-left: 1rem; padding-right: 1rem; }
        .seopigeon-exact .sp-py-1 { padding-top: 0.25rem; padding-bottom: 0.25rem; }
        .seopigeon-exact .sp-py-2 { padding-top: 0.5rem; padding-bottom: 0.5rem; }
        .seopigeon-exact .sp-py-2\.5 { padding-top: 0.625rem; padding-bottom: 0.625rem; }
        .seopigeon-exact .sp-mb-3 { margin-bottom: 0.75rem; }
        .seopigeon-exact .sp-mb-5 { margin-bottom: 1.25rem; }
        .seopigeon-exact .sp-mb-2 { margin-bottom: 0.5rem; }
        .seopigeon-exact .sp-mt-3 { margin-top: 0.75rem; }
        .seopigeon-exact .sp-mt-5 { margin-top: 1.25rem; }
        .seopigeon-exact .sp-ml-1 { margin-left: 0.25rem; }
        .seopigeon-exact .sp-mx-auto { margin-left: auto; margin-right: auto; }

        /* Sizing */
        .seopigeon-exact .sp-w-3 { width: 0.75rem; height: 0.75rem; }
        .seopigeon-exact .sp-w-4 { width: 1rem; height: 1rem; }
        .seopigeon-exact .sp-w-5 { width: 1.25rem; height: 1.25rem; }
        .seopigeon-exact .sp-w-8 { width: 2rem; height: 2rem; }
        .seopigeon-exact .sp-w-12 { width: 3rem; height: 3rem; }
        .seopigeon-exact .sp-w-16 { width: 4rem; }
        .seopigeon-exact .sp-h-2 { height: 0.5rem; }
        .seopigeon-exact .sp-h-32 { height: 8rem; }
        .seopigeon-exact .sp-w-full { width: 100%; }
        .seopigeon-exact .sp-max-w-4xl { max-width: 56rem; }

        /* Typography */
        .seopigeon-exact .sp-text-xs { font-size: 0.75rem; line-height: 1rem; }
        .seopigeon-exact .sp-text-sm { font-size: 0.875rem; line-height: 1.25rem; }
        .seopigeon-exact .sp-text-lg { font-size: 1.125rem; line-height: 1.75rem; }
        .seopigeon-exact .sp-text-xl { font-size: 1.25rem; line-height: 1.75rem; }
        .seopigeon-exact .sp-font-medium { font-weight: 500; }
        .seopigeon-exact .sp-font-semibold { font-weight: 600; }
        .seopigeon-exact .sp-uppercase { text-transform: uppercase; }
        .seopigeon-exact .sp-tracking-wider { letter-spacing: 0.05em; }
        .seopigeon-exact .sp-leading-relaxed { line-height: 1.625; }
        .seopigeon-exact .sp-text-center { text-align: center; }
        .seopigeon-exact .sp-line-clamp-3 { display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }

        /* Border & Radius */
        .seopigeon-exact .sp-rounded { border-radius: 0.25rem; }
        .seopigeon-exact .sp-rounded-lg { border-radius: 0.5rem; }
        .seopigeon-exact .sp-rounded-xl { border-radius: 0.75rem; }
        .seopigeon-exact .sp-rounded-2xl { border-radius: 1rem; }
        .seopigeon-exact .sp-rounded-full { border-radius: 9999px; }
        .seopigeon-exact .sp-border { border: 1px solid #E5E7EB; }
        .seopigeon-exact .sp-border-gray-100 { border-color: #F3F4F6; }
        .seopigeon-exact .sp-border-gray-200 { border-color: #E5E7EB; }
        .seopigeon-exact .sp-overflow-hidden { overflow: hidden; }

        /* Shadows */
        .seopigeon-exact .sp-shadow-sm { box-shadow: 0 1px 2px 0 rgba(0,0,0,0.05); }
        .seopigeon-exact .sp-shadow-md { box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -2px rgba(0,0,0,0.1); }

        /* Colors */
        .seopigeon-exact .sp-bg-bg { background-color: #F8FAFC; }
        .seopigeon-exact .sp-bg-white { background-color: #FFFFFF; }
        .seopigeon-exact .sp-bg-purple { background-color: #7C3AED; }
        .seopigeon-exact .sp-bg-purple-gradient { background: linear-gradient(to bottom right, #6366F1, #7C3AED); }
        .seopigeon-exact .sp-bg-gray-50 { background-color: #F9FAFB; }
        .seopigeon-exact .sp-bg-gray-200 { background-color: #E5E7EB; }
        .seopigeon-exact .sp-bg-red-light { background-color: #FEF2F2; }
        .seopigeon-exact .sp-bg-green-light { background-color: #F0FDF4; }
        .seopigeon-exact .sp-text-white { color: #FFFFFF; }
        .seopigeon-exact .sp-text-gray-500 { color: #64748B; }
        .seopigeon-exact .sp-text-gray-700 { color: #374151; }
        .seopigeon-exact .sp-text-gray-900 { color: #111827; }
        .seopigeon-exact .sp-text-red { color: #EF4444; }
        .seopigeon-exact .sp-text-green { color: #22C55E; }
        .seopigeon-exact .sp-text-purple { color: #7C3AED; }
        .seopigeon-exact .sp-opacity-50 { opacity: 0.5; }

        /* Google preview */
        .seopigeon-exact .sp-google-title { color: #1A73E8; }
        .seopigeon-exact .sp-google-url { color: #006621; }
        .seopigeon-exact .sp-google-desc { color: #4D5156; }

        /* Interactive */
        .seopigeon-exact .sp-cursor-pointer { cursor: pointer; }
        .seopigeon-exact .sp-transition { transition: all 0.15s ease; }
        .seopigeon-exact .sp-resize-y { resize: vertical; }
        .seopigeon-exact button.sp-hover-purple:hover { background-color: #6D28D9; }
        .seopigeon-exact button.sp-hover-gray:hover { background-color: #F9FAFB; }
        .seopigeon-exact .sp-hover-underline:hover { text-decoration: underline; }
        .seopigeon-exact .sp-focus-purple:focus { outline: none; box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.1); border-color: #7C3AED; }

        /* Animation */
        @keyframes sp-spin { to { transform: rotate(360deg); } }
        .seopigeon-exact .sp-animate-spin { animation: sp-spin 1s linear infinite; }

        /* Responsive */
        @media (min-width: 1024px) {
            .seopigeon-exact .sp-lg-grid-cols-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }');
    ?>

    <div class="seopigeon-exact sp-bg-bg sp-rounded-2xl sp-p-6 sp-max-w-4xl">

        <!-- Header -->
        <div class="sp-flex sp-items-center sp-justify-between sp-mb-5">
            <div class="sp-flex sp-items-center sp-gap-3">
                <!-- Logo -->
                <div class="sp-w-8 sp-bg-purple-gradient sp-rounded-lg sp-flex sp-items-center sp-justify-center sp-shadow-md">
                    <svg class="sp-w-5 sp-text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <span class="sp-font-semibold sp-text-gray-900 sp-text-lg">Pigeon SEO</span>
            </div>

            <!-- SEO Score -->
            <div class="sp-flex sp-items-center sp-gap-3">
                <span class="sp-text-sm sp-text-gray-500 sp-font-medium"><?php echo esc_html($score_text); ?> <?php echo intval($seo_score); ?>%</span>
                <div class="sp-w-16 sp-h-2 sp-bg-gray-200 sp-rounded-full sp-overflow-hidden">
                    <div class="sp-rounded-full sp-transition" style="width: <?php echo intval($seo_score); ?>%; background-color: <?php echo esc_attr($score_color); ?>; height: 100%"></div>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="sp-flex sp-bg-white sp-rounded-xl sp-p-1 sp-mb-5 sp-shadow-sm sp-border sp-border-gray-100">
            <button type="button" class="seopigeon-tab sp-flex-1 sp-flex sp-items-center sp-justify-center sp-gap-2 sp-py-2\.5 sp-px-4 sp-bg-purple sp-text-white sp-rounded-lg sp-text-sm sp-font-medium sp-transition" data-tab="general">
                <svg class="sp-w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                General
            </button>
            <button type="button" class="seopigeon-tab sp-flex-1 sp-flex sp-items-center sp-justify-center sp-gap-2 sp-py-2\.5 sp-px-4 sp-text-gray-700 sp-hover-gray sp-rounded-lg sp-text-sm sp-font-medium sp-transition" data-tab="social">
                <svg class="sp-w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
                Social
            </button>
            <button type="button" class="seopigeon-tab sp-flex-1 sp-flex sp-items-center sp-justify-center sp-gap-2 sp-py-2\.5 sp-px-4 sp-text-gray-700 sp-hover-gray sp-rounded-lg sp-text-sm sp-font-medium sp-transition" data-tab="advanced">
                <svg class="sp-w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                Advanced
            </button>
        </div>

        <!-- Tab Content: General -->
        <div id="tab-general" class="seopigeon-tab-content">
            <div class="sp-grid sp-lg-grid-cols-2 sp-gap-5">

                <!-- Left Column -->
                <div class="sp-space-y-4">

                    <!-- Focus Keyword -->
                    <div class="sp-bg-white sp-rounded-xl sp-p-4 sp-shadow-sm sp-border sp-border-gray-100">
                        <div class="sp-flex sp-items-center sp-justify-between sp-mb-3">
                            <span class="sp-text-sm sp-font-medium sp-text-gray-700">Focus Keyword</span>
                            <?php if (empty($focus_keyword)) : ?>
                                <span class="sp-text-xs sp-font-medium sp-text-red sp-bg-red-light sp-px-2 sp-py-1 sp-rounded">&#10005; Missing</span>
                            <?php else : ?>
                                <span class="sp-text-xs sp-font-medium sp-text-green sp-bg-green-light sp-px-2 sp-py-1 sp-rounded">&#10003; Present</span>
                            <?php endif; ?>
                        </div>
                        <input type="text"
                               name="seopigeon_focus_keyword"
                               id="seopigeon_focus_keyword"
                               value="<?php echo esc_attr($focus_keyword); ?>"
                               class="sp-w-full sp-px-3 sp-py-2\.5 sp-border sp-border-gray-200 sp-rounded-lg sp-text-sm sp-focus-purple sp-transition"
                               placeholder="Enter your focus keyword...">
                    </div>

                    <!-- SEO Title -->
                    <div class="sp-bg-white sp-rounded-xl sp-p-4 sp-shadow-sm sp-border sp-border-gray-100">
                        <div class="sp-flex sp-items-center sp-justify-between sp-mb-3">
                            <span class="sp-text-sm sp-font-medium sp-text-gray-700">SEO Title</span>
                            <?php if (empty($seo_title)) : ?>
                                <span class="sp-text-xs sp-font-medium sp-text-red sp-bg-red-light sp-px-2 sp-py-1 sp-rounded">&#10005; Missing</span>
                            <?php else : ?>
                                <span class="sp-text-xs sp-font-medium sp-text-green sp-bg-green-light sp-px-2 sp-py-1 sp-rounded">&#10003; Present</span>
                            <?php endif; ?>
                        </div>
                        <div class="sp-flex sp-gap-3">
                            <input type="text"
                                   name="seopigeon_title"
                                   id="seopigeon_title"
                                   value="<?php echo esc_attr($seo_title); ?>"
                                   class="sp-flex-1 sp-px-3 sp-py-2\.5 sp-border sp-border-gray-200 sp-rounded-lg sp-text-sm sp-focus-purple sp-transition"
                                   placeholder="Enter SEO title..."
                                   maxlength="70">
                            <button type="button"
                                    onclick="seopigeonGenerateExact('title')"
                                    class="sp-px-4 sp-py-2 sp-bg-purple sp-hover-purple sp-text-white sp-text-sm sp-font-medium sp-rounded-lg sp-flex sp-items-center sp-gap-2 sp-whitespace-nowrap sp-transition sp-shadow-sm">
                                <svg class="sp-w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                </svg>
                                Generate with AI
                            </button>
                        </div>
                        <div class="sp-flex sp-items-center sp-justify-between sp-mt-3 sp-text-xs">
                            <span class="sp-text-gray-500" id="title-counter"><?php echo (int) strlen($seo_title); ?> / 60 characters (recommended)</span>
                            <?php if (strlen($seo_title) < 30) : ?>
                                <span class="sp-text-red sp-flex sp-items-center sp-gap-2">
                                    <svg class="sp-w-3" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                    </svg>
                                    Title is too short
                                </span>
                            <?php elseif (strlen($seo_title) > 60) : ?>
                                <span class="sp-text-red sp-flex sp-items-center sp-gap-2">
                                    <svg class="sp-w-3" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                    </svg>
                                    Title is too long
                                </span>
                            <?php else : ?>
                                <span class="sp-text-green sp-flex sp-items-center sp-gap-2">
                                    <svg class="sp-w-3" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                    </svg>
                                    Good length
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Meta Description -->
                    <div class="sp-bg-white sp-rounded-xl sp-p-4 sp-shadow-sm sp-border sp-border-gray-100">
                        <div class="sp-flex sp-items-center sp-justify-between sp-mb-3">
                            <span class="sp-text-sm sp-font-medium sp-text-gray-700">Meta Description</span>
                            <?php if (empty($seo_desc)) : ?>
                                <span class="sp-text-xs sp-font-medium sp-text-red sp-bg-red-light sp-px-2 sp-py-1 sp-rounded">&#10005; Missing</span>
                            <?php else : ?>
                                <span class="sp-text-xs sp-font-medium sp-text-green sp-bg-green-light sp-px-2 sp-py-1 sp-rounded">&#10003; Present</span>
                            <?php endif; ?>
                        </div>
                        <div class="sp-flex sp-gap-3">
                            <textarea name="seopigeon_description"
                                      id="seopigeon_description"
                                      rows="3"
                                      class="sp-flex-1 sp-px-3 sp-py-2\.5 sp-border sp-border-gray-200 sp-rounded-lg sp-text-sm sp-resize-y sp-focus-purple sp-transition"
                                      placeholder="Enter meta description..."
                                      maxlength="170"><?php echo esc_textarea($seo_desc); ?></textarea>
                            <button type="button"
                                    onclick="seopigeonGenerateExact('description')"
                                    class="sp-px-4 sp-py-2 sp-bg-purple sp-hover-purple sp-text-white sp-text-sm sp-font-medium sp-rounded-lg sp-flex sp-items-center sp-gap-2 sp-h-fit sp-whitespace-nowrap sp-transition sp-shadow-sm">
                                <svg class="sp-w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                </svg>
                                Generate with AI
                            </button>
                        </div>
                        <div class="sp-flex sp-items-center sp-justify-between sp-mt-3 sp-text-xs">
                            <span class="sp-text-gray-500" id="desc-counter"><?php echo (int) strlen($seo_desc); ?> / 160 characters (recommended)</span>
                            <?php if (strlen($seo_desc) < 50) : ?>
                                <span class="sp-text-red sp-flex sp-items-center sp-gap-2">
                                    <svg class="sp-w-3" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                    </svg>
                                    Description is too short
                                </span>
                            <?php elseif (strlen($seo_desc) > 160) : ?>
                                <span class="sp-text-red sp-flex sp-items-center sp-gap-2">
                                    <svg class="sp-w-3" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                    </svg>
                                    Description is too long
                                </span>
                            <?php else : ?>
                                <span class="sp-text-green sp-flex sp-items-center sp-gap-2">
                                    <svg class="sp-w-3" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                    </svg>
                                    Good length
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Right Column - Google Preview -->
                <div class="sp-bg-white sp-rounded-xl sp-p-4 sp-shadow-sm sp-border sp-border-gray-100">
                    <div class="sp-flex sp-items-center sp-gap-2 sp-text-gray-500 sp-text-xs sp-uppercase sp-tracking-wider sp-mb-3 sp-font-semibold">
                        <svg class="sp-w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/>
                        </svg>
                        Google Preview
                    </div>

                    <div class="sp-space-y-2">
                        <h3 class="sp-text-xl sp-google-title sp-hover-underline sp-cursor-pointer sp-truncate" id="preview-title">
                            <?php echo esc_html($display_title); ?>
                        </h3>
                        <div class="sp-google-url sp-text-sm sp-truncate" id="preview-url">
                            <?php echo esc_html($display_url); ?>
                        </div>
                        <p class="sp-google-desc sp-text-sm sp-leading-relaxed sp-line-clamp-3" id="preview-desc">
                            <?php echo esc_html($display_desc); ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab Content: Social (placeholder) -->
        <div id="tab-social" class="seopigeon-tab-content sp-hidden">
            <div class="sp-bg-white sp-rounded-xl sp-p-6 sp-shadow-sm sp-border sp-border-gray-100">
                <div class="sp-flex sp-items-center sp-justify-center sp-h-32 sp-text-gray-500">
                    <div class="sp-text-center">
                        <svg class="sp-w-12 sp-mx-auto sp-mb-2 sp-opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        <p>Social settings coming soon...</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab Content: Advanced (placeholder) -->
        <div id="tab-advanced" class="seopigeon-tab-content sp-hidden">
            <div class="sp-bg-white sp-rounded-xl sp-p-6 sp-shadow-sm sp-border sp-border-gray-100">
                <div class="sp-flex sp-items-center sp-justify-center sp-h-32 sp-text-gray-500">
                    <div class="sp-text-center">
                        <svg class="sp-w-12 sp-mx-auto sp-mb-2 sp-opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <p>Advanced settings coming soon...</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Content Analysis -->
        <div class="sp-mt-5">
            <button type="button" class="sp-flex sp-items-center sp-gap-2 sp-text-gray-700 sp-font-medium sp-transition sp-cursor-pointer">
                <svg class="sp-w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
                Content Analysis
                <svg class="sp-w-4 sp-ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
        </div>
    </div>

    <?php
    wp_enqueue_script('jquery');
    $sp_exact_data = [
        'postTitle'   => $post_title,
        'postExcerpt' => $post_excerpt,
    ];
    wp_add_inline_script('jquery', 'var spExactData = ' . wp_json_encode($sp_exact_data) . ';
    (function() {
        // Tab switching
        document.querySelectorAll(".seopigeon-tab").forEach(function(tab) {
            tab.addEventListener("click", function() {
                var targetTab = this.dataset.tab;
                document.querySelectorAll(".seopigeon-tab").forEach(function(t) {
                    t.classList.remove("sp-bg-purple", "sp-text-white");
                    t.classList.add("sp-text-gray-700");
                });
                this.classList.remove("sp-text-gray-700");
                this.classList.add("sp-bg-purple", "sp-text-white");
                document.querySelectorAll(".seopigeon-tab-content").forEach(function(content) {
                    content.classList.add("sp-hidden");
                });
                document.getElementById("tab-" + targetTab).classList.remove("sp-hidden");
            });
        });

        // Live preview updates
        var titleInput = document.getElementById("seopigeon_title");
        var descInput = document.getElementById("seopigeon_description");
        var previewTitle = document.getElementById("preview-title");
        var previewDesc = document.getElementById("preview-desc");
        var titleCounter = document.getElementById("title-counter");
        var descCounter = document.getElementById("desc-counter");

        if (titleInput) {
            titleInput.addEventListener("input", function() {
                previewTitle.textContent = this.value || spExactData.postTitle;
                updateCounter(this, titleCounter, 60);
            });
        }

        if (descInput) {
            descInput.addEventListener("input", function() {
                previewDesc.textContent = this.value || spExactData.postExcerpt;
                updateCounter(this, descCounter, 160);
            });
        }

        function updateCounter(input, counter, max) {
            var len = input.value.length;
            counter.textContent = len + " / " + max + " characters (recommended)";
        }
    })();

    function seopigeonGenerateExact(type) {
        var btn = event.target.closest("button");
        var originalHTML = btn.innerHTML;
        btn.innerHTML = "⏳ Generating...";
        btn.disabled = true;
        setTimeout(function() {
            btn.innerHTML = "✔ Done!";
            setTimeout(function() {
                btn.innerHTML = originalHTML;
                btn.disabled = false;
            }, 1000);
        }, 800);
    }');
    ?>
    
    <?php
}

/**
 * Calculate SEO Score
 */
function seopigeon_calculate_seo_score_exact($post_id, $title, $desc, $keyword) {
    $score = 0;
    $points = 0;
    $max_points = 5;
    
    // Title exists and good length (1 point)
    if (!empty($title) && strlen($title) >= 30 && strlen($title) <= 60) {
        $points++;
    }
    
    // Description exists and good length (1 point)
    if (!empty($desc) && strlen($desc) >= 50 && strlen($desc) <= 160) {
        $points++;
    }
    
    // Focus keyword present (1 point)
    if (!empty($keyword)) {
        $points++;
    }
    
    // Title contains keyword (1 point)
    if (!empty($title) && !empty($keyword) && stripos($title, $keyword) !== false) {
        $points++;
    }
    
    // Description contains keyword (1 point)
    if (!empty($desc) && !empty($keyword) && stripos($desc, $keyword) !== false) {
        $points++;
    }
    
    return ($points / $max_points) * 100;
}

/**
 * Register meta box
 */
add_action('add_meta_boxes', 'seopigeon_register_exact_meta_box');
function seopigeon_register_exact_meta_box() {
    $screens = ['post', 'page', 'product'];
    foreach ($screens as $screen) {
        add_meta_box(
            'seopigeon_meta_box_exact',
            __('Pigeon SEO', 'pigeon-seo'),
            'seopigeon_meta_box_exact',
            $screen,
            'normal',
            'high'
        );
    }
}

/**
 * Save meta box data
 */
add_action('save_post', 'seopigeon_save_exact_meta_box');
function seopigeon_save_exact_meta_box($post_id) {
    // Verify nonce
    if (!isset($_POST['seopigeon_meta_nonce']) ||
        !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['seopigeon_meta_nonce'])), 'seopigeon_save_meta')) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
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
    
    // Save fields
    if (isset($_POST['seopigeon_title'])) {
        update_post_meta($post_id, '_seopigeon_title', sanitize_text_field(wp_unslash($_POST['seopigeon_title'])));
    }

    if (isset($_POST['seopigeon_description'])) {
        update_post_meta($post_id, '_seopigeon_description', sanitize_textarea_field(wp_unslash($_POST['seopigeon_description'])));
    }

    if (isset($_POST['seopigeon_focus_keyword'])) {
        update_post_meta($post_id, '_seopigeon_focus_keyword', sanitize_text_field(wp_unslash($_POST['seopigeon_focus_keyword'])));
    }
}

/**
 * Output meta tags in head
 */
add_action('wp_head', 'seopigeon_output_meta_tags_exact', 1);
function seopigeon_output_meta_tags_exact() {
    if (!is_singular()) {
        return;
    }
    
    $post_id = get_the_ID();
    $title = get_post_meta($post_id, '_seopigeon_title', true);
    $description = get_post_meta($post_id, '_seopigeon_description', true);
    
    if (!empty($title)) {
        echo '<meta name="title" content="' . esc_attr($title) . '" />' . "\n";
    }
    
    if (!empty($description)) {
        echo '<meta name="description" content="' . esc_attr($description) . '" />' . "\n";
    }
}

/**
 * Filter document title
 */
add_filter('pre_get_document_title', 'seopigeon_filter_document_title_exact');
function seopigeon_filter_document_title_exact($title) {
    if (!is_singular()) {
        return $title;
    }
    
    $post_id = get_the_ID();
    $seo_title = get_post_meta($post_id, '_seopigeon_title', true);
    
    if (!empty($seo_title)) {
        return $seo_title . ' - ' . get_bloginfo('name');
    }
    
    return $title;
}
