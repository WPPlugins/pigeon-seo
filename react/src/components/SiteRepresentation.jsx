import React, { useState, useEffect } from 'react';
import { PageHead, Card, Field, Toast, useToast } from './shell/ui';

const defaultSchema = {
  '@context': 'https://schema.org',
  '@type': 'Organization',
  name: '',
  alternateName: '',
  url: '',
  logo: '',
  email: '',
  description: '',
  legalName: '',
  foundingDate: '',
  leiCode: '',
  naics: '',
  sameAs: ['', '', '', '', '', '', '', '']
};

/* Position matters: each entry owns the sameAs slot at its own index, which is
   why the array above is pre-filled with eight empty strings. */
const socialProfiles = [
  { key: 'facebook',  label: 'Facebook',    placeholder: 'https://www.facebook.com/yourcompany' },
  { key: 'x',         label: 'X (Twitter)', placeholder: '@username or https://x.com/username'  },
  { key: 'mastodon',  label: 'Mastodon',    placeholder: 'https://mastodon.social/@username'    },
  { key: 'youtube',   label: 'YouTube',     placeholder: 'https://www.youtube.com/@channel'     },
  { key: 'linkedin',  label: 'LinkedIn',    placeholder: 'https://www.linkedin.com/company/name'},
  { key: 'pinterest', label: 'Pinterest',   placeholder: 'https://www.pinterest.com/username'   },
  { key: 'instagram', label: 'Instagram',   placeholder: 'https://www.instagram.com/username'   },
  { key: 'wikipedia', label: 'Wikipedia',   placeholder: 'https://en.wikipedia.org/wiki/Page'   },
];

const sections = [
  { id: 'details',  label: 'Organization Details' },
  { id: 'social',   label: 'Social Profiles'      },
  { id: 'advanced', label: 'Advanced Info'        },
];

const cardNote = { margin: '0 0 14px', fontSize: 11.5, color: 'var(--pg-light)' };

const SiteRepresentation = () => {
  const [schema, setSchema]               = useState(defaultSchema);
  const [entityType, setEntityType]       = useState('Organization');
  const [saving, setSaving]               = useState(false);
  const [previewMode, setPreviewMode]     = useState(false);
  const [otherProfiles, setOtherProfiles] = useState([]);
  const [activeSection, setActiveSection] = useState('details');
  const { toast, showToast, clearToast }  = useToast();

  const restUrl = window.seopigeonData?.restUrl || '/wp-json/seopigeon/v1/';
  const nonce   = window.seopigeonData?.nonce   || '';

  useEffect(() => { loadSchema(); }, []);

  const loadSchema = async () => {
    try {
      const response = await fetch(`${restUrl}site-representation`, { headers: { 'X-WP-Nonce': nonce } });
      if (response.ok) {
        const data = await response.json();
        if (data.schema) {
          setSchema({ ...defaultSchema, ...data.schema });
          if (data.schema['@type']) setEntityType(data.schema['@type']);
        }
      }
    } catch (error) {
      console.error('Failed to load schema:', error);
    }
  };

  const saveSchema = async () => {
    setSaving(true);
    try {
      const response = await fetch(`${restUrl}site-representation`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': nonce },
        body: JSON.stringify({ schema: { ...schema, '@type': entityType } })
      });
      if (response.ok) {
        showToast('Settings saved successfully');
      } else {
        showToast('Error saving settings', 'error');
      }
    } catch (error) {
      showToast('Error saving settings', 'error');
    } finally {
      setSaving(false);
    }
  };

  const updateField = (field, value) => setSchema(prev => ({ ...prev, [field]: value }));

  const updateSameAs = (index, value) => {
    setSchema(prev => {
      const newSameAs = [...prev.sameAs];
      newSameAs[index] = value;
      return { ...prev, sameAs: newSameAs };
    });
  };

  const addOtherProfile = () => {
    setOtherProfiles(prev => [...prev, { label: `Other profile ${prev.length + 1}`, url: '' }]);
  };

  const updateOtherProfile = (index, value) => {
    setOtherProfiles(prev => {
      const arr = [...prev];
      arr[index] = { ...arr[index], url: value };
      return arr;
    });
  };

  const removeOtherProfile = (index) => {
    setOtherProfiles(prev => prev.filter((_, i) => i !== index));
  };

  const handleLogoUpload = () => {
    const wp = window.wp;
    if (!wp?.media) return;
    const frame = wp.media({
      title: 'Select Organization Logo',
      button: { text: 'Use this image' },
      multiple: false,
      library: { type: 'image' }
    });
    frame.on('select', () => {
      const attachment = frame.state().get('selection').first().toJSON();
      updateField('logo', attachment.url);
    });
    frame.open();
  };

  // ── Completion indicator ──────────────────────────────────────────────────
  const filledFields = [schema.name, schema.email, schema.logo, schema.description].filter(Boolean).length;
  const totalFields  = 4;
  const completionPct = Math.round((filledFields / totalFields) * 100);
  const complete = completionPct === 100;

  const isPerson = entityType === 'Person';

  return (
    <div>
      <PageHead
        title="Site Representation"
        sub="Help Google understand your site and appear in the Knowledge Graph."
        actions={
          <>
            <button type="button" className="pg-btn" onClick={() => setPreviewMode(!previewMode)}>
              {previewMode ? 'Edit mode' : 'Preview JSON'}
            </button>
            <button type="button" className="pg-btn pg-btn-primary" onClick={saveSchema} disabled={saving}>
              {saving ? 'Saving…' : 'Save'}
            </button>
          </>
        }
      />

      <Card>
        <div className="pg-card-body pg-row" style={{ gap: 16 }}>
          <div style={{ flex: 1, minWidth: 0 }}>
            <div className="pg-row" style={{ justifyContent: 'space-between', marginBottom: 6 }}>
              <span className="pg-section-label">Profile completion</span>
              <span className="pg-mono" style={{ fontSize: 12, fontWeight: 700, color: complete ? 'var(--pg-green)' : 'var(--pg-brand)' }}>
                {completionPct}%
              </span>
            </div>
            <div style={{ height: 6, background: 'var(--pg-border)', borderRadius: 3, overflow: 'hidden' }}>
              <div style={{ height: '100%', width: `${completionPct}%`, background: complete ? 'var(--pg-green-mid)' : 'var(--pg-brand)', borderRadius: 3, transition: 'width 0.4s ease' }} />
            </div>
          </div>
          <span style={{ fontSize: 11.5, color: 'var(--pg-light)', whiteSpace: 'nowrap' }}>{filledFields}/{totalFields} core fields</span>
        </div>
      </Card>

      <Card title="Organization or Person">
        <div className="pg-card-body">
          <p style={cardNote}>Choose whether your site represents an organization or a person.</p>
          <div className="pg-grid-2">
            {[
              { type: 'Organization', desc: 'A company, non-profit, or group' },
              { type: 'Person',       desc: 'An individual, blogger, or personal brand' },
            ].map(({ type, desc }) => (
              <button
                key={type}
                type="button"
                aria-pressed={entityType === type}
                className={`pg-package${entityType === type ? ' is-selected' : ''}`}
                onClick={() => setEntityType(type)}
              >
                <span>
                  <span style={{ display: 'block', fontSize: 13, fontWeight: 700, color: 'var(--pg-ink)' }}>{type}</span>
                  <span style={{ display: 'block', fontSize: 11.5, color: 'var(--pg-light)', marginTop: 2 }}>{desc}</span>
                </span>
              </button>
            ))}
          </div>
        </div>
      </Card>

      <div className="pg-row" style={{ gap: 6, flexWrap: 'wrap', marginBottom: 14 }}>
        {sections.map(s => (
          <button
            key={s.id}
            type="button"
            className={`pg-btn pg-btn-sm${activeSection === s.id ? ' pg-btn-primary' : ''}`}
            onClick={() => setActiveSection(s.id)}
          >
            {s.label}
          </button>
        ))}
      </div>

      {/* ══════════════════════════════════════════════════════════════════════
          Section: Organization Details
      ══════════════════════════════════════════════════════════════════════ */}
      {activeSection === 'details' && (
        <>
          <Card title="Identity">
            <div className="pg-card-body">
              <p style={cardNote}>The official name and any shorter aliases used online.</p>
              <div className="pg-grid-2">
                <Field label={isPerson ? 'Full name' : 'Organization name'}>
                  <input
                    className="pg-input"
                    type="text"
                    value={schema.name}
                    onChange={e => updateField('name', e.target.value)}
                    placeholder={isPerson ? 'e.g., Jane Smith' : 'e.g., Westview Manufacturing'}
                  />
                </Field>
                <Field label="Alternate name" note="Acronyms or shorter version of the name.">
                  <input
                    className="pg-input"
                    type="text"
                    value={schema.alternateName}
                    onChange={e => updateField('alternateName', e.target.value)}
                    placeholder="e.g., Westview Org"
                  />
                </Field>
              </div>
            </div>
          </Card>

          <Card title={isPerson ? 'Profile photo' : 'Organization logo'}>
            <div className="pg-card-body">
              <p style={cardNote}>Used by search engines when displaying your organization in the Knowledge Graph.</p>
              {schema.logo ? (
                <div className="pg-row" style={{ gap: 12 }}>
                  <img
                    src={schema.logo}
                    alt=""
                    style={{ width: 64, height: 64, objectFit: 'contain', borderRadius: 10, border: '1px solid var(--pg-border)', background: '#fff' }}
                  />
                  <button type="button" className="pg-btn pg-btn-sm" onClick={handleLogoUpload}>Change</button>
                  <button type="button" className="pg-btn pg-btn-sm" onClick={() => updateField('logo', '')}>Remove</button>
                </div>
              ) : (
                <div>
                  <button type="button" className="pg-btn" onClick={handleLogoUpload}>Choose a logo</button>
                  <div style={{ fontSize: 11.5, color: 'var(--pg-light)', marginTop: 6 }}>Recommended: square, at least 112×112 px</div>
                </div>
              )}
            </div>
          </Card>

          <Card title="Website URL">
            <div className="pg-card-body">
              <p style={cardNote}>The canonical URL of your site.</p>
              <input
                className="pg-input pg-input-mono"
                type="url"
                value={schema.url}
                onChange={e => updateField('url', e.target.value)}
                placeholder="https://example.com"
              />
            </div>
          </Card>
        </>
      )}

      {/* ══════════════════════════════════════════════════════════════════════
          Section: Social Profiles
      ══════════════════════════════════════════════════════════════════════ */}
      {activeSection === 'social' && (
        <Card
          title="Social & Web Profiles"
          actions={<button type="button" className="pg-btn pg-btn-sm" onClick={addOtherProfile}>Add another profile</button>}
        >
          <div className="pg-card-body pg-stack" style={{ gap: 10 }}>
            <p style={{ ...cardNote, marginBottom: 4 }}>
              Add all profiles belonging to your {isPerson ? 'person' : 'organization'}. These are added to the{' '}
              <code className="pg-mono">sameAs</code> property in your schema.
            </p>
            {socialProfiles.map((profile, index) => (
              <div key={profile.key} style={{ display: 'grid', gridTemplateColumns: '140px minmax(0, 1fr)', alignItems: 'center', gap: 12 }}>
                <label className="pg-section-label" htmlFor={`pg-same-as-${profile.key}`}>{profile.label}</label>
                <input
                  id={`pg-same-as-${profile.key}`}
                  className="pg-input pg-input-mono"
                  type="text"
                  value={schema.sameAs[index] || ''}
                  onChange={e => updateSameAs(index, e.target.value)}
                  placeholder={profile.placeholder}
                />
              </div>
            ))}

            {/* Extra rows are held in component state only — the saved schema keeps
                sameAs to the eight fixed slots above. */}
            {otherProfiles.length > 0 && (
              <div className="pg-stack" style={{ gap: 10, borderTop: '1px solid var(--pg-border)', paddingTop: 12 }}>
                {otherProfiles.map((profile, index) => (
                  <div key={index} style={{ display: 'grid', gridTemplateColumns: '140px minmax(0, 1fr) auto', alignItems: 'center', gap: 10 }}>
                    <span className="pg-section-label">{profile.label}</span>
                    <input
                      className="pg-input pg-input-mono"
                      type="text"
                      value={profile.url}
                      onChange={e => updateOtherProfile(index, e.target.value)}
                      placeholder="https://"
                    />
                    <button type="button" className="pg-btn pg-btn-sm" onClick={() => removeOtherProfile(index)}>Remove</button>
                  </div>
                ))}
              </div>
            )}
          </div>
        </Card>
      )}

      {/* ══════════════════════════════════════════════════════════════════════
          Section: Advanced Info
      ══════════════════════════════════════════════════════════════════════ */}
      {activeSection === 'advanced' && (
        <>
          <Card title="About">
            <div className="pg-card-body">
              <p style={cardNote}>A brief public description and contact email.</p>
              <Field label="Description">
                <textarea
                  className="pg-textarea"
                  value={schema.description}
                  onChange={e => updateField('description', e.target.value)}
                  placeholder="Brief description of your organization…"
                  rows={4}
                  style={{ minHeight: 80, resize: 'vertical' }}
                />
              </Field>
              <Field label="Email address">
                <input
                  className="pg-input"
                  type="email"
                  value={schema.email}
                  onChange={e => updateField('email', e.target.value)}
                  placeholder="info@example.com"
                />
              </Field>
            </div>
          </Card>

          <Card title="Legal & Registration">
            <div className="pg-card-body">
              <p style={cardNote}>Formal identifiers that boost trust signals for your entity.</p>
              <div className="pg-grid-2">
                <Field label="Legal name">
                  <input
                    className="pg-input"
                    type="text"
                    value={schema.legalName}
                    onChange={e => updateField('legalName', e.target.value)}
                    placeholder="e.g., Westview Manufacturing Inc."
                  />
                </Field>
                <Field label="Founding date">
                  <input
                    className="pg-input pg-input-mono"
                    type="date"
                    value={schema.foundingDate}
                    onChange={e => updateField('foundingDate', e.target.value)}
                  />
                </Field>
                <Field label="LEI code" note="20-character ISO 17442 identifier.">
                  <input
                    className="pg-input pg-input-mono"
                    type="text"
                    value={schema.leiCode}
                    onChange={e => updateField('leiCode', e.target.value)}
                    placeholder="Legal Entity Identifier"
                  />
                </Field>
                <Field label="NAICS code" note="North American Industry Classification System.">
                  <input
                    className="pg-input pg-input-mono"
                    type="text"
                    value={schema.naics}
                    onChange={e => updateField('naics', e.target.value)}
                    placeholder="e.g., 3441"
                  />
                </Field>
              </div>
            </div>
          </Card>
        </>
      )}

      {previewMode && (
        <Card
          title="JSON-LD Preview"
          actions={
            <button
              type="button"
              className="pg-btn pg-btn-sm"
              onClick={() => { navigator.clipboard.writeText(JSON.stringify({ ...schema, '@type': entityType }, null, 2)); showToast('Copied to clipboard'); }}
            >
              Copy
            </button>
          }
        >
          <pre className="pg-mono" style={{ margin: 0, padding: 18, fontSize: 12, lineHeight: 1.7, color: 'var(--pg-secondary)', overflow: 'auto' }}>
            {JSON.stringify({ ...schema, '@type': entityType }, null, 2)}
          </pre>
        </Card>
      )}

      <Toast toast={toast} onDone={clearToast} />
    </div>
  );
};

export default SiteRepresentation;
