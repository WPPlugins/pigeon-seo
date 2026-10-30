/*
 * The admin shell.
 *
 * This is the same shell Premium draws, down to the class names, because Free
 * and Premium are one product at two tiers and used to look like two plugins —
 * a dark navy sidebar with blue accents here, white and brand orange there.
 * Anyone upgrading appeared to install something else. Styles live in
 * pigeon.css, shared with Premium; the only differences below are the ones that
 * are actually about the tier: Redirects is locked, and the sidebar ends in an
 * upgrade card rather than a token balance.
 */
import React, { useState, useEffect } from 'react';
import { Link, useLocation } from 'react-router-dom';

const logoUrl = () => `${window.seopigeonData?.pluginUrl || ''}assets/logo-square.svg`;

const IconDashboard = () => (
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" width="16" height="16" aria-hidden="true">
    <rect x="3" y="3" width="7" height="7" rx="1" /><rect x="14" y="3" width="7" height="7" rx="1" />
    <rect x="3" y="14" width="7" height="7" rx="1" /><rect x="14" y="14" width="7" height="7" rx="1" />
  </svg>
);

const IconSitemap = () => (
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" width="16" height="16" aria-hidden="true">
    <circle cx="12" cy="12" r="10" /><line x1="2" y1="12" x2="22" y2="12" />
    <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z" />
  </svg>
);

const IconPostTypes = () => (
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" width="16" height="16" aria-hidden="true">
    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
    <polyline points="14 2 14 8 20 8" /><line x1="16" y1="13" x2="8" y2="13" /><line x1="16" y1="17" x2="8" y2="17" />
  </svg>
);

const IconTaxonomies = () => (
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" width="16" height="16" aria-hidden="true">
    <path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z" /><path d="M7 7h.01" />
  </svg>
);

const IconAi = () => (
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" width="16" height="16" aria-hidden="true">
    <path d="M12 3l1.6 4.4L18 9l-4.4 1.6L12 15l-1.6-4.4L6 9l4.4-1.6L12 3z" /><path d="M18 15l.8 2.2L21 18l-2.2.8L18 21l-.8-2.2L15 18l2.2-.8L18 15z" />
  </svg>
);

const IconRobots = () => (
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" width="16" height="16" aria-hidden="true">
    <rect x="3" y="11" width="18" height="11" rx="2" /><path d="M7 11V7a5 5 0 0 1 10 0v4" />
  </svg>
);

const IconSite = () => (
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" width="16" height="16" aria-hidden="true">
    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" /><polyline points="9 22 9 12 15 12 15 22" />
  </svg>
);

const IconChevron = ({ className }) => (
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" width="10" height="10" aria-hidden="true" className={className}>
    <path d="M9 5l7 7-7 7" />
  </svg>
);

const Layout = ({ children }) => {
  const location = useLocation();

  const [postTypesOpen, setPostTypesOpen] = useState(false);
  const [taxonomiesOpen, setTaxonomiesOpen] = useState(false);
  const [postTypes, setPostTypes] = useState([]);
  const [taxonomies, setTaxonomies] = useState([]);
  const [loading, setLoading] = useState(true);

  const restUrl = window.seopigeonData?.restUrl || '/wp-json/seopigeon/v1/';
  const nonce = window.seopigeonData?.nonce || '';

  useEffect(() => {
    (async () => {
      try {
        const [taxResponse, ptResponse] = await Promise.all([
          fetch(`${restUrl}taxonomies-list`, { headers: { 'X-WP-Nonce': nonce } }),
          fetch(`${restUrl}post-types`, { headers: { 'X-WP-Nonce': nonce } }),
        ]);

        if (taxResponse.ok) {
          const data = await taxResponse.json();
          setTaxonomies(Array.isArray(data) ? data : data.availableTaxonomies || []);
        }

        if (ptResponse.ok) {
          const data = await ptResponse.json();
          setPostTypes(Array.isArray(data) ? data : []);
        }
      } catch (error) {
        console.error('Failed to load menu data:', error);
      } finally {
        setLoading(false);
      }
    })();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  /* Opening a child screen directly should not leave its group collapsed. */
  useEffect(() => {
    if (location.pathname.startsWith('/post-types')) setPostTypesOpen(true);
    if (location.pathname.startsWith('/taxonom')) setTaxonomiesOpen(true);
  }, [location]);

  const isActive = (path) => location.pathname === path;

  const navItem = (to, Icon, label) => (
    <Link to={to} className={`pg-nav-item${isActive(to) ? ' is-active' : ''}`}>
      <Icon />
      <span className="pg-nav-label">{label}</span>
    </Link>
  );

  return (
    <div className="pg-shell">
      <aside className="pg-sidebar">
        <div className="pg-brand">
          <img src={logoUrl()} alt="" width={28} height={28} />
          <div>
            <div className="pg-brand-name">Pigeon SEO</div>
            <div className="pg-brand-sub">Free</div>
          </div>
        </div>

        <nav className="pg-nav">
          {navItem('/', IconDashboard, 'Dashboard')}
          {navItem('/sitemap', IconSitemap, 'Sitemap')}

          <div className="pg-stack">
            <button
              type="button"
              className={`pg-nav-item${location.pathname.startsWith('/post-types') ? ' is-active' : ''}`}
              onClick={() => setPostTypesOpen(!postTypesOpen)}
              aria-expanded={postTypesOpen}
            >
              <IconPostTypes />
              <span className="pg-nav-label">Post Types</span>
              <IconChevron className={`pg-nav-chevron${postTypesOpen ? ' is-open' : ''}`} />
            </button>
            {postTypesOpen && (
              loading ? (
                <div className="pg-nav-note">Loading…</div>
              ) : (
                postTypes.map((pt) => (
                  <Link
                    key={pt.name}
                    to={`/post-types/${pt.name}`}
                    className={`pg-nav-child${location.pathname === `/post-types/${pt.name}` ? ' is-active' : ''}`}
                  >
                    <span>{pt.label}</span>
                  </Link>
                ))
              )
            )}
          </div>

          <div className="pg-stack">
            <button
              type="button"
              className={`pg-nav-item${location.pathname.startsWith('/taxonom') ? ' is-active' : ''}`}
              onClick={() => setTaxonomiesOpen(!taxonomiesOpen)}
              aria-expanded={taxonomiesOpen}
            >
              <IconTaxonomies />
              <span className="pg-nav-label">Categories &amp; tags</span>
              <IconChevron className={`pg-nav-chevron${taxonomiesOpen ? ' is-open' : ''}`} />
            </button>
            {taxonomiesOpen && (
              loading ? (
                <div className="pg-nav-note">Loading…</div>
              ) : (
                taxonomies.map((tax) => (
                  <Link
                    key={tax.name}
                    to={`/taxonomy/${tax.name}`}
                    className={`pg-nav-child${location.pathname === `/taxonomy/${tax.name}` ? ' is-active' : ''}`}
                  >
                    <span>{tax.label}</span>
                  </Link>
                ))
              )
            )}
          </div>

          {navItem('/ai-features', IconAi, 'AI Features')}
          {navItem('/robots-txt', IconRobots, 'Robots.txt')}
          {navItem('/site-representation', IconSite, 'Site Representation')}
        </nav>

        {/* Premium keeps its token balance here; Free says what it is missing. */}
        <div className="pg-token-card">
          <div className="pg-token-label">PIGEON SEO PREMIUM</div>
          <div style={{ fontSize: 11.5, color: 'var(--pg-muted)', margin: '6px 0 10px', lineHeight: 1.5 }}>
            Redirects, the SEO audit, the Posts Generator, AI titles and descriptions, and AI alt text for images.
          </div>
          <a
            href="https://seopigeon.com/pricing"
            target="_blank"
            rel="noopener noreferrer"
            className="pg-btn pg-btn-primary pg-btn-sm"
          >
            See Premium
          </a>
        </div>
      </aside>

      <div className="pg-content">{children}</div>

    </div>
  );
};

export default Layout;
