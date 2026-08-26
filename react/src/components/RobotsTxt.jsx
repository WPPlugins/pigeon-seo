import React, { useState, useEffect } from 'react';
import { PageHead, Card, Toast, useToast, Loading } from './shell/ui';

const RobotsTxt = () => {
  const [content, setContent] = useState('');
  const [originalContent, setOriginalContent] = useState('');
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [testing, setTesting] = useState(false);
  const [testResult, setTestResult] = useState(null);
  const { toast, showToast, clearToast } = useToast();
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

  if (loading) return <Loading>Loading robots.txt…</Loading>;

  return (
    <div>
      <PageHead
        title="Robots.txt"
        sub="Control how search engine crawlers access your website."
        actions={
          <button type="button" className="pg-btn pg-btn-primary" onClick={saveRobotsTxt} disabled={!hasChanges || saving}>
            {saving ? 'Saving…' : 'Save'}
          </button>
        }
      />

      <div style={{ display: 'grid', gridTemplateColumns: 'minmax(0, 1fr) 300px', gap: 14, alignItems: 'start' }}>
        <div>
          <Card
            title="/robots.txt"
            actions={
              <>
                <button type="button" className="pg-btn pg-btn-sm" onClick={testRobotsTxt} disabled={testing}>
                  {testing ? 'Testing...' : 'Test'}
                </button>
                <button type="button" className="pg-btn pg-btn-sm" onClick={resetToDefault}>Reset</button>
              </>
            }
          >
            {/* Borderless full-bleed editor: the card supplies the frame, so the
                textarea drops pg-textarea's own border, padding and background. */}
            <textarea
              className="pg-input-mono"
              value={content}
              onChange={(e) => setContent(e.target.value)}
              placeholder="Enter your robots.txt content..."
              spellCheck={false}
              style={{
                display: 'block',
                width: '100%',
                minHeight: 480,
                padding: 18,
                border: 'none',
                outline: 'none',
                resize: 'vertical',
                fontSize: 12.5,
                lineHeight: 1.7,
                background: 'transparent',
                color: 'var(--pg-ink)',
                boxSizing: 'border-box',
              }}
            />
            <div className="pg-row" style={{ padding: '10px 18px', borderTop: '1px solid var(--pg-border)', background: 'var(--pg-subtle)' }}>
              <span className="pg-mono" style={{ fontSize: 11.5, color: 'var(--pg-light)' }}>
                {content.length} chars · {content.split('\n').length} lines
              </span>
              {hasChanges && <span className="pg-pill pg-pill-amber" style={{ marginLeft: 10 }}>Unsaved changes</span>}
              <button
                type="button"
                className="pg-btn pg-btn-dark pg-btn-sm"
                style={{ marginLeft: 'auto' }}
                onClick={saveRobotsTxt}
                disabled={!hasChanges || saving}
              >
                {saving ? 'Saving…' : 'Save'}
              </button>
            </div>
          </Card>
        </div>

        <div>
          <Card title="Analysis">
            {[
              { label: 'User-agents', value: stats.userAgentCount, good: stats.userAgentCount > 0 },
              { label: 'Rules', value: stats.ruleCount, good: stats.ruleCount > 0 },
              { label: 'Default rule (*)', value: stats.hasDefault ? 'Yes' : 'No', good: stats.hasDefault },
              { label: 'Sitemap', value: stats.hasSitemap ? 'Yes' : 'No', good: stats.hasSitemap },
            ].map((stat) => (
              <div key={stat.label} className="pg-row" style={{ justifyContent: 'space-between', padding: '10px 18px', borderTop: '1px solid var(--pg-border)' }}>
                <span style={{ fontSize: 12, color: 'var(--pg-muted)' }}>{stat.label}</span>
                <span className="pg-mono" style={{ fontSize: 12, fontWeight: 700, color: stat.good ? 'var(--pg-green)' : 'var(--pg-red)' }}>
                  {stat.value}
                </span>
              </div>
            ))}

            {testResult && (
              <div
                style={{
                  margin: 14,
                  padding: '11px 13px',
                  borderRadius: 10,
                  fontSize: 12,
                  background: testResult.valid ? 'var(--pg-green-bg)' : 'var(--pg-red-bg)',
                  color: testResult.valid ? 'var(--pg-green)' : 'var(--pg-red)',
                }}
              >
                <div style={{ fontWeight: 700, marginBottom: 4 }}>{testResult.valid ? 'Valid' : 'Invalid'}</div>
                <div>{testResult.message}</div>
              </div>
            )}
          </Card>

          <Card title="Quick Templates">
            <div className="pg-card-body pg-stack" style={{ gap: 8 }}>
              {ruleTemplates.map((template) => (
                <button
                  key={template.name}
                  type="button"
                  className="pg-package"
                  style={{ fontSize: 13, fontWeight: 700 }}
                  onClick={() => insertTemplate(template.value)}
                >
                  + {template.name}
                </button>
              ))}
            </div>
          </Card>

          <Card title="Add Bot Rule">
            <div className="pg-card-body" style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 6 }}>
              {popularBots.map((bot) => (
                <button
                  key={bot.userAgent}
                  type="button"
                  className="pg-btn pg-btn-sm"
                  onClick={() => insertBotRule(bot.userAgent)}
                >
                  {bot.name}
                </button>
              ))}
            </div>
          </Card>

          <Card title="Quick Help">
            <div className="pg-card-body pg-stack" style={{ gap: 10, fontSize: 12, color: 'var(--pg-light)', lineHeight: 1.6 }}>
              <div><strong style={{ color: 'var(--pg-ink)' }}>User-agent:</strong> The bot name (use <code className="pg-chip">*</code> for all)</div>
              <div><strong style={{ color: 'var(--pg-ink)' }}>Disallow:</strong> Paths to block (empty = allow all)</div>
              <div><strong style={{ color: 'var(--pg-ink)' }}>Allow:</strong> Paths to allow (overrides Disallow)</div>
              <div><strong style={{ color: 'var(--pg-ink)' }}>Sitemap:</strong> URL to your sitemap file</div>
            </div>
          </Card>
        </div>
      </div>

      <Toast toast={toast} onDone={clearToast} />
    </div>
  );
};

export default RobotsTxt;
