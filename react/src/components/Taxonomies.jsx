import React, { useState, useEffect } from 'react';
import { useParams, Link } from 'react-router-dom';

const Taxonomies = () => {
  const { taxonomyName } = useParams();
  const isSingleView = !!taxonomyName;

  const [taxonomies, setTaxonomies] = useState([]);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [toast, setToast] = useState({ show: false, message: '', type: 'success' });

  const [variablePicker, setVariablePicker] = useState({
    isOpen: false,
    targetField: null,
    position: { x: 0, y: 0 }
  });

  const availableVariables = [
    { key: '%term_name%', label: 'Term Name', description: 'The name of the term/category' },
    { key: '%term_description%', label: 'Term Description', description: 'The description of the term' },
    { key: '%site_name%', label: 'Site Title', description: 'Your site name' },
    { key: '%sep%', label: 'Separator', description: 'Separator character' },
    { key: '%taxonomy%', label: 'Taxonomy', description: 'Taxonomy name (Category/Tag)' }
  ];

  const schemaTypes = [
    { value: 'CollectionPage', label: 'Collection Page' },
    { value: 'WebPage', label: 'Web Page' },
    { value: 'ItemList', label: 'Item List' },
    { value: 'FAQPage', label: 'FAQ Page' },
    { value: 'AboutPage', label: 'About Page' }
  ];

  const [taxonomySettings, setTaxonomySettings] = useState({});

  useEffect(() => {
    loadTaxonomies();
  }, []);

  const showToast = (message, type = 'success') => {
    setToast({ show: true, message, type });
    setTimeout(() => setToast({ show: false, message: '', type: 'success' }), 3000);
  };

  const loadTaxonomies = async () => {
    try {
      const response = await fetch(`${window.seopigeonData?.restUrl || '/wp-json/seopigeon/v1/'}taxonomies`, {
        headers: { 'X-WP-Nonce': window.seopigeonData?.nonce || '' }
      });
      if (response.ok) {
        const data = await response.json();
        const availableTaxonomies = data.availableTaxonomies || [];
        setTaxonomies(availableTaxonomies);
        const settings = {};
        availableTaxonomies.forEach(tax => {
          settings[tax.name] = {
            showInSearch: tax.settings?.showInSearch ?? true,
            seoTitle: tax.settings?.seoTitle || '%term_name% %sep% %site_name%',
            metaDescription: tax.settings?.metaDescription || '%term_description%',
            socialImage: tax.settings?.socialImage || '',
            socialTitle: tax.settings?.socialTitle || '%term_name%',
            socialDescription: tax.settings?.socialDescription || '%term_description%',
            schemaType: tax.settings?.schemaType || 'CollectionPage',
            enableSeoControls: tax.settings?.enableSeoControls ?? true
          };
        });
        setTaxonomySettings(settings);
      } else {
        showToast('Failed to load taxonomies', 'error');
      }
    } catch (error) {
      console.error('Failed to load taxonomies:', error);
      showToast('Failed to load taxonomies', 'error');
    } finally {
      setLoading(false);
    }
  };

  const updateSetting = (taxonomy, field, value) => {
    setTaxonomySettings(prev => ({
      ...prev,
      [taxonomy]: { ...prev[taxonomy], [field]: value }
    }));
  };

  const saveTaxonomySettings = async (taxonomyName) => {
    setSaving(true);
    try {
      const response = await fetch(
        `${window.seopigeonData?.restUrl || '/wp-json/seopigeon/v1/'}taxonomies/${taxonomyName}/settings`,
        {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-WP-Nonce': window.seopigeonData?.nonce || ''
          },
          body: JSON.stringify(taxonomySettings[taxonomyName])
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
    if (!variablePicker.targetField || !taxonomyName) return;
    const currentValue = taxonomySettings[taxonomyName][variablePicker.targetField] || '';
    updateSetting(taxonomyName, variablePicker.targetField, (currentValue + ' ' + variable.key).trim());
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
      updateSetting(taxonomyName, field, attachment.url);
    });
    mediaUploader.open();
  };

  const currentTaxonomy = taxonomies.find(t => t.name === taxonomyName);
  const currentSettings = taxonomyName ? taxonomySettings[taxonomyName] : null;
  const defaultTaxonomies = taxonomies.filter(t => ['category', 'post_tag'].includes(t.name));
  const customTaxonomies = taxonomies.filter(t => !['category', 'post_tag'].includes(t.name));

  const getTaxonomyIcon = (name) => {
    if (name === 'category') return '📁';
    if (name === 'post_tag') return '🏷️';
    if (name === 'product_cat') return '📦';
    if (name === 'product_tag') return '🏷️';
    return '📂';
  };

  const getTaxonomyBg = (name) => {
    if (name === 'category') return '#EDE9FE';
    if (name === 'post_tag') return '#FEF3C7';
    return '#DCFCE7';
  };

  // Shared styles
  const card = {
    background: '#fff',
    borderRadius: 12,
    border: '1px solid #F0F0F5',
    boxShadow: '0 2px 8px rgba(0,0,0,0.05)',
    padding: 24,
    marginBottom: 24,
  };

  const sectionTitle = { fontSize: 16, fontWeight: 600, color: '#1E1E2E', margin: '0 0 6px 0' };
  const sectionSubtitle = { fontSize: 13, color: '#64748B', margin: '0 0 20px 0', lineHeight: 1.6 };
  const labelStyle = { display: 'block', fontSize: 13, fontWeight: 600, color: '#1E293B', marginBottom: 8 };

  const inputStyle = {
    width: '100%', padding: '10px 12px',
    border: '1px solid #E2E8F0', borderRadius: 6,
    fontSize: 13, color: '#1E293B', outline: 'none', background: '#fff', boxSizing: 'border-box',
  };

  const textareaStyle = { ...inputStyle, minHeight: 100, resize: 'vertical' };
  const selectStyle = { ...inputStyle, cursor: 'pointer' };

  const btnSecondary = {
    background: '#F1F5F9', color: '#1E293B', border: '1px solid #E2E8F0',
    borderRadius: 6, padding: '8px 14px', fontSize: 12, fontWeight: 500, cursor: 'pointer',
  };

  const btnPrimary = (disabled) => ({
    background: disabled ? '#93C5FD' : '#3B82F6',
    color: '#fff', border: 'none', borderRadius: 6, padding: '10px 24px',
    fontSize: 13, fontWeight: 600, cursor: disabled ? 'not-allowed' : 'pointer',
    display: 'inline-flex', alignItems: 'center', gap: 8, opacity: disabled ? 0.7 : 1,
  });

  if (loading) {
    return (
      <div style={{ display: 'flex', justifyContent: 'center', alignItems: 'center', height: 200, color: '#64748B', fontSize: 14 }}>
        Loading...
      </div>
    );
  }

  // Single taxonomy view
  if (isSingleView && currentTaxonomy && currentSettings) {
    return (
      <div style={{ maxWidth: 860 }}>
        {/* Header */}
        <div style={{ display: 'flex', alignItems: 'flex-start', justifyContent: 'space-between', marginBottom: 28 }}>
          <div>
            <h1 style={{ fontSize: 26, fontWeight: 700, color: '#1E1E2E', margin: '0 0 8px 0' }}>
              {currentTaxonomy.label} Settings
            </h1>
            <p style={{ fontSize: 15, color: '#64748B', margin: 0 }}>
              Configure SEO settings for {currentTaxonomy.label.toLowerCase()}.
            </p>
          </div>
          <Link
            to="/taxonomies"
            style={{
              padding: '8px 16px', background: '#F1F5F9', border: '1px solid #E2E8F0',
              borderRadius: 6, fontSize: 13, color: '#1E293B', textDecoration: 'none',
              whiteSpace: 'nowrap', flexShrink: 0,
            }}
          >
            ← Back
          </Link>
        </div>

        {/* Search Appearance */}
        <div style={card}>
          <h3 style={sectionTitle}>Search Appearance</h3>
          <p style={sectionSubtitle}>
            Determine how your {currentTaxonomy.label.toLowerCase()} archives should appear in search results.
          </p>

          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 32 }}>
            <div style={{ display: 'flex', flexDirection: 'column', gap: 20 }}>
              {/* Show in search */}
              <div style={{ display: 'flex', alignItems: 'flex-start', justifyContent: 'space-between', gap: 16 }}>
                <div>
                  <div style={{ fontSize: 13, fontWeight: 600, color: '#1E293B', marginBottom: 4 }}>Show in search results</div>
                  <div style={{ fontSize: 12, color: '#64748B', lineHeight: 1.5 }}>Disabling this means archives will not be indexed.</div>
                </div>
                <label style={{ position: 'relative', display: 'inline-flex', alignItems: 'center', cursor: 'pointer', flexShrink: 0 }}>
                  <input
                    type="checkbox"
                    checked={currentSettings.showInSearch}
                    onChange={(e) => updateSetting(taxonomyName, 'showInSearch', e.target.checked)}
                    style={{ position: 'absolute', opacity: 0, width: 0, height: 0 }}
                  />
                  <div style={{ width: 44, height: 24, borderRadius: 12, background: currentSettings.showInSearch ? '#3B82F6' : '#CBD5E1', transition: 'background 0.2s', position: 'relative' }}>
                    <div style={{ position: 'absolute', top: 2, left: currentSettings.showInSearch ? 22 : 2, width: 20, height: 20, borderRadius: '50%', background: '#fff', transition: 'left 0.2s', boxShadow: '0 1px 3px rgba(0,0,0,0.2)' }} />
                  </div>
                </label>
              </div>

              {/* Enable SEO controls */}
              <div style={{ display: 'flex', alignItems: 'flex-start', justifyContent: 'space-between', gap: 16 }}>
                <div>
                  <div style={{ fontSize: 13, fontWeight: 600, color: '#1E293B', marginBottom: 4 }}>Enable SEO controls</div>
                  <div style={{ fontSize: 12, color: '#64748B', lineHeight: 1.5 }}>Show or hide SEO meta box on individual terms.</div>
                </div>
                <label style={{ position: 'relative', display: 'inline-flex', alignItems: 'center', cursor: 'pointer', flexShrink: 0 }}>
                  <input
                    type="checkbox"
                    checked={currentSettings.enableSeoControls}
                    onChange={(e) => updateSetting(taxonomyName, 'enableSeoControls', e.target.checked)}
                    style={{ position: 'absolute', opacity: 0, width: 0, height: 0 }}
                  />
                  <div style={{ width: 44, height: 24, borderRadius: 12, background: currentSettings.enableSeoControls ? '#3B82F6' : '#CBD5E1', transition: 'background 0.2s', position: 'relative' }}>
                    <div style={{ position: 'absolute', top: 2, left: currentSettings.enableSeoControls ? 22 : 2, width: 20, height: 20, borderRadius: '50%', background: '#fff', transition: 'left 0.2s', boxShadow: '0 1px 3px rgba(0,0,0,0.2)' }} />
                  </div>
                </label>
              </div>
            </div>

            <div style={{ display: 'flex', flexDirection: 'column', gap: 20 }}>
              <div>
                <label style={labelStyle}>SEO title</label>
                <div style={{ display: 'flex', gap: 8 }}>
                  <input
                    type="text"
                    value={currentSettings.seoTitle || ''}
                    onChange={(e) => updateSetting(taxonomyName, 'seoTitle', e.target.value)}
                    style={{ ...inputStyle, flex: 1 }}
                    placeholder="%term_name% %sep% %site_name%"
                  />
                  <button onClick={(e) => openVariablePicker(e, 'seoTitle')} style={btnSecondary}>
                    + Insert
                  </button>
                </div>
                {currentSettings.seoTitle?.match(/%\w+%/g) && (
                  <div style={{ display: 'flex', flexWrap: 'wrap', gap: 4, marginTop: 8 }}>
                    {currentSettings.seoTitle.match(/%\w+%/g).map((tag, i) => (
                      <span key={i} style={{ padding: '2px 8px', background: '#EFF6FF', color: '#3B82F6', fontSize: 11, borderRadius: 4, fontFamily: 'monospace' }}>{tag}</span>
                    ))}
                  </div>
                )}
              </div>

              <div>
                <label style={labelStyle}>Meta description</label>
                <button onClick={(e) => openVariablePicker(e, 'metaDescription')} style={{ ...btnSecondary, marginBottom: 8, display: 'inline-flex' }}>
                  + Insert variable
                </button>
                <textarea
                  value={currentSettings.metaDescription || ''}
                  onChange={(e) => updateSetting(taxonomyName, 'metaDescription', e.target.value)}
                  style={textareaStyle}
                  placeholder="%term_description%"
                />
              </div>
            </div>
          </div>
        </div>

        {/* Social Media */}
        <div style={card}>
          <h3 style={sectionTitle}>Social Media Appearance</h3>
          <p style={sectionSubtitle}>
            Determine how your {currentTaxonomy.label.toLowerCase()} archives should appear on social media.
          </p>

          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 32 }}>
            <div>
              <label style={labelStyle}>Social image</label>
              {!currentSettings.socialImage ? (
                <div
                  onClick={() => openMediaLibrary('socialImage')}
                  style={{ border: '2px dashed #E2E8F0', borderRadius: 8, padding: '40px 20px', textAlign: 'center', background: '#F8F9FB', cursor: 'pointer' }}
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
                  onChange={(e) => updateSetting(taxonomyName, 'socialTitle', e.target.value)}
                  style={inputStyle}
                  placeholder="%term_name%"
                />
              </div>
              <div>
                <label style={labelStyle}>Social description</label>
                <button onClick={(e) => openVariablePicker(e, 'socialDescription')} style={{ ...btnSecondary, marginBottom: 8, display: 'inline-flex' }}>
                  + Insert variable
                </button>
                <textarea
                  value={currentSettings.socialDescription || ''}
                  onChange={(e) => updateSetting(taxonomyName, 'socialDescription', e.target.value)}
                  style={{ ...textareaStyle, minHeight: 80 }}
                  placeholder="%term_description%"
                />
              </div>
            </div>
          </div>
        </div>

        {/* Schema */}
        <div style={card}>
          <h3 style={sectionTitle}>Schema</h3>
          <p style={sectionSubtitle}>
            Determine how your {currentTaxonomy.label.toLowerCase()} archives should be described in Schema.org markup.
          </p>
          <div style={{ maxWidth: 320 }}>
            <label style={labelStyle}>Page type</label>
            <select
              value={currentSettings.schemaType || 'CollectionPage'}
              onChange={(e) => updateSetting(taxonomyName, 'schemaType', e.target.value)}
              style={selectStyle}
            >
              {schemaTypes.map(type => <option key={type.value} value={type.value}>{type.label}</option>)}
            </select>
          </div>
        </div>

        {/* Save */}
        <div style={{ display: 'flex', justifyContent: 'flex-end', paddingTop: 4 }}>
          <button onClick={() => saveTaxonomySettings(taxonomyName)} disabled={saving} style={btnPrimary(saving)}>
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
            position: 'fixed', bottom: 24, right: 24, padding: '12px 20px', borderRadius: 8,
            boxShadow: '0 4px 16px rgba(0,0,0,0.12)', display: 'flex', alignItems: 'center', gap: 10,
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
  const TaxonomyCard = ({ tax }) => (
    <Link
      to={`/taxonomy/${tax.name}`}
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
      <div style={{ width: 44, height: 44, borderRadius: 22, background: getTaxonomyBg(tax.name), display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: 20, flexShrink: 0 }}>
        {getTaxonomyIcon(tax.name)}
      </div>
      <div style={{ flex: 1 }}>
        <div style={{ fontSize: 14, fontWeight: 600, color: '#1E293B', marginBottom: 2 }}>{tax.label}</div>
        <div style={{ fontSize: 12, color: '#64748B' }}>{(tax.count || 0).toLocaleString()} terms</div>
      </div>
      <div style={{ display: 'flex', alignItems: 'center', gap: 6 }}>
        <div style={{ width: 8, height: 8, borderRadius: '50%', background: taxonomySettings[tax.name]?.showInSearch ? '#22C55E' : '#EF4444' }} />
        <span style={{ fontSize: 11, color: '#94A3B8' }}>
          {taxonomySettings[tax.name]?.showInSearch ? 'Indexed' : 'No-index'}
        </span>
      </div>
    </Link>
  );

  return (
    <div style={{ display: 'flex', flexDirection: 'column', gap: 0 }}>
      <div style={{ marginBottom: 28 }}>
        <h1 style={{ fontSize: 26, fontWeight: 700, color: '#1E1E2E', margin: '0 0 8px 0' }}>Categories &amp; Tags</h1>
        <p style={{ fontSize: 15, color: '#64748B', margin: 0 }}>Select a taxonomy to configure its SEO settings.</p>
      </div>

      {defaultTaxonomies.length > 0 && (
        <div style={{ marginBottom: 28 }}>
          <div style={{ fontSize: 11, fontWeight: 600, color: '#94A3B8', textTransform: 'uppercase', letterSpacing: '0.08em', marginBottom: 12 }}>Default</div>
          <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: 16 }}>
            {defaultTaxonomies.map(tax => <TaxonomyCard key={tax.name} tax={tax} />)}
          </div>
        </div>
      )}

      {customTaxonomies.length > 0 && (
        <div>
          <div style={{ fontSize: 11, fontWeight: 600, color: '#94A3B8', textTransform: 'uppercase', letterSpacing: '0.08em', marginBottom: 12 }}>Custom</div>
          <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: 16 }}>
            {customTaxonomies.map(tax => <TaxonomyCard key={tax.name} tax={tax} />)}
          </div>
        </div>
      )}
    </div>
  );
};

export default Taxonomies;
