import React from 'react';
import { Routes, Route, Navigate } from 'react-router-dom';
import Layout from './components/Layout';
import Redirects from './components/Redirects';
import ImageOptimizer from './components/ImageOptimizer';
import { PostsGenerator, ImageSeo, SeoAudit, Tokens } from './components/LockedScreens';
import Dashboard from './components/Dashboard';
import Sitemap from './components/Sitemap';
import PostTypes from './components/PostTypes';
import Taxonomies from './components/Taxonomies';
import RobotsTxt from './components/RobotsTxt';
import LlmsTxt from './components/LlmsTxt';
import SiteRepresentation from './components/SiteRepresentation';

/*
 * Screens reached from the WordPress menu: no Pigeon sidebar, because the menu
 * entry is the navigation and repeating it down the side says nothing twice.
 *
 * The brand bar above these is printed by PHP, the same one the Settings and
 * Import screens get — drawing a second one here left two bars that were nearly
 * but not quite alike.
 */
function StandalonePage({ children }) {
  return (
    <div className="pg-standalone">
      <div style={{ padding: '22px 24px 40px' }}>{children}</div>
    </div>
  );
}

function App() {
  return (
    <Routes>
      <Route path="/redirects" element={<StandalonePage><Redirects /></StandalonePage>} />
      <Route path="/post-generator" element={<StandalonePage><PostsGenerator /></StandalonePage>} />
      <Route path="/image-optimizer" element={<StandalonePage><ImageOptimizer /></StandalonePage>} />
      <Route path="/image-seo" element={<StandalonePage><ImageSeo /></StandalonePage>} />
      <Route path="/seo-audit" element={<StandalonePage><SeoAudit /></StandalonePage>} />
      <Route path="/tokens" element={<StandalonePage><Tokens /></StandalonePage>} />
      <Route path="/*" element={
        <Layout>
          <Routes>
            <Route path="/" element={<Dashboard />} />
            <Route path="/sitemap" element={<Sitemap />} />
            <Route path="/post-types" element={<PostTypes />} />
            <Route path="/post-types/:postTypeName" element={<PostTypes />} />
            <Route path="/taxonomies" element={<Taxonomies />} />
            <Route path="/taxonomy/:taxonomyName" element={<Taxonomies />} />
            <Route path="/robots-txt" element={<RobotsTxt />} />
            <Route path="/ai-features" element={<LlmsTxt />} />
            <Route path="/site-representation" element={<SiteRepresentation />} />
            {/* Settings moved to its own WordPress page; #/settings was a second
                copy of it. Anything unrecognised lands on the Dashboard rather
                than an empty panel. */}
            <Route path="*" element={<Navigate to="/" replace />} />
          </Routes>
        </Layout>
      } />
    </Routes>
  );
}

export default App;
