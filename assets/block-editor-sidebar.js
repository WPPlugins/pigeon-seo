/**
 * Pigeon SEO - Block Editor Plugin Sidebar
 * Adds a visible sidebar panel in Gutenberg (traditional meta boxes may be hidden)
 * Access via: top-right ⋮ menu → Pigeon SEO, or sidebar icon
 */
(function (wp) {
  if (!wp.plugins || !wp.element) return;

  var el = wp.element.createElement;
  var registerPlugin = wp.plugins.registerPlugin;
  var editPost = wp.editPost || wp.editor;
  var PluginSidebar = editPost && editPost.PluginSidebar;
  var PluginSidebarMoreMenuItem = editPost && editPost.PluginSidebarMoreMenuItem;

  if (!PluginSidebar) return;

  registerPlugin('seopigeon-sidebar', {
    render: function () {
      return el(
        wp.element.Fragment,
        {},
        PluginSidebarMoreMenuItem && el(
          PluginSidebarMoreMenuItem,
          { target: 'seopigeon-sidebar' },
          'Pigeon SEO'
        ),
        el(
          PluginSidebar,
          {
            name: 'seopigeon-sidebar',
            icon: 'search',
            title: 'Pigeon SEO',
          },
          el(
            'div',
            {
              id: 'seopigeon-meta-root',
              className: 'seopigeon-block-editor-sidebar',
              style: { minHeight: '400px', padding: '16px' },
            },
            el('div', { style: { padding: '20px', color: '#666' } }, 'Loading Pigeon SEO...')
          )
        )
      );
    },
  });
})(window.wp);
