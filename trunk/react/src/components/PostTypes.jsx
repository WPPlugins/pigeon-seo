import React, { useState, useEffect } from 'react';
import { useParams, Link } from 'react-router-dom';

const PostTypes = () => {
  const { postTypeName } = useParams();
  const isSingleView = !!postTypeName;

  const [postTypes, setPostTypes] = useState([]);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [toast, setToast] = useState({ show: false, message: '', type: 'success' });

  const [variablePicker, setVariablePicker] = useState({
    isOpen: false,
    targetField: null,
    position: { x: 0, y: 0 }
  });

  const availableVariables = [
    { key: '%post_title%', label: 'Title', description: 'The title of the post' },
    { key: '%site_name%', label: 'Site Title', description: 'Your site name' },
    { key: '%sep%', label: 'Separator', description: 'Separator character' },
    { key: '%post_date%', label: 'Date', description: 'Publication date' },
    { key: '%post_excerpt%', label: 'Excerpt', description: 'Post excerpt' },
    { key: '%category%', label: 'Category', description: 'First category' },
    { key: '%author%', label: 'Author', description: 'Author name' }
  ];

  const schemaTypes = [
    { value: 'WebPage', label: 'Web Page' },
    { value: 'ItemPage', label: 'Item Page' },
    { value: 'AboutPage', label: 'About Page' },
    { value: 'ContactPage', label: 'Contact Page' },
    { value: 'FAQPage', label: 'FAQ Page' },
    { value: 'QAPage', label: 'QA Page' },
    { value: 'ProfilePage', label: 'Profile Page' },
    { value: 'CollectionPage', label: 'Collection Page' },
    { value: 'Article', label: 'Article' },
    { value: 'BlogPosting', label: 'Blog Post' },
    { value: 'NewsArticle', label: 'News Article' },
    { value: 'Product', label: 'Product' },
    { value: 'Book', label: 'Book' },
    { value: 'Movie', label: 'Movie' },
    { value: 'Event', label: 'Event' },
    { value: 'Course', label: 'Course' },
    { value: 'SoftwareApplication', label: 'Software' },
    { value: 'Vehicle', label: 'Vehicle' },
    { value: 'RealEstateListing', label: 'Real Estate' },
    { value: 'JobPosting', label: 'Job Posting' },
    { value: 'Recipe', label: 'Recipe' },
    { value: 'HowTo', label: 'How To' }
  ];

  const productSchemaTypes = [
    { value: 'Product', label: 'Product' },
    { value: 'Book', label: 'Book' },
    { value: 'Movie', label: 'Movie' },
    { value: 'MusicRecording', label: 'Music' },
    { value: 'VideoGame', label: 'Video Game' },
    { value: 'SoftwareApplication', label: 'Software' },
    { value: 'MobileApplication', label: 'Mobile App' },
    { value: 'Vehicle', label: 'Vehicle' },
    { value: 'RealEstateListing', label: 'Real Estate' },
    { value: 'IndividualProduct', label: 'Individual Product' },
    { value: 'ProductGroup', label: 'Product Group' },
    { value: 'SomeProducts', label: 'Some Products' }
  ];

  const [postTypeSettings, setPostTypeSettings] = useState({});

  useEffect(() => {
    loadPostTypes();
  }, []);

  const showToast = (message, type = 'success') => {
    setToast({ show: true, message, type });
    setTimeout(() => setToast({ show: false, message: '', type: 'success' }), 3000);
  };

  const loadPostTypes = async () => {
    try {
      const response = await fetch(`${window.seopigeonData?.restUrl || '/wp-json/seopigeon/v1/'}post-types`, {
        headers: { 'X-WP-Nonce': window.seopigeonData?.nonce || '' }
      });
      if (response.ok) {
        const data = await response.json();
        setPostTypes(data);
        const settings = {};
        data.forEach(pt => {
          settings[pt.name] = {
            showInSearch: pt.settings?.showInSearch ?? true,
            seoTitle: pt.settings?.seoTitle || '%post_title% %sep% %site_name%',
            metaDescription: pt.settings?.metaDescription || '',
            socialImage: pt.settings?.socialImage || '',
            socialTitle: pt.settings?.socialTitle || '%post_title%',
            socialDescription: pt.settings?.socialDescription || '%post_excerpt%',
            schemaType: pt.settings?.schemaType || 'WebPage',
            articleType: pt.settings?.articleType || 'Article',
            enableSeoControls: pt.settings?.enableSeoControls ?? true
          };
        });
        setPostTypeSettings(settings);
      } else {
        showToast('Failed to load post types', 'error');
      }
    } catch (error) {
      console.error('Failed to load post types:', error);
      showToast('Failed to load post types', 'error');
    } finally {
      setLoading(false);
    }
  };

  const updateSetting = (postType, field, value) => {
    setPostTypeSettings(prev => ({
      ...prev,
      [postType]: { ...prev[postType], [field]: value }
    }));
  };

  const savePostTypeSettings = async (postTypeName) => {
    setSaving(true);
    try {
      const response = await fetch(
        `${window.seopigeonData?.restUrl || '/wp-json/seopigeon/v1/'}post-types/${postTypeName}/settings`,
        {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-WP-Nonce': window.seopigeonData?.nonce || ''
          },
          body: JSON.stringify(postTypeSettings[postTypeName])
        }
      );
      if (response.ok) {
        showToast('Settings saved successfully');
      } else {
        showToast('Failed to save settings', 'error');
      }
    } catch (error) {
      console.error('Failed to save settings:', error);
      showToast('Failed to save settings', 'error');
    } finally {
      setSaving(false);
    }
  };

  const openVariablePicker = (e, field) => {
    const rect = e.target.getBoundingClientRect();
    setVariablePicker({ isOpen: true, targetField: field, position: { x: rect.left, y: rect.bottom + 8 } });
  };

  const insertVariable = (variable) => {
    if (!variablePicker.targetField || !postTypeName) return;
    const currentValue = postTypeSettings[postTypeName][variablePicker.targetField] || '';
    updateSetting(postTypeName, variablePicker.targetField, (currentValue + ' ' + variable.key).trim());
    setVariablePicker({ isOpen: false, targetField: null, position: { x: 0, y: 0 } });
  };

  const openMediaLibrary = (field) => {
    if (!window.wp || !window.wp.media) return;
    const mediaUploader = window.wp.media({
      title: 'Select Social Image',
      button: { text: 'Use this image' },
      multiple: false
    });
    mediaUploader.on('select', () => {
      const attachment = mediaUploader.state().get('selection').first().toJSON();
      updateSetting(postTypeName, field, attachment.url);
    });
    mediaUploader.open();
  };

  const currentPostType = postTypes.find(pt => pt.name === postTypeName);
  const currentSettings = postTypeName ? postTypeSettings[postTypeName] : null;
  const defaultPostTypes = postTypes.filter(pt => ['post', 'page'].includes(pt.name));
  const customPostTypes = postTypes.filter(pt => !['post', 'page'].includes(pt.name));

  // Shared styles
  const card = {
    background: '#fff',
    borderRadius: 12,
    border: '1px solid #F0F0F5',
    boxShadow: '0 2px 8px rgba(0,0,0,0.05)',
    padding: 24,
    marginBottom: 24,
  };

  const sectionTitle = {
    fontSize: 16,
    fontWeight: 600,
    color: '#1E1E2E',
    margin: '0 0 6px 0',
  };

  const sectionSubtitle = {
    fontSize: 13,
    color: '#64748B',
    margin: '0 0 20px 0',
    lineHeight: 1.6,
  };

  const labelStyle = {
    display: 'block',
    fontSize: 13,
    fontWeight: 600,
    color: '#1E293B',
    marginBottom: 8,
  };

  const inputStyle = {
    width: '100%',
    padding: '10px 12px',
    border: '1px solid #E2E8F0',
    borderRadius: 6,
    fontSize: 13,
    color: '#1E293B',
    outline: 'none',
    background: '#fff',
    boxSizing: 'border-box',
  };

  const textareaStyle = {
    ...inputStyle,
    minHeight: 100,
    resize: 'vertical',
  };

  const selectStyle = {
    ...inputStyle,
    cursor: 'pointer',
  };

  const btnSecondary = {
    background: '#F1F5F9',
    color: '#1E293B',
    border: '1px solid #E2E8F0',
    borderRadius: 6,
    padding: '8px 14px',
    fontSize: 12,
    fontWeight: 500,
    cursor: 'pointer',
    whiteSpace: 'nowrap',
  };

  const btnPrimary = (disabled) => ({
    background: disabled ? '#93C5FD' : '#3B82F6',
    color: '#fff',
    border: 'none',
    borderRadius: 6,
    padding: '10px 24px',
    fontSize: 13,
    fontWeight: 600,
    cursor: disabled ? 'not-allowed' : 'pointer',
    display: 'inline-flex',
    alignItems: 'center',
    gap: 8,
    opacity: disabled ? 0.7 : 1,
  });

  if (loading) {
    return (
      <div style={{ display: 'flex', justifyContent: 'center', alignItems: 'center', height: 200, color: '#64748B', fontSize: 14 }}>
        Loading...
      </div>
    );
  }

  // Single post type view
  if (isSingleView && currentPostType && currentSettings) {
    return (
      <div style={{ maxWidth: 860 }}>
        {/* Header */}
        <div style={{ display: 'flex', alignItems: 'flex-start', justifyContent: 'space-between', marginBottom: 28 }}>
          <div>
            <h1 style={{ fontSize: 26, fontWeight: 700, color: '#1E1E2E', margin: '0 0 8px 0' }}>
              {currentPostType.label} Settings
            </h1>
            <p style={{ fontSize: 15, color: '#64748B', margin: 0 }}>
              Configure SEO settings for {currentPostType.label.toLowerCase()}.
            </p>
          </div>
          <Link
            to="/post-types"
            style={{
              padding: '8px 16px',
              background: '#F1F5F9',
              border: '1px solid #E2E8F0',
              borderRadius: 6,
              fontSize: 13,
              color: '#1E293B',
              textDecoration: 'none',
              whiteSpace: 'nowrap',
              flexShrink: 0,
            }}
          >
            ← Back
          </Link>
        </div>

        {/* Search Appearance */}
        <div style={card}>
          <h3 style={sectionTitle}>Search Appearance</h3>
          <p style={sectionSubtitle}>
            Determine how your {currentPostType.label.toLowerCase()} should appear in search results by default.
          </p>

          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 32 }}>
            <div style={{ display: 'flex', flexDirection: 'column', gap: 20 }}>
              {/* Show in search */}
              <div style={{ display: 'flex', alignItems: 'flex-start', justifyContent: 'space-between', gap: 16 }}>
                <div>
                  <div style={{ fontSize: 13, fontWeight: 600, color: '#1E293B', marginBottom: 4 }}>Show in search results</div>
                  <div style={{ fontSize: 12, color: '#64748B', lineHeight: 1.5 }}>Disabling this means posts will not be indexed.</div>
                </div>
                <label style={{ position: 'relative', display: 'inline-flex', alignItems: 'center', cursor: 'pointer', flexShrink: 0 }}>
                  <input
                    type="checkbox"
                    checked={currentSettings.showInSearch}
                    onChange={(e) => updateSetting(postTypeName, 'showInSearch', e.target.checked)}
                    style={{ position: 'absolute', opacity: 0, width: 0, height: 0 }}
                  />
                  <div style={{
                    width: 44, height: 24, borderRadius: 12,
                    background: currentSettings.showInSearch ? '#3B82F6' : '#CBD5E1',
                    transition: 'background 0.2s',
                    position: 'relative',
                  }}>
                    <div style={{
                      position: 'absolute', top: 2,
                      left: currentSettings.showInSearch ? 22 : 2,
                      width: 20, height: 20,
                      borderRadius: '50%', background: '#fff',
                      transition: 'left 0.2s',
                      boxShadow: '0 1px 3px rgba(0,0,0,0.2)',
                    }} />
                  </div>
                </label>
              </div>

              {/* Enable SEO controls */}
              <div style={{ display: 'flex', alignItems: 'flex-start', justifyContent: 'space-between', gap: 16 }}>
                <div>
                  <div style={{ fontSize: 13, fontWeight: 600, color: '#1E293B', marginBottom: 4 }}>Enable SEO controls</div>
                  <div style={{ fontSize: 12, color: '#64748B', lineHeight: 1.5 }}>Show or hide SEO meta box on individual posts.</div>
                </div>
                <label style={{ position: 'relative', display: 'inline-flex', alignItems: 'center', cursor: 'pointer', flexShrink: 0 }}>
                  <input
                    type="checkbox"
                    checked={currentSettings.enableSeoControls}
                    onChange={(e) => updateSetting(postTypeName, 'enableSeoControls', e.target.checked)}
                    style={{ position: 'absolute', opacity: 0, width: 0, height: 0 }}
                  />
                  <div style={{
                    width: 44, height: 24, borderRadius: 12,
                    background: currentSettings.enableSeoControls ? '#3B82F6' : '#CBD5E1',
                    transition: 'background 0.2s',
                    position: 'relative',
                  }}>
                    <div style={{
                      position: 'absolute', top: 2,
                      left: currentSettings.enableSeoControls ? 22 : 2,
                      width: 20, height: 20,
                      borderRadius: '50%', background: '#fff',
                      transition: 'left 0.2s',
                      boxShadow: '0 1px 3px rgba(0,0,0,0.2)',
                    }} />
                  </div>
                </label>
              </div>
            </div>

            <div style={{ display: 'flex', flexDirection: 'column', gap: 20 }}>
              {/* SEO Title */}
              <div>
                <label style={labelStyle}>SEO title</label>
                <div style={{ display: 'flex', gap: 8 }}>
                  <input
                    type="text"
                    value={currentSettings.seoTitle || ''}
                    onChange={(e) => updateSetting(postTypeName, 'seoTitle', e.target.value)}
                    style={{ ...inputStyle, flex: 1 }}
                    placeholder="%post_title% %sep% %site_name%"
                  />
                  <button onClick={(e) => openVariablePicker(e, 'seoTitle')} style={btnSecondary}>
                    + Insert
                  </button>
                </div>
                {currentSettings.seoTitle?.match(/%\w+%/g) && (
                  <div style={{ display: 'flex', flexWrap: 'wrap', gap: 4, marginTop: 8 }}>
                    {currentSettings.seoTitle.match(/%\w+%/g).map((tag, i) => (
                      <span key={i} style={{ padding: '2px 8px', background: '#EFF6FF', color: '#3B82F6', fontSize: 11, borderRadius: 4, fontFamily: 'monospace' }}>
                        {tag}
                      </span>
                    ))}
                  </div>
                )}
              </div>

              {/* Meta Description */}
              <div>
                <label style={labelStyle}>Meta description</label>
                <button onClick={(e) => openVariablePicker(e, 'metaDescription')} style={{ ...btnSecondary, marginBottom: 8, display: 'inline-flex' }}>
                  + Insert variable
                </button>
                <textarea
                  value={currentSettings.metaDescription || ''}
                  onChange={(e) => updateSetting(postTypeName, 'metaDescription', e.target.value)}
                  style={textareaStyle}
                  placeholder="Enter default meta description..."
                />
              </div>
            </div>
          </div>
        </div>

        {/* Social Media */}
        <div style={card}>
          <h3 style={sectionTitle}>Social Media Appearance</h3>
          <p style={sectionSubtitle}>
            Determine how your {currentPostType.label.toLowerCase()} should appear on social media by default.
          </p>

          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 32 }}>
            <div>
              <label style={labelStyle}>Social image</label>
              {!currentSettings.socialImage ? (
                <div
                  onClick={() => openMediaLibrary('socialImage')}
                  style={{
                    border: '2px dashed #E2E8F0', borderRadius: 8, padding: '40px 20px',
                    textAlign: 'center', background: '#F8F9FB', cursor: 'pointer',
                  }}
                >
                  <svg style={{ margin: '0 auto 8px', display: 'block' }} width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" strokeWidth="1.5">
                    <rect x="3" y="3" width="18" height="18" rx="2"/>
                    <circle cx="8.5" cy="8.5" r="1.5"/>
                    <path d="M21 15l-5-5L5 21"/>
                  </svg>
                  <div style={{ fontSize: 12, color: '#94A3B8' }}>Recommended: 1200x675px</div>
                </div>
              ) : (
                <div>
                  <div style={{ width: '100%', maxWidth: 400, height: 200, backgroundImage: `url(${currentSettings.socialImage})`, backgroundSize: 'cover', backgroundPosition: 'center', borderRadius: 8, marginBottom: 8 }} />
                  <button onClick={() => openMediaLibrary('socialImage')} style={btnSecondary}>Change image</button>
                </div>
              )}
            </div>

            <div style={{ display: 'flex', flexDirection: 'column', gap: 20 }}>
              <div>
                <label style={labelStyle}>Social title</label>
                <button onClick={(e) => openVariablePicker(e, 'socialTitle')} style={{ ...btnSecondary, marginBottom: 8, display: 'inline-flex' }}>
                  + Insert variable
                </button>
                <input
                  type="text"
                  value={currentSettings.socialTitle || ''}
                  onChange={(e) => updateSetting(postTypeName, 'socialTitle', e.target.value)}
                  style={inputStyle}
                  placeholder="%post_title%"
                />
              </div>
              <div>
                <label style={labelStyle}>Social description</label>
                <button onClick={(e) => openVariablePicker(e, 'socialDescription')} style={{ ...btnSecondary, marginBottom: 8, display: 'inline-flex' }}>
                  + Insert variable
                </button>
                <textarea
                  value={currentSettings.socialDescription || ''}
                  onChange={(e) => updateSetting(postTypeName, 'socialDescription', e.target.value)}
                  style={{ ...textareaStyle, minHeight: 80 }}
                  placeholder="%post_excerpt%"
                />
              </div>
            </div>
          </div>
        </div>

        {/* Schema */}
        <div style={card}>
          <h3 style={sectionTitle}>Schema</h3>
          <p style={sectionSubtitle}>
            Determine how your {currentPostType.label.toLowerCase()} should be described in Schema.org markup.
          </p>

          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 20, maxWidth: 560 }}>
            <div>
              <label style={labelStyle}>
                {postTypeName === 'product' ? 'Product Schema' : 'Page type'}
              </label>
              <select
                value={currentSettings.schemaType || (postTypeName === 'product' ? 'Product' : 'WebPage')}
                onChange={(e) => updateSetting(postTypeName, 'schemaType', e.target.value)}
                style={selectStyle}
              >
                {postTypeName === 'product' ? (
                  <>
                    <optgroup label="Product Types">
                      {productSchemaTypes.map(type => <option key={type.value} value={type.value}>{type.label}</option>)}
                    </optgroup>
                    <optgroup label="Other Types">
                      {schemaTypes.filter(t => !productSchemaTypes.find(p => p.value === t.value)).map(type => (
                        <option key={type.value} value={type.value}>{type.label}</option>
                      ))}
                    </optgroup>
                  </>
                ) : (
                  schemaTypes.map(type => <option key={type.value} value={type.value}>{type.label}</option>)
                )}
              </select>
            </div>
            <div>
              <label style={labelStyle}>Article type</label>
              <select
                value={currentSettings.articleType || 'Article'}
                onChange={(e) => updateSetting(postTypeName, 'articleType', e.target.value)}
                style={selectStyle}
              >
                <option value="Article">Article</option>
                <option value="BlogPosting">Blog Post</option>
                <option value="NewsArticle">News Article</option>
                <option value="ScholarlyArticle">Scholarly Article</option>
                <option value="TechArticle">Tech Article</option>
              </select>
            </div>
          </div>
        </div>

        {/* Save */}
        <div style={{ display: 'flex', justifyContent: 'flex-end', paddingTop: 4 }}>
          <button onClick={() => savePostTypeSettings(postTypeName)} disabled={saving} style={btnPrimary(saving)}>
            {saving ? <><span>⟳</span> Saving...</> : 'Save Changes'}
          </button>
        </div>

        {/* Variable Picker */}
        {variablePicker.isOpen && (
          <>
            <div style={{ position: 'fixed', inset: 0, zIndex: 999 }} onClick={() => setVariablePicker({ isOpen: false, targetField: null, position: { x: 0, y: 0 } })} />
            <div style={{
              position: 'fixed', left: variablePicker.position.x, top: variablePicker.position.y,
              background: '#fff', borderRadius: 8, border: '1px solid #E2E8F0',
              boxShadow: '0 8px 24px rgba(0,0,0,0.12)', zIndex: 1000,
              minWidth: 280, maxHeight: 300, overflowY: 'auto',
            }}>
              <div style={{ padding: '12px 16px', borderBottom: '1px solid #F0F0F5', fontSize: 12, fontWeight: 600, color: '#64748B', textTransform: 'uppercase', letterSpacing: '0.05em', background: '#F8F9FB' }}>
                Insert variable
              </div>
              {availableVariables.map((variable, index) => (
                <div
                  key={index}
                  onClick={() => insertVariable(variable)}
                  style={{ padding: '10px 16px', borderBottom: '1px solid #F8F9FB', cursor: 'pointer' }}
                  onMouseEnter={e => e.currentTarget.style.background = '#F8F9FB'}
                  onMouseLeave={e => e.currentTarget.style.background = ''}
                >
                  <div style={{ fontSize: 13, fontWeight: 600, color: '#1E293B' }}>{variable.label}</div>
                  <div style={{ fontSize: 11, color: '#94A3B8', marginTop: 2 }}>{variable.description}</div>
                  <code style={{ fontSize: 11, color: '#3B82F6', fontFamily: 'monospace', display: 'block', marginTop: 2 }}>{variable.key}</code>
                </div>
              ))}
            </div>
          </>
        )}

        {/* Toast */}
        {toast.show && (
          <div style={{
            position: 'fixed', bottom: 24, right: 24,
            padding: '12px 20px', borderRadius: 8,
            boxShadow: '0 4px 16px rgba(0,0,0,0.12)',
            display: 'flex', alignItems: 'center', gap: 10,
            zIndex: 9999, color: '#fff', fontSize: 13, fontWeight: 500,
            background: toast.type === 'error' ? '#EF4444' : '#22C55E',
          }}>
            {toast.type === 'error' ? '✕' : '✓'} {toast.message}
          </div>
        )}
      </div>
    );
  }

  // List view
  const PostTypeCard = ({ pt }) => (
    <Link
      to={`/post-types/${pt.name}`}
      style={{
        display: 'flex', alignItems: 'center', gap: 16,
        padding: 20, background: '#fff',
        border: '1px solid #F0F0F5', borderRadius: 12,
        boxShadow: '0 2px 8px rgba(0,0,0,0.05)',
        textDecoration: 'none', color: 'inherit',
        transition: 'box-shadow 0.2s, transform 0.15s',
      }}
      onMouseEnter={e => { e.currentTarget.style.boxShadow = '0 4px 16px rgba(0,0,0,0.10)'; e.currentTarget.style.transform = 'translateY(-1px)'; }}
      onMouseLeave={e => { e.currentTarget.style.boxShadow = '0 2px 8px rgba(0,0,0,0.05)'; e.currentTarget.style.transform = 'translateY(0)'; }}
    >
      <div style={{
        width: 44, height: 44, borderRadius: 22,
        background: pt.name === 'post' ? '#EDE9FE' : pt.name === 'page' ? '#FEF3C7' : '#DCFCE7',
        display: 'flex', alignItems: 'center', justifyContent: 'center',
        fontSize: 20, flexShrink: 0,
      }}>
        {pt.name === 'post' ? '📝' : pt.name === 'page' ? '📄' : '📦'}
      </div>
      <div style={{ flex: 1 }}>
        <div style={{ fontSize: 14, fontWeight: 600, color: '#1E293B', marginBottom: 2 }}>{pt.label}</div>
        <div style={{ fontSize: 12, color: '#64748B' }}>{(pt.count || 0).toLocaleString()} items</div>
      </div>
      <div style={{ display: 'flex', alignItems: 'center', gap: 6 }}>
        <div style={{
          width: 8, height: 8, borderRadius: '50%',
          background: postTypeSettings[pt.name]?.showInSearch ? '#22C55E' : '#EF4444',
        }} />
        <span style={{ fontSize: 11, color: '#94A3B8' }}>
          {postTypeSettings[pt.name]?.showInSearch ? 'Indexed' : 'No-index'}
        </span>
      </div>
    </Link>
  );

  return (
    <div style={{ display: 'flex', flexDirection: 'column', gap: 0 }}>
      <div style={{ marginBottom: 28 }}>
        <h1 style={{ fontSize: 26, fontWeight: 700, color: '#1E1E2E', margin: '0 0 8px 0' }}>Post Types</h1>
        <p style={{ fontSize: 15, color: '#64748B', margin: 0 }}>Select a post type to configure its SEO settings.</p>
      </div>

      {defaultPostTypes.length > 0 && (
        <div style={{ marginBottom: 28 }}>
          <div style={{ fontSize: 11, fontWeight: 600, color: '#94A3B8', textTransform: 'uppercase', letterSpacing: '0.08em', marginBottom: 12 }}>Default</div>
          <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: 16 }}>
            {defaultPostTypes.map(pt => <PostTypeCard key={pt.name} pt={pt} />)}
          </div>
        </div>
      )}

      {customPostTypes.length > 0 && (
        <div>
          <div style={{ fontSize: 11, fontWeight: 600, color: '#94A3B8', textTransform: 'uppercase', letterSpacing: '0.08em', marginBottom: 12 }}>Custom</div>
          <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: 16 }}>
            {customPostTypes.map(pt => <PostTypeCard key={pt.name} pt={pt} />)}
          </div>
        </div>
      )}
    </div>
  );
};

export default PostTypes;
