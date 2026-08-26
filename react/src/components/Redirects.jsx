/*
 * Redirects — the Premium screen, described rather than shown.
 *
 * Premium renders its redirect manager at this route inside the same shell.
 * Free cannot do redirects, but the page it opens should still be the plugin's
 * page: the WordPress menu entry pointed at a bare wp-admin panel with no
 * sidebar, so the one screen advertising Premium was the one screen that did
 * not look like the product.
 */
import React from 'react';
import { PageHead, Card } from './shell/ui';

const FEATURES = [
  ['Unlimited 301 and 302 redirects', 'No cap, and no per-rule cost.'],
  ['A visual redirect manager', 'Add, edit and search rules from one table.'],
  ['Import and export via CSV', 'Move a redirect map between sites in one file.'],
  ['Import redirects from Yoast SEO', 'Existing rules come across on the first run.'],
  ['Automatic redirect when a slug changes', 'Rename a post and the old URL keeps working.'],
  ['Generate with AI', 'Titles, descriptions, keywords and alt text, written from the post.'],
];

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

const Redirects = () => (
  <div>
    <PageHead
      title="Redirects"
      sub="Send old URLs somewhere useful, so visitors and search engines stop landing on pages that no longer exist."
      actions={
        <a
          href="https://seopigeon.com/pricing"
          target="_blank"
          rel="noopener noreferrer"
          className="pg-btn pg-btn-primary"
        >
          See Premium
        </a>
      }
    />

    <Card title="What Premium adds">
      {FEATURES.map(([label, note]) => (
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
    </Card>

    <Card title="Until then">
      <div className="pg-card-body">
        <p style={{ margin: 0, fontSize: 12.5, lineHeight: 1.6, color: 'var(--pg-muted)' }}>
          WordPress keeps serving the old URL for a while after a slug changes, but it does not
          survive a permalink change or a deleted post. Those become 404s with nothing pointing
          anywhere.
        </p>
        <a
          href="https://seopigeon.com/pricing"
          target="_blank"
          rel="noopener noreferrer"
          className="pg-btn pg-btn-lock pg-btn-sm"
        >
          <IconLock />
          See Premium
        </a>
      </div>
    </Card>
  </div>
);

export default Redirects;
