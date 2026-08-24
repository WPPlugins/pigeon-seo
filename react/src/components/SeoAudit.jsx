import React, { useState, useEffect, useCallback } from 'react';
import { getAudit, quickFixAuditIssue } from '../api/wpApi';

const SeoAudit = () => {
  const [auditData, setAuditData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [runningAudit, setRunningAudit] = useState(false);
  const [error, setError] = useState(null);
  const [fixingPost, setFixingPost] = useState(null);
  const [activeTab, setActiveTab] = useState('overview');

  const fetchAudit = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const data = await getAudit();
      setAuditData(data);
    } catch (err) {
      setError('Failed to load audit data: ' + (err.message || 'Unknown error'));
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => { fetchAudit(); }, [fetchAudit]);

  const handleRunAudit = async () => {
    setRunningAudit(true);
    await new Promise(resolve => setTimeout(resolve, 1500));
    await fetchAudit();
    setRunningAudit(false);
  };

  const handleQuickFix = async (postId, issueType) => {
    setFixingPost(`${postId}-${issueType}`);
    try {
      await quickFixAuditIssue(postId, issueType);
      await fetchAudit();
    } catch (err) {
      console.error('Quick fix failed:', err);
    } finally {
      setFixingPost(null);
    }
  };

  const getScoreColor = (score) => {
    if (score >= 80) return '#22C55E';
    if (score >= 50) return '#F59E0B';
    return '#EF4444';
  };

  const getScoreLabel = (score) => {
    if (score >= 80) return 'Excellent';
    if (score >= 50) return 'Good';
    if (score >= 30) return 'Needs Improvement';
    return 'Poor';
  };

  const card = {
    background: '#fff',
    borderRadius: 12,
    border: '1px solid #F0F0F5',
    boxShadow: '0 2px 8px rgba(0,0,0,0.05)',
    padding: 24,
    marginBottom: 20,
  };

  const tabs = [
    { id: 'overview', label: 'Overview' },
    { id: 'titles', label: `Missing Titles${auditData ? ` (${auditData.posts_no_title.count})` : ''}` },
    { id: 'descriptions', label: `Missing Descriptions${auditData ? ` (${auditData.posts_no_description.count})` : ''}` },
    { id: 'images', label: `Images Without Alt${auditData ? ` (${auditData.images_no_alt.count})` : ''}` },
  ];

  const renderOverview = () => {
    if (!auditData) return null;
    const { seo_score, total_posts, posts_no_title, posts_no_description, images_no_alt } = auditData;

    const stats = [
      { label: 'Total Posts', value: total_posts, color: '#3B82F6', sub: 'posts & pages' },
      { label: 'Missing SEO Title', value: posts_no_title.count, color: posts_no_title.count > 0 ? '#EF4444' : '#22C55E', sub: posts_no_title.count === 0 ? 'All good!' : 'need attention' },
      { label: 'Missing Description', value: posts_no_description.count, color: posts_no_description.count > 0 ? '#EF4444' : '#22C55E', sub: posts_no_description.count === 0 ? 'All good!' : 'need attention' },
      { label: 'Images Without Alt', value: images_no_alt.count, color: images_no_alt.count > 0 ? '#F59E0B' : '#22C55E', sub: images_no_alt.count === 0 ? 'All good!' : 'need attention' },
    ];

    return (
      <div>
        {/* Score Card */}
        <div style={{ background: '#F8F9FB', borderRadius: 10, padding: '20px 24px', marginBottom: 20 }}>
          <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: 14 }}>
            <div>
              <div style={{ fontSize: 14, fontWeight: 600, color: '#1E293B', marginBottom: 4 }}>Overall SEO Score</div>
              <div style={{ fontSize: 13, color: '#64748B' }}>{getScoreLabel(seo_score)}</div>
            </div>
            <div style={{
              padding: '8px 20px',
              borderRadius: 20,
              color: '#fff',
              fontSize: 22,
              fontWeight: 700,
              background: getScoreColor(seo_score),
            }}>
              {seo_score}%
            </div>
          </div>
          <div style={{ height: 8, background: '#E2E8F0', borderRadius: 4, overflow: 'hidden' }}>
            <div style={{ width: `${seo_score}%`, height: '100%', background: getScoreColor(seo_score), borderRadius: 4, transition: 'width 0.5s ease' }} />
          </div>
        </div>

        {/* Stat Grid */}
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(180px, 1fr))', gap: 14 }}>
          {stats.map((stat, i) => (
            <div key={i} style={{ background: '#F8F9FB', borderRadius: 10, padding: 18, textAlign: 'center', border: '1px solid #F0F0F5' }}>
              <div style={{ fontSize: 32, fontWeight: 700, color: stat.color, marginBottom: 4 }}>{stat.value}</div>
              <div style={{ fontSize: 13, fontWeight: 600, color: '#1E293B', marginBottom: 2 }}>{stat.label}</div>
              <div style={{ fontSize: 12, color: '#94A3B8' }}>{stat.sub}</div>
            </div>
          ))}
        </div>
      </div>
    );
  };

  const renderPostList = (posts, issueType) => {
    if (!posts || posts.length === 0) {
      return (
        <div style={{ textAlign: 'center', padding: '50px 20px', color: '#64748B' }}>
          <div style={{ fontSize: 40, marginBottom: 12 }}>✓</div>
          <div style={{ fontSize: 15, fontWeight: 600, color: '#22C55E' }}>All good!</div>
          <div style={{ fontSize: 13, marginTop: 4 }}>All posts have {issueType === 'title' ? 'SEO titles' : 'meta descriptions'}.</div>
        </div>
      );
    }
    return (
      <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
        {posts.map(post => (
          <div key={post.id} style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '14px 16px', background: '#F8F9FB', borderRadius: 8, border: '1px solid #F0F0F5', gap: 12 }}>
            <div style={{ flex: 1, minWidth: 0 }}>
              <div style={{ fontSize: 13, fontWeight: 600, color: '#1E293B', marginBottom: 4, whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' }}>{post.title}</div>
              <div style={{ fontSize: 12, color: '#94A3B8' }}>
                {post.type} · <a href={post.url} target="_blank" rel="noopener" style={{ color: '#3B82F6', textDecoration: 'none' }}>View</a>
                {' · '}
                <a href={post.edit_url} target="_blank" rel="noopener" style={{ color: '#3B82F6', textDecoration: 'none' }}>Edit</a>
              </div>
            </div>
            <button
              onClick={() => handleQuickFix(post.id, issueType)}
              disabled={fixingPost === `${post.id}-${issueType}`}
              style={{
                padding: '7px 14px', flexShrink: 0,
                background: 'linear-gradient(90deg, #615fff, #9810fa)',
                color: '#fff', border: 'none', borderRadius: 8,
                fontSize: 12, fontWeight: 600, cursor: fixingPost === `${post.id}-${issueType}` ? 'not-allowed' : 'pointer',
                opacity: fixingPost === `${post.id}-${issueType}` ? 0.6 : 1,
              }}
            >
              {fixingPost === `${post.id}-${issueType}` ? '⟳ Fixing…' : '✦ AI Fix'}
            </button>
          </div>
        ))}
      </div>
    );
  };

  const renderImageList = (images) => {
    if (!images || images.length === 0) {
      return (
        <div style={{ textAlign: 'center', padding: '50px 20px', color: '#64748B' }}>
          <div style={{ fontSize: 40, marginBottom: 12 }}>✓</div>
          <div style={{ fontSize: 15, fontWeight: 600, color: '#22C55E' }}>All images have alt text!</div>
        </div>
      );
    }
    return (
      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(180px, 1fr))', gap: 14 }}>
        {images.map(image => (
          <div key={image.id} style={{ borderRadius: 10, overflow: 'hidden', border: '1px solid #F0F0F5', background: '#F8F9FB' }}>
            <img src={image.thumbnail} alt="" style={{ width: '100%', height: 130, objectFit: 'cover' }} />
            <div style={{ padding: '10px 12px' }}>
              <div style={{ fontSize: 12, fontWeight: 500, color: '#1E293B', marginBottom: 6, whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' }}>{image.title}</div>
              <a href={image.edit_url} target="_blank" rel="noopener" style={{ fontSize: 12, color: '#3B82F6', textDecoration: 'none' }}>Edit Image →</a>
            </div>
          </div>
        ))}
      </div>
    );
  };

  return (
    <div style={{ maxWidth: 900 }}>
      {/* Page Header */}
      <div style={{ display: 'flex', alignItems: 'flex-start', justifyContent: 'space-between', marginBottom: 28, gap: 16 }}>
        <div>
          <h1 style={{ fontSize: 26, fontWeight: 700, color: '#1E1E2E', margin: '0 0 8px 0' }}>SEO Audit</h1>
          <p style={{ fontSize: 15, color: '#64748B', margin: 0 }}>Analyze your site and fix SEO issues automatically with AI.</p>
        </div>
        <button
          onClick={handleRunAudit}
          disabled={runningAudit || loading}
          style={{
            padding: '10px 22px', flexShrink: 0,
            background: runningAudit || loading ? '#93C5FD' : '#3B82F6',
            color: '#fff', border: 'none', borderRadius: 8,
            fontSize: 13, fontWeight: 600,
            cursor: runningAudit || loading ? 'not-allowed' : 'pointer',
            opacity: runningAudit || loading ? 0.7 : 1,
          }}
        >
          {runningAudit ? '⟳ Running…' : 'Run New Audit'}
        </button>
      </div>

      {error && (
        <div style={{ padding: '14px 16px', marginBottom: 20, background: '#FEE2E2', color: '#DC2626', borderRadius: 8, border: '1px solid #FECACA', fontSize: 13 }}>
          {error}
        </div>
      )}

      {loading ? (
        <div style={card}>
          <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', gap: 12, padding: '40px 0', color: '#64748B', fontSize: 14 }}>
            <div style={{ width: 20, height: 20, border: '3px solid #E2E8F0', borderTop: '3px solid #3B82F6', borderRadius: '50%', animation: 'spin 1s linear infinite' }} />
            Analyzing your site…
          </div>
        </div>
      ) : auditData ? (
        <>
          {/* Tabs */}
          <div style={{ display: 'flex', gap: 4, marginBottom: 20, borderBottom: '2px solid #F0F0F5' }}>
            {tabs.map(tab => (
              <button
                key={tab.id}
                onClick={() => setActiveTab(tab.id)}
                style={{
                  padding: '10px 18px',
                  background: 'transparent', border: 'none',
                  borderBottom: `2px solid ${activeTab === tab.id ? '#3B82F6' : 'transparent'}`,
                  marginBottom: -2,
                  cursor: 'pointer', fontSize: 13, fontWeight: activeTab === tab.id ? 600 : 400,
                  color: activeTab === tab.id ? '#3B82F6' : '#64748B',
                }}
              >
                {tab.label}
              </button>
            ))}
          </div>

          <div style={card}>
            {activeTab === 'overview' && renderOverview()}

            {activeTab === 'titles' && (
              <>
                <div style={{ display: 'flex', alignItems: 'center', gap: 10, marginBottom: 16 }}>
                  <div style={{ fontSize: 15, fontWeight: 600, color: '#1E1E2E' }}>Posts Without SEO Title</div>
                  <span style={{ padding: '3px 10px', background: '#FEE2E2', color: '#DC2626', borderRadius: 20, fontSize: 12, fontWeight: 600 }}>{auditData.posts_no_title.count}</span>
                </div>
                {renderPostList(auditData.posts_no_title.items, 'title')}
              </>
            )}

            {activeTab === 'descriptions' && (
              <>
                <div style={{ display: 'flex', alignItems: 'center', gap: 10, marginBottom: 16 }}>
                  <div style={{ fontSize: 15, fontWeight: 600, color: '#1E1E2E' }}>Posts Without Meta Description</div>
                  <span style={{ padding: '3px 10px', background: '#FEE2E2', color: '#DC2626', borderRadius: 20, fontSize: 12, fontWeight: 600 }}>{auditData.posts_no_description.count}</span>
                </div>
                {renderPostList(auditData.posts_no_description.items, 'description')}
              </>
            )}

            {activeTab === 'images' && (
              <>
                <div style={{ display: 'flex', alignItems: 'center', gap: 10, marginBottom: 16 }}>
                  <div style={{ fontSize: 15, fontWeight: 600, color: '#1E1E2E' }}>Images Without Alt Text</div>
                  <span style={{ padding: '3px 10px', background: '#FEF3C7', color: '#D97706', borderRadius: 20, fontSize: 12, fontWeight: 600 }}>{auditData.images_no_alt.count}</span>
                </div>
                {renderImageList(auditData.images_no_alt.items)}
              </>
            )}
          </div>
        </>
      ) : null}
    </div>
  );
};

export default SeoAudit;
