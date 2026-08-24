<?php
/**
 * Pigeon SEO Meta Box - Simplified Version
 */

// Prevent direct access
if (!defined('ABSPATH')) exit;

/**
 * Add meta box to post edit screen
 */
add_action('add_meta_boxes', 'seopigeon_add_meta_box_simple');
function seopigeon_add_meta_box_simple() {
    $post_types = ['post', 'page', 'product'];
    
    foreach ($post_types as $post_type) {
        add_meta_box(
            'seopigeon_meta_box',
            __('Pigeon SEO', 'pigeon-seo'),
            'seopigeon_render_meta_box_simple',
            $post_type,
            'normal',
            'high'
        );
    }
}

/**
 * Render meta box content
 */
function seopigeon_render_meta_box_simple($post) {
    wp_nonce_field('seopigeon_save_meta', 'seopigeon_meta_nonce');
    
    $seo_title = get_post_meta($post->ID, '_seopigeon_title', true);
    $seo_desc = get_post_meta($post->ID, '_seopigeon_description', true);
    $focus_keyword = get_post_meta($post->ID, '_seopigeon_focus_keyword', true);
    ?>
    
    <div class="sp-simple-box" style="background:#fff;border-radius:12px;padding:20px;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;">
            <div style="display:flex;align-items:center;gap:12px;">
                <div style="width:32px;height:32px;background:linear-gradient(135deg,#6366F1,#7C3AED);border-radius:8px;display:flex;align-items:center;justify-content:center;color:#fff;">🔍</div>
                <h2 style="margin:0;font-size:16px;font-weight:600;">Pigeon SEO</h2>
            </div>
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block;margin-bottom:5px;font-size:13px;font-weight:500;">Focus Keyword</label>
            <input type="text" name="seopigeon_focus_keyword" value="<?php echo esc_attr($focus_keyword); ?>" 
                   style="width:100%;padding:8px 12px;border:1px solid #E2E8F0;border-radius:6px;"
                   placeholder="Enter your main keyword...">
        </div>
        
        <div style="margin-bottom:20px;">
            <label style="display:block;margin-bottom:5px;font-size:13px;font-weight:500;">SEO Title</label>
            <div style="display:flex;gap:10px;">
                <input type="text" name="seopigeon_title" value="<?php echo esc_attr($seo_title); ?>" 
                       style="flex:1;padding:8px 12px;border:1px solid #E2E8F0;border-radius:6px;"
                       placeholder="Enter SEO title...">
                <button type="button" style="padding:8px 16px;background:#7C3AED;color:#fff;border:none;border-radius:6px;cursor:pointer;">✨ Generate</button>
            </div>
        </div>
        
        <div>
            <label style="display:block;margin-bottom:5px;font-size:13px;font-weight:500;">Meta Description</label>
            <div style="display:flex;gap:10px;">
                <textarea name="seopigeon_description" rows="3" 
                          style="flex:1;padding:8px 12px;border:1px solid #E2E8F0;border-radius:6px;resize:vertical;"
                          placeholder="Enter meta description..."><?php echo esc_textarea($seo_desc); ?></textarea>
                <button type="button" style="padding:8px 16px;background:#7C3AED;color:#fff;border:none;border-radius:6px;cursor:pointer;height:fit-content;">✨ Generate</button>
            </div>
        </div>
    </div>
    
    <?php
}

/**
 * Save meta box data
 */
add_action('save_post', 'seopigeon_save_meta_box_simple');
function seopigeon_save_meta_box_simple($post_id) {
    if (!isset($_POST['seopigeon_meta_nonce']) ||
        !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['seopigeon_meta_nonce'])), 'seopigeon_save_meta')) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        return;
    }
    
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;
    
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
