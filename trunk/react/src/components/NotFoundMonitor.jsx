import React, { useState, useEffect, useCallback } from 'react';

const NotFoundMonitor = () => {
  const [logs, setLogs] = useState([]);
  const [stats, setStats] = useState({ today: 0, week: 0, uniqueUrls: 0, topReferrers: [] });
  const [loading, setLoading] = useState(true);
  const [filter, setFilter] = useState('today');
  const [currentPage, setCurrentPage] = useState(1);
  const [totalPages, setTotalPages] = useState(1);
  const [showModal, setShowModal] = useState(false);
  const [selectedLog, setSelectedLog] = useState(null);
  const [redirectData, setRedirectData] = useState({ from_url: '', to_url: '', type: '301' });
  const [saving, setSaving] = useState(false);
  const [toast, setToast] = useState({ show: false, message: '', type: 'success' });

  const getBaseUrl = () => window.seopigeonData?.restUrl || '/wp-json/seopigeon/v1/';
  const getNonce = () => window.seopigeonData?.nonce || '';

  const showToast = (message, type = 'success') => {
    setToast({ show: true, message, type });
    setTimeout(() => setToast({ show: false, message: '', type: 'success' }), 3000);
  };

  const fetchLogs = useCallback(async () => {
    setLoading(true);
    try {
      const response = await fetch(`${getBaseUrl()}404-monitor?filter=${filter}&page=${currentPage}&per_page=25`, {
        headers: { 'X-WP-Nonce': getNonce() }
      });
      const data = await response.json();
      if (data.success) {
        setLogs(data.logs || []);
        setStats(data.stats || { today: 0, week: 0, uniqueUrls: 0, topReferrers: [] });
        setTotalPages(data.total_pages || 1);
      }
    } catch (err) {
      console.error('Failed to fetch 404 logs:', err);
      showToast('Failed to load 404 logs', 'error');
    } finally {
      setLoading(false);
    }
  }, [filter, currentPage]);

  useEffect(() => { fetchLogs(); }, [fetchLogs]);

  const handleMarkAsFixed = async (logId) => {
    try {
      const response = await fetch(`${getBaseUrl()}404-monitor/fix`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': getNonce() },
        body: JSON.stringify({ log_id: logId })
      });
      const data = await response.json();
      if (data.success) {
        setLogs(prev => prev.map(log => log.id === logId ? { ...log, fixed: 1 } : log));
        showToast('Marked as fixed!');
      }
    } catch (err) {
      showToast('Failed to mark as fixed', 'error');
    }
  };

  const openRedirectModal = (log) => {
    setSelectedLog(log);
    setRedirectData({ from_url: log.url, to_url: '', type: '301' });
    setShowModal(true);
  };

  const closeModal = () => {
    setShowModal(false);
    setSelectedLog(null);
    setRedirectData({ from_url: '', to_url: '', type: '301' });
  };

  const handleCreateRedirect = async (e) => {
    e.preventDefault();
    if (!redirectData.to_url) { showToast('Please enter target URL', 'error'); return; }
    setSaving(true);
    try {
      const response = await fetch(`${getBaseUrl()}redirects`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': getNonce() },
        body: JSON.stringify({ from_url: redirectData.from_url, to_url: redirectData.to_url, type: redirectData.type })
      });
      const data = await response.json();
      if (data.success) {
        if (selectedLog) await handleMarkAsFixed(selectedLog.id);
        showToast('Redirect created successfully!');
        closeModal();
        fetchLogs();
      } else {
        showToast(data.message || 'Failed to create redirect', 'error');
      }
    } catch (err) {
      showToast('Failed to create redirect', 'error');
    } finally {
      setSaving(false);
    }
  };

  const formatDate = (d) => new Date(d).toLocaleString();
  const truncate = (str, max = 50) => str && str.length > max ? str.substring(0, max) + '…' : (str || '');

  const card = {
    background: '#fff', borderRadius: 12, border: '1px solid #F0F0F5',
    boxShadow: '0 2px 8px rgba(0,0,0,0.05)', padding: 24, marginBottom: 20,
  };

  const thStyle = {
    padding: '12px 14px', textAlign: 'left', fontSize: 11, fontWeight: 600,
    color: '#64748B', textTransform: 'uppercase', letterSpacing: '0.5px',
    background: '#F8F9FB', borderBottom: '1px solid #F0F0F5',
  };
  const tdStyle = { padding: '12px 14px', fontSize: 13, color: '#1E293B', borderBottom: '1px solid #F8F9FB', verticalAlign: 'middle' };

  return (
    <div style={{ maxWidth: 1000 }}>
      {/* Page Header */}
      <div style={{ display: 'flex', alignItems: 'flex-start', justifyContent: 'space-between', marginBottom: 28, gap: 16 }}>
        <div>
          <h1 style={{ fontSize: 26, fontWeight: 700, color: '#1E1E2E', margin: '0 0 8px 0' }}>404 Monitor</h1>
          <p style={{ fontSize: 15, color: '#64748B', margin: 0 }}>Track broken links and create redirects to fix them.</p>
        </div>
        <button onClick={fetchLogs} style={{ padding: '10px 20px', background: '#F1F5F9', border: '1px solid #E2E8F0', borderRadius: 8, fontSize: 13, fontWeight: 600, color: '#1E293B', cursor: 'pointer', flexShrink: 0 }}>
          ↺ Refresh
        </button>
      </div>

      {/* Stats Grid */}
      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: 16, marginBottom: 20 }}>
        {[
          { label: '404 Errors Today', value: stats.today, color: '#EF4444', bg: '#FEF2F2', border: '#FECACA' },
          { label: 'Errors This Week', value: stats.week, color: '#F59E0B', bg: '#FFFBEB', border: '#FDE68A' },
          { label: 'Unique URLs', value: stats.uniqueUrls, color: '#3B82F6', bg: '#EFF6FF', border: '#BFDBFE' },
        ].map((s, i) => (
          <div key={i} style={{ ...card, padding: 20, marginBottom: 0, background: s.bg, border: `1px solid ${s.border}` }}>
            <div style={{ fontSize: 32, fontWeight: 700, color: s.color, marginBottom: 4 }}>{s.value}</div>
            <div style={{ fontSize: 13, fontWeight: 600, color: s.color }}>{s.label}</div>
          </div>
        ))}
      </div>

      {/* Top Referrers */}
      {stats.topReferrers?.length > 0 && (
        <div style={card}>
          <div style={{ fontSize: 15, fontWeight: 600, color: '#1E1E2E', marginBottom: 14 }}>Top Referrers</div>
          <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
            {stats.topReferrers.slice(0, 5).map((ref, i) => (
              <div key={i} style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '10px 12px', background: '#F8F9FB', borderRadius: 8 }}>
                <span style={{ fontSize: 13, color: '#1E293B' }}>{truncate(ref.referrer || 'Direct', 50)}</span>
                <span style={{ fontSize: 12, fontWeight: 600, color: '#64748B', background: '#E2E8F0', padding: '3px 10px', borderRadius: 20 }}>{ref.count} hits</span>
              </div>
            ))}
          </div>
        </div>
      )}

      {/* Filter Tabs */}
      <div style={{ display: 'flex', gap: 8, marginBottom: 20 }}>
        {[{ id: 'today', label: 'Today' }, { id: 'week', label: 'Last 7 Days' }, { id: 'month', label: 'Last 30 Days' }].map(f => (
          <button key={f.id} onClick={() => { setFilter(f.id); setCurrentPage(1); }}
            style={{
              padding: '8px 18px', borderRadius: 8, fontSize: 13, fontWeight: 600, cursor: 'pointer', border: 'none',
              background: filter === f.id ? '#3B82F6' : '#F1F5F9',
              color: filter === f.id ? '#fff' : '#475569',
            }}>
            {f.label}
          </button>
        ))}
      </div>

      {/* Table */}
      <div style={card}>
        {loading ? (
          <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', gap: 12, padding: '50px 0', color: '#64748B', fontSize: 14 }}>
            <div style={{ width: 20, height: 20, border: '3px solid #E2E8F0', borderTop: '3px solid #3B82F6', borderRadius: '50%', animation: 'spin 1s linear infinite' }} />
            Loading 404 logs…
          </div>
        ) : logs.length === 0 ? (
          <div style={{ textAlign: 'center', padding: '50px 20px' }}>
            <div style={{ fontSize: 14, fontWeight: 600, color: '#22C55E', marginBottom: 6 }}>✓ No 404 errors found for this period!</div>
            <div style={{ fontSize: 13, color: '#64748B' }}>Your site is looking good.</div>
          </div>
        ) : (
          <div style={{ overflowX: 'auto' }}>
            <table style={{ width: '100%', borderCollapse: 'collapse' }}>
              <thead>
                <tr>
                  {['Time', 'URL', 'Referrer', 'Status', 'Actions'].map(h => (
                    <th key={h} style={thStyle}>{h}</th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {logs.map(log => (
                  <tr key={log.id} style={{ background: log.fixed ? '#F0FDF4' : '#FFF5F5' }}>
                    <td style={{ ...tdStyle, color: '#64748B', fontSize: 12, whiteSpace: 'nowrap' }}>{formatDate(log.created_at)}</td>
                    <td style={tdStyle}>
                      <span style={{ fontFamily: 'monospace', fontSize: 12, color: '#DC2626', fontWeight: 500 }} title={log.url}>{truncate(log.url, 45)}</span>
                    </td>
                    <td style={tdStyle}>
                      {log.referrer
                        ? <span style={{ fontSize: 12, color: '#3B82F6' }} title={log.referrer}>{truncate(log.referrer, 35)}</span>
                        : <span style={{ fontSize: 12, color: '#94A3B8', fontStyle: 'italic' }}>Direct</span>}
                    </td>
                    <td style={tdStyle}>
                      {log.fixed
                        ? <span style={{ padding: '3px 10px', background: '#DCFCE7', color: '#15803D', borderRadius: 20, fontSize: 12, fontWeight: 600 }}>Fixed</span>
                        : <span style={{ padding: '3px 10px', background: '#FEE2E2', color: '#DC2626', borderRadius: 20, fontSize: 12, fontWeight: 600 }}>Active</span>}
                    </td>
                    <td style={tdStyle}>
                      {!log.fixed && (
                        <div style={{ display: 'flex', gap: 6 }}>
                          <button onClick={() => handleMarkAsFixed(log.id)}
                            style={{ padding: '5px 12px', background: '#DCFCE7', color: '#15803D', border: '1px solid #86EFAC', borderRadius: 6, cursor: 'pointer', fontSize: 12, fontWeight: 600 }}>
                            ✓ Fix
                          </button>
                          <button onClick={() => openRedirectModal(log)}
                            style={{ padding: '5px 12px', background: '#DBEAFE', color: '#2563EB', border: '1px solid #93C5FD', borderRadius: 6, cursor: 'pointer', fontSize: 12, fontWeight: 600 }}>
                            ↪ Redirect
                          </button>
                        </div>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>

      {/* Pagination */}
      {!loading && logs.length > 0 && totalPages > 1 && (
        <div style={{ display: 'flex', justifyContent: 'center', alignItems: 'center', gap: 12, marginTop: 4 }}>
          <button onClick={() => setCurrentPage(p => Math.max(1, p - 1))} disabled={currentPage === 1}
            style={{ padding: '8px 16px', background: '#F1F5F9', border: '1px solid #E2E8F0', borderRadius: 6, cursor: currentPage === 1 ? 'not-allowed' : 'pointer', fontSize: 13, color: '#1E293B' }}>← Prev</button>
          <span style={{ fontSize: 13, color: '#64748B' }}>Page {currentPage} of {totalPages}</span>
          <button onClick={() => setCurrentPage(p => Math.min(totalPages, p + 1))} disabled={currentPage === totalPages}
            style={{ padding: '8px 16px', background: '#F1F5F9', border: '1px solid #E2E8F0', borderRadius: 6, cursor: currentPage === totalPages ? 'not-allowed' : 'pointer', fontSize: 13, color: '#1E293B' }}>Next →</button>
        </div>
      )}

      {/* Redirect Modal */}
      {showModal && (
        <div style={{ position: 'fixed', inset: 0, background: 'rgba(15,23,42,0.5)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 9999 }} onClick={closeModal}>
          <div style={{ background: '#fff', borderRadius: 16, width: '100%', maxWidth: 480, boxShadow: '0 20px 40px rgba(0,0,0,0.15)', overflow: 'hidden' }} onClick={e => e.stopPropagation()}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '20px 24px', borderBottom: '1px solid #F0F0F5' }}>
              <div style={{ fontSize: 16, fontWeight: 700, color: '#1E1E2E' }}>Create Redirect</div>
              <button onClick={closeModal} style={{ background: 'none', border: 'none', fontSize: 22, cursor: 'pointer', color: '#94A3B8', lineHeight: 1 }}>×</button>
            </div>
            <form onSubmit={handleCreateRedirect} style={{ padding: 24 }}>
              {[
                { label: 'From URL (404)', value: redirectData.from_url, readOnly: true, bg: '#F8F9FB' },
                { label: 'To URL *', value: redirectData.to_url, readOnly: false, bg: '#fff', onChange: e => setRedirectData({ ...redirectData, to_url: e.target.value }), placeholder: 'https://example.com/new-page' },
              ].map((f, i) => (
                <div key={i} style={{ marginBottom: 16 }}>
                  <label style={{ display: 'block', fontSize: 13, fontWeight: 600, color: '#1E293B', marginBottom: 6 }}>{f.label}</label>
                  <input type="text" value={f.value} readOnly={f.readOnly} onChange={f.onChange} placeholder={f.placeholder}
                    style={{ width: '100%', padding: '10px 12px', border: '1px solid #E2E8F0', borderRadius: 6, fontSize: 13, boxSizing: 'border-box', background: f.bg, color: '#1E293B' }} />
                </div>
              ))}
              <div style={{ marginBottom: 20 }}>
                <label style={{ display: 'block', fontSize: 13, fontWeight: 600, color: '#1E293B', marginBottom: 6 }}>Redirect Type</label>
                <select value={redirectData.type} onChange={e => setRedirectData({ ...redirectData, type: e.target.value })}
                  style={{ width: '100%', padding: '10px 12px', border: '1px solid #E2E8F0', borderRadius: 6, fontSize: 13, background: '#fff' }}>
                  <option value="301">301 Permanent Redirect</option>
                  <option value="302">302 Temporary Redirect</option>
                </select>
              </div>
              <div style={{ display: 'flex', gap: 10, justifyContent: 'flex-end' }}>
                <button type="button" onClick={closeModal}
                  style={{ padding: '10px 20px', background: '#F1F5F9', color: '#475569', border: 'none', borderRadius: 6, fontSize: 13, fontWeight: 600, cursor: 'pointer' }}>Cancel</button>
                <button type="submit" disabled={saving}
                  style={{ padding: '10px 20px', background: saving ? '#93C5FD' : '#3B82F6', color: '#fff', border: 'none', borderRadius: 6, fontSize: 13, fontWeight: 600, cursor: saving ? 'not-allowed' : 'pointer', opacity: saving ? 0.7 : 1 }}>
                  {saving ? 'Creating…' : 'Create Redirect'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Toast */}
      {toast.show && (
        <div style={{
          position: 'fixed', bottom: 24, right: 24, padding: '12px 20px', borderRadius: 8,
          boxShadow: '0 4px 16px rgba(0,0,0,0.12)', display: 'flex', alignItems: 'center', gap: 10,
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

export default NotFoundMonitor;
