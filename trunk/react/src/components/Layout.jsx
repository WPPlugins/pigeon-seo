import React, { useState, useEffect, useCallback } from 'react';
import { Link, useLocation } from 'react-router-dom';

// SVG Icons
const Icons = {
  dashboard: (
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" strokeWidth={1.5} stroke="currentColor" className="w-[18px] h-[18px]">
      <path strokeLinecap="round" strokeLinejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
    </svg>
  ),
  sitemap: (
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" strokeWidth={1.5} stroke="currentColor" className="w-[18px] h-[18px]">
      <path strokeLinecap="round" strokeLinejoin="round" d="M9 6.75V15m6-6v8.25m.503 3.498l4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 00-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0z" />
    </svg>
  ),
  postTypes: (
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" strokeWidth={1.5} stroke="currentColor" className="w-[18px] h-[18px]">
      <path strokeLinecap="round" strokeLinejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
    </svg>
  ),
  taxonomies: (
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" strokeWidth={1.5} stroke="currentColor" className="w-[18px] h-[18px]">
      <path strokeLinecap="round" strokeLinejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z" />
      <path strokeLinecap="round" strokeLinejoin="round" d="M6 6h.008v.008H6V6z" />
    </svg>
  ),
  settings: (
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" strokeWidth={1.5} stroke="currentColor" className="w-[18px] h-[18px]">
      <path strokeLinecap="round" strokeLinejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.212 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z" />
      <path strokeLinecap="round" strokeLinejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
    </svg>
  ),
  robot: (
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" strokeWidth={1.5} stroke="currentColor" className="w-[18px] h-[18px]">
      <path strokeLinecap="round" strokeLinejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z" />
      <path strokeLinecap="round" strokeLinejoin="round" d="M6.75 6.75h.75v.75h-.75v-.75zM6.75 16.5h.75v.75h-.75v-.75zM16.5 6.75h.75v.75h-.75v-.75zM13.5 13.5h.75v.75h-.75v-.75zM13.5 19.5h.75v.75h-.75v-.75zM19.5 13.5h.75v.75h-.75v-.75zM19.5 19.5h.75v.75h-.75v-.75zM16.5 16.5h.75v.75h-.75v-.75z" />
    </svg>
  ),
  ai: (
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" strokeWidth={1.5} stroke="currentColor" className="w-[18px] h-[18px]">
      <path strokeLinecap="round" strokeLinejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456zM16.894 20.567L16.5 21.75l-.394-1.183a2.25 2.25 0 00-1.423-1.423L13.5 18.75l1.183-.394a2.25 2.25 0 001.423-1.423l.394-1.183.394 1.183a2.25 2.25 0 001.423 1.423l1.183.394-1.183.394a2.25 2.25 0 00-1.423 1.423z" />
    </svg>
  ),
  building: (
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" strokeWidth={1.5} stroke="currentColor" className="w-[18px] h-[18px]">
      <path strokeLinecap="round" strokeLinejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h6v.008H9V6.75zm0 3.75h6v.008H9v-.008zm0 3.75h6v.008H9v-.008z" />
    </svg>
  ),
  chevronDown: (
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor" className="w-[14px] h-[14px]">
      <path strokeLinecap="round" strokeLinejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
    </svg>
  ),
  chevronRight: (
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor" className="w-[14px] h-[14px]">
      <path strokeLinecap="round" strokeLinejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
    </svg>
  ),
  document: (
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" strokeWidth={1.5} stroke="currentColor" className="w-4 h-4">
      <path strokeLinecap="round" strokeLinejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
    </svg>
  ),
  tag: (
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" strokeWidth={1.5} stroke="currentColor" className="w-4 h-4">
      <path strokeLinecap="round" strokeLinejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z" />
    </svg>
  ),
};

const Layout = ({ children }) => {
  const location = useLocation();
  
  // Expandable menu states
  const [taxonomiesOpen, setTaxonomiesOpen] = useState(false);
  const [postTypesOpen, setPostTypesOpen] = useState(false);
  const [showUpgradeModal, setShowUpgradeModal] = useState(false);

  // Data states
  const [taxonomies, setTaxonomies] = useState([]);
  const [postTypes, setPostTypes] = useState([]);
  const [loading, setLoading] = useState(true);

  const restUrl = window.seopigeonData?.restUrl || '/wp-json/seopigeon/v1/';
  const nonce = window.seopigeonData?.nonce || '';

  // Load data on mount
  useEffect(() => {
    loadData();
  }, []);

  // Keep menus open based on current route
  useEffect(() => {
    if (location.pathname.startsWith('/taxonomy/')) {
      setTaxonomiesOpen(true);
    }
    if (location.pathname.startsWith('/post-types')) {
      setPostTypesOpen(true);
    }
  }, [location]);

  const loadData = async () => {
    try {
      const [taxResponse, ptResponse] = await Promise.all([
        fetch(`${restUrl}taxonomies-list`, { headers: { 'X-WP-Nonce': nonce } }),
        fetch(`${restUrl}post-types`, { headers: { 'X-WP-Nonce': nonce } }),
      ]);
      if (taxResponse.ok) {
        const taxData = await taxResponse.json();
        setTaxonomies(taxData);
      }
      if (ptResponse.ok) {
        const ptData = await ptResponse.json();
        setPostTypes(ptData);
      }
    } catch (error) {
      console.error('Failed to load menu data:', error);
    } finally {
      setLoading(false);
    }
  };

  const isActive = (path) => location.pathname === path;
  const isTaxonomyActive = (taxonomy) => location.pathname === `/taxonomy/${taxonomy}`;
  const isPostTypeActive = (name) => location.pathname === `/post-type/${name}`;

  const getNavItemClasses = (active) => `
    flex items-center px-5 py-2.5 text-sm no-underline transition-all duration-200 gap-3 w-full box-border
    ${active ? 'bg-[#2271b1] text-white font-medium' : 'text-[#3c434a] hover:bg-[#e0e0e1]'}
  `;

  const getSubMenuItemClasses = (active) => `
    flex items-center py-2 pl-12 pr-5 text-[13px] no-underline transition-all duration-200
    ${active ? 'bg-[#2271b1] text-white font-medium' : 'text-[#3c434a] hover:bg-[#dcdcdd]'}
  `;

  const sidebarItemStyle = (active) => ({
    display: 'flex',
    alignItems: 'center',
    gap: 10,
    padding: '10px 12px',
    borderRadius: 6,
    fontSize: 14,
    fontWeight: 500,
    color: active ? '#FFFFFF' : '#94A3B8',
    background: active ? '#334155' : 'transparent',
    textDecoration: 'none',
    transition: 'background 0.15s, color 0.15s',
    cursor: 'pointer',
    border: 'none',
    width: '100%',
    boxSizing: 'border-box',
    fontFamily: 'inherit',
    textAlign: 'left',
  });

  const subItemStyle = (active) => ({
    display: 'flex',
    alignItems: 'center',
    gap: 8,
    padding: '8px 12px 8px 38px',
    borderRadius: 6,
    fontSize: 13,
    fontWeight: 400,
    color: active ? '#FFFFFF' : '#94A3B8',
    background: active ? '#334155' : 'transparent',
    textDecoration: 'none',
    transition: 'background 0.15s, color 0.15s',
    width: '100%',
    boxSizing: 'border-box',
  });

  const iconStyle = { width: 16, height: 16, flexShrink: 0 };
  const chevronStyle = { width: 14, height: 14, marginLeft: 'auto', opacity: 0.6 };

  return (
    <div style={{ display: 'flex', minHeight: 'calc(100vh - 32px)', margin: '-10px -20px 0 -20px', fontFamily: "'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif", background: '#F5F5F7' }}>
      {/* Sidebar */}
      <aside style={{ width: 220, minWidth: 220, background: '#1E293B', display: 'flex', flexDirection: 'column', padding: '24px 0', minHeight: '100%' }}>
        {/* Logo */}
        <div style={{ display: 'flex', alignItems: 'center', gap: 10, padding: '0 20px 24px 20px' }}>
          <div style={{ width: 32, height: 32, borderRadius: 16, background: '#3B82F6', display: 'flex', alignItems: 'center', justifyContent: 'center', flexShrink: 0 }}>
            <svg viewBox="0 0 24 24" fill="none" stroke="#fff" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" style={{ width: 18, height: 18 }}>
              <path d="M22 2 11 13"/><path d="M22 2 15 22 11 13 2 9l20-7z"/>
            </svg>
          </div>
          <span style={{ fontSize: 15, fontWeight: 700, color: '#FFFFFF' }}>Pigeon SEO</span>
        </div>

        {/* Nav */}
        <nav style={{ display: 'flex', flexDirection: 'column', gap: 2, padding: 8 }}>
          {/* Dashboard */}
          <Link to="/" style={sidebarItemStyle(isActive('/'))}>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" style={iconStyle}>
              <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
              <rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>
            </svg>
            Dashboard
          </Link>

          {/* Sitemap */}
          <Link to="/sitemap" style={sidebarItemStyle(isActive('/sitemap'))}>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" style={iconStyle}>
              <circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/>
              <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
            </svg>
            Sitemap
          </Link>

          {/* Redirects — Premium */}
          <button onClick={() => setShowUpgradeModal(true)} style={{ ...sidebarItemStyle(false), opacity: 0.7 }}>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" style={iconStyle}>
              <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
            </svg>
            <span style={{ flex: 1 }}>Redirects</span>
            <span style={{ fontSize: 9, fontWeight: 700, background: 'linear-gradient(135deg, #f59e0b, #d97706)', color: '#fff', padding: '2px 5px', borderRadius: 4, letterSpacing: '0.05em', flexShrink: 0 }}>PRO</span>
          </button>

          {/* Post Types - Expandable */}
          <div style={{ display: 'flex', flexDirection: 'column' }}>
            <button onClick={() => setPostTypesOpen(!postTypesOpen)} style={sidebarItemStyle(location.pathname.startsWith('/post-types'))}>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" style={iconStyle}>
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                <polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>
              </svg>
              <span style={{ flex: 1 }}>Post Types</span>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" style={{ ...chevronStyle, transform: postTypesOpen ? 'rotate(180deg)' : 'none' }}>
                <polyline points="6 9 12 15 18 9"/>
              </svg>
            </button>
            {postTypesOpen && (
              <div style={{ display: 'flex', flexDirection: 'column', gap: 1 }}>
                {loading ? (
                  <div style={{ padding: '8px 12px 8px 38px', fontSize: 12, color: '#64748B', fontStyle: 'italic' }}>Loading...</div>
                ) : (
                  postTypes.map((pt) => (
                    <Link key={pt.name} to={`/post-types/${pt.name}`} style={subItemStyle(location.pathname === `/post-types/${pt.name}`)}>
                      {pt.label}
                    </Link>
                  ))
                )}
              </div>
            )}
          </div>

          {/* Categories & Tags - Expandable */}
          <div style={{ display: 'flex', flexDirection: 'column' }}>
            <button onClick={() => setTaxonomiesOpen(!taxonomiesOpen)} style={sidebarItemStyle(location.pathname.startsWith('/taxonomy/'))}>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" style={iconStyle}>
                <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
                <line x1="7" y1="7" x2="7.01" y2="7"/>
              </svg>
              <span style={{ flex: 1 }}>Categories &amp; tags</span>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" style={{ ...chevronStyle, transform: taxonomiesOpen ? 'rotate(180deg)' : 'none' }}>
                <polyline points="6 9 12 15 18 9"/>
              </svg>
            </button>
            {taxonomiesOpen && (
              <div style={{ display: 'flex', flexDirection: 'column', gap: 1 }}>
                {loading ? (
                  <div style={{ padding: '8px 12px 8px 38px', fontSize: 12, color: '#64748B', fontStyle: 'italic' }}>Loading...</div>
                ) : (
                  taxonomies.map((tax) => (
                    <Link key={tax.name} to={`/taxonomy/${tax.name}`} style={subItemStyle(isTaxonomyActive(tax.name))}>
                      {tax.label}
                    </Link>
                  ))
                )}
              </div>
            )}
          </div>

          {/* AI Features */}
          <Link to="/ai-features" style={sidebarItemStyle(isActive('/ai-features'))}>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" style={iconStyle}>
              <path d="M12 2a8 8 0 0 1 8 8c0 3-1.5 5.5-4 7l-1 3H9l-1-3C5.5 15.5 4 13 4 10a8 8 0 0 1 8-8z"/>
              <path d="M9.5 22h5"/>
              <path d="M9 10h.01M12 10h.01M15 10h.01"/>
            </svg>
            AI Features
          </Link>

          {/* Robots.txt */}
          <Link to="/robots-txt" style={sidebarItemStyle(isActive('/robots-txt'))}>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" style={iconStyle}>
              <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
              <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
            </svg>
            Robots.txt
          </Link>

          {/* Site Representation */}
          <Link to="/site-representation" style={sidebarItemStyle(isActive('/site-representation'))}>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" style={iconStyle}>
              <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
              <polyline points="9 22 9 12 15 12 15 22"/>
            </svg>
            Site Representation
          </Link>
        </nav>
      </aside>

      {/* Main Content */}
      <main style={{ flex: 1, background: '#F8F9FB', padding: '40px 48px', overflowY: 'auto' }}>
        <div style={{ maxWidth: 1200 }}>
          {children}
        </div>
      </main>

      {/* Premium Upgrade Modal */}
      {showUpgradeModal && (
        <div
          onClick={() => setShowUpgradeModal(false)}
          style={{ position: 'fixed', inset: 0, background: 'rgba(0,0,0,0.55)', zIndex: 100000, display: 'flex', alignItems: 'center', justifyContent: 'center' }}
        >
          <div
            onClick={e => e.stopPropagation()}
            style={{ background: '#fff', borderRadius: 16, boxShadow: '0 24px 64px rgba(0,0,0,0.22)', width: 460, maxWidth: '92vw', overflow: 'hidden' }}
          >
            {/* Header */}
            <div style={{ background: 'linear-gradient(135deg, #1E293B 0%, #334155 100%)', padding: '28px 28px 24px', position: 'relative' }}>
              <button
                onClick={() => setShowUpgradeModal(false)}
                style={{ position: 'absolute', top: 16, right: 16, background: 'rgba(255,255,255,0.12)', border: 'none', borderRadius: 8, width: 32, height: 32, cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#fff', fontSize: 18, lineHeight: 1 }}
              >×</button>
              <div style={{ display: 'flex', alignItems: 'center', gap: 14 }}>
                <div style={{ width: 48, height: 48, borderRadius: 12, background: 'linear-gradient(135deg, #f59e0b, #d97706)', display: 'flex', alignItems: 'center', justifyContent: 'center', flexShrink: 0 }}>
                  <svg viewBox="0 0 24 24" fill="none" stroke="#fff" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" style={{ width: 24, height: 24 }}>
                    <rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                  </svg>
                </div>
                <div>
                  <div style={{ fontSize: 11, fontWeight: 600, color: '#f59e0b', letterSpacing: '0.08em', textTransform: 'uppercase', marginBottom: 4 }}>Premium Feature</div>
                  <h2 style={{ margin: 0, fontSize: 20, fontWeight: 700, color: '#fff' }}>Redirects</h2>
                </div>
              </div>
            </div>

            {/* Body */}
            <div style={{ padding: '24px 28px 28px' }}>
              <p style={{ margin: '0 0 20px', fontSize: 14, color: '#4B5563', lineHeight: 1.6 }}>
                Create and manage 301 and 302 redirects to keep visitors and search engines on the right pages.
              </p>
              <ul style={{ margin: '0 0 24px', padding: 0, listStyle: 'none', display: 'flex', flexDirection: 'column', gap: 10 }}>
                {[
                  'Unlimited 301 / 302 redirects',
                  'Visual redirect manager',
                  'Import &amp; export via CSV',
                  'Import redirects from Yoast SEO',
                  'Automatic redirect on slug change',
                ].map((feature, i) => (
                  <li key={i} style={{ display: 'flex', alignItems: 'center', gap: 10, fontSize: 14, color: '#374151' }}>
                    <span style={{ width: 20, height: 20, borderRadius: '50%', background: '#dcfce7', display: 'flex', alignItems: 'center', justifyContent: 'center', flexShrink: 0 }}>
                      <svg viewBox="0 0 24 24" fill="none" stroke="#16a34a" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round" style={{ width: 12, height: 12 }}>
                        <polyline points="20 6 9 17 4 12"/>
                      </svg>
                    </span>
                    <span dangerouslySetInnerHTML={{ __html: feature }} />
                  </li>
                ))}
              </ul>
              <div style={{ display: 'flex', gap: 10 }}>
                <a
                  href="https://seopigeon.com/pricing"
                  target="_blank"
                  rel="noopener noreferrer"
                  style={{ flex: 1, textAlign: 'center', padding: '11px 0', background: 'linear-gradient(135deg, #1E293B, #334155)', color: '#fff', borderRadius: 8, fontWeight: 600, fontSize: 14, textDecoration: 'none', display: 'block' }}
                >
                  Upgrade to Premium →
                </a>
                <button
                  onClick={() => setShowUpgradeModal(false)}
                  style={{ padding: '11px 20px', background: '#f3f4f6', color: '#374151', border: 'none', borderRadius: 8, fontWeight: 500, fontSize: 14, cursor: 'pointer' }}
                >
                  Cancel
                </button>
              </div>
            </div>
          </div>
        </div>
      )}
    </div>
  );
};

export default Layout;
