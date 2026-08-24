import React, { useState, useEffect, useCallback } from 'react';
import { getCredits } from '../api/wpApi';

const Tokens = () => {
  const [credits, setCredits] = useState(null);
  const [history, setHistory] = useState([]);
  const [loading, setLoading] = useState(true);
  const [pagination, setPagination] = useState({ page: 1, per_page: 10, total: 0, total_pages: 0 });
  const [dateFilter, setDateFilter] = useState('');
  const [customDateFrom, setCustomDateFrom] = useState('');
  const [customDateTo, setCustomDateTo] = useState('');

  const loadCredits = useCallback(async () => {
    try {
      setLoading(true);
      const params = { page: pagination.page, per_page: pagination.per_page };
      if (dateFilter && dateFilter !== 'custom') params.date_range = dateFilter;
      else if (dateFilter === 'custom') {
        if (customDateFrom) params.date_from = customDateFrom;
        if (customDateTo) params.date_to = customDateTo;
      }
      const data = await getCredits(params);
      setCredits(data.credits ?? 0);
      setHistory(data.history ?? []);
      if (data.pagination) setPagination(prev => ({ ...prev, total: data.pagination.total, total_pages: data.pagination.total_pages }));
    } catch (error) {
      console.error('Error loading credits:', error);
      setCredits(0); setHistory([]);
    } finally { setLoading(false); }
  }, [pagination.page, pagination.per_page, dateFilter, customDateFrom, customDateTo]);

  useEffect(() => { loadCredits(); }, [loadCredits]);

  const handlePageChange = (newPage) => {
    if (newPage >= 1 && newPage <= pagination.total_pages) setPagination(prev => ({ ...prev, page: newPage }));
  };
  const handlePerPageChange = (e) => setPagination(prev => ({ ...prev, per_page: parseInt(e.target.value, 10), page: 1 }));
  const handleDateFilterChange = (e) => { setDateFilter(e.target.value); setPagination(prev => ({ ...prev, page: 1 })); if (e.target.value !== 'custom') { setCustomDateFrom(''); setCustomDateTo(''); } };
  const clearFilters = () => { setDateFilter(''); setCustomDateFrom(''); setCustomDateTo(''); setPagination(prev => ({ ...prev, page: 1 })); };

  const formatDate = (d) => { if (!d) return '—'; return new Date(d).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' }); };

  const formatAmount = (amount, action) => {
    const isPositive = ['purchase', 'bonus', 'refund'].includes(action);
    const prefix = isPositive ? '+' : '−';
    return (
      <span style={{ display: 'inline-block', padding: '3px 10px', background: isPositive ? '#22C55E' : '#EF4444', color: '#fff', borderRadius: 4, fontWeight: 600, fontSize: 12 }}>
        {prefix}{typeof amount === 'number' ? amount.toLocaleString() : String(amount)}
      </span>
    );
  };

  const getActionLabel = (action) => {
    return { purchase: 'Purchase', usage: 'Used', spend: 'Used', bonus: 'Bonus', refund: 'Refund' }[action] || action;
  };

  const getActionStyle = (action) => {
    if (['purchase', 'bonus', 'refund'].includes(action)) return { background: '#DCFCE7', color: '#15803D' };
    return { background: '#F1F5F9', color: '#475569' };
  };

  const getPaginationNumbers = () => {
    const { page, total_pages } = pagination;
    const pages = [];
    if (total_pages <= 7) { for (let i = 1; i <= total_pages; i++) pages.push(i); }
    else if (page <= 3) { pages.push(1, 2, 3, 4, '...', total_pages); }
    else if (page >= total_pages - 2) { pages.push(1, '...', total_pages - 3, total_pages - 2, total_pages - 1, total_pages); }
    else { pages.push(1, '...', page - 1, page, page + 1, '...', total_pages); }
    return pages;
  };

  const card = {
    background: '#fff', borderRadius: 12, border: '1px solid #F0F0F5',
    boxShadow: '0 2px 8px rgba(0,0,0,0.05)', padding: 24, marginBottom: 20,
  };
  const thStyle = { padding: '14px 18px', textAlign: 'left', fontSize: 11, fontWeight: 600, color: '#64748B', textTransform: 'uppercase', letterSpacing: '0.5px', background: '#F8F9FB', borderBottom: '1px solid #F0F0F5' };
  const tdStyle = { padding: '14px 18px', fontSize: 13, color: '#1E293B', borderBottom: '1px solid #F8F9FB' };

  const isLowBalance = credits !== null && credits < 10;

  if (loading) {
    return (
      <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', height: 200, color: '#64748B', fontSize: 14, gap: 12 }}>
        <div style={{ width: 20, height: 20, border: '3px solid #E2E8F0', borderTop: '3px solid #3B82F6', borderRadius: '50%', animation: 'spin 1s linear infinite' }} />
        Loading tokens…
      </div>
    );
  }

  return (
    <div style={{ maxWidth: 900 }}>
      {/* Page Header */}
      <div style={{ marginBottom: 28 }}>
        <h1 style={{ fontSize: 26, fontWeight: 700, color: '#1E1E2E', margin: '0 0 8px 0' }}>Token Management</h1>
        <p style={{ fontSize: 15, color: '#64748B', margin: 0 }}>Track your AI credits and usage history.</p>
      </div>

      {/* Low balance warning */}
      {isLowBalance && (
        <div style={{ display: 'flex', alignItems: 'center', gap: 14, padding: '14px 20px', background: '#FFFBEB', border: '1px solid #FDE68A', borderRadius: 12, marginBottom: 20 }}>
          <span style={{ fontSize: 22 }}>⚠️</span>
          <div style={{ flex: 1 }}>
            <div style={{ fontSize: 13, fontWeight: 700, color: '#92400E', marginBottom: 2 }}>Low Balance Warning</div>
            <div style={{ fontSize: 13, color: '#92400E' }}>You have only {credits} tokens left. Purchase more to continue using AI features.</div>
          </div>
          <a href="https://seopigeon.com/pricing" target="_blank" rel="noreferrer"
            style={{ padding: '8px 18px', background: '#8B5CF6', color: '#fff', borderRadius: 8, fontSize: 13, fontWeight: 600, textDecoration: 'none', flexShrink: 0 }}>
            Upgrade
          </a>
        </div>
      )}

      {/* Balance Card */}
      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '28px 32px', background: 'linear-gradient(135deg, #3B82F6 0%, #6366F1 100%)', borderRadius: 16, marginBottom: 28, color: '#fff' }}>
        <div>
          <div style={{ fontSize: 12, fontWeight: 500, color: 'rgba(255,255,255,0.75)', textTransform: 'uppercase', letterSpacing: '1px', marginBottom: 8 }}>Current Balance</div>
          <div style={{ display: 'flex', alignItems: 'baseline', gap: 10 }}>
            <span style={{ fontSize: 52, fontWeight: 700, lineHeight: 1 }}>{credits?.toLocaleString()}</span>
            <span style={{ fontSize: 18, color: 'rgba(255,255,255,0.7)' }}>tokens</span>
          </div>
        </div>
        <div style={{ textAlign: 'center' }}>
          <div style={{ fontSize: 44, marginBottom: 8 }}>💎</div>
          <div style={{ fontSize: 12, fontWeight: 500, color: 'rgba(255,255,255,0.8)', padding: '4px 12px', background: 'rgba(255,255,255,0.2)', borderRadius: 20 }}>
            {isLowBalance ? 'Low Balance' : 'Active'}
          </div>
        </div>
      </div>

      {/* Token top-up lives in the paid plugin; this points at it. */}
      <div style={{ display: 'flex', alignItems: 'center', gap: 20, padding: '24px 28px', background: 'linear-gradient(135deg, #F5F3FF 0%, #EFF6FF 100%)', border: '1px solid #DDD6FE', borderRadius: 16, marginBottom: 28 }} id="packages">
        <div style={{ fontSize: 40, flexShrink: 0 }}>🔒</div>
        <div style={{ flex: 1 }}>
          <div style={{ fontSize: 17, fontWeight: 700, color: '#1E1E2E', marginBottom: 6 }}>Token Top-up Requires Premium</div>
          <div style={{ fontSize: 14, color: '#64748B', marginBottom: 14, lineHeight: 1.5 }}>
            You can use your existing tokens to generate AI content. To purchase additional tokens, upgrade to Pigeon SEO Premium.
          </div>
          <a href="https://seopigeon.com/pricing" target="_blank" rel="noreferrer"
            style={{ display: 'inline-block', padding: '10px 22px', background: 'linear-gradient(135deg, #8B5CF6 0%, #3B82F6 100%)', color: '#fff', borderRadius: 8, fontSize: 14, fontWeight: 700, textDecoration: 'none', boxShadow: '0 2px 8px rgba(99,102,241,0.25)' }}>
            Upgrade to Premium
          </a>
        </div>
      </div>

      {/* Transaction History */}
      <div style={{ fontSize: 18, fontWeight: 700, color: '#1E1E2E', marginBottom: 16 }}>Transaction History</div>

      {/* Filters */}
      <div style={{ ...card, padding: '14px 20px', display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: 12 }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
          <label style={{ fontSize: 12, fontWeight: 600, color: '#64748B' }}>Date Range</label>
          <select value={dateFilter} onChange={handleDateFilterChange}
            style={{ padding: '6px 10px', border: '1px solid #E2E8F0', borderRadius: 6, fontSize: 12, background: '#fff', cursor: 'pointer' }}>
            <option value="">All Time</option>
            <option value="last_7_days">Last 7 Days</option>
            <option value="last_30_days">Last 30 Days</option>
            <option value="this_month">This Month</option>
            <option value="last_month">Last Month</option>
            <option value="custom">Custom Range</option>
          </select>
        </div>
        {dateFilter === 'custom' && (
          <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
            <input type="date" value={customDateFrom} onChange={e => setCustomDateFrom(e.target.value)}
              style={{ padding: '6px 10px', border: '1px solid #E2E8F0', borderRadius: 6, fontSize: 12 }} />
            <span style={{ fontSize: 12, color: '#94A3B8' }}>to</span>
            <input type="date" value={customDateTo} onChange={e => setCustomDateTo(e.target.value)}
              style={{ padding: '6px 10px', border: '1px solid #E2E8F0', borderRadius: 6, fontSize: 12 }} />
            <button onClick={() => setPagination(prev => ({ ...prev, page: 1 }))}
              style={{ padding: '6px 14px', background: '#3B82F6', color: '#fff', border: 'none', borderRadius: 6, fontSize: 12, fontWeight: 600, cursor: 'pointer' }}>Apply</button>
          </div>
        )}
        {(dateFilter || customDateFrom || customDateTo) && (
          <button onClick={clearFilters}
            style={{ padding: '6px 14px', background: 'transparent', color: '#EF4444', border: '1px solid #FECACA', borderRadius: 6, fontSize: 12, fontWeight: 600, cursor: 'pointer' }}>Clear</button>
        )}
        <div style={{ display: 'flex', alignItems: 'center', gap: 6, marginLeft: 'auto' }}>
          <label style={{ fontSize: 12, fontWeight: 600, color: '#64748B' }}>Show</label>
          <select value={pagination.per_page} onChange={handlePerPageChange}
            style={{ padding: '6px 10px', border: '1px solid #E2E8F0', borderRadius: 6, fontSize: 12, background: '#fff', cursor: 'pointer' }}>
            <option value={10}>10</option>
            <option value={20}>20</option>
            <option value={50}>50</option>
          </select>
          <span style={{ fontSize: 12, color: '#64748B' }}>per page</span>
        </div>
      </div>

      <div style={{ fontSize: 12, color: '#94A3B8', marginBottom: 12 }}>Showing {history.length} of {pagination.total} transactions</div>

      <div style={{ ...card, padding: 0, overflow: 'hidden' }}>
        {history.length === 0 ? (
          <div style={{ textAlign: 'center', padding: '50px 20px' }}>
            <div style={{ fontSize: 40, marginBottom: 12 }}>📋</div>
            <div style={{ fontSize: 14, fontWeight: 600, color: '#1E293B', marginBottom: 6 }}>No transactions found</div>
            <div style={{ fontSize: 13, color: '#64748B' }}>{dateFilter ? 'Try adjusting your date filters.' : 'Your transaction history will appear here.'}</div>
          </div>
        ) : (
          <table style={{ width: '100%', borderCollapse: 'collapse' }}>
            <thead>
              <tr>
                {['Date', 'Action', 'Tokens', 'Balance', 'Description'].map(h => (
                  <th key={h} style={thStyle}>{h}</th>
                ))}
              </tr>
            </thead>
            <tbody>
              {history.map((tx, i) => (
                <tr key={tx.id || i}>
                  <td style={{ ...tdStyle, color: '#64748B', fontSize: 12 }}>{formatDate(tx.date)}</td>
                  <td style={tdStyle}>
                    <span style={{ display: 'inline-block', padding: '3px 10px', borderRadius: 20, fontSize: 12, fontWeight: 600, ...getActionStyle(tx.action) }}>{getActionLabel(tx.action)}</span>
                  </td>
                  <td style={tdStyle}>{formatAmount(tx.amount, tx.action)}</td>
                  <td style={tdStyle}>
                    <span style={{ fontSize: 13, fontWeight: 600, color: '#3B82F6' }}>{typeof tx.balance_after === 'number' ? tx.balance_after.toLocaleString() : tx.balance_after}</span>
                  </td>
                  <td style={{ ...tdStyle, color: '#64748B', maxWidth: 240 }}>
                    <span style={{ display: 'block', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>
                      {tx.description || (tx.action === 'purchase' ? 'Token purchase' : tx.action === 'bonus' ? 'Bonus tokens' : 'AI usage')}
                    </span>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </div>

      {/* Pagination */}
      {pagination.total_pages > 1 && (
        <div style={{ display: 'flex', justifyContent: 'center', alignItems: 'center', gap: 6, marginTop: 4 }}>
          <button onClick={() => handlePageChange(pagination.page - 1)} disabled={pagination.page === 1}
            style={{ padding: '7px 14px', background: '#F1F5F9', border: '1px solid #E2E8F0', borderRadius: 6, cursor: pagination.page === 1 ? 'not-allowed' : 'pointer', fontSize: 13, color: '#1E293B', opacity: pagination.page === 1 ? 0.5 : 1 }}>← Previous</button>
          {getPaginationNumbers().map((num, idx) => (
            num === '...'
              ? <span key={`e-${idx}`} style={{ fontSize: 13, color: '#94A3B8', padding: '0 4px' }}>…</span>
              : <button key={num} onClick={() => handlePageChange(num)}
                  style={{ minWidth: 34, height: 34, padding: '0 8px', background: num === pagination.page ? '#3B82F6' : '#fff', border: `1px solid ${num === pagination.page ? '#3B82F6' : '#E2E8F0'}`, borderRadius: 6, fontSize: 13, fontWeight: num === pagination.page ? 700 : 400, color: num === pagination.page ? '#fff' : '#1E293B', cursor: 'pointer' }}>
                  {num}
                </button>
          ))}
          <button onClick={() => handlePageChange(pagination.page + 1)} disabled={pagination.page === pagination.total_pages}
            style={{ padding: '7px 14px', background: '#F1F5F9', border: '1px solid #E2E8F0', borderRadius: 6, cursor: pagination.page === pagination.total_pages ? 'not-allowed' : 'pointer', fontSize: 13, color: '#1E293B', opacity: pagination.page === pagination.total_pages ? 0.5 : 1 }}>Next →</button>
        </div>
      )}
    </div>
  );
};

export default Tokens;
