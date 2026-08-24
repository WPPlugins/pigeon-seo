import React, { useState, useEffect } from 'react';

const Settings = () => {
  const [settings, setSettings] = useState({
    defaultTitleTemplate: '%post_title% | %site_name%',
    defaultMetaDescriptionLength: 160,
    autoGenerateSitemap: true,
    enableAiForAllPosts: false,
    postTypes: {
      post: { enabled: true, showMetaBox: true },
      page: { enabled: true, showMetaBox: true },
      product: { enabled: true, showMetaBox: true }
    }
  });

  const [isSaving, setIsSaving] = useState(false);
  const [toast, setToast] = useState({ show: false, message: '', type: 'success' });
  const [isLoading, setIsLoading] = useState(true);

  useEffect(() => { loadSettings(); }, []);

  const loadSettings = async () => {
    try {
      const response = await fetch(`${window.seopigeonData?.restUrl || '/wp-json/seopigeon/v1/'}settings`, {
        headers: { 'X-WP-Nonce': window.seopigeonData?.nonce || '' }
      });
      if (response.ok) {
        const data = await response.json();
        if (data) {
          setSettings(prev => ({ ...prev, ...data, postTypes: data.postTypes || prev.postTypes }));
        }
      }
    } catch (error) {
      console.error('Failed to load settings:', error);
    } finally {
      setIsLoading(false);
    }
  };

  const showToast = (message, type = 'success') => {
    setToast({ show: true, message, type });
    setTimeout(() => setToast({ show: false, message: '', type: 'success' }), 3000);
  };

  const handleInputChange = (field, value) => setSettings(prev => ({ ...prev, [field]: value }));

  const handlePostTypeChange = (postType, field, value) => {
    setSettings(prev => ({
      ...prev,
      postTypes: { ...prev.postTypes, [postType]: { ...prev.postTypes[postType], [field]: value } }
    }));
  };

  const saveSettings = async () => {
    setIsSaving(true);
    try {
      const response = await fetch(`${window.seopigeonData?.restUrl || '/wp-json/seopigeon/v1/'}settings`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': window.seopigeonData?.nonce || '' },
        body: JSON.stringify(settings)
      });
      if (response.ok) {
        showToast('Settings saved successfully');
      } else {
        showToast('Error saving settings', 'error');
      }
    } catch (error) {
      showToast('Error saving settings', 'error');
    } finally {
      setIsSaving(false);
    }
  };

  const card = {
    background: '#fff',
    borderRadius: 12,
    border: '1px solid #F0F0F5',
    boxShadow: '0 2px 8px rgba(0,0,0,0.05)',
    padding: 24,
    marginBottom: 20,
  };

  const sectionTitle = {
    fontSize: 15,
    fontWeight: 600,
    color: '#1E1E2E',
    margin: '0 0 16px 0',
    paddingBottom: 14,
    borderBottom: '1px solid #F0F0F5',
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
    boxSizing: 'border-box',
    outline: 'none',
    fontFamily: 'inherit',
    background: '#fff',
  };

  const Toggle = ({ checked, onChange }) => (
    <div
      onClick={onChange}
      style={{
        width: 44, height: 24, borderRadius: 12, flexShrink: 0,
        background: checked ? '#3B82F6' : '#CBD5E1',
        position: 'relative', cursor: 'pointer', transition: 'background 0.2s',
      }}
    >
      <div style={{
        position: 'absolute', top: 2,
        left: checked ? 22 : 2,
        width: 20, height: 20,
        borderRadius: '50%', background: '#fff',
        transition: 'left 0.2s', boxShadow: '0 1px 3px rgba(0,0,0,0.2)',
      }} />
    </div>
  );

  if (isLoading) {
    return (
      <div style={{ display: 'flex', justifyContent: 'center', alignItems: 'center', height: 200, color: '#64748B', fontSize: 14 }}>
        Loading settings...
      </div>
    );
  }

  return (
    <div style={{ maxWidth: 720 }}>
      {/* Page Header */}
      <div style={{ marginBottom: 28 }}>
        <h1 style={{ fontSize: 26, fontWeight: 700, color: '#1E1E2E', margin: '0 0 8px 0' }}>Settings</h1>
        <p style={{ fontSize: 15, color: '#64748B', margin: 0 }}>Configure global SEO defaults for your site.</p>
      </div>

      {/* General Settings */}
      <div style={card}>
        <div style={sectionTitle}>General Settings</div>

        <div style={{ marginBottom: 20 }}>
          <label style={labelStyle}>Default SEO Title Template</label>
          <input
            type="text"
            value={settings.defaultTitleTemplate}
            onChange={(e) => handleInputChange('defaultTitleTemplate', e.target.value)}
            style={inputStyle}
            placeholder="%post_title% | %site_name%"
          />
          <div style={{ fontSize: 11, color: '#94A3B8', marginTop: 6 }}>
            Available variables: %post_title%, %site_name%, %sep%
          </div>
        </div>

        <div style={{ marginBottom: 20 }}>
          <label style={labelStyle}>
            Default Meta Description Length
            <span style={{ marginLeft: 8, color: '#3B82F6', fontWeight: 700 }}>{settings.defaultMetaDescriptionLength}</span>
          </label>
          <input
            type="range"
            min={120}
            max={170}
            value={settings.defaultMetaDescriptionLength}
            onChange={(e) => handleInputChange('defaultMetaDescriptionLength', parseInt(e.target.value))}
            style={{ width: '100%', accentColor: '#3B82F6' }}
          />
          <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: 11, color: '#94A3B8', marginTop: 4 }}>
            <span>120 (min)</span>
            <span>160 (recommended)</span>
            <span>170 (max)</span>
          </div>
        </div>

        <div style={{ display: 'flex', flexDirection: 'column', gap: 0 }}>
          {[
            {
              field: 'autoGenerateSitemap',
              label: 'Auto-generate Sitemap',
              desc: 'Automatically generate XML sitemap for your site',
            },
            {
              field: 'enableAiForAllPosts',
              label: 'Enable AI for All Posts',
              desc: 'Automatically generate SEO suggestions for all post types',
            },
          ].map((item, i) => (
            <div key={item.field} style={{
              display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 16,
              padding: '14px 0',
              borderBottom: i === 0 ? '1px solid #F8F9FB' : 'none',
            }}>
              <div>
                <div style={{ fontSize: 13, fontWeight: 600, color: '#1E293B', marginBottom: 2 }}>{item.label}</div>
                <div style={{ fontSize: 12, color: '#64748B' }}>{item.desc}</div>
              </div>
              <Toggle
                checked={settings[item.field]}
                onChange={() => handleInputChange(item.field, !settings[item.field])}
              />
            </div>
          ))}
        </div>
      </div>

      {/* Post Types */}
      <div style={card}>
        <div style={sectionTitle}>Post Types</div>
        <div style={{ display: 'flex', flexDirection: 'column', gap: 12 }}>
          {Object.entries(settings.postTypes).map(([postType, config]) => (
            <div key={postType} style={{
              padding: '16px 18px',
              background: '#F8F9FB',
              borderRadius: 8,
              border: '1px solid #F0F0F5',
            }}>
              <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: config.enabled ? 12 : 0 }}>
                <div style={{ fontSize: 14, fontWeight: 600, color: '#1E293B' }}>
                  {postType.charAt(0).toUpperCase() + postType.slice(1)}s
                </div>
                <Toggle
                  checked={config.enabled}
                  onChange={() => handlePostTypeChange(postType, 'enabled', !config.enabled)}
                />
              </div>
              {config.enabled && (
                <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
                  <input
                    type="checkbox"
                    id={`pt-metabox-${postType}`}
                    checked={config.showMetaBox}
                    onChange={(e) => handlePostTypeChange(postType, 'showMetaBox', e.target.checked)}
                    style={{ width: 14, height: 14, accentColor: '#3B82F6', cursor: 'pointer' }}
                  />
                  <label htmlFor={`pt-metabox-${postType}`} style={{ fontSize: 12, color: '#64748B', cursor: 'pointer' }}>
                    Show SEO meta box on edit screen
                  </label>
                </div>
              )}
            </div>
          ))}
        </div>
      </div>

      {/* Save */}
      <div style={{ display: 'flex', justifyContent: 'flex-end' }}>
        <button
          onClick={saveSettings}
          disabled={isSaving}
          style={{
            padding: '10px 28px',
            background: isSaving ? '#93C5FD' : '#3B82F6',
            color: '#fff', border: 'none', borderRadius: 6,
            fontSize: 13, fontWeight: 600,
            cursor: isSaving ? 'not-allowed' : 'pointer',
            display: 'inline-flex', alignItems: 'center', gap: 8,
            opacity: isSaving ? 0.7 : 1,
          }}
        >
          {isSaving ? '⟳ Saving...' : 'Save Changes'}
        </button>
      </div>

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
          <span>{toast.type === 'error' ? '✕' : '✓'}</span>
          {toast.message}
        </div>
      )}
    </div>
  );
};

export default Settings;
