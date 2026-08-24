import React, { useState, useEffect } from 'react';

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

const socialProfiles = [
  { key: 'facebook',  label: 'Facebook',   placeholder: 'https://www.facebook.com/yourcompany', icon: '📘' },
  { key: 'x',         label: 'X (Twitter)', placeholder: '@username or https://x.com/username',   icon: '𝕏' },
  { key: 'mastodon',  label: 'Mastodon',    placeholder: 'https://mastodon.social/@username',      icon: '🐘' },
  { key: 'youtube',   label: 'YouTube',     placeholder: 'https://www.youtube.com/@channel',       icon: '▶' },
  { key: 'linkedin',  label: 'LinkedIn',    placeholder: 'https://www.linkedin.com/company/name',  icon: '💼' },
  { key: 'pinterest', label: 'Pinterest',   placeholder: 'https://www.pinterest.com/username',     icon: '📌' },
  { key: 'instagram', label: 'Instagram',   placeholder: 'https://www.instagram.com/username',     icon: '📷' },
  { key: 'wikipedia', label: 'Wikipedia',   placeholder: 'https://en.wikipedia.org/wiki/Page',     icon: '📖' },
];

const SiteRepresentation = () => {
  const [schema, setSchema]               = useState(defaultSchema);
  const [entityType, setEntityType]       = useState('Organization');
  const [saving, setSaving]               = useState(false);
  const [previewMode, setPreviewMode]     = useState(false);
  const [otherProfiles, setOtherProfiles] = useState([]);
  const [activeSection, setActiveSection] = useState('details');
  const [toast, setToast]                 = useState({ show: false, message: '', type: 'success' });

  const restUrl = window.seopigeonData?.restUrl || '/wp-json/seopigeon/v1/';
  const nonce   = window.seopigeonData?.nonce   || '';

  useEffect(() => { loadSchema(); }, []);

  const showToast = (message, type = 'success') => {
    setToast({ show: true, message, type });
    setTimeout(() => setToast({ show: false, message: '', type: 'success' }), 3000);
  };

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

  // ── Styles ────────────────────────────────────────────────────────────────
  const card = {
    background: '#fff', borderRadius: 12, border: '1px solid #F0F0F5',
    boxShadow: '0 2px 8px rgba(0,0,0,0.05)', padding: 24, marginBottom: 20,
  };

  const labelStyle = {
    display: 'block', fontSize: 13, fontWeight: 600,
    color: '#1E293B', marginBottom: 6,
  };

  const hintStyle = { fontSize: 11, color: '#94A3B8', marginTop: 4 };

  const inputStyle = {
    width: '100%', padding: '10px 12px', border: '1px solid #E2E8F0',
    borderRadius: 6, fontSize: 13, color: '#1E293B', boxSizing: 'border-box',
    outline: 'none', fontFamily: 'inherit', background: '#fff',
  };

  const btnSecondary = {
    padding: '8px 16px', background: '#F1F5F9', border: '1px solid #E2E8F0',
    borderRadius: 6, cursor: 'pointer', fontSize: 12, fontWeight: 600, color: '#1E293B',
  };

  const sectionNavItem = (id) => ({
    padding: '10px 18px', background: 'transparent', border: 'none',
    borderBottom: `2px solid ${activeSection === id ? '#3B82F6' : 'transparent'}`,
    marginBottom: -2, cursor: 'pointer', fontSize: 13,
    fontWeight: activeSection === id ? 600 : 400,
    color: activeSection === id ? '#3B82F6' : '#64748B',
  });

  // ── Completion indicator ──────────────────────────────────────────────────
  const filledFields = [schema.name, schema.email, schema.logo, schema.description].filter(Boolean).length;
  const totalFields  = 4;
  const completionPct = Math.round((filledFields / totalFields) * 100);

  const sections = [
    { id: 'details',  label: 'Organization Details' },
    { id: 'social',   label: 'Social Profiles'       },
    { id: 'advanced', label: 'Advanced Info'          },
  ];

  return (
    <div style={{ maxWidth: 860 }}>
      {/* ── Page Header ────────────────────────────────────────────────────── */}
      <div style={{ marginBottom: 28, display: 'flex', alignItems: 'flex-start', justifyContent: 'space-between', gap: 20, flexWrap: 'wrap' }}>
        <div>
          <h1 style={{ fontSize: 26, fontWeight: 700, color: '#1E1E2E', margin: '0 0 8px 0' }}>Site Representation</h1>
          <p style={{ fontSize: 15, color: '#64748B', margin: 0 }}>
            Help Google understand your site and appear in the Knowledge Graph.
          </p>
        </div>
        <div style={{ display: 'flex', gap: 10, alignItems: 'center' }}>
          <button onClick={() => setPreviewMode(!previewMode)} style={btnSecondary}>
            {previewMode ? '✎ Edit mode' : '{ } Preview JSON'}
          </button>
          <button
            onClick={saveSchema}
            disabled={saving}
            style={{
              padding: '10px 24px', background: saving ? '#93C5FD' : '#3B82F6',
              color: '#fff', border: 'none', borderRadius: 8, cursor: saving ? 'not-allowed' : 'pointer',
              fontSize: 13, fontWeight: 600, opacity: saving ? 0.7 : 1,
            }}>
            {saving ? '⟳ Saving…' : '✓ Save Changes'}
          </button>
        </div>
      </div>

      {/* ── Profile completion banner ───────────────────────────────────────── */}
      <div style={{ ...card, padding: '16px 20px', marginBottom: 20, display: 'flex', alignItems: 'center', gap: 20 }}>
        <div style={{ flex: 1 }}>
          <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: 6 }}>
            <span style={{ fontSize: 13, fontWeight: 600, color: '#1E293B' }}>Profile completion</span>
            <span style={{ fontSize: 13, fontWeight: 700, color: completionPct === 100 ? '#22C55E' : '#3B82F6' }}>{completionPct}%</span>
          </div>
          <div style={{ height: 6, background: '#F1F5F9', borderRadius: 99 }}>
            <div style={{ height: '100%', borderRadius: 99, width: `${completionPct}%`, transition: 'width 0.4s', background: completionPct === 100 ? '#22C55E' : 'linear-gradient(90deg, #3B82F6, #6366F1)' }} />
          </div>
        </div>
        <div style={{ fontSize: 12, color: '#64748B', whiteSpace: 'nowrap' }}>{filledFields}/{totalFields} core fields</div>
      </div>

      {/* ── Entity type selector ────────────────────────────────────────────── */}
      <div style={card}>
        <div style={{ fontSize: 15, fontWeight: 600, color: '#1E1E2E', marginBottom: 6 }}>Organization or Person</div>
        <p style={{ fontSize: 13, color: '#64748B', marginBottom: 16, marginTop: 0 }}>Choose whether your site represents an organization or a person.</p>
        <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 10 }}>
          {[
            { type: 'Organization', icon: '🏢', desc: 'A company, non-profit, or group' },
            { type: 'Person',       icon: '👤', desc: 'An individual, blogger, or personal brand' },
          ].map(({ type, icon, desc }) => (
            <label key={type} onClick={() => setEntityType(type)} style={{
              display: 'flex', alignItems: 'center', gap: 12, padding: '14px 16px',
              borderRadius: 10, cursor: 'pointer',
              border: `1.5px solid ${entityType === type ? '#3B82F6' : '#E2E8F0'}`,
              background: entityType === type ? '#EFF6FF' : '#F8F9FB',
              transition: 'all 0.15s',
            }}>
              <input type="radio" name="entityType" value={type} checked={entityType === type} onChange={() => setEntityType(type)} style={{ accentColor: '#3B82F6', flexShrink: 0 }} />
              <span style={{ fontSize: 22 }}>{icon}</span>
              <div>
                <div style={{ fontSize: 13, fontWeight: 600, color: '#1E293B' }}>{type}</div>
                <div style={{ fontSize: 12, color: '#64748B' }}>{desc}</div>
              </div>
            </label>
          ))}
        </div>
      </div>

      {/* ── Section tabs ────────────────────────────────────────────────────── */}
      <div style={{ display: 'flex', gap: 4, marginBottom: 20, borderBottom: '2px solid #F0F0F5' }}>
        {sections.map(s => (
          <button key={s.id} onClick={() => setActiveSection(s.id)} style={sectionNavItem(s.id)}>
            {s.label}
          </button>
        ))}
      </div>

      {/* ══════════════════════════════════════════════════════════════════════
          Section: Organization Details
      ══════════════════════════════════════════════════════════════════════ */}
      {activeSection === 'details' && (
        <>
          {/* Name & Alternate */}
          <div style={card}>
            <div style={{ fontSize: 15, fontWeight: 600, color: '#1E1E2E', marginBottom: 4 }}>Identity</div>
            <p style={{ fontSize: 13, color: '#64748B', marginTop: 0, marginBottom: 20 }}>The official name and any shorter aliases used online.</p>
            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 16 }}>
              <div>
                <label style={labelStyle}>{entityType === 'Person' ? 'Full name' : 'Organization name'}</label>
                <input type="text" value={schema.name} onChange={e => updateField('name', e.target.value)}
                  placeholder={entityType === 'Person' ? 'e.g., Jane Smith' : 'e.g., Westview Manufacturing'}
                  style={inputStyle} />
              </div>
              <div>
                <label style={labelStyle}>Alternate name</label>
                <input type="text" value={schema.alternateName} onChange={e => updateField('alternateName', e.target.value)}
                  placeholder="e.g., Westview Org" style={inputStyle} />
                <div style={hintStyle}>Acronyms or shorter version of the name.</div>
              </div>
            </div>
          </div>

          {/* Logo / Photo */}
          <div style={card}>
            <div style={{ fontSize: 15, fontWeight: 600, color: '#1E1E2E', marginBottom: 4 }}>
              {entityType === 'Person' ? 'Profile photo' : 'Organization logo'}
            </div>
            <p style={{ fontSize: 13, color: '#64748B', marginTop: 0, marginBottom: 20 }}>
              Used by search engines when displaying your organization in the Knowledge Graph.
            </p>
            {schema.logo ? (
              <div style={{ display: 'flex', alignItems: 'center', gap: 20 }}>
                <img src={schema.logo} alt="Logo" style={{ width: 80, height: 80, objectFit: 'contain', border: '1px solid #F0F0F5', borderRadius: 12, background: '#F8F9FB', padding: 8 }} />
                <div style={{ display: 'flex', gap: 8 }}>
                  <button type="button" onClick={handleLogoUpload} style={btnSecondary}>Replace image</button>
                  <button type="button" onClick={() => updateField('logo', '')} style={{ ...btnSecondary, background: '#FEE2E2', color: '#DC2626', border: '1px solid #FECACA' }}>Remove</button>
                </div>
              </div>
            ) : (
              <div style={{ display: 'flex', alignItems: 'center', gap: 16 }}>
                <div style={{ width: 80, height: 80, border: '2px dashed #E2E8F0', borderRadius: 12, display: 'flex', alignItems: 'center', justifyContent: 'center', background: '#F8F9FB', color: '#94A3B8', fontSize: 24 }}>
                  🖼
                </div>
                <div>
                  <button type="button" onClick={handleLogoUpload} style={{ ...btnSecondary, padding: '10px 20px' }}>
                    + Add image
                  </button>
                  <div style={{ fontSize: 12, color: '#94A3B8', marginTop: 6 }}>Recommended: square, at least 112×112 px</div>
                </div>
              </div>
            )}
          </div>

          {/* Website URL */}
          <div style={card}>
            <div style={{ fontSize: 15, fontWeight: 600, color: '#1E1E2E', marginBottom: 4 }}>Website URL</div>
            <p style={{ fontSize: 13, color: '#64748B', marginTop: 0, marginBottom: 16 }}>The canonical URL of your site.</p>
            <input type="url" value={schema.url} onChange={e => updateField('url', e.target.value)}
              placeholder="https://example.com" style={inputStyle} />
          </div>
        </>
      )}

      {/* ══════════════════════════════════════════════════════════════════════
          Section: Social Profiles
      ══════════════════════════════════════════════════════════════════════ */}
      {activeSection === 'social' && (
        <div style={card}>
          <div style={{ fontSize: 15, fontWeight: 600, color: '#1E1E2E', marginBottom: 4 }}>Social &amp; Web Profiles</div>
          <p style={{ fontSize: 13, color: '#64748B', marginTop: 0, marginBottom: 20 }}>
            Add all profiles belonging to your {entityType === 'Person' ? 'person' : 'organization'}. These are added to the <code style={{ fontSize: 12, background: '#F1F5F9', padding: '1px 5px', borderRadius: 4 }}>sameAs</code> property in your schema.
          </p>
          <div style={{ display: 'flex', flexDirection: 'column', gap: 12 }}>
            {socialProfiles.map((profile, index) => (
              <div key={profile.key} style={{ display: 'grid', gridTemplateColumns: '140px 1fr', alignItems: 'center', gap: 12 }}>
                <label style={{ ...labelStyle, marginBottom: 0, display: 'flex', alignItems: 'center', gap: 6 }}>
                  <span style={{ fontSize: 15 }}>{profile.icon}</span>
                  {profile.label}
                </label>
                <input type="text" value={schema.sameAs[index] || ''} onChange={e => updateSameAs(index, e.target.value)}
                  placeholder={profile.placeholder} style={inputStyle} />
              </div>
            ))}

            {otherProfiles.length > 0 && (
              <div style={{ borderTop: '1px solid #F0F0F5', paddingTop: 12, display: 'flex', flexDirection: 'column', gap: 10 }}>
                {otherProfiles.map((profile, index) => (
                  <div key={index} style={{ display: 'grid', gridTemplateColumns: '140px 1fr auto', alignItems: 'center', gap: 10 }}>
                    <label style={{ ...labelStyle, marginBottom: 0 }}>{profile.label}</label>
                    <input type="text" value={profile.url} onChange={e => updateOtherProfile(index, e.target.value)}
                      placeholder="https://" style={inputStyle} />
                    <button onClick={() => removeOtherProfile(index)} style={{ padding: '8px 10px', background: '#FEE2E2', color: '#DC2626', border: '1px solid #FECACA', borderRadius: 6, cursor: 'pointer', fontSize: 14 }}>✕</button>
                  </div>
                ))}
              </div>
            )}

            <button type="button" onClick={addOtherProfile} style={{ ...btnSecondary, alignSelf: 'flex-start', display: 'inline-flex', alignItems: 'center', gap: 6, marginTop: 4 }}>
              + Add another profile
            </button>
          </div>
        </div>
      )}

      {/* ══════════════════════════════════════════════════════════════════════
          Section: Advanced Info
      ══════════════════════════════════════════════════════════════════════ */}
      {activeSection === 'advanced' && (
        <>
          {/* Description & Contact */}
          <div style={card}>
            <div style={{ fontSize: 15, fontWeight: 600, color: '#1E1E2E', marginBottom: 4 }}>About</div>
            <p style={{ fontSize: 13, color: '#64748B', marginTop: 0, marginBottom: 20 }}>A brief public description and contact email.</p>
            <div style={{ display: 'flex', flexDirection: 'column', gap: 16 }}>
              <div>
                <label style={labelStyle}>Description</label>
                <textarea value={schema.description} onChange={e => updateField('description', e.target.value)}
                  placeholder="Brief description of your organization…" rows={4}
                  style={{ ...inputStyle, resize: 'vertical', lineHeight: 1.6 }} />
              </div>
              <div>
                <label style={labelStyle}>Email address</label>
                <input type="email" value={schema.email} onChange={e => updateField('email', e.target.value)}
                  placeholder="info@example.com" style={inputStyle} />
              </div>
            </div>
          </div>

          {/* Legal */}
          <div style={card}>
            <div style={{ fontSize: 15, fontWeight: 600, color: '#1E1E2E', marginBottom: 4 }}>Legal &amp; Registration</div>
            <p style={{ fontSize: 13, color: '#64748B', marginTop: 0, marginBottom: 20 }}>Formal identifiers that boost trust signals for your entity.</p>
            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 16 }}>
              <div>
                <label style={labelStyle}>Legal name</label>
                <input type="text" value={schema.legalName} onChange={e => updateField('legalName', e.target.value)}
                  placeholder="e.g., Westview Manufacturing Inc." style={inputStyle} />
              </div>
              <div>
                <label style={labelStyle}>Founding date</label>
                <input type="date" value={schema.foundingDate} onChange={e => updateField('foundingDate', e.target.value)}
                  style={inputStyle} />
              </div>
              <div>
                <label style={labelStyle}>LEI code</label>
                <input type="text" value={schema.leiCode} onChange={e => updateField('leiCode', e.target.value)}
                  placeholder="Legal Entity Identifier" style={inputStyle} />
                <div style={hintStyle}>20-character ISO 17442 identifier.</div>
              </div>
              <div>
                <label style={labelStyle}>NAICS code</label>
                <input type="text" value={schema.naics} onChange={e => updateField('naics', e.target.value)}
                  placeholder="e.g., 3441" style={inputStyle} />
                <div style={hintStyle}>North American Industry Classification System.</div>
              </div>
            </div>
          </div>
        </>
      )}

      {/* ── JSON Preview ──────────────────────────────────────────────────── */}
      {previewMode && (
        <div style={{ marginTop: 4, background: '#0F172A', padding: '20px 24px', borderRadius: 12, border: '1px solid #1E293B', overflow: 'auto' }}>
          <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: 14 }}>
            <span style={{ fontSize: 12, fontWeight: 600, color: '#64748B', textTransform: 'uppercase', letterSpacing: '0.5px' }}>JSON-LD Preview</span>
            <button
              onClick={() => { navigator.clipboard.writeText(JSON.stringify({ ...schema, '@type': entityType }, null, 2)); showToast('Copied to clipboard'); }}
              style={{ padding: '4px 10px', background: 'rgba(255,255,255,0.08)', border: '1px solid rgba(255,255,255,0.12)', borderRadius: 6, color: '#94A3B8', fontSize: 12, cursor: 'pointer' }}>
              📋 Copy
            </button>
          </div>
          <pre style={{ color: '#94A3B8', fontSize: 12, margin: 0, fontFamily: 'monospace', lineHeight: 1.7 }}>
            {JSON.stringify({ ...schema, '@type': entityType }, null, 2)}
          </pre>
        </div>
      )}

      {/* ── Toast ─────────────────────────────────────────────────────────── */}
      {toast.show && (
        <div style={{
          position: 'fixed', bottom: 24, right: 24,
          padding: '12px 20px', borderRadius: 8,
          boxShadow: '0 4px 16px rgba(0,0,0,0.12)',
          display: 'flex', alignItems: 'center', gap: 10,
          zIndex: 9999, color: '#fff', fontSize: 13, fontWeight: 500,
          background: toast.type === 'error' ? '#EF4444' : '#22C55E',
        }}>
          <span>{toast.type === 'error' ? '✕' : '✓'}</span>
          {toast.message}
        </div>
      )}
    </div>
  );
};

export default SiteRepresentation;
