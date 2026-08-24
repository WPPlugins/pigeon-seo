import React from 'react';
import { Routes, Route } from 'react-router-dom';
import Layout from './components/Layout';
import Dashboard from './components/Dashboard';
import Sitemap from './components/Sitemap';
import PostTypes from './components/PostTypes';
import Taxonomies from './components/Taxonomies';
import Settings from './components/Settings';
import RobotsTxt from './components/RobotsTxt';
import LlmsTxt from './components/LlmsTxt';
import SiteRepresentation from './components/SiteRepresentation';

function App() {
  return (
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
        <Route path="/settings" element={<Settings />} />
      </Routes>
    </Layout>
  );
}

export default App;
