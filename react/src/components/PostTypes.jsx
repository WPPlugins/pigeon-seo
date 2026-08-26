import React, { useState, useEffect } from 'react';
import { useParams, Link } from 'react-router-dom';
import { PageHead, Card, Field, SwitchRow, Toast, useToast, Loading } from './shell/ui';

const PostTypes = () => {
  const { postTypeName } = useParams();
  const isSingleView = !!postTypeName;

  const [postTypes, setPostTypes] = useState([]);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const { toast, showToast, clearToast } = useToast();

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

  const cardIntro = { margin: 0, padding: '12px 18px', fontSize: 12, color: 'var(--pg-light)' };

  if (loading) {
    return <Loading>Loading...</Loading>;
  }

  // Single post type view
  if (isSingleView && currentPostType && currentSettings) {
    return (
      <div>
        <PageHead
          title={`${currentPostType.label} Settings`}
          sub={`Configure SEO settings for ${currentPostType.label.toLowerCase()}.`}
          actions={
            <>
              {/* The sidebar submenu also reaches this screen, but the list is where
                  most people arrive from, so the way back stays on the page. */}
              <Link to="/post-types" className="pg-btn">← Back</Link>
              <button
                type="button"
                className="pg-btn pg-btn-primary"
                onClick={() => savePostTypeSettings(postTypeName)}
                disabled={saving}
              >
                {saving ? 'Saving…' : 'Save'}
              </button>
            </>
          }
        />

        <Card title="Search Appearance">
          <p style={cardIntro}>
            Determine how your {currentPostType.label.toLowerCase()} should appear in search results by default.
          </p>

          <SwitchRow
            title="Show in search results"
            note="Disabling this means posts will not be indexed."
            checked={currentSettings.showInSearch}
            onChange={(next) => updateSetting(postTypeName, 'showInSearch', next)}
          />
          <SwitchRow
            title="Enable SEO controls"
            note="Show or hide SEO meta box on individual posts."
            checked={currentSettings.enableSeoControls}
            onChange={(next) => updateSetting(postTypeName, 'enableSeoControls', next)}
          />

          <div className="pg-card-body" style={{ borderTop: '1px solid var(--pg-border)' }}>
            <Field label="SEO title">
              <div className="pg-row" style={{ gap: 8 }}>
                <input
                  type="text"
                  className="pg-input pg-input-mono"
                  value={currentSettings.seoTitle || ''}
                  onChange={(e) => updateSetting(postTypeName, 'seoTitle', e.target.value)}
                  placeholder="%post_title% %sep% %site_name%"
                />
                <button
                  type="button"
                  className="pg-btn pg-btn-sm"
                  style={{ flexShrink: 0 }}
                  onClick={(e) => openVariablePicker(e, 'seoTitle')}
                >
                  + Insert
                </button>
              </div>
              {currentSettings.seoTitle?.match(/%\w+%/g) && (
                <div className="pg-row" style={{ flexWrap: 'wrap', gap: 4, marginTop: 8 }}>
                  {currentSettings.seoTitle.match(/%\w+%/g).map((tag, i) => (
                    <span key={i} className="pg-chip">{tag}</span>
                  ))}
                </div>
              )}
            </Field>

            <Field label="Meta description">
              <button
                type="button"
                className="pg-btn pg-btn-sm"
                style={{ marginBottom: 8 }}
                onClick={(e) => openVariablePicker(e, 'metaDescription')}
              >
                + Insert variable
              </button>
              <textarea
                className="pg-textarea pg-input-mono"
                style={{ minHeight: 84, resize: 'vertical' }}
                value={currentSettings.metaDescription || ''}
                onChange={(e) => updateSetting(postTypeName, 'metaDescription', e.target.value)}
                placeholder="Enter default meta description..."
              />
            </Field>
          </div>
        </Card>

        <Card title="Social Media Appearance">
          <p style={cardIntro}>
            Determine how your {currentPostType.label.toLowerCase()} should appear on social media by default.
          </p>

          <div className="pg-card-body" style={{ borderTop: '1px solid var(--pg-border)' }}>
            <Field label="Social title">
              <button
                type="button"
                className="pg-btn pg-btn-sm"
                style={{ marginBottom: 8 }}
                onClick={(e) => openVariablePicker(e, 'socialTitle')}
              >
                + Insert variable
              </button>
              <input
                type="text"
                className="pg-input pg-input-mono"
                value={currentSettings.socialTitle || ''}
                onChange={(e) => updateSetting(postTypeName, 'socialTitle', e.target.value)}
                placeholder="%post_title%"
              />
            </Field>

            <Field label="Social description">
              <button
                type="button"
                className="pg-btn pg-btn-sm"
                style={{ marginBottom: 8 }}
                onClick={(e) => openVariablePicker(e, 'socialDescription')}
              >
                + Insert variable
              </button>
              <textarea
                className="pg-textarea pg-input-mono"
                style={{ minHeight: 70, resize: 'vertical' }}
                value={currentSettings.socialDescription || ''}
                onChange={(e) => updateSetting(postTypeName, 'socialDescription', e.target.value)}
                placeholder="%post_excerpt%"
              />
            </Field>

            <Field label="Social image" note="Recommended: 1200x675px">
              {currentSettings.socialImage ? (
                <div className="pg-row" style={{ gap: 12 }}>
                  <img
                    src={currentSettings.socialImage}
                    alt=""
                    style={{ width: 160, height: 90, objectFit: 'cover', borderRadius: 10, border: '1px solid var(--pg-border)' }}
                  />
                  <button type="button" className="pg-btn pg-btn-sm" onClick={() => openMediaLibrary('socialImage')}>
                    Change image
                  </button>
                </div>
              ) : (
                <button type="button" className="pg-btn" onClick={() => openMediaLibrary('socialImage')}>
                  Choose image
                </button>
              )}
            </Field>
          </div>
        </Card>

        <Card title="Schema">
          <p style={cardIntro}>
            Determine how your {currentPostType.label.toLowerCase()} should be described in Schema.org markup.
          </p>

          <div className="pg-card-body pg-grid-2" style={{ borderTop: '1px solid var(--pg-border)' }}>
            <Field label={postTypeName === 'product' ? 'Product Schema' : 'Page type'}>
              <select
                className="pg-select"
                value={currentSettings.schemaType || (postTypeName === 'product' ? 'Product' : 'WebPage')}
                onChange={(e) => updateSetting(postTypeName, 'schemaType', e.target.value)}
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
            </Field>
            <Field label="Article type">
              <select
                className="pg-select"
                value={currentSettings.articleType || 'Article'}
                onChange={(e) => updateSetting(postTypeName, 'articleType', e.target.value)}
              >
                <option value="Article">Article</option>
                <option value="BlogPosting">Blog Post</option>
                <option value="NewsArticle">News Article</option>
                <option value="ScholarlyArticle">Scholarly Article</option>
                <option value="TechArticle">Tech Article</option>
              </select>
            </Field>
          </div>
        </Card>

        {/* Variable Picker */}
        {variablePicker.isOpen && (
          <>
            <div style={{ position: 'fixed', inset: 0, zIndex: 999 }} onClick={() => setVariablePicker({ isOpen: false, targetField: null, position: { x: 0, y: 0 } })} />
            <div style={{
              position: 'fixed', left: variablePicker.position.x, top: variablePicker.position.y,
              background: 'var(--pg-surface)', borderRadius: 'var(--pg-r-card)', border: '1px solid var(--pg-border)',
              boxShadow: 'var(--pg-shadow-menu)', zIndex: 1000,
              minWidth: 280, maxHeight: 300, overflowY: 'auto',
            }}>
              <div className="pg-micro" style={{ padding: '10px 14px', borderBottom: '1px solid var(--pg-border)', background: 'var(--pg-subtle)' }}>
                Insert variable
              </div>
              {availableVariables.map((variable, index) => (
                <button
                  key={index}
                  type="button"
                  onClick={() => insertVariable(variable)}
                  style={{
                    display: 'block', width: '100%', textAlign: 'left',
                    padding: '9px 14px', background: 'none', border: 'none',
                    borderTop: index === 0 ? 'none' : '1px solid var(--pg-border)', cursor: 'pointer',
                  }}
                  onMouseEnter={e => e.currentTarget.style.background = 'var(--pg-subtle)'}
                  onMouseLeave={e => e.currentTarget.style.background = 'none'}
                >
                  <div style={{ fontSize: 13, fontWeight: 700, color: 'var(--pg-ink)' }}>{variable.label}</div>
                  <div style={{ fontSize: 11.5, color: 'var(--pg-light)', marginTop: 2 }}>{variable.description}</div>
                  <code className="pg-mono" style={{ fontSize: 11, color: 'var(--pg-secondary)', display: 'block', marginTop: 2 }}>{variable.key}</code>
                </button>
              ))}
            </div>
          </>
        )}

        <Toast toast={toast} onDone={clearToast} />
      </div>
    );
  }

  /*
   * List view. The whole row is the link, so the Edit affordance on the right is
   * a plain span — a button inside an anchor would be nested interactive markup.
   */
  const PostTypeRow = ({ pt }) => (
    <Link
      to={`/post-types/${pt.name}`}
      className="pg-row"
      style={{
        gap: 12, padding: '13px 18px',
        borderTop: '1px solid var(--pg-border)',
        textDecoration: 'none', color: 'inherit',
      }}
    >
      <div style={{ minWidth: 0 }}>
        <div style={{ fontSize: 13, fontWeight: 700 }}>{pt.label}</div>
        <div style={{ fontSize: 11.5, color: 'var(--pg-light)', marginTop: 2 }}>
          <code className="pg-mono">{pt.name}</code> · {(pt.count || 0).toLocaleString()} items
        </div>
      </div>
      <div className="pg-row" style={{ marginLeft: 'auto', gap: 10 }}>
        <span className={`pg-pill ${postTypeSettings[pt.name]?.showInSearch ? 'pg-pill-green' : 'pg-pill-grey'}`}>
          {postTypeSettings[pt.name]?.showInSearch ? 'Indexed' : 'No-index'}
        </span>
        <span className="pg-btn pg-btn-sm">Edit</span>
      </div>
    </Link>
  );

  return (
    <div>
      <PageHead title="Post Types" sub="Select a post type to configure its SEO settings." />

      {defaultPostTypes.length > 0 && (
        <Card title="Default">
          {defaultPostTypes.map(pt => <PostTypeRow key={pt.name} pt={pt} />)}
        </Card>
      )}

      {customPostTypes.length > 0 && (
        <Card title="Custom">
          {customPostTypes.map(pt => <PostTypeRow key={pt.name} pt={pt} />)}
        </Card>
      )}

      <Toast toast={toast} onDone={clearToast} />
    </div>
  );
};

export default PostTypes;
