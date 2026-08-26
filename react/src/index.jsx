import React from 'react';
import ReactDOM from 'react-dom/client';
import { HashRouter } from 'react-router-dom';
import App from './App';
import MetaBox from './components/MetaBox';
import './index.css';
import './pigeon.css';

const rootElement = document.getElementById('seopigeon-root');
const metaBoxElement = document.getElementById('seopigeon-meta-root');

if (rootElement) {
  // Main admin app
  try {
    const root = ReactDOM.createRoot(rootElement);
    root.render(
      <React.StrictMode>
        <HashRouter>
          <App />
        </HashRouter>
      </React.StrictMode>
    );
  } catch (error) {
    console.error('Pigeon SEO React initialization failed:', error);
    rootElement.innerHTML = '<div style="padding:20px;color:red">React initialization error. Check console.</div>';
  }
}

// Meta box: mount when element exists (Block Editor loads meta boxes via AJAX)
function mountMetaBox() {
  const el = document.getElementById('seopigeon-meta-root');
  if (!el || el.dataset.seopigeonMounted) return false;
  el.dataset.seopigeonMounted = '1';
  try {
    const root = ReactDOM.createRoot(el);
    root.render(
      <React.StrictMode>
        <MetaBox />
      </React.StrictMode>
    );
    return true;
  } catch (error) {
    console.error('Pigeon SEO Meta Box initialization failed:', error);
    el.innerHTML = '<div style="padding:20px;color:red">Meta Box initialization error. Check console.</div>';
    return true;
  }
}

if (metaBoxElement && mountMetaBox()) {
  // Mounted immediately (Classic Editor or meta box already in DOM)
} else {
  // Block Editor: meta box HTML is injected later when panel expands
  let mounted = false;
  const tryMount = () => {
    if (!mounted && mountMetaBox()) {
      mounted = true;
      observer.disconnect();
    }
  };
  const observer = new MutationObserver(tryMount);
  observer.observe(document.body, { childList: true, subtree: true });
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', tryMount);
  }
  [500, 1500, 3000].forEach((ms) => setTimeout(tryMount, ms));
}
