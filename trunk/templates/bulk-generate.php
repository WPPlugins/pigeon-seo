<?php
/**
 * Pigeon SEO - Bulk Generate by Post Type
 */
if (!defined('ABSPATH')) exit;

// Gather all public post types (exclude attachments, revisions, etc.)
$seopigeon_excluded_types = ['attachment', 'revision', 'nav_menu_item', 'custom_css', 'customize_changeset', 'oembed_cache', 'user_request', 'wp_block', 'wp_template', 'wp_template_part', 'wp_navigation', 'wp_font_family', 'wp_font_face'];
$seopigeon_raw_types = get_post_types(['public' => true], 'objects');
$seopigeon_post_types = [];
foreach ($seopigeon_raw_types as $seopigeon_pt) {
    if (!in_array($seopigeon_pt->name, $seopigeon_excluded_types)) {
        $seopigeon_post_types[] = $seopigeon_pt;
    }
}

// Per-type stats
global $wpdb;
$seopigeon_type_names = array_map(fn($seopigeon_pt) => $seopigeon_pt->name, $seopigeon_post_types);

$seopigeon_stats = [];
foreach ($seopigeon_type_names as $seopigeon_pt_name) {
    $seopigeon_total = (int) $wpdb->get_var($wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s AND post_status = 'publish'",
        $seopigeon_pt_name
    ));
    $seopigeon_has_title = (int) $wpdb->get_var($wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        "SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p
         INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_seopigeon_title' AND m.meta_value != ''
         WHERE p.post_type = %s AND p.post_status = 'publish'",
        $seopigeon_pt_name
    ));
    $seopigeon_has_desc = (int) $wpdb->get_var($wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        "SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p
         INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_seopigeon_description' AND m.meta_value != ''
         WHERE p.post_type = %s AND p.post_status = 'publish'",
        $seopigeon_pt_name
    ));
    $seopigeon_stats[$seopigeon_pt_name] = [
        'total'     => $seopigeon_total,
        'has_title' => $seopigeon_has_title,
        'has_desc'  => $seopigeon_has_desc,
        'missing'   => max(0, $seopigeon_total - min($seopigeon_has_title, $seopigeon_has_desc)),
    ];
}

$seopigeon_nonce = wp_create_nonce('seopigeon_nonce');
?>
<?php
wp_add_inline_style('wp-admin', '.seopigeon-bulk-generate{max-width:1100px}.sp-bg-header{background:#fff;padding:20px 24px;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,.1);margin-bottom:24px}.sp-bg-header h1{margin:0 0 6px;font-size:22px}.sp-bg-header p{margin:0;color:#666}.sp-pt-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:18px}.sp-pt-card{background:#fff;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,.1);padding:20px;position:relative;border:2px solid transparent;transition:border-color .2s}.sp-pt-card:hover{border-color:#c3d5f0}.sp-pt-card-header{display:flex;align-items:center;gap:12px;margin-bottom:14px}.sp-pt-icon{width:36px;height:36px;border-radius:8px;background:linear-gradient(135deg,#667eea,#764ba2);display:flex;align-items:center;justify-content:center;flex-shrink:0}.sp-pt-icon span{color:#fff;font-size:18px}.sp-pt-name{font-weight:600;font-size:15px;margin:0}.sp-pt-slug{font-size:11px;color:#999;margin:0}.sp-pt-stats{display:flex;gap:12px;margin-bottom:16px}.sp-pt-stat{flex:1;background:#f9f9f9;border-radius:6px;padding:10px;text-align:center}.sp-pt-stat-num{font-size:20px;font-weight:700;color:#2271b1;line-height:1}.sp-pt-stat-num.warn{color:#d63638}.sp-pt-stat-lbl{font-size:10px;color:#888;margin-top:3px}.sp-pt-progress-wrap{margin-bottom:12px;display:none}.sp-pt-progress-bar{height:8px;background:#e0e0e0;border-radius:4px;overflow:hidden}.sp-pt-progress-fill{height:100%;background:linear-gradient(90deg,#667eea,#764ba2);width:0;transition:width .3s}.sp-pt-progress-text{font-size:11px;color:#666;margin-top:4px}.sp-pt-results{max-height:160px;overflow-y:auto;font-size:12px;margin-bottom:12px;display:none}.sp-pt-result-row{display:flex;align-items:center;gap:6px;padding:3px 0;border-bottom:1px solid #f0f0f0}.sp-pt-result-row .ok{color:#46b450}.sp-pt-result-row .err{color:#d63638}.sp-pt-result-row .post-name{flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.sp-pt-options{background:#f9f9f9;border-radius:6px;padding:12px;margin-bottom:14px;display:none}.sp-pt-options label{display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer;margin-bottom:6px}.sp-pt-options label:last-child{margin-bottom:0}.sp-pt-options .opt-group{margin-bottom:8px;font-weight:600;font-size:11px;color:#555;text-transform:uppercase;letter-spacing:.5px}.sp-pt-field-opts{display:flex;gap:10px;flex-wrap:wrap}.sp-pt-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.sp-btn-generate{background:linear-gradient(135deg,#667eea,#764ba2);color:#fff;border:none;padding:8px 16px;border-radius:5px;cursor:pointer;font-size:13px;font-weight:600;display:flex;align-items:center;gap:6px}.sp-btn-generate:hover{background:linear-gradient(135deg,#5a6fd6,#6a4190)}.sp-btn-generate:disabled{opacity:.55;cursor:not-allowed}.sp-btn-toggle-opts{background:none;border:1px solid #ccc;color:#555;padding:7px 12px;border-radius:5px;cursor:pointer;font-size:12px}.sp-btn-toggle-opts:hover{background:#f0f0f0}.sp-btn-stop{background:#d63638;color:#fff;border:none;padding:8px 14px;border-radius:5px;cursor:pointer;font-size:13px;display:none}.sp-empty-state{color:#999;font-size:12px;font-style:italic}.sp-complete-badge{display:inline-flex;align-items:center;gap:5px;background:#d4edda;color:#155724;padding:4px 10px;border-radius:12px;font-size:11px;font-weight:600}');
?>
<div class="wrap seopigeon-bulk-generate">

<div class="sp-bg-header">
    <h1>&#9889; Bulk Generate SEO by Post Type</h1>
    <p>Generate SEO titles, meta descriptions, and focus keywords for all posts of a specific type at once.</p>
</div>

<div class="sp-pt-grid">
<?php foreach ($seopigeon_post_types as $seopigeon_pt):
    $seopigeon_s      = $seopigeon_stats[$seopigeon_pt->name];
    $seopigeon_pct_t  = $seopigeon_s['total'] ? round($seopigeon_s['has_title']  / $seopigeon_s['total'] * 100) : 0;
    $seopigeon_pct_d  = $seopigeon_s['total'] ? round($seopigeon_s['has_desc']   / $seopigeon_s['total'] * 100) : 0;
    $seopigeon_icons  = ['post'=>'dashicons-admin-post','page'=>'dashicons-admin-page','product'=>'dashicons-cart'];
    $seopigeon_icon   = $seopigeon_icons[$seopigeon_pt->name] ?? 'dashicons-category';
?>
<div class="sp-pt-card" id="card-<?php echo esc_attr($seopigeon_pt->name); ?>">
    <div class="sp-pt-card-header">
        <div class="sp-pt-icon"><span class="dashicons <?php echo esc_attr($seopigeon_icon); ?>"></span></div>
        <div>
            <p class="sp-pt-name"><?php echo esc_html($seopigeon_pt->label); ?></p>
            <p class="sp-pt-slug"><?php echo esc_html($seopigeon_pt->name); ?></p>
        </div>
    </div>

    <div class="sp-pt-stats">
        <div class="sp-pt-stat">
            <div class="sp-pt-stat-num"><?php echo esc_html($seopigeon_s['total']); ?></div>
            <div class="sp-pt-stat-lbl">Total Posts</div>
        </div>
        <div class="sp-pt-stat">
            <div class="sp-pt-stat-num"><?php echo esc_html($seopigeon_pct_t); ?>%</div>
            <div class="sp-pt-stat-lbl">Have Title</div>
        </div>
        <div class="sp-pt-stat">
            <div class="sp-pt-stat-num<?php echo $seopigeon_s['missing'] > 0 ? ' warn' : ''; ?>"><?php echo esc_html($seopigeon_s['missing']); ?></div>
            <div class="sp-pt-stat-lbl">Missing SEO</div>
        </div>
    </div>

    <?php if ($seopigeon_s['total'] === 0): ?>
        <p class="sp-empty-state">No published posts in this type.</p>
    <?php else: ?>

    <!-- Options panel (hidden by default) -->
    <div class="sp-pt-options" id="opts-<?php echo esc_attr($seopigeon_pt->name); ?>">
        <div class="opt-group">Fields to generate</div>
        <div class="sp-pt-field-opts">
            <label><input type="checkbox" class="field-chk" value="title" checked> SEO Title</label>
            <label><input type="checkbox" class="field-chk" value="desc" checked> Meta Description</label>
            <label><input type="checkbox" class="field-chk" value="keyword" checked> Keywords</label>
        </div>
        <div style="margin-top:10px">
            <div class="opt-group">Behaviour</div>
            <label><input type="radio" name="overwrite-<?php echo esc_attr($seopigeon_pt->name); ?>" value="skip" checked> Skip posts that already have SEO</label>
            <label><input type="radio" name="overwrite-<?php echo esc_attr($seopigeon_pt->name); ?>" value="overwrite"> Overwrite all (regenerate existing)</label>
        </div>
    </div>

    <!-- Progress -->
    <div class="sp-pt-progress-wrap" id="prog-wrap-<?php echo esc_attr($seopigeon_pt->name); ?>">
        <div class="sp-pt-progress-bar">
            <div class="sp-pt-progress-fill" id="prog-fill-<?php echo esc_attr($seopigeon_pt->name); ?>"></div>
        </div>
        <div class="sp-pt-progress-text" id="prog-text-<?php echo esc_attr($seopigeon_pt->name); ?>">Starting…</div>
    </div>

    <!-- Results -->
    <div class="sp-pt-results" id="results-<?php echo esc_attr($seopigeon_pt->name); ?>"></div>

    <!-- Actions -->
    <div class="sp-pt-actions">
        <button class="sp-btn-generate" data-pt="<?php echo esc_attr($seopigeon_pt->name); ?>" data-total="<?php echo esc_attr($seopigeon_s['total']); ?>">
            <span class="dashicons dashicons-superhero-alt" style="font-size:16px;width:16px;height:16px;margin-top:1px;"></span>
            Generate SEO
        </button>
        <button class="sp-btn-stop" id="stop-<?php echo esc_attr($seopigeon_pt->name); ?>" data-pt="<?php echo esc_attr($seopigeon_pt->name); ?>">&#9632; Stop</button>
        <button class="sp-btn-toggle-opts" data-pt="<?php echo esc_attr($seopigeon_pt->name); ?>">&#9881; Options</button>
        <span class="sp-complete-badge" id="done-<?php echo esc_attr($seopigeon_pt->name); ?>" style="display:none;">&#10003; Complete</span>
    </div>

    <?php endif; ?>
</div>
<?php endforeach; ?>
</div><!-- .sp-pt-grid -->

<?php
wp_enqueue_script('jquery');
wp_add_inline_script('jquery', '(function(){
    var nonce = ' . wp_json_encode($seopigeon_nonce) . ';
    var ajaxUrl = ' . wp_json_encode(admin_url('admin-ajax.php')) . ';');
?>
    var stopFlags = {};

    // Toggle options panel
    document.querySelectorAll('.sp-btn-toggle-opts').forEach(function(btn){
        btn.addEventListener('click', function(){
            var pt = this.dataset.pt;
            var opts = document.getElementById('opts-' + pt);
            if (opts) {
                var visible = opts.style.display === 'block';
                opts.style.display = visible ? 'none' : 'block';
                this.textContent = visible ? '⚙ Options' : '⚙ Hide Options';
            }
        });
    });

    // Stop buttons
    document.querySelectorAll('.sp-btn-stop').forEach(function(btn){
        btn.addEventListener('click', function(){
            stopFlags[this.dataset.pt] = true;
        });
    });

    // Generate buttons
    document.querySelectorAll('.sp-btn-generate').forEach(function(btn){
        btn.addEventListener('click', function(){
            var pt    = this.dataset.pt;
            var card  = document.getElementById('card-' + pt);
            var optsEl = document.getElementById('opts-' + pt);

            // Read fields
            var fields = [];
            card.querySelectorAll('.field-chk:checked').forEach(function(chk){ fields.push(chk.value); });
            if (!fields.length) { alert('Please select at least one field to generate.'); return; }

            // Read overwrite setting
            var overwriteEl = card.querySelector('input[name="overwrite-' + pt + '"]:checked');
            var skipExisting = !overwriteEl || overwriteEl.value === 'skip';

            startGeneration(pt, fields, skipExisting);
        });
    });

    function startGeneration(pt, fields, skipExisting) {
        var card      = document.getElementById('card-' + pt);
        var progWrap  = document.getElementById('prog-wrap-' + pt);
        var progFill  = document.getElementById('prog-fill-' + pt);
        var progText  = document.getElementById('prog-text-' + pt);
        var resultsEl = document.getElementById('results-' + pt);
        var genBtn    = card.querySelector('.sp-btn-generate');
        var stopBtn   = document.getElementById('stop-' + pt);
        var doneBadge = document.getElementById('done-' + pt);

        stopFlags[pt] = false;

        // UI: show progress, hide options
        progWrap.style.display  = 'block';
        resultsEl.style.display = 'block';
        resultsEl.innerHTML     = '';
        genBtn.disabled         = true;
        stopBtn.style.display   = 'inline-block';
        doneBadge.style.display = 'none';
        progFill.style.width    = '0%';
        progText.textContent    = 'Fetching posts…';

        // Step 1: Get post IDs
        var fd = new FormData();
        fd.append('action',        'seopigeon_get_posts_for_generation');
        fd.append('nonce',         nonce);
        fd.append('post_type',     pt);
        fd.append('skip_existing', skipExisting ? '1' : '0');
        fd.append('fields',        fields.join(','));

        fetch(ajaxUrl, { method:'POST', body: fd, credentials:'same-origin' })
            .then(function(r){ return r.json(); })
            .then(function(data){
                if (!data.success || !data.data || !data.data.post_ids) {
                    progText.textContent = 'Failed to get post list.';
                    genBtn.disabled = false;
                    stopBtn.style.display = 'none';
                    return;
                }
                var ids   = data.data.post_ids;
                var total = ids.length;
                if (total === 0) {
                    progFill.style.width = '100%';
                    progText.textContent = 'No posts need generation (all already have SEO).';
                    genBtn.disabled = false;
                    stopBtn.style.display = 'none';
                    doneBadge.style.display = 'inline-flex';
                    return;
                }
                progText.textContent = '0 / ' + total + ' processed';
                processNext(ids, 0, total, pt, fields, genBtn, stopBtn, doneBadge, progFill, progText, resultsEl);
            })
            .catch(function(err){
                progText.textContent = 'Network error: ' + err.message;
                genBtn.disabled = false;
                stopBtn.style.display = 'none';
            });
    }

    function processNext(ids, idx, total, pt, fields, genBtn, stopBtn, doneBadge, progFill, progText, resultsEl) {
        if (stopFlags[pt] || idx >= total) {
            genBtn.disabled = false;
            stopBtn.style.display = 'none';
            if (!stopFlags[pt]) {
                doneBadge.style.display = 'inline-flex';
                progText.textContent    = '✓ Done: ' + total + ' posts processed';
            } else {
                progText.textContent = 'Stopped at ' + idx + ' / ' + total;
            }
            return;
        }

        var postId = ids[idx];
        var fd = new FormData();
        fd.append('action',  'seopigeon_bulk_post_seo_generate');
        fd.append('nonce',   <?php echo wp_json_encode(wp_create_nonce('seopigeon_nonce')); ?>);
        fd.append('post_id', postId);
        fd.append('fields',  fields.join(','));

        fetch(ajaxUrl, { method:'POST', body: fd, credentials:'same-origin' })
            .then(function(r){ return r.json(); })
            .then(function(resp){
                var pct = Math.round((idx + 1) / total * 100);
                progFill.style.width = pct + '%';
                progText.textContent = (idx + 1) + ' / ' + total + ' processed';

                // Update admin bar balance in real time
                if (resp.success && resp.data && resp.data.credits_remaining != null && typeof window.seopigeonUpdateBalance === 'function') {
                    window.seopigeonUpdateBalance(resp.data.credits_remaining);
                }

                // Append result row
                var row = document.createElement('div');
                row.className = 'sp-pt-result-row';
                var ok = resp.success;
                var title = (resp.data && resp.data.post_title) ? resp.data.post_title : '#' + postId;

                if (ok) {
                    row.innerHTML = '<span class="ok">&#10003;</span><span class="post-name">' + escHtml(title) + '</span>';
                } else {
                    var msg = (resp.data && resp.data.message) ? resp.data.message : 'Error';
                    row.innerHTML = '<span class="err">&#10007;</span><span class="post-name">' + escHtml(title) + '</span><span style="color:#d63638;font-size:11px">' + escHtml(msg) + '</span>';
                }
                resultsEl.appendChild(row);
                resultsEl.scrollTop = resultsEl.scrollHeight;

                processNext(ids, idx + 1, total, pt, fields, genBtn, stopBtn, doneBadge, progFill, progText, resultsEl);
            })
            .catch(function(){
                // On network error, still advance
                var row = document.createElement('div');
                row.className = 'sp-pt-result-row';
                row.innerHTML = '<span class="err">&#10007;</span><span class="post-name">#' + postId + '</span><span style="color:#d63638;font-size:11px">Network error</span>';
                resultsEl.appendChild(row);
                processNext(ids, idx + 1, total, pt, fields, genBtn, stopBtn, doneBadge, progFill, progText, resultsEl);
            });
    }

    function escHtml(str) {
        return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }
})();');
?>
</div>
