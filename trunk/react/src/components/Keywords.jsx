import React, { useState, useEffect } from 'react';
import { generateKeywords, getFavoriteKeywords, saveFavoriteKeywords } from '../api/wpApi';

const Keywords = () => {
  const [seedKeyword, setSeedKeyword] = useState('');
  const [keywords, setKeywords] = useState([]);
  const [favorites, setFavorites] = useState([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);
  const [activeTab, setActiveTab] = useState('generator');
  const [copiedId, setCopiedId] = useState(null);

  useEffect(() => { setFavorites(getFavoriteKeywords()); }, []);

  const handleGenerate = async (e) => {
    e.preventDefault();
    if (!seedKeyword.trim()) return;
    setLoading(true);
    setError(null);
    try {
      const data = await generateKeywords(seedKeyword.trim());
      if (data.success) {
        setKeywords(data.keywords.map(k => ({
          ...k,
          id: Math.random().toString(36).substr(2, 9),
          isFavorite: false
        })));
      }
    } catch (err) {
      setError('Failed to generate keywords: ' + (err.message || 'Unknown error'));
    } finally {
      setLoading(false);
    }
  };

  const toggleFavorite = (keyword) => {
    const isFav = favorites.some(f => f.keyword === keyword.keyword);
    const newFavorites = isFav
      ? favorites.filter(f => f.keyword !== keyword.keyword)
      : [...favorites, { ...keyword, savedAt: new Date().toISOString() }];
    setFavorites(newFavorites);
    saveFavoriteKeywords(newFavorites);
    setKeywords(prev => prev.map(k => k.keyword === keyword.keyword ? { ...k, isFavorite: !isFav } : k));
  };

  const removeFavorite = (kw) => {
    const newFavorites = favorites.filter(f => f.keyword !== kw);
    setFavorites(newFavorites);
    saveFavoriteKeywords(newFavorites);
  };

  const copyToClipboard = (text, id) => {
    navigator.clipboard.writeText(text);
    setCopiedId(id);
    setTimeout(() => setCopiedId(null), 1500);
  };

  const getIntentStyle = (intent) => {
    const map = {
      'Informational': { bg: '#EFF6FF', color: '#2563EB' },
      'Navigational': { bg: '#F5F3FF', color: '#7C3AED' },
      'Commercial': { bg: '#FFFBEB', color: '#D97706' },
      'Transactional': { bg: '#F0FDF4', color: '#16A34A' },
    };
    return map[intent] || { bg: '#F1F5F9', color: '#64748B' };
  };

  const getCompetitionStyle = (competition) => {
    const map = {
      'Low': { bg: '#F0FDF4', color: '#16A34A' },
      'Medium': { bg: '#FFFBEB', color: '#D97706' },
      'High': { bg: '#FEF2F2', color: '#DC2626' },
    };
    return map[competition] || { bg: '#F1F5F9', color: '#64748B' };
  };

  const card = {
    background: '#fff', borderRadius: 12, border: '1px solid #F0F0F5',
    boxShadow: '0 2px 8px rgba(0,0,0,0.05)', padding: 24, marginBottom: 20,
  };

  const thStyle = {
    padding: '12px 14px', textAlign: 'left', fontSize: 11, fontWeight: 600,
    color: '#64748B', textTransform: 'uppercase', letterSpacing: '0.5px',
    background: '#F8F9FB', borderBottom: '1px solid #F0F0F5',
  };
  const tdStyle = { padding: '12px 14px', fontSize: 13, color: '#1E293B', borderBottom: '1px solid #F8F9FB' };

  const renderTable = (rows, showSavedDate = false) => (
    <div style={{ overflowX: 'auto' }}>
      <table style={{ width: '100%', borderCollapse: 'collapse' }}>
        <thead>
          <tr>
            <th style={thStyle}>Keyword</th>
            <th style={thStyle}>Search Intent</th>
            <th style={thStyle}>Competition</th>
            <th style={thStyle}>{showSavedDate ? 'Saved' : 'Best Use'}</th>
            <th style={thStyle}>Actions</th>
          </tr>
        </thead>
        <tbody>
          {rows.map((kw, i) => {
            const intentStyle = getIntentStyle(kw.intent);
            const compStyle = getCompetitionStyle(kw.competition);
            const rowId = kw.id || i;
            return (
              <tr key={rowId}>
                <td style={tdStyle}><strong style={{ color: '#1E1E2E' }}>{kw.keyword}</strong></td>
                <td style={tdStyle}>
                  <span style={{ padding: '3px 10px', borderRadius: 20, fontSize: 12, fontWeight: 500, ...intentStyle }}>{kw.intent}</span>
                </td>
                <td style={tdStyle}>
                  <span style={{ padding: '3px 10px', borderRadius: 20, fontSize: 12, fontWeight: 500, ...compStyle }}>{kw.competition}</span>
                </td>
                <td style={{ ...tdStyle, color: '#64748B' }}>
                  {showSavedDate ? new Date(kw.savedAt).toLocaleDateString() : kw.best_use}
                </td>
                <td style={tdStyle}>
                  <div style={{ display: 'flex', gap: 6 }}>
                    <button onClick={() => copyToClipboard(kw.keyword, rowId)}
                      style={{ padding: '5px 10px', background: copiedId === rowId ? '#DCFCE7' : '#F1F5F9', border: '1px solid #E2E8F0', borderRadius: 6, cursor: 'pointer', fontSize: 12, fontWeight: 600, color: copiedId === rowId ? '#15803D' : '#1E293B' }}>
                      {copiedId === rowId ? '✓' : '📋'}
                    </button>
                    {!showSavedDate ? (
                      <button onClick={() => toggleFavorite(kw)}
                        style={{ padding: '5px 10px', background: favorites.some(f => f.keyword === kw.keyword) ? '#FEE2E2' : '#F1F5F9', border: '1px solid #E2E8F0', borderRadius: 6, cursor: 'pointer', fontSize: 12 }}>
                        {favorites.some(f => f.keyword === kw.keyword) ? '❤️' : '🤍'}
                      </button>
                    ) : (
                      <button onClick={() => removeFavorite(kw.keyword)}
                        style={{ padding: '5px 10px', background: '#FEE2E2', color: '#DC2626', border: '1px solid #FECACA', borderRadius: 6, cursor: 'pointer', fontSize: 12, fontWeight: 600 }}>
                        🗑
                      </button>
                    )}
                  </div>
                </td>
              </tr>
            );
          })}
        </tbody>
      </table>
    </div>
  );

  return (
    <div style={{ maxWidth: 960 }}>
      {/* Page Header */}
      <div style={{ marginBottom: 28 }}>
        <h1 style={{ fontSize: 26, fontWeight: 700, color: '#1E1E2E', margin: '0 0 8px 0' }}>Keyword Research</h1>
        <p style={{ fontSize: 15, color: '#64748B', margin: 0 }}>Discover related keywords with search intent analysis powered by AI.</p>
      </div>

      {/* Tabs */}
      <div style={{ display: 'flex', gap: 4, marginBottom: 20, borderBottom: '2px solid #F0F0F5' }}>
        {[
          { id: 'generator', label: 'Generator' },
          { id: 'favorites', label: `Favorites (${favorites.length})` },
        ].map(tab => (
          <button key={tab.id} onClick={() => setActiveTab(tab.id)}
            style={{
              padding: '10px 18px', background: 'transparent', border: 'none',
              borderBottom: `2px solid ${activeTab === tab.id ? '#3B82F6' : 'transparent'}`,
              marginBottom: -2, cursor: 'pointer', fontSize: 13, fontWeight: activeTab === tab.id ? 600 : 400,
              color: activeTab === tab.id ? '#3B82F6' : '#64748B',
            }}>
            {tab.label}
          </button>
        ))}
      </div>

      {activeTab === 'generator' && (
        <>
          {/* Generator Input Card */}
          <div style={card}>
            <div style={{ fontSize: 15, fontWeight: 600, color: '#1E1E2E', marginBottom: 16 }}>Enter a Seed Keyword</div>
            <form onSubmit={handleGenerate}>
              <div style={{ display: 'flex', gap: 10, marginBottom: 10 }}>
                <input
                  type="text"
                  value={seedKeyword}
                  onChange={e => setSeedKeyword(e.target.value)}
                  placeholder="e.g., 'digital marketing', 'yoga classes'"
                  disabled={loading}
                  style={{ flex: 1, padding: '10px 14px', border: '1px solid #E2E8F0', borderRadius: 8, fontSize: 13, fontFamily: 'inherit', color: '#1E293B', outline: 'none' }}
                />
                <button type="submit" disabled={loading || !seedKeyword.trim()}
                  style={{
                    padding: '10px 22px', flexShrink: 0,
                    background: loading || !seedKeyword.trim() ? '#93C5FD' : '#3B82F6',
                    color: '#fff', border: 'none', borderRadius: 8, fontSize: 13, fontWeight: 600,
                    cursor: loading || !seedKeyword.trim() ? 'not-allowed' : 'pointer',
                    opacity: loading || !seedKeyword.trim() ? 0.7 : 1,
                  }}>
                  {loading ? '⟳ Generating…' : '✦ Generate'}
                </button>
              </div>
              <div style={{ fontSize: 12, color: '#94A3B8' }}>Enter a main topic or keyword to discover related keywords with search intent analysis.</div>
            </form>
          </div>

          {error && (
            <div style={{ padding: '12px 16px', marginBottom: 16, background: '#FEE2E2', color: '#DC2626', borderRadius: 8, border: '1px solid #FECACA', fontSize: 13 }}>{error}</div>
          )}

          {keywords.length > 0 && (
            <div style={card}>
              <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: 16, flexWrap: 'wrap', gap: 10 }}>
                <div style={{ fontSize: 15, fontWeight: 600, color: '#1E1E2E' }}>
                  Results for "<span style={{ color: '#3B82F6' }}>{seedKeyword}</span>"
                  <span style={{ marginLeft: 10, fontSize: 13, fontWeight: 400, color: '#64748B' }}>{keywords.length} keywords</span>
                </div>
                <button
                  onClick={() => {
                    const csv = keywords.map(k => `${k.keyword},${k.intent},${k.competition},${k.best_use}`).join('\n');
                    navigator.clipboard.writeText('Keyword,Intent,Competition,Best Use\n' + csv);
                  }}
                  style={{ padding: '7px 14px', background: '#DBEAFE', color: '#1D4ED8', border: '1px solid #93C5FD', borderRadius: 6, cursor: 'pointer', fontSize: 12, fontWeight: 600 }}>
                  📋 Copy CSV
                </button>
              </div>
              {renderTable(keywords, false)}
            </div>
          )}
        </>
      )}

      {activeTab === 'favorites' && (
        <div style={card}>
          <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: 16, flexWrap: 'wrap', gap: 10 }}>
            <div style={{ fontSize: 15, fontWeight: 600, color: '#1E1E2E' }}>Saved Keywords ({favorites.length})</div>
            {favorites.length > 0 && (
              <div style={{ display: 'flex', gap: 8 }}>
                <button
                  onClick={() => {
                    const csv = favorites.map(k => `${k.keyword},${k.intent},${k.competition},${k.best_use}`).join('\n');
                    const blob = new Blob(['Keyword,Intent,Competition,Best Use\n' + csv], { type: 'text/csv' });
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url; a.download = 'favorite-keywords.csv'; a.click();
                  }}
                  style={{ padding: '7px 14px', background: '#DBEAFE', color: '#1D4ED8', border: '1px solid #93C5FD', borderRadius: 6, cursor: 'pointer', fontSize: 12, fontWeight: 600 }}>
                  📥 Export CSV
                </button>
                <button
                  onClick={() => { if (confirm('Clear all favorites?')) { setFavorites([]); saveFavoriteKeywords([]); } }}
                  style={{ padding: '7px 14px', background: '#FEE2E2', color: '#DC2626', border: '1px solid #FECACA', borderRadius: 6, cursor: 'pointer', fontSize: 12, fontWeight: 600 }}>
                  🗑 Clear All
                </button>
              </div>
            )}
          </div>

          {favorites.length === 0 ? (
            <div style={{ textAlign: 'center', padding: '50px 20px', color: '#64748B' }}>
              <div style={{ fontSize: 40, marginBottom: 12 }}>🤍</div>
              <div style={{ fontSize: 14, fontWeight: 600, color: '#1E293B', marginBottom: 6 }}>No favorite keywords yet</div>
              <div style={{ fontSize: 13 }}>Generate keywords and click the heart icon to save them here.</div>
            </div>
          ) : renderTable(favorites, true)}
        </div>
      )}
    </div>
  );
};

export default Keywords;
