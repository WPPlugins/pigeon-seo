import React, { useState, useEffect, useCallback } from 'react';
import axios from 'axios';
import { GenerateAIButton } from './GenerateAIButton';

const getBaseUrl = () => window.seopigeonData?.restUrl || '/wp-json/seopigeon/v1/';
const getNonce = () => window.seopigeonData?.nonce || '';

const api = axios.create({
  headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': getNonce() },
});

// ── Sub-components ──────────────────────────────────────────────

const ScoreBadge = ({ score }) => {
  const config = score >= 80
    ? { bg: '#22C55E', label: 'Excellent' }
    : score >= 50
    ? { bg: '#F59E0B', label: 'Good' }
    : { bg: '#EF4444', label: 'Needs Work' };
  return (
    <span style={{ display: 'inline-flex', alignItems: 'center', padding: '4px 14px', borderRadius: 20, fontSize: 13, fontWeight: 600, color: '#fff', background: config.bg }}>
      {config.label} ({score}%)
    </span>
  );
};

const ProgressBar = ({ value, max = 100, thresholds = { good: 80, warning: 50 } }) => {
  const pct = Math.min((value / max) * 100, 100);
  const color = pct >= thresholds.good ? '#22C55E' : pct >= thresholds.warning ? '#F59E0B' : '#EF4444';
  return (
    <div style={{ width: '100%', height: 6, background: '#E2E8F0', borderRadius: 3, overflow: 'hidden', marginTop: 8 }}>
      <div style={{ width: `${pct}%`, height: '100%', background: color, borderRadius: 3, transition: 'all 0.3s ease' }} />
    </div>
  );
};

const ChecklistItem = ({ status, message }) => {
  const conf = {
    good: { icon: '✓', color: '#22C55E', bg: '#DCFCE7' },
    warning: { icon: '!', color: '#D97706', bg: '#FEF3C7' },
    bad: { icon: '✕', color: '#DC2626', bg: '#FEE2E2' },
  }[status] || { icon: '?', color: '#64748B', bg: '#F1F5F9' };
  return (
    <div style={{ display: 'flex', alignItems: 'center', padding: '7px 0', fontSize: 13, color: '#1E293B', borderBottom: '1px solid #F8F9FB' }}>
      <span style={{ display: 'inline-flex', alignItems: 'center', justifyContent: 'center', width: 20, height: 20, borderRadius: '50%', background: conf.bg, color: conf.color, fontSize: 11, marginRight: 10, fontWeight: 700, flexShrink: 0 }}>{conf.icon}</span>
      {message}
    </div>
  );
};

const GooglePreview = ({ title, url, description, device = 'desktop' }) => {
  const isMobile = device === 'mobile';
  return (
    <div style={{ background: '#fff', borderRadius: 10, padding: isMobile ? 16 : 20, fontFamily: 'Arial, sans-serif', maxWidth: isMobile ? 360 : 600, border: '1px solid #DFE1E5' }}>
      <div style={{ color: '#1A0DAB', fontSize: isMobile ? 16 : 20, lineHeight: 1.3, marginBottom: 6, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>
        {title || 'Example Page Title'}
      </div>
      <div style={{ color: '#006621', fontSize: isMobile ? 12 : 14, marginBottom: 4 }}>{url || 'https://example.com/page'}</div>
      <div style={{ color: '#545454', fontSize: isMobile ? 12 : 14, lineHeight: 1.4, overflow: 'hidden', textOverflow: 'ellipsis', display: '-webkit-box', WebkitLineClamp: isMobile ? 3 : 2, WebkitBoxOrient: 'vertical' }}>
        {description || 'Enter a meta description to improve your click-through rate from search results…'}
      </div>
    </div>
  );
};

const SocialPreview = ({ title, description, image, type = 'facebook' }) => {
  const isFacebook = type === 'facebook';
  return (
    <div style={{ background: '#fff', border: `1px solid ${isFacebook ? '#DDDFE2' : '#E1E8ED'}`, borderRadius: isFacebook ? 8 : 12, overflow: 'hidden', maxWidth: '100%', fontFamily: 'inherit' }}>
      <div style={{ height: 140, background: image ? `url(${image}) center/cover` : '#F1F5F9', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#94A3B8', fontSize: 32 }}>
        {!image && '🖼️'}
      </div>
      <div style={{ padding: 12, background: isFacebook ? '#F0F2F5' : '#fff' }}>
        {isFacebook && <div style={{ fontSize: 11, color: '#606770', textTransform: 'uppercase', marginBottom: 4 }}>{typeof window !== 'undefined' ? window.location.hostname : 'example.com'}</div>}
        <div style={{ fontSize: 14, fontWeight: 600, color: isFacebook ? '#1C1E21' : '#0F1419', lineHeight: 1.3, marginBottom: 4 }}>{title || 'Page Title'}</div>
        <div style={{ fontSize: 13, color: isFacebook ? '#606770' : '#536471', lineHeight: 1.4 }}>{description || 'Description…'}</div>
        {!isFacebook && <div style={{ fontSize: 12, color: '#536471', marginTop: 6 }}>🔗 {typeof window !== 'undefined' ? window.location.hostname : 'example.com'}</div>}
      </div>
    </div>
  );
};

// ── Main Component ───────────────────────────────────────────────

const SeoAnalysis = () => {
  const [posts, setPosts] = useState([]);
  const [selectedPost, setSelectedPost] = useState(null);
  const [analysis, setAnalysis] = useState(null);
  const [loading, setLoading] = useState(false);
  const [saving, setSaving] = useState(false);
  const [generating, setGenerating] = useState(false);
  const [activeTab, setActiveTab] = useState('analysis');
  const [deviceView, setDeviceView] = useState('desktop');
  const [toast, setToast] = useState({ show: false, message: '', type: 'success' });

  const [focusKeyword, setFocusKeyword] = useState('');
  const [seoTitle, setSeoTitle] = useState('');
  const [seoDescription, setSeoDescription] = useState('');
  const [content, setContent] = useState('');
  const [ogTitle, setOgTitle] = useState('');
  const [ogDescription, setOgDescription] = useState('');
  const [ogImage, setOgImage] = useState('');
  const [twitterTitle, setTwitterTitle] = useState('');
  const [twitterDescription, setTwitterDescription] = useState('');
  const [twitterImage, setTwitterImage] = useState('');

  const showToast = (message, type = 'success') => {
    setToast({ show: true, message, type });
    setTimeout(() => setToast({ show: false, message: '', type: 'success' }), 3000);
  };

  useEffect(() => { loadPosts(); }, []);

  useEffect(() => {
    if (selectedPost) performAnalysis();
  }, [focusKeyword, seoTitle, seoDescription, content]);

  const loadPosts = async () => {
    try {
      const response = await api.get(`${getBaseUrl()}posts?per_page=100`);
      setPosts(response.data.posts || []);
    } catch (error) { console.error('Error loading posts:', error); }
  };

  const loadAnalysis = async (postId) => {
    setLoading(true);
    try {
      const response = await api.get(`${getBaseUrl()}posts/${postId}/analysis`);
      const data = response.data;
      setAnalysis(data);
      setFocusKeyword(data.focus_keyword || '');
      setSeoTitle(data.seo_title || '');
      setSeoDescription(data.seo_description || '');
      setContent(data.content || '');
      setOgTitle(data.og_title || '');
      setOgDescription(data.og_description || '');
      setOgImage(data.og_image || '');
      setTwitterTitle(data.twitter_title || '');
      setTwitterDescription(data.twitter_description || '');
      setTwitterImage(data.twitter_image || '');
    } catch (error) { console.error('Error loading analysis:', error); }
    finally { setLoading(false); }
  };

  const performAnalysis = useCallback(() => {
    const checks = [];
    let score = 0;
    const titleLength = seoTitle.length;
    if (titleLength >= 50 && titleLength <= 60) { checks.push({ status: 'good', message: 'Title length is optimal (50-60 chars)' }); score += 25; }
    else if (titleLength >= 30 && titleLength <= 70) { checks.push({ status: 'warning', message: `Title length could be improved (${titleLength} chars)` }); score += 15; }
    else { checks.push({ status: 'bad', message: `Title length is ${titleLength === 0 ? 'missing' : 'not optimal'} (${titleLength} chars)` }); }
    const descLength = seoDescription.length;
    if (descLength >= 150 && descLength <= 160) { checks.push({ status: 'good', message: 'Meta description length is optimal (150-160 chars)' }); score += 25; }
    else if (descLength >= 120 && descLength <= 170) { checks.push({ status: 'warning', message: `Meta description could be improved (${descLength} chars)` }); score += 15; }
    else { checks.push({ status: 'bad', message: `Meta description is ${descLength === 0 ? 'missing' : 'not optimal'} (${descLength} chars)` }); }
    if (focusKeyword) {
      const kl = focusKeyword.toLowerCase();
      if (seoTitle.toLowerCase().includes(kl)) { checks.push({ status: 'good', message: 'Focus keyword found in title' }); score += 15; }
      else { checks.push({ status: 'bad', message: 'Focus keyword not found in title' }); }
      if (seoDescription.toLowerCase().includes(kl)) { checks.push({ status: 'good', message: 'Focus keyword found in description' }); score += 15; }
      else { checks.push({ status: 'bad', message: 'Focus keyword not found in description' }); }
      if (content.toLowerCase().includes(kl)) {
        const count = (content.toLowerCase().match(new RegExp(kl, 'g')) || []).length;
        const density = ((count / (content.split(/\s+/).length || 1)) * 100).toFixed(1);
        if (density >= 0.5 && density <= 2.5) { checks.push({ status: 'good', message: `Keyword density is good (${density}%)` }); score += 20; }
        else { checks.push({ status: 'warning', message: `Keyword density is ${density}% (optimal: 0.5-2.5%)` }); score += 10; }
      } else { checks.push({ status: 'bad', message: 'Focus keyword not found in content' }); }
    } else { checks.push({ status: 'bad', message: 'Focus keyword not set' }); }
    const wordCount = content.split(/\s+/).filter(w => w.length > 0).length;
    if (wordCount >= 300) { checks.push({ status: 'good', message: `Good content length (${wordCount} words)` }); score += 10; }
    else if (wordCount >= 150) { checks.push({ status: 'warning', message: `Content could be longer (${wordCount} words)` }); score += 5; }
    else { checks.push({ status: 'bad', message: `Content is too short (${wordCount} words)` }); }
    setAnalysis(prev => ({ ...prev, score: Math.min(score, 100), checks, word_count: wordCount, title_length: titleLength, description_length: descLength }));
  }, [focusKeyword, seoTitle, seoDescription, content]);

  const saveAnalysis = async () => {
    if (!selectedPost) return;
    setSaving(true);
    try {
      await api.post(`${getBaseUrl()}posts/${selectedPost}/analysis`, {
        focus_keyword: focusKeyword, seo_title: seoTitle, seo_description: seoDescription,
        og_title: ogTitle, og_description: ogDescription, og_image: ogImage,
        twitter_title: twitterTitle, twitter_description: twitterDescription, twitter_image: twitterImage
      });
      showToast('Analysis saved successfully');
    } catch (error) {
      showToast('Error saving analysis', 'error');
    } finally { setSaving(false); }
  };

  const generateWithAI = async (type) => {
    if (!selectedPost) return;
    setGenerating(true);
    try {
      const response = await api.post(`${getBaseUrl()}posts/${selectedPost}/generate-ai`, {
        type, focus_keyword: focusKeyword, current_title: seoTitle, current_description: seoDescription, content
      });
      const data = response.data;
      if (type === 'title') setSeoTitle(data.generated);
      else if (type === 'description') setSeoDescription(data.generated);
      else if (type === 'both') { setSeoTitle(data.title); setSeoDescription(data.description); }
    } catch (error) { console.error('Error generating with AI:', error); }
    finally { setGenerating(false); }
  };

  const handlePostSelect = (postId) => {
    setSelectedPost(postId);
    loadAnalysis(postId);
  };

  const selectedPostData = posts.find(p => p.id === selectedPost);

  const card = {
    background: '#fff', borderRadius: 12, border: '1px solid #F0F0F5',
    boxShadow: '0 2px 8px rgba(0,0,0,0.05)', padding: 24, marginBottom: 20,
  };
  const inputStyle = {
    width: '100%', padding: '10px 12px', border: '1px solid #E2E8F0', borderRadius: 6,
    fontSize: 13, color: '#1E293B', boxSizing: 'border-box', outline: 'none', fontFamily: 'inherit', background: '#fff',
  };
  const labelStyle = { display: 'block', fontSize: 13, fontWeight: 600, color: '#1E293B', marginBottom: 6 };

  const tabs = [
    { id: 'analysis', label: 'Analysis' },
    { id: 'preview', label: 'Google Preview' },
    { id: 'social', label: 'Social Preview' },
  ];

  return (
    <div style={{ maxWidth: 1100 }}>
      {/* Page Header */}
      <div style={{ marginBottom: 28 }}>
        <h1 style={{ fontSize: 26, fontWeight: 700, color: '#1E1E2E', margin: '0 0 8px 0' }}>SEO Analysis</h1>
        <p style={{ fontSize: 15, color: '#64748B', margin: 0 }}>Analyze and optimize individual posts and pages for search engines.</p>
      </div>

      {/* Post Selector */}
      <div style={card}>
        <label style={labelStyle}>Select Post or Page to Analyze</label>
        <select value={selectedPost || ''} onChange={e => handlePostSelect(Number(e.target.value))} style={{ ...inputStyle, cursor: 'pointer' }}>
          <option value="">— Select a post or page —</option>
          {posts.map(post => <option key={post.id} value={post.id}>{post.title} ({post.type})</option>)}
        </select>
      </div>

      {loading ? (
        <div style={{ ...card, display: 'flex', alignItems: 'center', justifyContent: 'center', gap: 12, padding: '40px', color: '#64748B', fontSize: 14 }}>
          <div style={{ width: 20, height: 20, border: '3px solid #E2E8F0', borderTop: '3px solid #3B82F6', borderRadius: '50%', animation: 'spin 1s linear infinite' }} />
          Loading analysis…
        </div>
      ) : selectedPost ? (
        <>
          {/* Tabs */}
          <div style={{ display: 'flex', gap: 4, marginBottom: 20, borderBottom: '2px solid #F0F0F5' }}>
            {tabs.map(tab => (
              <button key={tab.id} onClick={() => setActiveTab(tab.id)}
                style={{ padding: '10px 18px', background: 'transparent', border: 'none', borderBottom: `2px solid ${activeTab === tab.id ? '#3B82F6' : 'transparent'}`, marginBottom: -2, cursor: 'pointer', fontSize: 13, fontWeight: activeTab === tab.id ? 600 : 400, color: activeTab === tab.id ? '#3B82F6' : '#64748B' }}>
                {tab.label}
              </button>
            ))}
          </div>

          {/* Analysis Tab */}
          {activeTab === 'analysis' && (
            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 20 }}>
              {/* Left Column */}
              <div>
                {/* Score */}
                <div style={card}>
                  <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: 8 }}>
                    <div style={{ fontSize: 14, fontWeight: 600, color: '#1E293B' }}>SEO Score</div>
                    <ScoreBadge score={analysis?.score || 0} />
                  </div>
                  <ProgressBar value={analysis?.score || 0} />
                </div>

                {/* Focus Keyword */}
                <div style={card}>
                  <label style={{ ...labelStyle, color: '#3B82F6' }}>Focus Keyword</label>
                  <input type="text" value={focusKeyword} onChange={e => setFocusKeyword(e.target.value)} placeholder="Enter your main keyword phrase…" style={inputStyle} />
                  <div style={{ fontSize: 12, color: '#94A3B8', marginTop: 6 }}>The main keyword you want this page to rank for.</div>
                </div>

                {/* SEO Title */}
                <div style={card}>
                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 6 }}>
                    <label style={labelStyle}>SEO Title</label>
                    <span style={{ fontSize: 12, fontWeight: 600, color: seoTitle.length >= 50 && seoTitle.length <= 60 ? '#22C55E' : '#EF4444' }}>{seoTitle.length} / 60</span>
                  </div>
                  <input type="text" value={seoTitle} onChange={e => setSeoTitle(e.target.value)} placeholder={selectedPostData?.title || 'Enter SEO title…'} maxLength={70} style={{ ...inputStyle, marginBottom: 8 }} />
                  <ProgressBar value={seoTitle.length} max={60} thresholds={{ good: 83, warning: 50 }} />
                  <div style={{ marginTop: 10 }}>
                    <GenerateAIButton onClick={() => generateWithAI('title')} disabled={generating} loading={generating} />
                  </div>
                </div>

                {/* Meta Description */}
                <div style={card}>
                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 6 }}>
                    <label style={labelStyle}>Meta Description</label>
                    <span style={{ fontSize: 12, fontWeight: 600, color: seoDescription.length >= 150 && seoDescription.length <= 160 ? '#22C55E' : '#EF4444' }}>{seoDescription.length} / 160</span>
                  </div>
                  <textarea value={seoDescription} onChange={e => setSeoDescription(e.target.value)} placeholder="Enter a compelling description for search results…" maxLength={170} rows={3} style={{ ...inputStyle, marginBottom: 8, resize: 'vertical' }} />
                  <ProgressBar value={seoDescription.length} max={160} thresholds={{ good: 94, warning: 75 }} />
                  <div style={{ marginTop: 10 }}>
                    <GenerateAIButton onClick={() => generateWithAI('description')} disabled={generating} loading={generating} />
                  </div>
                </div>
              </div>

              {/* Right Column */}
              <div>
                <div style={card}>
                  <div style={{ fontSize: 14, fontWeight: 600, color: '#1E1E2E', marginBottom: 12 }}>SEO Checklist</div>
                  {analysis?.checks?.map((check, i) => <ChecklistItem key={i} status={check.status} message={check.message} />)}
                </div>

                <div style={card}>
                  <div style={{ fontSize: 14, fontWeight: 600, color: '#1E1E2E', marginBottom: 14 }}>Content Analysis</div>
                  <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 12, marginBottom: 14 }}>
                    {[
                      { label: 'Word Count', value: analysis?.word_count || 0, color: (analysis?.word_count || 0) >= 300 ? '#22C55E' : '#EF4444' },
                      { label: 'Keyword Density', value: (focusKeyword && content ? (((content.toLowerCase().match(new RegExp(focusKeyword.toLowerCase(), 'g')) || []).length / (content.split(/\s+/).length || 1)) * 100).toFixed(1) : '0') + '%', color: '#3B82F6' },
                    ].map((s, i) => (
                      <div key={i} style={{ background: '#F8F9FB', padding: '14px 16px', borderRadius: 8, border: '1px solid #F0F0F5' }}>
                        <div style={{ fontSize: 11, color: '#94A3B8', textTransform: 'uppercase', letterSpacing: '0.5px', marginBottom: 6 }}>{s.label}</div>
                        <div style={{ fontSize: 22, fontWeight: 700, color: s.color }}>{s.value}</div>
                      </div>
                    ))}
                  </div>
                  {focusKeyword && (
                    <div style={{ background: '#EFF6FF', padding: 14, borderRadius: 8, borderLeft: '3px solid #3B82F6' }}>
                      <div style={{ fontSize: 12, fontWeight: 600, color: '#1E293B', marginBottom: 8 }}>Keyword Usage</div>
                      <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 8, fontSize: 12, color: '#64748B' }}>
                        <div>Title: <strong style={{ color: seoTitle.toLowerCase().includes(focusKeyword.toLowerCase()) ? '#22C55E' : '#EF4444' }}>{seoTitle.toLowerCase().includes(focusKeyword.toLowerCase()) ? '✓' : '✗'}</strong></div>
                        <div>Description: <strong style={{ color: seoDescription.toLowerCase().includes(focusKeyword.toLowerCase()) ? '#22C55E' : '#EF4444' }}>{seoDescription.toLowerCase().includes(focusKeyword.toLowerCase()) ? '✓' : '✗'}</strong></div>
                        <div>In content: <strong style={{ color: '#1E293B' }}>{(content.toLowerCase().match(new RegExp(focusKeyword.toLowerCase(), 'g')) || []).length}×</strong></div>
                        <div>In headings: <strong style={{ color: '#1E293B' }}>{(content.match(/^#{1,6}\s+.+$/gm) || []).filter(h => h.toLowerCase().includes(focusKeyword.toLowerCase())).length}×</strong></div>
                      </div>
                    </div>
                  )}
                </div>
              </div>
            </div>
          )}

          {/* Preview Tab */}
          {activeTab === 'preview' && (
            <div style={card}>
              <div style={{ display: 'flex', gap: 10, marginBottom: 20 }}>
                {['desktop', 'mobile'].map(d => (
                  <button key={d} onClick={() => setDeviceView(d)}
                    style={{ padding: '8px 18px', border: `2px solid ${deviceView === d ? '#3B82F6' : '#E2E8F0'}`, background: deviceView === d ? '#EFF6FF' : '#fff', borderRadius: 8, cursor: 'pointer', fontSize: 13, fontWeight: deviceView === d ? 600 : 400, color: deviceView === d ? '#3B82F6' : '#64748B' }}>
                    {d === 'desktop' ? '🖥 Desktop' : '📱 Mobile'}
                  </button>
                ))}
              </div>
              <GooglePreview title={seoTitle || selectedPostData?.title} url={selectedPostData?.permalink} description={seoDescription} device={deviceView} />
            </div>
          )}

          {/* Social Tab */}
          {activeTab === 'social' && (
            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 20 }}>
              {[
                { title: 'Facebook / Open Graph', type: 'facebook', titleVal: ogTitle, setTitle: setOgTitle, descVal: ogDescription, setDesc: setOgDescription, imgVal: ogImage, setImg: setOgImage, titlePh: seoTitle || selectedPostData?.title, descPh: seoDescription },
                { title: 'Twitter / X', type: 'twitter', titleVal: twitterTitle, setTitle: setTwitterTitle, descVal: twitterDescription, setDesc: setTwitterDescription, imgVal: twitterImage, setImg: setTwitterImage, titlePh: seoTitle || selectedPostData?.title, descPh: seoDescription },
              ].map(s => (
                <div key={s.type} style={card}>
                  <div style={{ fontSize: 14, fontWeight: 600, color: '#1E1E2E', marginBottom: 16 }}>{s.title}</div>
                  <div style={{ marginBottom: 12 }}>
                    <label style={labelStyle}>{s.type === 'facebook' ? 'OG Title' : 'Twitter Title'}</label>
                    <input type="text" value={s.titleVal} onChange={e => s.setTitle(e.target.value)} placeholder={s.titlePh} style={inputStyle} />
                  </div>
                  <div style={{ marginBottom: 12 }}>
                    <label style={labelStyle}>{s.type === 'facebook' ? 'OG Description' : 'Twitter Description'}</label>
                    <textarea value={s.descVal} onChange={e => s.setDesc(e.target.value)} placeholder={s.descPh} rows={2} style={{ ...inputStyle, resize: 'vertical' }} />
                  </div>
                  <div style={{ marginBottom: 16 }}>
                    <label style={labelStyle}>Image URL</label>
                    <input type="text" value={s.imgVal} onChange={e => s.setImg(e.target.value)} placeholder="https://example.com/image.jpg" style={inputStyle} />
                  </div>
                  <div style={{ fontSize: 11, color: '#94A3B8', marginBottom: 8, textTransform: 'uppercase', letterSpacing: '0.5px' }}>Preview</div>
                  <SocialPreview title={s.titleVal || seoTitle || selectedPostData?.title} description={s.descVal || seoDescription} image={s.imgVal} type={s.type} />
                </div>
              ))}
            </div>
          )}

          {/* Save */}
          <div style={{ display: 'flex', justifyContent: 'flex-end', marginTop: 8 }}>
            <button onClick={saveAnalysis} disabled={saving}
              style={{ padding: '10px 28px', background: saving ? '#93C5FD' : '#3B82F6', color: '#fff', border: 'none', borderRadius: 8, fontSize: 13, fontWeight: 600, cursor: saving ? 'not-allowed' : 'pointer', opacity: saving ? 0.7 : 1 }}>
              {saving ? '⟳ Saving…' : 'Save Analysis'}
            </button>
          </div>
        </>
      ) : (
        <div style={{ ...card, textAlign: 'center', padding: '60px 40px' }}>
          <div style={{ fontSize: 48, marginBottom: 16 }}>📄</div>
          <div style={{ fontSize: 16, fontWeight: 600, color: '#1E293B', marginBottom: 8 }}>Select a Post to Analyze</div>
          <div style={{ fontSize: 14, color: '#64748B' }}>Choose a post or page from the dropdown above to start analyzing its SEO.</div>
        </div>
      )}

      {/* Toast */}
      {toast.show && (
        <div style={{ position: 'fixed', bottom: 24, right: 24, padding: '12px 20px', borderRadius: 8, boxShadow: '0 4px 16px rgba(0,0,0,0.12)', display: 'flex', alignItems: 'center', gap: 10, zIndex: 9999, color: '#fff', fontSize: 13, fontWeight: 500, background: toast.type === 'error' ? '#EF4444' : '#22C55E' }}>
          <span>{toast.type === 'error' ? '✕' : '✓'}</span>
          {toast.message}
        </div>
      )}
    </div>
  );
};

export default SeoAnalysis;
