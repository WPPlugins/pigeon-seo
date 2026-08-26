import React, { useState, useEffect } from 'react';
import { useParams, Link } from 'react-router-dom';
import { PageHead, Card, Field, SwitchRow, Toast, useToast, Loading } from './shell/ui';

const CLOSED_PICKER = { isOpen: false, targetField: null, position: { x: 0, y: 0 } };

/* The overview only navigates — the index switch lives on the detail screen, so
   this is SwitchRow's markup with a status pill where the switch would sit. */
const TaxonomyRow = ({ tax, indexed }) => (
  <div className="pg-row" style={{ gap: 12, padding: '13px 18px', borderTop: '1px solid var(--pg-border)' }}>
    <div style={{ minWidth: 0 }}>
      <div style={{ fontSize: 13, fontWeight: 700 }}>{tax.label}</div>
      <div style={{ fontSize: 11.5, fontWeight: 500, color: 'var(--pg-light)', marginTop: 2 }}>
        <code className="pg-mono">{tax.name}</code> · {(tax.count || 0).toLocaleString()} terms
      </div>
    </div>
    <div className="pg-row" style={{ marginLeft: 'auto', gap: 10 }}>
      <span className={`pg-pill ${indexed ? 'pg-pill-green' : 'pg-pill-grey'}`}>
        {indexed ? 'Indexed' : 'No-index'}
      </span>
      <Link to={`/taxonomy/${tax.name}`} className="pg-btn pg-btn-sm">Edit</Link>
    </div>
  </div>
);

const Taxonomies = () => {
  const { taxonomyName } = useParams();
  const isSingleView = !!taxonomyName;

  const [taxonomies, setTaxonomies] = useState([]);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const { toast, showToast, clearToast } = useToast();

  const [variablePicker, setVariablePicker] = useState(CLOSED_PICKER);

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
    setVariablePicker(CLOSED_PICKER);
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

  const insertButton = (field, label) => (
    <button type="button" className="pg-btn pg-btn-sm" onClick={(e) => openVariablePicker(e, field)}>
      {label}
    </button>
  );

  /* Rendered by both branches: the picker is anchored to the button that opened
     it, so it has to sit outside the card flow. */
  const variableMenu = variablePicker.isOpen && (
    <>
      <div style={{ position: 'fixed', inset: 0, zIndex: 999 }} onClick={() => setVariablePicker(CLOSED_PICKER)} />
      <div
        className="pg-card"
        style={{
          position: 'fixed',
          left: variablePicker.position.x,
          top: variablePicker.position.y,
          zIndex: 1000,
          minWidth: 280,
          maxHeight: 300,
          overflowY: 'auto',
          boxShadow: 'var(--pg-shadow-menu)',
        }}
      >
        <div className="pg-card-head">
          <span className="pg-micro">Insert variable</span>
        </div>
        {availableVariables.map((variable) => (
          <button
            key={variable.key}
            type="button"
            onClick={() => insertVariable(variable)}
            onMouseEnter={e => { e.currentTarget.style.background = 'var(--pg-rail-3)'; }}
            onMouseLeave={e => { e.currentTarget.style.background = 'transparent'; }}
            style={{
              display: 'block', width: '100%', textAlign: 'left',
              padding: '10px 16px', border: 'none', borderTop: '1px solid var(--pg-border)',
              background: 'transparent', font: 'inherit', color: 'var(--pg-ink)', cursor: 'pointer',
            }}
          >
            <span style={{ display: 'block', fontSize: 13, fontWeight: 700 }}>{variable.label}</span>
            <span style={{ display: 'block', fontSize: 11.5, color: 'var(--pg-light)', marginTop: 2 }}>{variable.description}</span>
            <code className="pg-mono" style={{ display: 'block', fontSize: 11, color: 'var(--pg-brand-dark)', marginTop: 2 }}>{variable.key}</code>
          </button>
        ))}
      </div>
    </>
  );

  if (loading) {
    return <Loading />;
  }

  // Single taxonomy view
  if (isSingleView && currentTaxonomy && currentSettings) {
    const archives = `${currentTaxonomy.label.toLowerCase()} archives`;
    const seoTitleTags = currentSettings.seoTitle?.match(/%\w+%/g);

    return (
      <div>
        <PageHead
          title={`${currentTaxonomy.label} Settings`}
          sub={`Configure SEO settings for ${currentTaxonomy.label.toLowerCase()}.`}
          actions={
            <>
              <Link to="/taxonomies" className="pg-btn">Back</Link>
              <button
                type="button"
                className="pg-btn pg-btn-primary"
                onClick={() => saveTaxonomySettings(taxonomyName)}
                disabled={saving}
              >
                {saving ? 'Saving…' : 'Save'}
              </button>
            </>
          }
        />

        <Card title="Behaviour">
          <SwitchRow
            title="Show in search results"
            note="Disabling this means archives will not be indexed."
            checked={currentSettings.showInSearch}
            onChange={(next) => updateSetting(taxonomyName, 'showInSearch', next)}
          />
          <SwitchRow
            title="Enable SEO controls"
            note="Show or hide SEO meta box on individual terms."
            checked={currentSettings.enableSeoControls}
            onChange={(next) => updateSetting(taxonomyName, 'enableSeoControls', next)}
          />
        </Card>

        <Card title="Search Appearance">
          <div className="pg-card-body">
            <p className="pg-subtitle" style={{ margin: '0 0 14px' }}>
              Determine how your {archives} should appear in search results.
            </p>

            <Field label="SEO title">
              <div className="pg-row" style={{ gap: 8 }}>
                <input
                  type="text"
                  className="pg-input pg-input-mono"
                  value={currentSettings.seoTitle || ''}
                  onChange={(e) => updateSetting(taxonomyName, 'seoTitle', e.target.value)}
                  placeholder="%term_name% %sep% %site_name%"
                />
                {insertButton('seoTitle', '+ Insert')}
              </div>
              {seoTitleTags && (
                <div className="pg-row" style={{ flexWrap: 'wrap', gap: 4, marginTop: 8 }}>
                  {seoTitleTags.map((tag, i) => <span key={i} className="pg-chip">{tag}</span>)}
                </div>
              )}
            </Field>

            <Field label="Meta description">
              <div style={{ marginBottom: 8 }}>{insertButton('metaDescription', '+ Insert variable')}</div>
              <textarea
                className="pg-textarea pg-input-mono"
                style={{ minHeight: 100, resize: 'vertical' }}
                value={currentSettings.metaDescription || ''}
                onChange={(e) => updateSetting(taxonomyName, 'metaDescription', e.target.value)}
                placeholder="%term_description%"
              />
            </Field>
          </div>
        </Card>

        <Card title="Social Media Appearance">
          <div className="pg-card-body">
            <p className="pg-subtitle" style={{ margin: '0 0 14px' }}>
              Determine how your {archives} should appear on social media.
            </p>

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
                  Choose an image
                </button>
              )}
            </Field>

            <Field label="Social title">
              <div style={{ marginBottom: 8 }}>{insertButton('socialTitle', '+ Insert variable')}</div>
              <input
                type="text"
                className="pg-input pg-input-mono"
                value={currentSettings.socialTitle || ''}
                onChange={(e) => updateSetting(taxonomyName, 'socialTitle', e.target.value)}
                placeholder="%term_name%"
              />
            </Field>

            <Field label="Social description">
              <div style={{ marginBottom: 8 }}>{insertButton('socialDescription', '+ Insert variable')}</div>
              <textarea
                className="pg-textarea pg-input-mono"
                style={{ minHeight: 80, resize: 'vertical' }}
                value={currentSettings.socialDescription || ''}
                onChange={(e) => updateSetting(taxonomyName, 'socialDescription', e.target.value)}
                placeholder="%term_description%"
              />
            </Field>
          </div>
        </Card>

        <Card title="Schema">
          <div className="pg-card-body">
            <p className="pg-subtitle" style={{ margin: '0 0 14px' }}>
              Determine how your {archives} should be described in Schema.org markup.
            </p>
            <Field label="Page type">
              <select
                className="pg-select"
                value={currentSettings.schemaType || 'CollectionPage'}
                onChange={(e) => updateSetting(taxonomyName, 'schemaType', e.target.value)}
              >
                {schemaTypes.map(type => <option key={type.value} value={type.value}>{type.label}</option>)}
              </select>
            </Field>
          </div>
        </Card>

        {variableMenu}
        <Toast toast={toast} onDone={clearToast} />
      </div>
    );
  }

  // List view
  return (
    <div>
      <PageHead
        title="Categories & Tags"
        sub="Select a taxonomy to configure its SEO settings."
      />

      {defaultTaxonomies.length > 0 && (
        <Card title="Default">
          {defaultTaxonomies.map(tax => (
            <TaxonomyRow key={tax.name} tax={tax} indexed={taxonomySettings[tax.name]?.showInSearch} />
          ))}
        </Card>
      )}

      {customTaxonomies.length > 0 && (
        <Card title="Custom">
          {customTaxonomies.map(tax => (
            <TaxonomyRow key={tax.name} tax={tax} indexed={taxonomySettings[tax.name]?.showInSearch} />
          ))}
        </Card>
      )}

      <Toast toast={toast} onDone={clearToast} />
    </div>
  );
};

export default Taxonomies;
