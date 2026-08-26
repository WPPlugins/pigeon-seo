/*
 * The Dashboard, drawn with the same primitives as Premium's.
 *
 * It used to hand-roll every card, heading and tile in inline styles — a 26px
 * heading where Premium sets 23px, tiles with their own padding and radius, no
 * .pg-card anywhere on the page. The content is Free's (there is no audit
 * endpoint here, and Redirects is a Premium feature) but the furniture is now
 * the shared one, so the two dashboards line up.
 */
import React from 'react';
import { Link } from 'react-router-dom';

const TINTS = {
  brand: { bg: 'var(--pg-brand-soft)', fg: 'var(--pg-brand)' },
  blue: { bg: 'var(--pg-blue-bg)', fg: 'var(--pg-blue)' },
  green: { bg: 'var(--pg-green-bg)', fg: '#16A34A' },
  violet: { bg: 'var(--pg-violet-bg)', fg: 'var(--pg-violet)' },
};

const IconSitemap = () => (
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" width="16" height="16" aria-hidden="true">
    <circle cx="12" cy="12" r="10" /><line x1="2" y1="12" x2="22" y2="12" />
    <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z" />
  </svg>
);

const IconPostTypes = () => (
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" width="16" height="16" aria-hidden="true">
    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
    <polyline points="14 2 14 8 20 8" /><line x1="16" y1="13" x2="8" y2="13" /><line x1="16" y1="17" x2="8" y2="17" />
  </svg>
);

const IconTaxonomies = () => (
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" width="16" height="16" aria-hidden="true">
    <path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z" /><path d="M7 7h.01" />
  </svg>
);

const IconRobots = () => (
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" width="16" height="16" aria-hidden="true">
    <rect x="3" y="11" width="18" height="11" rx="2" /><path d="M7 11V7a5 5 0 0 1 10 0v4" />
  </svg>
);

const IconLock = () => (
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" width="12" height="12" aria-hidden="true">
    <rect x="3" y="11" width="18" height="11" rx="2" /><path d="M7 11V7a5 5 0 0 1 10 0v4" />
  </svg>
);

const QUICK_LINKS = [
  { to: '/sitemap', label: 'Sitemap', desc: 'Your XML sitemap and what goes in it.', icon: <IconSitemap />, tint: 'violet' },
  { to: '/post-types', label: 'Post types', desc: 'Title and description templates per type.', icon: <IconPostTypes />, tint: 'blue' },
  { to: '/taxonomies', label: 'Categories & tags', desc: 'Whether archives are indexed, and what they say.', icon: <IconTaxonomies />, tint: 'green' },
  { to: '/robots-txt', label: 'Robots.txt', desc: 'What crawlers are allowed to fetch.', icon: <IconRobots />, tint: 'brand' },
];

const STEPS = [
  { title: 'Generate your sitemap', desc: 'Submit it to search engines so they can find every page.' },
  { title: 'Set your post type defaults', desc: 'Templates fill in the titles and descriptions you have not written.' },
  { title: 'Check what robots can reach', desc: 'A rule in the wrong place hides pages you meant to rank.' },
];

const Dashboard = () => (
  <div className="pg-stack" style={{ gap: 18 }}>
    <div className="pg-page-head">
      <div>
        <h1 className="pg-title">Welcome to Pigeon SEO</h1>
        <p className="pg-subtitle">Your WordPress SEO toolkit. Start with the sitemap and your post type defaults.</p>
      </div>
      <div className="pg-row" style={{ gap: 8 }}>
        <Link to="/post-types" className="pg-btn">Post types</Link>
        <Link to="/sitemap" className="pg-btn pg-btn-dark">View sitemap</Link>
      </div>
    </div>

    <div className="pg-grid-2">
      {QUICK_LINKS.map((link) => (
        <Link
          key={link.to}
          to={link.to}
          className="pg-card"
          style={{ display: 'flex', gap: 12, padding: 16, textDecoration: 'none', color: 'inherit' }}
        >
          <span
            style={{
              width: 32,
              height: 32,
              borderRadius: 9,
              flexShrink: 0,
              background: TINTS[link.tint].bg,
              color: TINTS[link.tint].fg,
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
            }}
          >
            {link.icon}
          </span>
          <span>
            <span style={{ display: 'block', fontSize: 12.5, fontWeight: 700 }}>{link.label}</span>
            <span style={{ display: 'block', fontSize: 11, fontWeight: 500, color: 'var(--pg-light)', marginTop: 2 }}>{link.desc}</span>
          </span>
        </Link>
      ))}
    </div>

    {/*
      The importer has no menu entry — it is a one-off, run on the day you switch
      — so it needs a way in from somewhere. This is it.
    */}
    <div className="pg-card">
      <div className="pg-card-head"><span className="pg-card-title">Moving from another plugin</span></div>
      <div className="pg-card-body">
        <p style={{ margin: 0, fontSize: 12.5, lineHeight: 1.6, color: 'var(--pg-muted)' }}>
          Bring your titles, descriptions and keywords across from Yoast SEO. Values you have
          already set in Pigeon SEO are kept; only empty fields are filled.
        </p>
        <a href="admin.php?page=seopigeon-import-yoast" className="pg-btn pg-btn-sm">
          Import from Yoast
        </a>
      </div>
    </div>

    {/* Premium's dashboard has this row too, listing what the tier adds. */}
    <div className="pg-card">
      <div className="pg-card-head"><span className="pg-card-title">Premium features</span></div>
      <div className="pg-row" style={{ gap: 12, padding: '13px 18px', borderTop: '1px solid var(--pg-border)' }}>
        <span className="pg-dot" style={{ background: 'var(--pg-amber-mid)' }} />
        <div style={{ minWidth: 0 }}>
          <div style={{ fontSize: 13, fontWeight: 700 }}>Redirects, AI titles and descriptions, and the image tools</div>
          <div style={{ fontSize: 11.5, fontWeight: 500, color: 'var(--pg-light)' }}>Included with Pigeon SEO Premium.</div>
        </div>
        <div style={{ marginLeft: 'auto' }}>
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
      </div>
    </div>

    <div className="pg-card">
      <div className="pg-card-head"><span className="pg-card-title">Getting started</span></div>
      <div className="pg-card-body pg-stack" style={{ gap: 14 }}>
        {STEPS.map((step, i) => (
          <div key={step.title} className="pg-row" style={{ gap: 12, alignItems: 'flex-start' }}>
            <span
              style={{
                width: 24,
                height: 24,
                borderRadius: '50%',
                flexShrink: 0,
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                fontSize: 12,
                fontWeight: 800,
                background: 'var(--pg-brand-soft)',
                color: 'var(--pg-brand-dark)',
              }}
            >
              {i + 1}
            </span>
            <span>
              <span style={{ display: 'block', fontSize: 13, fontWeight: 700 }}>{step.title}</span>
              <span style={{ display: 'block', fontSize: 11.5, fontWeight: 500, color: 'var(--pg-light)', marginTop: 2 }}>{step.desc}</span>
            </span>
          </div>
        ))}
      </div>
    </div>
  </div>
);

export default Dashboard;
