import React, { useState, useEffect, useCallback, useRef } from 'react';

const formatBytes = (bytes) => {
  if (bytes === 0) return '0 B';
  const k = 1024;
  const sizes = ['B', 'KB', 'MB', 'GB'];
  const i = Math.floor(Math.log(bytes) / Math.log(k));
  return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
};

// Says so when the chosen delivery method is not what visitors are getting.
const DeliveryNotice = ({ delivery }) => {
  if (!delivery) return null;
  const { status, nginx, effective, nginx_rule: rule } = delivery;

  let message = '';
  if (nginx && effective === 'picture' && status !== 'webp') {
    message = 'This site runs on nginx, which ignores .htaccess, so WebP is delivered with <picture> tags. '
      + 'To have the server deliver it instead (CSS backgrounds included), add this rule, reload nginx, choose Server rewrite and save.';
  } else if (effective === 'htaccess' && status === 'original') {
    message = 'A test request for a converted image returned the original, not WebP. Choose <picture> Tag, or check your server rewrite rules.';
  }
  if (!message) return null;

  return (
    <div role="alert" style={{ marginTop: 12, padding: 16, borderRadius: 8, background: 'var(--pg-amber-bg)', border: '1px solid var(--pg-amber-mid)', fontSize: 12, color: 'var(--pg-secondary)' }}>
      {message}
      {rule && (
        <pre style={{ margin: '10px 0 0', padding: 12, borderRadius: 6, background: '#fff', overflowX: 'auto', fontSize: 11 }}>{rule}</pre>
      )}
    </div>
  );
};

const ImageOptimizer = () => {
  const restUrl = window.seopigeonData?.restUrl || '/wp-json/seopigeon/v1/';
  const ajaxUrl = window.seopigeonData?.ajaxUrl || '/wp-admin/admin-ajax.php';
  const nonce = window.seopigeonData?.nonce || '';

  // Settings
  const [settings, setSettings] = useState({ auto_convert: true, webp_quality: 80, delivery_method: 'htaccess' });
  const [settingsLoading, setSettingsLoading] = useState(true);
  const [settingsSaving, setSettingsSaving] = useState(false);

  // Stats
  // `limit` is null where nothing limits conversion (Premium); Free sends today's allowance.
  const [stats, setStats] = useState({ total_images: 0, converted: 0, not_converted: 0, total_savings: 0, limit: null });

  // Images
  const [images, setImages] = useState([]);
  const [page, setPage] = useState(1);
  const [totalPages, setTotalPages] = useState(1);
  const [total, setTotal] = useState(0);
  const [filter, setFilter] = useState('all');
  const [imagesLoading, setImagesLoading] = useState(true);

  // Bulk conversion
  const [bulkRunning, setBulkRunning] = useState(false);
  const [bulkProgress, setBulkProgress] = useState({ done: 0, total: 0, errors: 0 });
  const [bulkNotice, setBulkNotice] = useState('');
  const bulkPollRef = useRef(null);

  // What the server really does with a converted image; null until checked.
  const [delivery, setDelivery] = useState(null);

  // Toast
  const [toast, setToast] = useState({ show: false, message: '', type: 'success' });

  const showToast = (message, type = 'success') => {
    setToast({ show: true, message, type });
    setTimeout(() => setToast({ show: false, message: '', type: 'success' }), 3000);
  };

  const headers = { 'X-WP-Nonce': nonce };

  const loadSettings = async () => {
    try {
      const res = await fetch(`${restUrl}image-optimizer/settings`, { headers });
      if (res.ok) setSettings(await res.json());
    } catch (e) { console.error(e); }
    setSettingsLoading(false);
  };

  const loadDelivery = async () => {
    try {
      const res = await fetch(`${restUrl}image-optimizer/delivery-check`, { headers });
      if (res.ok) setDelivery(await res.json());
    } catch (e) { console.error(e); }
  };

  const loadStats = async () => {
    try {
      const res = await fetch(`${restUrl}image-optimizer/stats`, { headers });
      if (res.ok) setStats(await res.json());
    } catch (e) { console.error(e); }
  };

  const loadImages = useCallback(async () => {
    setImagesLoading(true);
    try {
      const res = await fetch(`${restUrl}image-optimizer/images?page=${page}&per_page=20&filter=${filter}`, { headers });
      if (res.ok) {
        const data = await res.json();
        setImages(Array.isArray(data.items) ? data.items : []);
        setTotalPages(data.total_pages || 1);
        setTotal(data.total || 0);
      }
    } catch (e) { console.error(e); }
    setImagesLoading(false);
  }, [page, filter]);

  const applyJobState = useCallback((job) => {
    const running = job.status === 'running';
    setBulkRunning(running);
    setBulkProgress({ done: job.done || 0, total: job.total || 0, errors: job.errors || 0 });
    // A run that stopped because today's allowance ran out says so, rather than just ending.
    if (job.status === 'limit') {
      setBulkNotice(`Stopped at today's limit: ${job.done || 0} converted${job.left ? `, ${job.left} left for another day` : ''}.`);
    }
    return running;
  }, []);

  const stopPolling = useCallback(() => {
    if (bulkPollRef.current) {
      clearInterval(bulkPollRef.current);
      bulkPollRef.current = null;
    }
  }, []);

  const startPolling = useCallback(() => {
    stopPolling();
    bulkPollRef.current = setInterval(async () => {
      try {
        const res = await fetch(`${restUrl}image-optimizer/bulk-job`, { headers });
        if (!res.ok) return;
        const job = await res.json();
        const stillRunning = applyJobState(job);
        if (!stillRunning) {
          stopPolling();
          loadStats();
          loadImages();
        }
      } catch { /* ignore poll errors */ }
    }, 3000);
  }, [restUrl, headers, applyJobState, stopPolling, loadStats, loadImages]);

  // On mount: check if a bulk job is already running server-side
  useEffect(() => {
    loadSettings();
    loadStats();
    loadDelivery();
    fetch(`${restUrl}image-optimizer/bulk-job`, { headers })
      .then(r => r.ok ? r.json() : null)
      .then(job => {
        if (job && job.status === 'running') {
          applyJobState(job);
          startPolling();
        }
      })
      .catch(() => {});
  }, []);

  useEffect(() => { loadImages(); }, [loadImages]);

  // Cleanup polling on unmount
  useEffect(() => () => stopPolling(), [stopPolling]);

  const saveSettings = async () => {
    setSettingsSaving(true);
    try {
      const res = await fetch(`${restUrl}image-optimizer/settings`, {
        method: 'POST',
        headers: { ...headers, 'Content-Type': 'application/json' },
        body: JSON.stringify(settings),
      });
      if (res.ok) {
        setSettings(await res.json());
        showToast('Settings saved');
        loadDelivery();
      } else {
        showToast('Error saving settings', 'error');
      }
    } catch {
      showToast('Error saving settings', 'error');
    }
    setSettingsSaving(false);
  };

  const convertSingleImage = async (attachmentId) => {
    setImages(prev => prev.map(img =>
      img.id === attachmentId ? { ...img, _converting: true } : img
    ));

    try {
      // Use AJAX with WordPress nonce
      const fd = new FormData();
      fd.append('action', 'seopigeon_convert_single_webp');
      fd.append('nonce', getSeopigeonNonce());
      fd.append('attachment_id', attachmentId);

      const res = await fetch(ajaxUrl, { method: 'POST', body: fd });
      const data = await res.json();

      if (data.success) {
        showToast(`Converted! Saved ${formatBytes(data.data.total_saved)}`);
        loadImages();
        loadStats();
      } else {
        showToast(data.data?.message || 'Conversion failed', 'error');
      }
    } catch {
      showToast('Conversion failed', 'error');
    }

    setImages(prev => prev.map(img =>
      img.id === attachmentId ? { ...img, _converting: false } : img
    ));
  };

  const getSeopigeonNonce = () => {
    // The nonce is set via wp_localize_script or inline - check common locations
    return window.seopigeonData?.ajaxNonce || window.seopigeon_nonce || '';
  };

  const startBulkConvert = async () => {
    try {
      setBulkNotice('');
      const res = await fetch(`${restUrl}image-optimizer/bulk-job`, {
        method: 'POST',
        headers,
      });
      if (!res.ok) {
        // The limit's refusal explains itself; anything else is just a failure.
        const body = await res.json().catch(() => ({}));
        showToast(body.code === 'webp_limit_reached' && body.message ? body.message : 'Failed to start bulk conversion', 'error');
        loadStats();
        return;
      }
      const job = await res.json();

      if (job.total === 0) {
        showToast('All images already converted!');
        return;
      }

      applyJobState(job);
      startPolling();
    } catch {
      showToast('Failed to start bulk conversion', 'error');
    }
  };

  const stopBulkConvert = async () => {
    stopPolling();
    try {
      await fetch(`${restUrl}image-optimizer/bulk-job`, { method: 'DELETE', headers });
    } catch { /* ignore */ }
    setBulkRunning(false);
  };

  // Styles
  const card = {
    background: '#fff', borderRadius: 12, border: '1px solid var(--pg-border)',
    boxShadow: 'var(--pg-shadow-card)', padding: 24, marginBottom: 20,
  };
  const sectionTitle = {
    fontSize: 15, fontWeight: 600, color: 'var(--pg-ink)', margin: '0 0 16px 0',
    paddingBottom: 14, borderBottom: '1px solid var(--pg-border)',
  };
  const btnPrimary = {
    padding: '8px 16px', background: 'var(--pg-brand)', color: '#fff', border: 'none',
    borderRadius: 6, fontSize: 13, fontWeight: 600, cursor: 'pointer',
  };
  const btnDanger = {
    padding: '8px 16px', background: 'var(--pg-red-mid)', color: '#fff', border: 'none',
    borderRadius: 6, fontSize: 13, fontWeight: 600, cursor: 'pointer',
  };
  const btnOutline = {
    padding: '6px 14px', background: '#fff', color: 'var(--pg-brand)', border: '1px solid var(--pg-brand)',
    borderRadius: 6, fontSize: 12, fontWeight: 600, cursor: 'pointer',
  };

  const Toggle = ({ checked, onChange }) => (
    <div onClick={onChange} style={{
      width: 44, height: 24, borderRadius: 12, flexShrink: 0,
      background: checked ? 'var(--pg-brand)' : 'var(--pg-border-input)',
      position: 'relative', cursor: 'pointer', transition: 'background 0.2s',
    }}>
      <div style={{
        position: 'absolute', top: 2, left: checked ? 22 : 2,
        width: 20, height: 20, borderRadius: '50%', background: '#fff',
        transition: 'left 0.2s', boxShadow: '0 1px 3px rgba(0,0,0,0.2)',
      }} />
    </div>
  );

  if (settingsLoading) {
    return (
      <div style={{ display: 'flex', justifyContent: 'center', alignItems: 'center', height: 200, color: 'var(--pg-muted)', fontSize: 14 }}>
        Loading image optimizer...
      </div>
    );
  }

  const progressPct = bulkProgress.total > 0 ? Math.round((bulkProgress.done / bulkProgress.total) * 100) : 0;

  // Where a daily limit applies. Everything below that reads these is inert when `limit` is null.
  const limit = stats.limit;
  const atLimit = !!limit && limit.remaining <= 0;
  const bulkCount = limit ? Math.min(limit.remaining, stats.not_converted) : stats.not_converted;

  return (
    <div style={{}}>
      {/* Header */}
      <div style={{ marginBottom: 28 }}>
        <h1 style={{ fontSize: 23, fontWeight: 800, letterSpacing: '-.02em', color: 'var(--pg-ink)', margin: '0 0 8px 0' }}>Image Optimizer</h1>
        <p style={{ fontSize: 13, color: 'var(--pg-light)', margin: 0 }}>
          Convert images to WebP format to reduce file sizes and improve page speed.
        </p>
      </div>

      {/* Daily limit (Free) */}
      {limit && (
        <div style={{
          ...card, marginBottom: 20, padding: '18px 24px',
          borderColor: atLimit ? 'var(--pg-amber-mid)' : 'var(--pg-border)',
          background: atLimit ? 'var(--pg-amber-bg)' : '#fff',
        }}>
          <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 16, flexWrap: 'wrap' }}>
            <div style={{ minWidth: 0 }}>
              <div style={{ fontSize: 14, fontWeight: 700, color: 'var(--pg-ink)' }}>
                {atLimit
                  ? `You have used today's ${limit.limit} free conversions`
                  : `${limit.used} of ${limit.limit} free conversions used today`}
              </div>
              <div style={{ fontSize: 12, color: 'var(--pg-muted)', marginTop: 3 }}>
                {atLimit
                  ? 'Converting starts again at midnight, site time. Premium has no daily limit.'
                  : `${limit.remaining} left. Free converts ${limit.limit} images a day, new uploads included; the count starts again at midnight (site time).`}
              </div>
            </div>
            {atLimit && (
              <a
                href={limit.upgrade_url}
                target="_blank"
                rel="noopener noreferrer"
                className="pg-btn pg-btn-lock"
                style={{ padding: '9px 18px', fontSize: 13 }}
              >
                Upgrade to Premium
              </a>
            )}
          </div>
          <div style={{ background: 'var(--pg-border-input)', borderRadius: 8, height: 6, overflow: 'hidden', marginTop: 12 }}>
            <div style={{
              width: `${Math.min(100, (limit.used / limit.limit) * 100)}%`, height: '100%', borderRadius: 8,
              background: atLimit ? 'var(--pg-amber-mid)' : 'var(--pg-brand)',
            }} />
          </div>
        </div>
      )}

      {/* Stats Cards */}
      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(4, 1fr)', gap: 16, marginBottom: 24 }}>
        {[
          { label: 'Total Images', value: stats.total_images, color: 'var(--pg-brand)' },
          { label: 'Converted', value: stats.converted, color: 'var(--pg-green-mid)' },
          { label: 'Not Converted', value: stats.not_converted, color: 'var(--pg-amber-mid)' },
          { label: 'Space Saved', value: formatBytes(stats.total_savings), color: 'var(--pg-brand)' },
        ].map((s, i) => (
          <div key={i} style={{
            background: '#fff', borderRadius: 12, border: '1px solid var(--pg-border)',
            boxShadow: 'var(--pg-shadow-card)', padding: '20px 24px', textAlign: 'center',
          }}>
            <div style={{ fontSize: 28, fontWeight: 700, color: s.color, marginBottom: 4 }}>{s.value}</div>
            <div style={{ fontSize: 12, color: 'var(--pg-muted)', fontWeight: 500 }}>{s.label}</div>
          </div>
        ))}
      </div>

      {/* Bulk Convert */}
      <div style={card}>
        <div style={sectionTitle}>Bulk Conversion</div>
        {!bulkRunning ? (
          <div style={{ display: 'flex', alignItems: 'center', gap: 16 }}>
            <button
              onClick={startBulkConvert}
              style={{ ...btnPrimary, opacity: atLimit && stats.not_converted > 0 ? 0.5 : 1, cursor: atLimit ? 'not-allowed' : 'pointer' }}
              disabled={stats.not_converted === 0 || atLimit}
            >
              {stats.not_converted === 0
                ? 'All Images Converted'
                : limit && !atLimit && bulkCount < stats.not_converted
                  ? `Convert ${bulkCount} of ${stats.not_converted} images today`
                  : `Convert All (${stats.not_converted} images)`}
            </button>
            {stats.not_converted === 0 && (
              <span style={{ fontSize: 13, color: 'var(--pg-green-mid)', fontWeight: 500 }}>All images are optimized!</span>
            )}
            {bulkNotice && (
              <span style={{ fontSize: 13, color: 'var(--pg-amber-mid)', fontWeight: 500 }}>{bulkNotice}</span>
            )}
          </div>
        ) : (
          <div>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: 12 }}>
              <span style={{ fontSize: 13, color: 'var(--pg-secondary)', fontWeight: 500 }}>
                Converting in background... {bulkProgress.done}/{bulkProgress.total}
                {bulkProgress.errors > 0 && <span style={{ color: 'var(--pg-red-mid)' }}> ({bulkProgress.errors} errors)</span>}
              </span>
              <button onClick={stopBulkConvert} style={btnDanger}>Stop</button>
            </div>
            <div style={{ background: 'var(--pg-border-input)', borderRadius: 8, height: 8, overflow: 'hidden' }}>
              <div style={{
                width: `${progressPct}%`, height: '100%', borderRadius: 8,
                background: 'var(--pg-brand)',
                transition: 'width 0.3s ease',
              }} />
            </div>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginTop: 6 }}>
              <span style={{ fontSize: 11, color: 'var(--pg-light)' }}>Running server-side — safe to close this page</span>
              <span style={{ fontSize: 12, color: 'var(--pg-muted)' }}>{progressPct}%</span>
            </div>
          </div>
        )}
      </div>

      {/* Settings */}
      <div style={card}>
        <div style={sectionTitle}>Settings</div>

        <div style={{ display: 'flex', flexDirection: 'column', gap: 20 }}>
          {/* Auto convert */}
          <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
            <div>
              <div style={{ fontSize: 14, fontWeight: 600, color: 'var(--pg-secondary)', marginBottom: 2 }}>Auto-convert on upload</div>
              <div style={{ fontSize: 12, color: 'var(--pg-muted)' }}>Automatically convert new image uploads to WebP</div>
            </div>
            <Toggle
              checked={settings.auto_convert}
              onChange={() => setSettings(prev => ({ ...prev, auto_convert: !prev.auto_convert }))}
            />
          </div>

          {/* Quality */}
          <div>
            <div style={{ fontSize: 14, fontWeight: 600, color: 'var(--pg-secondary)', marginBottom: 6 }}>
              WebP Quality: {settings.webp_quality}%
            </div>
            <input
              type="range"
              min="1"
              max="100"
              value={settings.webp_quality}
              onChange={e => setSettings(prev => ({ ...prev, webp_quality: parseInt(e.target.value, 10) }))}
              style={{ width: '100%', maxWidth: 400, accentColor: 'var(--pg-brand)' }}
            />
            <div style={{ display: 'flex', justifyContent: 'space-between', maxWidth: 400, fontSize: 11, color: 'var(--pg-light)' }}>
              <span>Smallest file</span>
              <span>Best quality</span>
            </div>
          </div>

          {/* Delivery method */}
          <div>
            <div style={{ fontSize: 14, fontWeight: 600, color: 'var(--pg-secondary)', marginBottom: 8 }}>Delivery Method</div>
            <div style={{ display: 'flex', gap: 12 }}>
              {[
                { value: 'htaccess', label: 'Server rewrite', desc: 'The server swaps in the WebP file. Automatic on Apache; nginx needs a rule added (recommended)' },
                { value: 'picture', label: '<picture> Tag', desc: 'Wrap uploaded images in <picture> tags on every page' },
              ].map(opt => (
                <label key={opt.value} style={{
                  flex: 1, padding: 16, border: `2px solid ${settings.delivery_method === opt.value ? 'var(--pg-brand)' : 'var(--pg-border-input)'}`,
                  borderRadius: 8, cursor: 'pointer', background: settings.delivery_method === opt.value ? 'var(--pg-brand-soft)' : '#fff',
                  transition: 'all 0.2s',
                }}>
                  <div style={{ display: 'flex', alignItems: 'center', gap: 8, marginBottom: 4 }}>
                    <input
                      type="radio"
                      name="delivery_method"
                      checked={settings.delivery_method === opt.value}
                      onChange={() => setSettings(prev => ({ ...prev, delivery_method: opt.value }))}
                      style={{ accentColor: 'var(--pg-brand)' }}
                    />
                    <span style={{ fontSize: 13, fontWeight: 600, color: 'var(--pg-secondary)' }}>{opt.label}</span>
                  </div>
                  <div style={{ fontSize: 12, color: 'var(--pg-muted)', paddingLeft: 24 }}>{opt.desc}</div>
                </label>
              ))}
            </div>
            <DeliveryNotice delivery={delivery} />
          </div>

          <div style={{ display: 'flex', justifyContent: 'flex-end' }}>
            <button onClick={saveSettings} disabled={settingsSaving} style={{
              ...btnPrimary, opacity: settingsSaving ? 0.7 : 1, cursor: settingsSaving ? 'not-allowed' : 'pointer',
            }}>
              {settingsSaving ? 'Saving...' : 'Save Settings'}
            </button>
          </div>
        </div>
      </div>

      {/* Image List */}
      <div style={card}>
        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', ...sectionTitle }}>
          <span>Images ({total})</span>
          <div style={{ display: 'flex', gap: 8 }}>
            {['all', 'converted', 'not_converted'].map(f => (
              <button
                key={f}
                onClick={() => { setFilter(f); setPage(1); }}
                style={{
                  padding: '4px 12px', borderRadius: 6, fontSize: 12, fontWeight: 500, cursor: 'pointer',
                  border: filter === f ? '1px solid var(--pg-brand)' : '1px solid var(--pg-border-input)',
                  background: filter === f ? 'var(--pg-brand-soft)' : '#fff',
                  color: filter === f ? 'var(--pg-brand)' : 'var(--pg-muted)',
                }}
              >
                {f === 'all' ? 'All' : f === 'converted' ? 'Converted' : 'Not Converted'}
              </button>
            ))}
          </div>
        </div>

        {imagesLoading ? (
          <div style={{ padding: 40, textAlign: 'center', color: 'var(--pg-muted)', fontSize: 13 }}>Loading images...</div>
        ) : images.length === 0 ? (
          <div style={{ padding: 40, textAlign: 'center', color: 'var(--pg-light)', fontSize: 13 }}>No images found.</div>
        ) : (
          <>
            <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: 13 }}>
              <thead>
                <tr style={{ borderBottom: '1px solid var(--pg-border)' }}>
                  <th style={{ padding: '10px 12px', textAlign: 'left', fontWeight: 600, color: 'var(--pg-muted)', fontSize: 11, textTransform: 'uppercase' }}>Image</th>
                  <th style={{ padding: '10px 12px', textAlign: 'left', fontWeight: 600, color: 'var(--pg-muted)', fontSize: 11, textTransform: 'uppercase' }}>Filename</th>
                  <th style={{ padding: '10px 12px', textAlign: 'right', fontWeight: 600, color: 'var(--pg-muted)', fontSize: 11, textTransform: 'uppercase' }}>Original</th>
                  <th style={{ padding: '10px 12px', textAlign: 'right', fontWeight: 600, color: 'var(--pg-muted)', fontSize: 11, textTransform: 'uppercase' }}>WebP</th>
                  <th style={{ padding: '10px 12px', textAlign: 'right', fontWeight: 600, color: 'var(--pg-muted)', fontSize: 11, textTransform: 'uppercase' }}>Savings</th>
                  <th style={{ padding: '10px 12px', textAlign: 'center', fontWeight: 600, color: 'var(--pg-muted)', fontSize: 11, textTransform: 'uppercase' }}>Action</th>
                </tr>
              </thead>
              <tbody>
                {images.map(img => {
                  const savingsPct = img.original_size > 0 && img.converted
                    ? Math.round((img.savings / img.original_size) * 100)
                    : 0;

                  return (
                    <tr key={img.id} style={{ borderBottom: '1px solid var(--pg-subtle)' }}>
                      <td style={{ padding: '8px 12px' }}>
                        {img.thumbnail ? (
                          <img src={img.thumbnail} alt="" style={{ width: 40, height: 40, borderRadius: 6, objectFit: 'cover' }} />
                        ) : (
                          <div style={{ width: 40, height: 40, borderRadius: 6, background: 'var(--pg-rail-3)' }} />
                        )}
                      </td>
                      <td style={{ padding: '8px 12px', color: 'var(--pg-secondary)', maxWidth: 200, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>
                        {img.filename}
                      </td>
                      <td style={{ padding: '8px 12px', textAlign: 'right', color: 'var(--pg-muted)' }}>
                        {formatBytes(img.original_size)}
                      </td>
                      <td style={{ padding: '8px 12px', textAlign: 'right', color: img.converted ? 'var(--pg-green-mid)' : 'var(--pg-light)' }}>
                        {img.converted ? formatBytes(img.webp_size) : '-'}
                      </td>
                      <td style={{ padding: '8px 12px', textAlign: 'right' }}>
                        {img.converted ? (
                          <span style={{
                            padding: '2px 8px', borderRadius: 10, fontSize: 11, fontWeight: 600,
                            background: 'var(--pg-green-bg)', color: 'var(--pg-green)',
                          }}>
                            -{savingsPct}%
                          </span>
                        ) : (
                          <span style={{ color: 'var(--pg-light)' }}>-</span>
                        )}
                      </td>
                      <td style={{ padding: '8px 12px', textAlign: 'center' }}>
                        {img.converted ? (
                          <span style={{ fontSize: 12, color: 'var(--pg-green-mid)', fontWeight: 500 }}>Done</span>
                        ) : (
                          <button
                            onClick={() => convertSingleImage(img.id)}
                            disabled={img._converting || atLimit}
                            title={atLimit ? "You have used today's free conversions" : undefined}
                            style={{ ...btnOutline, opacity: img._converting || atLimit ? 0.5 : 1, cursor: atLimit ? 'not-allowed' : 'pointer' }}
                          >
                            {img._converting ? 'Converting...' : 'Convert'}
                          </button>
                        )}
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>

            {/* Pagination */}
            {totalPages > 1 && (
              <div style={{ display: 'flex', justifyContent: 'center', gap: 8, marginTop: 20 }}>
                <button
                  onClick={() => setPage(p => Math.max(1, p - 1))}
                  disabled={page === 1}
                  style={{ ...btnOutline, opacity: page === 1 ? 0.4 : 1 }}
                >
                  Previous
                </button>
                <span style={{ padding: '6px 14px', fontSize: 13, color: 'var(--pg-muted)' }}>
                  Page {page} of {totalPages}
                </span>
                <button
                  onClick={() => setPage(p => Math.min(totalPages, p + 1))}
                  disabled={page === totalPages}
                  style={{ ...btnOutline, opacity: page === totalPages ? 0.4 : 1 }}
                >
                  Next
                </button>
              </div>
            )}
          </>
        )}
      </div>

      {/* Toast */}
      {toast.show && (
        <div style={{
          position: 'fixed', bottom: 24, right: 24,
          padding: '12px 20px', borderRadius: 8,
          boxShadow: '0 4px 16px rgba(0,0,0,0.12)',
          display: 'flex', alignItems: 'center', gap: 10,
          zIndex: 9999, color: '#fff', fontSize: 13, fontWeight: 500,
          background: toast.type === 'error' ? 'var(--pg-red-mid)' : 'var(--pg-green-mid)',
        }}>
          <span>{toast.type === 'error' ? '\u2715' : '\u2713'}</span>
          {toast.message}
        </div>
      )}
    </div>
  );
};

export default ImageOptimizer;
