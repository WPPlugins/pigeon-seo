(function() {
    'use strict';

    // Tab Switching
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
    
    // ── SEO Variable Chips ──────────────────────────────────────────────
    const spVars = {
        '{site_title}': spMetaTemplateData.siteTitle,
        '{page_title}': spMetaTemplateData.postTitle,
        '{sep}':        ' | ',
        '{tagline}':    spMetaTemplateData.tagline,
        '{year}':       spMetaTemplateData.year,
        '{month}':      spMetaTemplateData.month,
    };

    const spChipLabels = {
        '{site_title}': 'Site Title',
        '{page_title}': 'Page Title',
        '{sep}':        'Separator',
        '{tagline}':    'Tagline',
        '{year}':       'Year',
        '{month}':      'Month',
    };

    function resolveVars(str) {
        return Object.entries(spVars).reduce(function (s, kv) {
            return s.split(kv[0]).join(kv[1]);
        }, str);
    }

    // ── Chip Input System ─────────────────────────────────────────────
    function createChipEl(varTag) {
        var span = document.createElement('span');
        span.className = 'sp-chip';
        span.contentEditable = 'false';
        span.dataset.var = varTag;
        span.textContent = spChipLabels[varTag] || varTag;
        return span;
    }

    function chipInput_parse(rawStr) {
        var frag = document.createDocumentFragment();
        var parts = rawStr.split(/(\{[a-z_]+\})/g);
        parts.forEach(function (part) {
            if (spChipLabels[part]) {
                frag.appendChild(createChipEl(part));
            } else if (part) {
                frag.appendChild(document.createTextNode(part));
            }
        });
        return frag;
    }

    function chipInput_serialize(editorEl) {
        var raw = '';
        editorEl.childNodes.forEach(function (node) {
            if (node.nodeType === Node.TEXT_NODE) {
                raw += node.textContent;
            } else if (node.nodeType === Node.ELEMENT_NODE) {
                if (node.classList && node.classList.contains('sp-chip')) {
                    raw += node.dataset.var || node.textContent;
                } else if (node.tagName !== 'BR') {
                    raw += node.textContent;
                }
            }
        });
        return raw;
    }

    function chipInput_setRaw(editorEl, rawStr) {
        editorEl.innerHTML = '';
        editorEl.appendChild(chipInput_parse(rawStr || ''));
    }

    function chipInput_insertChip(editorEl, varTag) {
        editorEl.focus();
        var chip = createChipEl(varTag);
        var sel = window.getSelection();
        if (sel && sel.rangeCount > 0 && editorEl.contains(sel.getRangeAt(0).commonAncestorContainer)) {
            var range = sel.getRangeAt(0);
            range.deleteContents();
            range.insertNode(chip);
            range.setStartAfter(chip);
            range.setEndAfter(chip);
            sel.removeAllRanges();
            sel.addRange(range);
        } else {
            editorEl.appendChild(chip);
        }
        editorEl.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function chipInput_init(editorEl, rawInput) {
        if (!editorEl || !rawInput) return;
        var _supressing = false;

        // Render initial value
        chipInput_setRaw(editorEl, rawInput.value);

        // Editor changes → sync raw input → trigger existing updateField listeners
        editorEl.addEventListener('input', function () {
            _supressing = true;
            rawInput.value = chipInput_serialize(editorEl);
            rawInput.dispatchEvent(new Event('input', { bubbles: true }));
            _supressing = false;
        });

        // Prevent newlines in single-line fields (title)
        if (!editorEl.classList.contains('seopigeon-textarea')) {
            editorEl.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') { e.preventDefault(); }
            });
        }

        // Raw input changed externally (e.g. AI generation) → re-render editor
        rawInput.addEventListener('input', function () {
            if (_supressing) return;
            chipInput_setRaw(editorEl, rawInput.value);
        });
    }

    // Init chip editors
    chipInput_init(
        document.getElementById('seopigeon-title-editor'),
        document.getElementById('seopigeon-title')
    );
    chipInput_init(
        document.getElementById('seopigeon-description-editor'),
        document.getElementById('seopigeon-description')
    );

    // Insert chip when var-chip button is clicked
    document.querySelectorAll('.seopigeon-var-chip').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var varTag   = this.dataset.var;
            var targetId = this.closest('.seopigeon-vars-bar').dataset.target;
            var editorEl = document.getElementById(targetId);
            if (!editorEl) return;
            chipInput_insertChip(editorEl, varTag);
        });
    });

    // Character Counters & Progress Bars
    function updateField(input, counterId, progressId, statusId, badgeId, min, max) {
        const length = resolveVars(input.value).length;
        const counter = document.getElementById(counterId);
        const progress = document.getElementById(progressId);
        const statusEl = document.getElementById(statusId);
        const badgeEl = badgeId ? document.getElementById(badgeId) : null;
        
        if (counter) counter.textContent = length;
        if (progress) {
            progress.style.width = Math.min(100, (length / max) * 100) + '%';
            progress.className = 'seopigeon-progress-fill';
            if (length >= min && length <= max) {
                progress.classList.add('success');
            } else if (length > max) {
                progress.classList.add('error');
            } else {
                progress.classList.add('warning');
            }
        }
        
        if (statusEl) {
            statusEl.className = 'seopigeon-field-status';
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
            badgeEl.className = 'seopigeon-badge';
            if (length >= min && length <= max) {
                badgeEl.classList.add('success');
                badgeEl.textContent = 'Perfect';
            } else if (length > 0) {
                badgeEl.classList.add('warning');
                badgeEl.textContent = 'Needs work';
            } else {
                badgeEl.classList.add('error');
                badgeEl.textContent = 'Missing';
            }
        }
        
        // Update preview (resolve variables so the user sees the rendered result)
        const previewId = input.dataset.preview;
        if (previewId) {
            const previewEl = document.getElementById(previewId);
            if (previewEl) {
                const raw = input.value;
                previewEl.textContent = raw
                    ? resolveVars(raw)
                    : (previewId === 'preview-title'
                        ? spMetaTemplateData.postTitle
                        : 'Enter a meta description to see how it will appear in search results...');
            }
        }
        
        // Sync social previews when General tab fields change
        if (input.id === 'seopigeon-title' || input.id === 'seopigeon-description') {
            syncSocialPreviews();
        }
    }
    
    // Sync Social inputs and previews with General tab values
    function syncSocialPreviews() {
        const seoTitle = titleInput ? resolveVars(titleInput.value) : '';
        const seoDesc  = descInput  ? resolveVars(descInput.value)  : '';
        const postTitle = spMetaTemplateData.postTitle;
        
        // OG inputs
        const ogTitleInput = document.getElementById('seopigeon-og-title');
        const ogDescInput = document.getElementById('seopigeon-og-description');
        const ogPreviewTitle = document.getElementById('og-preview-title');
        const ogPreviewDesc = document.getElementById('og-preview-desc');
        
        // Twitter inputs
        const twTitleInput = document.getElementById('seopigeon-twitter-title');
        const twDescInput = document.getElementById('seopigeon-twitter-description');
        const twPreviewTitle = document.getElementById('twitter-preview-title');
        const twPreviewDesc = document.getElementById('twitter-preview-desc');
        
        // Only update OG inputs if user hasn't entered custom values
        if (ogTitleInput && !ogTitleInput.dataset.userEdited && seoTitle) {
            ogTitleInput.value = seoTitle;
        }
        if (ogDescInput && !ogDescInput.dataset.userEdited && seoDesc) {
            ogDescInput.value = seoDesc;
        }
        
        // Update OG preview (fallback chain: OG input > SEO Title/Desc > Post title/Default)
        if (ogPreviewTitle) {
            const ogTitleVal = ogTitleInput ? ogTitleInput.value : '';
            ogPreviewTitle.textContent = ogTitleVal || seoTitle || postTitle;
        }
        if (ogPreviewDesc) {
            const ogDescVal = ogDescInput ? ogDescInput.value : '';
            ogPreviewDesc.textContent = ogDescVal || seoDesc || 'Description will appear here...';
        }
        
        // Only update Twitter inputs if user hasn't entered custom values
        if (twTitleInput && !twTitleInput.dataset.userEdited && seoTitle) {
            twTitleInput.value = seoTitle;
        }
        if (twDescInput && !twDescInput.dataset.userEdited && seoDesc) {
            twDescInput.value = seoDesc;
        }
        
        // Update Twitter preview (fallback chain: Twitter input > OG input > SEO Title/Desc > Post title/Default)
        if (twPreviewTitle) {
            const twTitleVal = twTitleInput ? twTitleInput.value : '';
            const ogTitleVal = ogTitleInput ? ogTitleInput.value : '';
            twPreviewTitle.textContent = twTitleVal || ogTitleVal || seoTitle || postTitle;
        }
        if (twPreviewDesc) {
            const twDescVal = twDescInput ? twDescInput.value : '';
            const ogDescVal = ogDescInput ? ogDescInput.value : '';
            twPreviewDesc.textContent = twDescVal || ogDescVal || seoDesc || 'Description will appear here...';
        }
    }
    
    /**
     * What Premium adds, said once and properly.
     *
     * This used to print a sentence beside the button and take it away again
     * after eight seconds — easy to miss, and it pushed the field it sat next
     * to. A dialog says the same thing where the reader is looking, and stays
     * until they dismiss it.
     */
    const PREMIUM_AI_FEATURES = [
        'SEO titles and meta descriptions written for you',
        'Focus keyword suggestions from the post itself',
        'Social titles and descriptions in the same pass',
        'Alt text for images that have none',
        'The same buttons in the bulk editor, across every post at once',
    ];

    let aiModal = null;

    function closeAiModal() {
        if (aiModal) {
            aiModal.remove();
            aiModal = null;
            document.removeEventListener('keydown', onAiModalKey);
        }
    }

    function onAiModalKey(event) {
        if (event.key === 'Escape') {
            closeAiModal();
        }
    }

    function showAiUpgradeModal() {
        closeAiModal();

        const overlay = document.createElement('div');
        overlay.className = 'seopigeon-modal-overlay';
        overlay.addEventListener('click', (event) => {
            if (event.target === overlay) closeAiModal();
        });

        const dialog = document.createElement('div');
        dialog.className = 'seopigeon-modal';
        dialog.setAttribute('role', 'dialog');
        dialog.setAttribute('aria-modal', 'true');
        dialog.setAttribute('aria-label', 'AI generation is a Pigeon SEO Premium feature');

        const head = document.createElement('div');
        head.className = 'seopigeon-modal-head';

        const pill = document.createElement('span');
        pill.className = 'seopigeon-modal-pill';
        pill.textContent = 'PRO';

        const title = document.createElement('strong');
        title.textContent = 'Generate with AI';

        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'seopigeon-modal-x';
        close.setAttribute('aria-label', 'Close');
        close.textContent = '\u00d7';
        close.addEventListener('click', closeAiModal);

        head.appendChild(pill);
        head.appendChild(title);
        head.appendChild(close);

        const body = document.createElement('div');
        body.className = 'seopigeon-modal-body';

        const lead = document.createElement('p');
        lead.className = 'seopigeon-modal-lead';
        lead.textContent = spMetaTemplateData.aiLockedMessage;

        const list = document.createElement('ul');
        list.className = 'seopigeon-modal-list';

        PREMIUM_AI_FEATURES.forEach((feature) => {
            const item = document.createElement('li');
            item.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" width="13" height="13" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>';
            item.appendChild(document.createTextNode(feature));
            list.appendChild(item);
        });

        const actions = document.createElement('div');
        actions.className = 'seopigeon-modal-actions';

        const notNow = document.createElement('button');
        notNow.type = 'button';
        notNow.className = 'seopigeon-modal-btn';
        notNow.textContent = 'Not now';
        notNow.addEventListener('click', closeAiModal);

        const upgrade = document.createElement('a');
        upgrade.className = 'seopigeon-modal-btn seopigeon-modal-btn--primary';
        upgrade.href = spMetaTemplateData.aiUpgradeUrl;
        upgrade.target = '_blank';
        upgrade.rel = 'noopener noreferrer';
        upgrade.textContent = spMetaTemplateData.aiUpgradeLabel;

        actions.appendChild(notNow);
        actions.appendChild(upgrade);

        body.appendChild(lead);
        body.appendChild(list);
        body.appendChild(actions);

        dialog.appendChild(head);
        dialog.appendChild(body);
        overlay.appendChild(dialog);
        document.body.appendChild(overlay);

        aiModal = overlay;
        document.addEventListener('keydown', onAiModalKey);
        close.focus();
    }

    // AI Generation
    const aiButtons = metaBox ? metaBox.querySelectorAll('.seopigeon-ai-btn') : [];
    
    aiButtons.forEach(btn => {
        if (!spMetaTemplateData.aiEnabled) {
            btn.classList.add('seopigeon-ai-btn--locked');
            btn.title = spMetaTemplateData.aiLockedMessage;

            // A padlock, so the button says what it is before it is pressed.
            if (spMetaTemplateData.lockIconHtml && !btn.querySelector('.seopigeon-lock-icon')) {
                btn.insertAdjacentHTML('beforeend', ' ' + spMetaTemplateData.lockIconHtml);
            }
        }

        btn.addEventListener('click', function() {
            // Generation lives in Premium; this build carries no endpoint to ask.
            showAiUpgradeModal();
        });
    });

    // Image Upload
    function initImageUpload(buttonId, inputId, removeId, previewId, thumbId) {
        const button = document.getElementById(buttonId);
        const input = document.getElementById(inputId);
        const remove = document.getElementById(removeId);
        const preview = document.getElementById(previewId);
        const thumb = thumbId ? document.getElementById(thumbId) : null;
        const placeholderSvg = '<svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#D1D5DB" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>';

        if (!button || !input) return;

        let mediaUploader;

        button.addEventListener('click', function(e) {
            e.preventDefault();

            if (mediaUploader) {
                mediaUploader.open();
                return;
            }

            mediaUploader = wp.media({
                title: 'Select Image',
                button: { text: 'Use this image' },
                multiple: false
            });

            mediaUploader.on('select', function() {
                const attachment = mediaUploader.state().get('selection').first().toJSON();
                input.value = attachment.url;
                if (preview) {
                    preview.style.backgroundImage = 'url(' + attachment.url + ')';
                    preview.innerHTML = '';
                }
                if (thumb) {
                    thumb.style.backgroundImage = 'url(' + attachment.url + ')';
                    thumb.innerHTML = '';
                }
                if (remove) remove.style.display = 'inline-block';
            });

            mediaUploader.open();
        });

        if (remove) {
            remove.addEventListener('click', function() {
                input.value = '';
                if (preview) {
                    preview.style.backgroundImage = '';
                    preview.innerHTML = '<svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#D1D5DB" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>';
                }
                if (thumb) {
                    thumb.style.backgroundImage = '';
                    thumb.innerHTML = placeholderSvg;
                }
                remove.style.display = 'none';
            });
        }
    }

    initImageUpload('upload-og-image', 'seopigeon-og-image', 'remove-og-image', 'og-preview-image', 'og-image-thumb');
    initImageUpload('upload-twitter-image', 'seopigeon-twitter-image', 'remove-twitter-image', 'twitter-preview-image', 'twitter-image-thumb');
    
    // Keyword Tags Management
    const keywordTagsContainer = document.getElementById('keyword-tags-container');
    const focusKeywordField = document.getElementById('focus-keyword-field');
    const focusKeywordInput = document.getElementById('seopigeon-focus-keyword');
    const keywordManualInput = document.getElementById('keyword-manual-input');
    
    // Function to get primary keyword for AI generation
    function getPrimaryKeyword() {
        const keywords = focusKeywordInput ? focusKeywordInput.value.split(',').map(k => k.trim()).filter(k => k.length > 0) : [];
        return keywords[0] || '';
    }
    
    // Function to render keyword tags
    function renderKeywordTags() {
        if (!keywordTagsContainer || !focusKeywordInput) return;
        
        const keywords = focusKeywordInput.value.split(',').map(k => k.trim()).filter(k => k.length > 0);
        
        // Update field styling based on whether keywords exist
        if (keywords.length > 0) {
            focusKeywordField?.classList.add('set');
        } else {
            focusKeywordField?.classList.remove('set');
        }
        
        // Clear container
        keywordTagsContainer.innerHTML = '';
        
        // Render tags
        keywords.forEach((keyword, index) => {
            const isPrimary = index === 0;
            const tag = document.createElement('div');
            tag.className = `seopigeon-keyword-tag ${isPrimary ? 'primary' : 'secondary'}`;
            
            const text = document.createElement('span');
            text.className = 'tag-text';
            text.textContent = keyword;
            
            const removeBtn = document.createElement('span');
            removeBtn.className = 'tag-remove';
            removeBtn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>';
            removeBtn.addEventListener('click', () => removeKeyword(index));
            
            tag.appendChild(text);
            tag.appendChild(removeBtn);
            keywordTagsContainer.appendChild(tag);
        });
    }
    
    // Function to remove a keyword
    function removeKeyword(index) {
        if (!focusKeywordInput) return;
        
        const keywords = focusKeywordInput.value.split(',').map(k => k.trim()).filter(k => k.length > 0);
        keywords.splice(index, 1);
        
        // Update input value
        focusKeywordInput.value = keywords.join(', ');
        
        // Re-render tags
        renderKeywordTags();
        
        // Trigger SEO score update
        focusKeywordInput.dispatchEvent(new Event('input'));
    }
    
    // Function to set keywords (used by AI generation)
    function setKeywords(keywordsText) {
        if (!focusKeywordInput) return;
        
        focusKeywordInput.value = keywordsText;
        renderKeywordTags();
        focusKeywordInput.dispatchEvent(new Event('input'));
    }
    
    // Function to add keyword(s) from manual input
    function addKeywords(inputText) {
        if (!focusKeywordInput || !inputText.trim()) return;
        
        // Split by comma and clean up
        const newKeywords = inputText.split(',').map(k => k.trim()).filter(k => k.length > 0);
        if (newKeywords.length === 0) return;
        
        // Get existing keywords
        const existingKeywords = focusKeywordInput.value.split(',').map(k => k.trim()).filter(k => k.length > 0);
        
        // Add new unique keywords (avoid duplicates)
        newKeywords.forEach(kw => {
            if (!existingKeywords.includes(kw)) {
                existingKeywords.push(kw);
            }
        });
        
        // Update input value
        focusKeywordInput.value = existingKeywords.join(', ');
        
        // Re-render tags
        renderKeywordTags();
        
        // Trigger SEO score update
        focusKeywordInput.dispatchEvent(new Event('input'));
    }
    
    // Handle manual input - Enter key
    if (keywordManualInput) {
        keywordManualInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                addKeywords(this.value);
                this.value = '';
            }
        });
    }
    
    // Click on wrapper to focus input
    const keywordTagsWrapper = document.querySelector('.seopigeon-keyword-tags-wrapper');
    if (keywordTagsWrapper) {
        keywordTagsWrapper.addEventListener('click', function(e) {
            if (e.target === this || e.target.classList.contains('seopigeon-keyword-tags-container')) {
                keywordManualInput?.focus();
            }
        });
    }
    
    // Initial render
    renderKeywordTags();
    
    // Real-time SEO Score Calculator
    const titleInput = document.getElementById('seopigeon-title');
    const descInput = document.getElementById('seopigeon-description');
    const seoScoreFill = document.getElementById('seo-score-fill');
    const seoScoreBadge = document.getElementById('seo-score-badge');
    
    function calculateSEOScore() {
        let score = 0;

        // Title: 50–70 chars → +33 points
        if (titleInput) {
            const titleLen = resolveVars(titleInput.value).length;
            if (titleLen >= 50 && titleLen <= 70) {
                score += 33;
            }
        }

        // Description: 150–180 chars → +33 points
        if (descInput) {
            const descLen = resolveVars(descInput.value).length;
            if (descLen >= 150 && descLen <= 180) {
                score += 33;
            }
        }

        // Focus keyword set → +34 points
        const focusKeywordRaw = focusKeywordInput ? focusKeywordInput.value.trim() : '';
        if (focusKeywordRaw.length > 0) {
            score += 34;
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
        seoScoreFill.className = 'seopigeon-seo-score-fill';
        if (score >= 67) {
            seoScoreFill.classList.add('good');
        } else if (score >= 34) {
            seoScoreFill.classList.add('medium');
        } else {
            seoScoreFill.classList.add('poor');
        }

        // Same bands and wording as Premium's panel.
        let statusText;
        if (score >= 67) {
            statusText = 'Good';
        } else if (score >= 34) {
            statusText = 'Fair';
        } else {
            statusText = 'Poor';
        }
        seoScoreBadge.textContent = statusText + ' \u00b7 ' + score;
        seoScoreBadge.className = 'seopigeon-seo-score-badge';
        if (score >= 67) {
            seoScoreBadge.classList.add('good');
        } else if (score >= 34) {
            seoScoreBadge.classList.add('medium');
        } else {
            seoScoreBadge.classList.add('poor');
        }
    }
    
    // Attach listeners to update score in real-time
    if (focusKeywordInput) {
        focusKeywordInput.addEventListener('input', function() {
            renderKeywordTags();
            calculateSEOScore();
        });
    }
    if (titleInput) {
        titleInput.addEventListener('input', function() {
            updateField(this, 'title-counter', 'title-progress', 'title-status', 'title-badge', 50, 70);
            calculateSEOScore();
        });
    }
    if (descInput) {
        descInput.addEventListener('input', function() {
            updateField(this, 'desc-counter', 'desc-progress', 'desc-status', 'desc-badge', 150, 180);
            calculateSEOScore();
        });
    }
    
    // Attach listeners for Social tab inputs
    const ogTitleInputEl = document.getElementById('seopigeon-og-title');
    const ogDescInputEl = document.getElementById('seopigeon-og-description');
    const twitterTitleInputEl = document.getElementById('seopigeon-twitter-title');
    const twitterDescInputEl = document.getElementById('seopigeon-twitter-description');
    
    // Mark as user-edited when they type in social fields
    if (ogTitleInputEl) {
        ogTitleInputEl.addEventListener('input', function() {
            ogTitleInputEl.dataset.userEdited = 'true';
            syncSocialPreviews();
        });
    }
    if (ogDescInputEl) {
        ogDescInputEl.addEventListener('input', function() {
            ogDescInputEl.dataset.userEdited = 'true';
            syncSocialPreviews();
        });
    }
    if (twitterTitleInputEl) {
        twitterTitleInputEl.addEventListener('input', function() {
            twitterTitleInputEl.dataset.userEdited = 'true';
            syncSocialPreviews();
        });
    }
    if (twitterDescInputEl) {
        twitterDescInputEl.addEventListener('input', function() {
            twitterDescInputEl.dataset.userEdited = 'true';
            syncSocialPreviews();
        });
    }
    
    // Initial score calculation and social sync
    calculateSEOScore();
    syncSocialPreviews();
})();
