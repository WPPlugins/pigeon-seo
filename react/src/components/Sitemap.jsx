import React, { useState, useEffect } from 'react';

const Sitemap = () => {
  const [sitemapData, setSitemapData] = useState({
    url: '/sitemap.xml',
    lastGenerated: null,
    urlCount: 0,
    postTypes: {
      post: true,
      page: true,
      product: false
    },
    customPostTypes: [],
    taxonomies: {
      category: true,
      post_tag: true,
      product_cat: false
    },
    priorities: {
      homepage: 1.0,
      post: 0.8,
      page: 0.8,
      category: 0.6
    },
    exclusions: [],
    regenerationFrequency: 'manual'
  });

  const [newExclusion, setNewExclusion] = useState('');
  const [isLoading, setIsLoading] = useState(true);
  const [isSaving, setIsSaving] = useState(false);
  const [isRegenerating, setIsRegenerating] = useState(false);
  const [toast, setToast] = useState({ show: false, message: '', type: 'success' });

  const restUrl = window.seopigeonData?.restUrl || '/wp-json/seopigeon/v1/';
  const nonce = window.seopigeonData?.nonce || '';

  useEffect(() => {
    loadSitemapData();
  }, []);

  const loadSitemapData = async () => {
    try {
      const response = await fetch(`${restUrl}sitemap`, {
        headers: { 'X-WP-Nonce': nonce }
      });
      if (response.ok) {
        const data = await response.json();
        setSitemapData(prev => ({
          ...prev,
          ...data,
          postTypes: data.postTypes || prev.postTypes,
          taxonomies: data.taxonomies || prev.taxonomies,
          priorities: data.priorities || prev.priorities,
          exclusions: data.exclusions || prev.exclusions,
          customPostTypes: data.customPostTypes || prev.customPostTypes,
          regenerationFrequency: data.regenerationFrequency || 'manual'
        }));
      }
    } catch (error) {
      console.error('Failed to load sitemap data:', error);
      showToast('Error loading sitemap data', 'error');
    } finally {
      setIsLoading(false);
    }
  };

  const showToast = (message, type = 'success') => {
    setToast({ show: true, message, type });
    setTimeout(() => setToast({ show: false, message: '', type: 'success' }), 3000);
  };

  const saveSettings = async () => {
    setIsSaving(true);
    try {
      const response = await fetch(`${restUrl}sitemap`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-WP-Nonce': nonce
        },
        body: JSON.stringify({
          priorities: sitemapData.priorities,
          exclusions: sitemapData.exclusions,
          regenerationFrequency: sitemapData.regenerationFrequency
        })
      });
      if (response.ok) {
        showToast('Settings saved successfully');
      } else {
        showToast('Error saving settings', 'error');
      }
    } catch (error) {
      console.error('Failed to save settings:', error);
      showToast('Error saving settings', 'error');
    } finally {
      setIsSaving(false);
    }
  };

  const regenerateSitemap = async () => {
    setIsRegenerating(true);
    try {
      const response = await fetch(`${restUrl}sitemap/regenerate`, {
        method: 'POST',
        headers: { 'X-WP-Nonce': nonce }
      });
      if (response.ok) {
        const data = await response.json();
        setSitemapData(prev => ({
          ...prev,
          lastGenerated: data.lastGenerated || new Date().toISOString(),
          urlCount: data.urlCount || prev.urlCount
        }));
        showToast('Sitemap regenerated successfully');
      } else {
        showToast('Error regenerating sitemap', 'error');
      }
    } catch (error) {
      console.error('Failed to regenerate sitemap:', error);
      showToast('Error regenerating sitemap', 'error');
    } finally {
      setIsRegenerating(false);
    }
  };

  const handlePriorityChange = (key, value) => {
    setSitemapData(prev => ({
      ...prev,
      priorities: { ...prev.priorities, [key]: parseFloat(value) }
    }));
  };

  const addExclusion = () => {
    if (!newExclusion.trim()) return;
    setSitemapData(prev => ({
      ...prev,
      exclusions: [...prev.exclusions, newExclusion.trim()]
    }));
    setNewExclusion('');
  };

  const removeExclusion = (index) => {
    setSitemapData(prev => ({
      ...prev,
      exclusions: prev.exclusions.filter((_, i) => i !== index)
    }));
  };

  const formatDate = (dateString) => {
    if (!dateString) return 'Never';
    return new Date(dateString).toLocaleString();
  };

  const postTypeLabels = { post: 'Posts', page: 'Pages', product: 'Products' };
  const taxonomyLabels = { category: 'Categories', post_tag: 'Tags', product_cat: 'Product Categories' };
  const priorityLabels = { homepage: 'Homepage', post: 'Posts', page: 'Pages', category: 'Categories' };

  const frequencyOptions = [
    { value: 'manual', label: 'Manual only', description: 'Regenerate only when you click the button' },
    { value: 'daily', label: 'Daily', description: 'Regenerate once every 24 hours automatically' },
    { value: 'weekly', label: 'Weekly', description: 'Regenerate once every 7 days automatically' },
    { value: 'monthly', label: 'Monthly', description: 'Regenerate once every 30 days automatically' },
  ];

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
    margin: '0 0 20px 0',
    paddingBottom: 16,
    borderBottom: '1px solid #F0F0F5',
  };

  const statBox = {
    padding: '16px 20px',
    background: '#F8F9FB',
    borderRadius: 8,
    border: '1px solid #F0F0F5',
  };

  const btnPrimary = (disabled) => ({
    background: disabled ? '#93C5FD' : '#3B82F6',
    color: '#fff',
    border: 'none',
    borderRadius: 6,
    padding: '10px 20px',
    fontSize: 13,
    fontWeight: 600,
    cursor: disabled ? 'not-allowed' : 'pointer',
    display: 'inline-flex',
    alignItems: 'center',
    gap: 8,
    opacity: disabled ? 0.7 : 1,
  });

  const btnSuccess = (disabled) => ({
    background: disabled ? '#86EFAC' : '#22C55E',
    color: '#fff',
    border: 'none',
    borderRadius: 6,
    padding: '10px 20px',
    fontSize: 13,
    fontWeight: 600,
    cursor: disabled ? 'not-allowed' : 'pointer',
    display: 'inline-flex',
    alignItems: 'center',
    gap: 8,
    opacity: disabled ? 0.7 : 1,
  });

  const btnDanger = {
    background: '#FEE2E2',
    color: '#DC2626',
    border: '1px solid #FECACA',
    borderRadius: 6,
    padding: '6px 12px',
    fontSize: 12,
    fontWeight: 500,
    cursor: 'pointer',
    display: 'inline-flex',
    alignItems: 'center',
    gap: 4,
  };

  if (isLoading) {
    return (
      <div style={{ display: 'flex', justifyContent: 'center', alignItems: 'center', height: 200, color: '#64748B', fontSize: 14 }}>
        Loading sitemap settings...
      </div>
    );
  }

  return (
    <div style={{ display: 'flex', flexDirection: 'column', gap: 0 }}>

      {/* Page Header */}
      <div style={{ marginBottom: 28 }}>
        <h1 style={{ fontSize: 26, fontWeight: 700, color: '#1E1E2E', margin: '0 0 8px 0', lineHeight: 1.2 }}>
          Sitemap Settings
        </h1>
        <p style={{ fontSize: 15, color: '#64748B', margin: 0, lineHeight: 1.5 }}>
          Configure your XML sitemap generation and control which content is included.
        </p>
      </div>

      {/* Sitemap Status */}
      <div style={card}>
        <h2 style={sectionTitle}>Sitemap Status</h2>
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: 16, marginBottom: 20 }}>
          <div style={statBox}>
            <div style={{ fontSize: 11, fontWeight: 600, color: '#94A3B8', textTransform: 'uppercase', letterSpacing: '0.05em', marginBottom: 8 }}>Sitemap URL</div>
            <a
              href={sitemapData.url}
              target="_blank"
              rel="noopener noreferrer"
              style={{ color: '#3B82F6', textDecoration: 'none', fontSize: 13, display: 'flex', alignItems: 'center', gap: 4 }}
            >
              {sitemapData.url}
              <span style={{ fontSize: 11 }}>↗</span>
            </a>
          </div>
          <div style={statBox}>
            <div style={{ fontSize: 11, fontWeight: 600, color: '#94A3B8', textTransform: 'uppercase', letterSpacing: '0.05em', marginBottom: 8 }}>Last Generated</div>
            <div style={{ fontSize: 16, fontWeight: 600, color: '#1E293B' }}>{formatDate(sitemapData.lastGenerated)}</div>
          </div>
          <div style={statBox}>
            <div style={{ fontSize: 11, fontWeight: 600, color: '#94A3B8', textTransform: 'uppercase', letterSpacing: '0.05em', marginBottom: 8 }}>URLs in Sitemap</div>
            <div style={{ fontSize: 16, fontWeight: 600, color: '#1E293B' }}>{sitemapData.urlCount.toLocaleString()}</div>
          </div>
        </div>
        <button onClick={regenerateSitemap} disabled={isRegenerating} style={btnPrimary(isRegenerating)}>
          <span style={{ display: 'inline-block', animation: isRegenerating ? 'spin 1s linear infinite' : 'none' }}>⟳</span>
          {isRegenerating ? 'Regenerating...' : 'Regenerate Now'}
        </button>
      </div>

      {/* Auto Regeneration */}
      <div style={card}>
        <h2 style={sectionTitle}>Auto Regeneration</h2>
        <p style={{ fontSize: 13, color: '#64748B', margin: '0 0 16px 0', lineHeight: 1.6 }}>
          Choose how often your sitemap should be automatically regenerated. WordPress cron will handle the schedule.
        </p>
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(2, 1fr)', gap: 10 }}>
          {frequencyOptions.map((opt) => {
            const isSelected = sitemapData.regenerationFrequency === opt.value;
            return (
              <div
                key={opt.value}
                onClick={() => setSitemapData(prev => ({ ...prev, regenerationFrequency: opt.value }))}
                style={{
                  padding: '14px 16px',
                  borderRadius: 8,
                  border: isSelected ? '2px solid #3B82F6' : '1px solid #E2E8F0',
                  background: isSelected ? '#EFF6FF' : '#F8F9FB',
                  cursor: 'pointer',
                  display: 'flex',
                  alignItems: 'flex-start',
                  gap: 12,
                  transition: 'border-color 0.15s, background 0.15s',
                }}
              >
                <div style={{
                  width: 18,
                  height: 18,
                  borderRadius: '50%',
                  border: isSelected ? '5px solid #3B82F6' : '2px solid #CBD5E1',
                  background: '#fff',
                  marginTop: 1,
                  flexShrink: 0,
                  transition: 'border 0.15s',
                }} />
                <div>
                  <div style={{ fontSize: 13, fontWeight: 600, color: isSelected ? '#1D4ED8' : '#1E293B', marginBottom: 2 }}>
                    {opt.label}
                  </div>
                  <div style={{ fontSize: 12, color: '#64748B', lineHeight: 1.4 }}>
                    {opt.description}
                  </div>
                </div>
              </div>
            );
          })}
        </div>
        {sitemapData.regenerationFrequency !== 'manual' && (
          <div style={{ marginTop: 14, padding: '10px 14px', background: '#F0FDF4', border: '1px solid #BBF7D0', borderRadius: 8, fontSize: 12, color: '#15803D', display: 'flex', alignItems: 'center', gap: 6 }}>
            <span>✓</span>
            Sitemap will be automatically regenerated <strong>{sitemapData.regenerationFrequency}</strong>. Save settings to apply.
          </div>
        )}
      </div>

      {/* Included Content */}
      <div style={card}>
        <h2 style={sectionTitle}>Included Content</h2>
        <p style={{ fontSize: 13, color: '#64748B', margin: '0 0 16px 0', lineHeight: 1.6 }}>
          The following content types are automatically included based on their indexing settings.
          Manage indexing in <strong style={{ color: '#1E293B' }}>Post Types</strong> and <strong style={{ color: '#1E293B' }}>Categories &amp; tags</strong> sections.
        </p>
        <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 16 }}>
          <div style={statBox}>
            <div style={{ fontSize: 11, fontWeight: 600, color: '#94A3B8', textTransform: 'uppercase', letterSpacing: '0.05em', marginBottom: 8 }}>Post Types in Sitemap</div>
            <div style={{ fontSize: 14, fontWeight: 600, color: '#1E293B' }}>
              {Object.entries(sitemapData.postTypes)
                .filter(([_, enabled]) => enabled)
                .map(([pt]) => postTypeLabels[pt] || pt)
                .concat(sitemapData.customPostTypes.filter(cpt => cpt.enabled).map(cpt => cpt.label))
                .join(', ') || 'None'}
            </div>
          </div>
          <div style={statBox}>
            <div style={{ fontSize: 11, fontWeight: 600, color: '#94A3B8', textTransform: 'uppercase', letterSpacing: '0.05em', marginBottom: 8 }}>Taxonomies in Sitemap</div>
            <div style={{ fontSize: 14, fontWeight: 600, color: '#1E293B' }}>
              {Object.entries(sitemapData.taxonomies)
                .filter(([_, enabled]) => enabled)
                .map(([t]) => taxonomyLabels[t] || t)
                .join(', ') || 'None'}
            </div>
          </div>
        </div>
      </div>

      {/* Exclusions */}
      <div style={card}>
        <h2 style={sectionTitle}>Exclusions</h2>
        <p style={{ fontSize: 13, color: '#64748B', margin: '0 0 16px 0' }}>
          Add URLs or patterns to exclude from the sitemap.
        </p>
        {sitemapData.exclusions.length > 0 ? (
          <div style={{ marginBottom: 16 }}>
            {sitemapData.exclusions.map((exclusion, index) => (
              <div key={index} style={{
                display: 'flex', alignItems: 'center', justifyContent: 'space-between',
                padding: '10px 14px', background: '#F8F9FB', borderRadius: 8,
                border: '1px solid #F0F0F5', marginBottom: 8,
              }}>
                <span style={{ fontSize: 13, color: '#1E293B', wordBreak: 'break-all' }}>{exclusion}</span>
                <button onClick={() => removeExclusion(index)} style={btnDanger}>
                  ✕ Remove
                </button>
              </div>
            ))}
          </div>
        ) : (
          <div style={{
            textAlign: 'center', padding: '28px 20px', color: '#94A3B8', fontSize: 13,
            background: '#F8F9FB', borderRadius: 8, border: '1px dashed #E2E8F0', marginBottom: 16,
          }}>
            No exclusions added yet.
          </div>
        )}
        <div style={{ display: 'flex', gap: 10 }}>
          <input
            type="text"
            value={newExclusion}
            onChange={(e) => setNewExclusion(e.target.value)}
            onKeyPress={(e) => e.key === 'Enter' && addExclusion()}
            placeholder="Enter URL or pattern to exclude..."
            style={{
              flex: 1, padding: '10px 12px', border: '1px solid #E2E8F0',
              borderRadius: 6, fontSize: 13, color: '#1E293B', outline: 'none',
              background: '#fff',
            }}
          />
          <button onClick={addExclusion} disabled={!newExclusion.trim()} style={btnSuccess(!newExclusion.trim())}>
            + Add
          </button>
        </div>
      </div>

      {/* Save Button */}
      <div style={{ display: 'flex', justifyContent: 'flex-end' }}>
        <button onClick={saveSettings} disabled={isSaving} style={btnSuccess(isSaving)}>
          <span>{isSaving ? '⟳' : '💾'}</span>
          {isSaving ? 'Saving...' : 'Save Settings'}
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
          animation: 'slideIn 0.3s ease',
        }}>
          <span>{toast.type === 'error' ? '✕' : '✓'}</span>
          {toast.message}
        </div>
      )}

      <style>{`
        @keyframes slideIn {
          from { transform: translateY(20px); opacity: 0; }
          to { transform: translateY(0); opacity: 1; }
        }
        @keyframes spin {
          from { transform: rotate(0deg); }
          to { transform: rotate(360deg); }
        }
      `}</style>
    </div>
  );
};

export default Sitemap;
