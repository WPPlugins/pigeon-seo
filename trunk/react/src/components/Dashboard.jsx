import React from 'react';
import { Link } from 'react-router-dom';

const GlobeIcon = () => (
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" style={{width:22,height:22}}>
    <circle cx="12" cy="12" r="10"/>
    <line x1="2" y1="12" x2="22" y2="12"/>
    <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
  </svg>
);

const FileTextIcon = () => (
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" style={{width:22,height:22}}>
    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
    <polyline points="14 2 14 8 20 8"/>
    <line x1="16" y1="13" x2="8" y2="13"/>
    <line x1="16" y1="17" x2="8" y2="17"/>
    <polyline points="10 9 9 9 8 9"/>
  </svg>
);

const RedirectIcon = () => (
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" style={{width:22,height:22}}>
    <polyline points="17 1 21 5 17 9"/>
    <path d="M3 11V9a4 4 0 0 1 4-4h14"/>
    <polyline points="7 23 3 19 7 15"/>
    <path d="M21 13v2a4 4 0 0 1-4 4H3"/>
  </svg>
);

const quickLinks = [
  {
    to: '/sitemap',
    label: 'Sitemap',
    desc: 'Generate and manage your XML sitemap for better search engine crawling.',
    icon: <GlobeIcon />,
    iconBg: '#EDE9FE',
    iconColor: '#7C3AED',
  },
  {
    to: '/post-types',
    label: 'Post Types',
    desc: 'Configure SEO settings for each post type including titles and meta descriptions.',
    icon: <FileTextIcon />,
    iconBg: '#FEF3C7',
    iconColor: '#D97706',
  },
  {
    to: '/redirects',
    label: 'Redirects',
    desc: 'Set up 301 redirects to manage broken links and preserve your SEO rankings.',
    icon: <RedirectIcon />,
    iconBg: '#DCFCE7',
    iconColor: '#16A34A',
  },
];

const steps = [
  {
    n: 1,
    title: 'Generate your Sitemap',
    desc: 'Head to Sitemap settings to create your XML sitemap and submit it to search engines.',
  },
  {
    n: 2,
    title: 'Configure Post Types',
    desc: 'Set default SEO titles and meta descriptions for your posts, pages, and custom post types.',
  },
  {
    n: 3,
    title: 'Set up Redirects',
    desc: 'Create 301 redirects for any changed URLs to maintain your search rankings and fix broken links.',
  },
];

const Dashboard = () => {
  return (
    <div style={{ display: 'flex', flexDirection: 'column', gap: 32 }}>

      {/* Welcome */}
      <div>
        <h1 style={{ fontSize: 26, fontWeight: 700, color: '#1E1E2E', margin: '0 0 8px 0', lineHeight: 1.2 }}>
          Welcome to Pigeon SEO! 👋
        </h1>
        <p style={{ fontSize: 15, color: '#64748B', margin: 0, lineHeight: 1.5 }}>
          Your WordPress SEO toolkit is ready. Explore the features below to get started optimizing your site.
        </p>
      </div>

      {/* Quick Links */}
      <div>
        <h2 style={{ fontSize: 18, fontWeight: 600, color: '#1E1E2E', margin: '0 0 16px 0' }}>Quick Links</h2>
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: 20 }}>
          {quickLinks.map((link) => (
            <Link
              key={link.to}
              to={link.to}
              style={{
                background: '#fff',
                borderRadius: 12,
                padding: 24,
                border: '1px solid #F0F0F5',
                boxShadow: '0 2px 8px rgba(0,0,0,0.05)',
                display: 'flex',
                flexDirection: 'column',
                gap: 16,
                textDecoration: 'none',
                color: 'inherit',
                transition: 'box-shadow 0.2s, transform 0.15s',
              }}
              onMouseEnter={e => { e.currentTarget.style.boxShadow = '0 4px 16px rgba(0,0,0,0.10)'; e.currentTarget.style.transform = 'translateY(-1px)'; }}
              onMouseLeave={e => { e.currentTarget.style.boxShadow = '0 2px 8px rgba(0,0,0,0.05)'; e.currentTarget.style.transform = 'translateY(0)'; }}
            >
              <div style={{
                width: 44, height: 44, borderRadius: 22,
                background: link.iconBg, color: link.iconColor,
                display: 'flex', alignItems: 'center', justifyContent: 'center', flexShrink: 0,
              }}>
                {link.icon}
              </div>
              <div>
                <p style={{ fontSize: 16, fontWeight: 600, color: '#1E293B', margin: '0 0 6px 0' }}>{link.label}</p>
                <p style={{ fontSize: 13, color: '#64748B', margin: 0, lineHeight: 1.5 }}>{link.desc}</p>
              </div>
            </Link>
          ))}
        </div>
      </div>

      {/* Getting Started */}
      <div>
        <h2 style={{ fontSize: 18, fontWeight: 600, color: '#1E1E2E', margin: '0 0 16px 0' }}>Getting Started</h2>
        <div style={{
          background: '#fff', borderRadius: 12, padding: 24,
          border: '1px solid #F0F0F5', boxShadow: '0 2px 8px rgba(0,0,0,0.05)',
          display: 'flex', flexDirection: 'column', gap: 20,
        }}>
          {steps.map((step) => (
            <div key={step.n} style={{ display: 'flex', alignItems: 'flex-start', gap: 16 }}>
              <div style={{
                width: 28, height: 28, borderRadius: 14,
                background: '#6366F1', color: '#fff',
                fontSize: 13, fontWeight: 700,
                display: 'flex', alignItems: 'center', justifyContent: 'center',
                flexShrink: 0, marginTop: 1,
              }}>
                {step.n}
              </div>
              <div>
                <p style={{ fontSize: 14, fontWeight: 600, color: '#1E293B', margin: '0 0 4px 0' }}>{step.title}</p>
                <p style={{ fontSize: 13, color: '#64748B', margin: 0, lineHeight: 1.5 }}>{step.desc}</p>
              </div>
            </div>
          ))}
        </div>
      </div>

    </div>
  );
};

export default Dashboard;
