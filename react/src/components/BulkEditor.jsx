import React, { useState, useEffect, useCallback } from 'react';
import { getPosts, updatePostSeo, bulkUpdateSeo, generateAiSeo } from '../api/wpApi';
import { GenerateAIButton } from './GenerateAIButton';

const BulkEditor = () => {
  const [posts, setPosts] = useState([]);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState(null);
  const [filter, setFilter] = useState('all');
  const [currentPage, setCurrentPage] = useState(1);
  const [totalPages, setTotalPages] = useState(1);
  const [postType, setPostType] = useState('post');
  const [selectedPosts, setSelectedPosts] = useState(new Set());
  const [editedPosts, setEditedPosts] = useState({});
  const [generatingAi, setGeneratingAi] = useState({});
  const [toast, setToast] = useState({ show: false, message: '', type: 'success' });

  const showToast = (message, type = 'success') => {
    setToast({ show: true, message, type });
    setTimeout(() => setToast({ show: false, message: '', type: 'success' }), 3000);
  };

  const fetchPosts = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const data = await getPosts({ post_type: postType, page: currentPage, per_page: 25, filter });
      setPosts(data.posts || []);
      setTotalPages(data.pages || 1);
    } catch (err) {
      setError('Failed to load posts: ' + (err.message || 'Unknown error'));
    } finally {
      setLoading(false);
    }
  }, [postType, currentPage, filter]);

  useEffect(() => { fetchPosts(); }, [fetchPosts]);

  const handleFilterChange = (f) => { setFilter(f); setCurrentPage(1); setSelectedPosts(new Set()); };
  const handlePostTypeChange = (e) => { setPostType(e.target.value); setCurrentPage(1); setSelectedPosts(new Set()); };

  const handleSelectAll = (e) => {
    setSelectedPosts(e.target.checked ? new Set(posts.map(p => p.id)) : new Set());
  };
  const handleSelectPost = (id) => {
    const s = new Set(selectedPosts);
    s.has(id) ? s.delete(id) : s.add(id);
    setSelectedPosts(s);
  };
  const handleEditPost = (postId, field, value) => {
    setEditedPosts(prev => ({ ...prev, [postId]: { ...prev[postId], [field]: value, id: postId } }));
  };

  const handleSavePost = async (postId) => {
    const edited = editedPosts[postId];
    if (!edited) return;
    setSaving(true);
    try {
      await updatePostSeo(postId, { seo_title: edited.seo_title, seo_description: edited.seo_description });
      setPosts(prev => prev.map(p => p.id === postId ? { ...p, seo_title: edited.seo_title, seo_description: edited.seo_description } : p));
      setEditedPosts(prev => { const s = { ...prev }; delete s[postId]; return s; });
      showToast('Saved successfully!');
    } catch (err) {
      showToast('Failed to save', 'error');
    } finally {
      setSaving(false);
    }
  };

  const handleSaveAll = async () => {
    const postsToSave = Object.values(editedPosts);
    if (postsToSave.length === 0) return;
    setSaving(true);
    try {
      await bulkUpdateSeo(postsToSave);
      setPosts(prev => prev.map(p => {
        const ed = editedPosts[p.id];
        return ed ? { ...p, seo_title: ed.seo_title, seo_description: ed.seo_description } : p;
      }));
      setEditedPosts({});
      showToast(`Saved ${postsToSave.length} posts!`);
    } catch (err) {
      showToast('Failed to save', 'error');
    } finally {
      setSaving(false);
    }
  };

  const handleGenerateAi = async (postId, type) => {
    setGeneratingAi(prev => ({ ...prev, [`${postId}-${type}`]: true }));
    try {
      const result = await generateAiSeo(postId, type);
      if (result?.generated) {
        handleEditPost(postId, type === 'title' ? 'seo_title' : 'seo_description', result.generated);
      }
    } catch (err) {
      console.error('AI generation failed:', err);
    } finally {
      setGeneratingAi(prev => ({ ...prev, [`${postId}-${type}`]: false }));
    }
  };

  const handleBulkGenerate = async (type) => {
    const postIds = Array.from(selectedPosts);
    if (postIds.length === 0) return;
    setGeneratingAi(prev => ({ ...prev, [`bulk-${type}`]: true }));
    try {
      for (const postId of postIds) {
        await handleGenerateAi(postId, type);
        await new Promise(resolve => setTimeout(resolve, 500));
      }
    } catch (err) {
      console.error('Bulk AI generation failed:', err);
    } finally {
      setGeneratingAi(prev => ({ ...prev, [`bulk-${type}`]: false }));
    }
  };

  const charColor = (count, type) => {
    if (type === 'title') {
      if (count >= 50 && count <= 60) return '#22C55E';
      if (count >= 30 && count <= 70) return '#F59E0B';
      return '#EF4444';
    } else {
      if (count >= 150 && count <= 160) return '#22C55E';
      if (count >= 120 && count <= 170) return '#F59E0B';
      return '#EF4444';
    }
  };

  const card = {
    background: '#fff', borderRadius: 12, border: '1px solid #F0F0F5',
    boxShadow: '0 2px 8px rgba(0,0,0,0.05)', overflow: 'hidden', marginBottom: 20,
  };
  const thStyle = {
    padding: '12px 14px', textAlign: 'left', fontSize: 11, fontWeight: 600,
    color: '#64748B', textTransform: 'uppercase', letterSpacing: '0.5px',
    background: '#F8F9FB', borderBottom: '1px solid #F0F0F5',
  };
  const tdStyle = { padding: '12px 14px', borderBottom: '1px solid #F8F9FB', verticalAlign: 'top' };
  const inputStyle = { flex: 1, padding: '8px 10px', border: '1px solid #E2E8F0', borderRadius: 6, fontSize: 12, fontFamily: 'inherit', color: '#1E293B', outline: 'none', background: '#fff' };

  return (
    <div style={{ maxWidth: 1100 }}>
      {/* Page Header */}
      <div style={{ display: 'flex', alignItems: 'flex-start', justifyContent: 'space-between', marginBottom: 28, gap: 16 }}>
        <div>
          <h1 style={{ fontSize: 26, fontWeight: 700, color: '#1E1E2E', margin: '0 0 8px 0' }}>Bulk Editor</h1>
          <p style={{ fontSize: 15, color: '#64748B', margin: 0 }}>Edit SEO titles and meta descriptions for multiple posts at once.</p>
        </div>
        {Object.keys(editedPosts).length > 0 && (
          <button onClick={handleSaveAll} disabled={saving}
            style={{ padding: '10px 22px', background: saving ? '#93C5FD' : '#22C55E', color: '#fff', border: 'none', borderRadius: 8, fontSize: 13, fontWeight: 600, cursor: saving ? 'not-allowed' : 'pointer', opacity: saving ? 0.7 : 1, flexShrink: 0 }}>
            {saving ? '⟳ Saving…' : `Save All Changes (${Object.keys(editedPosts).length})`}
          </button>
        )}
      </div>

      {/* Toolbar */}
      <div style={{ background: '#fff', borderRadius: 12, border: '1px solid #F0F0F5', boxShadow: '0 2px 8px rgba(0,0,0,0.05)', padding: '14px 20px', marginBottom: 20, display: 'flex', flexWrap: 'wrap', gap: 12, alignItems: 'center' }}>
        <select value={postType} onChange={handlePostTypeChange}
          style={{ padding: '8px 12px', border: '1px solid #E2E8F0', borderRadius: 8, fontSize: 13, background: '#fff', cursor: 'pointer', color: '#1E293B' }}>
          <option value="post">Posts</option>
          <option value="page">Pages</option>
          <option value="product">Products</option>
        </select>

        <div style={{ display: 'flex', gap: 6 }}>
          {[
            { id: 'all', label: 'All' },
            { id: 'missing_title', label: 'Missing SEO Title' },
            { id: 'missing_description', label: 'Missing Description' },
          ].map(f => (
            <button key={f.id} onClick={() => handleFilterChange(f.id)}
              style={{ padding: '8px 14px', borderRadius: 8, fontSize: 13, fontWeight: 600, cursor: 'pointer', border: 'none', background: filter === f.id ? '#3B82F6' : '#F1F5F9', color: filter === f.id ? '#fff' : '#475569' }}>
              {f.label}
            </button>
          ))}
        </div>

        {selectedPosts.size > 0 && (
          <div style={{ display: 'flex', alignItems: 'center', gap: 8, padding: '6px 12px', background: '#EFF6FF', borderRadius: 8 }}>
            <span style={{ fontSize: 13, fontWeight: 600, color: '#3B82F6' }}>{selectedPosts.size} selected</span>
            <button onClick={() => handleBulkGenerate('title')} disabled={generatingAi['bulk-title']}
              style={{ padding: '5px 12px', background: 'linear-gradient(90deg, #615fff, #9810fa)', color: '#fff', border: 'none', borderRadius: 8, cursor: 'pointer', fontSize: 12, fontWeight: 600, opacity: generatingAi['bulk-title'] ? 0.7 : 1 }}>
              {generatingAi['bulk-title'] ? '⟳' : '✦'} AI Titles
            </button>
            <button onClick={() => handleBulkGenerate('desc')} disabled={generatingAi['bulk-desc']}
              style={{ padding: '5px 12px', background: 'linear-gradient(90deg, #615fff, #9810fa)', color: '#fff', border: 'none', borderRadius: 8, cursor: 'pointer', fontSize: 12, fontWeight: 600, opacity: generatingAi['bulk-desc'] ? 0.7 : 1 }}>
              {generatingAi['bulk-desc'] ? '⟳' : '✦'} AI Descriptions
            </button>
          </div>
        )}
      </div>

      {error && <div style={{ padding: '12px 16px', marginBottom: 16, background: '#FEE2E2', color: '#DC2626', borderRadius: 8, border: '1px solid #FECACA', fontSize: 13 }}>{error}</div>}

      {loading ? (
        <div style={{ background: '#fff', borderRadius: 12, border: '1px solid #F0F0F5', padding: '50px', display: 'flex', alignItems: 'center', justifyContent: 'center', gap: 12, color: '#64748B', fontSize: 14 }}>
          <div style={{ width: 20, height: 20, border: '3px solid #E2E8F0', borderTop: '3px solid #3B82F6', borderRadius: '50%', animation: 'spin 1s linear infinite' }} />
          Loading posts…
        </div>
      ) : (
        <>
          <div style={card}>
            <div style={{ overflowX: 'auto' }}>
              <table style={{ width: '100%', borderCollapse: 'collapse' }}>
                <thead>
                  <tr>
                    <th style={{ ...thStyle, width: 40 }}>
                      <input type="checkbox" checked={selectedPosts.size === posts.length && posts.length > 0} onChange={handleSelectAll} style={{ accentColor: '#3B82F6', cursor: 'pointer' }} />
                    </th>
                    <th style={thStyle}>Post</th>
                    <th style={thStyle}>SEO Title (50-60 chars)</th>
                    <th style={thStyle}>Meta Description (150-160 chars)</th>
                    <th style={{ ...thStyle, width: 60 }}>Save</th>
                  </tr>
                </thead>
                <tbody>
                  {posts.map(post => {
                    const edited = editedPosts[post.id] || {};
                    const seoTitle = edited.seo_title !== undefined ? edited.seo_title : (post.seo_title || '');
                    const seoDesc = edited.seo_description !== undefined ? edited.seo_description : (post.seo_description || '');
                    const hasChanges = edited.seo_title !== undefined || edited.seo_description !== undefined;
                    return (
                      <tr key={post.id} style={{ background: hasChanges ? '#FFFBEB' : '#fff' }}>
                        <td style={{ ...tdStyle, textAlign: 'center', paddingTop: 16 }}>
                          <input type="checkbox" checked={selectedPosts.has(post.id)} onChange={() => handleSelectPost(post.id)} style={{ accentColor: '#3B82F6', cursor: 'pointer' }} />
                        </td>
                        <td style={{ ...tdStyle, minWidth: 160 }}>
                          <div style={{ fontSize: 13, fontWeight: 600, color: '#1E1E2E', marginBottom: 4 }}>{post.title}</div>
                          <div style={{ fontSize: 11, color: '#94A3B8' }}>{post.type} · <a href={post.edit_url} target="_blank" rel="noopener" style={{ color: '#3B82F6', textDecoration: 'none' }}>Edit</a></div>
                        </td>
                        <td style={{ ...tdStyle, minWidth: 200 }}>
                          <div style={{ display: 'flex', alignItems: 'center', gap: 6, marginBottom: 4 }}>
                            <input type="text" value={seoTitle} onChange={e => handleEditPost(post.id, 'seo_title', e.target.value)} placeholder="Enter SEO title…" maxLength={70} style={inputStyle} />
                            <span style={{ fontSize: 11, fontWeight: 600, color: charColor(seoTitle.length, 'title'), minWidth: 24, textAlign: 'center' }}>{seoTitle.length}</span>
                          </div>
                          <GenerateAIButton onClick={() => handleGenerateAi(post.id, 'title')} disabled={generatingAi[`${post.id}-title`]} loading={generatingAi[`${post.id}-title`]} title="AI" />
                        </td>
                        <td style={{ ...tdStyle, minWidth: 220 }}>
                          <div style={{ display: 'flex', alignItems: 'flex-start', gap: 6, marginBottom: 4 }}>
                            <textarea value={seoDesc} onChange={e => handleEditPost(post.id, 'seo_description', e.target.value)} placeholder="Enter meta description…" rows={2} maxLength={170} style={{ ...inputStyle, resize: 'vertical' }} />
                            <span style={{ fontSize: 11, fontWeight: 600, color: charColor(seoDesc.length, 'desc'), minWidth: 24, textAlign: 'center', paddingTop: 8 }}>{seoDesc.length}</span>
                          </div>
                          <GenerateAIButton onClick={() => handleGenerateAi(post.id, 'desc')} disabled={generatingAi[`${post.id}-desc`]} loading={generatingAi[`${post.id}-desc`]} title="AI" />
                        </td>
                        <td style={{ ...tdStyle, textAlign: 'center', paddingTop: 16 }}>
                          {hasChanges && (
                            <button onClick={() => handleSavePost(post.id)} disabled={saving}
                              style={{ padding: '6px 12px', background: '#DCFCE7', color: '#15803D', border: '1px solid #86EFAC', borderRadius: 6, cursor: 'pointer', fontSize: 12, fontWeight: 600 }}>
                              ✓
                            </button>
                          )}
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>
          </div>

          {totalPages > 1 && (
            <div style={{ display: 'flex', justifyContent: 'center', alignItems: 'center', gap: 12 }}>
              <button onClick={() => setCurrentPage(p => Math.max(1, p - 1))} disabled={currentPage === 1}
                style={{ padding: '8px 16px', background: '#F1F5F9', border: '1px solid #E2E8F0', borderRadius: 6, cursor: currentPage === 1 ? 'not-allowed' : 'pointer', fontSize: 13, color: '#1E293B' }}>← Prev</button>
              <span style={{ fontSize: 13, color: '#64748B' }}>Page {currentPage} of {totalPages}</span>
              <button onClick={() => setCurrentPage(p => Math.min(totalPages, p + 1))} disabled={currentPage === totalPages}
                style={{ padding: '8px 16px', background: '#F1F5F9', border: '1px solid #E2E8F0', borderRadius: 6, cursor: currentPage === totalPages ? 'not-allowed' : 'pointer', fontSize: 13, color: '#1E293B' }}>Next →</button>
            </div>
          )}
        </>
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

export default BulkEditor;
