/*
 * The screen a locked Premium menu item opens: what the feature is, what Premium adds, and one way to
 * get it. Redirects was the first of these and the others are the same screen with other words, so
 * that a locked item looks and behaves the same whichever one you open.
 */
import React from 'react';
import { PageHead, Card } from './shell/ui';

const IconCheck = () => (
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round" width="12" height="12" aria-hidden="true">
    <polyline points="20 6 9 17 4 12" />
  </svg>
);

const IconLock = () => (
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.4" strokeLinecap="round" strokeLinejoin="round" width="12" height="12" aria-hidden="true">
    <rect x="3" y="11" width="18" height="11" rx="2" ry="2" /><path d="M7 11V7a5 5 0 0 1 10 0v4" />
  </svg>
);

const PremiumUpsell = ({ title, sub, features }) => (
  <div>
    {/* One call to action on the page, at the foot of the list it belongs to. */}
    <PageHead title={title} sub={sub} />

    <Card title="What Premium adds">
      {features.map(([label, note]) => (
        <div
          key={label}
          className="pg-row"
          style={{ gap: 12, padding: '13px 18px', borderTop: '1px solid var(--pg-border)' }}
        >
          <span
            style={{
              width: 20,
              height: 20,
              borderRadius: '50%',
              flexShrink: 0,
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
              background: 'var(--pg-brand-soft)',
              color: 'var(--pg-brand)',
            }}
          >
            <IconCheck />
          </span>
          <div style={{ minWidth: 0 }}>
            <div style={{ fontSize: 13, fontWeight: 700 }}>{label}</div>
            <div style={{ fontSize: 11.5, fontWeight: 500, color: 'var(--pg-light)' }}>{note}</div>
          </div>
        </div>
      ))}

      {/* The list ends in the thing it is asking for, rather than only the header button. */}
      <div
        className="pg-row"
        style={{ justifyContent: 'center', padding: '18px', borderTop: '1px solid var(--pg-border)' }}
      >
        <a
          href="https://seopigeon.com/pricing"
          target="_blank"
          rel="noopener noreferrer"
          className="pg-btn pg-btn-lock"
          style={{ padding: '11px 22px', fontSize: 13.5 }}
        >
          <IconLock />
          See Premium
        </a>
      </div>
    </Card>
  </div>
);

export default PremiumUpsell;
