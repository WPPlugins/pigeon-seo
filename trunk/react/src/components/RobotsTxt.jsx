import React, { useState, useEffect } from 'react';

const RobotsTxt = () => {
  const [content, setContent] = useState('');
  const [originalContent, setOriginalContent] = useState('');
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [testing, setTesting] = useState(false);
  const [testResult, setTestResult] = useState(null);
  const [toast, setToast] = useState({ show: false, message: '', type: 'success' });
  const [stats, setStats] = useState({
    hasSitemap: false,
    userAgentCount: 0,
    ruleCount: 0,
    hasDefault: false
  });

  const restUrl = window.seopigeonData?.restUrl || '/wp-json/seopigeon/v1/';
  const nonce = window.seopigeonData?.nonce || '';

  const defaultTemplate = `User-agent: *
Disallow: /wp-admin/
Allow: /wp-admin/admin-ajax.php
Disallow: /wp-includes/
Disallow: /wp-content/plugins/
Disallow: /wp-content/themes/
Disallow: /search/
Disallow: /*?*
Allow: /*.css$
Allow: /*.js$

# Sitemap
Sitemap: ${window.location.origin}/sitemap.xml
`;

  const ruleTemplates = [
    { name: 'Block All', value: 'User-agent: *\nDisallow: /\n' },
    { name: 'Allow All', value: 'User-agent: *\nDisallow:\n' },
    { name: 'Block Admin', value: 'User-agent: *\nDisallow: /wp-admin/\n' },
    { name: 'Block Search', value: 'User-agent: *\nDisallow: /search/\nDisallow: /*?s=\n' },
    { name: 'Slow Crawlers', value: 'User-agent: *\nCrawl-delay: 10\n' },
  ];

  const popularBots = [
    { name: 'Googlebot', userAgent: 'Googlebot' },
    { name: 'Googlebot-Image', userAgent: 'Googlebot-Image' },
    { name: 'Bingbot', userAgent: 'Bingbot' },
    { name: 'Slurp (Yahoo)', userAgent: 'Slurp' },
    { name: 'DuckDuckBot', userAgent: 'DuckDuckBot' },
    { name: 'Baiduspider', userAgent: 'Baiduspider' },
    { name: 'YandexBot', userAgent: 'YandexBot' },
    { name: 'Facebook Bot', userAgent: 'facebookexternalhit' },
  ];

  useEffect(() => { loadRobotsTxt(); }, []);
  useEffect(() => { analyzeContent(); }, [content]);

  const showToast = (message, type = 'success') => {
    setToast({ show: true, message, type });
    setTimeout(() => setToast({ show: false, message: '', type: 'success' }), 3000);
  };

  const loadRobotsTxt = async () => {
    try {
      const response = await fetch(`${restUrl}robots-txt`, { headers: { 'X-WP-Nonce': nonce } });
      if (response.ok) {
        const data = await response.json();
        const txt = data.content || defaultTemplate;
        setContent(txt);
        setOriginalContent(txt);
      } else {
        setContent(defaultTemplate);
        setOriginalContent(defaultTemplate);
      }
    } catch (error) {
      console.error('Failed to load robots.txt:', error);
      setContent(defaultTemplate);
      setOriginalContent(defaultTemplate);
    } finally {
      setLoading(false);
    }
  };

  const saveRobotsTxt = async () => {
    setSaving(true);
    try {
      const response = await fetch(`${restUrl}robots-txt`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': nonce },
        body: JSON.stringify({ content })
      });
      if (response.ok) {
        setOriginalContent(content);
        showToast('robots.txt saved successfully');
      } else {
        showToast('Error saving robots.txt', 'error');
      }
    } catch (error) {
      showToast('Error saving robots.txt', 'error');
    } finally {
      setSaving(false);
    }
  };

  const testRobotsTxt = async () => {
    setTesting(true);
    setTestResult(null);
    try {
      const response = await fetch(`${restUrl}robots-txt/test`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': nonce },
        body: JSON.stringify({ content })
      });
      if (response.ok) {
        const data = await response.json();
        setTestResult(data);
      } else {
        showToast('Error testing robots.txt', 'error');
      }
    } catch (error) {
      showToast('Error testing robots.txt', 'error');
    } finally {
      setTesting(false);
    }
  };

  const analyzeContent = () => {
    const lines = content.split('\n');
    const hasSitemap = lines.some(line => line.toLowerCase().startsWith('sitemap:'));
    const userAgents = lines.filter(line => line.toLowerCase().startsWith('user-agent:'));
    const disallows = lines.filter(line => line.toLowerCase().startsWith('disallow:'));
    const allows = lines.filter(line => line.toLowerCase().startsWith('allow:'));
    setStats({
      hasSitemap,
      userAgentCount: userAgents.length,
      ruleCount: disallows.length + allows.length,
      hasDefault: userAgents.some(ua => ua.includes('*'))
    });
  };

  const insertTemplate = (template) => setContent(prev => prev + '\n' + template + '\n');
  const insertBotRule = (botName) => setContent(prev => prev + `\nUser-agent: ${botName}\nDisallow:\n\n`);
  const resetToDefault = () => {
    if (confirm('Reset to default? This will overwrite your current content.')) {
      setContent(defaultTemplate);
    }
  };

  const hasChanges = content !== originalContent;

  if (loading) {
    return (
      <div style={{ display: 'flex', justifyContent: 'center', alignItems: 'center', height: 200, color: '#64748B', fontSize: 14 }}>
        Loading robots.txt...
      </div>
    );
  }

  const card = {
    background: '#fff',
    borderRadius: 12,
    border: '1px solid #F0F0F5',
    boxShadow: '0 2px 8px rgba(0,0,0,0.05)',
    overflow: 'hidden',
  };

  const sideCard = {
    background: '#fff',
    borderRadius: 12,
    border: '1px solid #F0F0F5',
    boxShadow: '0 2px 8px rgba(0,0,0,0.05)',
    padding: 20,
  };

  return (
    <div>
      {/* Page Header */}
      <div style={{ marginBottom: 28 }}>
        <h1 style={{ fontSize: 26, fontWeight: 700, color: '#1E1E2E', margin: '0 0 8px 0' }}>
          Robots.txt
        </h1>
        <p style={{ fontSize: 15, color: '#64748B', margin: 0 }}>
          Control how search engine crawlers access your website.
        </p>
      </div>

      <div style={{ display: 'grid', gridTemplateColumns: '1fr 280px', gap: 24, alignItems: 'start' }}>

        {/* Editor Card */}
        <div style={card}>
          {/* Editor Header */}
          <div style={{
            display: 'flex', justifyContent: 'space-between', alignItems: 'center',
            padding: '14px 20px', background: '#F8F9FB', borderBottom: '1px solid #F0F0F5',
          }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
              <div style={{ width: 10, height: 10, borderRadius: '50%', background: '#F87171' }} />
              <div style={{ width: 10, height: 10, borderRadius: '50%', background: '#FBBF24' }} />
              <div style={{ width: 10, height: 10, borderRadius: '50%', background: '#34D399' }} />
              <span style={{ marginLeft: 8, fontSize: 12, fontWeight: 600, color: '#94A3B8', fontFamily: 'monospace' }}>
                /robots.txt
              </span>
            </div>
            <div style={{ display: 'flex', gap: 8 }}>
              <button
                onClick={testRobotsTxt}
                disabled={testing}
                style={{
                  padding: '6px 14px', fontSize: 12, fontWeight: 600,
                  background: '#F1F5F9', border: '1px solid #E2E8F0',
                  borderRadius: 6, cursor: testing ? 'not-allowed' : 'pointer',
                  color: '#1E293B', opacity: testing ? 0.7 : 1,
                }}
              >
                {testing ? 'Testing...' : 'Test'}
              </button>
              <button
                onClick={resetToDefault}
                style={{
                  padding: '6px 14px', fontSize: 12, fontWeight: 600,
                  background: '#FEE2E2', border: '1px solid #FECACA',
                  borderRadius: 6, cursor: 'pointer', color: '#DC2626',
                }}
              >
                Reset
              </button>
            </div>
          </div>

          {/* Textarea */}
          <textarea
            value={content}
            onChange={(e) => setContent(e.target.value)}
            style={{
              width: '100%', minHeight: 480, padding: 20,
              fontFamily: "'Fira Code', 'Cascadia Code', 'Courier New', monospace",
              fontSize: 13, lineHeight: 1.7,
              border: 'none', outline: 'none', resize: 'vertical',
              background: '#fff', color: '#1E293B',
              boxSizing: 'border-box', display: 'block',
            }}
            placeholder="Enter your robots.txt content..."
            spellCheck={false}
          />

          {/* Editor Footer */}
          <div style={{
            display: 'flex', justifyContent: 'space-between', alignItems: 'center',
            padding: '12px 20px', background: '#F8F9FB', borderTop: '1px solid #F0F0F5',
          }}>
            <span style={{ fontSize: 12, color: '#94A3B8' }}>
              {content.length} chars · {content.split('\n').length} lines
              {hasChanges && <span style={{ marginLeft: 8, color: '#F59E0B', fontWeight: 600 }}>● Unsaved changes</span>}
            </span>
            <button
              onClick={saveRobotsTxt}
              disabled={!hasChanges || saving}
              style={{
                padding: '9px 22px', fontSize: 13, fontWeight: 600,
                background: hasChanges ? '#3B82F6' : '#CBD5E1',
                color: '#fff', border: 'none', borderRadius: 6,
                cursor: hasChanges ? 'pointer' : 'not-allowed',
                display: 'inline-flex', alignItems: 'center', gap: 6,
              }}
            >
              {saving ? '⟳ Saving...' : 'Save Changes'}
            </button>
          </div>
        </div>

        {/* Sidebar */}
        <div style={{ display: 'flex', flexDirection: 'column', gap: 16 }}>

          {/* Analysis */}
          <div style={sideCard}>
            <div style={{ fontSize: 13, fontWeight: 600, color: '#1E1E2E', marginBottom: 14, paddingBottom: 12, borderBottom: '1px solid #F0F0F5' }}>
              Analysis
            </div>
            <div style={{ display: 'flex', flexDirection: 'column', gap: 0 }}>
              {[
                { label: 'User-agents', value: stats.userAgentCount, good: stats.userAgentCount > 0 },
                { label: 'Rules', value: stats.ruleCount, good: stats.ruleCount > 0 },
                { label: 'Default rule (*)', value: stats.hasDefault ? 'Yes' : 'No', good: stats.hasDefault },
                { label: 'Sitemap', value: stats.hasSitemap ? 'Yes' : 'No', good: stats.hasSitemap },
              ].map((stat, i) => (
                <div key={i} style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '10px 0', borderBottom: i < 3 ? '1px solid #F8F9FB' : 'none' }}>
                  <span style={{ fontSize: 12, color: '#64748B' }}>{stat.label}</span>
                  <span style={{ fontSize: 12, fontWeight: 700, color: stat.good ? '#16A34A' : '#DC2626' }}>
                    {stat.value}
                  </span>
                </div>
              ))}
            </div>

            {testResult && (
              <div style={{
                marginTop: 14, padding: '12px 14px', borderRadius: 8,
                background: testResult.valid ? '#DCFCE7' : '#FEE2E2',
                border: `1px solid ${testResult.valid ? '#BBF7D0' : '#FECACA'}`,
              }}>
                <div style={{ fontSize: 12, fontWeight: 700, color: testResult.valid ? '#15803D' : '#DC2626', marginBottom: 4 }}>
                  {testResult.valid ? '✓ Valid' : '✗ Invalid'}
                </div>
                <div style={{ fontSize: 12, color: '#1E293B' }}>{testResult.message}</div>
              </div>
            )}
          </div>

          {/* Quick Templates */}
          <div style={sideCard}>
            <div style={{ fontSize: 13, fontWeight: 600, color: '#1E1E2E', marginBottom: 12, paddingBottom: 12, borderBottom: '1px solid #F0F0F5' }}>
              Quick Templates
            </div>
            <div style={{ display: 'flex', flexDirection: 'column', gap: 6 }}>
              {ruleTemplates.map((template) => (
                <button
                  key={template.name}
                  onClick={() => insertTemplate(template.value)}
                  style={{
                    padding: '9px 12px', background: '#F8F9FB',
                    border: '1px solid #F0F0F5', borderRadius: 6,
                    cursor: 'pointer', fontSize: 12, fontWeight: 500,
                    color: '#1E293B', textAlign: 'left',
                  }}
                  onMouseEnter={e => { e.currentTarget.style.background = '#EFF6FF'; e.currentTarget.style.borderColor = '#BFDBFE'; }}
                  onMouseLeave={e => { e.currentTarget.style.background = '#F8F9FB'; e.currentTarget.style.borderColor = '#F0F0F5'; }}
                >
                  + {template.name}
                </button>
              ))}
            </div>
          </div>

          {/* Add Bot Rule */}
          <div style={sideCard}>
            <div style={{ fontSize: 13, fontWeight: 600, color: '#1E1E2E', marginBottom: 12, paddingBottom: 12, borderBottom: '1px solid #F0F0F5' }}>
              Add Bot Rule
            </div>
            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 6 }}>
              {popularBots.map((bot) => (
                <button
                  key={bot.userAgent}
                  onClick={() => insertBotRule(bot.userAgent)}
                  style={{
                    padding: '7px 8px', background: '#F8F9FB',
                    border: '1px solid #F0F0F5', borderRadius: 6,
                    cursor: 'pointer', fontSize: 11, fontWeight: 500,
                    color: '#1E293B', textAlign: 'center',
                  }}
                  onMouseEnter={e => { e.currentTarget.style.background = '#EFF6FF'; e.currentTarget.style.borderColor = '#BFDBFE'; }}
                  onMouseLeave={e => { e.currentTarget.style.background = '#F8F9FB'; e.currentTarget.style.borderColor = '#F0F0F5'; }}
                >
                  {bot.name}
                </button>
              ))}
            </div>
          </div>

          {/* Quick Help */}
          <div style={sideCard}>
            <div style={{ fontSize: 13, fontWeight: 600, color: '#1E1E2E', marginBottom: 12, paddingBottom: 12, borderBottom: '1px solid #F0F0F5' }}>
              Quick Help
            </div>
            <div style={{ display: 'flex', flexDirection: 'column', gap: 10, fontSize: 12, color: '#64748B', lineHeight: 1.6 }}>
              <div><strong style={{ color: '#1E293B' }}>User-agent:</strong> The bot name (use <code style={{ fontFamily: 'monospace', background: '#F1F5F9', padding: '1px 5px', borderRadius: 3, fontSize: 11 }}>*</code> for all)</div>
              <div><strong style={{ color: '#1E293B' }}>Disallow:</strong> Paths to block (empty = allow all)</div>
              <div><strong style={{ color: '#1E293B' }}>Allow:</strong> Paths to allow (overrides Disallow)</div>
              <div><strong style={{ color: '#1E293B' }}>Sitemap:</strong> URL to your sitemap file</div>
            </div>
          </div>

        </div>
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
      `}</style>
    </div>
  );
};

export default RobotsTxt;
