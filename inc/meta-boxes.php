<?php
/**
 * Pigeon SEO - Meta Boxes
 * Internal Linking meta box (SEO meta box is in meta-box.php)
 */

if (!defined('ABSPATH')) exit;

add_action('add_meta_boxes', function() {
    $post_types = ['post', 'page', 'product'];
    foreach ($post_types as $pt) {
        add_meta_box('seopigeon_internal_linking', 'Internal Linking Suggestions', 'seopigeon_internal_linking_meta_box', $pt, 'normal', 'low');
    }
});

function seopigeon_internal_linking_meta_box($post) {
    $nonce = wp_create_nonce('seopigeon_nonce');
    $post_id = (int) $post->ID;

    // Enqueue styles and scripts via proper WP API
    wp_add_inline_style('wp-admin', '.sp-internal-linking-box { padding: 10px; } #sp-linking-results ul li:hover { background: #f9f9f9; } #sp-linking-results ul li:last-child { border-bottom: none; }');
    wp_enqueue_script('jquery');
    wp_add_inline_script('jquery', 'var spILData = ' . wp_json_encode(['nonce' => $nonce, 'post_id' => $post_id]) . ';
    function spSearchInternalLinks() {
        var keyword = document.getElementById("sp-linking-keyword").value.trim();
        var resultsDiv = document.getElementById("sp-linking-results");
        if (keyword.length < 2) { alert("Please enter at least 2 characters"); return; }
        resultsDiv.innerHTML = "<p>Searching...</p>";
        jQuery.ajax({
            url: ajaxurl, type: "POST",
            data: { action: "seopigeon_get_internal_links", nonce: spILData.nonce, keyword: keyword, post_id: spILData.post_id },
            success: function(response) {
                if (response.success && response.data.suggestions.length > 0) {
                    var html = "<ul style=\"list-style:none;margin:0;padding:0;\">";
                    response.data.suggestions.forEach(function(item) {
                        html += "<li style=\"padding:10px;border-bottom:1px solid #eee;\"><div style=\"font-weight:600;\">" + spEscapeHtml(item.title) + " <span style=\"font-weight:normal;color:#666;font-size:11px;\">[" + item.type + "]</span></div><div style=\"font-size:12px;color:#666;\">" + spEscapeHtml(item.url) + "</div>" + (item.excerpt ? "<div style=\"font-size:11px;color:#999;margin-top:5px;\">" + spEscapeHtml(item.excerpt) + "</div>" : "") + "<button type=\"button\" class=\"button button-small\" onclick=\"spInsertLink(decodeURIComponent(\'" + encodeURIComponent(item.url) + "\'),decodeURIComponent(\'" + encodeURIComponent(item.title) + "\'))\" style=\"margin-top:8px;\">Insert Link</button></li>";
                    });
                    html += "</ul>";
                    resultsDiv.innerHTML = html;
                } else {
                    resultsDiv.innerHTML = "<p style=\"color:#666;font-style:italic;\">No suggestions found. Try a different keyword.</p>";
                }
            },
            error: function() { resultsDiv.innerHTML = "<p style=\"color:#dc3232;\">Error loading suggestions. Please try again.</p>"; }
        });
    }
    function spInsertLink(url, title) {
        if (typeof tinymce !== "undefined" && tinymce.activeEditor) {
            tinymce.activeEditor.execCommand("mceInsertContent", false, "<a href=\"" + url + "\">" + title + "</a>");
        } else {
            var textarea = document.getElementById("content");
            if (textarea) { textarea.value += "\n\n<a href=\"" + url + "\">" + title + "</a>"; }
        }
    }
    function spEscapeHtml(text) {
        if (!text) return "";
        return String(text).replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;").replace(/\x27/g,"&#039;");
    }');
    ?>
    <div class="sp-internal-linking-box">
        <p class="description" style="margin-bottom: 15px;">
            Search for relevant content to link to. Enter a keyword to find internal linking opportunities.
        </p>

        <div class="sp-linking-search" style="display: flex; gap: 10px; margin-bottom: 15px;">
            <input type="text"
                   id="sp-linking-keyword"
                   class="regular-text"
                   placeholder="Enter keyword (e.g., gazebo, outdoor, patio)"
                   style="flex: 1;"
                   onkeypress="if(event.which===13)spSearchInternalLinks()">
            <button type="button" class="button button-primary" onclick="spSearchInternalLinks()">
                <span class="dashicons dashicons-search" style="vertical-align: middle;"></span> Search
            </button>
        </div>

        <div id="sp-linking-results" style="max-height: 300px; overflow-y: auto;">
            <p style="color: #666; font-style: italic;">Enter a keyword above to find internal linking opportunities.</p>
        </div>
    </div>
    <?php
}
