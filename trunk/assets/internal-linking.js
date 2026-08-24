/**
 * Pigeon SEO - Internal Linking Suggestions
 */
(function($) {
    'use strict';
    if (typeof $ === 'undefined') return;

    function runInit() {
        try {
            if (typeof wp !== 'undefined' && wp.data && typeof wp.data.select === 'function') {
                try {
                    if (wp.data.select('core/editor') && wp.blockEditor && wp.hooks) {
                        initGutenbergLinking();
                        return;
                    }
                } catch (e) { /* core/editor not ready */ }
            }
            initClassicLinking();
        } catch (e) {
            console.warn('SeoPigeon Internal Linking:', e);
        }
    }

    function initInternalLinking() {
        try {
            if (typeof wp !== 'undefined' && wp.domReady && document.body) {
                wp.domReady(function() {
                    var isBlockEditor = document.getElementById('editor') || (document.body && document.body.classList.contains('block-editor-page'));
                    if (isBlockEditor && typeof wp.editPost === 'undefined') {
                        var attempts = 0;
                        var check = setInterval(function() {
                            if ((wp && wp.editPost) || attempts++ > 50) {
                                clearInterval(check);
                                runInit();
                            }
                        }, 100);
                    } else {
                        runInit();
                    }
                });
            } else {
                $(document).ready(runInit);
            }
        } catch (e) {
            console.warn('SeoPigeon init:', e);
        }
    }

    $(document).ready(function() {
        try { initInternalLinking(); } catch (e) { console.warn('SeoPigeon:', e); }
    });

    // =====================
    // Gutenberg Integration
    // =====================
    function initGutenbergLinking() {
        if (!wp.blockEditor || !wp.blockEditor.BlockControls || !wp.hooks) return;
        // Add sidebar panel
        wp.hooks.addFilter('editor.BlockEdit', 'seopigeon/internal-linking', function(BlockEdit) {
            return function(props) {
                // Check if this is a paragraph or heading block
                if (props.name === 'core/paragraph' || props.name === 'core/heading') {
                    // Add linking button to toolbar
                    return wp.element.createElement(
                        wp.element.Fragment,
                        {},
                        wp.element.createElement(BlockEdit, props),
                        wp.element.createElement(LinkingToolbar, { blockProps: props })
                    );
                }
                return wp.element.createElement(BlockEdit, props);
            };
        });

        // Add sidebar plugin
        if (wp.plugins && wp.editPost && wp.editPost.PluginSidebar) {
            registerSidebarPlugin();
        }
    }

    function LinkingToolbar(props) {
        var el = wp.element.createElement;
        var ToolbarButton = wp.components.ToolbarButton;
        
        return el(
            wp.blockEditor.BlockControls,
            { group: 'inline' },
            el(ToolbarButton, {
                icon: 'admin-links',
                label: 'Internal Linking Suggestions',
                onClick: function() {
                    showLinkingModal();
                }
            })
        );
    }

    function registerSidebarPlugin() {
        var registerPlugin = wp.plugins.registerPlugin;
        var PluginDocumentSettingPanel = wp.editPost.PluginDocumentSettingPanel;
        var el = wp.element.createElement;
        var Button = wp.components.Button;
        var TextControl = wp.components.TextControl;
        
        registerPlugin('seopigeon-internal-linking', {
            render: function() {
                return el(
                    PluginDocumentSettingPanel,
                    {
                        name: 'internal-linking',
                        title: 'Internal Linking',
                        icon: 'admin-links'
                    },
                    el(InternalLinkingPanel)
                );
            }
        });
    }

    function InternalLinkingPanel() {
        var el = wp.element.createElement;
        var useState = wp.element.useState;
        var Button = wp.components.Button;
        var TextControl = wp.components.TextControl;
        var Spinner = wp.components.Spinner;
        
        var _useState = useState('');
        var keyword = _useState[0];
        var setKeyword = _useState[1];
        
        var _useState2 = useState([]);
        var suggestions = _useState2[0];
        var setSuggestions = _useState2[1];
        
        var _useState3 = useState(false);
        var loading = _useState3[0];
        var setLoading = _useState3[1];
        
        var postId = wp.data.select('core/editor').getCurrentPostId();
        
        function searchLinks() {
            if (!keyword || keyword.length < 2) return;
            
            setLoading(true);
            
            wp.apiFetch({
                path: '/seopigeon/v1/internal-links',
                method: 'POST',
                data: {
                    keyword: keyword,
                    post_id: postId
                }
            }).then(function(response) {
                setSuggestions(response.suggestions || []);
                setLoading(false);
            }).catch(function() {
                setSuggestions([]);
                setLoading(false);
            });
        }
        
        function insertLink(url, title) {
            var content = wp.data.select('core/editor').getEditedPostContent();
            var newContent = content + '\n\n<a href="' + url + '">' + title + '</a>';
            wp.data.dispatch('core/editor').editPost({ content: newContent });
        }
        
        return el('div', { className: 'sp-internal-linking-panel' },
            el(TextControl, {
                label: 'Search for internal links',
                value: keyword,
                onChange: setKeyword,
                placeholder: 'Enter keyword...'
            }),
            el(Button, {
                isPrimary: true,
                onClick: searchLinks,
                disabled: loading || keyword.length < 2
            }, loading ? el(Spinner) : 'Search'),
            
            suggestions.length > 0 && el('div', { className: 'sp-linking-suggestions', style: { marginTop: '15px' } },
                el('h4', {}, 'Suggestions:'),
                el('ul', { style: { listStyle: 'none', margin: 0, padding: 0 } },
                    suggestions.map(function(item) {
                        return el('li', { 
                            key: item.id,
                            style: { 
                                padding: '10px', 
                                borderBottom: '1px solid #eee',
                                cursor: 'pointer'
                            },
                            onClick: function() { insertLink(item.url, item.title); }
                        },
                            el('strong', {}, item.title),
                            el('div', { style: { fontSize: '12px', color: '#666' } }, item.url),
                            item.excerpt && el('div', { style: { fontSize: '11px', color: '#999', marginTop: '5px' } }, item.excerpt)
                        );
                    })
                )
            ),
            
            suggestions.length === 0 && !loading && keyword.length >= 2 && 
                el('p', { style: { color: '#666', fontStyle: 'italic' } }, 'No suggestions found.')
        );
    }

    // =======================
    // Classic Editor Integration
    // =======================
    function initClassicLinking() {
        // Add button to TinyMCE toolbar
        if (typeof tinymce !== 'undefined') {
            tinymce.PluginManager.add('seopigeon_linking', function(editor, url) {
                editor.addButton('seopigeon_linking', {
                    text: '',
                    icon: 'link',
                    tooltip: 'Internal Linking Suggestions',
                    onclick: function() {
                        showClassicLinkingModal();
                    }
                });
            });
            
            // Add to toolbar
            tinymce.on('AddEditor', function(e) {
                var editor = e.editor;
                if (editor && editor.settings && editor.settings.toolbar) {
                    editor.settings.toolbar += ' | seopigeon_linking';
                }
            });
        }
        
        // Add metabox below content
        addClassicMetaBox();
    }

    function addClassicMetaBox() {
        var $metabox = $('\x3cdiv\x3e', {
            id: 'seopigeon-internal-linking',
            class: 'postbox'
        }).html(
            '\x3ch3\x3e\x3cspan class="dashicons dashicons-admin-links"\x3e\x3c/span\x3e Internal Linking Suggestions\x3c/h3\x3e' +
            '\x3cdiv class="inside"\x3e' +
                '\x3cdiv class="sp-linking-search"\x3e' +
                    '\x3cinput type="text" id="sp-linking-keyword" placeholder="Enter keyword to find internal links..." style="width: 70%; margin-right: 5px;"\x3e' +
                    '\x3cbutton type="button" class="button" id="sp-linking-search-btn"\x3eSearch\x3c/button\x3e' +
                '\x3c/div\x3e' +
                '\x3cdiv id="sp-linking-results" style="margin-top: 15px;"\x3e\x3c/div\x3e' +
            '\x3c/div\x3e'
        );
        
        // Insert after content editor (only if Classic Editor)
        if ($('#postdivrich').length) {
            $('#postdivrich').after($metabox);
        }
        
        // Bind events
        $('#sp-linking-search-btn').on('click', performClassicSearch);
        $('#sp-linking-keyword').on('keypress', function(e) {
            if (e.which === 13) performClassicSearch();
        });
    }

    function performClassicSearch() {
        var keyword = $('#sp-linking-keyword').val().trim();
        var postId = $('#post_ID').val();
        
        if (keyword.length < 2) {
            alert('Please enter at least 2 characters');
            return;
        }
        
        $('#sp-linking-results').html('\x3cp\x3eSearching...\x3c/p\x3e');
        
        $.ajax({
            url: seopigeon_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'seopigeon_get_internal_links',
                nonce: seopigeon_ajax.nonce,
                keyword: keyword,
                post_id: postId
            },
            success: function(response) {
                if (response.success && response.data.suggestions.length > 0) {
                    displayClassicResults(response.data.suggestions);
                } else {
                    $('#sp-linking-results').html('\x3cp style="color: #666; font-style: italic;"\x3eNo suggestions found.\x3c/p\x3e');
                }
            },
            error: function() {
                $('#sp-linking-results').html('\x3cp style="color: #dc3232;"\x3eError loading suggestions.\x3c/p\x3e');
            }
        });
    }

    function displayClassicResults(suggestions) {
        var html = '\x3cul style="list-style: none; margin: 0; padding: 0; max-height: 300px; overflow-y: auto;"\x3e';
        
        suggestions.forEach(function(item) {
            html += '\x3cli style="padding: 10px; border-bottom: 1px solid #eee;"\x3e' +
                '\x3cdiv style="font-weight: 600;"\x3e' + escapeHtml(item.title) + ' \x3cspan style="font-weight: normal; color: #666; font-size: 11px; text-transform: uppercase;"\x3e[' + item.type + ']\x3c/span\x3e\x3c/div\x3e' +
                '\x3cdiv style="font-size: 12px; color: #666;"\x3e' + escapeHtml(item.url) + '\x3c/div\x3e' +
                (item.excerpt ? '\x3cdiv style="font-size: 11px; color: #999; margin-top: 5px;"\x3e' + escapeHtml(item.excerpt) + '\x3c/div\x3e' : '') +
                '\x3cbutton type="button" class="button button-small sp-insert-link" ' +
                    'data-url="' + escapeHtml(item.url) + '" ' +
                    'data-title="' + escapeHtml(item.title) + '" ' +
                    'style="margin-top: 8px;"\x3eInsert Link\x3c/button\x3e' +
            '\x3c/li\x3e';
        });
        
        html += '\x3c/ul\x3e';
        
        $('#sp-linking-results').html(html);
        
        // Bind insert buttons
        $('.sp-insert-link').on('click', function() {
            var url = $(this).data('url');
            var title = $(this).data('title');
            insertLinkToEditor(url, title);
        });
    }

    function insertLinkToEditor(url, title) {
        // Try TinyMCE first
        if (typeof tinymce !== 'undefined' && tinymce.activeEditor) {
            tinymce.activeEditor.execCommand('mceInsertContent', false, 
                '\x3ca href="' + url + '"\x3e' + title + '\x3c/a\x3e');
        } else {
            // Fallback to textarea
            var $textarea = $('#content');
            var content = $textarea.val();
            $textarea.val(content + '\n\n\x3ca href="' + url + '"\x3e' + title + '\x3c/a\x3e');
        }
    }

    function showLinkingModal() {
        // Modal implementation for Gutenberg
        alert('Select text and use the link button, or search in the sidebar panel.');
    }

    function showClassicLinkingModal() {
        var $el = $('#seopigeon-internal-linking');
        if ($el.length && $el.offset()) {
            $('html, body').animate({ scrollTop: $el.offset().top - 50 }, 500);
        }
        $('#sp-linking-keyword').focus();
    }

    function escapeHtml(text) {
        if (!text) return '';
        return text
            .replace(/\x26/g, '\x26amp;')
            .replace(/\x3c/g, '\x26lt;')
            .replace(/\x3e/g, '\x26gt;')
            .replace(/"/g, '\x26quot;')
            .replace(/'/g, '\x26#039;');
    }

})(jQuery);
