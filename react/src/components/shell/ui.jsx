import React, { useEffect, useState } from 'react';

/* Explicit on/off markup — never a colour interpolated into a style string. */
export const Switch = ({ checked, onChange, disabled, label }) => (
  <button
    type="button"
    role="switch"
    aria-checked={!!checked}
    aria-label={label}
    disabled={disabled}
    className={`pg-switch${checked ? ' is-on' : ''}`}
    onClick={() => !disabled && onChange(!checked)}
  >
    <span className="pg-switch-knob" />
  </button>
);

export const SwitchRow = ({ title, note, checked, onChange, disabled, right }) => (
  <div className="pg-row" style={{ gap: 12, padding: '13px 18px', borderTop: '1px solid var(--pg-border)' }}>
    <div style={{ minWidth: 0 }}>
      <div style={{ fontSize: 13, fontWeight: 700 }}>{title}</div>
      {note && <div style={{ fontSize: 11.5, fontWeight: 500, color: 'var(--pg-light)', marginTop: 2 }}>{note}</div>}
    </div>
    <div className="pg-row" style={{ marginLeft: 'auto', gap: 10 }}>
      {right}
      <Switch checked={checked} onChange={onChange} disabled={disabled} label={title} />
    </div>
  </div>
);

export const PageHead = ({ title, sub, actions }) => (
  <div className="pg-page-head">
    <div>
      <h1 className="pg-title">{title}</h1>
      {sub && <p className="pg-subtitle">{sub}</p>}
    </div>
    {actions && <div className="pg-row" style={{ gap: 8, flexShrink: 0 }}>{actions}</div>}
  </div>
);

export const Card = ({ title, count, actions, children, style }) => (
  <div className="pg-card" style={{ marginBottom: 14, ...style }}>
    {(title || actions) && (
      <div className="pg-card-head">
        {title && <span className="pg-card-title">{title}</span>}
        {count !== undefined && <span className="pg-pill pg-pill-grey">{count}</span>}
        {actions && <div className="pg-row" style={{ marginLeft: 'auto', gap: 8 }}>{actions}</div>}
      </div>
    )}
    {children}
  </div>
);

export const Field = ({ label, note, children }) => (
  <label style={{ display: 'block', marginBottom: 14 }}>
    <span className="pg-section-label" style={{ display: 'block', marginBottom: 6 }}>{label}</span>
    {children}
    {note && <span style={{ display: 'block', fontSize: 11.5, color: 'var(--pg-light)', marginTop: 5 }}>{note}</span>}
  </label>
);

export const Toast = ({ toast, onDone }) => {
  useEffect(() => {
    if (!toast?.show) return undefined;
    const t = setTimeout(onDone, 3000);
    return () => clearTimeout(t);
  }, [toast, onDone]);

  if (!toast?.show) return null;
  const bad = toast.type === 'error';
  return (
    <div
      role="status"
      style={{
        position: 'fixed',
        bottom: 24,
        right: 24,
        zIndex: 99999,
        padding: '11px 16px',
        borderRadius: 10,
        fontSize: 12.5,
        fontWeight: 700,
        color: bad ? 'var(--pg-red)' : 'var(--pg-green)',
        background: bad ? 'var(--pg-red-bg)' : 'var(--pg-green-bg)',
        boxShadow: 'var(--pg-shadow-menu)',
      }}
    >
      {toast.message}
    </div>
  );
};

export const useToast = () => {
  const [toast, setToast] = useState({ show: false, message: '', type: 'success' });
  const showToast = (message, type = 'success') => setToast({ show: true, message, type });
  const clearToast = () => setToast({ show: false, message: '', type: 'success' });
  return { toast, showToast, clearToast };
};

export const CopyButton = ({ value, label = 'Copy' }) => {
  const [done, setDone] = useState(false);
  return (
    <button
      type="button"
      className="pg-btn pg-btn-sm"
      onClick={async () => {
        try {
          await navigator.clipboard.writeText(value);
          setDone(true);
          setTimeout(() => setDone(false), 1600);
        } catch (err) {
          setDone(false);
        }
      }}
    >
      {done ? 'Copied' : label}
    </button>
  );
};

export const Empty = ({ children }) => (
  <div style={{ padding: '28px 18px', textAlign: 'center', fontSize: 13, color: 'var(--pg-light)' }}>{children}</div>
);

export const Loading = ({ children = 'Loading…' }) => (
  <div className="pg-card" style={{ padding: 24, fontSize: 13, color: 'var(--pg-light)' }}>{children}</div>
);
