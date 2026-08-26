import React, { useState, useEffect } from 'react';
import { PageHead, Card, Toast, useToast, CopyButton, Loading, Empty } from './shell/ui';

const POST_TYPE_LABELS = { post: 'Posts', page: 'Pages', product: 'Products' };
const TAXONOMY_LABELS = { category: 'Categories', post_tag: 'Tags', product_cat: 'Product Categories' };

const FREQUENCY_OPTIONS = [
  { value: 'manual', label: 'Manual only', description: 'Regenerate only when you click the button' },
  { value: 'daily', label: 'Daily', description: 'Regenerate once every 24 hours automatically' },
  { value: 'weekly', label: 'Weekly', description: 'Regenerate once every 7 days automatically' },
  { value: 'monthly', label: 'Monthly', description: 'Regenerate once every 30 days automatically' },
];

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
    // Priorities have no editor on this screen; they are held in state only so the
    // save below posts back whatever the server already had.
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
  const { toast, showToast, clearToast } = useToast();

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

  if (isLoading) return <Loading>Loading sitemap settings…</Loading>;

  const included = [
    ...Object.entries(sitemapData.postTypes || {}).map(([name, on]) => ({ name, label: POST_TYPE_LABELS[name] || name, on, kind: 'Post type' })),
    ...(sitemapData.customPostTypes || []).map((cpt) => ({ name: cpt.name, label: cpt.label, on: cpt.enabled, kind: 'Post type' })),
    ...Object.entries(sitemapData.taxonomies || {}).map(([name, on]) => ({ name, label: TAXONOMY_LABELS[name] || name, on, kind: 'Taxonomy' })),
  ];

  return (
    <div>
      <PageHead
        title="Sitemap"
        sub="The XML file that tells search engines which pages exist."
        actions={
          <>
            <button type="button" className="pg-btn" onClick={regenerateSitemap} disabled={isRegenerating}>
              {isRegenerating ? 'Rebuilding…' : 'Rebuild now'}
            </button>
            <button type="button" className="pg-btn pg-btn-primary" onClick={saveSettings} disabled={isSaving}>
              {isSaving ? 'Saving…' : 'Save'}
            </button>
          </>
        }
      />

      <Card title="Your sitemap">
        <div className="pg-row" style={{ gap: 10, padding: '14px 18px', background: 'var(--pg-subtle)', borderBottom: '1px solid var(--pg-border)' }}>
          <span className="pg-mono" style={{ fontSize: 12.5, wordBreak: 'break-all' }}>{sitemapData.url}</span>
          <div className="pg-row" style={{ marginLeft: 'auto', gap: 8 }}>
            <CopyButton value={sitemapData.url} />
            <a className="pg-btn pg-btn-sm" href={sitemapData.url} target="_blank" rel="noopener noreferrer">Open</a>
          </div>
        </div>
        <div className="pg-row" style={{ gap: 28, padding: '14px 18px' }}>
          <div>
            <div className="pg-micro">URLs in sitemap</div>
            <div className="pg-mono" style={{ fontSize: 18, fontWeight: 800 }}>{sitemapData.urlCount.toLocaleString()}</div>
          </div>
          <div>
            <div className="pg-micro">Last generated</div>
            <div style={{ fontSize: 13, fontWeight: 700 }}>{formatDate(sitemapData.lastGenerated)}</div>
          </div>
        </div>
      </Card>

      <Card title="What goes in it">
        <p style={{ margin: 0, padding: '12px 18px 0', fontSize: 12, color: 'var(--pg-light)' }}>
          A type is included when it is set to be indexed. Change that in Post types and in Categories &amp; tags.
        </p>
        {included.length === 0 ? (
          <Empty>Nothing is being indexed yet.</Empty>
        ) : (
          included.map((row) => (
            <div key={`${row.kind}-${row.name}`} className="pg-row" style={{ gap: 12, padding: '12px 18px', borderTop: '1px solid var(--pg-border)' }}>
              <div>
                <div style={{ fontSize: 13, fontWeight: 700 }}>{row.label}</div>
                <div style={{ fontSize: 11.5, color: 'var(--pg-light)' }}>{row.kind} · <code className="pg-mono">{row.name}</code></div>
              </div>
              <span className={`pg-pill ${row.on ? 'pg-pill-green' : 'pg-pill-grey'}`} style={{ marginLeft: 'auto' }}>
                {row.on ? 'IN SITEMAP' : 'EXCLUDED'}
              </span>
            </div>
          ))
        )}
      </Card>

      <Card title="How often it rebuilds">
        <div className="pg-card-body">
          <p style={{ margin: '0 0 12px', fontSize: 12, color: 'var(--pg-light)' }}>
            Choose how often your sitemap should be automatically regenerated. WordPress cron will handle the schedule.
          </p>
          <div className="pg-grid-2">
            {FREQUENCY_OPTIONS.map((opt) => {
              const isSelected = sitemapData.regenerationFrequency === opt.value;
              return (
                <button
                  key={opt.value}
                  type="button"
                  className={`pg-package${isSelected ? ' is-selected' : ''}`}
                  style={{ alignItems: 'flex-start', flexDirection: 'column', gap: 3 }}
                  onClick={() => setSitemapData(prev => ({ ...prev, regenerationFrequency: opt.value }))}
                >
                  <span style={{ fontSize: 13, fontWeight: 700 }}>{opt.label}</span>
                  <span style={{ fontSize: 11.5, color: 'var(--pg-light)' }}>{opt.description}</span>
                </button>
              );
            })}
          </div>
          {sitemapData.regenerationFrequency !== 'manual' && (
            <div style={{ marginTop: 12, padding: '10px 12px', borderRadius: 10, fontSize: 12, fontWeight: 600, color: 'var(--pg-green)', background: 'var(--pg-green-bg)' }}>
              Sitemap will be automatically regenerated <strong>{sitemapData.regenerationFrequency}</strong>. Save to apply.
            </div>
          )}
        </div>
      </Card>

      <Card title="Leave these out">
        <div className="pg-card-body">
          {sitemapData.exclusions.length === 0 ? (
            <Empty>No exclusions added yet.</Empty>
          ) : (
            <div className="pg-stack" style={{ gap: 8, marginBottom: 12 }}>
              {sitemapData.exclusions.map((exclusion, index) => (
                <div key={`${exclusion}-${index}`} className="pg-row" style={{ gap: 10, background: 'var(--pg-subtle)', border: '1px solid var(--pg-border)', borderRadius: 10, padding: '9px 12px' }}>
                  <span className="pg-mono" style={{ fontSize: 12, wordBreak: 'break-all' }}>{exclusion}</span>
                  <button type="button" className="pg-btn pg-btn-sm" style={{ marginLeft: 'auto' }} onClick={() => removeExclusion(index)}>Remove</button>
                </div>
              ))}
            </div>
          )}
          <div className="pg-row" style={{ gap: 8 }}>
            <input
              type="text"
              className="pg-input pg-input-mono"
              value={newExclusion}
              onChange={(e) => setNewExclusion(e.target.value)}
              onKeyDown={(e) => e.key === 'Enter' && addExclusion()}
              placeholder="/private-page/ or /tag/*"
            />
            <button type="button" className="pg-btn" onClick={addExclusion} disabled={!newExclusion.trim()}>Add</button>
          </div>
        </div>
      </Card>

      <Toast toast={toast} onDone={clearToast} />
    </div>
  );
};

export default Sitemap;
